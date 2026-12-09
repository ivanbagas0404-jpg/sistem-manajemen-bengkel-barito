<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\SosReport;
use App\Services\DailyQuotaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class MonitoringController extends Controller
{
    /**
     * Ambil Konfigurasi Jam Buka, Jam Tutup, Interval Sesi & Jam Istirahat Bengkel (Di-cache 60 detik)
     */
    public static function getWorkshopHours(): array
    {
        return Cache::remember('workshop_hours_config_v1', 60, function () {
            $defaults = [
                'jam_buka'           => '08:00',
                'jam_tutup'          => '17:00',
                'interval_menit'     => 90,
                'buffer_tutup_menit' => 30,
                'istirahat_aktif'    => false,
                'istirahat_mulai'    => '12:00',
                'istirahat_selesai'  => '13:00',
                'mode_operasi'       => 'auto', // auto | force_open | force_closed
                'hari_buka'          => [1, 2, 3, 4, 5, 6, 7],
                'pesan_tutup'        => 'Bengkel sedang tutup di luar jam operasional. Layanan akan dibuka kembali sesuai jadwal.',
            ];

            if (Storage::disk('local')->exists('workshop_hours.json')) {
                $saved = json_decode((string) Storage::disk('local')->get('workshop_hours.json'), true);
                if (is_array($saved)) {
                    $merged                       = array_merge($defaults, $saved);
                    $merged['interval_menit']     = max(30, min(240, (int) ($merged['interval_menit'] ?? 90)));
                    $merged['buffer_tutup_menit'] = max(0, min(180, (int) ($merged['buffer_tutup_menit'] ?? 30)));
                    $merged['istirahat_aktif']    = (bool) ($merged['istirahat_aktif'] ?? false);
                    return $merged;
                }
            }

            return $defaults;
        });
    }

    /**
     * Hitung Batas Jam Masuk Terakhir (Last-Entry Cutoff) dari Jam Tutup & Buffer
     */
    public static function getLastEntryTime(?array $cfg = null): string
    {
        $cfg       = $cfg ?? self::getWorkshopHours();
        $jamBuka   = (string) ($cfg['jam_buka'] ?? '08:00');
        $jamTutup  = (string) ($cfg['jam_tutup'] ?? '17:00');
        $bufferMin = max(0, (int) ($cfg['buffer_tutup_menit'] ?? 30));

        try {
            $openCarbon  = Carbon::createFromFormat('H:i', $jamBuka, 'Asia/Jakarta');
            $closeCarbon = Carbon::createFromFormat('H:i', $jamTutup, 'Asia/Jakarta');

            if ($closeCarbon->lte($openCarbon)) {
                $closeCarbon->addDay();
            }

            $cutoff = $closeCarbon->copy()->subMinutes($bufferMin);
            return $cutoff->lt($openCarbon) ? $openCarbon->format('H:i') : $cutoff->format('H:i');
        } catch (\Throwable $e) {
            return '16:30';
        }
    }

    /**
     * Generator Otomatis Daftar Sesi Kedatangan Pelanggan Berdasarkan Pengaturan SuperAdmin
     */
    public static function generateDynamicTimeSlots(
        bool $isWashOnly = false,
        ?array $cfg = null,
        ?int $estimasiDurasiMenit = null
    ): array {
        $cfg            = $cfg ?? self::getWorkshopHours();
        $jamBuka        = (string) ($cfg['jam_buka'] ?? '08:00');
        $jamTutup       = (string) ($cfg['jam_tutup'] ?? '17:00');
        $intervalMenit  = max(30, (int) ($cfg['interval_menit'] ?? 90));
        $lastEntryStr   = self::getLastEntryTime($cfg);
        $istirahatAktif = (bool) ($cfg['istirahat_aktif'] ?? false);
        $istirahatMulai = (string) ($cfg['istirahat_mulai'] ?? '12:00');
        $istirahatAkhir = (string) ($cfg['istirahat_selesai'] ?? '13:00');
        $durasi         = $estimasiDurasiMenit ?? ($isWashOnly ? 30 : 90);
        $slotCapacity   = $isWashOnly ? 4 : 3;

        try {
            $cursor      = Carbon::createFromFormat('H:i', $jamBuka, 'Asia/Jakarta');
            $closeCarbon = Carbon::createFromFormat('H:i', $jamTutup, 'Asia/Jakarta');
            $cutoff      = Carbon::createFromFormat('H:i', $lastEntryStr, 'Asia/Jakarta');

            if ($closeCarbon->lte($cursor)) {
                $closeCarbon->addDay();
            }
            if ($cutoff->lt($cursor)) {
                $cutoff = $closeCarbon->copy();
            }

            $breakStart = $istirahatAktif ? Carbon::createFromFormat('H:i', $istirahatMulai, 'Asia/Jakarta') : null;
            $breakEnd   = $istirahatAktif ? Carbon::createFromFormat('H:i', $istirahatAkhir, 'Asia/Jakarta') : null;

            $slots = [];
            $index = 1;

            while ($cursor->lte($cutoff) && $index <= 24) {
                if ($istirahatAktif && $breakStart && $breakEnd && $breakEnd->gt($breakStart)) {
                    if ($cursor->gte($breakStart) && $cursor->lt($breakEnd)) {
                        $cursor = $breakEnd->copy();
                        if ($cursor->gt($cutoff)) {
                            break;
                        }
                    }
                }

                $jamStr    = $cursor->format('H:i');
                $hourInt   = (int) $cursor->format('H');
                $periodLbl = match (true) {
                    $hourInt < 11 => 'Sesi Pagi',
                    $hourInt < 15 => 'Sesi Siang',
                    $hourInt < 18 => 'Sesi Sore',
                    default       => 'Sesi Malam',
                };

                $finishCarbon = $cursor->copy()->addMinutes($durasi);

                $slots[] = [
                    'code'         => 'SLOT_' . str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                    'jam'          => $jamStr,
                    'label'        => $periodLbl . ' ' . $index,
                    'capacity'     => $slotCapacity,
                    'finish_at'    => $finishCarbon->format('H:i'),
                    'over_closing' => $finishCarbon->gt($closeCarbon),
                ];

                $cursor->addMinutes($intervalMenit);
                $index++;
            }

            if (!empty($slots)) {
                return $slots;
            }
        } catch (\Throwable $e) {
            // Fallback
        }

        return [
            ['code' => 'SLOT_01', 'jam' => $jamBuka, 'label' => 'Sesi 1', 'capacity' => $slotCapacity, 'finish_at' => $jamBuka, 'over_closing' => false],
        ];
    }

    /**
     * Evaluasi Otomatis Status Bengkel (BUKA / TUTUP) Berdasarkan Jam & Hari Libur Super Admin
     */
    public static function evaluateOperatingStatus(): array
    {
        $cfg     = self::getWorkshopHours();
        $nowWib  = Carbon::now('Asia/Jakarta');
        $curTime = $nowWib->format('H:i');
        $dayIso  = $nowWib->dayOfWeekIso;

        $jamBuka       = (string) ($cfg['jam_buka'] ?? '08:00');
        $jamTutup      = (string) ($cfg['jam_tutup'] ?? '17:00');
        $lastEntryTime = self::getLastEntryTime($cfg);
        $mode          = (string) ($cfg['mode_operasi'] ?? 'auto');
        $hariBuka      = array_map('intval', (array) ($cfg['hari_buka'] ?? [1, 2, 3, 4, 5, 6, 7]));

        $isDayActive = in_array($dayIso, $hariBuka, true);

        $isQuotaHolidayClosed = false;
        if ($mode === 'auto' && class_exists(DailyQuotaService::class)) {
            try {
                $todayQuota = DailyQuotaService::getQuotaForDate($nowWib->toDateString());
                if (isset($todayQuota['is_open']) && !(bool) $todayQuota['is_open']) {
                    $isQuotaHolidayClosed = true;
                }
            } catch (\Throwable $e) {
                // Abaikan jika tabel belum siap
            }
        }

        if ($jamBuka <= $jamTutup) {
            $isWithinHours = ($curTime >= $jamBuka && $curTime < $jamTutup);
        } else {
            $isWithinHours = ($curTime >= $jamBuka || $curTime < $jamTutup);
        }

        $isBreakNow = false;
        if (!empty($cfg['istirahat_aktif']) && !empty($cfg['istirahat_mulai']) && !empty($cfg['istirahat_selesai'])) {
            $bStart = (string) $cfg['istirahat_mulai'];
            $bEnd   = (string) $cfg['istirahat_selesai'];
            if ($bStart < $bEnd && $curTime >= $bStart && $curTime < $bEnd) {
                $isBreakNow = true;
            }
        }

        if ($mode === 'force_open') {
            $isOpen    = true;
            $modeLabel = 'OVERTIME OVERRIDE';
            $infoText  = "Dibuka manual oleh Super Admin • Jadwal reguler {$jamBuka} – {$jamTutup} WIB";
        } elseif ($mode === 'force_closed') {
            $isOpen    = false;
            $modeLabel = 'EMERGENCY LOCK';
            $infoText  = $cfg['pesan_tutup'];
        } else {
            $isOpen    = $isDayActive && !$isQuotaHolidayClosed && $isWithinHours;
            $modeLabel = 'AUTO SCHEDULE';
            if ($isOpen && $isBreakNow) {
                $infoText = "Sedang jeda istirahat ({$cfg['istirahat_mulai']} – {$cfg['istirahat_selesai']} WIB) • Tutup pukul {$jamTutup} WIB";
            } elseif ($isOpen) {
                $infoText = "Sistem aktif otomatis • Last entry {$lastEntryTime} WIB • Tutup pukul {$jamTutup} WIB";
            } elseif ($isQuotaHolidayClosed || !$isDayActive) {
                $infoText = "Hari libur operasional • Buka kembali sesuai jadwal pukul {$jamBuka} WIB";
            } else {
                $infoText = "Di luar jam operasional ({$jamBuka} – {$jamTutup} WIB) • Buka otomatis pukul {$jamBuka} WIB";
            }
        }

        return [
            'is_open'           => $isOpen,
            'is_break_now'      => $isBreakNow,
            'status_code'       => $isOpen ? 'OPEN' : 'CLOSED',
            'status_label'      => $isOpen ? 'BENGKEL BUKA' : 'BENGKEL TUTUP',
            'mode'              => $mode,
            'mode_label'        => $modeLabel,
            'jam_buka'          => $jamBuka,
            'jam_tutup'         => $jamTutup,
            'last_entry_time'   => $lastEntryTime,
            'interval_menit'    => (int) ($cfg['interval_menit'] ?? 90),
            'istirahat_aktif'   => (bool) ($cfg['istirahat_aktif'] ?? false),
            'istirahat_mulai'   => (string) ($cfg['istirahat_mulai'] ?? '12:00'),
            'istirahat_selesai' => (string) ($cfg['istirahat_selesai'] ?? '13:00'),
            'jadwal_text'       => "{$jamBuka} – {$jamTutup} WIB",
            'hari_buka'         => $hariBuka,
            'pesan'             => $infoText,
            'pesan_tutup'       => $cfg['pesan_tutup'],
            'server_time'       => $nowWib->format('H:i:s') . ' WIB',
        ];
    }

    /**
     * Ambil Konfigurasi Master Template Kertas SPK Global (Di-cache 300 detik)
     */
    public static function getSpkTemplate(): array
    {
        return Cache::remember('workshop_spk_template_v1', 300, function () {
            $defaults = [
                'nama_bengkel'    => 'AUTO BARITO GARAGE',
                'alamat_bengkel'  => 'Jl. Imogiri Timur Km 7.5, Banguntapan, Bantul, DIY',
                'subjudul_kop'    => 'Layanan Servis Mekanikal, Tune-Up, Understeel & Cuci Ekspres',
                'judul_dokumen'   => 'S.P.K MEKANIK',
                'judul_bagian_1'  => 'I. Checklist Pemeriksaan Awal & Kelengkapan Unit (Diisi Saat Penerimaan)',
                'checklist_items' => [
                    'Kondisi Bodi / Cat (Baret / Penyok)',
                    'Lampu Utama, Sein & Rem',
                    'Level & Kondisi Oli Mesin',
                    'Air Radiator / Coolant & Reservoir',
                    'Minyak Rem & Minyak Kopling',
                    'Kondisi & Tekanan Angin Ban',
                    'Kaca, Wiper & Air Washer',
                    'Aki / Tegangan Kelistrikan',
                    'STNK & Buku Servis Kendaraan',
                    'Barang Berharga di Kabin (Kosong/Ada)',
                ],
                'judul_bagian_2'  => 'II. Rincian Tindakan Mekanik & Kebutuhan Sparepart (Wajib Konfirmasi Kasir/Pelanggan)',
                'judul_bagian_3'  => 'III. Catatan Hasil Pemeriksaan Akhir / Rekomendasi Servis Berikutnya:',
                'ttd_kiri'        => 'Kasir / Service Advisor',
                'ttd_tengah'      => 'Mekanik Pelaksana',
                'ttd_kanan'       => 'Pemilik / Pelanggan',
                'catatan_kaki'    => 'Dokumen SPK Resmi Auto Barito Garage • Harap simpan sebagai bukti serah terima kendaraan.',
            ];

            if (Storage::disk('local')->exists('spk_template.json')) {
                $saved = json_decode((string) Storage::disk('local')->get('spk_template.json'), true);
                if (is_array($saved)) {
                    return array_merge($defaults, $saved);
                }
            }

            return $defaults;
        });
    }

    /**
     * Halaman Utama 02. Monitoring Aktivitas + Endpoint JSON Live Sync 5 Detik
     */
    public function index(Request $request)
    {
        Booking::expireOverdueBookings();

        $todayWib  = Carbon::today('Asia/Jakarta');
        $todayStr  = $todayWib->toDateString();
        $appTz     = config('app.timezone', 'UTC');
        $startUtc  = $todayWib->copy()->startOfDay()->setTimezone($appTz);
        $endUtc    = $todayWib->copy()->endOfDay()->setTimezone($appTz);

        $activeStatuses = [
            'pending', 'confirmed', 'checked_in',
            'in_progress', 'processing', 'working',
            'waiting_approval', 'waiting_payment', 'ready',
            'PENDING', 'CONFIRMED', 'CHECKED_IN',
            'IN_PROGRESS', 'PROCESSING', 'WAITING_APPROVAL', 'WAITING_PAYMENT', 'READY',
        ];
        $closedStatuses = [
            'paid', 'lunas', 'completed', 'finished', 'cancelled', 'batal', 'expired',
            'PAID', 'LUNAS', 'COMPLETED', 'FINISHED', 'CANCELLED', 'BATAL', 'EXPIRED',
        ];

        $activeBookings = Booking::with([
                'user:id,name,email,phone',
                'vehicle:id,plate_number,vehicle_name,vehicle_type,jumlah_roda,wheel_type',
            ])
            ->where(function ($q) use ($todayStr, $startUtc, $endUtc, $activeStatuses) {
                $q->where('booking_date', $todayStr)
                    ->orWhereBetween('created_at', [$startUtc, $endUtc])
                    ->orWhereIn('status', $activeStatuses);
            })
            ->whereNotIn('status', $closedStatuses)
            ->orderBy('created_at', 'asc')
            ->get();

        // Unit di Pit Hoist (Servis & Kombo)
        $unitDiPit = $activeBookings->filter(function (Booking $b) {
            $type             = strtolower((string) ($b->booking_type ?? ''));
            $status           = strtolower((string) ($b->status ?? ''));
            $isServiceOrCombo = str_contains($type, 'servis') || str_contains($type, 'kombo') || str_contains($type, 'combo');
            $isWorking        = in_array($status, ['processing', 'in_progress', 'working', 'proses', 'dikerjakan', 'waiting_approval', 'hold', 'konfirmasi'], true);
            return $isServiceOrCombo && $isWorking;
        })->values();

        // Unit di Bay Cuci (Cuci Saja)
        $unitDiWash = $activeBookings->filter(function (Booking $b) {
            $type       = strtolower((string) ($b->booking_type ?? ''));
            $status     = strtolower((string) ($b->status ?? ''));
            $isWashOnly = str_contains($type, 'cuci') && !str_contains($type, 'kombo') && !str_contains($type, 'combo');
            $isWorking  = in_array($status, ['processing', 'in_progress', 'working', 'proses', 'dikerjakan'], true);
            return $isWashOnly && $isWorking;
        })->values();

        $sosMenunggu = $this->fetchPendingSos();

        $summary = [
            'total_aktif'   => $activeBookings->count(),
            'sedang_proses' => $activeBookings->filter(fn (Booking $b) => in_array(strtolower((string) $b->status), ['processing', 'in_progress', 'working', 'proses', 'dikerjakan'], true))->count(),
            'menunggu_bay'  => $activeBookings->filter(fn (Booking $b) => in_array(strtolower((string) $b->status), ['pending', 'confirmed', 'checked_in', 'waiting', 'menunggu'], true))->count(),
            'hold_part'     => $activeBookings->filter(fn (Booking $b) => in_array(strtolower((string) $b->status), ['waiting_approval', 'hold', 'konfirmasi'], true))->count(),
            'siap_bayar'    => $activeBookings->filter(fn (Booking $b) => in_array(strtolower((string) $b->status), ['waiting_payment', 'ready', 'selesai', 'siap_bayar'], true))->count(),
            'pit_overflow'  => max(0, $unitDiPit->count() - 4),
            'wash_overflow' => max(0, $unitDiWash->count() - 4),
        ];

        $formattedBookings = $activeBookings->map(fn (Booking $b) => $this->formatBookingRow($b))->values();
        $spkTemplate       = self::getSpkTemplate();
        $workshopHours     = self::getWorkshopHours();
        $workshopStatus    = self::evaluateOperatingStatus();
        $previewSlots      = self::generateDynamicTimeSlots(false, $workshopHours, 90);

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
                'pits'            => $this->formatBaySlots($unitDiPit, 'PIT', 4),
                'washes'          => $this->formatBaySlots($unitDiWash, 'WASH', 4),
                'bookings'        => $formattedBookings,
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
            'previewSlots'
        ));
    }

    /**
     * Simpan Pengaturan Jam Buka, Jam Tutup, Interval Sesi & Jam Istirahat Otomatis
     */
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

        $hasWeeklyCol = Cache::rememberForever('kuota_has_weekly_closed_v1', function () {
            return Schema::hasTable('kuota_harians') && Schema::hasColumn('kuota_harians', 'weekly_closed_days');
        });

        if ($hasWeeklyCol) {
            $closedDaysZeroBased = [];
            foreach ([1, 2, 3, 4, 5, 6, 7] as $isoDay) {
                if (!in_array($isoDay, $payload['hari_buka'], true)) {
                    $closedDaysZeroBased[] = ($isoDay === 7) ? 0 : $isoDay;
                }
            }
            $globalRow = DB::table('kuota_harians')->whereNull('tanggal')->first();
            if ($globalRow) {
                DB::table('kuota_harians')
                    ->where('id', $globalRow->id)
                    ->update([
                        'weekly_closed_days' => !empty($closedDaysZeroBased) ? implode(',', $closedDaysZeroBased) : null,
                        'updated_at'         => now('Asia/Jakarta'),
                    ]);
            }
        }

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

    /**
     * Simpan Perubahan Master Template Kertas SPK Global
     */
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

    /**
     * Selesaikan / Putuskan Laporan S.O.S dari Kasir
     */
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

        $oldStatus = $sosModel->status_resolusi ?? 'Menunggu';
        $keputusan = (string) ($request->input('status_resolusi') ?: 'Disetujui');

        $sosModel->status_resolusi = $keputusan;
        $sosModel->tanggapan_owner = trim((string) $request->catatan_owner);
        $sosModel->save();

        $jenisError = $sosModel->jenis_error ?? 'Kendala Operasional';
        $sosCode    = '#SOS-' . str_pad((string) $sosModel->id, 4, '0', STR_PAD_LEFT);

        $this->recordAuditLog(
            'RESOLVE_SOS',
            "Owner memutuskan {$sosCode} ({$jenisError}) -> [{$keputusan}] dengan arahan: {$request->catatan_owner}",
            'SosReport',
            (int) $sosModel->id,
            $sosCode,
            ['status_resolusi' => $oldStatus],
            ['status_resolusi' => $keputusan, 'tanggapan_owner' => $sosModel->tanggapan_owner]
        );

        $msg = "Tiket S.O.S #{$sos} ditandai [{$keputusan}] dan arahan resmi langsung terkirim ke layar Kasir.";
        if ($request->wantsJson()) {
            return response()->json(['status' => 'ok', 'message' => $msg]);
        }
        return back()->with('success', $msg);
    }

    /**
     * Supervisi Owner: Ubah / Override / Quick-Dispatch Status SPK Kendaraan (Mendukung Form & AJAX)
     */
    public function updateBookingStatus(Request $request, int|string $booking)
    {
        $request->validate([
            'status'          => 'required|in:pending,confirmed,checked_in,in_progress,processing,waiting_approval,waiting_payment,ready,completed,cancelled',
            'alasan_override' => 'required|string|max:300',
        ], [
            'alasan_override.required' => 'Alasan intervensi status wajib diisi untuk jejak audit.',
        ]);

        $bookingModel         = Booking::with('vehicle')->findOrFail($booking);
        $oldStatus            = (string) $bookingModel->status;
        $bookingModel->status = (string) $request->status;
        $bookingModel->save();

        // Sinkronkan counter kuota harian jika tiket dibatalkan atau diaktifkan kembali
        if (
            in_array(strtolower($oldStatus), ['cancelled', 'batal', 'expired'], true)
            !== in_array(strtolower($bookingModel->status), ['cancelled', 'batal', 'expired'], true)
        ) {
            $targetDate = $bookingModel->booking_date
                ? Carbon::parse($bookingModel->booking_date, 'Asia/Jakarta')->toDateString()
                : now('Asia/Jakarta')->toDateString();
            DailyQuotaService::recordUsage($targetDate, (string) ($bookingModel->booking_type ?? 'servis'));
        }

        $plate = $bookingModel->vehicle->plate_number ?? ('UNIT #' . $bookingModel->id);

        $this->recordAuditLog(
            'OVERRIDE_SPK_STATUS',
            "Owner mengubah status SPK {$plate} dari [{$oldStatus}] menjadi [{$request->status}]. Alasan: {$request->alasan_override}",
            'Booking',
            (int) $bookingModel->id,
            $bookingModel->booking_code ?? $plate,
            ['status' => $oldStatus],
            ['status' => $bookingModel->status]
        );

        $msg = "Status SPK kendaraan {$plate} diperbarui ke " . strtoupper($request->status) . ".";
        if ($request->wantsJson()) {
            return response()->json(['status' => 'ok', 'message' => $msg]);
        }
        return back()->with('success', $msg);
    }

    /**
     * Edit Isi SPK Per Kendaraan (Mendukung Form & AJAX)
     */
    public function updateSpk(Request $request, int|string $booking)
    {
        $request->validate([
            'booking_type'    => 'required|string|max:100',
            'complaint'       => 'nullable|string|max:1000',
            'mechanic_notes'  => 'nullable|string|max:1000',
            'total_price'     => 'nullable|numeric|min:0',
            'alasan_edit_spk' => 'required|string|max:300',
        ]);

        $bookingModel = Booking::with(['vehicle', 'items'])->findOrFail($booking);
        $oldData      = [
            'booking_type' => $bookingModel->booking_type,
            'total_price'  => (int) ($bookingModel->total_price ?? 0),
        ];

        $bookingModel->booking_type = $request->booking_type;
        $bookingModel->complaint    = $request->complaint;

        if ($request->filled('total_price')) {
            $newTotal  = max(0, (int) $request->total_price);
            $taxAmount = (int) ($bookingModel->tax_amount ?? 0);
            $newSub    = max(0, $newTotal - $taxAmount);

            $bookingModel->subtotal_services = $newSub;
            $bookingModel->total_price       = $newTotal;

            // Sinkronkan BookingItem dasar agar Kasir recalculateTotals() tidak menimpa edit SuperAdmin
            $approvedItems = $bookingModel->items->where('approval_status', 'approved');
            if ($approvedItems->count() === 1) {
                $singleItem               = $approvedItems->first();
                $singleItem->agreed_price = $newSub;
                $singleItem->save();
            } elseif ($approvedItems->isEmpty() && $newSub > 0) {
                BookingItem::create([
                    'booking_id'      => $bookingModel->id,
                    'layanan_id'      => $bookingModel->layanan_id,
                    'item_name'       => 'Paket ' . ucfirst((string) $request->booking_type),
                    'item_type'       => str_contains(strtolower((string) $request->booking_type), 'cuci') && !str_contains(strtolower((string) $request->booking_type), 'kombo') ? 'wash' : 'service',
                    'agreed_price'    => $newSub,
                    'mechanic_note'   => '[OVERRIDE_OWNER] Disesuaikan oleh SuperAdmin',
                    'approval_status' => 'approved',
                    'responded_at'    => now(),
                ]);
            }
        }

        $noteCol = Cache::rememberForever('bookings_mechanic_note_col_v1', function () {
            foreach (['mechanic_notes', 'notes', 'catatan_mekanik'] as $col) {
                if (Schema::hasColumn('bookings', $col)) {
                    return $col;
                }
            }
            return null;
        });

        if ($noteCol !== null) {
            $bookingModel->{$noteCol} = $request->mechanic_notes;
        }

        $bookingModel->save();
        $plate = $bookingModel->vehicle->plate_number ?? ('UNIT #' . $bookingModel->id);

        $this->recordAuditLog(
            'EDIT_SPK_CONTENT',
            "Owner mengedit SPK {$plate}. Alasan: {$request->alasan_edit_spk}",
            'Booking',
            (int) $bookingModel->id,
            $bookingModel->booking_code ?? $plate,
            $oldData,
            ['booking_type' => $bookingModel->booking_type, 'total_price' => (int) ($bookingModel->total_price ?? 0)]
        );

        $msg = "Isi SPK {$plate} berhasil diperbarui.";
        if ($request->wantsJson()) {
            return response()->json(['status' => 'ok', 'message' => $msg]);
        }
        return back()->with('success', $msg);
    }

    /**
     * Cetak Kertas SPK A4 Per Kendaraan
     */
    public function printSpk(int|string $booking)
    {
        $booking = Booking::with(['user', 'vehicle', 'items'])->findOrFail($booking);
        $booking->setRelation('kendaraan', $booking->vehicle);
        return view('kasir.transaksi.spk', compact('booking'));
    }

    /**
     * Helper: Format 4 Slot Pit atau 4 Slot Wash untuk JSON Live Sync
     */
    public function formatBaySlots(Collection $collection, string $prefix, int $totalSlots): array
    {
        $slots = [];
        for ($i = 0; $i < $totalSlots; $i++) {
            /** @var Booking|null $item */
            $item      = $collection->get($i);
            $statusRaw = strtolower((string) ($item->status ?? ''));
            $group     = in_array($statusRaw, ['waiting_approval', 'hold', 'konfirmasi'], true) ? 'waiting_approval' : 'in_progress';

            $slots[] = [
                'slot'           => sprintf('%s 0%d', $prefix, $i + 1),
                'active'         => (bool) $item,
                'booking_id'     => $item->id ?? null,
                'spk_code'       => $item ? ($item->booking_code ?? ('SPK-' . str_pad((string) $item->id, 4, '0', STR_PAD_LEFT))) : null,
                'plate'          => $item->vehicle->plate_number ?? ($prefix === 'PIT' ? 'BAY TERSEDIA' : 'JALUR TERSEDIA'),
                'unit'           => $item->vehicle->vehicle_name ?? ($prefix === 'PIT' ? 'Siap Menerima Unit Servis' : 'Siap Cuci Kendaraan'),
                'wheel'          => strtoupper((string) ($item->vehicle->vehicle_type ?? 'R4')),
                'customer'       => $item->user->name ?? '-',
                'layanan'        => $item->booking_type ?? '-',
                'complaint'      => $item->complaint ?? '',
                'mechanic_notes' => $item->mechanic_notes ?? ($item->notes ?? ($item->catatan_mekanik ?? '')),
                'total_price'    => (int) ($item->total_price ?? 0),
                'status_group'   => $group,
                'status'         => $item
                    ? ($group === 'waiting_approval' ? 'HOLD PART' : ($prefix === 'PIT' ? 'ON BAY' : 'WASHING'))
                    : 'STANDBY',
                'durasi'         => $item && $item->updated_at
                    ? Carbon::parse($item->updated_at)->timezone('Asia/Jakarta')->diffForHumans(['parts' => 2, 'short' => true])
                    : '-',
                'update_url'     => $item ? route('superadmin.monitoring.booking.status', $item->id) : '',
                'spk_edit_url'   => $item ? route('superadmin.monitoring.booking.spk_update', $item->id) : '',
                'spk_print_url'  => $item ? route('superadmin.monitoring.booking.spk_print', $item->id) : '',
            ];
        }
        return $slots;
    }

    /**
     * Helper: Format Satu Baris Tabel Antrean & SPK Live
     */
    public function formatBookingRow(Booking $b): array
    {
        $statusRaw = strtolower((string) ($b->status ?? 'pending'));
        $group     = match (true) {
            in_array($statusRaw, ['processing', 'in_progress', 'working', 'proses', 'dikerjakan'], true)   => 'in_progress',
            in_array($statusRaw, ['waiting_approval', 'hold', 'konfirmasi'], true)                        => 'waiting_approval',
            in_array($statusRaw, ['waiting_payment', 'ready', 'completed', 'selesai', 'siap_bayar'], true) => 'ready',
            default                                                                                       => 'pending',
        };

        $label = match ($group) {
            'in_progress'      => 'Dikerjakan',
            'waiting_approval' => 'Hold Part',
            'ready'            => 'Siap Bayar',
            default            => 'Menunggu',
        };

        $typeLower = strtolower((string) ($b->booking_type ?? 'servis'));
        $bayTarget = (str_contains($typeLower, 'cuci') && !str_contains($typeLower, 'kombo') && !str_contains($typeLower, 'combo'))
            ? 'WASH'
            : 'PIT';

        $rawPhone = (string) ($b->user->phone ?? $b->user->phone_number ?? '-');
        $waDigits = preg_replace('/[^0-9]/', '', $rawPhone);
        if (str_starts_with($waDigits, '0')) {
            $waDigits = '62' . substr($waDigits, 1);
        }

        return [
            'id'             => $b->id,
            'spk_code'       => $b->booking_code ?? ('SPK-' . str_pad((string) $b->id, 4, '0', STR_PAD_LEFT)),
            'waktu_masuk'    => optional($b->created_at)->timezone('Asia/Jakarta')->format('H:i') . ' WIB',
            'durasi'         => $b->created_at ? $b->created_at->timezone('Asia/Jakarta')->diffForHumans(['parts' => 2, 'short' => true]) : '-',
            'customer'       => $b->user->name ?? 'Pelanggan Walk-In',
            'phone'          => $rawPhone,
            'wa_url'         => strlen($waDigits) >= 9 ? 'https://wa.me/' . $waDigits : '',
            'plate'          => $b->vehicle->plate_number ?? '-',
            'vehicle_name'   => $b->vehicle->vehicle_name ?? '-',
            'vehicle_type'   => strtoupper((string) ($b->vehicle->vehicle_type ?? 'R4')),
            'layanan'        => $b->booking_type ?? 'Servis',
            'bay_target'     => $bayTarget,
            'complaint'      => $b->complaint ?? '',
            'mechanic_notes' => $b->mechanic_notes ?? ($b->notes ?? ($b->catatan_mekanik ?? '')),
            'total_price'    => (int) ($b->total_price ?? 0),
            'status_raw'     => $statusRaw,
            'status_group'   => $group,
            'status_label'   => $label,
            'estimasi'       => 'Rp ' . number_format((int) ($b->total_price ?? 0), 0, ',', '.'),
            'update_url'     => route('superadmin.monitoring.booking.status', $b->id),
            'spk_edit_url'   => route('superadmin.monitoring.booking.spk_update', $b->id),
            'spk_print_url'  => route('superadmin.monitoring.booking.spk_print', $b->id),
        ];
    }

    private function fetchPendingSos(): Collection
    {
        try {
            return SosReport::with('user:id,name')
                ->whereIn('status_resolusi', ['Menunggu', 'menunggu', 'pending', 'open', 'baru', 'PENDING', 'OPEN', 'BARU'])
                ->orderByDesc('id')
                ->get()
                ->map(function (SosReport $sos) {
                    $sos->pelapor_name = $sos->user->name ?? 'Kasir Operasional';
                    return $sos;
                });
        } catch (\Throwable $e) {
            return collect();
        }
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
