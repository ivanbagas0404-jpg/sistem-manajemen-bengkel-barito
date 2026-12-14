<?php

namespace App\Services\Kasir;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Transaksi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class KasirPosService
{
    public const ACTIVE_POS_STATUSES = [
        'waiting_payment',
        'ready',
        'waiting_approval',
        'processing',
        'in_progress',
        'working',
    ];

    public function hydrateBookingAliases(Booking $booking): void
    {
        $booking->setRelation('kendaraan', $booking->vehicle);
        $booking->setRelation('transaction', $booking->transaksi);

        if ($booking->relationLoaded('items')) {
            $booking->setRelation('approvedItems', $booking->items->where('approval_status', 'approved')->values());
            $booking->setRelation('pendingPartItems', $booking->items->where('approval_status', 'pending')->values());
        }
    }

    public function syncDefaultItemsIfNeeded(Booking $booking, array $relations = ['items', 'transaksi']): void
    {
        if (
            $booking->items->isEmpty()
            && !in_array(strtolower((string) $booking->status), ['completed', 'cancelled', 'expired'], true)
            && !$this->isBookingLocked($booking)
        ) {
            $booking->ensureDefaultItems();
            $booking->load($relations);
        }
    }

    public function isBookingLocked(Booking $booking): bool
    {
        $booking->loadMissing('transaksi');

        if (!$booking->transaksi) {
            return false;
        }

        if (method_exists($booking->transaksi, 'isEnforcedLocked')) {
            return $booking->transaksi->isEnforcedLocked();
        }

        $isLocked = (bool) ($booking->transaksi->is_locked ?? false);
        $isPaid   = strtolower((string) ($booking->transaksi->payment_status ?? '')) === 'paid'
            || $booking->transaksi->paid_at !== null;

        return $isLocked && $isPaid;
    }

    public function lockedMessage(Booking $booking): string
    {
        $inv = $booking->transaksi->invoice_number ?? $booking->booking_code;

        return "Transaksi {$inv} sudah LUNAS dan DIKUNCI (LOCKED) oleh SuperAdmin. Hubungi SuperAdmin untuk membuka kunci audit terlebih dahulu.";
    }

    public function getPosQueue(): Collection
    {
        $siapBayar = Booking::with([
                'vehicle:id,plate_number,vehicle_name',
                'user:id,name',
                'items:id,booking_id,item_name,item_type,agreed_price,mechanic_note,approval_status',
                'transaksi:id,booking_id,invoice_number,payment_status,payment_method,payment_proof_path,sender_name,rejection_reason,is_locked,paid_at',
            ])
            ->whereIn('status', self::ACTIVE_POS_STATUSES)
            ->where('updated_at', '>=', now()->subDays(30))
            ->orderByRaw("CASE status WHEN 'waiting_payment' THEN 1 WHEN 'ready' THEN 1 WHEN 'waiting_approval' THEN 2 WHEN 'processing' THEN 3 WHEN 'in_progress' THEN 3 ELSE 4 END")
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get();

        foreach ($siapBayar as $sb) {
            $this->hydrateBookingAliases($sb);
        }

        return $siapBayar;
    }

    public function findBookingForPos(string $rawKeyword): ?Booking
    {
        $keyword = trim($rawKeyword);
        if ($keyword === '') {
            return null;
        }

        $relations = [
            'vehicle',
            'user',
            'layanan',
            'items',
            'transaksi',
        ];

        $booking = Booking::with($relations)
            ->where('booking_code', $keyword)
            ->first();

        if (!$booking) {
            $booking = Booking::with($relations)
                ->where(function ($query) use ($keyword) {
                    $query->where('booking_code', 'like', "%{$keyword}%")
                        ->orWhereHas('vehicle', function ($q) use ($keyword) {
                            $q->where('plate_number', 'like', "%{$keyword}%");
                        })
                        ->orWhereHas('user', function ($q) use ($keyword) {
                            $q->where('name', 'like', "%{$keyword}%");
                        });
                })
                ->latest()
                ->first();
        }

        if ($booking) {
            $this->syncDefaultItemsIfNeeded($booking, ['items', 'transaksi']);
            $this->hydrateBookingAliases($booking);
        }

        return $booking;
    }

