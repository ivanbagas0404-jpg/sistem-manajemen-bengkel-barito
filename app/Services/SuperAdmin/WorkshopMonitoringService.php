<?php

namespace App\Services\SuperAdmin;

use App\Models\Booking;
use App\Models\SosReport;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class WorkshopMonitoringService
{
    public const TZ = 'Asia/Jakarta';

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
                'mode_operasi'       => 'auto',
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

    public static function getLastEntryTime(?array $cfg = null): string
    {
        $cfg       = $cfg ?? self::getWorkshopHours();
        $jamBuka   = self::sanitizeTimeString((string) ($cfg['jam_buka'] ?? '08:00'), '08:00');
        $jamTutup  = self::sanitizeTimeString((string) ($cfg['jam_tutup'] ?? '17:00'), '17:00');
        $bufferMin = max(0, (int) ($cfg['buffer_tutup_menit'] ?? 30));

        try {
            $openCarbon  = Carbon::createFromFormat('H:i', $jamBuka, self::TZ);
            $closeCarbon = Carbon::createFromFormat('H:i', $jamTutup, self::TZ);

            if ($closeCarbon->lte($openCarbon)) {
                $closeCarbon->addDay();
            }

            $cutoff = $closeCarbon->copy()->subMinutes($bufferMin);
            return $cutoff->lt($openCarbon) ? $openCarbon->format('H:i') : $cutoff->format('H:i');
        } catch (\Throwable $e) {
            return '16:30';
        }
    }

    public static function generateDynamicTimeSlots(
        bool $isWashOnly = false,
        ?array $cfg = null,
        ?int $estimasiDurasiMenit = null
    ): array {
        $cfg            = $cfg ?? self::getWorkshopHours();
        $jamBuka        = self::sanitizeTimeString((string) ($cfg['jam_buka'] ?? '08:00'), '08:00');
        $jamTutup       = self::sanitizeTimeString((string) ($cfg['jam_tutup'] ?? '17:00'), '17:00');
        $intervalMenit  = max(30, (int) ($cfg['interval_menit'] ?? 90));
        $bufferMin      = max(0, (int) ($cfg['buffer_tutup_menit'] ?? 30));
        $istirahatAktif = (bool) ($cfg['istirahat_aktif'] ?? false);
        $istirahatMulai = self::sanitizeTimeString((string) ($cfg['istirahat_mulai'] ?? '12:00'), '12:00');
        $istirahatAkhir = self::sanitizeTimeString((string) ($cfg['istirahat_selesai'] ?? '13:00'), '13:00');
        $durasi         = $estimasiDurasiMenit ?? ($isWashOnly ? 30 : 90);
        $slotCapacity   = $isWashOnly ? 4 : 3;

        try {
            $openCarbon  = Carbon::createFromFormat('H:i', $jamBuka, self::TZ);
            $closeCarbon = Carbon::createFromFormat('H:i', $jamTutup, self::TZ);

            if ($closeCarbon->lte($openCarbon)) {
                $closeCarbon->addDay();
            }

            $cutoff = $closeCarbon->copy()->subMinutes($bufferMin);
            if ($cutoff->lt($openCarbon)) {
                $cutoff = $openCarbon->copy();
            }

            $breakStart = null;
            $breakEnd   = null;
            if ($istirahatAktif) {
                $breakStart = Carbon::createFromFormat('H:i', $istirahatMulai, self::TZ);
                $breakEnd   = Carbon::createFromFormat('H:i', $istirahatAkhir, self::TZ);
                if ($closeCarbon->day > $openCarbon->day && $breakStart->lt($openCarbon)) {
                    $breakStart->addDay();
                    $breakEnd->addDay();
                }
                if ($breakEnd->lte($breakStart)) {
                    $breakEnd->addDay();
                }
            }

            $cursor = $openCarbon->copy();
            $slots  = [];
            $index  = 1;

            while ($cursor->lte($cutoff) && $index <= 24) {
                if ($breakStart && $breakEnd && $cursor->gte($breakStart) && $cursor->lt($breakEnd)) {
                    $cursor = $breakEnd->copy();
                    if ($cursor->gt($cutoff)) {
                        break;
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
        }

        return [
            ['code' => 'SLOT_01', 'jam' => $jamBuka, 'label' => 'Sesi 1', 'capacity' => $slotCapacity, 'finish_at' => $jamBuka, 'over_closing' => false],
        ];
    }

    public static function evaluateOperatingStatus(): array
    {
        $cfg     = self::getWorkshopHours();
        $nowWib  = Carbon::now(self::TZ);
        $curTime = $nowWib->format('H:i');
        $dayIso  = $nowWib->dayOfWeekIso;

        $jamBuka       = self::sanitizeTimeString((string) ($cfg['jam_buka'] ?? '08:00'), '08:00');
        $jamTutup      = self::sanitizeTimeString((string) ($cfg['jam_tutup'] ?? '17:00'), '17:00');
        $lastEntryTime = self::getLastEntryTime($cfg);
        $mode          = (string) ($cfg['mode_operasi'] ?? 'auto');
        $hariBuka      = array_map('intval', (array) ($cfg['hari_buka'] ?? [1, 2, 3, 4, 5, 6, 7]));

        $overrideIsOpen = DB::table('kuota_harians')
            ->where('tanggal', $nowWib->toDateString())
            ->value('is_open');

        if ($overrideIsOpen !== null) {
            $isDayActive          = (bool) $overrideIsOpen;
            $isQuotaHolidayClosed = !$isDayActive;
        } else {
            $isDayActive          = in_array($dayIso, $hariBuka, true);
            $isQuotaHolidayClosed = false;
        }

        if ($jamBuka <= $jamTutup) {
            $isWithinHours = ($curTime >= $jamBuka && $curTime < $jamTutup);
        } else {
            $isWithinHours = ($curTime >= $jamBuka || $curTime < $jamTutup);
        }

        $isBreakNow = false;
        if (!empty($cfg['istirahat_aktif']) && !empty($cfg['istirahat_mulai']) && !empty($cfg['istirahat_selesai'])) {
            $bStart = self::sanitizeTimeString((string) $cfg['istirahat_mulai'], '12:00');
            $bEnd   = self::sanitizeTimeString((string) $cfg['istirahat_selesai'], '13:00');
            if ($bStart < $bEnd && $curTime >= $bStart && $curTime < $bEnd) {
                $isBreakNow = true;
            }
        }

        if ($mode === 'force_open') {
            $isOpen    = true;
            $modeLabel = 'OVERTIME OVERRIDE';
            $infoText  = $isQuotaHolidayClosed
                ? "Mode FORCE OPEN aktif • Perhatian: tanggal hari ini masih berstatus LIBUR di Menu 03 sehingga booking online tetap tertahan sampai dibuka di Menu 03."
                : "Dibuka manual oleh Super Admin • Jadwal reguler {$jamBuka} – {$jamTutup} WIB";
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

    public function fetchPendingSos(): Collection
    {
        return SosReport::with('user:id,name')
            ->whereIn('status_resolusi', ['Menunggu', 'pending', 'open', 'baru'])
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(function (SosReport $sos) {
                $sos->pelapor_name = $sos->user->name ?? 'Kasir Operasional';
                return $sos;
            });
    }

    public function formatBaySlots(Collection $collection, string $prefix, int $totalSlots): array
    {
        $slots = [];
        for ($i = 0; $i < $totalSlots; $i++) {
            $item      = $collection->get($i);
            $statusRaw = strtolower((string) ($item->status ?? ''));
            $group     = match (true) {
                in_array($statusRaw, ['waiting_approval', 'hold', 'konfirmasi'], true)                 => 'waiting_approval',
                in_array($statusRaw, ['processing', 'in_progress', 'working', 'proses', 'dikerjakan'], true) => 'in_progress',
                default                                                                                => 'pending',
            };
            $statusText = match (true) {
                !$item                        => 'STANDBY',
                $group === 'waiting_approval' => 'HOLD PART',
                $group === 'in_progress'      => ($prefix === 'PIT' ? 'ON BAY' : 'WASHING'),
                default                       => 'MENUNGGU',
            };
            $roda = (int) ($item?->vehicle?->jumlah_roda ?? 4);

            $slots[] = [
                'slot'           => sprintf('%s %02d', $prefix, $i + 1),
                'active'         => (bool) $item,
                'booking_id'     => $item?->id,
                'spk_code'       => $item ? ($item->booking_code ?? ('SPK-' . str_pad((string) $item->id, 4, '0', STR_PAD_LEFT))) : null,
                'plate'          => $item?->vehicle?->plate_number ?? ($prefix === 'PIT' ? 'BAY TERSEDIA' : 'JALUR TERSEDIA'),
                'unit'           => $item?->vehicle?->vehicle_name ?? ($prefix === 'PIT' ? 'Siap Menerima Unit Servis' : 'Siap Cuci Kendaraan'),
                'wheel'          => $roda === 2 ? 'R2' : 'R4',
                'customer'       => $item?->user?->name ?? '-',
                'layanan'        => $item?->booking_type ?? '-',
                'complaint'      => $item?->complaint ?? '',
                'mechanic_notes' => '',
                'total_price'    => (int) ($item?->total_price ?? 0),
                'status_group'   => $group,
                'status'         => $statusText,
                'durasi'         => $item && $item->updated_at
                    ? Carbon::parse($item->updated_at)->timezone(self::TZ)->diffForHumans(['parts' => 2, 'short' => true])
                    : '-',
                'update_url'     => $item ? route('superadmin.monitoring.booking.status', $item->id) : '',
                'spk_edit_url'   => $item ? route('superadmin.monitoring.booking.spk_update', $item->id) : '',
                'spk_print_url'  => $item ? route('superadmin.monitoring.booking.spk_print', $item->id) : '',
            ];
        }
        return $slots;
    }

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

        $bayTarget = $b->isWashOnly() ? 'WASH' : 'PIT';

        $rawPhone = (string) ($b->user?->phone ?? '-');
        $waDigits = preg_replace('/[^0-9]/', '', $rawPhone);
        if (str_starts_with($waDigits, '0')) {
            $waDigits = '62' . substr($waDigits, 1);
        } elseif (str_starts_with($waDigits, '8')) {
            $waDigits = '62' . $waDigits;
        }

        $roda      = (int) ($b->vehicle?->jumlah_roda ?? 4);
        $wheelCode = $roda === 2 ? 'R2' : 'R4';

        return [
            'id'             => $b->id,
            'spk_code'       => $b->booking_code ?? ('SPK-' . str_pad((string) $b->id, 4, '0', STR_PAD_LEFT)),
            'waktu_masuk'    => $b->created_at ? $b->created_at->timezone(self::TZ)->format('H:i') . ' WIB' : '-',
            'durasi'         => $b->created_at ? $b->created_at->timezone(self::TZ)->diffForHumans(['parts' => 2, 'short' => true]) : '-',
            'customer'       => $b->user?->name ?? 'Pelanggan Walk-In',
            'phone'          => $rawPhone,
            'wa_url'         => strlen($waDigits) >= 9 ? 'https://wa.me/' . $waDigits : '',
            'plate'          => $b->vehicle?->plate_number ?? '-',
            'vehicle_name'   => $b->vehicle?->vehicle_name ?? '-',
            'vehicle_type'   => $wheelCode,
            'layanan'        => $b->booking_type ?? 'Servis',
            'bay_target'     => $bayTarget,
            'complaint'      => $b->complaint ?? '',
            'mechanic_notes' => '',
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

    private static function sanitizeTimeString(string $value, string $fallback): string
    {
        $clean = substr(trim($value), 0, 5);
        return preg_match('/^\d{2}:\d{2}$/', $clean) ? $clean : $fallback;
    }
}
