<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Layanan;
use App\Services\Kasir\KasirPosService;
use App\Services\Kasir\SpkVisionOcrService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class TransaksiController extends Controller
{
    public function __construct(
        private readonly KasirPosService $posService,
        private readonly SpkVisionOcrService $ocrService
    ) {}

    private function currentOperatorId(): ?int
    {
        if (request()->attributes->get('superadmin_supervision') && Auth::guard('superadmin')->check()) {
            return Auth::guard('superadmin')->id();
        }

        return Auth::guard('kasir')->id()
            ?? Auth::guard('superadmin')->id()
            ?? Auth::id();
    }

    public function detail(string $booking_code)
    {
        $booking = Booking::with([
                'vehicle',
                'user',
                'layanan',
                'items.layanan',
                'services',
                'transaksi',
            ])
            ->where('booking_code', $booking_code)
            ->firstOrFail();

        $this->posService->syncDefaultItemsIfNeeded($booking, ['items.layanan', 'services', 'transaksi']);
        $this->posService->hydrateBookingAliases($booking);

        $semuaLayanan = Cache::remember('kasir_all_layanan_v1', 300, function () {
            return Layanan::all();
        });

        return view('kasir.transaksi.detail', compact('booking', 'semuaLayanan'));
    }

    public function pembayaran(Request $request)
    {
        $siapBayar = $this->posService->getPosQueue();
        $booking   = $request->filled('q')
            ? $this->posService->findBookingForPos((string) $request->q)
            : null;

        return view('kasir.transaksi.pembayaran', compact('booking', 'siapBayar'));
    }

    public function cetakSpk(Request $request)
    {
        $request->validate([
            'kode' => 'required|string|max:100',
        ]);

        $booking = Booking::with(['vehicle', 'user', 'items'])
            ->where('booking_code', trim((string) $request->kode))
            ->firstOrFail();

        $this->posService->hydrateBookingAliases($booking);

        $kodeSpk        = $booking->booking_code ?? ('SPK-' . str_pad((string) $booking->id, 4, '0', STR_PAD_LEFT));
        $isAutoDownload = $request->boolean('auto_download') || $request->boolean('download');

        if ($isAutoDownload && app()->bound('dompdf.wrapper')) {
            $pdf = app('dompdf.wrapper');
            $pdf->loadView('kasir.transaksi.spk', [
                'booking'        => $booking,
                'isAutoDownload' => false,
                'isPdfExport'    => true,
            ])->setPaper('a4', 'portrait');

            return $pdf->download('SPK-' . $kodeSpk . '.pdf');
        }

        return view('kasir.transaksi.spk', [
            'booking'        => $booking,
            'isAutoDownload' => $isAutoDownload,
            'isPdfExport'    => false,
        ]);
    }

    public function scanSpkImage(Request $request)
    {
        $request->validate([
            'spk_image'    => 'required|image|mimes:jpeg,png,jpg,webp|max:8192',
            'booking_code' => 'nullable|string|max:100',
        ]);

        $result = $this->ocrService->scanImage(
            $request->file('spk_image'),
            $request->input('booking_code')
        );

        return response()->json($result);
    }

    public function storeBatchItems(Request $request, string $kode)
    {
        $booking = Booking::with(['vehicle', 'items', 'transaksi'])
            ->where('booking_code', $kode)
            ->firstOrFail();

        $validated = $request->validate([
            'items'                 => 'required|array|min:1',
            'items.*.item_name'     => 'required|string|max:255',
            'items.*.item_type'     => 'required|in:wash,service,repair,part',
            'items.*.qty'           => 'nullable|integer|min:1|max:99',
            'items.*.unit_price'    => 'required|numeric|min:0',
            'items.*.mechanic_note' => 'nullable|string|max:500',
            'redirect_to_pos'       => 'nullable|boolean',
        ]);

        try {
            $savedCount = $this->posService->addBatchItems(
                $booking,
                $validated['items'],
                $this->currentOperatorId()
            );
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $msg = "{$savedCount} rincian hasil scan SPK mekanik berhasil diverifikasi & ditambahkan ke total tagihan!";

        if ($request->boolean('redirect_to_pos')) {
            return redirect()
                ->route('kasir.pembayaran', ['q' => $booking->booking_code])
                ->with('success', $msg);
        }

        return redirect()->back()->with('success', $msg);
    }

    public function storeItem(Request $request, string $kode)
    {
        $booking = Booking::with(['vehicle', 'items', 'transaksi'])
            ->where('booking_code', $kode)
            ->firstOrFail();

        $validated = $request->validate([
            'item_name'     => 'required|string|max:255',
            'agreed_price'  => 'required|numeric|min:0',
            'item_type'     => 'required|in:wash,service,repair,part',
            'item_source'   => 'nullable|in:initial,additional',
            'urgency'       => 'nullable|in:emergency,optional',
            'mechanic_note' => 'nullable|string|max:500',
        ]);

        try {
            $sentToCustomer = $this->posService->addSingleItem(
                $booking,
                $validated,
                $request->boolean('send_to_customer', true),
                $this->currentOperatorId()
            );
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        if ($sentToCustomer) {
            $statusUrgensi = ($validated['urgency'] ?? 'optional') === 'emergency'
                ? 'DARURAT'
                : 'TIDAK DARURAT / OPSIONAL';

            return redirect()->back()->with(
                'success',
                'Konfirmasi part "' . $validated['item_name'] . '" (' . $statusUrgensi . ') dikirim ke Dashboard Pelanggan!'
            );
        }

        return redirect()->back()->with('success', 'Rincian SPK "' . $validated['item_name'] . '" masuk ke tagihan pasti!');
    }

    public function updateItem(Request $request, BookingItem $item)
    {
        $validated = $request->validate([
            'agreed_price' => 'required|numeric|min:0',
        ]);

        try {
            $updatedPrice = $this->posService->updateItemPrice(
                $item,
                $validated['agreed_price'],
                $this->currentOperatorId()
            );
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with(
            'success',
            'Tarif "' . $item->item_name . '" diperbarui ke Rp ' . number_format($updatedPrice, 0, ',', '.') . '!'
        );
    }

    public function destroyItem(BookingItem $item)
    {
        try {
            $nama = $this->posService->deleteItem($item, $this->currentOperatorId());
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Item "' . $nama . '" dihapus dari rincian tagihan.');
    }

    public function decideItemManual(Request $request, BookingItem $item)
    {
        $validated = $request->validate([
            'decision' => 'required|in:approved,rejected',
        ]);

        $label = $validated['decision'] === 'approved'
            ? 'OKE, GANTI SEKALIAN (Masuk Tagihan)'
            : 'PAKAI DULU AJA / DITUNDA (Rp 0)';

        $msg = 'Keputusan part "' . $item->item_name . '": ' . $label . '.';

        try {
            $updatedState = $this->posService->decideItemManual(
                $item,
                $validated['decision'],
                $msg,
                $this->currentOperatorId()
            );
        } catch (RuntimeException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 423);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'     => true,
                'message'     => $msg,
                'total_price' => $updatedState['total_price'],
                'status'      => $updatedState['status'],
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    public function addService(Request $request)
    {
        $validated = $request->validate([
            'booking_id' => 'required|integer|exists:bookings,id',
        ]);

        $booking = Booking::findOrFail((int) $validated['booking_id']);
        $request->merge([
            'item_name'    => $request->input('item_name') ?? $request->input('service_name') ?? 'Tambahan Layanan',
            'item_type'    => $request->input('item_type', 'repair'),
            'agreed_price' => $request->input('agreed_price') ?? $request->input('price', 0),
        ]);

        return $this->storeItem($request, $booking->booking_code);
    }

    public function updateItemPrice(Request $request, int $itemId)
    {
        $item = BookingItem::findOrFail($itemId);

        return $this->updateItem($request, $item);
    }

    public function respondPartManual(Request $request, int $itemId)
    {
        $item = BookingItem::findOrFail($itemId);
        $raw  = strtolower(trim((string) ($request->input('decision') ?? $request->input('action') ?? '')));

        $normalized = match ($raw) {
            'approve', 'approved' => 'approved',
            'reject', 'rejected'  => 'rejected',
            default               => $raw,
        };

        $request->merge(['decision' => $normalized]);

        return $this->decideItemManual($request, $item);
    }

    public function removeItem(int $itemId)
    {
        $item = BookingItem::findOrFail($itemId);

        return $this->destroyItem($item);
    }

    public function syncDetail(Request $request, string $kode)
    {
        $booking = Booking::with([
                'items:id,booking_id,approval_status,agreed_price',
                'transaksi:id,booking_id,is_locked,payment_status,paid_at',
            ])
            ->select(['id', 'booking_code', 'status', 'total_price'])
            ->where('booking_code', $kode)
            ->firstOrFail();

        $isLocked    = $this->posService->isBookingLocked($booking);
        $approvedCnt = $booking->items->where('approval_status', 'approved')->count();
        $pendingCnt  = $booking->items->where('approval_status', 'pending')->count();
        $rejectedCnt = $booking->items->where('approval_status', 'rejected')->count();
        $itemsHash   = md5($booking->items->map(fn ($i) => $i->id . ':' . $i->approval_status . ':' . $i->agreed_price)->join('|'));

        $etag = '"' . md5($booking->status . '|' . (int) $isLocked . '|' . (int) $booking->total_price . '|' . $itemsHash) . '"';

        if ($request->header('If-None-Match') === $etag) {
            return response('', 304)->header('ETag', $etag);
        }

        return response()->json([
            'status'       => $booking->status,
            'is_locked'    => $isLocked,
            'total_price'  => (int) $booking->total_price,
            'approved_cnt' => $approvedCnt,
            'pending_cnt'  => $pendingCnt,
            'rejected_cnt' => $rejectedCnt,
            'items_hash'   => $itemsHash,
        ])->header('ETag', $etag);
    }

    public function struk(string $booking_code)
    {
        $booking = Booking::with(['vehicle', 'user', 'layanan', 'items', 'transaksi'])
            ->where('booking_code', $booking_code)
            ->firstOrFail();

        $this->posService->syncDefaultItemsIfNeeded($booking, ['items', 'transaksi']);
        $this->posService->hydrateBookingAliases($booking);

        $rawSessionPay = session('receipt_payment', []);
        $sessionPay    = (is_array($rawSessionPay) && isset($rawSessionPay['booking_code']) && $rawSessionPay['booking_code'] === $booking->booking_code)
            ? $rawSessionPay
            : [];
        $transaksi     = $booking->transaksi;

        $paymentMethod  = $sessionPay['payment_method'] ?? ($transaksi?->payment_method ?? 'cash');
        $totalAmount    = (int) ($booking->total_price ?: ($transaksi?->effective_total ?? 0));
        $amountReceived = (int) ($sessionPay['amount_received'] ?? ($transaksi?->amount_received ?? $totalAmount));
        $changeAmount   = (int) ($sessionPay['change_amount'] ?? ($transaksi?->change_amount ?? max(0, $amountReceived - $totalAmount)));

        return view('kasir.transaksi.struk', compact(
            'booking',
            'paymentMethod',
            'totalAmount',
            'amountReceived',
            'changeAmount'
        ));
    }

    public function syncPembayaran(Request $request)
    {
        $payload = $this->posService->buildPosSyncPayload();
        $etag    = '"' . $payload['signature'] . '"';

        if ($request->header('If-None-Match') === $etag) {
            return response('', 304)->header('ETag', $etag);
        }

        return response()->json($payload)->header('ETag', $etag);
    }

    public function rejectOnlinePayment(Request $request, string $kode)
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:255',
        ]);

        $booking = Booking::with('transaksi')->where('booking_code', $kode)->firstOrFail();

        try {
            $this->posService->rejectOnlinePayment(
                $booking,
                $validated['rejection_reason'],
                $this->currentOperatorId()
            );
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Bukti transfer ditolak. Pelanggan diminta mengunggah ulang bukti mutasi yang valid.');
    }
}