    public function addBatchItems(Booking $booking, array $items, ?int $operatorId): int
    {
        if ($this->isBookingLocked($booking)) {
            throw new RuntimeException($this->lockedMessage($booking));
        }

        if ($booking->isWashOnly()) {
            foreach ($items as $row) {
                if (($row['item_type'] ?? '') === 'part') {
                    throw new RuntimeException('Tiket kategori Cuci memiliki tarif pasti dan tidak menerima tambahan sparepart.');
                }
            }
        }

        $savedCount = 0;

        DB::transaction(function () use ($booking, $items, $operatorId, &$savedCount) {
            $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            if ($this->isBookingLocked($lockedBooking)) {
                throw new RuntimeException($this->lockedMessage($lockedBooking));
            }

            foreach ($items as $row) {
                $rawName = trim((string) ($row['item_name'] ?? ''));
                if ($rawName === '') {
                    continue;
                }

                $qty       = max(1, (int) ($row['qty'] ?? 1));
                $unitPrice = max(0, (int) preg_replace('/[^0-9]/', '', (string) ($row['unit_price'] ?? 0)));
                $lineTotal = $qty * $unitPrice;
                $finalName = $qty > 1 ? "{$rawName} (x{$qty})" : $rawName;
                $rawNote   = trim((string) ($row['mechanic_note'] ?? ''));
                $finalNote = trim('[SPK_SCAN] ' . ($rawNote !== '' ? $rawNote : 'Terverifikasi dari lembar SPK mekanik'));

                BookingItem::create([
                    'booking_id'      => $lockedBooking->id,
                    'layanan_id'      => null,
                    'item_name'       => $finalName,
                    'item_type'       => $row['item_type'],
                    'agreed_price'    => $lineTotal,
                    'mechanic_note'   => $finalNote,
                    'approval_status' => 'approved',
                    'responded_at'    => now(),
                ]);

                $savedCount++;
            }

            $lockedBooking->recalculateTotals();
            $this->syncUnpaidTransactionTotal($lockedBooking);

            AuditLog::record(
                'KASIR_BATCH_ADD_ITEMS',
                'Booking',
                $lockedBooking->id,
                $lockedBooking->booking_code,
                null,
                ['added_count' => $savedCount, 'new_total' => (int) $lockedBooking->total_price],
                "Operator menambahkan {$savedCount} item hasil scan SPK ke tagihan",
                $operatorId
            );
        });

        return $savedCount;
    }

    public function addSingleItem(Booking $booking, array $data, bool $sendToCustomerInput, ?int $operatorId): bool
    {
        if ($this->isBookingLocked($booking)) {
            throw new RuntimeException($this->lockedMessage($booking));
        }

        if (($data['item_type'] ?? '') === 'part' && $booking->isWashOnly()) {
            throw new RuntimeException('Tiket kategori Cuci memiliki tarif pasti dan tidak menerima tambahan sparepart.');
        }

        $source  = $data['item_source'] ?? 'initial';
        $urgency = $data['urgency'] ?? 'optional';
        $rawNote = trim((string) ($data['mechanic_note'] ?? ''));

        if ($source === 'additional') {
            $tag            = $urgency === 'emergency' ? '[DARURAT]' : '[OPSIONAL]';
            $finalNote      = trim($tag . ' ' . $rawNote);
            $sendToCustomer = $sendToCustomerInput;
        } else {
            $tag            = ($data['item_type'] ?? '') === 'part' ? '[SPK_AWAL]' : '[DIAGNOSA_AWAL]';
            $finalNote      = trim($tag . ' ' . $rawNote);
            $sendToCustomer = false;
        }

        $price = (int) preg_replace('/[^0-9]/', '', (string) $data['agreed_price']);

        DB::transaction(function () use ($data, $booking, $finalNote, $sendToCustomer, $price, $operatorId) {
            $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            if ($this->isBookingLocked($lockedBooking)) {
                throw new RuntimeException($this->lockedMessage($lockedBooking));
            }

            $item = BookingItem::create([
                'booking_id'      => $lockedBooking->id,
                'layanan_id'      => null,
                'item_name'       => trim((string) $data['item_name']),
                'item_type'       => $data['item_type'],
                'agreed_price'    => $price,
                'mechanic_note'   => $finalNote !== '' ? $finalNote : null,
                'approval_status' => $sendToCustomer ? 'pending' : 'approved',
                'responded_at'    => $sendToCustomer ? null : now(),
            ]);

            $lockedBooking->recalculateTotals();
            $this->syncUnpaidTransactionTotal($lockedBooking);

            if ($sendToCustomer && !in_array($lockedBooking->status, ['completed', 'paid', 'finished'], true)) {
                $lockedBooking->status = 'waiting_approval';
                $lockedBooking->save();
            }

            AuditLog::record(
                'KASIR_ADD_ITEM',
                'BookingItem',
                $item->id,
                $lockedBooking->booking_code,
                null,
                [
                    'item_name'       => $item->item_name,
                    'agreed_price'    => $price,
                    'approval_status' => $item->approval_status,
                    'new_total'       => (int) $lockedBooking->total_price,
                ],
                "Operator menambahkan item \"{$item->item_name}\"",
                $operatorId
            );
        });

        return $sendToCustomer;
    }

