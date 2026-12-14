<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\MonitoringController;
use App\Models\Booking;
use App\Models\Kendaraan;
use App\Models\Layanan;
use App\Services\DailyQuotaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    private static array $quotaCache = [];

    private function currentCustomer()
    {
        return Auth::guard('customer')->user() ?? Auth::user();
    }

    private function currentCustomerId(): int
    {
        return (int) (Auth::guard('customer')->id() ?? Auth::id());
    }

    private function runExpireOverdueThrottled(): void
    {
        if (Cache::add('bookings_expire_overdue_lock', 1, 60)) {
            Booking::expireOverdueBookings();
        }
    }

    public function layanan(Request $request)
    {
        $this->runExpireOverdueThrottled();

        $user       = $this->currentCustomer();
        $customerId = (int) $user->id;

        $kendaraans = Kendaraan::with('tipeKendaraan')
            ->where('user_id', $customerId)
            ->orderByDesc('is_primary')
            ->latest()
            ->get();

        if ($kendaraans->isEmpty()) {
            return redirect()
                ->route('customer.kendaraan.create')
                ->with('warning', 'Daftarkan minimal 1 kendaraan di Garasi Profil terlebih dahulu sebelum memilih layanan.');
        }

        $requestedVehicleId = $request->query('kendaraan_id') ?? $request->query('vehicle_id');
        $selectedKendaraan  = ($requestedVehicleId ? $kendaraans->firstWhere('id', (int) $requestedVehicleId) : null)
            ?? $kendaraans->first();

        $layanans       = $this->getRealServicesForVehicle($selectedKendaraan);
        $workshopHours  = MonitoringController::getWorkshopHours();
        $workshopStatus = MonitoringController::evaluateOperatingStatus();
        $todayQuota     = $this->getQuotaCached(Carbon::now(self::TZ)->toDateString());

        return view('customer.booking.layanan', compact(
            'user',
            'kendaraans',
            'selectedKendaraan',
            'layanans',
            'workshopHours',
            'workshopStatus',
            'todayQuota'
        ));
    }

    public function jadwal(Request $request)
    {
        $this->runExpireOverdueThrottled();

        $user       = $this->currentCustomer();
        $customerId = (int) $user->id;

        $vehicleId = $request->query('kendaraan_id') ?? $request->query('vehicle_id');
        $layananId = $request->query('layanan_id');

        if (empty($vehicleId) || empty($layananId)) {
            return redirect()
                ->route('customer.layanan')
                ->with('warning', 'Silakan pilih kendaraan dan jenis layanan terlebih dahulu.');
        }

        $kendaraan = Kendaraan::with('tipeKendaraan')
            ->where('user_id', $customerId)
            ->find($vehicleId);

        $layanan = Layanan::with('tipeKendaraan')->find($layananId);

        if (!$kendaraan || !$layanan) {
            return redirect()
                ->route('customer.layanan')
                ->with('error', 'Data kendaraan atau layanan tidak ditemukan. Silakan pilih ulang.');
        }

        $bookingType = $this->resolveBookingType($layanan);
        $isWashOnly  = $bookingType === 'Cuci';

        if ((int) $kendaraan->jumlah_roda === 2 && !$isWashOnly) {
            return redirect()
                ->route('customer.layanan', ['kendaraan_id' => $kendaraan->id])
                ->with('error', 'Kendaraan Roda 2 (Motor) hanya dapat memesan layanan Cuci Kendaraan.');
        }

        $workshopHours  = MonitoringController::getWorkshopHours();
        $workshopStatus = MonitoringController::evaluateOperatingStatus();
        $openTime       = (string) ($workshopHours['jam_buka'] ?? '08:00');
        $closeTime      = (string) ($workshopHours['jam_tutup'] ?? '17:00');
        $lastEntryTime  = MonitoringController::getLastEntryTime($workshopHours);
        $modeOperasi    = (string) ($workshopHours['mode_operasi'] ?? 'auto');
        $isForceClosed  = ($modeOperasi === 'force_closed');
        $isForceOpen    = ($modeOperasi === 'force_open');
        $closureMessage = (string) ($workshopHours['pesan_tutup'] ?? 'Bengkel sedang tutup di luar jam operasional.');

        $nowWib      = Carbon::now(self::TZ);
        $todayStr    = $nowWib->toDateString();
        $tomorrowStr = $nowWib->copy()->addDay()->toDateString();
        $nowWibTime  = $nowWib->format('H:i');

        $isGarageOpenNow = (bool) ($workshopStatus['is_open'] ?? false);
        $isTodayClosed   = $isForceClosed || (!$isForceOpen && ($nowWibTime >= $lastEntryTime));

        $requestedDate         = $request->query('tanggal');
        $autoShiftedToTomorrow = false;

        if (!$requestedDate) {
            $candidate = $isTodayClosed ? $tomorrowStr : $todayStr;
            if ($isTodayClosed && !$isForceClosed) {
                $autoShiftedToTomorrow = true;
            }
            $selectedDate = $this->findNearestOpenDate($candidate);
        } else {
            try {
                $parsedDate = Carbon::parse($requestedDate, self::TZ);
                if ($parsedDate->lt($nowWib->copy()->startOfDay())) {
                    $selectedDate = $this->findNearestOpenDate($isTodayClosed ? $tomorrowStr : $todayStr);
                } elseif ($parsedDate->isSameDay($nowWib) && $isTodayClosed) {
                    $selectedDate = $this->findNearestOpenDate($tomorrowStr);
                    if (!$isForceClosed) {
                        $autoShiftedToTomorrow = true;
                    }
                } else {
                    $selectedDate = $parsedDate->toDateString();
                }
            } catch (\Throwable $e) {
                $selectedDate = $this->findNearestOpenDate($isTodayClosed ? $tomorrowStr : $todayStr);
            }
        }

        $isSelectedToday = ($selectedDate === $todayStr);

        $monthParam   = $request->query('bulan', Carbon::parse($selectedDate, self::TZ)->format('Y-m'));
        $calendarData = $this->buildMonthlyQuotaCalendar($monthParam, $selectedDate, $nowWib, $isTodayClosed, $bookingType);
        $quotaInfo    = $this->getServiceQuotaInfo($selectedDate, $bookingType);

        $estimasiDurasi = (int) ($layanan->estimasi_menit ?? $layanan->durasi_menit ?? ($isWashOnly ? 30 : 90));
        if ($estimasiDurasi <= 0) {
            $estimasiDurasi = $isWashOnly ? 30 : 90;
        }

        $rawSlots         = MonitoringController::generateDynamicTimeSlots($isWashOnly, $workshopHours, $estimasiDurasi);
        $bookedSlotsCount = $this->getBookedSlotsCount($selectedDate);

        $timeSlots = array_map(function ($slot) use ($bookedSlotsCount, $isSelectedToday, $nowWibTime) {
            $antre    = (int) ($bookedSlotsCount[$slot['jam']] ?? 0);
            $isPassed = $isSelectedToday && ($slot['jam'] <= $nowWibTime);

            return array_merge($slot, [
                'antre'     => $antre,
                'is_passed' => $isPassed,
            ]);
        }, $rawSlots);

        $defaultActiveTime = old('booking_time');
        if (!$defaultActiveTime) {
            $firstAvailable = collect($timeSlots)->firstWhere('is_passed', false);
            if ($firstAvailable) {
                $defaultActiveTime = $firstAvailable['jam'];
            } elseif ($isSelectedToday && ($isForceOpen || $nowWibTime < $lastEntryTime)) {
                $nextArrival = $nowWib->copy()->addMinutes(10)->format('H:i');
                $defaultActiveTime = ($isForceOpen || $nextArrival <= $lastEntryTime) ? $nextArrival : $lastEntryTime;
            } else {
                $defaultActiveTime = $timeSlots[0]['jam'] ?? $openTime;
            }
        }

        $defaultFinishTime = Carbon::createFromFormat('H:i', $defaultActiveTime, self::TZ)
            ->addMinutes($estimasiDurasi)
            ->format('H:i');

        $selectedDateFormatted = $this->formatIndonesianDate($selectedDate);

        return view('customer.booking.jadwal', compact(
            'user',
            'kendaraan',
            'layanan',
            'bookingType',
            'isWashOnly',
            'isSelectedToday',
            'isGarageOpenNow',
            'isTodayClosed',
            'autoShiftedToTomorrow',
            'nowWibTime',
            'selectedDate',
            'selectedDateFormatted',
            'calendarData',
            'quotaInfo',
            'estimasiDurasi',
            'timeSlots',
            'defaultActiveTime',
            'defaultFinishTime',
            'bookedSlotsCount',
            'workshopHours',
            'workshopStatus',
            'openTime',
            'closeTime',
            'lastEntryTime',
            'isForceClosed',
            'closureMessage'
        ));
    }

    public function store(Request $request)
    {
        $this->runExpireOverdueThrottled();

        $nowWib   = Carbon::now(self::TZ);
        $todayWib = $nowWib->toDateString();

        $validated = $request->validate([
            'kendaraan_id'  => ['required', 'integer'],
            'layanan_id'    => ['required', 'integer'],
            'booking_date'  => ['required', 'date', 'after_or_equal:' . $todayWib],
            'booking_time'  => ['required', 'date_format:H:i'],
            'urgency_level' => ['nullable', 'string', 'max:40'],
            'odometer_km'   => ['nullable', 'string', 'max:30'],
            'complaint'     => ['nullable', 'string', 'max:600'],
        ], [
            'booking_date.required'       => 'Tanggal kedatangan wajib dipilih.',
            'booking_date.after_or_equal' => 'Tanggal kedatangan tidak boleh hari yang sudah lewat (WIB).',
            'booking_time.required'       => 'Estimasi jam kedatangan wajib dipilih.',
            'booking_time.date_format'    => 'Format jam kedatangan tidak valid.',
        ]);

        $workshopHours = MonitoringController::getWorkshopHours();
        $openTime      = (string) ($workshopHours['jam_buka'] ?? '08:00');
        $closeTime     = (string) ($workshopHours['jam_tutup'] ?? '17:00');
        $lastEntryTime = MonitoringController::getLastEntryTime($workshopHours);
        $modeOperasi   = (string) ($workshopHours['mode_operasi'] ?? 'auto');

        if ($modeOperasi === 'force_closed' && $validated['booking_date'] === $todayWib) {
            return back()
                ->withInput()
                ->with('error', (string) ($workshopHours['pesan_tutup'] ?? 'Bengkel sedang tutup sementara oleh SuperAdmin.'));
        }

        if ($modeOperasi !== 'force_open') {
            if ($validated['booking_time'] < $openTime || $validated['booking_time'] > $lastEntryTime) {
                return back()
                    ->withInput()
                    ->with('error', "Jam kedatangan harus berada dalam jam operasional bengkel ({$openTime} – {$lastEntryTime} WIB, bengkel tutup pukul {$closeTime} WIB).");
            }
        }

        if (!empty($workshopHours['istirahat_aktif']) && !empty($workshopHours['istirahat_mulai']) && !empty($workshopHours['istirahat_selesai'])) {
            $bStart = (string) $workshopHours['istirahat_mulai'];
            $bEnd   = (string) $workshopHours['istirahat_selesai'];
            if ($bStart < $bEnd && $validated['booking_time'] >= $bStart && $validated['booking_time'] < $bEnd) {
                return back()
                    ->withInput()
                    ->with('error', "Jam {$validated['booking_time']} WIB berada pada jeda istirahat bengkel ({$bStart} – {$bEnd} WIB). Silakan pilih jam sebelum atau sesudah istirahat.");
            }
        }

        if ($validated['booking_date'] === $todayWib && $validated['booking_time'] <= $nowWib->format('H:i')) {
            return back()
                ->withInput()
                ->with('error', 'Jam kedatangan yang dipilih sudah terlewat dari waktu sekarang (' . $nowWib->format('H:i') . ' WIB). Silakan pilih sesi berikutnya atau tanggal besok.');
        }

        $user       = $this->currentCustomer();
        $customerId = (int) $user->id;
        $kendaraan  = Kendaraan::where('user_id', $customerId)->findOrFail($validated['kendaraan_id']);
        $layanan    = Layanan::findOrFail($validated['layanan_id']);

        $bookingType = $this->resolveBookingType($layanan);
        $isWashOnly  = $bookingType === 'Cuci';

        if ((int) $kendaraan->jumlah_roda === 2 && !$isWashOnly) {
            return back()
                ->withInput()
                ->with('error', 'Kendaraan Roda 2 (Motor) hanya dapat memesan layanan Cuci Kendaraan.');
        }

        $finalComplaint = null;
        if (!$isWashOnly) {
            $spkParts = [];
            if (filled($validated['urgency_level'] ?? null)) {
                $spkParts[] = '[PRIORITAS: ' . strtoupper(trim($validated['urgency_level'])) . ']';
            }
            if (filled($validated['odometer_km'] ?? null)) {
                $kmClean = preg_replace('/[^0-9.,]/', '', $validated['odometer_km']);
                if ($kmClean !== '') {
                    $spkParts[] = '[ODO: ' . $kmClean . ' KM]';
                }
            }
            if (filled($validated['complaint'] ?? null)) {
                $spkParts[] = trim($validated['complaint']);
            }
            $finalComplaint = !empty($spkParts) ? implode(' ', $spkParts) : null;
        }

        $lock = Cache::lock('booking_store_' . $validated['booking_date'], 10);

        try {
            $booking = $lock->block(5, function () use ($customerId, $kendaraan, $layanan, $validated, $bookingType, $finalComplaint, $nowWib) {
                return DB::transaction(function () use ($customerId, $kendaraan, $layanan, $validated, $bookingType, $finalComplaint, $nowWib) {
                    $availability = DailyQuotaService::validateBookingAvailability(
                        $validated['booking_date'],
                        $bookingType,
                        false
                    );

                    if (!$availability['allowed']) {
                        throw new \RuntimeException($availability['message']);
                    }

                    $kuotaRow    = DB::table('kuota_harians')->where('tanggal', $validated['booking_date'])->first();
                    $bookingCode = 'ABG-' . $nowWib->format('ymd') . '-' . strtoupper(Str::random(4));
                    $queueNumber = $this->generateQueueNumber($validated['booking_date'], $bookingType);
                    $jamPilihan  = $validated['booking_time'];

                    $cols = $this->getTableColumns('bookings');

                    $rawPayload = [
                        'user_id'         => $customerId,
                        'kendaraan_id'    => $kendaraan->id,
                        'layanan_id'      => $layanan->id,
                        'kuota_harian_id' => $kuotaRow?->id,
                        'booking_code'    => $bookingCode,
                        'kode_booking'    => $bookingCode,
                        'booking_type'    => $bookingType,
                        'jenis_booking'   => $bookingType,
                        'jenis_layanan'   => $bookingType,
                        'booking_date'    => $validated['booking_date'],
                        'tanggal_booking' => $validated['booking_date'],
                        'tanggal'         => $validated['booking_date'],
                        'booking_time'    => $jamPilihan,
                        'jam_booking'     => $jamPilihan,
                        'time_slot'       => $jamPilihan,
                        'queue_number'    => $queueNumber,
                        'nomor_antrean'   => $queueNumber,
                        'complaint'       => $finalComplaint,
                        'notes'           => $finalComplaint,
                        'keluhan'         => $finalComplaint,
                        'catatan'         => $finalComplaint,
                        'total_price'     => $layanan->harga ?? 0,
                        'estimated_price' => $layanan->harga ?? 0,
                        'total_harga'     => $layanan->harga ?? 0,
                        'source'          => 'online',
                        'sumber'          => 'online',
                        'status'          => 'pending',
                    ];

                    $filteredPayload = array_intersect_key($rawPayload, array_flip($cols));
                    $filteredPayload = array_filter($filteredPayload, fn ($val) => $val !== null);

                    $newBooking = new Booking();
                    $newBooking->forceFill($filteredPayload);
                    $newBooking->save();

                    DailyQuotaService::recordUsage($validated['booking_date'], $bookingType);

                    return $newBooking;
                });
            });
        } catch (\RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->with('error', 'Terjadi kendala saat mengunci jadwal pit. Silakan coba beberapa detik lagi.');
        } finally {
            optional($lock)->release();
        }

        $kode = $booking->booking_code ?? $booking->kode_booking;

        if ($isWashOnly) {
            return redirect()
                ->route('customer.booking.tiket_cuci', $kode)
                ->with('success', 'Tiket Cuci Digital berhasil diterbitkan! Silakan langsung menuju area cuci saat tiba.');
        }

        return redirect()
            ->route('customer.booking.sukses', $kode)
            ->with('success', 'Booking jadwal servis & SPK mekanik berhasil dikonfirmasi!');
    }

    public function sukses(string $kode)
    {
        $this->runExpireOverdueThrottled();

        $cols       = $this->getTableColumns('bookings');
        $codeCol    = in_array('booking_code', $cols, true) ? 'booking_code' : 'kode_booking';
        $customerId = $this->currentCustomerId();

        $booking = Booking::with(['vehicle.tipeKendaraan', 'layanan', 'user'])
            ->where('user_id', $customerId)
            ->where($codeCol, $kode)
            ->firstOrFail();

        $booking->setRelation('kendaraan', $booking->vehicle);

        return view('customer.booking.sukses', compact('booking'));
    }

    public function tiketCuci(string $kode)
    {
        $this->runExpireOverdueThrottled();

        $cols       = $this->getTableColumns('bookings');
        $codeCol    = in_array('booking_code', $cols, true) ? 'booking_code' : 'kode_booking';
        $customerId = $this->currentCustomerId();

        $booking = Booking::with(['vehicle.tipeKendaraan', 'layanan', 'user'])
            ->where('user_id', $customerId)
            ->where($codeCol, $kode)
            ->firstOrFail();

        $booking->setRelation('kendaraan', $booking->vehicle);

        return view('customer.booking.tiket-cuci', compact('booking'));
    }

    private function getTableColumns(string $table): array
    {
        return Cache::rememberForever("schema_cols_v2_{$table}", function () use ($table) {
            return Schema::hasTable($table) ? Schema::getColumnListing($table) : [];
        });
    }

    private function getQuotaCached(string $dateStr): array
    {
        if (!isset(self::$quotaCache[$dateStr])) {
            self::$quotaCache[$dateStr] = DailyQuotaService::getQuotaForDate($dateStr);
        }
        return self::$quotaCache[$dateStr];
    }

    private function findNearestOpenDate(string $startDateStr): string
    {
        $cursor = Carbon::parse($startDateStr, self::TZ);
        for ($i = 0; $i < 30; $i++) {
            $q = $this->getQuotaCached($cursor->toDateString());
            if ($q['is_open']) {
                return $cursor->toDateString();
            }
            $cursor->addDay();
        }
        return $startDateStr;
    }

    private function getServiceQuotaInfo(string $date, string $bookingType): array
    {
        $q = $this->getQuotaCached($date);

        if ($bookingType === 'Combo') {
            return [
                'maksimal'     => $q['kuota_kombo'],
                'terpakai'     => $q['terpakai_kombo'],
                'sisa'         => $q['sisa_kombo'],
                'is_open'      => $q['is_open'],
                'catatan'      => $q['catatan'],
                'is_unlimited' => false,
                'booking_type' => 'Combo',
            ];
        }

        if ($bookingType === 'Cuci') {
            return [
                'maksimal'     => 0,
                'terpakai'     => $q['terpakai_cuci'],
                'sisa'         => 9999,
                'is_open'      => $q['is_open'],
                'catatan'      => $q['catatan'],
                'is_unlimited' => true,
                'booking_type' => 'Cuci',
            ];
        }

        return [
            'maksimal'     => $q['kuota_servis'],
            'terpakai'     => $q['terpakai_servis'],
            'sisa'         => $q['sisa_servis'],
            'is_open'      => $q['is_open'],
            'catatan'      => $q['catatan'],
            'is_unlimited' => false,
            'booking_type' => 'Servis',
        ];
    }

    private function buildMonthlyQuotaCalendar(
        string $monthParam,
        string $selectedDate,
        Carbon $nowWib,
        bool $isTodayClosed,
        string $bookingType = 'Servis'
    ): array {
        try {
            $monthStart = Carbon::createFromFormat('Y-m', $monthParam, self::TZ)->startOfMonth();
        } catch (\Throwable $e) {
            $monthStart = Carbon::parse($selectedDate, self::TZ)->startOfMonth();
        }

        $minMonth = $nowWib->copy()->startOfMonth();
        if ($monthStart->lt($minMonth)) {
            $monthStart = $minMonth->copy();
        }

        $monthEnd   = $monthStart->copy()->endOfMonth();
        $today      = $nowWib->copy()->startOfDay();
        $isWashOnly = ($bookingType === 'Cuci');
        $isCombo    = ($bookingType === 'Combo');

        $monthNames = [
            1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL',
            5 => 'MEI', 6 => 'JUNI', 7 => 'JULI', 8 => 'AGUSTUS',
            9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER',
        ];

        $dayShortNames    = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $leadingEmptyDays = ($monthStart->dayOfWeek + 6) % 7;

        $days   = [];
        $cursor = $monthStart->copy();

        while ($cursor->lte($monthEnd)) {
            $dateStr  = $cursor->toDateString();
            $isPast   = $cursor->lt($today);
            $isToday  = $cursor->isSameDay($today);

            $dayQuota = $this->getQuotaCached($dateStr);
            $isOpen   = (bool) $dayQuota['is_open'];

            $maksimal = $isCombo ? $dayQuota['kuota_kombo'] : ($isWashOnly ? 0 : $dayQuota['kuota_servis']);
            $terpakai = $isCombo ? $dayQuota['terpakai_kombo'] : ($isWashOnly ? $dayQuota['terpakai_cuci'] : $dayQuota['terpakai_servis']);
            $sisa     = $isCombo ? $dayQuota['sisa_kombo'] : ($isWashOnly ? 9999 : $dayQuota['sisa_servis']);

            $status = 'available';
            if ($isPast) {
                $status = 'past';
            } elseif (!$isOpen) {
                $status = 'holiday';
            } elseif ($isToday && $isTodayClosed) {
                $status = 'closed_today';
            } elseif (!$isWashOnly && $sisa <= 0) {
                $status = 'full';
            } elseif (!$isWashOnly && $sisa <= 3) {
                $status = 'limited';
            }

            $days[] = [
                'date'        => $dateStr,
                'dayNumber'   => $cursor->day,
                'dayName'     => $dayShortNames[$cursor->dayOfWeek],
                'isPast'      => $isPast,
                'isToday'     => $isToday,
                'isSelected'  => $dateStr === $selectedDate,
                'isOpen'      => $isOpen,
                'holidayNote' => $dayQuota['catatan'],
                'maksimal'    => $maksimal,
                'terpakai'    => $terpakai,
                'sisa'        => $sisa,
                'percentage'  => $maksimal > 0 ? min(100, (int) round(($terpakai / $maksimal) * 100)) : 0,
                'status'      => $status,
            ];

            $cursor->addDay();
        }

        $prevMonth = $monthStart->gt($minMonth)
            ? $monthStart->copy()->subMonth()->format('Y-m')
            : null;

        $nextMonth = $monthStart->copy()->addMonth()->format('Y-m');

        return [
            'monthLabel'       => $monthNames[$monthStart->month] . ' ' . $monthStart->year,
            'currentMonth'     => $monthStart->format('Y-m'),
            'prevMonth'        => $prevMonth,
            'nextMonth'        => $nextMonth,
            'leadingEmptyDays' => $leadingEmptyDays,
            'days'             => $days,
        ];
    }

    private function formatIndonesianDate(string $dateStr): string
    {
        $carbon = Carbon::parse($dateStr, self::TZ);
        $days   = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $days[$carbon->dayOfWeek] . ', ' . $carbon->day . ' ' . $months[$carbon->month] . ' ' . $carbon->year;
    }

    private function getRealServicesForVehicle(Kendaraan $kendaraan)
    {
        $cols  = $this->getTableColumns('layanans');
        $query = Layanan::with('tipeKendaraan');

        if (in_array('is_active', $cols, true)) {
            $query->where('is_active', true);
        }

        $allServices = $query->get();
        $roda        = (int) $kendaraan->jumlah_roda;

        return $allServices->filter(function ($layanan) use ($kendaraan, $roda) {
            if ($layanan->tipeKendaraan) {
                return (int) $layanan->tipeKendaraan->jumlah_roda === $roda;
            }

            if (!empty($layanan->tipe_kendaraan_id)) {
                return (int) $layanan->tipe_kendaraan_id === (int) $kendaraan->tipe_kendaraan_id;
            }

            $kategori = strtolower($layanan->kategori ?? '');
            $nama     = strtolower($layanan->nama_layanan ?? '');

            if ($roda === 2) {
                return $kategori === 'cuci' || str_contains($nama, 'cuci');
            }

            return !str_contains($nama, 'motor');
        })->values();
    }

    private function resolveBookingType(Layanan $layanan): string
    {
        if (!empty($layanan->kategori)) {
            $kat = ucfirst(strtolower($layanan->kategori));
            if (in_array($kat, ['Servis', 'Cuci', 'Combo'], true)) {
                return $kat;
            }
        }

        if (stripos($layanan->nama_layanan, 'Combo') !== false || stripos($layanan->nama_layanan, 'Kombo') !== false) {
            return 'Combo';
        }
        if (stripos($layanan->nama_layanan, 'Cuci') !== false) {
            return 'Cuci';
        }
        return 'Servis';
    }

    private function getBookingDateColumn(): string
    {
        $cols = $this->getTableColumns('bookings');
        return in_array('booking_date', $cols, true) ? 'booking_date' : 'tanggal_booking';
    }

    private function getBookingTypeColumn(): string
    {
        $cols = $this->getTableColumns('bookings');
        return in_array('booking_type', $cols, true) ? 'booking_type' : 'jenis_booking';
    }

    private function generateQueueNumber(string $date, string $bookingType): string
    {
        $prefix = match ($bookingType) {
            'Combo' => 'CMB',
            'Cuci'  => 'WSH',
            default => 'SRV',
        };

        $dateCol = $this->getBookingDateColumn();
        $typeCol = $this->getBookingTypeColumn();

        $query = Booking::where($typeCol, $bookingType)->lockForUpdate();
        if ($dateCol === 'created_at') {
            $query->whereDate($dateCol, $date);
        } else {
            $query->where($dateCol, $date);
        }

        $countToday = $query->count();

        return $prefix . '-' . str_pad($countToday + 1, 2, '0', STR_PAD_LEFT);
    }

    private function getBookedSlotsCount(string $date): array
    {
        $cols    = $this->getTableColumns('bookings');
        $dateCol = $this->getBookingDateColumn();
        $timeCol = in_array('booking_time', $cols, true)
            ? 'booking_time'
            : (in_array('jam_booking', $cols, true) ? 'jam_booking' : (in_array('time_slot', $cols, true) ? 'time_slot' : null));

        if (!$timeCol) {
            return [];
        }

        $query = Booking::whereNotIn('status', ['cancelled', 'batal', 'dibatalkan', 'rejected', 'expired', 'hangus']);
        if ($dateCol === 'created_at') {
            $query->whereDate($dateCol, $date);
        } else {
            $query->where($dateCol, $date);
        }

        return $query->select($timeCol, DB::raw('count(*) as total'))
            ->groupBy($timeCol)
            ->pluck('total', $timeCol)
            ->toArray();
    }
}
