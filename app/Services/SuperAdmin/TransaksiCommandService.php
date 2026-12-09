<?php

namespace App\Services\SuperAdmin;

use App\Models\AuditLog;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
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

    public function getPagePayload(array $filters): array
    {
        $today = Carbon::today(self::TZ);

        // 1. Antrean Prioritas Verifikasi Bukti Transfer / QRIS
        $pendingQueue = Transaksi::with([
                'booking.vehicle',
                'booking.user',
                'booking.approvedItems',
                'user',
            ])
            ->where('payment_status', 'pending_verification')
            ->orderBy('updated_at', 'asc')
            ->get();

        // 2. KPI Agregasi Real-Time
        $allToday = Transaksi::with('booking')->whereDate('created_at', $today)->get();
        $paidToday = $allToday->filter(fn (Transaksi $t) => $t->effective_payment_status === 'paid');

        $omzetHariIni = $paidToday->sum(fn (Transaksi $t) => $t->effective_total);
        $omzetCashHariIni = $paidToday
            ->filter(fn (Transaksi $t) => strtolower((string) $t->payment_method) === 'cash')
            ->sum(fn (Transaksi $t) => $t->effective_total);
        $omzetNonCashHariIni = $paidToday
            ->filter(fn (Transaksi $t) => strtolower((string) $t->payment_method) !== 'cash')
            ->sum(fn (Transaksi $t) => $t->effective_total);

        $totalOmzetTerfilter = (clone Transaksi::query()->filter($filters))
            ->where(function ($q) {
                $q->where('payment_status', 'paid')
                    ->orWhere(function ($legacy) {
                        $legacy->whereNotNull('paid_at')
                            ->whereNotIn('payment_status', ['rejected', 'pending_verification']);
                    });
            })
            ->sum('total_amount');

        $countLocked = Transaksi::where('is_locked', true)->count();
        $countUnlocked = Transaksi::where('is_locked', false)->count();
        $countRejected = Transaksi::where('payment_status', 'rejected')->count();

        // 3. Ledger Paginated
        $transaksis = Transaksi::with([
                'booking.vehicle',
                'booking.user',
                'booking.approvedItems',
                'user',
                'verifier',
                'unlocker',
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
            'omzetHariIni'        => $omzetHariIni,
            'omzetCashHariIni'    => $omzetCashHariIni,
            'omzetNonCashHariIni' => $omzetNonCashHariIni,
            'totalOmzetTerfilter' => (int) $totalOmzetTerfilter,
            'jumlahLunasHariIni'  => $paidToday->count(),
            'pendingCount'        => $pendingQueue->count(),
            'countLocked'         => $countLocked,
            'countUnlocked'       => $countUnlocked,
            'countRejected'       => $countRejected,
        ];
    }

    public function buildLiveTelemetry(array $filters): array
    {
        $payload = $this->getPagePayload($filters);
        $latestSig = Transaksi::max('updated_at');

        return [
            'status'                 => 'ok',
            'synced_at'              => now(self::TZ)->format('H:i:s') . ' WIB',
            'signature'              => md5(($latestSig ? (string) $latestSig : '0') . '|' . $payload['pendingCount'] . '|' . $payload['countUnlocked'] . '|' . $payload['omzetHariIni']),
            'omzet_hari_ini_fmt'     => 'Rp ' . number_format($payload['omzetHariIni'], 0, ',', '.'),
            'omzet_cash_fmt'         => 'Rp ' . number_format($payload['omzetCashHariIni'], 0, ',', '.'),
            'omzet_noncash_fmt'      => 'Rp ' . number_format($payload['omzetNonCashHariIni'], 0, ',', '.'),
            'jumlah_lunas_hari_ini'  => $payload['jumlahLunasHariIni'],
            'pending_count'          => $payload['pendingCount'],
            'count_locked'           => $payload['countLocked'],
            'count_unlocked'         => $payload['countUnlocked'],
            'count_rejected'         => $payload['countRejected'],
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
        if (Schema::hasTable('audit_logs')) {
            $auditHistory = AuditLog::with('user')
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

        $booking = $transaksi->booking;
        $veh = $booking?->vehicle;
        $customer = $booking?->user ?? $transaksi->user;

        $snapshotItems = is_array($transaksi->items) ? $transaksi->items : [];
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
        $trxTotal = $transaksi->effective_total;

        return [
            'id'                     => $transaksi->id,
            'invoice_number'         => $transaksi->invoice_number,
            'booking_code'           => $booking->booking_code ?? '-',
            'booking_type'           => $booking->booking_type ?? '-',
            'booking_status'         => $booking->status ?? '-',
            'customer_name'          => $customer->name ?? 'Pelanggan Walk-In',
            'customer_phone'         => $customer->phone ?? '-',
            'vehicle_plate'          => strtoupper((string) ($veh->plate_number ?? '-')),
            'vehicle_name'           => $veh->vehicle_name ?? '-',
            'payment_method'         => strtoupper((string) ($transaksi->payment_method ?? 'CASH')),
            'payment_method_raw'     => strtolower((string) ($transaksi->payment_method ?? 'cash')),
            'payment_status'         => $transaksi->effective_payment_status,
            'sender_name'            => $transaksi->sender_name ?? '-',
            'rejection_reason'       => $transaksi->rejection_reason,
            'payment_proof_url'      => $transaksi->payment_proof_url,
            'subtotal'               => (int) $transaksi->subtotal,
            'tax_amount'             => (int) $transaksi->tax_amount,
            'total_amount'           => $trxTotal,
            'amount_received'        => (int) $transaksi->amount_received,
            'change_amount'          => (int) $transaksi->change_amount,
            'booking_total_price'    => $bookingTotal,
            'has_sync_variance'      => ($booking !== null && $bookingTotal > 0 && $bookingTotal !== $trxTotal),
            'is_locked'              => (bool) ($transaksi->is_locked ?? true),
            'unlock_reason'          => $transaksi->unlock_reason,
            'unlocker_name'          => $transaksi->unlocker->name ?? null,
            'verifier_name'          => $transaksi->verifier->name ?? null,
            'verified_at'            => $transaksi->verified_at ? $transaksi->verified_at->timezone(self::TZ)->format('d M Y H:i') . ' WIB' : null,
            'paid_at'                => $transaksi->paid_at ? $transaksi->paid_at->timezone(self::TZ)->format('d M Y H:i') . ' WIB' : null,
            'created_at'             => optional($transaksi->created_at)->timezone(self::TZ)->format('d M Y H:i') . ' WIB',
            'snapshot_items'         => $snapshotItems,
            'live_booking_items'     => $liveBookingItems,
            'audit_history'          => $auditHistory,

            // =========================================================================
            // <<< PERUBAHAN DI SINI (Baris 213 — di dalam method buildForensicDetail)
            // Sebelumnya: route('kasir.transaksi.struk', $booking->booking_code)
            // Sekarang  : route('superadmin.transaksi.struk', $booking->booking_code)
            // =========================================================================
            'struk_url'              => $booking?->booking_code ? route('superadmin.transaksi.struk', $booking->booking_code) : null,
        ];
    }

    public function verifyPayment(Transaksi $transaksi, ?string $note = null): Transaksi
    {
        return DB::transaction(function () use ($transaksi, $note) {
            $actorId = $this->resolveActorId();
            $oldValues = [
                'payment_status'   => $transaksi->effective_payment_status,
                'total_amount'     => $transaksi->effective_total,
                'amount_received'  => (int) $transaksi->amount_received,
                'is_locked'        => (bool) $transaksi->is_locked,
            ];

            $finalTotal = $transaksi->effective_total;
            $received = (int) $transaksi->amount_received > 0 ? (int) $transaksi->amount_received : $finalTotal;

            $transaksi->payment_status   = 'paid';
            $transaksi->rejection_reason = null;
            $transaksi->verified_by      = $actorId;
            $transaksi->verified_at      = now();
            $transaksi->paid_at          = $transaksi->paid_at ?? now();
            $transaksi->total_amount     = $finalTotal;
            $transaksi->amount_received  = $received;
            $transaksi->change_amount    = max(0, $received - $finalTotal);
            $transaksi->is_locked        = true;
            $transaksi->unlock_reason    = null;
            $transaksi->save();

            if ($transaksi->booking) {
                $booking = $transaksi->booking;
                if (!in_array(strtolower((string) $booking->status), ['completed', 'finished'], true)) {
                    $booking->status = 'completed';
                }
                $booking->payment_method  = $transaksi->payment_method;
                $booking->amount_received = $received;
                $booking->total_price     = $finalTotal;
                $booking->save();
            }

            AuditLog::record(
                'VERIFY_PAYMENT',
                'Transaksi',
                $transaksi->id,
                $transaksi->invoice_number,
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

            return $transaksi;
        });
    }

    public function rejectPayment(Transaksi $transaksi, string $reason): Transaksi
    {
        return DB::transaction(function () use ($transaksi, $reason) {
            $actorId = $this->resolveActorId();
            $oldValues = [
                'payment_status'   => $transaksi->effective_payment_status,
                'rejection_reason' => $transaksi->rejection_reason,
                'is_locked'        => (bool) $transaksi->is_locked,
            ];

            $transaksi->payment_status   = 'rejected';
            $transaksi->rejection_reason = trim($reason);
            $transaksi->verified_by      = null;
            $transaksi->verified_at      = null;
            $transaksi->paid_at          = null;
            $transaksi->is_locked        = false;
            $transaksi->save();

            if ($transaksi->booking && in_array(strtolower((string) $transaksi->booking->status), ['completed', 'paid', 'finished'], true)) {
                $transaksi->booking->status = 'waiting_payment';
                $transaksi->booking->save();
            }

            AuditLog::record(
                'REJECT_PAYMENT',
                'Transaksi',
                $transaksi->id,
                $transaksi->invoice_number,
                $oldValues,
                [
                    'payment_status'   => 'rejected',
                    'rejection_reason' => $transaksi->rejection_reason,
                    'is_locked'        => false,
                ],
                $reason,
                $actorId
            );

            return $transaksi;
        });
    }

    public function unlock(Transaksi $transaksi, string $reason): Transaksi
    {
        return DB::transaction(function () use ($transaksi, $reason) {
            $actorId = $this->resolveActorId();
            $oldValues = [
                'is_locked'     => (bool) $transaksi->is_locked,
                'unlock_reason' => $transaksi->unlock_reason,
            ];

            $transaksi->is_locked     = false;
            $transaksi->unlocked_by   = $actorId;
            $transaksi->unlock_reason = trim($reason);
            $transaksi->save();

            AuditLog::record(
                'UNLOCK_TRANSAKSI',
                'Transaksi',
                $transaksi->id,
                $transaksi->invoice_number,
                $oldValues,
                [
                    'is_locked'     => false,
                    'unlock_reason' => $transaksi->unlock_reason,
                ],
                $reason,
                $actorId
            );

            return $transaksi;
        });
    }

    public function lock(Transaksi $transaksi, ?string $reason = null): Transaksi
    {
        return DB::transaction(function () use ($transaksi, $reason) {
            $actorId = $this->resolveActorId();
            $oldValues = [
                'is_locked'     => (bool) $transaksi->is_locked,
                'unlock_reason' => $transaksi->unlock_reason,
            ];

            $transaksi->is_locked     = true;
            $transaksi->unlock_reason = null;
            $transaksi->save();

            AuditLog::record(
                'LOCK_TRANSAKSI',
                'Transaksi',
                $transaksi->id,
                $transaksi->invoice_number,
                $oldValues,
                [
                    'is_locked' => true,
                ],
                $reason ?: 'Penguncian ulang audit transaksi oleh SuperAdmin',
                $actorId
            );

            return $transaksi;
        });
    }

    public function updateNominal(Transaksi $transaksi, array $data): Transaksi
    {
        if ((bool) ($transaksi->is_locked ?? true)) {
            throw new RuntimeException('Transaksi masih berstatus LOCKED. Buka kunci (Unlock) terlebih dahulu sebelum melakukan koreksi nominal.');
        }

        return DB::transaction(function () use ($transaksi, $data) {
            $actorId = $this->resolveActorId();
            $oldTotal = $transaksi->effective_total;

            $oldValues = [
                'subtotal'        => (int) $transaksi->subtotal,
                'tax_amount'      => (int) $transaksi->tax_amount,
                'total_amount'    => $oldTotal,
                'amount_received' => (int) $transaksi->amount_received,
                'change_amount'   => (int) $transaksi->change_amount,
                'payment_method'  => (string) $transaksi->payment_method,
            ];

            $newSubtotal = (int) $data['subtotal'];
            $newTax      = (int) $data['tax_amount'];
            $newTotal    = $newSubtotal + $newTax;
            $newReceived = (int) $data['amount_received'];
            $newChange   = max(0, $newReceived - $newTotal);
            $newMethod   = strtolower(trim((string) $data['payment_method']));
            $reason      = trim((string) $data['reason']);
            $autoRelock  = (bool) ($data['auto_relock'] ?? true);

            // Sisipkan baris penyesuaian ke snapshot items JSON agar tidak terjadi selisih pada Modul 07
            $items = is_array($transaksi->items) ? $transaksi->items : [];
            $delta = $newTotal - $oldTotal;
            if ($delta !== 0) {
                $items[] = [
                    'item_name' => '[KOREKSI SUPERADMIN] ' . $reason,
                    'item_type' => 'adjustment',
                    'price'     => $delta,
                    'adjusted_at' => now(self::TZ)->toDateTimeString(),
                ];
            }

            $transaksi->items           = $items;
            $transaksi->subtotal        = $newSubtotal;
            $transaksi->tax_amount      = $newTax;
            $transaksi->total_amount    = $newTotal;
            $transaksi->amount_received = $newReceived;
            $transaksi->change_amount   = $newChange;
            $transaksi->payment_method  = $newMethod;
            if ($autoRelock) {
                $transaksi->is_locked     = true;
                $transaksi->unlock_reason = null;
            }
            $transaksi->save();

            // Sinkronkan ke tabel bookings agar Struk Kasir & Portal Pelanggan 100% identik
            if ($transaksi->booking) {
                $booking = $transaksi->booking;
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
                $transaksi->id,
                $transaksi->invoice_number,
                $oldValues,
                [
                    'subtotal'        => $newSubtotal,
                    'tax_amount'      => $newTax,
                    'total_amount'    => $newTotal,
                    'delta'           => $delta,
                    'amount_received' => $newReceived,
                    'change_amount'   => $newChange,
                    'payment_method'  => $newMethod,
                    'is_locked'       => (bool) $transaksi->is_locked,
                ],
                $reason,
                $actorId
            );

            return $transaksi;
        });
    }
}
