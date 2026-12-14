<?php

namespace App\Services\SuperAdmin;

use App\Http\Controllers\SuperAdmin\MonitoringController;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\SosReport;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CommandCenterService
{
    private static ?array $cachedSidebarTelemetry = null;

    public static function getSidebarTelemetry(): array
    {
        if (self::$cachedSidebarTelemetry !== null) {
            return self::$cachedSidebarTelemetry;
        }

        $counts = Cache::remember('superadmin_sidebar_counts_v1', 10, function () {
            $pendingSos = 0;
            $hasSos = Cache::rememberForever('schema_has_sos_reports_v1', fn () => Schema::hasTable('sos_reports'));
            if ($hasSos) {
                $pendingSos = SosReport::whereIn('status_resolusi', [
                    'menunggu', 'pending', 'open', 'baru',
                    'MENUNGGU', 'PENDING', 'OPEN', 'BARU',
                ])->count();
            }

            $pendingPayment = 0;
            $hasTrx = Cache::rememberForever('schema_has_transaksis_v1', fn () => Schema::hasTable('transaksis'));
            if ($hasTrx) {
                $pendingPayment = Transaksi::whereIn('payment_status', [
                    'pending_verification', 'menunggu_verifikasi',
                    'PENDING_VERIFICATION', 'MENUNGGU_VERIFIKASI',
                ])->count();
            }

            return [
                'pendingSos'     => $pendingSos,
                'pendingPayment' => $pendingPayment,
            ];
        });

        $workshopStatus = [
            'is_open'      => true,
            'status_label' => 'BENGKEL BUKA',
            'jadwal_text'  => '08:00 – 17:00 WIB',
        ];
        if (class_exists(MonitoringController::class)) {
            $workshopStatus = MonitoringController::evaluateOperatingStatus();
        }

        self::$cachedSidebarTelemetry = [
            'pendingSos'     => $counts['pendingSos'],
            'pendingPayment' => $counts['pendingPayment'],
            'workshopStatus' => $workshopStatus,
        ];

        return self::$cachedSidebarTelemetry;
    }

    public function globalSearch(string $rawQuery): array
    {
        $q = trim($rawQuery);
        if (mb_strlen($q) < 2) {
            return [];
        }

        $term    = '%' . $q . '%';
        $results = [];

        $transaksis = Transaksi::with([
                'booking:id,booking_code,user_id,kendaraan_id,total_price',
                'booking.vehicle:id,plate_number',
                'booking.user:id,name',
            ])
            ->where(function ($sub) use ($term) {
                $sub->where('invoice_number', 'like', $term)
                    ->orWhere('sender_name', 'like', $term)
                    ->orWhereHas('booking', function ($b) use ($term) {
                        $b->where('booking_code', 'like', $term)
                            ->orWhereHas('vehicle', fn ($v) => $v->where('plate_number', 'like', $term));
                    });
            })
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        foreach ($transaksis as $trx) {
            $plate = strtoupper((string) ($trx->booking?->vehicle?->plate_number ?? '-'));
            $cust  = $trx->booking?->user?->name ?? 'Walk-In';
            $nom   = 'Rp ' . number_format((int) ($trx->effective_total ?? 0), 0, ',', '.');
            $stat  = strtoupper((string) ($trx->effective_payment_status ?? 'UNPAID'));

            $results[] = [
                'category' => 'TRANSAKSI & INVOICE',
                'code'     => $trx->invoice_number ?? ('TRX #' . $trx->id),
                'title'    => "{$cust} ({$plate}) • {$nom}",
                'badge'    => $stat,
                'url'      => route('superadmin.transaksi', ['inspect' => $trx->id]),
            ];
        }

        $bookings = Booking::with([
                'vehicle:id,plate_number,vehicle_name',
                'user:id,name',
            ])
            ->where(function ($sub) use ($term) {
                $sub->where('booking_code', 'like', $term)
                    ->orWhereHas('vehicle', fn ($v) => $v->where('plate_number', 'like', $term)->orWhere('vehicle_name', 'like', $term))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
            })
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        foreach ($bookings as $bk) {
            $plate = strtoupper((string) ($bk->vehicle?->plate_number ?? '-'));
            $vName = $bk->vehicle?->vehicle_name ?? 'Kendaraan';
            $owner = $bk->user?->name ?? 'Pelanggan';

            $results[] = [
                'category' => 'TIKET BOOKING & ARMADA',
                'code'     => $bk->booking_code ?? ('BK #' . $bk->id),
                'title'    => "{$plate} — {$vName} ({$owner})",
                'badge'    => strtoupper((string) ($bk->status ?? 'PENDING')),
                'url'      => route('superadmin.monitoring', ['q' => $bk->booking_code]),
            ];
        }

        $hasPhoneNumberCol = Cache::rememberForever('users_has_phone_number_v1', fn () => Schema::hasColumn('users', 'phone_number'));

        $users = User::where(function ($sub) use ($term, $hasPhoneNumberCol, $q) {
                $sub->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term);

                if ($hasPhoneNumberCol) {
                    $sub->orWhere('phone_number', 'like', $term);
                }

                if (preg_match('/(\d+)/', $q, $m)) {
                    $sub->orWhere('id', (int) $m[1]);
                }
            })
            ->orderBy('name')
            ->limit(3)
            ->get();

        foreach ($users as $usr) {
            $results[] = [
                'category' => 'PENGGUNA & OPERATOR',
                'code'     => strtoupper((string) ($usr->role ?? 'CUSTOMER')),
                'title'    => "{$usr->name} ({$usr->email})",
                'badge'    => ($usr->is_active ?? true) ? 'AKTIF' : 'NONAKTIF',
                'url'      => route('superadmin.pengguna', ['search' => $usr->email]),
            ];
        }

        $hasAudit = Cache::rememberForever('schema_has_audit_logs_v1', fn () => Schema::hasTable('audit_logs'));
        if ($hasAudit) {
            $logs = AuditLog::where(function ($sub) use ($term) {
                    $sub->where('reference_code', 'like', $term)
                        ->orWhere('action', 'like', $term)
                        ->orWhere('reason', 'like', $term);
                })
                ->orderByDesc('created_at')
                ->limit(3)
                ->get();

            foreach ($logs as $log) {
                $results[] = [
                    'category' => 'FORENSIC AUDIT LOG',
                    'code'     => $log->action ?? 'SYSTEM_LOG',
                    'title'    => ($log->reference_code ?? '-') . ' — ' . Str::limit((string) ($log->reason ?? ''), 48),
                    'badge'    => strtoupper((string) ($log->risk_level ?? 'INFO')),
                    'url'      => route('superadmin.laporan', ['search' => $log->reference_code ?: $log->action]),
                ];
            }
        }

        return $results;
    }
}
