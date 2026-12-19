<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\SosReport;
use App\Services\DailyQuotaService;
use App\Services\SuperAdmin\WorkshopMonitoringService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MonitoringController extends Controller
{
    public function __construct(
        private readonly WorkshopMonitoringService $monitoringService
    ) {}

    public static function getWorkshopHours(): array
    {
        return WorkshopMonitoringService::getWorkshopHours();
    }

    public static function getLastEntryTime(?array $cfg = null): string
    {
        return WorkshopMonitoringService::getLastEntryTime($cfg);
    }

    public static function generateDynamicTimeSlots(
        bool $isWashOnly = false,
        ?array $cfg = null,
        ?int $estimasiDurasiMenit = null
    ): array {
        return WorkshopMonitoringService::generateDynamicTimeSlots($isWashOnly, $cfg, $estimasiDurasiMenit);
    }

    public static function evaluateOperatingStatus(): array
    {
        return WorkshopMonitoringService::evaluateOperatingStatus();
    }

    public static function getSpkTemplate(): array
    {
        return WorkshopMonitoringService::getSpkTemplate();
    }

    public function index(Request $request)
    {
        if (Cache::add('bookings_expire_overdue_lock', 1, 60)) {
            Booking::expireOverdueBookings();
        }

        $todayWib = Carbon::today('Asia/Jakarta');
        $todayStr = $todayWib->toDateString();
        $appTz    = config('app.timezone', 'UTC');
        $startUtc = $todayWib->copy()->startOfDay()->setTimezone($appTz);
        $endUtc   = $todayWib->copy()->endOfDay()->setTimezone($appTz);

        $activeStatuses = [
            'pending',
            'checking',
            'confirmed',
            'checked_in',
            'in_progress',
            'processing',
            'working',
            'waiting_approval',
            'waiting_payment',
            'ready',
        ];
        $closedStatuses = [
            'paid',
            'lunas',
            'completed',
            'finished',
            'cancelled',
            'batal',
            'dibatalkan',
            'expired',
            'hangus',
        ];

        $activeBookings = Booking::with([
                'user:id,name,email,phone',
                'vehicle:id,plate_number,vehicle_name,brand,jumlah_roda',
            ])
            ->where(function ($q) use ($todayStr, $startUtc, $endUtc, $activeStatuses) {
                $q->where('booking_date', $todayStr)
                    ->orWhereBetween('created_at', [$startUtc, $endUtc])
                    ->orWhereIn('status', $activeStatuses);
            })
            ->whereNotIn('status', $closedStatuses)
            ->orderBy('created_at', 'asc')
            ->get();

        $workingStates = ['processing', 'in_progress', 'working', 'proses', 'dikerjakan'];
        $holdStates    = ['waiting_approval', 'hold', 'konfirmasi'];
        $waitingStates = ['pending', 'checking', 'confirmed', 'checked_in', 'waiting', 'menunggu'];
        $readyStates   = ['waiting_payment', 'ready', 'selesai', 'siap_bayar'];
        $pitStates     = array_merge($workingStates, $holdStates);

        $unitDiPit         = collect();
        $unitDiWash        = collect();
        $formattedBookings = collect();
        $sedangProses      = 0;
        $menungguBay       = 0;
        $holdPart          = 0;
        $siapBayar         = 0;

        foreach ($activeBookings as $b) {
            $b->setRelation('kendaraan', $b->vehicle);

            $type             = strtolower((string) ($b->booking_type ?? ''));
            $status           = strtolower((string) ($b->status ?? ''));
            $isServiceOrCombo = str_contains($type, 'servis') || str_contains($type, 'kombo') || str_contains($type, 'combo');
            $isWashOnly       = str_contains($type, 'cuci') && !str_contains($type, 'kombo') && !str_contains($type, 'combo');

            if ($isServiceOrCombo && in_array($status, $pitStates, true)) {
                $unitDiPit->push($b);
            }

            if ($isWashOnly && in_array($status, $workingStates, true)) {
                $unitDiWash->push($b);
            }

            if (in_array($status, $workingStates, true)) {
                $sedangProses++;
            } elseif (in_array($status, $waitingStates, true)) {
                $menungguBay++;
            } elseif (in_array($status, $holdStates, true)) {
                $holdPart++;
            } elseif (in_array($status, $readyStates, true)) {
                $siapBayar++;
            }

            $formattedBookings->push($this->monitoringService->formatBookingRow($b));
        }

        $sosMenunggu = $this->monitoringService->fetchPendingSos();
        $searchQuery = trim((string) $request->query('q', ''));

        $summary = [
            'total_aktif'   => $activeBookings->count(),
            'sedang_proses' => $sedangProses,
            'menunggu_bay'  => $menungguBay,
            'hold_part'     => $holdPart,
            'siap_bayar'    => $siapBayar,
            'pit_overflow'  => max(0, $unitDiPit->count() - 4),
            'wash_overflow' => max(0, $unitDiWash->count() - 4),
        ];

        $spkTemplate    = self::getSpkTemplate();
        $workshopHours  = self::getWorkshopHours();
        $workshopStatus = self::evaluateOperatingStatus();
        $previewSlots   = self::generateDynamicTimeSlots(false, $workshopHours, 90);

        if ($request->boolean('live') || $request->wantsJson()) {
            return response()->json([
                'status'          => 'ok',
                'synced_at'       => now('Asia/Jakarta')->format('H:i:s') . ' WIB',
                'workshop_status' => $workshopStatus,
                'summary'         => $summary,
                'sos'             => [
                    'count' => $sosMenunggu->count(),
                    'items' => $sosMenunggu->map(fn (object $s) => [
                        'id'               => $s->id,
                        'code'             => '#SOS-' . str_pad((string) $s->id, 4, '0', STR_PAD_LEFT),
                        'pelapor'          => $s->pelapor_name ?? 'Kasir Operasional',
                        'jenis_error'      => $s->jenis_error ?? 'Kendala Operasional',
                        'keterangan_kasir' => $s->keterangan_kasir ?? '-',
                        'transaksi_id'     => $s->transaksi_id ?? null,
                        'waktu'            => isset($s->created_at) ? Carbon::parse($s->created_at)->timezone('Asia/Jakarta')->format('H:i') . ' WIB' : '-',
                        'resolve_url'      => route('superadmin.monitoring.sos.resolve', $s->id),
                    ])->values(),
                ],
                'pits'     => $this->monitoringService->formatBaySlots($unitDiPit, 'PIT', 4),
                'washes'   => $this->monitoringService->formatBaySlots($unitDiWash, 'WASH', 4),
                'bookings' => $formattedBookings,
            ]);
        }

        return view('superadmin.02-monitoring.index', compact(
            'activeBookings',
            'formattedBookings',
            'unitDiPit',
            'unitDiWash',
            'sosMenunggu',
            'summary',
            'spkTemplate',
            'workshopHours',
            'workshopStatus',
            'previewSlots',
            'searchQuery'
        ));
    }

    public function updateOperatingHours(Request $request)
    {
        $request->validate([
            'jam_buka'           => ['required', 'date_format:H:i'],
            'jam_tutup'          => ['required', 'date_format:H:i', 'different:jam_buka'],
            'interval_menit'     => ['nullable', 'integer', 'min:30', 'max:240'],
            'buffer_tutup_menit' => ['nullable', 'integer', 'min:0', 'max:180'],
            'istirahat_aktif'    => ['nullable', 'boolean'],
            'istirahat_mulai'    => ['nullable', 'date_format:H:i'],
            'istirahat_selesai'  => ['nullable', 'date_format:H:i'],
            'mode_operasi'       => ['required', 'in:auto,force_open,force_closed'],
            'hari_buka'          => ['nullable', 'array'],
            'hari_buka.*'        => ['integer', 'between:1,7'],
            'pesan_tutup'        => ['nullable', 'string', 'max:250'],
        ], [
            'jam_tutup.different' => 'Jam tutup tidak boleh sama persis dengan jam buka.',
        ]);

        $oldHours = self::getWorkshopHours();

        $hariBuka = collect($request->input('hari_buka', [1, 2, 3, 4, 5, 6, 7]))
            ->map(fn (mixed $d) => (int) $d)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $istirahatAktif   = $request->boolean('istirahat_aktif', false);
        $istirahatMulai   = (string) ($request->input('istirahat_mulai') ?: '12:00');
        $istirahatSelesai = (string) ($request->input('istirahat_selesai') ?: '13:00');

        if ($istirahatAktif && $istirahatSelesai <= $istirahatMulai) {
            return back()->withInput()->with('error', 'Jam selesai istirahat harus lebih akhir dari jam mulai istirahat.');
        }

        $payload = [
            'jam_buka'           => (string) $request->jam_buka,
            'jam_tutup'          => (string) $request->jam_tutup,
            'interval_menit'     => (int) ($request->input('interval_menit') ?: 90),
            'buffer_tutup_menit' => (int) ($request->input('buffer_tutup_menit') !== null ? $request->input('buffer_tutup_menit') : 30),
            'istirahat_aktif'    => $istirahatAktif,
            'istirahat_mulai'    => $istirahatMulai,
            'istirahat_selesai'  => $istirahatSelesai,
            'mode_operasi'       => (string) $request->mode_operasi,
            'hari_buka'          => count($hariBuka) > 0 ? $hariBuka : [1, 2, 3, 4, 5, 6, 7],
            'pesan_tutup'        => trim((string) ($request->pesan_tutup ?: 'Bengkel sedang tutup di luar jam operasional. Layanan akan dibuka kembali sesuai jadwal.')),
        ];

        Storage::disk('local')->put('workshop_hours.json', json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        Cache::forget('workshop_hours_config_v1');

        $closedDaysZeroBased = [];
        foreach ([1, 2, 3, 4, 5, 6, 7] as $isoDay) {
            if (!in_array($isoDay, $payload['hari_buka'], true)) {
                $closedDaysZeroBased[] = ($isoDay === 7) ? 0 : $isoDay;
            }
        }

        $globalRow = DB::table('kuota_harians')->whereNull('tanggal')->orderBy('id')->first();
        if ($globalRow) {
            DB::table('kuota_harians')
                ->where('id', $globalRow->id)
                ->update([
                    'weekly_closed_days' => !empty($closedDaysZeroBased) ? implode(',', $closedDaysZeroBased) : null,
                    'updated_at'         => now(),
                ]);
        }

        DailyQuotaService::flushRequestMemo();

        $eval       = self::evaluateOperatingStatus();
        $slotsCount = count(self::generateDynamicTimeSlots(false, $payload));

        $this->recordAuditLog(
            'UPDATE_OPERATING_HOURS',
            "Owner mengatur jam operasional bengkel: Buka {$payload['jam_buka']} WIB - Tutup {$payload['jam_tutup']} WIB (Interval {$payload['interval_menit']} mnt, {$slotsCount} sesi pelanggan, Mode: {$payload['mode_operasi']}, Status saat ini: {$eval['status_label']}).",
            'WorkshopConfig',
            null,
            'JAM-OPERASI',
            ['jam_buka' => $oldHours['jam_buka'], 'jam_tutup' => $oldHours['jam_tutup'], 'mode_operasi' => $oldHours['mode_operasi']],
            ['jam_buka' => $payload['jam_buka'], 'jam_tutup' => $payload['jam_tutup'], 'mode_operasi' => $payload['mode_operasi']]
        );

        return back()->with('success', "Jadwal operasional disimpan ({$payload['jam_buka']} – {$payload['jam_tutup']} WIB • {$slotsCount} sesi aktif). Status saat ini: {$eval['status_label']}.");
    }

    public function updateSpkTemplate(Request $request)
    {
        $request->validate([
            'nama_bengkel'      => 'required|string|max:100',
            'alamat_bengkel'    => 'required|string|max:200',
            'subjudul_kop'      => 'nullable|string|max:200',
            'judul_dokumen'     => 'required|string|max:60',
            'judul_bagian_1'    => 'required|string|max:150',
            'checklist_items'   => 'required|array|min:1',
            'checklist_items.*' => 'nullable|string|max:120',
            'judul_bagian_2'    => 'required|string|max:150',
            'judul_bagian_3'    => 'required|string|max:150',
            'ttd_kiri'          => 'required|string|max:60',
            'ttd_tengah'        => 'required|string|max:60',
            'ttd_kanan'         => 'required|string|max:60',
            'catatan_kaki'      => 'nullable|string|max:250',
        ]);

        $cleanChecklist = collect($request->input('checklist_items', []))
            ->map(fn (mixed $item) => trim((string) $item))
            ->filter(fn (string $item) => $item !== '')
            ->values()
            ->all();

        if (count($cleanChecklist) === 0) {
            return back()->with('error', 'Minimal harus ada 1 item pada daftar checklist pemeriksaan SPK.');
        }

        $payload = [
            'nama_bengkel'    => trim((string) $request->nama_bengkel),
            'alamat_bengkel'  => trim((string) $request->alamat_bengkel),
            'subjudul_kop'    => trim((string) $request->subjudul_kop),
            'judul_dokumen'   => trim((string) $request->judul_dokumen),
            'judul_bagian_1'  => trim((string) $request->judul_bagian_1),
            'checklist_items' => $cleanChecklist,
            'judul_bagian_2'  => trim((string) $request->judul_bagian_2),
            'judul_bagian_3'  => trim((string) $request->judul_bagian_3),
            'ttd_kiri'        => trim((string) $request->ttd_kiri),
            'ttd_tengah'      => trim((string) $request->ttd_tengah),
            'ttd_kanan'       => trim((string) $request->ttd_kanan),
            'catatan_kaki'    => trim((string) $request->catatan_kaki),
        ];

        Storage::disk('local')->put('spk_template.json', json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        Cache::forget('workshop_spk_template_v1');

        $this->recordAuditLog(
            'UPDATE_MASTER_SPK_TEMPLATE',
            'Owner memperbarui Master Template Kertas SPK Global (' . count($cleanChecklist) . ' item checklist pemeriksaan).',
            'SpkTemplate',
            null,
            'MASTER-SPK',
            null,
            ['checklist_count' => count($cleanChecklist), 'judul_dokumen' => $payload['judul_dokumen']]
        );

        return back()->with('success', 'Master Template Kertas SPK berhasil diperbarui! Seluruh cetakan SPK pelanggan otomatis menyesuaikan.');
    }

    public function resolveSos(Request $request, int|string $sos)
    {
        $request->validate([
            'status_resolusi' => 'nullable|in:Disetujui,Ditolak',
            'catatan_owner'   => 'required|string|max:500',
        ], [
            'catatan_owner.required' => 'Instruksi / tanggapan penyelesaian dari Owner wajib diisi.',
        ]);

        $sosModel = SosReport::find($sos);
        if (!$sosModel) {
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Laporan S.O.S tidak ditemukan.'], 404);
            }
            return back()->with('error', 'Laporan S.O.S tidak ditemukan atau sudah diselesaikan.');
        }

        DB::transaction(function () use ($sosModel, $request) {
            $lockedSos = SosReport::where('id', $sosModel->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $lockedSos->status_resolusi ?? 'Menunggu';
            $keputusan = (string) ($request->input('status_resolusi') ?: 'Disetujui');

            $lockedSos->status_resolusi = $keputusan;
            $lockedSos->tanggapan_owner = trim((string) $request->catatan_owner);
            $lockedSos->save();

            $jenisError = $lockedSos->jenis_error ?? 'Kendala Operasional';
            $sosCode    = '#SOS-' . str_pad((string) $lockedSos->id, 4, '0', STR_PAD_LEFT);

            $this->recordAuditLog(
                'RESOLVE_SOS',
                "Owner memutuskan {$sosCode} ({$jenisError}) -> [{$keputusan}] dengan arahan: {$request->catatan_owner}",
                'SosReport',
                (int) $lockedSos->id,
                $sosCode,
                ['status_resolusi' => $oldStatus],
                ['status_resolusi' => $keputusan, 'tanggapan_owner' => $lockedSos->tanggapan_owner]
            );
        });

        Cache::forget('superadmin_sidebar_counts_v1');

        $keputusan = (string) ($request->input('status_resolusi') ?: 'Disetujui');
        $msg       = "Tiket S.O.S #{$sos} ditandai [{$keputusan}] dan arahan resmi langsung terkirim ke layar Kasir.";
        if ($request->wantsJson()) {
            return response()->json(['status' => 'ok', 'message' => $msg]);
        }
        return back()->with('success', $msg);
    }

    public function updateBookingStatus(Request $request, int|string $booking)
    {
        $request->validate([
            'status'          => 'required|in:pending,confirmed,checked_in,in_progress,processing,waiting_approval,waiting_payment,ready,completed,cancelled',
            'alasan_override' => 'required|string|max:300',
        ], [
            'alasan_override.required' => 'Alasan intervensi status wajib diisi untuk jejak audit.',
        ]);

        try {
            $plate = DB::transaction(function () use ($booking, $request) {
                $bookingModel = Booking::with(['vehicle', 'transaksi'])->where('id', $booking)->lockForUpdate()->firstOrFail();
                $oldStatus    = (string) $bookingModel->status;
                $newStatus    = (string) $request->status;

                if (
                    in_array(strtolower($newStatus), ['cancelled', 'batal', 'dibatalkan'], true)
                    && $bookingModel->transaksi
                    && $bookingModel->transaksi->isEnforcedLocked()
                ) {
                    throw new \RuntimeException('SPK ini memiliki transaksi LUNAS & LOCKED. Buka kunci dan sesuaikan transaksi di Modul Transaksi terlebih dahulu sebelum membatalkan.');
                }

                $bookingModel->status = $newStatus;
                $bookingModel->save();

                $closedSet   = ['cancelled', 'batal', 'dibatalkan', 'expired', 'hangus'];
                $wasInactive = in_array(strtolower($oldStatus), $closedSet, true);
                $nowInactive = in_array(strtolower($newStatus), $closedSet, true);

                if ($wasInactive !== $nowInactive) {
                    $targetDate = $bookingModel->booking_date
                        ? Carbon::parse($bookingModel->booking_date, 'Asia/Jakarta')->toDateString()
                        : Carbon::now('Asia/Jakarta')->toDateString();

                    Cache::forget("daily_quota_{$targetDate}");
                    Cache::forget("quota_date_{$targetDate}");
                    DailyQuotaService::recalculateDate($targetDate);
                }

                $unitPlate = $bookingModel->vehicle->plate_number ?? ('UNIT #' . $bookingModel->id);

                $this->recordAuditLog(
                    'OVERRIDE_SPK_STATUS',
                    "Owner mengubah status SPK {$unitPlate} dari [{$oldStatus}] menjadi [{$newStatus}]. Alasan: {$request->alasan_override}",
                    'Booking',
                    (int) $bookingModel->id,
                    $bookingModel->booking_code ?? $unitPlate,
                    ['status' => $oldStatus],
                    ['status' => $newStatus]
                );

                return $unitPlate;
            });
        } catch (\RuntimeException $e) {
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $msg = "Status SPK kendaraan {$plate} diperbarui ke " . strtoupper($request->status) . ".";
        if ($request->wantsJson()) {
            return response()->json(['status' => 'ok', 'message' => $msg]);
        }
        return back()->with('success', $msg);
    }

    public function updateSpk(Request $request, int|string $booking)
    {
        $request->validate([
            'booking_type'    => 'required|in:Servis,Cuci,Combo,Kombo',
            'complaint'       => 'nullable|string|max:1000',
            'mechanic_notes'  => 'nullable|string|max:1000',
            'total_price'     => 'nullable|numeric|min:0',
            'alasan_edit_spk' => 'required|string|max:300',
        ]);

        try {
            $plate = DB::transaction(function () use ($booking, $request) {
                $bookingModel = Booking::with(['vehicle', 'items', 'transaksi'])->where('id', $booking)->lockForUpdate()->firstOrFail();

                if ($request->filled('total_price') && $bookingModel->transaksi && $bookingModel->transaksi->isEnforcedLocked()) {
                    throw new \RuntimeException('Transaksi untuk SPK ini sudah berstatus LUNAS & LOCKED. Buka kunci di Modul Transaksi terlebih dahulu sebelum mengubah nominal.');
                }

                $normalizedType = $request->booking_type === 'Kombo' ? 'Combo' : $request->booking_type;
                $oldData        = [
                    'booking_type' => $bookingModel->booking_type,
                    'total_price'  => (int) ($bookingModel->total_price ?? 0),
                ];

                $typeChanged = strcasecmp((string) $bookingModel->booking_type, $normalizedType) !== 0;

                $bookingModel->booking_type = $normalizedType;
                $bookingModel->complaint    = $request->complaint;

                if ($request->filled('total_price')) {
                    $newTotal    = max(0, (int) $request->total_price);
                    $taxRate     = (float) ($bookingModel->tax_rate ?? 0);
                    $existingTax = (int) ($bookingModel->tax_amount ?? 0);

                    if ($existingTax > 0 && $taxRate > 0) {
                        $newSub    = (int) round($newTotal / (1 + ($taxRate / 100)));
                        $taxAmount = $newTotal - $newSub;
                    } else {
                        $newSub    = $newTotal;
                        $taxAmount = 0;
                    }

                    $bookingModel->subtotal_services = $newSub;
                    $bookingModel->tax_amount        = $taxAmount;
                    $bookingModel->total_price       = $newTotal;

                    $approvedItems = $bookingModel->items->where('approval_status', 'approved');
                    if ($approvedItems->count() === 1) {
                        $singleItem               = $approvedItems->first();
                        $singleItem->agreed_price = $newSub;
                        $singleItem->save();
                    } elseif ($approvedItems->isEmpty() && $newSub > 0) {
                        BookingItem::create([
                            'booking_id'      => $bookingModel->id,
                            'layanan_id'      => $bookingModel->layanan_id,
                            'item_name'       => 'Paket ' . ucfirst($normalizedType),
                            'item_type'       => $normalizedType === 'Cuci' ? 'wash' : 'service',
                            'agreed_price'    => $newSub,
                            'mechanic_note'   => '[OVERRIDE_OWNER] Disesuaikan oleh SuperAdmin',
                            'approval_status' => 'approved',
                            'responded_at'    => now(),
                        ]);
                    }
                }

                $bookingModel->save();

                if ($typeChanged && $bookingModel->booking_date) {
                    $targetDate = Carbon::parse($bookingModel->booking_date, 'Asia/Jakarta')->toDateString();
                    Cache::forget("daily_quota_{$targetDate}");
                    Cache::forget("quota_date_{$targetDate}");
                    DailyQuotaService::recalculateDate($targetDate);
                }

                $unitPlate = $bookingModel->vehicle->plate_number ?? ('UNIT #' . $bookingModel->id);

                $this->recordAuditLog(
                    'EDIT_SPK_CONTENT',
                    "Owner mengedit SPK {$unitPlate}. Alasan: {$request->alasan_edit_spk}",
                    'Booking',
                    (int) $bookingModel->id,
                    $bookingModel->booking_code ?? $unitPlate,
                    $oldData,
                    ['booking_type' => $bookingModel->booking_type, 'total_price' => (int) ($bookingModel->total_price ?? 0)]
                );

                return $unitPlate;
            });
        } catch (\RuntimeException $e) {
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $msg = "Isi SPK {$plate} berhasil diperbarui.";
        if ($request->filled('mechanic_notes')) {
            $msg .= ' Catatan: kolom mechanic_notes belum tersedia di tabel bookings sehingga catatan mekanik tidak disimpan.';
        }

        if ($request->wantsJson()) {
            return response()->json(['status' => 'ok', 'message' => $msg]);
        }
        return back()->with('success', $msg);
    }

    public function printSpk(int|string $booking)
    {
        $booking = Booking::with(['user', 'vehicle', 'items'])->findOrFail($booking);
        $booking->setRelation('kendaraan', $booking->vehicle);
        return view('kasir.transaksi.spk', compact('booking'));
    }

    public function formatBaySlots(Collection $collection, string $prefix, int $totalSlots): array
    {
        return $this->monitoringService->formatBaySlots($collection, $prefix, $totalSlots);
    }

    public function formatBookingRow(Booking $b): array
    {
        return $this->monitoringService->formatBookingRow($b);
    }

    private function recordAuditLog(
        string $action,
        string $description,
        string $targetType = 'Monitoring',
        ?int $targetId = null,
        ?string $referenceCode = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        $actorId = Auth::guard('superadmin')->id() ?? Auth::id();

        AuditLog::record(
            $action,
            $targetType,
            $targetId,
            $referenceCode,
            $oldValues,
            $newValues,
            $description,
            $actorId
        );
    }
}
