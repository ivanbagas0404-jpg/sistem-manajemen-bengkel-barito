<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Transaksi;
use App\Services\Kasir\KasirPosService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class StatusPengerjaanController extends Controller
{
    public function __construct(
        private readonly KasirPosService $posService
    ) {}

    private const ALLOWED_STATUSES = [
        'pending',
        'confirmed',
        'checked_in',
        'processing',
        'in_progress',
        'working',
        'waiting_approval',
        'waiting_payment',
        'ready',
        'completed',
    ];

    private function currentOperatorId(Request $request): ?int
    {
        if ($request->attributes->get('superadmin_supervision') && Auth::guard('superadmin')->check()) {
            return Auth::guard('superadmin')->id();
        }

        return Auth::guard('kasir')->id()
            ?? Auth::guard('superadmin')->id()
            ?? Auth::id();
    }

    private function transaksiColumns(): array
    {
        return Cache::rememberForever('schema_cols_v2_transaksis', function () {
            return Schema::hasTable('transaksis') ? Schema::getColumnListing('transaksis') : [];
        });
    }

    private function respondAfterUpdate(Request $request, string $message, ?string $redirectUrl = null)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => $message,
                'redirect' => $redirectUrl,
            ]);
        }

        if ($redirectUrl) {
            return redirect($redirectUrl)->with('success', $message);
        }

        return redirect()->back()->with('success', $message);
    }

    private function respondError(Request $request, string $message, int $code = 422)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], $code);
        }

        return redirect()->back()->with('error', $message);
    }

    public function antrean()
    {
        if (Cache::add('bookings_expire_overdue_lock', 1, 60)) {
            Booking::expireOverdueBookings();
        }

        $allActive = Booking::with([
                'vehicle',
                'user',
                'layanan',
                'items',
                'transaksi',
            ])
            ->whereIn('status', [
                'pending',
                'confirmed',
                'checked_in',
                'processing',
                'in_progress',
                'working',
                'waiting_approval',
                'waiting_payment',
                'ready',
            ])
            ->orderBy('created_at', 'asc')
            ->get();

        foreach ($allActive as $b) {
            $this->posService->hydrateBookingAliases($b);
        }

        $menunggu   = $allActive->whereIn('status', ['pending', 'confirmed', 'checked_in'])->values();
        $proses     = $allActive->whereIn('status', ['processing', 'in_progress', 'working'])->values();
        $konfirmasi = $allActive->where('status', 'waiting_approval')->values();
        $selesai    = $allActive->whereIn('status', ['waiting_payment', 'ready'])->values();

        return view('kasir.antrean.index', compact(
            'menunggu',
            'proses',
            'konfirmasi',
            'selesai'
        ));
    }

    public function updateStatus(Request $request)
    {
        $request->validate([
            'booking_id'        => 'required|exists:bookings,id',
            'status'            => 'required|string|in:' . implode(',', self::ALLOWED_STATUSES),
            'subtotal_services' => 'nullable|numeric|min:0',
            'tax_amount'        => 'nullable|numeric|min:0',
            'total_price'       => 'nullable|numeric|min:0',
        ], [
            'status.in' => 'Status operasional yang dipilih tidak valid.',
        ]);

        $newStatus  = $request->status;
        $operatorId = $this->currentOperatorId($request);

        $bookingCheck = Booking::with(['transaksi', 'items'])->findOrFail($request->booking_id);

        if ($this->posService->isBookingLocked($bookingCheck)) {
            return $this->respondError($request, $this->posService->lockedMessage($bookingCheck), 423);
        }

        if ($newStatus === 'waiting_approval' && $bookingCheck->isWashOnly()) {
            return $this->respondError($request, 'Tiket kategori Cuci (Harga Pasti) tidak memerlukan penggantian sparepart.');
        }

        if ($newStatus === 'waiting_approval' && ($request->filled('part_name') || is_array($request->input('parts')))) {
            $partsToCreate = [];

            if (is_array($request->input('parts')) && count($request->input('parts')) > 0) {
                $request->validate([
                    'parts'                 => 'required|array|min:1',
                    'parts.*.part_name'     => 'required|string|max:255',
                    'parts.*.part_price'    => 'required|numeric|min:0',
                    'parts.*.urgency'       => 'required|in:emergency,optional',
                    'parts.*.mechanic_note' => 'nullable|string|max:500',
                ], [
                    'parts.*.part_name.required'  => 'Nama komponen/sparepart wajib diisi.',
                    'parts.*.part_price.required' => 'Estimasi harga sparepart wajib diisi.',
                ]);

                foreach ($request->input('parts') as $partRow) {
                    $name = trim((string) ($partRow['part_name'] ?? ''));
                    if ($name === '') {
                        continue;
                    }
                    $partsToCreate[] = [
                        'name'    => $name,
                        'price'   => (int) preg_replace('/[^0-9]/', '', (string) ($partRow['part_price'] ?? 0)),
                        'urgency' => ($partRow['urgency'] ?? 'emergency') === 'optional' ? 'optional' : 'emergency',
                        'note'    => trim((string) ($partRow['mechanic_note'] ?? '')),
                    ];
                }
            } else {
                $request->validate([
                    'part_name'     => 'required|string|max:255',
                    'part_price'    => 'required|numeric|min:0',
                    'urgency'       => 'required|in:emergency,optional',
                    'mechanic_note' => 'nullable|string|max:500',
                ]);

                $partsToCreate[] = [
                    'name'    => trim((string) $request->part_name),
                    'price'   => (int) preg_replace('/[^0-9]/', '', (string) $request->part_price),
                    'urgency' => $request->urgency === 'optional' ? 'optional' : 'emergency',
                    'note'    => trim((string) $request->input('mechanic_note', '')),
                ];
            }

            if (empty($partsToCreate)) {
                return $this->respondError($request, 'Minimal 1 komponen sparepart wajib diisi.');
            }

            DB::transaction(function () use ($bookingCheck, $partsToCreate, $operatorId) {
                $lockedBooking = Booking::where('id', $bookingCheck->id)->lockForUpdate()->firstOrFail();

                foreach ($partsToCreate as $p) {
                    $tag       = $p['urgency'] === 'emergency' ? '[DARURAT]' : '[OPSIONAL]';
                    $finalNote = trim($tag . ' ' . $p['note']);

                    BookingItem::create([
                        'booking_id'      => $lockedBooking->id,
                        'layanan_id'      => null,
                        'item_name'       => $p['name'],
                        'item_type'       => 'part',
                        'agreed_price'    => $p['price'],
                        'mechanic_note'   => $finalNote,
                        'approval_status' => 'pending',
                        'responded_at'    => null,
                    ]);
                }

                $lockedBooking->recalculateTotals();
                $this->posService->syncUnpaidTransactionTotal($lockedBooking);
                $lockedBooking->status = 'waiting_approval';
                $lockedBooking->save();

                AuditLog::record(
                    'KASIR_REQUEST_PART_APPROVAL',
                    'Booking',
                    $lockedBooking->id,
                    $lockedBooking->booking_code,
                    null,
                    ['parts_count' => count($partsToCreate), 'total_price' => (int) $lockedBooking->total_price],
                    'Kasir mengirim ' . count($partsToCreate) . ' temuan komponen ke Dashboard Pelanggan',
                    $operatorId
                );
            });

            if (count($partsToCreate) > 1) {
                $msg = count($partsToCreate) . ' komponen temuan mekanik berhasil dikirim sekaligus ke Dashboard Pelanggan!';
            } else {
                $single       = $partsToCreate[0];
                $labelUrgensi = $single['urgency'] === 'emergency' ? 'DARURAT' : 'TIDAK DARURAT';
                $msg          = 'Part "' . $single['name'] . '" (' . $labelUrgensi . ') berhasil dikirim ke Dashboard Pelanggan!';
            }

            return $this->respondAfterUpdate($request, $msg);
        }

        if ($newStatus === 'waiting_approval' && !$bookingCheck->items()->where('approval_status', 'pending')->exists()) {
            return $this->respondError($request, 'Masukkan minimal 1 komponen sparepart terlebih dahulu sebelum memindahkan unit ke kolom Butuh Konfirmasi.');
        }

        if ($newStatus === 'completed') {
            if (method_exists($bookingCheck, 'ensureDefaultItems')) {
                $bookingCheck->ensureDefaultItems();
            }
            if ((int) $bookingCheck->total_price <= 0 && method_exists($bookingCheck, 'recalculateTotals')) {
                $bookingCheck->recalculateTotals();
                $bookingCheck->refresh();
            }

            $method    = strtolower(trim((string) $request->input('payment_method', 'cash')));
            $isDigital = in_array($method, ['qris', 'qris_bri', 'shopeepay', 'transfer'], true);

            $subtotal = $request->filled('subtotal_services')
                ? (int) $request->subtotal_services
                : (int) ($bookingCheck->subtotal_services ?? 0);
            $tax      = $request->filled('tax_amount')
                ? (int) $request->tax_amount
                : (int) ($bookingCheck->tax_amount ?? 0);
            $total    = $request->filled('total_price')
                ? (int) $request->total_price
                : (int) ($bookingCheck->total_price > 0 ? $bookingCheck->total_price : ($subtotal + $tax));

            $rawReceived = (int) preg_replace('/[^0-9]/', '', (string) $request->input('amount_received', 0));
            if (!$isDigital && $rawReceived > 0 && $rawReceived < $total) {
                return $this->respondError($request, 'Nominal uang tunai yang diterima (Rp ' . number_format($rawReceived, 0, ',', '.') . ') kurang dari Grand Total tagihan (Rp ' . number_format($total, 0, ',', '.') . ').');
            }

            $received = $isDigital ? $total : ($rawReceived > 0 ? $rawReceived : $total);
            $change   = max(0, $received - $total);
            $cols     = $this->transaksiColumns();

            try {
                DB::transaction(function () use ($bookingCheck, $subtotal, $tax, $total, $method, $received, $change, $cols, $operatorId) {
                    $lockedBooking = Booking::where('id', $bookingCheck->id)->lockForUpdate()->firstOrFail();
                    $existingTx    = Transaksi::where('booking_id', $lockedBooking->id)->lockForUpdate()->first();

                    if (
                        in_array(strtolower((string) $lockedBooking->status), ['completed', 'paid', 'finished'], true)
                        && strtolower((string) ($existingTx->payment_status ?? '')) === 'paid'
                    ) {
                        throw new RuntimeException('ALREADY_PAID');
                    }

                    if (method_exists($lockedBooking, 'ensureDefaultItems')) {
                        $lockedBooking->ensureDefaultItems();
                    }

                    $oldStatus                        = $lockedBooking->status;
                    $lockedBooking->status            = 'completed';
                    $lockedBooking->subtotal_services = $subtotal;
                    $lockedBooking->tax_amount        = $tax;
                    $lockedBooking->total_price       = $total;
                    $lockedBooking->save();

                    $transaksi = $existingTx ?? new Transaksi(['booking_id' => $lockedBooking->id]);

                    if (in_array('invoice_number', $cols, true) && empty($transaksi->invoice_number)) {
                        $transaksi->invoice_number = 'INV-' . date('Ymd') . '-' . str_pad((string) $lockedBooking->id, 4, '0', STR_PAD_LEFT);
                    }
                    if (in_array('user_id', $cols, true) && empty($transaksi->user_id)) {
                        $transaksi->user_id = $lockedBooking->user_id;
                    }
                    if (in_array('payment_method', $cols, true)) {
                        $transaksi->payment_method = $method;
                    }
                    if (in_array('subtotal', $cols, true)) {
                        $transaksi->subtotal = $subtotal;
                    }
                    if (in_array('subtotal_services', $cols, true)) {
                        $transaksi->subtotal_services = $subtotal;
                    }
                    if (in_array('tax_amount', $cols, true)) {
                        $transaksi->tax_amount = $tax;
                    }
                    if (in_array('total_amount', $cols, true)) {
                        $transaksi->total_amount = $total;
                    }
                    if (in_array('total_price', $cols, true)) {
                        $transaksi->total_price = $total;
                    }
                    if (in_array('amount_received', $cols, true)) {
                        $transaksi->amount_received = $received;
                    }
                    if (in_array('paid_amount', $cols, true)) {
                        $transaksi->paid_amount = $received;
                    }
                    if (in_array('change_amount', $cols, true)) {
                        $transaksi->change_amount = $change;
                    }
                    if (in_array('payment_status', $cols, true)) {
                        $transaksi->payment_status = 'paid';
                    }
                    if (in_array('rejection_reason', $cols, true)) {
                        $transaksi->rejection_reason = null;
                    }
                    if (in_array('verified_by', $cols, true) && $operatorId) {
                        $transaksi->verified_by = $operatorId;
                    }
                    if (in_array('verified_at', $cols, true)) {
                        $transaksi->verified_at = now();
                    }
                    if (in_array('paid_at', $cols, true)) {
                        $transaksi->paid_at = now();
                    }

                    $transaksi->save();

                    AuditLog::record(
                        'KASIR_COMPLETE_PAYMENT',
                        'Transaksi',
                        $transaksi->id,
                        $transaksi->invoice_number ?? $lockedBooking->booking_code,
                        ['booking_status' => $oldStatus],
                        [
                            'payment_status'  => 'paid',
                            'payment_method'  => $method,
                            'total_amount'    => $total,
                            'amount_received' => $received,
                            'change_amount'   => $change,
                        ],
                        "Kasir melunasi transaksi {$lockedBooking->booking_code} via " . strtoupper($method) . ' sebesar Rp ' . number_format($total, 0, ',', '.'),
                        $operatorId
                    );
                });
            } catch (RuntimeException $e) {
                if ($e->getMessage() === 'ALREADY_PAID') {
                    return $this->respondAfterUpdate(
                        $request,
                        'Transaksi ini sudah berstatus Lunas.',
                        route('kasir.struk', $bookingCheck->booking_code)
                    );
                }
                throw $e;
            }

            session()->flash('receipt_payment', [
                'booking_code'    => $bookingCheck->booking_code,
                'payment_method'  => $method,
                'amount_received' => $received,
                'change_amount'   => $change,
            ]);

            return $this->respondAfterUpdate(
                $request,
                'Pembayaran Lunas! Struk nota resmi siap dicetak atau dikirim ke WhatsApp pelanggan.',
                route('kasir.struk', $bookingCheck->booking_code)
            );
        }

        DB::transaction(function () use ($bookingCheck, $newStatus, $request, $operatorId) {
            $lockedBooking = Booking::where('id', $bookingCheck->id)->lockForUpdate()->firstOrFail();
            $oldStatus     = $lockedBooking->status;

            if ($newStatus === 'waiting_payment') {
                if (method_exists($lockedBooking, 'ensureDefaultItems')) {
                    $lockedBooking->ensureDefaultItems();
                }
                if (method_exists($lockedBooking, 'recalculateTotals')) {
                    $lockedBooking->recalculateTotals();
                }
            }

            $lockedBooking->status = $newStatus;

            if ($request->filled('subtotal_services')) {
                $lockedBooking->subtotal_services = (int) $request->subtotal_services;
            }
            if ($request->filled('tax_amount')) {
                $lockedBooking->tax_amount = (int) $request->tax_amount;
            }
            if ($request->filled('total_price')) {
                $lockedBooking->total_price = (int) $request->total_price;
            }

            $lockedBooking->save();
            $this->posService->syncUnpaidTransactionTotal($lockedBooking);

            if ($oldStatus !== $newStatus) {
                AuditLog::record(
                    'KASIR_UPDATE_STATUS',
                    'Booking',
                    $lockedBooking->id,
                    $lockedBooking->booking_code,
                    ['status' => $oldStatus],
                    ['status' => $newStatus, 'total_price' => (int) $lockedBooking->total_price],
                    "Kasir mengubah status {$lockedBooking->booking_code} dari {$oldStatus} ke {$newStatus}",
                    $operatorId
                );
            }
        });

        if ($newStatus === 'waiting_payment' && $request->boolean('redirect_to_pos')) {
            return $this->respondAfterUpdate(
                $request,
                'Pengerjaan selesai! Silakan cocokkan nominal SPK, panggil pelanggan via Mic / WA, lalu proses pembayaran.',
                route('kasir.pembayaran', ['q' => $bookingCheck->booking_code])
            );
        }

        return $this->respondAfterUpdate($request, 'Status kendaraan berhasil diperbarui!');
    }
}
