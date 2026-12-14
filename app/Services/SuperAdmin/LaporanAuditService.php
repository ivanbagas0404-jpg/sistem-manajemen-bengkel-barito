<?php

namespace App\Services\SuperAdmin;

use App\Models\AuditLog;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\LazyCollection;

class LaporanAuditService
{
    public const TZ = 'Asia/Jakarta';

    private function hasAuditLogsTable(): bool
    {
        return Cache::rememberForever('schema_has_audit_logs_v1', function () {
            return Schema::hasTable('audit_logs');
        });
    }

    public function buildPaidTransactionsQuery(array $filters): Builder
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo   = $filters['date_to'] ?? null;
        $appTz    = config('app.timezone', 'UTC');

        $fromBound = $dateFrom
            ? Carbon::parse($dateFrom, self::TZ)->startOfDay()->timezone($appTz)
            : null;
        $toBound = $dateTo
            ? Carbon::parse($dateTo, self::TZ)->endOfDay()->timezone($appTz)
            : null;

        return Transaksi::with([
                'booking:id,booking_code,booking_type,user_id,kendaraan_id,total_price',
                'booking.vehicle:id,plate_number,vehicle_name,jumlah_roda',
                'booking.user:id,name',
                'verifier:id,name',
            ])
            ->where(function (Builder $q) {
                $q->where('payment_status', 'paid')
                    ->orWhere(function (Builder $legacy) {
                        $legacy->whereNotNull('paid_at')
                            ->whereNotIn('payment_status', ['rejected', 'pending_verification']);
                    });
            })
            ->when($fromBound, fn (Builder $q) => $q->where('created_at', '>=', $fromBound))
            ->when($toBound, fn (Builder $q) => $q->where('created_at', '<=', $toBound))
            ->orderByDesc('created_at');
    }

    public function cursorPaidTransactions(array $filters): LazyCollection
    {
        return $this->buildPaidTransactionsQuery($filters)->cursor();
    }

    public function buildFullPayload(array $filters): array
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo   = $filters['date_to'] ?? null;
        $appTz    = config('app.timezone', 'UTC');

        $fromBound = $dateFrom
            ? Carbon::parse($dateFrom, self::TZ)->startOfDay()->timezone($appTz)
            : null;
        $toBound = $dateTo
            ? Carbon::parse($dateTo, self::TZ)->endOfDay()->timezone($appTz)
            : null;

        $allTransactions = Transaksi::with([
                'booking:id,booking_code,booking_type,user_id,kendaraan_id,total_price',
                'booking.vehicle:id,plate_number,vehicle_name,jumlah_roda',
                'booking.user:id,name',
                'booking.approvedItems:id,booking_id,item_type,agreed_price',
                'user:id,name',
                'verifier:id,name',
            ])
            ->when($fromBound, fn ($q) => $q->where('created_at', '>=', $fromBound))
            ->when($toBound, fn ($q) => $q->where('created_at', '<=', $toBound))
            ->orderByDesc('created_at')
            ->limit(2500)
            ->get();

        $paidTransactions = $allTransactions->filter(fn (Transaksi $t) => $t->effective_payment_status === 'paid');

        $grossRevenue      = $paidTransactions->sum(fn (Transaksi $t) => $t->effective_total);
        $totalSubtotal     = $paidTransactions->sum(fn (Transaksi $t) => (int) ($t->subtotal ?: $t->effective_total));
        $totalTax          = $paidTransactions->sum(fn (Transaksi $t) => (int) $t->tax_amount);
        $totalPaidCount    = $paidTransactions->count();
        $averageTicketSize = $totalPaidCount > 0 ? (int) round($grossRevenue / $totalPaidCount) : 0;

        $cashRevenue = $paidTransactions
            ->filter(fn (Transaksi $t) => strtolower((string) $t->payment_method) === 'cash')
            ->sum(fn (Transaksi $t) => $t->effective_total);

        $qrisRevenue = $paidTransactions
            ->filter(fn (Transaksi $t) => str_contains(strtolower((string) $t->payment_method), 'qris'))
            ->sum(fn (Transaksi $t) => $t->effective_total);

        $transferRevenue = max(0, $grossRevenue - $cashRevenue - $qrisRevenue);

        $revServis = 0;
        $revCuci   = 0;
        $revKombo  = 0;
        $cntServis = 0;
        $cntCuci   = 0;
        $cntKombo  = 0;

        $revRoda4  = 0;
        $revRoda2  = 0;
        $cntRoda4  = 0;
        $cntRoda2  = 0;

        $revJasaItem       = 0;
        $revPartItem       = 0;
        $revAdjustmentItem = 0;

        foreach ($paidTransactions as $trx) {
            $nom     = $trx->effective_total;
            $booking = $trx->booking;
            $bType   = strtolower((string) ($booking->booking_type ?? 'servis'));

            if (str_contains($bType, 'kombo') || str_contains($bType, 'combo')) {
                $revKombo += $nom;
                $cntKombo++;
            } elseif (str_contains($bType, 'cuci') || str_contains($bType, 'wash')) {
                $revCuci += $nom;
                $cntCuci++;
            } else {
                $revServis += $nom;
                $cntServis++;
            }

            $veh  = $booking?->vehicle;
            $roda = (int) ($veh->jumlah_roda ?? 4);
            if ($roda === 2) {
                $revRoda2 += $nom;
                $cntRoda2++;
            } else {
                $revRoda4 += $nom;
                $cntRoda4++;
            }

            $snapshot = is_array($trx->items) ? $trx->items : [];
            if (!empty($snapshot)) {
                foreach ($snapshot as $it) {
                    $iType  = strtolower((string) ($it['item_type'] ?? 'service'));
                    $iPrice = (int) ($it['price'] ?? $it['agreed_price'] ?? 0);
                    if ($iType === 'part') {
                        $revPartItem += $iPrice;
                    } elseif ($iType === 'adjustment') {
                        $revAdjustmentItem += $iPrice;
                    } else {
                        $revJasaItem += $iPrice;
                    }
                }
            } elseif ($booking && $booking->approvedItems->isNotEmpty()) {
                foreach ($booking->approvedItems as $bi) {
                    if (strtolower((string) $bi->item_type) === 'part') {
                        $revPartItem += (int) $bi->agreed_price;
                    } else {
                        $revJasaItem += (int) $bi->agreed_price;
                    }
                }
            } else {
                $revJasaItem += $nom;
            }
        }

        $dailyTrend = $this->buildDailyTrend($paidTransactions, $dateFrom, $dateTo);

        $unlockedPaidTrx = $paidTransactions->filter(fn (Transaksi $t) => !(bool) ($t->is_locked ?? true));
        $varianceTrx = $allTransactions->filter(function (Transaksi $t) {
            if (!$t->booking) {
                return false;
            }
            $bTotal = (int) ($t->booking->total_price ?? 0);
            $tTotal = $t->effective_total;
            return $bTotal > 0 && $tTotal > 0 && $bTotal !== $tTotal;
        });
        $rejectedTrx      = $allTransactions->filter(fn (Transaksi $t) => $t->effective_payment_status === 'rejected');
        $pendingVerifyTrx = $allTransactions->filter(fn (Transaksi $t) => $t->effective_payment_status === 'pending_verification');

        $hasAuditTable = $this->hasAuditLogsTable();
        $auditLogs = $hasAuditTable
            ? AuditLog::with('user:id,name,role')->filter($filters)->orderByDesc('created_at')->paginate(15)->withQueryString()
            : collect();

        if ($hasAuditTable) {
            $criticalCond = "(action LIKE '%UNLOCK%' OR action LIKE '%DELETE%' OR action LIKE '%REJECT%' OR action LIKE '%CANCEL%')";
            $warningCond  = "(action LIKE '%EDIT%' OR action LIKE '%OVERRIDE%' OR action LIKE '%UPDATE%' OR action LIKE '%RESET%')";

            $summaryRow = AuditLog::filter($filters)
                ->selectRaw("
                    COUNT(*) as total,
                    COALESCE(SUM(CASE WHEN {$criticalCond} THEN 1 ELSE 0 END), 0) as critical,
                    COALESCE(SUM(CASE WHEN NOT {$criticalCond} AND {$warningCond} THEN 1 ELSE 0 END), 0) as warning,
                    COALESCE(SUM(CASE WHEN NOT {$criticalCond} AND NOT {$warningCond} THEN 1 ELSE 0 END), 0) as normal
                ")
                ->first();

            $auditSummary = [
                'total'    => (int) ($summaryRow->total ?? 0),
                'critical' => (int) ($summaryRow->critical ?? 0),
                'warning'  => (int) ($summaryRow->warning ?? 0),
                'normal'   => (int) ($summaryRow->normal ?? 0),
            ];

            $filterMeta = Cache::remember('audit_filter_meta_v1', 60, function () {
                $actions  = AuditLog::select('action')->distinct()->orderBy('action')->pluck('action')->all();
                $targets  = AuditLog::select('target_type')->whereNotNull('target_type')->distinct()->orderBy('target_type')->pluck('target_type')->all();
                $actorIds = AuditLog::select('user_id')->whereNotNull('user_id')->distinct()->pluck('user_id')->all();
                $actors   = !empty($actorIds)
                    ? User::whereIn('id', $actorIds)->orderBy('name')->get(['id', 'name', 'role'])
                    : collect();

                return [
                    'actions' => $actions,
                    'targets' => $targets,
                    'actors'  => $actors,
                ];
            });

            $availableActions = $filterMeta['actions'];
            $availableTargets = $filterMeta['targets'];
            $availableActors  = $filterMeta['actors'];
        } else {
            $auditSummary = [
                'total'    => 0,
                'critical' => 0,
                'warning'  => 0,
                'normal'   => 0,
            ];
            $availableActions = [];
            $availableTargets = [];
            $availableActors  = collect();
        }

        return [
            'filters'            => $filters,
            'periodLabel'        => $this->formatPeriodLabel($dateFrom, $dateTo),
            'paidTransactions'   => $paidTransactions,
            'grossRevenue'       => $grossRevenue,
            'totalSubtotal'      => $totalSubtotal,
            'totalTax'           => $totalTax,
            'totalPaidCount'     => $totalPaidCount,
            'averageTicketSize'  => $averageTicketSize,
            'cashRevenue'        => $cashRevenue,
            'qrisRevenue'        => $qrisRevenue,
            'transferRevenue'    => $transferRevenue,
            'revServis'          => $revServis,
            'revCuci'            => $revCuci,
            'revKombo'           => $revKombo,
            'cntServis'          => $cntServis,
            'cntCuci'            => $cntCuci,
            'cntKombo'           => $cntKombo,
            'revRoda4'           => $revRoda4,
            'revRoda2'           => $revRoda2,
            'cntRoda4'           => $cntRoda4,
            'cntRoda2'           => $cntRoda2,
            'revJasaItem'        => $revJasaItem,
            'revPartItem'        => $revPartItem,
            'revAdjustmentItem'  => $revAdjustmentItem,
            'dailyTrend'         => $dailyTrend,
            'unlockedPaidTrx'    => $unlockedPaidTrx,
            'varianceTrx'        => $varianceTrx,
            'rejectedTrx'        => $rejectedTrx,
            'pendingVerifyTrx'   => $pendingVerifyTrx,
            'auditLogs'          => $auditLogs,
            'auditSummary'       => $auditSummary,
            'availableActions'   => $availableActions,
            'availableTargets'   => $availableTargets,
            'availableActors'    => $availableActors,
        ];
    }

    public function buildAuditDetailPayload(AuditLog $auditLog): array
    {
        $auditLog->loadMissing('user:id,name,role');

        $relatedTransaksiUrl = null;
        if (strcasecmp((string) $auditLog->target_type, 'Transaksi') === 0 && $auditLog->target_id) {
            if (Transaksi::where('id', $auditLog->target_id)->exists()) {
                $relatedTransaksiUrl = route('superadmin.transaksi', ['inspect' => $auditLog->target_id]);
            }
        }

        return [
            'id'                    => $auditLog->id,
            'action'                => $auditLog->action,
            'risk_level'            => $auditLog->risk_level,
            'actor_name'            => $auditLog->user->name ?? 'System / Otomatis',
            'actor_role'            => strtoupper((string) ($auditLog->user->role ?? 'SYSTEM')),
            'target_type'           => $auditLog->target_type ?? '-',
            'target_id'             => $auditLog->target_id,
            'reference_code'        => $auditLog->reference_code ?? '-',
            'reason'                => $auditLog->reason ?? 'Tidak ada catatan tambahan.',
            'ip_address'            => $auditLog->ip_address ?? '-',
            'created_at_wib'        => optional($auditLog->created_at)->timezone(self::TZ)->format('d M Y, H:i:s') . ' WIB',
            'relative_time'         => optional($auditLog->created_at)->diffForHumans() ?? '-',
            'diff_rows'             => $auditLog->buildDiffRows(),
            'related_transaksi_url' => $relatedTransaksiUrl,
        ];
    }

    private function buildDailyTrend(Collection $paidTransactions, ?string $dateFrom, ?string $dateTo): array
    {
        $now   = Carbon::now(self::TZ);
        $end   = $dateTo ? Carbon::parse($dateTo, self::TZ) : $now->copy();
        $start = $dateFrom ? Carbon::parse($dateFrom, self::TZ) : $end->copy()->subDays(13);

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy(), $start->copy()];
        }

        if ($start->diffInDays($end) > 30) {
            $start = $end->copy()->subDays(30);
        }

        $grouped = $paidTransactions->groupBy(function (Transaksi $t) {
            return optional($t->created_at)->timezone(self::TZ)->format('Y-m-d');
        });

        $series = [];
        $maxVal = 1;

        foreach (CarbonPeriod::create($start, $end) as $day) {
            $key     = $day->format('Y-m-d');
            $dayRows = $grouped->get($key, collect());
            $total   = $dayRows->sum(fn (Transaksi $t) => $t->effective_total);
            if ($total > $maxVal) {
                $maxVal = $total;
            }
            $series[] = [
                'date'       => $key,
                'label'      => $day->format('d/m'),
                'full_label' => $day->translatedFormat('d M Y'),
                'total'      => $total,
                'count'      => $dayRows->count(),
            ];
        }

        return [
            'max'    => $maxVal,
            'points' => $series,
        ];
    }

    private function formatPeriodLabel(?string $dateFrom, ?string $dateTo): string
    {
        if (!$dateFrom && !$dateTo) {
            return 'Seluruh Riwayat Waktu';
        }
        $fromFmt = $dateFrom ? Carbon::parse($dateFrom, self::TZ)->format('d M Y') : 'Awal';
        $toFmt   = $dateTo ? Carbon::parse($dateTo, self::TZ)->format('d M Y') : 'Sekarang';
        return "{$fromFmt} — {$toFmt}";
    }
}
