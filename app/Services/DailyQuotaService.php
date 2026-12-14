<?php

namespace App\Services;

use App\Http\Controllers\SuperAdmin\MonitoringController;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DailyQuotaService
{
    public const TZ = 'Asia/Jakarta';

    private static array $tableCache = [];
    private static array $columnCache = [];
    private static ?array $globalDefaultsCache = null;
    private static array $dateQuotaCache = [];
    private static bool $expireCheckedThisRequest = false;

    private static function flushRequestMemo(): void
    {
        self::$globalDefaultsCache = null;
        self::$dateQuotaCache = [];
    }

    private static function runExpireOverdueThrottled(): void
    {
        if (self::$expireCheckedThisRequest || !class_exists(Booking::class)) {
            return;
        }
        self::$expireCheckedThisRequest = true;

        if (Cache::add('abg_expire_overdue_throttle', 1, 60)) {
            Booking::expireOverdueBookings();
        }
    }

    private static function hasTableCached(string $table): bool
    {
        if (!array_key_exists($table, self::$tableCache)) {
            self::$tableCache[$table] = Cache::rememberForever("dq_schema_tbl_{$table}", function () use ($table) {
                return Schema::hasTable($table);
            });
        }
        return self::$tableCache[$table];
    }

    private static function hasColumnCached(string $table, string $column): bool
    {
        $key = $table . '.' . $column;
        if (!array_key_exists($key, self::$columnCache)) {
            self::$columnCache[$key] = Cache::rememberForever("dq_schema_col_{$table}_{$column}", function () use ($table, $column) {
                return self::hasTableCached($table) && Schema::hasColumn($table, $column);
            });
        }
        return self::$columnCache[$key];
    }

    private static function applyDateFilter(Builder $query, string $table, string $dateCol, string $operator, string $dateStr): void
    {
        if ($dateCol === 'created_at') {
            $query->whereDate("{$table}.created_at", $operator, $dateStr);
        } else {
            $query->where("{$table}.{$dateCol}", $operator, $dateStr);
        }
    }

    public static function getGlobalDefaults(): array
    {
        if (self::$globalDefaultsCache !== null) {
            return self::$globalDefaultsCache;
        }

        $defaults = [
            'kuota_servis'       => 15,
            'kuota_kombo'        => 8,
            'kuota_cuci'         => 0,
            'cuci_unlimited'     => true,
            'auto_lock_on_zero'  => true,
            'weekly_closed_days' => [],
        ];

        if (self::hasTableCached('kuota_harians')) {
            $globalRow = DB::table('kuota_harians')
                ->whereNull('tanggal')
                ->orderByDesc('id')
                ->first();

            if ($globalRow) {
                $defaults['kuota_servis'] = max(0, (int) ($globalRow->kuota_servis ?? 15));

                if (self::hasColumnCached('kuota_harians', 'kuota_kombo')) {
                    $defaults['kuota_kombo'] = max(0, (int) ($globalRow->kuota_kombo ?? 8));
                }

                if (self::hasColumnCached('kuota_harians', 'auto_lock_on_zero')) {
                    $defaults['auto_lock_on_zero'] = (bool) $globalRow->auto_lock_on_zero;
                }

                if (self::hasColumnCached('kuota_harians', 'weekly_closed_days') && !empty($globalRow->weekly_closed_days)) {
                    $parsed = array_filter(
                        explode(',', (string) $globalRow->weekly_closed_days),
                        fn ($v) => $v !== '' && is_numeric($v)
                    );
                    $defaults['weekly_closed_days'] = array_values(array_unique(array_map('intval', $parsed)));
                }
            }
        }

        if (
            class_exists(MonitoringController::class) &&
            method_exists(MonitoringController::class, 'getWorkshopHours')
        ) {
            try {
                $wsHours  = MonitoringController::getWorkshopHours();
                $hariBuka = array_map('intval', (array) ($wsHours['hari_buka'] ?? [1, 2, 3, 4, 5, 6, 7]));
                foreach ([1, 2, 3, 4, 5, 6, 7] as $isoDay) {
                    if (!in_array($isoDay, $hariBuka, true)) {
                        $zeroBased = ($isoDay === 7) ? 0 : $isoDay;
                        if (!in_array($zeroBased, $defaults['weekly_closed_days'], true)) {
                            $defaults['weekly_closed_days'][] = $zeroBased;
                        }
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
        if (!self::hasTableCached('kuota_harians')) {
            return;
        }

        $currentDefaults = self::getGlobalDefaults();
        $closedDaysFinal = $weeklyClosedDays !== null
            ? array_values(array_unique(array_map('intval', $weeklyClosedDays)))
            : $currentDefaults['weekly_closed_days'];

        $now = now(self::TZ);

        $payload = [
            'kuota_servis' => max(0, $kuotaServis),
        ];

        if (self::hasColumnCached('kuota_harians', 'kuota_kombo')) {
            $payload['kuota_kombo'] = max(0, $kuotaKombo);
        }
        if (self::hasColumnCached('kuota_harians', 'kuota_cuci')) {
            $payload['kuota_cuci'] = 0;
        }
        if (self::hasColumnCached('kuota_harians', 'auto_lock_on_zero')) {
            $payload['auto_lock_on_zero'] = $autoLockOnZero ? 1 : 0;
        }
        if (self::hasColumnCached('kuota_harians', 'weekly_closed_days')) {
            $payload['weekly_closed_days'] = !empty($closedDaysFinal) ? implode(',', $closedDaysFinal) : null;
        }
        if (self::hasColumnCached('kuota_harians', 'updated_at')) {
            $payload['updated_at'] = $now;
        }

        DB::transaction(function () use ($payload, $applyToday, $kuotaServis, $kuotaKombo, $now) {
            $existingGlobal = DB::table('kuota_harians')->whereNull('tanggal')->first();
            if ($existingGlobal) {
                DB::table('kuota_harians')->where('id', $existingGlobal->id)->update($payload);
            } else {
                $insert = array_merge(['tanggal' => null], $payload);
                if (self::hasColumnCached('kuota_harians', 'is_open')) {
                    $insert['is_open'] = 1;
                }
                if (self::hasColumnCached('kuota_harians', 'status_operasional')) {
                    $insert['status_operasional'] = 'buka';
                }
                if (self::hasColumnCached('kuota_harians', 'created_at')) {
                    $insert['created_at'] = $now;
                }
                DB::table('kuota_harians')->insert($insert);
            }

            if ($applyToday) {
                $todayStr = $now->toDateString();
                $todayRow = DB::table('kuota_harians')->where('tanggal', $todayStr)->first();
                if ($todayRow) {
                    $todayUpdate = [
                        'kuota_servis' => max(0, $kuotaServis),
                    ];
                    if (self::hasColumnCached('kuota_harians', 'kuota_kombo')) {
                        $todayUpdate['kuota_kombo'] = max(0, $kuotaKombo);
                    }
                    if (self::hasColumnCached('kuota_harians', 'kuota_cuci')) {
                        $todayUpdate['kuota_cuci'] = 0;
                    }
                    if (self::hasColumnCached('kuota_harians', 'updated_at')) {
                        $todayUpdate['updated_at'] = $now;
                    }
                    DB::table('kuota_harians')->where('id', $todayRow->id)->update($todayUpdate);
                }
            }
        });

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
        if (!self::hasTableCached('kuota_harians')) {
            return;
        }

        $dateStr = Carbon::parse($tanggal, self::TZ)->toDateString();
        $now     = now(self::TZ);

        $payload = [
            'kuota_servis' => $isOpen ? max(0, $kuotaServis) : 0,
        ];

        if (self::hasColumnCached('kuota_harians', 'kuota_kombo')) {
            $payload['kuota_kombo'] = $isOpen ? max(0, $kuotaKombo) : 0;
        }
        if (self::hasColumnCached('kuota_harians', 'kuota_cuci')) {
            $payload['kuota_cuci'] = 0;
        }
        if (self::hasColumnCached('kuota_harians', 'is_open')) {
            $payload['is_open'] = $isOpen ? 1 : 0;
        }
        if (self::hasColumnCached('kuota_harians', 'status_operasional')) {
            $payload['status_operasional'] = $isOpen ? 'buka' : 'tutup';
        }
        if (self::hasColumnCached('kuota_harians', 'catatan')) {
            $payload['catatan'] = $catatan ?: (!$isOpen ? 'Bengkel Libur / Tutup Operasional' : null);
        }
        if (self::hasColumnCached('kuota_harians', 'updated_at')) {
            $payload['updated_at'] = $now;
        }

        $existing = DB::table('kuota_harians')->where('tanggal', $dateStr)->first();
        if ($existing) {
            DB::table('kuota_harians')->where('id', $existing->id)->update($payload);
        } else {
            $insert = array_merge(['tanggal' => $dateStr], $payload);
            if (self::hasColumnCached('kuota_harians', 'created_at')) {
                $insert['created_at'] = $now;
            }
            DB::table('kuota_harians')->insert($insert);
        }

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

        if (self::hasTableCached('bookings')) {
            $dateCol = self::hasColumnCached('bookings', 'booking_date')
                ? 'booking_date'
                : (self::hasColumnCached('bookings', 'tanggal_booking') ? 'tanggal_booking' : 'created_at');

            $statusCol = self::hasColumnCached('bookings', 'status')
                ? 'status'
                : (self::hasColumnCached('bookings', 'status_pengerjaan') ? 'status_pengerjaan' : null);

            $codeCol = self::hasColumnCached('bookings', 'booking_code')
                ? 'booking_code'
                : (self::hasColumnCached('bookings', 'kode_booking') ? 'kode_booking' : 'id');

            $query = DB::table('bookings');
            self::applyDateFilter($query, 'bookings', $dateCol, '>=', $start->toDateString());
            self::applyDateFilter($query, 'bookings', $dateCol, '<=', $end->toDateString());

            if ($statusCol) {
                $query->whereNotIn(DB::raw("LOWER(TRIM({$statusCol}))"), [
                    'dibatalkan', 'cancelled', 'batal', 'rejected', 'expired', 'hangus', 'selesai', 'completed', 'lunas', 'paid',
                ]);
            }

            $selects = ['bookings.id', "bookings.{$codeCol} as code_val"];
            if (self::hasColumnCached('bookings', 'booking_source')) {
                $selects[] = 'bookings.booking_source as src_val';
            } elseif (self::hasColumnCached('bookings', 'source')) {
                $selects[] = 'bookings.source as src_val';
            }

            foreach ($query->select($selects)->get() as $b) {
                $activeCount++;
                $src = strtolower((string) ($b->src_val ?? ''));
                if (str_contains($src, 'online')) {
                    $onlineCount++;
                } else {
                    $walkinCount++;
                }

                if (count($sampleCodes) < 5) {
                    $sampleCodes[] = $b->code_val ?? ('#' . $b->id);
                }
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
        if (!self::hasTableCached('kuota_harians')) {
            return [];
        }

        $todayStr = now(self::TZ)->toDateString();
        $query = DB::table('kuota_harians')
            ->whereNotNull('tanggal')
            ->where('tanggal', '>=', $todayStr);

        if (self::hasColumnCached('kuota_harians', 'is_open')) {
            $query->where('is_open', 0);
        } elseif (self::hasColumnCached('kuota_harians', 'status_operasional')) {
            $query->whereRaw('LOWER(status_operasional) = ?', ['tutup']);
        }

        return $query->orderBy('tanggal')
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
        $todayStr   = now(self::TZ)->toDateString();
        $todayQuota = self::getQuotaForDate($todayStr);

        if (!$todayQuota['is_open']) {
            return [
                'is_open' => false,
                'label'   => 'LIBUR / TUTUP',
                'reason'  => $todayQuota['catatan'] ?: 'Bengkel libur sesuai jadwal SuperAdmin',
            ];
        }

        if (
            class_exists(MonitoringController::class) &&
            method_exists(MonitoringController::class, 'evaluateOperatingStatus')
        ) {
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

        $nowWib = now(self::TZ);
        $isOpen = $nowWib->hour >= 8 && $nowWib->hour < 17;

        return [
            'is_open' => $isOpen,
            'label'   => $isOpen ? 'BUKA' : 'TUTUP',
            'reason'  => $isOpen ? 'Jam Operasional 08:00 - 17:00 WIB' : 'Di luar jam operasional bengkel',
        ];
    }

    public static function getQuotaForDate(string $tanggal): array
    {
        $dateObj  = Carbon::parse($tanggal, self::TZ);
        $dateStr  = $dateObj->toDateString();

        if (isset(self::$dateQuotaCache[$dateStr])) {
            return self::$dateQuotaCache[$dateStr];
        }

        $todayStr = now(self::TZ)->toDateString();
        $defaults = self::getGlobalDefaults();

        $kuotaServis    = $defaults['kuota_servis'];
        $kuotaKombo     = $defaults['kuota_kombo'];
        $isWeeklyClosed = in_array($dateObj->dayOfWeek, $defaults['weekly_closed_days'], true);

        $isOverride  = false;
        $overrideId  = null;
        $isOpenDate  = !$isWeeklyClosed;
        $ruleSource  = $isWeeklyClosed ? 'LIBUR RUTIN MINGGUAN' : 'STANDAR GLOBAL';
        $catatan     = $isWeeklyClosed ? 'Libur Rutin Mingguan Bengkel' : null;

        if (self::hasTableCached('kuota_harians')) {
            $row = DB::table('kuota_harians')->where('tanggal', $dateStr)->first();
            if ($row) {
                $isOverride  = true;
                $overrideId  = $row->id;
                $kuotaServis = max(0, (int) ($row->kuota_servis ?? $kuotaServis));
                if (self::hasColumnCached('kuota_harians', 'kuota_kombo')) {
                    $kuotaKombo = max(0, (int) ($row->kuota_kombo ?? $kuotaKombo));
                }

                if (self::hasColumnCached('kuota_harians', 'is_open')) {
                    $isOpenDate = (bool) $row->is_open;
                } elseif (self::hasColumnCached('kuota_harians', 'status_operasional')) {
                    $isOpenDate = strtolower((string) $row->status_operasional) !== 'tutup';
                }

                $ruleSource = $isOpenDate ? 'CUSTOM TANGGAL' : 'HARI LIBUR KHUSUS';
                if (self::hasColumnCached('kuota_harians', 'catatan') && filled($row->catatan)) {
                    $catatan = $row->catatan;
                } elseif (!$isOpenDate) {
                    $catatan = 'Bengkel Libur / Tutup Operasional';
                }
            }
        }

        if (
            $dateStr === $todayStr &&
            class_exists(MonitoringController::class) &&
            method_exists(MonitoringController::class, 'getWorkshopHours')
        ) {
            try {
                $wsHours = MonitoringController::getWorkshopHours();
                if (($wsHours['mode_operasi'] ?? 'auto') === 'force_closed') {
                    $isOpenDate = false;
                    $ruleSource = 'EMERGENCY LOCK (MENU 02)';
                    $catatan    = $wsHours['pesan_tutup'] ?? 'Bengkel ditutup sementara oleh SuperAdmin.';
                }
            } catch (\Throwable $e) {
            }
        }

        if (!$isOpenDate) {
            $kuotaServis = 0;
            $kuotaKombo  = 0;
        }

        $usage = self::countUsageForDate($dateStr);

        $sisaServis   = $isOpenDate ? max(0, $kuotaServis - $usage['servis']) : 0;
        $persenServis = $kuotaServis > 0 ? min(100, (int) round(($usage['servis'] / $kuotaServis) * 100)) : 0;

        $sisaKombo    = $isOpenDate ? max(0, $kuotaKombo - $usage['kombo']) : 0;
        $persenKombo  = $kuotaKombo > 0 ? min(100, (int) round(($usage['kombo'] / $kuotaKombo) * 100)) : 0;

        $dayName      = $dateObj->translatedFormat('l');
        $shortDate    = $dateObj->translatedFormat('d M Y');
        $fullDate     = $dayName . ', ' . $shortDate;

        $result = [
            'id'                => $overrideId,
            'tanggal'           => $dateStr,
            'date_label'        => $fullDate,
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
            'sisa_cuci'         => 9999,
            'persen_cuci'       => 0,
            'total_unit'        => $usage['total'],
            'selesai_unit'      => $usage['selesai'],
            'batal_unit'        => $usage['batal'],
            'can_accept_servis' => $isOpenDate && $sisaServis > 0,
            'can_accept_kombo'  => $isOpenDate && $sisaKombo > 0,
            'can_accept_cuci'   => $isOpenDate,
        ];

        self::$dateQuotaCache[$dateStr] = $result;
        return $result;
    }

    public static function countUsageForDate(string $dateStr): array
    {
        self::runExpireOverdueThrottled();

        $counts = [
            'servis'  => 0,
            'kombo'   => 0,
            'cuci'    => 0,
            'cuci_r4' => 0,
            'cuci_r2' => 0,
            'total'   => 0,
            'selesai' => 0,
            'batal'   => 0,
        ];

        if (self::hasTableCached('bookings')) {
            $dateCol = self::hasColumnCached('bookings', 'booking_date')
                ? 'booking_date'
                : (self::hasColumnCached('bookings', 'tanggal_booking') ? 'tanggal_booking' : 'created_at');

            $typeCol = self::hasColumnCached('bookings', 'booking_type')
                ? 'booking_type'
                : (self::hasColumnCached('bookings', 'jenis_layanan') ? 'jenis_layanan' : null);

            $statusCol = self::hasColumnCached('bookings', 'status')
                ? 'status'
                : (self::hasColumnCached('bookings', 'status_pengerjaan') ? 'status_pengerjaan' : null);

            $query = DB::table('bookings');
            self::applyDateFilter($query, 'bookings', $dateCol, '=', $dateStr);

            $hasKendaraanJoin = self::hasTableCached('kendaraans') && self::hasColumnCached('bookings', 'kendaraan_id');
            if ($hasKendaraanJoin) {
                $query->leftJoin('kendaraans', 'bookings.kendaraan_id', '=', 'kendaraans.id');
            }

            $selects = ['bookings.id'];
            if ($typeCol) {
                $selects[] = 'bookings.' . $typeCol . ' as service_type';
            }
            if ($statusCol) {
                $selects[] = 'bookings.' . $statusCol . ' as status_text';
            }
            if ($hasKendaraanJoin && self::hasColumnCached('kendaraans', 'jumlah_roda')) {
                $selects[] = 'kendaraans.jumlah_roda as jumlah_roda';
            }
            if ($hasKendaraanJoin && self::hasColumnCached('kendaraans', 'wheel_type')) {
                $selects[] = 'kendaraans.wheel_type as wheel_type';
            }

            foreach ($query->select($selects)->get() as $row) {
                $st    = strtolower(trim((string) ($row->status_text ?? 'pending')));
                $srv   = strtolower(trim((string) ($row->service_type ?? 'servis')));
                $roda  = (int) ($row->jumlah_roda ?? 0);
                $wheel = strtolower(trim((string) ($row->wheel_type ?? ($roda === 2 ? 'roda 2' : 'roda 4'))));

                if (in_array($st, ['dibatalkan', 'cancelled', 'batal', 'rejected', 'expired', 'hangus'], true)) {
                    $counts['batal']++;
                    continue;
                }

                if (in_array($st, ['selesai', 'completed', 'done', 'lunas', 'paid'], true)) {
                    $counts['selesai']++;
                }

                if (str_contains($srv, 'kombo') || str_contains($srv, 'combo')) {
                    $counts['kombo']++;
                } elseif (str_contains($srv, 'cuci') || str_contains($srv, 'wash')) {
                    $counts['cuci']++;
                    if ($roda === 2 || str_contains($wheel, '2')) {
                        $counts['cuci_r2']++;
                    } else {
                        $counts['cuci_r4']++;
                    }
                } else {
                    $counts['servis']++;
                }
                $counts['total']++;
            }

            return $counts;
        }

        return $counts;
    }

    public static function getMonthlyEvaluationReport(?string $monthParam = null): array
    {
        self::runExpireOverdueThrottled();

        $nowWib   = now(self::TZ);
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

        $overridesByDate = [];
        if (self::hasTableCached('kuota_harians')) {
            $qRows = DB::table('kuota_harians')
                ->whereNotNull('tanggal')
                ->whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->get();
            foreach ($qRows as $qr) {
                $overridesByDate[Carbon::parse($qr->tanggal, self::TZ)->toDateString()] = $qr;
            }
        }

        $bookingsByDate = [];
        if (self::hasTableCached('bookings')) {
            $dateCol = self::hasColumnCached('bookings', 'booking_date')
                ? 'booking_date'
                : (self::hasColumnCached('bookings', 'tanggal_booking') ? 'tanggal_booking' : 'created_at');

            $typeCol = self::hasColumnCached('bookings', 'booking_type')
                ? 'booking_type'
                : (self::hasColumnCached('bookings', 'jenis_layanan') ? 'jenis_layanan' : null);

            $statusCol = self::hasColumnCached('bookings', 'status')
                ? 'status'
                : (self::hasColumnCached('bookings', 'status_pengerjaan') ? 'status_pengerjaan' : null);

            $codeCol = self::hasColumnCached('bookings', 'booking_code')
                ? 'booking_code'
                : (self::hasColumnCached('bookings', 'kode_booking') ? 'kode_booking' : 'id');

            $query = DB::table('bookings');
            self::applyDateFilter($query, 'bookings', $dateCol, '>=', $monthStart->toDateString());
            self::applyDateFilter($query, 'bookings', $dateCol, '<=', $monthEnd->toDateString());

            $hasKendaraan = self::hasTableCached('kendaraans') && self::hasColumnCached('bookings', 'kendaraan_id');
            if ($hasKendaraan) {
                $query->leftJoin('kendaraans', 'bookings.kendaraan_id', '=', 'kendaraans.id');
            }

            $selects = [
                'bookings.id',
                'bookings.' . $dateCol . ' as target_date',
                'bookings.' . $codeCol . ' as kode_tiket',
            ];
            if ($typeCol) $selects[] = 'bookings.' . $typeCol . ' as service_type';
            if ($statusCol) $selects[] = 'bookings.' . $statusCol . ' as status_text';
            if (self::hasColumnCached('bookings', 'total_price')) {
                $selects[] = 'bookings.total_price as booking_price';
            } elseif (self::hasColumnCached('bookings', 'total_harga')) {
                $selects[] = 'bookings.total_harga as booking_price';
            }
            if ($hasKendaraan && self::hasColumnCached('kendaraans', 'jumlah_roda')) {
                $selects[] = 'kendaraans.jumlah_roda as jumlah_roda';
            }
            if ($hasKendaraan && self::hasColumnCached('kendaraans', 'wheel_type')) {
                $selects[] = 'kendaraans.wheel_type as wheel_type';
            }

            $rows = $query->select($selects)->get();

            $paidByBookingId = [];
            if ($rows->isNotEmpty() && self::hasTableCached('transaksis') && self::hasColumnCached('transaksis', 'booking_id')) {
                $trxQuery = DB::table('transaksis')->whereIn('booking_id', $rows->pluck('id')->all());

                $payStatusCol = self::hasColumnCached('transaksis', 'payment_status')
                    ? 'payment_status'
                    : (self::hasColumnCached('transaksis', 'status_pembayaran') ? 'status_pembayaran' : null);

                if ($payStatusCol) {
                    $trxQuery->whereIn(DB::raw("LOWER({$payStatusCol})"), ['lunas', 'paid', 'selesai']);
                }

                $amountCol = self::hasColumnCached('transaksis', 'total_amount')
                    ? 'total_amount'
                    : (self::hasColumnCached('transaksis', 'total_price')
                        ? 'total_price'
                        : (self::hasColumnCached('transaksis', 'total_bayar')
                            ? 'total_bayar'
                            : (self::hasColumnCached('transaksis', 'total_harga') ? 'total_harga' : null)));

                if ($amountCol) {
                    foreach ($trxQuery->select(['booking_id', $amountCol . ' as amt'])->get() as $t) {
                        $paidByBookingId[$t->booking_id] = (int) ($paidByBookingId[$t->booking_id] ?? 0) + (int) $t->amt;
                    }
                }
            }

            foreach ($rows as $b) {
                $dKey = Carbon::parse($b->target_date, self::TZ)->toDateString();
                $b->paid_amount = $paidByBookingId[$b->id] ?? null;
                $bookingsByDate[$dKey][] = $b;
            }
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

            $ov             = $overridesByDate[$dStr] ?? null;
            $isWeeklyClosed = in_array($cursor->dayOfWeek, $defaults['weekly_closed_days'], true);
            $isOpenDate     = !$isWeeklyClosed;
            $qServis        = $defaults['kuota_servis'];
            $qKombo         = $defaults['kuota_kombo'];
            $catatan        = $isWeeklyClosed ? 'Libur Rutin Mingguan' : null;

            if ($ov) {
                $qServis = max(0, (int) ($ov->kuota_servis ?? $qServis));
                if (self::hasColumnCached('kuota_harians', 'kuota_kombo')) {
                    $qKombo = max(0, (int) ($ov->kuota_kombo ?? $qKombo));
                }
                if (property_exists($ov, 'is_open')) {
                    $isOpenDate = (bool) $ov->is_open;
                } elseif (property_exists($ov, 'status_operasional')) {
                    $isOpenDate = strtolower((string) $ov->status_operasional) !== 'tutup';
                }
                if (property_exists($ov, 'catatan') && filled($ov->catatan)) {
                    $catatan = $ov->catatan;
                } elseif (!$isOpenDate) {
                    $catatan = 'Bengkel Libur / Tutup';
                }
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
                $stRaw  = strtolower(trim((string) ($row->status_text ?? 'pending')));
                $srvRaw = strtolower(trim((string) ($row->service_type ?? 'servis')));
                $roda   = (int) ($row->jumlah_roda ?? 0);
                $wheel  = strtolower(trim((string) ($row->wheel_type ?? ($roda === 2 ? 'roda 2' : 'roda 4'))));

                $isCancelled = in_array($stRaw, ['dibatalkan', 'cancelled', 'batal', 'rejected', 'expired', 'hangus'], true);
                $isDone      = in_array($stRaw, ['selesai', 'completed', 'done', 'lunas', 'paid'], true);

                if ($isCancelled) {
                    $dayBatal++;
                    continue;
                }

                $dayTotal++;
                if ($isDone) $daySelesai++; else $dayProses++;

                if (str_contains($srvRaw, 'kombo') || str_contains($srvRaw, 'combo')) {
                    $uKombo++;
                    if ($isDone) $dKombo++;
                } elseif (str_contains($srvRaw, 'cuci') || str_contains($srvRaw, 'wash')) {
                    $uCuci++;
                    if ($isDone) $dCuci++;
                    if ($roda === 2 || str_contains($wheel, '2')) $cR2++; else $cR4++;
                } else {
                    $uServis++;
                    if ($isDone) $dServis++;
                }

                $nominal = $row->paid_amount ?? (int) ($row->booking_price ?? 0);
                if ($isDone || $row->paid_amount !== null) {
                    $dayOmzet += $nominal;
                }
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

            if ($uServis > $peakServisMonth) $peakServisMonth = $uServis;
            if ($uKombo > $peakKomboMonth)   $peakKomboMonth  = $uKombo;
            if ($uCuci > $peakCuciMonth)     $peakCuciMonth   = $uCuci;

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
        self::runExpireOverdueThrottled();

        $dateObj  = Carbon::parse($tanggal, self::TZ);
        $dateStr  = $dateObj->toDateString();
        $todayStr = now(self::TZ)->toDateString();
        $liveOp   = self::isWorkshopCurrentlyOpen();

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

        $unitList = [];

        if (self::hasTableCached('bookings')) {
            $dateCol = self::hasColumnCached('bookings', 'booking_date')
                ? 'booking_date'
                : (self::hasColumnCached('bookings', 'tanggal_booking') ? 'tanggal_booking' : 'created_at');

            $typeCol = self::hasColumnCached('bookings', 'booking_type')
                ? 'booking_type'
                : (self::hasColumnCached('bookings', 'jenis_layanan') ? 'jenis_layanan' : null);

            $statusCol = self::hasColumnCached('bookings', 'status')
                ? 'status'
                : (self::hasColumnCached('bookings', 'status_pengerjaan') ? 'status_pengerjaan' : null);

            $codeCol = self::hasColumnCached('bookings', 'booking_code')
                ? 'booking_code'
                : (self::hasColumnCached('bookings', 'kode_booking') ? 'kode_booking' : 'id');

            $query = DB::table('bookings');
            self::applyDateFilter($query, 'bookings', $dateCol, '=', $dateStr);

            $hasKendaraan = self::hasTableCached('kendaraans') && self::hasColumnCached('bookings', 'kendaraan_id');
            $hasUser      = self::hasTableCached('users') && self::hasColumnCached('bookings', 'user_id');

            if ($hasKendaraan) $query->leftJoin('kendaraans', 'bookings.kendaraan_id', '=', 'kendaraans.id');
            if ($hasUser) $query->leftJoin('users', 'bookings.user_id', '=', 'users.id');

            $selects = [
                'bookings.id',
                'bookings.' . $codeCol . ' as kode_tiket',
                'bookings.created_at as created_at',
            ];
            if ($typeCol) $selects[] = 'bookings.' . $typeCol . ' as service_type';
            if ($statusCol) $selects[] = 'bookings.' . $statusCol . ' as status_text';
            if (self::hasColumnCached('bookings', 'booking_source')) $selects[] = 'bookings.booking_source as source_text';
            elseif (self::hasColumnCached('bookings', 'source')) $selects[] = 'bookings.source as source_text';
            if (self::hasColumnCached('bookings', 'is_walk_in')) $selects[] = 'bookings.is_walk_in as is_walk_in';
            if (self::hasColumnCached('bookings', 'total_price')) {
                $selects[] = 'bookings.total_price as booking_price';
            } elseif (self::hasColumnCached('bookings', 'total_harga')) {
                $selects[] = 'bookings.total_harga as booking_price';
            }
            if ($hasKendaraan) {
                if (self::hasColumnCached('kendaraans', 'plate_number')) $selects[] = 'kendaraans.plate_number as plate_number';
                if (self::hasColumnCached('kendaraans', 'vehicle_name')) $selects[] = 'kendaraans.vehicle_name as vehicle_name';
                if (self::hasColumnCached('kendaraans', 'jumlah_roda')) $selects[] = 'kendaraans.jumlah_roda as jumlah_roda';
            }
            if ($hasUser && self::hasColumnCached('users', 'name')) {
                $selects[] = 'users.name as user_name';
            }

            $rows = $query->select($selects)->orderBy('bookings.id')->get();

            foreach ($rows as $row) {
                $stRaw   = strtolower(trim((string) ($row->status_text ?? 'menunggu')));
                $srvRaw  = strtolower(trim((string) ($row->service_type ?? 'servis')));
                $kodeStr = (string) ($row->kode_tiket ?? ('#' . $row->id));

                $isWalkIn = (bool) ($row->is_walk_in ?? false)
                    || str_contains(strtolower((string) ($row->source_text ?? '')), 'walk')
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
                    if ($isWalkIn) $summary['walkin_count']++; else $summary['online_count']++;
                    if ($isDone) $summary['selesai_count']++; else $summary['proses_count']++;
                }

                $nominal = (int) ($row->booking_price ?? 0);
                if (!$isCancelled && $isDone) {
                    $summary['omzet_lunas'] += $nominal;
                }

                $unitList[] = [
                    'kode'       => $kodeStr,
                    'plat'       => strtoupper((string) ($row->plate_number ?? '-')),
                    'kendaraan'  => (string) ($row->vehicle_name ?? 'Unit Kendaraan'),
                    'layanan'    => $srvCategory,
                    'sumber'     => $isWalkIn ? 'Walk-In Kasir' : 'Booking Online',
                    'status'     => strtoupper((string) ($row->status_text ?? 'MENUNGGU')),
                    'is_batal'   => $isCancelled,
                    'is_selesai' => $isDone,
                    'jam'        => !empty($row->created_at) ? Carbon::parse($row->created_at, self::TZ)->format('H:i') : '-',
                    'nominal'    => $nominal,
                ];
            }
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
            : now(self::TZ)->toDateString();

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

    public static function recordUsage(
        string|\DateTimeInterface|null $tanggal = null,
        string $jenisLayanan = 'servis',
        int $delta = 1
    ): array {
        $dateStr = $tanggal
            ? Carbon::parse($tanggal, self::TZ)->toDateString()
            : now(self::TZ)->toDateString();

        unset(self::$dateQuotaCache[$dateStr]);
        $usage = self::countUsageForDate($dateStr);

        if (self::hasTableCached('kuota_harians')) {
            $row = DB::table('kuota_harians')->where('tanggal', $dateStr)->first();
            if ($row) {
                $update = [];
                if (self::hasColumnCached('kuota_harians', 'terpakai_servis')) {
                    $update['terpakai_servis'] = $usage['servis'];
                }
                if (self::hasColumnCached('kuota_harians', 'terpakai_kombo')) {
                    $update['terpakai_kombo'] = $usage['kombo'];
                }
                if (self::hasColumnCached('kuota_harians', 'terpakai_cuci')) {
                    $update['terpakai_cuci'] = $usage['cuci'];
                }
                if (self::hasColumnCached('kuota_harians', 'updated_at')) {
                    $update['updated_at'] = now(self::TZ);
                }
                if (!empty($update)) {
                    DB::table('kuota_harians')->where('id', $row->id)->update($update);
                }
            }
        }

        return $usage;
    }
}