    public function updateItemPrice(BookingItem $item, mixed $rawPrice, ?int $operatorId): int
    {
        $booking = Booking::with('transaksi')->findOrFail($item->booking_id);
        if ($this->isBookingLocked($booking)) {
            throw new RuntimeException($this->lockedMessage($booking));
        }

        $newPrice = (int) preg_replace('/[^0-9]/', '', (string) $rawPrice);

        DB::transaction(function () use ($item, $booking, $newPrice, $operatorId) {
            $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            if ($this->isBookingLocked($lockedBooking)) {
                throw new RuntimeException($this->lockedMessage($lockedBooking));
            }

            $lockedItem               = BookingItem::where('id', $item->id)->lockForUpdate()->firstOrFail();
            $oldPrice                 = (int) $lockedItem->agreed_price;
            $lockedItem->agreed_price = $newPrice;
            $lockedItem->save();

            $lockedBooking->recalculateTotals();
            $this->syncUnpaidTransactionTotal($lockedBooking);

            AuditLog::record(
                'KASIR_UPDATE_ITEM_PRICE',
                'BookingItem',
                $lockedItem->id,
                $lockedBooking->booking_code,
                ['agreed_price' => $oldPrice],
                ['agreed_price' => $newPrice, 'new_total' => (int) $lockedBooking->total_price],
                "Operator mengubah tarif \"{$lockedItem->item_name}\"",
                $operatorId
            );
        });

        return $newPrice;
    }

    public function deleteItem(BookingItem $item, ?int $operatorId): string
    {
        $booking = Booking::with('transaksi')->findOrFail($item->booking_id);
        if ($this->isBookingLocked($booking)) {
            throw new RuntimeException($this->lockedMessage($booking));
        }

        $nama = (string) $item->item_name;

        DB::transaction(function () use ($item, $booking, $nama, $operatorId) {
            $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            if ($this->isBookingLocked($lockedBooking)) {
                throw new RuntimeException($this->lockedMessage($lockedBooking));
            }

            $lockedItem = BookingItem::where('id', $item->id)->lockForUpdate()->firstOrFail();
            $oldPrice   = (int) $lockedItem->agreed_price;
            $itemId     = $lockedItem->id;
            $lockedItem->delete();

            $lockedBooking->recalculateTotals();
            $this->syncUnpaidTransactionTotal($lockedBooking);

            $remainingPending = $lockedBooking->items()->where('approval_status', 'pending')->count();
            if ($remainingPending === 0 && $lockedBooking->status === 'waiting_approval') {
                $lockedBooking->status = 'processing';
                $lockedBooking->save();
            }

            AuditLog::record(
                'KASIR_DELETE_ITEM',
                'BookingItem',
                $itemId,
                $lockedBooking->booking_code,
                ['item_name' => $nama, 'agreed_price' => $oldPrice],
                ['new_total' => (int) $lockedBooking->total_price],
                "Operator menghapus item \"{$nama}\" dari tagihan",
                $operatorId
            );
        });

        return $nama;
    }

    public function decideItemManual(BookingItem $item, string $decision, string $reasonMessage, ?int $operatorId): array
    {
        $booking = Booking::with('transaksi')->findOrFail($item->booking_id);
        if ($this->isBookingLocked($booking)) {
            throw new RuntimeException($this->lockedMessage($booking));
        }

        return DB::transaction(function () use ($item, $booking, $decision, $reasonMessage, $operatorId) {
            $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            if ($this->isBookingLocked($lockedBooking)) {
                throw new RuntimeException($this->lockedMessage($lockedBooking));
            }

            $lockedItem                  = BookingItem::where('id', $item->id)->lockForUpdate()->firstOrFail();
            $oldDecision                 = $lockedItem->approval_status;
            $lockedItem->approval_status = $decision;
            $lockedItem->responded_at    = now();
            $lockedItem->save();

            $lockedBooking->recalculateTotals();
            $this->syncUnpaidTransactionTotal($lockedBooking);

            $remainingPending = $lockedBooking->items()->where('approval_status', 'pending')->count();
            if ($remainingPending === 0 && $lockedBooking->status === 'waiting_approval') {
                $lockedBooking->status = 'processing';
                $lockedBooking->save();
            }

            AuditLog::record(
                'KASIR_MANUAL_PART_DECISION',
                'BookingItem',
                $lockedItem->id,
                $lockedBooking->booking_code,
                ['approval_status' => $oldDecision],
                ['approval_status' => $lockedItem->approval_status, 'new_total' => (int) $lockedBooking->total_price],
                $reasonMessage,
                $operatorId
            );

            return [
                'total_price' => (int) $lockedBooking->total_price,
                'status'      => $lockedBooking->status,
            ];
        });
    }

