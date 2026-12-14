<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\KuotaHarian;
use App\Models\SosReport;
use App\Models\Transaksi;
use App\Services\DailyQuotaService;
use App\Services\WorkshopTelemetryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    public function index(Request $request)
    {
        $payload = $this->buildDashboardData();

        if ($request->wantsJson() || $request->boolean('live')) {
            return response()->json([
                'status'    => 'ok',
                'synced_at' => now(self::TZ)->format('H:i:s') . ' WIB',
                'kpi'       => [
                    'total_antrean'       => $payload['kpiTotalAntrean'],
                    'dalam_proses'        => $payload['kpiDalamProses'],
                    'pending_hold'        => $payload['kpiPendingHold'],
                    'selesai_ready'       => $payload['kpiSelesaiReady'],
                    'batas_kuota_servis'  => $payload['batasKuotaServis'],
                    'terpakai_servis'     => $payload['terpakaiServis'],
                    'persen_kuota'        => $payload['batasKuotaServis'] > 0
                        ? min(100, round(($payload['terpakaiServis'] / $payload['batasKuotaServis']) * 100))
                        : 0,
                    'pendapatan_terkunci' => $payload['pendapatanTerkunci'],
                    'pendapatan_format'   => 'Rp ' . number_format($payload['pendapatanTerkunci'], 0, ',', '.'),
                    'jumlah_lunas'        => $payload['jumlahTransaksiLunas'],
                ],
                'pits' => collect(range(0, 3))->map(function ($idx) use ($payload) {
                    $item   = $payload['unitDiPit']->get($idx);
                    $stLow  = strtolower((string) ($item->status ?? ''));
                    $isHold = in_array($stLow, ['waiting_approval', 'hold', 'konfirmasi'], true);
                    return [
                        'slot'   => 'PIT 0' . ($idx + 1),
                        'active' => (bool) $item,
                        'status' => $item ? ($isHold ? 'HOLD PART' : 'AKTIF') : 'KOSONG',
                        'plate'  => $item->vehicle->plate_number ?? 'Siap Menerima Unit',
                        'unit'   => $item->vehicle->vehicle_name ?? '-',
                        'type'   => $item->booking_type ?? '',
                    ];
                })->values(),
                'washes' => collect(range(0, 3))->map(function ($idx) use ($payload) {
                    $item = $payload['unitDiWash']->get($idx);
                    return [
                        'slot'   => 'WASH 0' . ($idx + 1),
                        'active' => (bool) $item,
                        'status' => $item ? 'CUCI' : 'TERSEDIA',
                        'plate'  => $item->vehicle->plate_number ?? 'Jalur Kosong',
                        'unit'   => $item->vehicle->vehicle_name ?? '-',
                    ];
                })->values(),
                'segmentasi' => [
                    'servis' => $payload['countServis'],
                    'cuci'   => $payload['countCuci'],
                    'kombo'  => $payload['countKombo'],
                    'roda4'  => $payload['countRoda4'],
                    'roda2'  => $payload['countRoda2'],
                ],
                'sos' => [
                    'count'   => $payload['sosMenungguCount'],
                    'summary' => $payload['sosMenunggu']->isNotEmpty()
                        ? ($payload['sosMenunggu']->first()->jenis_error . ' — "' . Str::limit($payload['sosMenunggu']->first()->keterangan_kasir, 90) . '"')
                        : '',
                ],
                'csat' => [
                    'avg_rating'   => $payload['avgRating'],
                    'total_review' => $payload['totalReview'],
                ],
                'ledgers' => $payload['recentLedgers']->map(function ($trx) {
                    $nominal = $trx->effective_total;
                    return [
                        'invoice'     => $trx->invoice_number ?? '-',
                        'waktu'       => optional($trx->created_at)->timezone(self::TZ)->format('H:i') . ' WIB',
                        'customer'    => $trx->booking->user->name ?? 'Pelanggan',
                        'vehicle'     => ($trx->booking->vehicle->plate_number ?? '-') . ' • ' . ($trx->booking->vehicle->vehicle_name ?? '-'),
                        'layanan'     => $trx->booking->booking_type ?? '-',
                        'metode'      => strtoupper((string) ($trx->payment_method ?? 'CASH')),
                        'total'       => 'Rp ' . number_format($nominal, 0, ',', '.'),
                        'is_locked'   => (bool) ($trx->is_locked ?? true),
                        'inspect_url' => route('superadmin.transaksi', ['inspect' => $trx->id]),
                    ];
                })->values(),
            ]);
        }

        return view('superadmin.01-dashboard.index', $payload);
    }

    private function buildDashboardData(): array
    {
        if (Cache::add('bookings_expire_overdue_lock', 1, 60)) {
            Booking::expireOverdueBookings();
        }

        $today    = Carbon::today(self::TZ);
        $todayStr = $today->toDateString();
        $appTz    = config('app.timezone', 'UTC');
        $startUtc = $today->copy()->startOfDay()->setTimezone($appTz);
        $endUtc   = $today->copy()->endOfDay()->setTimezone($appTz);

        $activeStatuses = [
            'pending',
            'checking',
            'confirmed',
            'checked_in',
            'processing',
            'in_progress',
            'working',
            'waiting_approval',
            'waiting_payment',
            'ready',
        ];

        $workingStatuses       = ['processing', 'in_progress', 'working', 'proses', 'dikerjakan'];
        $holdStatuses          = ['waiting_approval', 'hold', 'konfirmasi'];
        $waitingStatuses       = ['pending', 'checking', 'confirmed', 'checked_in', 'waiting', 'menunggu'];
        $readyPaymentStatuses  = ['waiting_payment', 'ready', 'siap_bayar'];
        $finishedStatuses      = ['completed', 'paid', 'finished', 'selesai'];
        $closedStatuses        = ['cancelled', 'batal', 'dibatalkan', 'expired', 'rejected', 'hangus'];
        $waitingOrHoldStatuses = array_merge($waitingStatuses, $holdStatuses);
        $pitStatuses           = array_merge($workingStatuses, $holdStatuses);

        $tiketHariIni = Booking::with([
                'vehicle:id,plate_number,vehicle_name,jumlah_roda',
                'user:id,name',
                'transaksi:id,booking_id,payment_status,subtotal,total_amount,paid_at',
            ])
            ->where(function ($q) use ($todayStr, $startUtc, $endUtc, $activeStatuses) {
                $q->where('booking_date', $todayStr)
                    ->orWhereBetween('created_at', [$startUtc, $endUtc])
                    ->orWhereIn('status', $activeStatuses);
            })
            ->orderByDesc('created_at')
            ->get();

        $useQuotaService = class_exists(DailyQuotaService::class);
        $kpiTotalAntrean = 0;
        $kpiDalamProses  = 0;
        $kpiPendingHold  = 0;
        $kpiSelesaiReady = 0;
        $terpakaiServis  = 0;
        $countServis     = 0;
        $countCuci       = 0;
        $countKombo      = 0;
        $countRoda4      = 0;
        $countRoda2      = 0;
        $unitDiPit       = collect();
        $unitDiWash      = collect();

        foreach ($tiketHariIni as $b) {
            $status = strtolower((string) $b->status);
            if (in_array($status, $closedStatuses, true)) {
                continue;
            }

            $type    = strtolower((string) $b->booking_type);
            $roda    = (int) ($b->vehicle->jumlah_roda ?? 4);
            $isCombo = in_array($type, ['kombo', 'combo'], true);
            $isWash  = str_contains($type, 'cuci') && !$isCombo;

            if ($type === 'servis') {
                $countServis++;
            } elseif ($isWash) {
                $countCuci++;
            } elseif ($isCombo) {
                $countKombo++;
            }

            if ($roda === 4) {
                $countRoda4++;
            } elseif ($roda === 2) {
                $countRoda2++;
            }

            if (in_array($status, $finishedStatuses, true)) {
                $kpiSelesaiReady++;
                continue;
            }

            $kpiTotalAntrean++;

            if (in_array($status, $workingStatuses, true)) {
                $kpiDalamProses++;
                if ($isWash) {
                    $unitDiWash->push($b);
                }
            }

            if (in_array($status, $waitingOrHoldStatuses, true)) {
                $kpiPendingHold++;
            }

            if (in_array($status, $readyPaymentStatuses, true)) {
                $kpiSelesaiReady++;
            }

            if (in_array($status, $pitStatuses, true) && ($type === 'servis' || $isCombo)) {
                $unitDiPit->push($b);
            }

            if (!$useQuotaService) {
                $isToday = ($b->booking_date && Carbon::parse($b->booking_date, self::TZ)->isSameDay($today))
                    || ($b->created_at && Carbon::parse($b->created_at, self::TZ)->isSameDay($today));
                if ($isToday && $roda === 4 && ($type === 'servis' || $isCombo)) {
                    $terpakaiServis++;
                }
            }
        }

        if ($useQuotaService) {
            $quotaInfo        = WorkshopTelemetryService::getLiveQuotaSummary($todayStr);
            $batasKuotaServis = (int) ($quotaInfo['servis_max'] ?? 10);
            $terpakaiServis   = (int) ($quotaInfo['servis_used'] ?? 0);
        } else {
            $kuotaHariIni     = class_exists(KuotaHarian::class) ? KuotaHarian::where('tanggal', $todayStr)->first() : null;
            $batasKuotaServis = (int) ($kuotaHariIni->kuota_servis ?? 10);
        }

        $transaksiHariIni = Transaksi::with([
                'booking:id,booking_code,booking_type,user_id,kendaraan_id,total_price',
                'booking.vehicle:id,plate_number,vehicle_name',
                'booking.user:id,name',
            ])
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->orderByDesc('created_at')
            ->get();

        $pendapatanTerkunci   = 0;
        $jumlahTransaksiLunas = 0;

        foreach ($transaksiHariIni as $t) {
            if ($t->effective_payment_status === 'paid' && $t->effective_total > 0) {
                $pendapatanTerkunci += $t->effective_total;
                $jumlahTransaksiLunas++;
            }
        }

        $recentLedgers = $transaksiHariIni->take(5);

        $sosPendingStates = ['Menunggu', 'menunggu', 'pending', 'open', 'baru', 'PENDING', 'OPEN', 'BARU'];
        $sosMenungguCount = 0;
        $sosMenunggu      = collect();
        $hasSos           = Cache::rememberForever('schema_has_sos_reports_v1', fn () => Schema::hasTable('sos_reports'));

        if ($hasSos) {
            $sosMenungguCount = SosReport::whereIn('status_resolusi', $sosPendingStates)->count();
            if ($sosMenungguCount > 0) {
                $sosMenunggu = SosReport::with(['user:id,name', 'transaksi:id,invoice_number'])
                    ->whereIn('status_resolusi', $sosPendingStates)
                    ->latest()
                    ->take(3)
                    ->get();
            }
        }

        $revSummary  = WorkshopTelemetryService::getReviewSummary();
        $totalReview = $revSummary['count'];
        $avgRating   = $revSummary['avg'];

        return compact(
            'kpiTotalAntrean',
            'kpiDalamProses',
            'kpiPendingHold',
            'kpiSelesaiReady',
            'batasKuotaServis',
            'terpakaiServis',
            'pendapatanTerkunci',
            'jumlahTransaksiLunas',
            'unitDiPit',
            'unitDiWash',
            'countServis',
            'countCuci',
            'countKombo',
            'countRoda4',
            'countRoda2',
            'recentLedgers',
            'sosMenunggu',
            'sosMenungguCount',
            'avgRating',
            'totalReview'
        );
    }

    public function exportHarian()
    {
        $today    = Carbon::today(self::TZ);
        $appTz    = config('app.timezone', 'UTC');
        $startUtc = $today->copy()->startOfDay()->setTimezone($appTz);
        $endUtc   = $today->copy()->endOfDay()->setTimezone($appTz);

        $actorId = Auth::guard('superadmin')->id() ?? Auth::id();
        AuditLog::record(
            'EXPORT_RINGKASAN_HARIAN',
            'Transaksi',
            null,
            'CSV-' . $today->format('Ymd'),
            null,
            ['tanggal' => $today->toDateString()],
            'SuperAdmin mengekspor ringkasan transaksi harian tanggal ' . $today->toDateString(),
            $actorId
        );

        $query = Transaksi::with([
                'booking:id,booking_code,booking_type,user_id,kendaraan_id,total_price',
                'booking.vehicle:id,plate_number',
                'booking.user:id,name',
            ])
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->orderByDesc('created_at');

        $filename = 'ringkasan-harian-autobarito-' . $today->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['No Invoice', 'Kode Booking', 'Pelanggan', 'Plat Nomor', 'Layanan', 'Metode Bayar', 'Total (Rp)', 'Status Kunci', 'Waktu']);

            foreach ($query->cursor() as $trx) {
                $nominal = $trx->effective_total;
                fputcsv($out, [
                    $trx->invoice_number ?? '-',
                    $trx->booking->booking_code ?? '-',
                    $trx->booking->user->name ?? '-',
                    $trx->booking->vehicle->plate_number ?? '-',
                    $trx->booking->booking_type ?? '-',
                    strtoupper((string) ($trx->payment_method ?? 'cash')),
                    $nominal,
                    ($trx->is_locked ?? true) ? 'LOCKED' : 'UNLOCKED',
                    optional($trx->created_at)->timezone(self::TZ)->format('Y-m-d H:i:s'),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
