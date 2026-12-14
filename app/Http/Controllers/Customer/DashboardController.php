<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\MonitoringController;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Kendaraan;
use App\Models\ServiceReview;
use App\Models\Transaksi;
use App\Services\DailyQuotaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    private const REVIEW_WINDOW_DAYS = 7;

    private function currentCustomer()
    {
        return Auth::guard('customer')->user() ?? Auth::user();
    }

    private function currentCustomerId(): int
    {
        return (int) (Auth::guard('customer')->id() ?? Auth::id());
    }

    private function transaksiColumns(): array
    {
        return Cache::rememberForever('schema_cols_v2_transaksis', function () {
            return Schema::hasTable('transaksis') ? Schema::getColumnListing('transaksis') : [];
        });
    }

    private function fetchActiveBookingsForCustomer(int $customerId)
    {
        $activeBookings = Booking::with([
                'vehicle',
                'layanan',
                'items',
                'transaksi',
            ])
            ->where('user_id', $customerId)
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
            ->orderByDesc('created_at')
            ->get();

        foreach ($activeBookings as $b) {
            if ($b->items->isEmpty()) {
                $b->ensureDefaultItems();
                $b->load('items');
            }
            $b->setRelation('kendaraan', $b->vehicle);
            $b->setRelation('transaction', $b->transaksi);
            $b->setRelation('approvedItems', $b->items->where('approval_status', 'approved')->values());
            $b->setRelation('pendingPartItems', $b->items->where('approval_status', 'pending')->values());
        }

        return $activeBookings;
    }

    private function fetchUnratedBooking(int $customerId): ?Booking
    {
        $unrated = Booking::with([
                'vehicle:id,plate_number,vehicle_name',
                'transaksi:id,booking_id,invoice_number,payment_status',
            ])
            ->where('user_id', $customerId)
            ->whereIn('status', ['completed', 'paid', 'finished'])
            ->where('updated_at', '>=', now()->subDays(self::REVIEW_WINDOW_DAYS))
            ->whereDoesntHave('review')
            ->orderByDesc('updated_at')
            ->first();

        if ($unrated) {
            $unrated->setRelation('kendaraan', $unrated->vehicle);
        }

        return $unrated;
    }

    public function index(Request $request)
    {
        $user       = $this->currentCustomer();
        $customerId = (int) $user->id;

        if ($request->header('X-Partial-Target') === 'active-booking') {
            $activeBookings = $this->fetchActiveBookingsForCustomer($customerId);
            $activeBooking  = $activeBookings->first();
            $unratedBooking = $this->fetchUnratedBooking($customerId);

            return view('customer.dashboard.partials.active-booking', compact(
                'activeBookings',
                'activeBooking',
                'unratedBooking'
            ));
        }

        if (Cache::add('bookings_expire_overdue_lock', 1, 60)) {
            Booking::expireOverdueBookings();
        }

        $kendaraans = Kendaraan::where('user_id', $customerId)
            ->orderByDesc('is_primary')
            ->orderByDesc('created_at')
            ->get();

        $kendaraanUtama = $kendaraans->first();
        $activeBookings = $this->fetchActiveBookingsForCustomer($customerId);
        $activeBooking  = $activeBookings->first();

        $completedStatuses = ['completed', 'paid', 'finished'];

        $riwayatServis = Booking::with([
                'vehicle',
                'layanan',
                'approvedItems',
                'transaksi',
                'review',
            ])
            ->where('user_id', $customerId)
            ->whereIn('status', $completedStatuses)
            ->orderByDesc('updated_at')
            ->take(3)
            ->get();

        foreach ($riwayatServis as $rs) {
            $rs->setRelation('kendaraan', $rs->vehicle);
            $rs->setRelation('transaction', $rs->transaksi);
        }

        $totalRiwayat = $riwayatServis->count() < 3
            ? $riwayatServis->count()
            : Booking::where('user_id', $customerId)
                ->whereIn('status', $completedStatuses)
                ->count();

        $recentThreshold = now()->subDays(self::REVIEW_WINDOW_DAYS);
        $unratedBooking  = $riwayatServis->first(
            fn ($rs) => $rs->review === null && $rs->updated_at && $rs->updated_at->gte($recentThreshold)
        );

        if (!$unratedBooking && $totalRiwayat > 3) {
            $unratedBooking = $this->fetchUnratedBooking($customerId);
        }

        if ($unratedBooking) {
            $unratedBooking->setRelation('kendaraan', $unratedBooking->vehicle);
        }

        $todayQuota = DailyQuotaService::getQuotaForDate(
            now(DailyQuotaService::TZ)->toDateString()
        );
        $workshopHours  = MonitoringController::getWorkshopHours();
        $workshopStatus = MonitoringController::evaluateOperatingStatus();

        return view('customer.dashboard.index', compact(
            'user',
            'kendaraans',
            'kendaraanUtama',
            'activeBookings',
            'activeBooking',
            'riwayatServis',
            'totalRiwayat',
            'unratedBooking',
            'todayQuota',
            'workshopHours',
            'workshopStatus'
        ));
    }

    public function respondPartDecision(Request $request, string $booking_code)
    {
        $request->validate([
            'item_id'  => 'required',
            'decision' => 'required|in:approve,reject',
        ]);

        $customerId   = $this->currentCustomerId();
        $itemIdInput  = (string) $request->input('item_id');
        $isApprove    = $request->decision === 'approve';
        $targetStatus = $isApprove ? 'approved' : 'rejected';

        $result = DB::transaction(function () use ($booking_code, $itemIdInput, $isApprove, $targetStatus, $customerId) {
            $lockedBooking = Booking::where('booking_code', $booking_code)
                ->where('user_id', $customerId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($itemIdInput === 'all') {
                $pendingItems = BookingItem::where('booking_id', $lockedBooking->id)
                    ->where('approval_status', 'pending')
                    ->lockForUpdate()
                    ->get();

                if ($pendingItems->isEmpty()) {
                    return [
                        'status'  => $lockedBooking->status,
                        'message' => 'Semua konfirmasi komponen sudah tercatat sebelumnya.',
                    ];
                }

                $now = now();
                foreach ($pendingItems as $pi) {
                    $pi->approval_status = $targetStatus;
                    $pi->responded_at    = $now;
                    $pi->save();
                }

                $lockedBooking->recalculateTotals();
                $this->syncUnpaidTransactionTotal($lockedBooking);

                $remainingPending = $lockedBooking->items()->where('approval_status', 'pending')->count();
                if ($remainingPending === 0 && $lockedBooking->status === 'waiting_approval') {
                    $lockedBooking->status = 'processing';
                    $lockedBooking->save();
                }

                $count = $pendingItems->count();
                $pesan = $isApprove
                    ? "Oke siap! {$count} komponen tambahan disetujui untuk dipasang sekalian oleh mekanik."
                    : "Dicatat! {$count} komponen tambahan ditunda (pakai dulu, Rp 0). Mekanik melanjutkan pengerjaan awal.";

                AuditLog::record(
                    'CUSTOMER_PART_DECISION',
                    'Booking',
                    $lockedBooking->id,
                    $lockedBooking->booking_code,
                    ['pending_count' => $count],
                    ['decision' => $targetStatus, 'new_total' => (int) $lockedBooking->total_price],
                    $pesan,
                    $customerId
                );

                return [
                    'status'  => $lockedBooking->status,
                    'message' => $pesan,
                ];
            }

            $item = BookingItem::where('id', $itemIdInput)
                ->where('booking_id', $lockedBooking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($item->approval_status !== 'pending') {
                return [
                    'status'  => $lockedBooking->status,
                    'message' => 'Keputusan untuk "' . $item->item_name . '" sudah tercatat sebelumnya.',
                ];
            }

            $item->approval_status = $targetStatus;
            $item->responded_at    = now();
            $item->save();

            $lockedBooking->recalculateTotals();
            $this->syncUnpaidTransactionTotal($lockedBooking);

            $remainingPending = $lockedBooking->items()->where('approval_status', 'pending')->count();
            if ($remainingPending === 0 && $lockedBooking->status === 'waiting_approval') {
                $lockedBooking->status = 'processing';
                $lockedBooking->save();
            }

            $pesan = $isApprove
                ? 'Oke siap! Penggantian "' . $item->item_name . '" disetujui untuk dipasang sekalian oleh mekanik.'
                : 'Dicatat! Part "' . $item->item_name . '" ditunda (pakai dulu, Rp 0). Mekanik melanjutkan pengerjaan awal.';

            AuditLog::record(
                'CUSTOMER_PART_DECISION',
                'BookingItem',
                $item->id,
                $lockedBooking->booking_code,
                ['approval_status' => 'pending'],
                ['approval_status' => $targetStatus, 'item_name' => $item->item_name, 'new_total' => (int) $lockedBooking->total_price],
                $pesan,
                $customerId
            );

            return [
                'status'  => $lockedBooking->status,
                'message' => $pesan,
            ];
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'      => true,
                'message' => $result['message'],
                'status'  => $result['status'],
            ]);
        }

        return redirect()->back()->with('success', $result['message']);
    }

    private function syncUnpaidTransactionTotal(Booking $booking): void
    {
        $tx = Transaksi::where('booking_id', $booking->id)->lockForUpdate()->first();
        if (!$tx) {
            return;
        }

        $payStatus = (string) ($tx->payment_status ?? '');
        if (in_array($payStatus, ['paid', 'completed'], true) || (bool) ($tx->is_locked ?? false)) {
            return;
        }

        $cols  = $this->transaksiColumns();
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

    public function confirmOnlinePayment(Request $request, string $booking_code)
    {
        $request->validate([
            'channel'       => 'required|in:qris_bri,shopeepay',
            'sender_name'   => 'required|string|max:100',
            'payment_proof' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ], [
            'sender_name.required'   => 'Mohon isi nama pemilik rekening / akun pengirim.',
            'payment_proof.required' => 'Wajib melampirkan foto/screenshot bukti transfer sebelum konfirmasi.',
            'payment_proof.image'    => 'File bukti pembayaran harus berupa gambar (JPG, PNG, atau WEBP).',
            'payment_proof.max'      => 'Ukuran file foto bukti maksimal 4 MB.',
        ]);

        $customerId   = $this->currentCustomerId();
        $nowWib       = now(DailyQuotaService::TZ);
        $channelLabel = $request->channel === 'shopeepay' ? 'ShopeePay QRIS' : 'QRIS BRI';
        $proofPath    = $request->file('payment_proof')->store('payment_proofs/' . $nowWib->format('Y-m'), 'public');
        $cols         = $this->transaksiColumns();

        try {
            $outcome = DB::transaction(function () use ($booking_code, $customerId, $request, $channelLabel, $proofPath, $cols, $nowWib) {
                $booking = Booking::where('booking_code', $booking_code)
                    ->where('user_id', $customerId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $existingTx = Transaksi::where('booking_id', $booking->id)->lockForUpdate()->first();
                $txStatus   = (string) ($existingTx->payment_status ?? '');

                if (in_array($booking->status, ['completed', 'paid', 'finished'], true) || in_array($txStatus, ['paid', 'completed'], true)) {
                    return [
                        'ok'          => true,
                        'status_code' => 200,
                        'message'     => 'Tagihan tiket ini sudah berstatus Lunas.',
                        'cleanup_new' => true,
                        'old_proof'   => null,
                    ];
                }

                if ($txStatus === 'pending_verification') {
                    return [
                        'ok'          => false,
                        'status_code' => 409,
                        'message'     => 'Bukti pembayaran sebelumnya sedang diverifikasi oleh Kasir. Mohon tunggu konfirmasi.',
                        'cleanup_new' => true,
                        'old_proof'   => null,
                    ];
                }

                $approvedCount = $booking->items()->where('approval_status', 'approved')->count();
                if ($approvedCount === 0) {
                    $booking->ensureDefaultItems();
                }
                $booking->recalculateTotals();

                $total = (int) ($booking->total_price ?: $booking->items()->where('approval_status', 'approved')->sum('agreed_price'));

                if ($total <= 0) {
                    return [
                        'ok'          => false,
                        'status_code' => 422,
                        'message'     => 'Tagihan tiket ini belum diterbitkan oleh Kasir (masih Rp 0). Mohon tunggu rincian biaya resmi dari Kasir sebelum melakukan transfer.',
                        'cleanup_new' => true,
                        'old_proof'   => null,
                    ];
                }

                $transaksi = $existingTx ?? new Transaksi(['booking_id' => $booking->id]);
                $oldProof  = $transaksi->payment_proof_path ?? null;

                if (in_array('invoice_number', $cols, true) && empty($transaksi->invoice_number)) {
                    $transaksi->invoice_number = 'INV-' . $nowWib->format('Ymd') . '-' . str_pad((string) $booking->id, 4, '0', STR_PAD_LEFT);
                }
                if (in_array('user_id', $cols, true) && empty($transaksi->user_id)) {
                    $transaksi->user_id = $customerId;
                }
                if (in_array('payment_method', $cols, true)) {
                    $transaksi->payment_method = $request->channel;
                }
                if (in_array('subtotal', $cols, true)) {
                    $transaksi->subtotal = (int) ($booking->subtotal_services ?? $total);
                }
                if (in_array('tax_amount', $cols, true)) {
                    $transaksi->tax_amount = (int) ($booking->tax_amount ?? 0);
                }
                if (in_array('total_amount', $cols, true)) {
                    $transaksi->total_amount = $total;
                }
                if (in_array('total_price', $cols, true)) {
                    $transaksi->total_price = $total;
                }
                if (in_array('amount_received', $cols, true)) {
                    $transaksi->amount_received = $total;
                }
                if (in_array('paid_amount', $cols, true)) {
                    $transaksi->paid_amount = $total;
                }
                if (in_array('payment_status', $cols, true)) {
                    $transaksi->payment_status = 'pending_verification';
                }
                if (in_array('payment_proof_path', $cols, true)) {
                    $transaksi->payment_proof_path = $proofPath;
                }
                if (in_array('sender_name', $cols, true)) {
                    $transaksi->sender_name = trim($request->sender_name);
                }
                if (in_array('rejection_reason', $cols, true)) {
                    $transaksi->rejection_reason = null;
                }
                if (in_array('verified_by', $cols, true)) {
                    $transaksi->verified_by = null;
                }
                if (in_array('verified_at', $cols, true)) {
                    $transaksi->verified_at = null;
                }
                if (in_array('is_locked', $cols, true)) {
                    $transaksi->is_locked = false;
                }

                $transaksi->save();
                $booking->touch();

                AuditLog::record(
                    'CUSTOMER_SUBMIT_PAYMENT',
                    'Transaksi',
                    $transaksi->id,
                    $transaksi->invoice_number,
                    null,
                    [
                        'payment_method' => $request->channel,
                        'total_amount'   => $total,
                        'sender_name'    => trim($request->sender_name),
                        'payment_status' => 'pending_verification',
                    ],
                    "Pelanggan mengunggah bukti bayar {$channelLabel}",
                    $customerId
                );

                return [
                    'ok'          => true,
                    'status_code' => 200,
                    'message'     => 'Bukti transfer ' . $channelLabel . ' a.n. ' . trim($request->sender_name) . ' berhasil dikirim ke Kasir!',
                    'cleanup_new' => false,
                    'old_proof'   => $oldProof,
                ];
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($proofPath);
            throw $e;
        }

        if (!empty($outcome['cleanup_new'])) {
            Storage::disk('public')->delete($proofPath);
        } elseif (!empty($outcome['old_proof']) && $outcome['old_proof'] !== $proofPath) {
            Storage::disk('public')->delete($outcome['old_proof']);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'      => $outcome['ok'],
                'message' => $outcome['message'],
            ], $outcome['status_code']);
        }

        return redirect()->back()->with($outcome['ok'] ? 'success' : 'error', $outcome['message']);
    }

    public function storeReview(Request $request, string $booking_code)
    {
        $request->validate([
            'rating'       => 'required|integer|min:1|max:5',
            'service_tags' => 'nullable|array',
            'comment'      => 'nullable|string|max:1000',
        ], [
            'rating.required' => 'Silakan pilih bintang penilaian (1 sampai 5).',
        ]);

        $user       = $this->currentCustomer();
        $customerId = (int) $user->id;
        $booking    = Booking::where('booking_code', $booking_code)
            ->where('user_id', $customerId)
            ->whereIn('status', ['completed', 'paid', 'finished'])
            ->firstOrFail();

        $tags = collect($request->input('service_tags', []))
            ->map(fn ($t) => trim((string) $t))
            ->filter()
            ->values()
            ->toArray();

        $rawType  = strtolower((string) ($booking->booking_type ?? 'servis'));
        $category = match (true) {
            str_contains($rawType, 'kombo') || str_contains($rawType, 'combo') => 'kombo',
            str_contains($rawType, 'cuci') || str_contains($rawType, 'wash')   => 'cuci',
            default                                                            => 'servis',
        };

        ServiceReview::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'user_id'          => $customerId,
                'kendaraan_id'     => $booking->kendaraan_id,
                'reviewer_name'    => $user->name ?? 'Pelanggan',
                'service_category' => $category,
                'rating'           => (int) $request->rating,
                'service_tags'     => $tags,
                'comment'          => trim((string) $request->input('comment', '')) ?: null,
                'is_published'     => true,
            ]
        );

        Cache::forget('workshop_review_summary');

        $msg = 'Terima kasih! Penilaian bintang ' . $request->rating . ' Anda telah terkirim ke tim Auto Barito Garage.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true, 'message' => $msg]);
        }

        return redirect()->back()->with('success', $msg);
    }

    public function syncActiveBookings(Request $request)
    {
        $customerId = $this->currentCustomerId();

        $bookings = Booking::with([
                'vehicle:id,plate_number,vehicle_name',
                'items:id,booking_id,item_name,approval_status,agreed_price,mechanic_note,created_at',
                'transaksi:id,booking_id,payment_status,payment_method,rejection_reason',
            ])
            ->select(['id', 'user_id', 'kendaraan_id', 'booking_code', 'status', 'total_price', 'updated_at'])
            ->where('user_id', $customerId)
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
            ->get();

        $recentCompleted = Booking::with([
                'vehicle:id,plate_number,vehicle_name',
                'review:id,booking_id',
            ])
            ->select(['id', 'user_id', 'kendaraan_id', 'booking_code', 'status', 'updated_at'])
            ->where('user_id', $customerId)
            ->whereIn('status', ['completed', 'paid', 'finished'])
            ->where('updated_at', '>=', now()->subMinutes(5))
            ->orderByDesc('updated_at')
            ->first();

        $rawSignature = $bookings->map(function ($b) {
            $itemSig = $b->items->map(fn ($i) => $i->id . ':' . $i->approval_status . ':' . $i->agreed_price)->join(',');
            $txSig   = ($b->transaksi->payment_status ?? '') . ':' . ($b->transaksi->payment_method ?? '') . ':' . ($b->transaksi->rejection_reason ?? '');
            return $b->id . ':' . $b->status . ':' . $b->total_price . ':' . ($b->updated_at?->timestamp ?? 0) . ':' . $txSig . '[' . $itemSig . ']';
        })->join('|');

        $etag = '"' . md5(
            $rawSignature . '|'
            . ($recentCompleted->id ?? 0) . '|'
            . ($recentCompleted?->updated_at?->timestamp ?? 0) . '|'
            . ($recentCompleted?->review?->id ?? 0)
        ) . '"';

        if ($request->header('If-None-Match') === $etag) {
            return response('', 304)->header('ETag', $etag);
        }

        $pendingAlerts = [];
        $statusMessage = 'Status pengerjaan atau tagihan kendaraan Anda baru saja diperbarui oleh Kasir!';

        foreach ($bookings as $b) {
            $veh   = $b->vehicle;
            $plate = strtoupper($veh->plate_number ?? 'UNIT ANDA');
            $vName = $veh->vehicle_name ?? 'Kendaraan';

            if (in_array($b->status, ['waiting_payment', 'ready'], true)) {
                $txPayState = (string) ($b->transaksi->payment_status ?? '');
                if ($txPayState === 'rejected') {
                    $statusMessage = "❌ Bukti pembayaran {$plate} ditolak Kasir: " . ($b->transaksi->rejection_reason ?? 'Silakan unggah ulang bukti yang valid.');
                } elseif ($txPayState === 'pending_verification') {
                    $statusMessage = "⏳ Bukti transfer {$plate} sudah diterima dan sedang diverifikasi oleh Kasir.";
                } else {
                    $statusMessage = "🎉 Pengerjaan {$vName} ({$plate}) SELESAI! Silakan lakukan pembayaran di kasir atau via QRIS.";
                }
            } elseif (in_array($b->status, ['processing', 'in_progress', 'working'], true)) {
                $statusMessage = "🔧 Mekanik sedang mengerjakan kendaraan {$vName} ({$plate}).";
            }

            foreach ($b->items->where('approval_status', 'pending') as $it) {
                $rawNote   = (string) ($it->mechanic_note ?? '');
                $isUrgent  = str_starts_with($rawNote, '[DARURAT]');
                $cleanNote = trim(preg_replace('/^\[(DARURAT|OPSIONAL|SPK_AWAL|DIAGNOSA_AWAL|SPK_SCAN)\]\s*/', '', $rawNote));

                $pendingAlerts[] = [
                    'booking_code'    => $b->booking_code,
                    'plate'           => $plate,
                    'vehicle_name'    => $vName,
                    'item_id'         => $it->id,
                    'item_name'       => $it->item_name,
                    'price'           => (int) $it->agreed_price,
                    'price_fmt'       => 'Rp ' . number_format((int) $it->agreed_price, 0, ',', '.'),
                    'is_urgent'       => $isUrgent,
                    'note'            => $cleanNote,
                    'waiting_minutes' => $it->created_at ? (int) $it->created_at->diffInMinutes(now()) : 0,
                    'action_url'      => route('customer.booking.part_decision', ['kode' => $b->booking_code]),
                ];
            }
        }

        $justCompletedPayload = null;
        if ($recentCompleted) {
            $vehDone        = $recentCompleted->vehicle;
            $isAlreadyRated = $recentCompleted->review !== null;

            $justCompletedPayload = [
                'booking_code' => $recentCompleted->booking_code,
                'plate'        => strtoupper($vehDone->plate_number ?? '-'),
                'vehicle_name' => $vehDone->vehicle_name ?? 'Kendaraan',
                'struk_url'    => route('customer.riwayat.struk', ['kodeBooking' => $recentCompleted->booking_code]),
                'is_rated'     => $isAlreadyRated,
                'review_url'   => route('customer.booking.review', ['kode' => $recentCompleted->booking_code]),
            ];

            if ($bookings->isEmpty()) {
                $statusMessage = "✅ Pembayaran {$justCompletedPayload['plate']} LUNAS! Nota digital resmi sudah diterbitkan.";
            }
        }

        return response()->json([
            'signature'      => trim($etag, '"'),
            'count'          => $bookings->count(),
            'status_message' => $statusMessage,
            'pending_alerts' => $pendingAlerts,
            'just_completed' => $justCompletedPayload,
        ])->header('ETag', $etag);
    }
}
