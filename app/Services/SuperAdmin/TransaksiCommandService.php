<?php

namespace App\Services\SuperAdmin;

use App\Models\AuditLog;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class TransaksiCommandService
{
    public const TZ = 'Asia/Jakarta';

    public function resolveActorId(): ?int
    {
        return Auth::guard('superadmin')->id()
            ?? Auth::guard('kasir')->id()
            ?? Auth::id();
    }

    private function computeTodayAndGlobalStats(): array
    {
        $nowWib   = Carbon::now(self::TZ);
        $appTz    = config('app.timezone', 'UTC');
        $startUtc = $nowWib->copy()->startOfDay()->setTimezone($appTz);
        $endUtc   = $nowWib->copy()->endOfDay()->setTimezone($appTz);

        $paidCond = "(payment_status = 'paid' OR (paid_at IS NOT NULL AND (payment_status IS NULL OR payment_status NOT IN ('rejected', 'pending_verification'))))";
        $nomExpr  = "COALESCE(NULLIF(total_amount, 0), subtotal, 0)";

        $todayAgg = Transaksi::whereBetween('created_at', [$startUtc, $endUtc])
            ->selectRaw("
                COALESCE(SUM(CASE WHEN {$paidCond} THEN {$nomExpr} ELSE 0 END), 0) as omzet_hari_ini,
                COALESCE(SUM(CASE WHEN {$paidCond} AND LOWER(COALESCE(payment_method, 'cash')) = 'cash' THEN {$nomExpr} ELSE 0 END), 0) as omzet_cash,
                COALESCE(SUM(CASE WHEN {$paidCond} AND LOWER(COALESCE(payment_method, 'cash')) != 'cash' THEN {$nomExpr} ELSE 0 END), 0) as omzet_noncash,
                COALESCE(SUM(CASE WHEN {$paidCond} THEN 1 ELSE 0 END), 0) as jumlah_lunas
            ")
            ->first();

        $globalAgg = Transaksi::selectRaw("
                COALESCE(SUM(CASE WHEN payment_status = 'pending_verification' THEN 1 ELSE 0 END), 0) as pending_count,
                COALESCE(SUM(CASE WHEN is_locked = 1 THEN 1 ELSE 0 END), 0) as count_locked,
                COALESCE(SUM(CASE WHEN is_locked = 0 THEN 1 ELSE 0 END), 0) as count_unlocked,
                COALESCE(SUM(CASE WHEN payment_status = 'rejected' THEN 1 ELSE 0 END), 0) as count_rejected
            ")
            ->first();

        return [
            'omzetHariIni'        => (int) ($todayAgg->omzet_hari_ini ?? 0),
            'omzetCashHariIni'    => (int) ($todayAgg->omzet_cash ?? 0),
            'omzetNonCashHariIni' => (int) ($todayAgg->omzet_noncash ?? 0),
            'jumlahLunasHariIni'  => (int) ($todayAgg->jumlah_lunas ?? 0),
            'pendingCount'        => (int) ($globalAgg->pending_count ?? 0),
            'countLocked'         => (int) ($globalAgg->count_locked ?? 0),
            'countUnlocked'       => (int) ($globalAgg->count_unlocked ?? 0),
            'countRejected'       => (int) ($globalAgg->count_rejected ?? 0),
        ];
    }

    public function getPagePayload(array $filters): array
    {
        $pendingQueue = Transaksi::with([
                'booking:id,booking_code,booking_type,user_id,kendaraan_id,total_price',
                'booking.vehicle:id,plate_number,vehicle_name',
                'booking.user:id,name,phone',
                'booking.approvedItems:id,booking_id,item_name,agreed_price',
                'user:id,name',
            ])
            ->where('payment_status', 'pending_verification')
            ->orderBy('updated_at', 'asc')
            ->get();

        $stats = $this->computeTodayAndGlobalStats();

        $totalOmzetTerfilter = (int) (clone Transaksi::query()->filter($filters))
            ->where(function ($q) {
                $q->where('payment_status', 'paid')
                    ->orWhere(function ($legacy) {
                        $legacy->whereNotNull('paid_at')
                            ->whereNotIn('payment_status', ['rejected', 'pending_verification']);
                    });
            })
            ->selectRaw('COALESCE(SUM(COALESCE(NULLIF(total_amount, 0), subtotal, 0)), 0) as agg_total')
            ->value('agg_total');

        $transaksis = Transaksi::with([
                'booking:id,booking_code,booking_type,user_id,kendaraan_id,total_price',
                'booking.vehicle:id,plate_number,vehicle_name',
                'booking.user:id,name,phone',
                'booking.approvedItems:id,booking_id,item_name,agreed_price',
                'user:id,name',
                'verifier:id,name',
                'unlocker:id,name',
            ])
            ->filter($filters)
            ->orderByRaw("CASE payment_status WHEN 'pending_verification' THEN 1 WHEN 'rejected' THEN 2 WHEN 'unpaid' THEN 3 ELSE 4 END")
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return [
            'filters'             => $filters,
            'pendingQueue'        => $pendingQueue,
            'transaksis'          => $transaksis,
            'omzetHariIni'        => $stats['omzetHariIni'],
            'omzetCashHariIni'    => $stats['omzetCashHariIni'],
            'omzetNonCashHariIni' => $stats['omzetNonCashHariIni'],
            'totalOmzetTerfilter' => $totalOmzetTerfilter,
            'jumlahLunasHariIni'  => $stats['jumlahLunasHariIni'],
            'pendingCount'        => $pendingQueue->count(),
            'countLocked'         => $stats['countLocked'],
            'countUnlocked'       => $stats['countUnlocked'],
            'countRejected'       => $stats['countRejected'],
        ];
    }

    public function buildLiveTelemetry(array $filters): array
    {
        $stats     = $this->computeTodayAndGlobalStats();
        $latestSig = Transaksi::max('updated_at');

        return [
            'status'                => 'ok',
            'synced_at'             => now(self::TZ)->format('H:i:s') . ' WIB',
            'signature'             => md5(($latestSig ? (string) $latestSig : '0') . '|' . $stats['pendingCount'] . '|' . $stats['countUnlocked'] . '|' . $stats['omzetHariIni']),
            'omzet_hari_ini_fmt'    => 'Rp ' . number_format($stats['omzetHariIni'], 0, ',', '.'),
            'omzet_cash_fmt'        => 'Rp ' . number_format($stats['omzetCashHariIni'], 0, ',', '.'),
            'omzet_noncash_fmt'     => 'Rp ' . number_format($stats['omzetNonCashHariIni'], 0, ',', '.'),
            'jumlah_lunas_hari_ini' => $stats['jumlahLunasHariIni'],
            'pending_count'         => $stats['pendingCount'],
            'count_locked'          => $stats['countLocked'],
            'count_unlocked'        => $stats['countUnlocked'],
            'count_rejected'        => $stats['countRejected'],
        ];
    }

    public function buildForensicDetail(Transaksi $transaksi): array
    {
        $transaksi->loadMissing([
            'booking.vehicle',
            'booking.user',
            'booking.items',
            'booking.approvedItems',
            'user',
            'verifier',
            'unlocker',
        ]);

        $auditHistory = [];
        $hasAudit     = Cache::rememberForever('schema_has_audit_logs_v1', fn () => Schema::hasTable('audit_logs'));

        if ($hasAudit) {
            $auditHistory = AuditLog::with('user:id,name')
                ->where(function ($q) use ($transaksi) {
                    $q->where(function ($sub) use ($transaksi) {
                        $sub->where('target_type', 'Transaksi')
                            ->where('target_id', $transaksi->id);
                    });
                    if (!empty($transaksi->invoice_number)) {
                        $q->orWhere('reference_code', $transaksi->invoice_number);
                    }
                    if (!empty($transaksi->booking?->booking_code)) {
                        $q->orWhere('reference_code', $transaksi->booking->booking_code);
                    }
                })
                ->orderByDesc('created_at')
                ->limit(15)
                ->get()
                ->map(fn (AuditLog $log) => [
                    'id'         => $log->id,
                    'action'     => $log->action,
                    'actor'      => $log->user->name ?? 'System / SuperAdmin',
                    'reason'     => $log->reason ?? '-',
                    'old_values' => $log->old_values,
                    'new_values' => $log->new_values,
                    'ip_address' => $log->ip_address ?? '-',
                    'created_at' => optional($log->created_at)->timezone(self::TZ)->format('d M Y H:i:s') . ' WIB',
                ])
                ->values()
                ->all();
        }

        $booking  = $transaksi->booking;
        $veh      = $booking?->vehicle;
        $customer = $booking?->user ?? $transaksi->user;

        $snapshotItems    = is_array($transaksi->items) ? $transaksi->items : [];
        $liveBookingItems = $booking
            ? $booking->items->map(fn ($i) => [
                'item_name'       => $i->item_name,
                'item_type'       => $i->item_type,
                'agreed_price'    => (int) $i->agreed_price,
                'approval_status' => $i->approval_status,
                'mechanic_note'   => $i->mechanic_note,
            ])->values()->all()
            : [];

        $bookingTotal = (int) ($booking->total_price ?? 0);
        $trxTotal     = $transaksi->effective_total;

        return [
            'id'                  => $transaksi->id,
            'invoice_number'      => $transaksi->invoice_number,
            'booking_code'        => $booking->booking_code ?? '-',
            'booking_type'        => $booking->booking_type ?? '-',
            'booking_status'      => $booking->status ?? '-',
            'customer_name'       => $customer->name ?? 'Pelanggan Walk-In',
            'customer_phone'      => $customer->phone ?? '-',
            'vehicle_plate'       => strtoupper((string) ($veh->plate_number ?? '-')),
            'vehicle_name'        => $veh->vehicle_name ?? '-',
            'payment_method'      => strtoupper((string) ($transaksi->payment_method ?? 'CASH')),
            'payment_method_raw'  => strtolower((string) ($transaksi->payment_method ?? 'cash')),
            'payment_status'      => $transaksi->effective_payment_status,
            'sender_name'         => $transaksi->sender_name ?? '-',
            'rejection_reason'    => $transaksi->rejection_reason,
            'payment_proof_url'   => $transaksi->payment_proof_url,
            'subtotal'            => (int) $transaksi->subtotal,
            'tax_amount'          => (int) $transaksi->tax_amount,
            'total_amount'        => $trxTotal,
            'amount_received'     => (int) $transaksi->amount_received,
            'change_amount'       => (int) $transaksi->change_amount,
            'booking_total_price' => $bookingTotal,
            'has_sync_variance'   => ($booking !== null && $bookingTotal > 0 && $bookingTotal !== $trxTotal),
            'is_locked'           => (bool) ($transaksi->is_locked ?? true),
            'unlock_reason'       => $transaksi->unlock_reason,
            'unlocker_name'       => $transaksi->unlocker->name ?? null,
            'verifier_name'       => $transaksi->verifier->name ?? null,
            'verified_at'         => $transaksi->verified_at ? $transaksi->verified_at->timezone(self::TZ)->format('d M Y H:i') . ' WIB' : null,
            'paid_at'             => $transaksi->paid_at ? $transaksi->paid_at->timezone(self::TZ)->format('d M Y H:i') . ' WIB' : null,
            'created_at'          => optional($transaksi->created_at)->timezone(self::TZ)->format('d M Y H:i') . ' WIB',
            'snapshot_items'      => $snapshotItems,
            'live_booking_items'  => $liveBookingItems,
            'audit_history'       => $auditHistory,
            'struk_url'           => $booking?->booking_code ? route('superadmin.transaksi.struk', $booking->booking_code) : null,
        ];
    }

    public function verifyPayment(Transaksi $transaksi, ?string $note = null): Transaksi
    {
        $updated = DB::transaction(function () use ($transaksi, $note) {
            $lockedTrx = Transaksi::with('booking')->where('id', $transaksi->id)->lockForUpdate()->firstOrFail();
            $actorId   = $this->resolveActorId();
            $oldValues = [
                'payment_status'  => $lockedTrx->effective_payment_status,
                'total_amount'    => $lockedTrx->effective_total,
                'amount_received' => (int) $lockedTrx->amount_received,
                'is_locked'       => (bool) $lockedTrx->is_locked,
            ];

            $finalTotal = $lockedTrx->effective_total;
            if ($finalTotal <= 0) {
                throw new RuntimeException('Nominal invoice Rp 0 tidak dapat disahkan sebagai lunas.');
            }

            $received = (int) $lockedTrx->amount_received > 0 ? (int) $lockedTrx->amount_received : $finalTotal;

            $lockedTrx->payment_status   = 'paid';
            $lockedTrx->rejection_reason = null;
            $lockedTrx->verified_by      = $actorId;
            $lockedTrx->verified_at      = now();
            $lockedTrx->paid_at          = $lockedTrx->paid_at ?? now();
            $lockedTrx->total_amount     = $finalTotal;
            $lockedTrx->amount_received  = $received;
            $lockedTrx->change_amount    = max(0, $received - $finalTotal);
            $lockedTrx->is_locked        = true;
            $lockedTrx->unlock_reason    = null;
            $lockedTrx->save();

            if ($lockedTrx->booking) {
                $booking = $lockedTrx->booking;
                if (!in_array(strtolower((string) $booking->status), ['completed', 'finished'], true)) {
                    $booking->status = 'completed';
                }
                $booking->payment_method  = $lockedTrx->payment_method;
                $booking->amount_received = $received;
                $booking->total_price     = $finalTotal;
                $booking->save();
            }

            AuditLog::record(
                'VERIFY_PAYMENT',
                'Transaksi',
                $lockedTrx->id,
                $lockedTrx->invoice_number,
                $oldValues,
                [
                    'payment_status'  => 'paid',
                    'total_amount'    => $finalTotal,
                    'amount_received' => $received,
                    'is_locked'       => true,
                ],
                $note ?: 'Verifikasi & pengesahan pembayaran oleh SuperAdmin',
                $actorId
            );

            return $lockedTrx;
        });

        Cache::forget('superadmin_sidebar_counts_v1');

        return $updated;
    }

    public function rejectPayment(Transaksi $transaksi, string $reason): Transaksi
    {
        $updated = DB::transaction(function () use ($transaksi, $reason) {
            $lockedTrx = Transaksi::with('booking')->where('id', $transaksi->id)->lockForUpdate()->firstOrFail();
            $actorId   = $this->resolveActorId();
            $oldValues = [
                'payment_status'   => $lockedTrx->effective_payment_status,
                'rejection_reason' => $lockedTrx->rejection_reason,
                'is_locked'        => (bool) $lockedTrx->is_locked,
            ];

            $lockedTrx->payment_status   = 'rejected';
            $lockedTrx->rejection_reason = trim($reason);
            $lockedTrx->verified_by      = null;
            $lockedTrx->verified_at      = null;
            $lockedTrx->paid_at          = null;
            $lockedTrx->is_locked        = false;
            $lockedTrx->save();

            if ($lockedTrx->booking && in_array(strtolower((string) $lockedTrx->booking->status), ['completed', 'paid', 'finished'], true)) {
                $lockedTrx->booking->status = 'waiting_payment';
                $lockedTrx->booking->save();
            }

            AuditLog::record(
                'REJECT_PAYMENT',
                'Transaksi',
                $lockedTrx->id,
                $lockedTrx->invoice_number,
                $oldValues,
                [
                    'payment_status'   => 'rejected',
                    'rejection_reason' => $lockedTrx->rejection_reason,
                    'is_locked'        => false,
                ],
                $reason,
                $actorId
            );

            return $lockedTrx;
        });

        Cache::forget('superadmin_sidebar_counts_v1');

        return $updated;
    }

    public function unlock(Transaksi $transaksi, string $reason): Transaksi
    {
        return DB::transaction(function () use ($transaksi, $reason) {
            $lockedTrx = Transaksi::where('id', $transaksi->id)->lockForUpdate()->firstOrFail();
            $actorId   = $this->resolveActorId();
            $oldValues = [
                'is_locked'     => (bool) $lockedTrx->is_locked,
                'unlock_reason' => $lockedTrx->unlock_reason,
            ];

            $lockedTrx->is_locked     = false;
            $lockedTrx->unlocked_by   = $actorId;
            $lockedTrx->unlock_reason = trim($reason);
            $lockedTrx->save();

            AuditLog::record(
                'UNLOCK_TRANSAKSI',
                'Transaksi',
                $lockedTrx->id,
                $lockedTrx->invoice_number,
                $oldValues,
                [
                    'is_locked'     => false,
                    'unlock_reason' => $lockedTrx->unlock_reason,
                ],
                $reason,
                $actorId
            );

            return $lockedTrx;
        });
    }

    public function lock(Transaksi $transaksi, ?string $reason = null): Transaksi
    {
        return DB::transaction(function () use ($transaksi, $reason) {
            $lockedTrx = Transaksi::where('id', $transaksi->id)->lockForUpdate()->firstOrFail();
            $actorId   = $this->resolveActorId();
            $oldValues = [
                'is_locked'     => (bool) $lockedTrx->is_locked,
                'unlock_reason' => $lockedTrx->unlock_reason,
            ];

            $lockedTrx->is_locked     = true;
            $lockedTrx->unlock_reason = null;
            $lockedTrx->save();

            AuditLog::record(
                'LOCK_TRANSAKSI',
                'Transaksi',
                $lockedTrx->id,
                $lockedTrx->invoice_number,
                $oldValues,
                [
                    'is_locked' => true,
                ],
                $reason ?: 'Penguncian ulang audit transaksi oleh SuperAdmin',
                $actorId
            );

            return $lockedTrx;
        });
    }

    public function updateNominal(Transaksi $transaksi, array $data): Transaksi
    {
        return DB::transaction(function () use ($transaksi, $data) {
            $lockedTrx = Transaksi::with('booking')->where('id', $transaksi->id)->lockForUpdate()->firstOrFail();

            if ((bool) ($lockedTrx->is_locked ?? true)) {
                throw new RuntimeException('Transaksi masih berstatus LOCKED. Buka kunci (Unlock) terlebih dahulu sebelum melakukan koreksi nominal.');
            }

            $actorId  = $this->resolveActorId();
            $oldTotal = $lockedTrx->effective_total;

            $oldValues = [
                'subtotal'        => (int) $lockedTrx->subtotal,
                'tax_amount'      => (int) $lockedTrx->tax_amount,
                'total_amount'    => $oldTotal,
                'amount_received' => (int) $lockedTrx->amount_received,
                'change_amount'   => (int) $lockedTrx->change_amount,
                'payment_method'  => (string) $lockedTrx->payment_method,
            ];

            $newSubtotal = (int) $data['subtotal'];
            $newTax      = (int) $data['tax_amount'];
            $newTotal    = $newSubtotal + $newTax;
            $newReceived = (int) $data['amount_received'];
            $newChange   = max(0, $newReceived - $newTotal);
            $newMethod   = strtolower(trim((string) $data['payment_method']));
            $reason      = trim((string) $data['reason']);
            $autoRelock  = (bool) ($data['auto_relock'] ?? true);

            $items = is_array($lockedTrx->items) ? $lockedTrx->items : [];
            $delta = $newTotal - $oldTotal;
            if ($delta !== 0) {
                $items[] = [
                    'item_name'   => '[KOREKSI SUPERADMIN] ' . $reason,
                    'item_type'   => 'adjustment',
                    'price'       => $delta,
                    'adjusted_at' => now(self::TZ)->toDateTimeString(),
                ];
            }

            $lockedTrx->items           = $items;
            $lockedTrx->subtotal        = $newSubtotal;
            $lockedTrx->tax_amount      = $newTax;
            $lockedTrx->total_amount    = $newTotal;
            $lockedTrx->amount_received = $newReceived;
            $lockedTrx->change_amount   = $newChange;
            $lockedTrx->payment_method  = $newMethod;
            if ($autoRelock) {
                $lockedTrx->is_locked     = true;
                $lockedTrx->unlock_reason = null;
            }
            $lockedTrx->save();

            if ($lockedTrx->booking) {
                $booking                    = $lockedTrx->booking;
                $booking->subtotal_services = $newSubtotal;
                $booking->tax_amount        = $newTax;
                $booking->total_price       = $newTotal;
                $booking->payment_method    = $newMethod;
                $booking->amount_received   = $newReceived;
                $booking->save();
            }

            AuditLog::record(
                'EDIT_NOMINAL',
                'Transaksi',
                $lockedTrx->id,
                $lockedTrx->invoice_number,
                $oldValues,
                [
                    'subtotal'        => $newSubtotal,
                    'tax_amount'      => $newTax,
                    'total_amount'    => $newTotal,
                    'delta'           => $delta,
                    'amount_received' => $newReceived,
                    'change_amount'   => $newChange,
                    'payment_method'  => $newMethod,
                    'is_locked'       => (bool) $lockedTrx->is_locked,
                ],
                $reason,
                $actorId
            );

            return $lockedTrx;
        });
    }
}