    public function rejectOnlinePayment(Booking $booking, string $rejectionReason, ?int $operatorId): void
    {
        if ($this->isBookingLocked($booking)) {
            throw new RuntimeException($this->lockedMessage($booking));
        }

        if (!$booking->transaksi) {
            throw new RuntimeException('Belum ada data pembayaran online yang dikirim pelanggan untuk tiket ini.');
        }

        $auditCols = Cache::rememberForever('schema_transaksis_audit_cols_v1', function () {
            return [
                'verified_at' => Schema::hasColumn('transaksis', 'verified_at'),
                'verified_by' => Schema::hasColumn('transaksis', 'verified_by'),
                'is_locked'   => Schema::hasColumn('transaksis', 'is_locked'),
            ];
        });

        DB::transaction(function () use ($booking, $rejectionReason, $operatorId, $auditCols) {
            $trx = Transaksi::where('id', $booking->transaksi->id)->lockForUpdate()->firstOrFail();

            if (strtolower((string) ($trx->payment_status ?? '')) === 'paid' && (bool) ($trx->is_locked ?? false)) {
                throw new RuntimeException($this->lockedMessage($booking));
            }

            $oldStatus             = $trx->payment_status;
            $trx->payment_status   = 'rejected';
            $trx->rejection_reason = trim($rejectionReason);
            $trx->paid_at          = null;

            if ($auditCols['verified_at']) {
                $trx->verified_at = null;
            }
            if ($auditCols['verified_by']) {
                $trx->verified_by = null;
            }
            if ($auditCols['is_locked']) {
                $trx->is_locked = false;
            }
            $trx->save();
            $booking->touch();

            AuditLog::record(
                'REJECT_PAYMENT_KASIR',
                'Transaksi',
                $trx->id,
                $trx->invoice_number,
                ['payment_status' => $oldStatus],
                [
                    'payment_status'   => 'rejected',
                    'rejection_reason' => $trx->rejection_reason,
                ],
                $trx->rejection_reason,
                $operatorId
            );
        });
    }

    public function syncUnpaidTransactionTotal(Booking $booking): void
    {
        $tx = Transaksi::where('booking_id', $booking->id)->lockForUpdate()->first();
        if (!$tx) {
            return;
        }

        $payStatus = strtolower((string) ($tx->payment_status ?? ''));
        if (in_array($payStatus, ['paid', 'completed'], true) || (bool) ($tx->is_locked ?? false)) {
            return;
        }

        $cols = Cache::rememberForever('schema_cols_v2_transaksis', function () {
            return Schema::hasTable('transaksis') ? Schema::getColumnListing('transaksis') : [];
        });

        $total = (int) ($booking->total_price ?? 0);

        if (in_array('subtotal', $cols, true)) {
            $tx->subtotal = (int) ($booking->subtotal_services ?? $total);
        }
        if (in_array('tax_amount', $cols, true)) {
            $tx->tax_amount = (int) ($booking->tax_amount ?? 0);
        }
        if (in_array('total_amount', $cols, true)) {
            $tx->total_amount = $total;
        }
        if (in_array('total_price', $cols, true)) {
            $tx->total_price = $total;
        }
        $tx->save();
    }

    public function buildPosSyncPayload(): array
    {
        $siapBayar = Booking::with([
                'transaksi:id,booking_id,payment_status,payment_proof_path',
                'items:id,booking_id,approval_status',
            ])
            ->select(['id', 'status', 'total_price', 'updated_at'])
            ->whereIn('status', self::ACTIVE_POS_STATUSES)
            ->where('updated_at', '>=', now()->subDays(30))
            ->limit(100)
            ->get();

        $sig = $siapBayar->map(function ($b) {
            $pendingCnt = $b->items->where('approval_status', 'pending')->count();
            return $b->id . ':' . $b->status . ':' . $b->total_price . ':'
                . ($b->updated_at?->timestamp ?? 0) . ':'
                . $pendingCnt . ':'
                . ($b->transaksi->payment_status ?? 'unpaid') . ':'
                . ($b->transaksi->payment_proof_path ?? '');
        })->join('|');

        $signature = md5($sig);

        $pendingVerifyCount = $siapBayar->filter(
            fn ($b) => ($b->transaksi->payment_status ?? '') === 'pending_verification'
        )->count();

        $pendingPartCount = $siapBayar->sum(
            fn ($b) => $b->items->where('approval_status', 'pending')->count()
        );

        return [
            'signature'            => $signature,
            'pending_verify_count' => $pendingVerifyCount,
            'pending_part_count'   => $pendingPartCount,
        ];
    }
}
