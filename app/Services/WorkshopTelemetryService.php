<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\ServiceReview;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class WorkshopTelemetryService
{
    public const TZ = 'Asia/Jakarta';

    /**
     * Ringkasan rating & ulasan pelanggan untuk header Kasir & SuperAdmin.
     */
    public static function getReviewSummary(): array
    {
        return Cache::remember('workshop_review_summary', 15, function () {
            try {
                $hasTable = Cache::rememberForever('schema_has_service_reviews_v1', function () {
                    return Schema::hasTable('service_reviews');
                });

                if (!$hasTable) {
                    return ['count' => 0, 'avg' => 0.0, 'unreplied' => 0];
                }

                $count     = (int) ServiceReview::count();
                $avg       = $count > 0 ? round((float) ServiceReview::avg('rating'), 1) : 0.0;
                $unreplied = (int) ServiceReview::whereNull('kasir_reply')->count();

                return [
                    'count'     => $count,
                    'avg'       => $avg,
                    'unreplied' => $unreplied,
                ];
            } catch (\Throwable $e) {
                return ['count' => 0, 'avg' => 0.0, 'unreplied' => 0];
            }
        });
    }

    /**
     * Normalisasi kuota harian dari DailyQuotaService sebagai satu-satunya sumber kebenaran.
     * Menggunakan kunci exact dari DailyQuotaService::getQuotaForDate() tanpa kueri ulang.
     */
    public static function getLiveQuotaSummary(string $todayStr): array
    {
        $rawQuota = DailyQuotaService::getQuotaForDate($todayStr);

        $servisMax  = (int) ($rawQuota['kuota_servis'] ?? 0);
        $servisUsed = (int) ($rawQuota['terpakai_servis'] ?? 0);
        $servisRem  = max(0, (int) ($rawQuota['sisa_servis'] ?? ($servisMax - $servisUsed)));
        $servisPct  = (int) ($rawQuota['persen_servis'] ?? ($servisMax > 0 ? min(100, round(($servisUsed / $servisMax) * 100)) : 0));

        $komboMax   = (int) ($rawQuota['kuota_kombo'] ?? 0);
        $komboUsed  = (int) ($rawQuota['terpakai_kombo'] ?? 0);
        $komboRem   = max(0, (int) ($rawQuota['sisa_kombo'] ?? ($komboMax - $komboUsed)));
        $komboPct   = (int) ($rawQuota['persen_kombo'] ?? ($komboMax > 0 ? min(100, round(($komboUsed / $komboMax) * 100)) : 0));

        $cuciUsed   = (int) ($rawQuota['terpakai_cuci'] ?? 0);

        return [
            'date'           => $todayStr,
            'is_open'        => (bool) ($rawQuota['is_open'] ?? true),
            'catatan'        => $rawQuota['catatan'] ?? null,
            'servis_used'    => $servisUsed,
            'servis_max'     => $servisMax,
            'servis_rem'     => $servisRem,
            'servis_pct'     => $servisPct,
            'kombo_used'     => $komboUsed,
            'kombo_max'      => $komboMax,
            'kombo_rem'      => $komboRem,
            'kombo_pct'      => $komboPct,
            'cuci_used'      => $cuciUsed,
            'cuci_roda_4'    => (int) ($rawQuota['cuci_roda_4'] ?? 0),
            'cuci_roda_2'    => (int) ($rawQuota['cuci_roda_2'] ?? 0),
            'cuci_unlimited' => true,
        ];
    }

    /**
     * Analitik & grafik layanan 30 hari dengan cache 10 detik untuk mencegah beban polling berulang.
     */
    public static function getMarketAnalytics(int $maxDays = 30, string $tz = self::TZ): array
    {
        $todayKey = Carbon::today($tz)->toDateString();

        return Cache::remember("workshop_market_analytics_{$maxDays}_{$todayKey}", 10, function () use ($maxDays, $tz) {
            $startDate    = Carbon::today($tz)->subDays($maxDays - 1);
            $startDateStr = $startDate->toDateString();
            $startUtc     = $startDate->copy()->startOfDay()->setTimezone(config('app.timezone', 'UTC'));

            $records = Booking::select(['id', 'booking_type', 'booking_date', 'status', 'total_price', 'created_at'])
                ->with([
                    'transaksi:id,booking_id,payment_status,subtotal,total_amount,paid_at',
                ])
                ->whereNotIn('status', ['cancelled', 'batal', 'expired'])
                ->where(function ($q) use ($startDateStr, $startUtc) {
                    $q->where('booking_date', '>=', $startDateStr)
                        ->orWhere(function ($sub) use ($startUtc) {
                            $sub->whereNull('booking_date')
                                ->where('created_at', '>=', $startUtc);
                        });
                })
                ->get();

            // Hanya muat relasi items bagi tiket yang belum memiliki nominal final (hemat RAM & query)
            $zeroNominalIds = $records->filter(function (Booking $b) {
                $txTotal = $b->transaksi ? (int) ($b->transaksi->effective_total ?? $b->transaksi->total_amount ?? 0) : 0;
                return $txTotal <= 0 && (int) ($b->total_price ?? 0) <= 0;
            })->pluck('id')->all();

            if (!empty($zeroNominalIds)) {
                $records->whereIn('id', $zeroNominalIds)->load('items:id,booking_id,approval_status,agreed_price');
            }

            $dailyMap = [];
            for ($i = 0; $i < $maxDays; $i++) {
                $dateObj = $startDate->copy()->addDays($i);
                $key     = $dateObj->toDateString();

                $dailyMap[$key] = [
                    'date'           => $key,
                    'label'          => $dateObj->translatedFormat('d M'),
                    'full_date'      => $dateObj->translatedFormat('d M Y'),
                    'cuci_booked'    => 0,
                    'servis_booked'  => 0,
                    'kombo_booked'   => 0,
                    'cuci_paid'      => 0,
                    'servis_paid'    => 0,
                    'kombo_paid'     => 0,
                    'total_booked'   => 0,
                    'total_paid'     => 0,
                    'revenue'        => 0,
                    'revenue_cuci'   => 0,
                    'revenue_servis' => 0,
                    'revenue_kombo'  => 0,
                    'sessions'       => [
                        '08-10' => 0,
                        '10-12' => 0,
                        '12-14' => 0,
                        '14-16' => 0,
                        '16-18' => 0,
                    ],
                ];
            }

            $pipelineUnits = 0;
            $pipelineValue = 0;

            foreach ($records as $booking) {
                $status = strtolower(trim((string) ($booking->status ?? 'pending')));
                if (in_array($status, ['cancelled', 'batal', 'expired'], true)) {
                    continue;
                }

                $rawDate = $booking->booking_date ?: $booking->created_at;
                if (!$rawDate) {
                    continue;
                }

                $dateKey = Carbon::parse($rawDate)->timezone($tz)->toDateString();
                if (!isset($dailyMap[$dateKey])) {
                    continue;
                }

                $serviceKey = self::normalizeServiceType((string) ($booking->booking_type ?? ''));
                $txPaid     = $booking->transaksi && (
                    strtolower((string) ($booking->transaksi->effective_payment_status ?? $booking->transaksi->payment_status ?? '')) === 'paid'
                );
                $isPaid     = in_array($status, ['completed', 'paid', 'finished'], true) || $txPaid;
                $amount     = self::resolveBookingAmount($booking);

                $dailyMap[$dateKey][$serviceKey . '_booked']++;
                $dailyMap[$dateKey]['total_booked']++;

                $hour = $booking->created_at ? (int) Carbon::parse($booking->created_at)->timezone($tz)->format('H') : 10;
                if ($hour < 10) {
                    $dailyMap[$dateKey]['sessions']['08-10']++;
                } elseif ($hour < 12) {
                    $dailyMap[$dateKey]['sessions']['10-12']++;
                } elseif ($hour < 14) {
                    $dailyMap[$dateKey]['sessions']['12-14']++;
                } elseif ($hour < 16) {
                    $dailyMap[$dateKey]['sessions']['14-16']++;
                } else {
                    $dailyMap[$dateKey]['sessions']['16-18']++;
                }

                if ($isPaid) {
                    $dailyMap[$dateKey][$serviceKey . '_paid']++;
                    $dailyMap[$dateKey]['total_paid']++;
                    $dailyMap[$dateKey]['revenue'] += $amount;
                    $dailyMap[$dateKey]['revenue_' . $serviceKey] += $amount;
                } else {
                    $pipelineUnits++;
                    $pipelineValue += $amount;
                }
            }

            $series        = array_values($dailyMap);
            $todayData     = $series[count($series) - 1];
            $yesterdayData = count($series) >= 2 ? $series[count($series) - 2] : $todayData;

            return [
                'days'           => $series,
                'today'          => $todayData,
                'yesterday'      => $yesterdayData,
                'pipeline_units' => $pipelineUnits,
                'pipeline_value' => $pipelineValue,
            ];
        });
    }

    public static function normalizeServiceType(string $rawType): string
    {
        $clean = strtolower(trim($rawType));

        if (str_contains($clean, 'kombo') || str_contains($clean, 'combo')) {
            return 'kombo';
        }
        if (str_contains($clean, 'cuci') || str_contains($clean, 'wash')) {
            return 'cuci';
        }

        return 'servis';
    }

    public static function resolveBookingAmount(Booking $booking): int
    {
        if ($booking->transaksi) {
            $eff = (int) ($booking->transaksi->effective_total ?? $booking->transaksi->total_amount ?? 0);
            if ($eff > 0) {
                return $eff;
            }
        }

        $bookingTotal = (int) ($booking->total_price ?? 0);
        if ($bookingTotal > 0) {
            return $bookingTotal;
        }

        if ($booking->relationLoaded('items') && $booking->items->isNotEmpty()) {
            return (int) $booking->items
                ->where('approval_status', '!=', 'rejected')
                ->sum('agreed_price');
        }

        return 0;
    }
}
