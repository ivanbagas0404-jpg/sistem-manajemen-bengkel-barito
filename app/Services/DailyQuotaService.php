<?php

namespace App\Services;

use App\Http\Controllers\SuperAdmin\MonitoringController;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DailyQuotaService
{
    public const TZ = 'Asia/Jakarta';
    public const UNLIMITED_CUCI = 9999;

    private static ?array $globalDefaultsCache = null;
    private static array $dateQuotaCache = [];

    public static function flushRequestMemo(): void
    {
        self::$globalDefaultsCache = null;
        self::$dateQuotaCache = [];
    }

    public static function getGlobalDefaults(): array
    {
        if (self::$globalDefaultsCache !== null) {
            return self::$globalDefaultsCache;
        }

        $defaults = [
            'kuota_servis'       => 10,
            'kuota_kombo'        => 5,
            'kuota_cuci'         => 0,
            'cuci_unlimited'     => true,
            'auto_lock_on_zero'  => true,
            'weekly_closed_days' => [],
        ];

        $globalRow = DB::table('kuota_harians')
            ->whereNull('tanggal')
            ->orderBy('id')
            ->first();

        if ($globalRow) {
            $defaults['kuota_servis']      = max(0, (int) ($globalRow->kuota_servis ?? 10));
            $defaults['kuota_kombo']       = max(0, (int) ($globalRow->kuota_kombo ?? 5));
            $defaults['auto_lock_on_zero'] = (bool) ($globalRow->auto_lock_on_zero ?? true);

            if (!empty($globalRow->weekly_closed_days)) {
                $parsed = array_filter(
                    explode(',', (string) $globalRow->weekly_closed_days),
                    fn ($v) => $v !== '' && is_numeric($v)
                );
                $defaults['weekly_closed_days'] = array_values(array_unique(array_map('intval', $parsed)));
            }
        } elseif (class_exists(MonitoringController::class) && method_exists(MonitoringController::class, 'getWorkshopHours')) {
            try {
                $wsHours  = MonitoringController::getWorkshopHours();
                $hariBuka = array_map('intval', (array) ($wsHours['hari_buka'] ?? [1, 2, 3, 4, 5, 6, 7]));
                foreach ([1, 2, 3, 4, 5, 6, 7] as $isoDay) {
                    if (!in_array($isoDay, $hariBuka, true)) {
                        $defaults['weekly_closed_days'][] = ($isoDay === 7) ? 0 : $isoDay;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        self::$globalDefaultsCache = $defaults;
        return $defaults;
    }

    public static function saveGlobalDefaults(
        int $kuotaServis,
        int $kuotaKombo,
        bool $autoLockOnZero = true,
        bool $applyToday = true,
        ?int $kuotaCuci = 0,
        ?array $weeklyClosedDays = null
    ): void {
        $currentDefaults = self::getGlobalDefaults();
        $closedDaysFinal = $weeklyClosedDays !== null
            ? array_values(array_unique(array_map('intval', $weeklyClosedDays)))
            : $currentDefaults['weekly_closed_days'];

        $nowApp   = now();
        $todayStr = Carbon::now(self::TZ)->toDateString();

        $payload = [
            'kuota_servis'       => max(0, $kuotaServis),
            'kuota_kombo'        => max(0, $kuotaKombo),
            'kuota_cuci'         => 0,
            'auto_lock_on_zero'  => $autoLockOnZero ? 1 : 0,
            'weekly_closed_days' => !empty($closedDaysFinal) ? implode(',', $closedDaysFinal) : null,
            'updated_at'         => $nowApp,
        ];

        DB::transaction(function () use ($payload, $applyToday, $kuotaServis, $kuotaKombo, $nowApp, $todayStr) {
            $existingGlobal = DB::table('kuota_harians')
                ->whereNull('tanggal')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($existingGlobal) {
                DB::table('kuota_harians')->where('id', $existingGlobal->id)->update($payload);
            } else {
                DB::table('kuota_harians')->insert(array_merge([
                    'tanggal'            => null,
                    'terpakai_servis'    => 0,
                    'terpakai_kombo'     => 0,
                    'terpakai_cuci'      => 0,
                    'is_open'            => 1,
                    'status_operasional' => 'buka',
                    'created_at'         => $nowApp,
                ], $payload));
            }

            if ($applyToday) {
                $todayRow = DB::table('kuota_harians')
                    ->where('tanggal', $todayStr)
                    ->lockForUpdate()
                    ->first();

                if ($todayRow) {
                    DB::table('kuota_harians')->where('id', $todayRow->id)->update([
                        'kuota_servis' => max(0, $kuotaServis),
                        'kuota_kombo'  => max(0, $kuotaKombo),
                        'kuota_cuci'   => 0,
                        'updated_at'   => $nowApp,
                    ]);
                }
            }
        });

        if ($weeklyClosedDays !== null && class_exists(MonitoringController::class)) {
            try {
                $wsHours     = MonitoringController::getWorkshopHours();
                $newHariBuka = [];
                foreach ([1, 2, 3, 4, 5, 6, 7] as $isoDay) {
                    $zeroBased = ($isoDay === 7) ? 0 : $isoDay;
                    if (!in_array($zeroBased, $closedDaysFinal, true)) {
                        $newHariBuka[] = $isoDay;
                    }
                }
                $wsHours['hari_buka'] = $newHariBuka;
                Storage::disk('local')->put('workshop_hours.json', json_encode($wsHours, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                Cache::forget('workshop_hours_config_v1');
            } catch (\Throwable $e) {
            }
        }

        self::flushRequestMemo();
    }

    public static function setDateQuota(
        string $tanggal,
        int $kuotaServis,
        int $kuotaKombo,
        bool $isOpen = true,
        ?string $catatan = null,
        ?int $kuotaCuci = 0
    ): void {
        $dateStr = Carbon::parse($tanggal, self::TZ)->toDateString();
        $nowApp  = now();

        $payload = [
            'kuota_servis'       => $isOpen ? max(0, $kuotaServis) : 0,
            'kuota_kombo'        => $isOpen ? max(0, $kuotaKombo) : 0,
            'kuota_cuci'         => 0,
            'is_open'            => $isOpen ? 1 : 0,
            'status_operasional' => $isOpen ? 'buka' : 'tutup',
            'catatan'            => $catatan ?: (!$isOpen ? 'Bengkel Libur / Tutup Operasional' : null),
            'updated_at'         => $nowApp,
        ];

        DB::transaction(function () use ($dateStr, $payload, $nowApp) {
            $existing = DB::table('kuota_harians')
                ->where('tanggal', $dateStr)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                DB::table('kuota_harians')->where('id', $existing->id)->update($payload);
            } else {
                DB::table('kuota_harians')->insertOrIgnore(array_merge([
                    'tanggal'         => $dateStr,
                    'terpakai_servis' => 0,
                    'terpakai_kombo'  => 0,
                    'terpakai_cuci'   => 0,
                    'created_at'      => $nowApp,
                ], $payload));

                DB::table('kuota_harians')
                    ->where('tanggal', $dateStr)
                    ->update($payload);
            }
        });

        unset(self::$dateQuotaCache[$dateStr]);
    }

    public static function setHolidayRange(string $startDate, ?string $endDate = null, ?string $reason = null): int
    {
        $start = Carbon::parse($startDate, self::TZ)->startOfDay();
        $end   = $endDate ? Carbon::parse($endDate, self::TZ)->startOfDay() : $start->copy();

        if ($end->lt($start)) {
            $end = $start->copy();
        }

        if ($start->diffInDays($end) > 60) {
            $end = $start->copy()->addDays(60);
        }

        $note = trim((string) $reason) !== '' ? trim((string) $reason) : 'Hari Libur Operasional Bengkel';

        return DB::transaction(function () use ($start, $end, $note) {
            $count  = 0;
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                self::setDateQuota($cursor->toDateString(), 0, 0, false, $note, 0);
                $count++;
                $cursor->addDay();
            }

            return $count;
        });
    }

    public static function checkBookingImpact(string $startDate, ?string $endDate = null): array
    {
        $start = Carbon::parse($startDate, self::TZ)->startOfDay();
        $end   = $endDate ? Carbon::parse($endDate, self::TZ)->startOfDay() : $start->copy();
        if ($end->lt($start)) {
            $end = $start->copy();
        }

        $activeCount = 0;
        $onlineCount = 0;
        $walkinCount = 0;
        $sampleCodes = [];

        $rows = DB::table('bookings')
            ->whereBetween('booking_date', [$start->toDateString(), $end->toDateString()])
            ->whereNotIn('status', [
                'dibatalkan', 'cancelled', 'batal', 'rejected', 'expired', 'hangus', 'selesai', 'completed', 'lunas', 'paid',
            ])
            ->select(['id', 'booking_code', 'booking_source'])
            ->get();

        foreach ($rows as $b) {
            $activeCount++;
            $src = strtolower((string) ($b->booking_source ?? ''));
            if (str_contains($src, 'online')) {
                $onlineCount++;
            } else {
                $walkinCount++;
            }

            if (count($sampleCodes) < 5) {
                $sampleCodes[] = $b->booking_code ?? ('#' . $b->id);
            }
        }

        return [
            'has_impact'   => $activeCount > 0,
            'active_count' => $activeCount,
            'online_count' => $onlineCount,
            'walkin_count' => $walkinCount,
            'samples'      => $sampleCodes,
            'days_count'   => $start->diffInDays($end) + 1,
        ];
    }

    public static function getUpcomingHolidays(int $limit = 15): array
    {
        $todayStr = Carbon::now(self::TZ)->toDateString();

        return DB::table('kuota_harians')
            ->whereNotNull('tanggal')
            ->where('tanggal', '>=', $todayStr)
            ->where('is_open', 0)
            ->orderBy('tanggal')
            ->limit($limit)
            ->get()
            ->map(function ($row) {
                $dObj = Carbon::parse($row->tanggal, self::TZ);
                return [
                    'id'         => $row->id,
                    'tanggal'    => $dObj->toDateString(),
                    'hari_label' => $dObj->translatedFormat('l, d M Y'),
                    'catatan'    => $row->catatan ?? 'Hari Libur Operasional Bengkel',
                ];
            })
            ->all();
    }

    public static function isWorkshopCurrentlyOpen(): array
    {
        $todayStr   = Carbon::now(self::TZ)->toDateString();
        $todayQuota = self::getQuotaForDate($todayStr);

        if (!$todayQuota['is_open']) {
            return [
                'is_open' => false,
                'label'   => 'LIBUR / TUTUP',
                'reason'  => $todayQuota['catatan'] ?: 'Bengkel libur sesuai jadwal SuperAdmin',
            ];
        }

        if (class_exists(MonitoringController::class) && method_exists(MonitoringController::class, 'evaluateOperatingStatus')) {
            try {
                $status = MonitoringController::evaluateOperatingStatus();
                if (is_array($status) && array_key_exists('is_open', $status)) {
                    return [
                        'is_open' => (bool) $status['is_open'],
                        'label'   => $status['status_label'] ?? ($status['label'] ?? ($status['is_open'] ? 'BENGKEL BUKA' : 'BENGKEL TUTUP')),
                        'reason'  => $status['pesan'] ?? ($status['reason'] ?? ''),
                    ];
                }
            } catch (\Throwable $e) {
            }
        }

        $nowWib = Carbon::now(self::TZ);
        $isOpen = $nowWib->hour >= 8 && $nowWib->hour < 17;

        return [
            'is_open' => $isOpen,
            'label'   => $isOpen ? 'BUKA' : 'TUTUP',
            'reason'  => $isOpen ? 'Jam Operasional 08:00 - 17:00 WIB' : 'Di luar jam operasional bengkel',
        ];
    }

    public static function getQuotasForDateRange(string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate, self::TZ)->startOfDay();
        $end   = Carbon::parse($endDate, self::TZ)->startOfDay();
        if ($end->lt($start)) {
            $end = $start->copy();
        }

        $startStr = $start->toDateString();
        $endStr   = $end->toDateString();
        $todayStr = Carbon::now(self::TZ)->toDateString();
        $defaults = self::getGlobalDefaults();

        $overrides = DB::table('kuota_harians')
            ->whereNotNull('tanggal')
            ->whereBetween('tanggal', [$startStr, $endStr])
            ->get()
            ->keyBy(fn ($r) => substr((string) $r->tanggal, 0, 10));

        $usageRows = DB::table('bookings')
            ->leftJoin('kendaraans', 'bookings.kendaraan_id', '=', 'kendaraans.id')
            ->whereBetween('bookings.booking_date', [$startStr, $endStr])
            ->selectRaw('bookings.booking_date, bookings.booking_type, bookings.status, kendaraans.jumlah_roda, COUNT(*) as total')
            ->groupBy('bookings.booking_date', 'bookings.booking_type', 'bookings.status', 'kendaraans.jumlah_roda')
            ->get();

        $usageMap = [];
        foreach ($usageRows as $row) {
            $dKey = substr((string) $row->booking_date, 0, 10);
            if (!isset($usageMap[$dKey])) {
                $usageMap[$dKey] = self::emptyUsageBucket();
            }
            self::accumulateUsage($usageMap[$dKey], $row, (int) $row->total);
        }

        $todayMode = null;
        $todayMsg  = null;
        if (
            $todayStr >= $startStr && $todayStr <= $endStr
            && class_exists(MonitoringController::class)
            && method_exists(MonitoringController::class, 'getWorkshopHours')
        ) {
            try {
                $wsHours   = MonitoringController::getWorkshopHours();
                $todayMode = (string) ($wsHours['mode_operasi'] ?? 'auto');
                $todayMsg  = $wsHours['pesan_tutup'] ?? 'Bengkel ditutup sementara oleh SuperAdmin.';
            } catch (\Throwable $e) {
            }
        }

        $results = [];
        $cursor  = $start->copy();
        while ($cursor->lte($end)) {
            $dStr  = $cursor->toDateString();
            $ov    = $overrides->get($dStr);
            $usage = $usageMap[$dStr] ?? self::emptyUsageBucket();

            $built = self::buildQuotaPayload($cursor->copy(), $todayStr, $defaults, $ov, $usage, $todayMode, $todayMsg);
            self::$dateQuotaCache[$dStr] = $built;
            $results[$dStr] = $built;
            $cursor->addDay();
        }

        return $results;
    }

    public static function getQuotaForDate(string $tanggal): array
    {
        $dateObj = Carbon::parse($tanggal, self::TZ);
        $dateStr = $dateObj->toDateString();

        if (isset(self::$dateQuotaCache[$dateStr])) {
            return self::$dateQuotaCache[$dateStr];
        }

        $todayStr = Carbon::now(self::TZ)->toDateString();
        $defaults = self::getGlobalDefaults();
        $ov       = DB::table('kuota_harians')->where('tanggal', $dateStr)->first();
        $usage    = self::countUsageForDate($dateStr);

        $todayMode = null;
        $todayMsg  = null;
        if ($dateStr === $todayStr && class_exists(MonitoringController::class) && method_exists(MonitoringController::class, 'getWorkshopHours')) {
            try {
                $wsHours   = MonitoringController::getWorkshopHours();
                $todayMode = (string) ($wsHours['mode_operasi'] ?? 'auto');
                $todayMsg  = $wsHours['pesan_tutup'] ?? 'Bengkel ditutup sementara oleh SuperAdmin.';
            } catch (\Throwable $e) {
            }
        }

        $result = self::buildQuotaPayload($dateObj, $todayStr, $defaults, $ov, $usage, $todayMode, $todayMsg);
        self::$dateQuotaCache[$dateStr] = $result;
        return $result;
    }

    public static function countUsageForDate(string $dateStr): array
    {
        $counts = self::emptyUsageBucket();

        $rows = DB::table('bookings')
            ->leftJoin('kendaraans', 'bookings.kendaraan_id', '=', 'kendaraans.id')
            ->where('bookings.booking_date', $dateStr)
            ->selectRaw('bookings.booking_type, bookings.status, kendaraans.jumlah_roda, COUNT(*) as total')
            ->groupBy('bookings.booking_type', 'bookings.status', 'kendaraans.jumlah_roda')
            ->get();

        foreach ($rows as $row) {
            self::accumulateUsage($counts, $row, (int) $row->total);
        }

        return $counts;
    }

    public static function getMonthlyEvaluationReport(?string $monthParam = null): array
    {
        $nowWib   = Carbon::now(self::TZ);
        $todayStr = $nowWib->toDateString();

        try {
            $monthStart = $monthParam
                ? Carbon::createFromFormat('Y-m', $monthParam, self::TZ)->startOfMonth()
                : $nowWib->copy()->startOfMonth();
        } catch (\Throwable $e) {
            $monthStart = $nowWib->copy()->startOfMonth();
        }

        $monthEnd     = $monthStart->copy()->endOfMonth();
        $monthKey     = $monthStart->format('Y-m');
        $monthLabel   = $monthStart->translatedFormat('F Y');
        $nextMonthLbl = $monthStart->copy()->addMonth()->translatedFormat('F Y');
        $defaults     = self::getGlobalDefaults();

        $overridesByDate = DB::table('kuota_harians')
            ->whereNotNull('tanggal')
            ->whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get()
            ->keyBy(fn ($qr) => substr((string) $qr->tanggal, 0, 10));

        $rows = DB::table('bookings')
            ->leftJoin('kendaraans', 'bookings.kendaraan_id', '=', 'kendaraans.id')
            ->whereBetween('bookings.booking_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->select([
                'bookings.id',
                'bookings.booking_date',
                'bookings.booking_type',
                'bookings.status',
                'kendaraans.jumlah_roda',
            ])
            ->get();

        $paidByBookingId = self::fetchPaidAmountsByBookingIds($rows->pluck('id')->all());
        $bookingsByDate  = [];

        foreach ($rows as $b) {
            $dKey = substr((string) $b->booking_date, 0, 10);
            $b->paid_amount = $paidByBookingId[$b->id] ?? 0;
            $bookingsByDate[$dKey][] = $b;
        }

        $dailyRows = [];
        $activeOperationalDaysPassed = 0;
        $holidayDaysCount            = 0;

        $sumKuotaServisElapsed = 0;
        $sumUsedServisElapsed  = 0;
        $sumSisaServisElapsed  = 0;
        $sumDoneServisElapsed  = 0;
        $peakServisMonth       = 0;

        $sumKuotaKomboElapsed  = 0;
        $sumUsedKomboElapsed   = 0;
        $sumSisaKomboElapsed   = 0;
        $sumDoneKomboElapsed   = 0;
        $peakKomboMonth        = 0;

        $sumCuciMonth          = 0;
        $sumCuciDoneMonth      = 0;
        $sumCuciR4Month        = 0;
        $sumCuciR2Month        = 0;
        $peakCuciMonth         = 0;

        $totalUnitMonth        = 0;
        $totalSelesaiMonth     = 0;
        $totalProsesMonth      = 0;
        $totalBatalMonth       = 0;
        $totalOmzetMonth       = 0;

        $cursor = $monthStart->copy();
        while ($cursor->lte($monthEnd)) {
            $dStr      = $cursor->toDateString();
            $isToday   = ($dStr === $todayStr);
            $isPast    = ($dStr < $todayStr);
            $isFuture  = ($dStr > $todayStr);
            $isElapsed = ($dStr <= $todayStr);

            $ov             = $overridesByDate->get($dStr);
            $isWeeklyClosed = in_array($cursor->dayOfWeek, $defaults['weekly_closed_days'], true);
            $isOpenDate     = !$isWeeklyClosed;
            $qServis        = $defaults['kuota_servis'];
            $qKombo         = $defaults['kuota_kombo'];
            $catatan        = $isWeeklyClosed ? 'Libur Rutin Mingguan' : null;

            if ($ov) {
                $qServis    = max(0, (int) ($ov->kuota_servis ?? $qServis));
                $qKombo     = max(0, (int) ($ov->kuota_kombo ?? $qKombo));
                $isOpenDate = (bool) $ov->is_open;
                $catatan    = filled($ov->catatan) ? $ov->catatan : (!$isOpenDate ? 'Bengkel Libur / Tutup' : null);
            }

            if (!$isOpenDate) {
                $qServis = 0;
                $qKombo  = 0;
                $holidayDaysCount++;
            }

            $uServis = 0;
            $dServis = 0;
            $uKombo  = 0;
            $dKombo  = 0;
            $uCuci   = 0;
            $dCuci   = 0;
            $cR4     = 0;
            $cR2     = 0;

            $dayTotal   = 0;
            $daySelesai = 0;
            $dayProses  = 0;
            $dayBatal   = 0;
            $dayOmzet   = 0;

            foreach ($bookingsByDate[$dStr] ?? [] as $row) {
                $stRaw  = strtolower(trim((string) ($row->status ?? 'pending')));
                $srvRaw = strtolower(trim((string) ($row->booking_type ?? 'servis')));
                $roda   = (int) ($row->jumlah_roda ?? 4);

                $isCancelled = in_array($stRaw, ['dibatalkan', 'cancelled', 'batal', 'rejected', 'expired', 'hangus'], true);
                $isDone      = in_array($stRaw, ['selesai', 'completed', 'done', 'lunas', 'paid'], true);

                if ($isCancelled) {
                    $dayBatal++;
                    continue;
                }

                $dayTotal++;
                if ($isDone) {
                    $daySelesai++;
                } else {
                    $dayProses++;
                }

                if (str_contains($srvRaw, 'kombo') || str_contains($srvRaw, 'combo')) {
                    $uKombo++;
                    if ($isDone) {
                        $dKombo++;
                    }
                } elseif (str_contains($srvRaw, 'cuci') || str_contains($srvRaw, 'wash')) {
                    $uCuci++;
                    if ($isDone) {
                        $dCuci++;
                    }
                    if ($roda === 2) {
                        $cR2++;
                    } else {
                        $cR4++;
                    }
                } else {
                    $uServis++;
                    if ($isDone) {
                        $dServis++;
                    }
                }

                $dayOmzet += (int) $row->paid_amount;
            }

            $sisaServis = $isOpenDate ? max(0, $qServis - $uServis) : 0;
            $sisaKombo  = $isOpenDate ? max(0, $qKombo - $uKombo) : 0;

            $totalUnitMonth    += $dayTotal;
            $totalSelesaiMonth += $daySelesai;
            $totalProsesMonth  += $dayProses;
            $totalBatalMonth   += $dayBatal;
            $totalOmzetMonth   += $dayOmzet;

            $sumCuciMonth     += $uCuci;
            $sumCuciDoneMonth += $dCuci;
            $sumCuciR4Month   += $cR4;
            $sumCuciR2Month   += $cR2;

            if ($uServis > $peakServisMonth) {
                $peakServisMonth = $uServis;
            }
            if ($uKombo > $peakKomboMonth) {
                $peakKomboMonth = $uKombo;
            }
            if ($uCuci > $peakCuciMonth) {
                $peakCuciMonth = $uCuci;
            }

            if ($isElapsed && $isOpenDate) {
                $activeOperationalDaysPassed++;
                $sumKuotaServisElapsed += $qServis;
                $sumUsedServisElapsed  += $uServis;
                $sumSisaServisElapsed  += $sisaServis;
                $sumDoneServisElapsed  += $dServis;

                $sumKuotaKomboElapsed  += $qKombo;
                $sumUsedKomboElapsed   += $uKombo;
                $sumSisaKomboElapsed   += $sisaKombo;
                $sumDoneKomboElapsed   += $dKombo;
            }

            $dailyRows[] = [
                'tanggal'         => $dStr,
                'hari_label'      => $cursor->translatedFormat('l'),
                'short_date'      => $cursor->format('d M Y'),
                'day_num'         => $cursor->day,
                'is_today'        => $isToday,
                'is_past'         => $isPast,
                'is_future'       => $isFuture,
                'is_open'         => $isOpenDate,
                'catatan'         => $catatan,
                'kuota_servis'    => $qServis,
                'terpakai_servis' => $uServis,
                'sisa_servis'     => $sisaServis,
                'selesai_servis'  => $dServis,
                'kuota_kombo'     => $qKombo,
                'terpakai_kombo'  => $uKombo,
                'sisa_kombo'      => $sisaKombo,
                'selesai_kombo'   => $dKombo,
                'terpakai_cuci'   => $uCuci,
                'selesai_cuci'    => $dCuci,
                'cuci_r4'         => $cR4,
                'cuci_r2'         => $cR2,
                'total_unit'      => $dayTotal,
                'selesai_unit'    => $daySelesai,
                'proses_unit'     => $dayProses,
                'batal_unit'      => $dayBatal,
                'omzet_lunas'     => $dayOmzet,
            ];

            $cursor->addDay();
        }

        $divDays = max(1, $activeOperationalDaysPassed);

        $avgKuotaServis      = round($sumKuotaServisElapsed / $divDays, 1);
        $avgUsedServis       = round($sumUsedServisElapsed / $divDays, 1);
        $avgSisaServis       = round($sumSisaServisElapsed / $divDays, 1);
        $avgDoneServis       = round($sumDoneServisElapsed / $divDays, 1);
        $utilServisPct       = $sumKuotaServisElapsed > 0 ? (int) round(($sumUsedServisElapsed / $sumKuotaServisElapsed) * 100) : 0;
        $completionServisPct = $sumUsedServisElapsed > 0 ? (int) round(($sumDoneServisElapsed / $sumUsedServisElapsed) * 100) : 100;

        $bufferServis = max(2, (int) ceil(max($peakServisMonth, $avgUsedServis) * 0.25));
        $recServis    = max(5, (int) ceil(max($avgUsedServis * 1.25, $peakServisMonth) + $bufferServis));

        if ($activeOperationalDaysPassed === 0) {
            $evalServisTone   = 'slate';
            $evalServisStatus = 'BELUM ADA DATA OPERASIONAL';
            $evalServisAdvice = "Periode {$monthLabel} belum berjalan. Kuota standar saat ini {$defaults['kuota_servis']} unit/hari.";
        } elseif ($utilServisPct < 45 && $avgSisaServis >= 5) {
            $evalServisTone   = 'amber';
            $evalServisStatus = 'OVER-ALLOCATED (KUOTA TERLALU TINGGI)';
            $evalServisAdvice = "Dari kuota rata-rata {$avgKuotaServis} unit/hari, realisasi terpakai hanya {$avgUsedServis} unit/hari (selesai {$avgDoneServis} unit/hari) sehingga tersisa {$avgSisaServis} slot menganggur setiap hari (utilisasi {$utilServisPct}%). Untuk bulan {$nextMonthLbl}, disarankan menurunkan kuota Servis menjadi {$recServis} unit/hari agar alokasi mekanik lebih presisi.";
        } elseif ($utilServisPct >= 85) {
            $evalServisTone   = 'rose';
            $evalServisStatus = 'UNDER-CAPACITY (SERING PENUH)';
            $evalServisAdvice = "Utilisasi Servis mencapai {$utilServisPct}% dengan puncak {$peakServisMonth} unit/hari (tingkat penyelesaian {$completionServisPct}%). Untuk bulan {$nextMonthLbl}, disarankan menaikkan kuota Servis menjadi {$recServis} unit/hari agar pelanggan tidak tertolak.";
        } else {
            $evalServisTone   = 'emerald';
            $evalServisStatus = 'OPTIMAL & SEHAT';
            $evalServisAdvice = "Utilisasi Servis berada pada level sehat ({$utilServisPct}%), rata-rata terpakai {$avgUsedServis} unit/hari dan selesai {$avgDoneServis} unit/hari. Rekomendasi kuota untuk {$nextMonthLbl}: {$recServis} unit/hari.";
        }

        $avgKuotaKombo = round($sumKuotaKomboElapsed / $divDays, 1);
        $avgUsedKombo  = round($sumUsedKomboElapsed / $divDays, 1);
        $avgSisaKombo  = round($sumSisaKomboElapsed / $divDays, 1);
        $avgDoneKombo  = round($sumDoneKomboElapsed / $divDays, 1);
        $utilKomboPct  = $sumKuotaKomboElapsed > 0 ? (int) round(($sumUsedKomboElapsed / $sumKuotaKomboElapsed) * 100) : 0;

        $bufferKombo = max(1, (int) ceil(max($peakKomboMonth, $avgUsedKombo) * 0.25));
        $recKombo    = max(3, (int) ceil(max($avgUsedKombo * 1.25, $peakKomboMonth) + $bufferKombo));

        if ($activeOperationalDaysPassed === 0) {
            $evalKomboTone   = 'slate';
            $evalKomboStatus = 'BELUM ADA DATA OPERASIONAL';
            $evalKomboAdvice = "Periode {$monthLabel} belum berjalan. Kuota Kombo standar saat ini {$defaults['kuota_kombo']} unit/hari.";
        } elseif ($utilKomboPct < 45 && $avgSisaKombo >= 3) {
            $evalKomboTone   = 'amber';
            $evalKomboStatus = 'KUOTA KOMBO LONGGAR';
            $evalKomboAdvice = "Dari kuota rata-rata {$avgKuotaKombo} unit/hari, realisasi Kombo hanya {$avgUsedKombo} unit/hari (sisa {$avgSisaKombo} slot/hari, utilisasi {$utilKomboPct}%). Untuk {$nextMonthLbl}, kuota Kombo cukup diatur ke {$recKombo} unit/hari.";
        } elseif ($utilKomboPct >= 85) {
            $evalKomboTone   = 'rose';
            $evalKomboStatus = 'PERMINTAAN KOMBO TINGGI';
            $evalKomboAdvice = "Utilisasi Kombo mencapai {$utilKomboPct}% (puncak {$peakKomboMonth} unit/hari). Untuk {$nextMonthLbl}, disarankan menaikkan kuota Kombo menjadi {$recKombo} unit/hari.";
        } else {
            $evalKomboTone   = 'emerald';
            $evalKomboStatus = 'SEIMBANG & PRODUKTIF';
            $evalKomboAdvice = "Alokasi Kombo seimbang ({$utilKomboPct}% utilisasi, rata-rata selesai {$avgDoneKombo} unit/hari). Rekomendasi untuk {$nextMonthLbl}: {$recKombo} unit/hari.";
        }

        return [
            'month_key'          => $monthKey,
            'month_label'        => $monthLabel,
            'next_month_label'   => $nextMonthLbl,
            'prev_month_key'     => $monthStart->copy()->subMonth()->format('Y-m'),
            'next_month_key'     => $monthStart->copy()->addMonth()->format('Y-m'),
            'days_in_month'      => $monthEnd->day,
            'elapsed_open_days'  => $activeOperationalDaysPassed,
            'holiday_days_count' => $holidayDaysCount,
            'summary' => [
                'total_unit'         => $totalUnitMonth,
                'total_selesai'      => $totalSelesaiMonth,
                'total_proses'       => $totalProsesMonth,
                'total_batal'        => $totalBatalMonth,
                'total_omzet'        => $totalOmzetMonth,
                'completion_rate'    => $totalUnitMonth > 0 ? (int) round(($totalSelesaiMonth / $totalUnitMonth) * 100) : 100,
                'total_cuci'         => $sumCuciMonth,
                'total_cuci_selesai' => $sumCuciDoneMonth,
                'cuci_r4'            => $sumCuciR4Month,
                'cuci_r2'            => $sumCuciR2Month,
                'avg_cuci_per_day'   => round($sumCuciMonth / $divDays, 1),
                'peak_cuci'          => $peakCuciMonth,
            ],
            'servis_eval' => [
                'current_default'  => $defaults['kuota_servis'],
                'total_quota'      => $sumKuotaServisElapsed,
                'total_used'       => $sumUsedServisElapsed,
                'total_sisa'       => $sumSisaServisElapsed,
                'total_selesai'    => $sumDoneServisElapsed,
                'avg_quota'        => $avgKuotaServis,
                'avg_used'         => $avgUsedServis,
                'avg_sisa'         => $avgSisaServis,
                'avg_selesai'      => $avgDoneServis,
                'peak_day'         => $peakServisMonth,
                'utilization_pct'  => $utilServisPct,
                'completion_pct'   => $completionServisPct,
                'recommended_next' => $recServis,
                'status_label'     => $evalServisStatus,
                'tone'             => $evalServisTone,
                'advice'           => $evalServisAdvice,
            ],
            'kombo_eval' => [
                'current_default'  => $defaults['kuota_kombo'],
                'total_quota'      => $sumKuotaKomboElapsed,
                'total_used'       => $sumUsedKomboElapsed,
                'total_sisa'       => $sumSisaKomboElapsed,
                'total_selesai'    => $sumDoneKomboElapsed,
                'avg_quota'        => $avgKuotaKombo,
                'avg_used'         => $avgUsedKombo,
                'avg_sisa'         => $avgSisaKombo,
                'avg_selesai'      => $avgDoneKombo,
                'peak_day'         => $peakKomboMonth,
                'utilization_pct'  => $utilKomboPct,
                'recommended_next' => $recKombo,
                'status_label'     => $evalKomboStatus,
                'tone'             => $evalKomboTone,
                'advice'           => $evalKomboAdvice,
            ],
            'daily_rows' => $dailyRows,
        ];
    }

    public static function getDateOperationalReport(string $tanggal): array
    {
        $dateObj  = Carbon::parse($tanggal, self::TZ);
        $dateStr  = $dateObj->toDateString();
        $todayStr = Carbon::now(self::TZ)->toDateString();
        $liveOp   = self::isWorkshopCurrentlyOpen();
        $appTz    = config('app.timezone', 'UTC');

        if ($dateStr > $todayStr) {
            return [
                'available'  => false,
                'tanggal'    => $dateStr,
                'hari_label' => $dateObj->translatedFormat('l, d M Y'),
                'message'    => 'Data situasi & kondisi bengkel untuk tanggal ' . $dateObj->translatedFormat('d M Y') . ' belum tersedia karena tanggal tersebut belum berlangsung.',
            ];
        }

        $quota         = self::getQuotaForDate($dateStr);
        $isToday       = ($dateStr === $todayStr);
        $isClosedFinal = !$isToday || !$liveOp['is_open'];

        $summary = [
            'total_unit'    => 0,
            'walkin_count'  => 0,
            'online_count'  => 0,
            'selesai_count' => 0,
            'proses_count'  => 0,
            'batal_count'   => 0,
            'omzet_lunas'   => 0,
            'utilisasi_pit' => 0,
            'kondisi_label' => 'OPERASIONAL LONGGAR',
            'kondisi_desc'  => 'Trafik kendaraan masih rendah; slot servis & kombo tersedia luas.',
        ];

        $rows = DB::table('bookings')
            ->leftJoin('kendaraans', 'bookings.kendaraan_id', '=', 'kendaraans.id')
            ->leftJoin('users', 'bookings.user_id', '=', 'users.id')
            ->where('bookings.booking_date', $dateStr)
            ->select([
                'bookings.id',
                'bookings.booking_code',
                'bookings.booking_type',
                'bookings.booking_source',
                'bookings.booking_time',
                'bookings.status',
                'bookings.total_price',
                'bookings.created_at',
                'kendaraans.plate_number',
                'kendaraans.vehicle_name',
                'kendaraans.jumlah_roda',
                'users.name as user_name',
            ])
            ->orderBy('bookings.id')
            ->get();

        $paidByBookingId = self::fetchPaidAmountsByBookingIds($rows->pluck('id')->all());
        $unitList        = [];

        foreach ($rows as $row) {
            $stRaw   = strtolower(trim((string) ($row->status ?? 'pending')));
            $srvRaw  = strtolower(trim((string) ($row->booking_type ?? 'servis')));
            $kodeStr = (string) ($row->booking_code ?? ('#' . $row->id));

            $isWalkIn = str_contains(strtolower((string) ($row->booking_source ?? '')), 'walk')
                || str_starts_with(strtoupper($kodeStr), 'WLK');

            $srvCategory = 'Servis';
            if (str_contains($srvRaw, 'kombo') || str_contains($srvRaw, 'combo')) {
                $srvCategory = 'Kombo';
            } elseif (str_contains($srvRaw, 'cuci') || str_contains($srvRaw, 'wash')) {
                $srvCategory = 'Cuci';
            }

            $isCancelled = in_array($stRaw, ['dibatalkan', 'cancelled', 'batal', 'rejected', 'expired', 'hangus'], true);
            $isDone      = in_array($stRaw, ['selesai', 'completed', 'done', 'lunas', 'paid'], true);

            if ($isCancelled) {
                $summary['batal_count']++;
            } else {
                $summary['total_unit']++;
                if ($isWalkIn) {
                    $summary['walkin_count']++;
                } else {
                    $summary['online_count']++;
                }
                if ($isDone) {
                    $summary['selesai_count']++;
                } else {
                    $summary['proses_count']++;
                }
                $summary['omzet_lunas'] += (int) ($paidByBookingId[$row->id] ?? 0);
            }

            $jamLabel = !empty($row->booking_time)
                ? substr(trim((string) $row->booking_time), 0, 5)
                : (!empty($row->created_at) ? Carbon::parse($row->created_at, $appTz)->timezone(self::TZ)->format('H:i') : '-');

            $unitList[] = [
                'kode'       => $kodeStr,
                'plat'       => strtoupper((string) ($row->plate_number ?? '-')),
                'kendaraan'  => (string) ($row->vehicle_name ?? 'Unit Kendaraan'),
                'layanan'    => $srvCategory,
                'sumber'     => $isWalkIn ? 'Walk-In Kasir' : 'Booking Online',
                'status'     => strtoupper((string) ($row->status ?? 'PENDING')),
                'is_batal'   => $isCancelled,
                'is_selesai' => $isDone,
                'jam'        => $jamLabel,
                'nominal'    => (int) ($paidByBookingId[$row->id] ?? $row->total_price ?? 0),
            ];
        }

        $totalPitCap  = max(1, $quota['kuota_servis'] + $quota['kuota_kombo']);
        $totalPitUsed = $quota['terpakai_servis'] + $quota['terpakai_kombo'];
        $utilPct      = (int) round(($totalPitUsed / $totalPitCap) * 100);
        $summary['utilisasi_pit'] = min(100, $utilPct);

        if (!$quota['is_date_enabled']) {
            $summary['kondisi_label'] = 'BENGKEL LIBUR / DITUTUP';
            $summary['kondisi_desc']  = $quota['catatan'] ?: 'Operasional bengkel ditutup penuh oleh SuperAdmin.';
        } elseif ($utilPct >= 90) {
            $summary['kondisi_label'] = 'KAPASITAS PENUH / PEAK LOAD';
            $summary['kondisi_desc']  = 'Slot Servis & Kombo hampir/sudah menyentuh batas maksimal kuota harian.';
        } elseif ($utilPct >= 60) {
            $summary['kondisi_label'] = 'RAMAI OPTIMAL (SEHAT)';
            $summary['kondisi_desc']  = 'Beban kerja pit mekanik & wash bay produktif.';
        } elseif ($summary['total_unit'] > 0) {
            $summary['kondisi_label'] = 'NORMAL / SLOT TERSEDIA';
            $summary['kondisi_desc']  = 'Operasional berjalan lancar dengan sisa slot masih memadai.';
        }

        return [
            'available'       => true,
            'tanggal'         => $dateStr,
            'hari_label'      => $dateObj->translatedFormat('l, d M Y'),
            'is_today'        => $isToday,
            'is_closed_final' => $isClosedFinal,
            'archive_badge'   => $isClosedFinal ? 'REKAP FINAL • BENGKEL TUTUP' : 'LIVE • OPERASIONAL BERJALAN',
            'quota'           => $quota,
            'summary'         => $summary,
            'units'           => $unitList,
        ];
    }

    public static function validateBookingAvailability(
        string|\DateTimeInterface|null $tanggal = null,
        string $jenisLayanan = 'servis',
        bool $isWalkIn = false
    ): array {
        $dateStr = $tanggal
            ? Carbon::parse($tanggal, self::TZ)->toDateString()
            : Carbon::now(self::TZ)->toDateString();

        unset(self::$dateQuotaCache[$dateStr]);
        $quota = self::getQuotaForDate($dateStr);
        $srv   = strtolower(trim($jenisLayanan));

        if (!$quota['is_date_enabled']) {
            $alasan = $quota['catatan'] ? ' (' . $quota['catatan'] . ')' : '';
            return [
                'allowed' => false,
                'ok'      => false,
                'valid'   => false,
                'message' => 'Maaf, bengkel sedang LIBUR / TUTUP pada tanggal ' . $quota['date_label'] . $alasan . '. Silakan pilih tanggal operasional lainnya.',
                'quota'   => $quota,
            ];
        }

        if (str_contains($srv, 'kombo') || str_contains($srv, 'combo')) {
            if ($quota['sisa_kombo'] <= 0) {
                return [
                    'allowed' => false,
                    'ok'      => false,
                    'valid'   => false,
                    'message' => 'Kuota Kombo (Servis + Cuci) pada tanggal ' . $quota['date_label'] . ' sudah penuh (' . $quota['terpakai_kombo'] . '/' . $quota['kuota_kombo'] . ' unit).',
                    'quota'   => $quota,
                ];
            }
        } elseif (!str_contains($srv, 'cuci') && !str_contains($srv, 'wash')) {
            if ($quota['sisa_servis'] <= 0) {
                return [
                    'allowed' => false,
                    'ok'      => false,
                    'valid'   => false,
                    'message' => 'Kuota Servis (Pit) pada tanggal ' . $quota['date_label'] . ' sudah penuh (' . $quota['terpakai_servis'] . '/' . $quota['kuota_servis'] . ' unit).',
                    'quota'   => $quota,
                ];
            }
        }

        return [
            'allowed' => true,
            'ok'      => true,
            'valid'   => true,
            'message' => 'Kuota tersedia.',
            'quota'   => $quota,
        ];
    }

    public static function recalculateDate(string $dateStr): array
    {
        $normalized = Carbon::parse($dateStr, self::TZ)->toDateString();
        unset(self::$dateQuotaCache[$normalized]);

        $usage = self::countUsageForDate($normalized);

        $row = DB::table('kuota_harians')->where('tanggal', $normalized)->first();
        if ($row) {
            DB::table('kuota_harians')->where('id', $row->id)->update([
                'terpakai_servis' => $usage['servis'],
                'terpakai_kombo'  => $usage['kombo'],
                'terpakai_cuci'   => $usage['cuci'],
                'updated_at'      => now(),
            ]);
        }

        return $usage;
    }

    public static function recordUsage(
        string|\DateTimeInterface|null $tanggal = null,
        string $jenisLayanan = 'servis',
        int $delta = 1
    ): array {
        $dateStr = $tanggal
            ? Carbon::parse($tanggal, self::TZ)->toDateString()
            : Carbon::now(self::TZ)->toDateString();

        return self::recalculateDate($dateStr);
    }

    private static function emptyUsageBucket(): array
    {
        return [
            'servis'  => 0,
            'kombo'   => 0,
            'cuci'    => 0,
            'cuci_r4' => 0,
            'cuci_r2' => 0,
            'total'   => 0,
            'selesai' => 0,
            'batal'   => 0,
        ];
    }

    private static function accumulateUsage(array &$counts, object $row, int $qty): void
    {
        $st   = strtolower(trim((string) ($row->status ?? 'pending')));
        $srv  = strtolower(trim((string) ($row->booking_type ?? 'servis')));
        $roda = (int) ($row->jumlah_roda ?? 4);

        if (in_array($st, ['dibatalkan', 'cancelled', 'batal', 'rejected', 'expired', 'hangus'], true)) {
            $counts['batal'] += $qty;
            return;
        }

        if (in_array($st, ['selesai', 'completed', 'done', 'lunas', 'paid'], true)) {
            $counts['selesai'] += $qty;
        }

        if (str_contains($srv, 'kombo') || str_contains($srv, 'combo')) {
            $counts['kombo'] += $qty;
        } elseif (str_contains($srv, 'cuci') || str_contains($srv, 'wash')) {
            $counts['cuci'] += $qty;
            if ($roda === 2) {
                $counts['cuci_r2'] += $qty;
            } else {
                $counts['cuci_r4'] += $qty;
            }
        } else {
            $counts['servis'] += $qty;
        }

        $counts['total'] += $qty;
    }

    private static function buildQuotaPayload(
        Carbon $dateObj,
        string $todayStr,
        array $defaults,
        ?object $ov,
        array $usage,
        ?string $todayMode,
        ?string $todayMsg
    ): array {
        $dateStr        = $dateObj->toDateString();
        $kuotaServis    = $defaults['kuota_servis'];
        $kuotaKombo     = $defaults['kuota_kombo'];
        $isWeeklyClosed = in_array($dateObj->dayOfWeek, $defaults['weekly_closed_days'], true);

        $isOverride = false;
        $overrideId = null;
        $isOpenDate = !$isWeeklyClosed;
        $ruleSource = $isWeeklyClosed ? 'LIBUR RUTIN MINGGUAN' : 'STANDAR GLOBAL';
        $catatan    = $isWeeklyClosed ? 'Libur Rutin Mingguan Bengkel' : null;

        if ($ov) {
            $isOverride  = true;
            $overrideId  = $ov->id;
            $kuotaServis = max(0, (int) ($ov->kuota_servis ?? $kuotaServis));
            $kuotaKombo  = max(0, (int) ($ov->kuota_kombo ?? $kuotaKombo));
            $isOpenDate  = (bool) $ov->is_open;
            $ruleSource  = $isOpenDate ? 'CUSTOM TANGGAL' : 'HARI LIBUR KHUSUS';
            $catatan     = filled($ov->catatan) ? $ov->catatan : (!$isOpenDate ? 'Bengkel Libur / Tutup Operasional' : null);
        }

        if ($dateStr === $todayStr && $todayMode !== null) {
            if ($todayMode === 'force_closed') {
                $isOpenDate = false;
                $ruleSource = 'EMERGENCY LOCK (MENU 02)';
                $catatan    = $todayMsg ?: 'Bengkel ditutup sementara oleh SuperAdmin.';
            } elseif ($todayMode === 'force_open' && !$isOverride) {
                $isOpenDate = true;
                $ruleSource = 'FORCE OPEN (MENU 02)';
                $catatan    = null;
            }
        }

        if (!$isOpenDate) {
            $kuotaServis = 0;
            $kuotaKombo  = 0;
        }

        $sisaServis   = $isOpenDate ? max(0, $kuotaServis - $usage['servis']) : 0;
        $persenServis = $kuotaServis > 0 ? min(100, (int) round(($usage['servis'] / $kuotaServis) * 100)) : 0;

        $sisaKombo    = $isOpenDate ? max(0, $kuotaKombo - $usage['kombo']) : 0;
        $persenKombo  = $kuotaKombo > 0 ? min(100, (int) round(($usage['kombo'] / $kuotaKombo) * 100)) : 0;

        $dayName   = $dateObj->translatedFormat('l');
        $shortDate = $dateObj->translatedFormat('d M Y');

        return [
            'id'                => $overrideId,
            'tanggal'           => $dateStr,
            'date_label'        => $dayName . ', ' . $shortDate,
            'hari_label'        => $dayName,
            'tanggal_label'     => $shortDate,
            'is_today'          => $dateStr === $todayStr,
            'is_past'           => $dateStr < $todayStr,
            'is_future'         => $dateStr > $todayStr,
            'is_override'       => $isOverride,
            'is_custom'         => $isOverride,
            'is_weekly_closed'  => $isWeeklyClosed && !$isOverride,
            'rule_source'       => $ruleSource,
            'is_open'           => $isOpenDate,
            'is_date_enabled'   => $isOpenDate,
            'catatan'           => $catatan,
            'kuota_servis'      => $kuotaServis,
            'terpakai_servis'   => $usage['servis'],
            'sisa_servis'       => $sisaServis,
            'persen_servis'     => $persenServis,
            'kuota_kombo'       => $kuotaKombo,
            'terpakai_kombo'    => $usage['kombo'],
            'sisa_kombo'        => $sisaKombo,
            'persen_kombo'      => $persenKombo,
            'kuota_cuci'        => 0,
            'cuci_unlimited'    => true,
            'terpakai_cuci'     => $usage['cuci'],
            'cuci_roda_4'       => $usage['cuci_r4'],
            'cuci_roda_2'       => $usage['cuci_r2'],
            'sisa_cuci'         => self::UNLIMITED_CUCI,
            'persen_cuci'       => 0,
            'total_unit'        => $usage['total'],
            'selesai_unit'      => $usage['selesai'],
            'batal_unit'        => $usage['batal'],
            'can_accept_servis' => $isOpenDate && $sisaServis > 0,
            'can_accept_kombo'  => $isOpenDate && $sisaKombo > 0,
            'can_accept_cuci'   => $isOpenDate,
        ];
    }

    private static function fetchPaidAmountsByBookingIds(array $bookingIds): array
    {
        if (empty($bookingIds)) {
            return [];
        }

        $rows = DB::table('transaksis')
            ->whereIn('booking_id', $bookingIds)
            ->select(['booking_id', 'payment_status', 'paid_at', 'total_amount', 'subtotal'])
            ->get();

        $paidByBookingId = [];
        foreach ($rows as $t) {
            $st     = strtolower(trim((string) ($t->payment_status ?? '')));
            $isPaid = in_array($st, ['paid', 'lunas', 'selesai'], true)
                || ($t->paid_at !== null && !in_array($st, ['rejected', 'pending_verification'], true));

            if (!$isPaid) {
                continue;
            }

            $amt = (int) ($t->total_amount ?: $t->subtotal ?: 0);
            if ($amt > 0) {
                $paidByBookingId[$t->booking_id] = ($paidByBookingId[$t->booking_id] ?? 0) + $amt;
            }
        }

        return $paidByBookingId;
    }
}
