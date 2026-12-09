<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ServiceReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(): View
    {
        $reviews = ServiceReview::with(['booking.vehicle', 'user', 'replier'])
            ->latest()
            ->get();

        return view('kasir.reviews.index', compact('reviews'));
    }

    public function reply(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'kasir_reply' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'kasir_reply.required' => 'Isi balasan resmi kasir wajib diisi.',
            'kasir_reply.min'      => 'Balasan minimal 3 karakter.',
            'kasir_reply.max'      => 'Balasan maksimal 1.000 karakter.',
        ]);

        $kasirUser = Auth::guard('kasir')->user() ?? Auth::user();

        DB::transaction(function () use ($id, $validated, $kasirUser) {
            $review = ServiceReview::with('booking')->where('id', $id)->lockForUpdate()->firstOrFail();

            $oldReply = $review->kasir_reply;
            $newReply = trim($validated['kasir_reply']);

            $review->update([
                'kasir_reply' => $newReply,
                'replied_by'  => $kasirUser?->id,
                'replied_at'  => now('Asia/Jakarta'),
            ]);

            $ticketCode = $review->booking->booking_code ?? ('REV-' . $review->id);

            AuditLog::record(
                'KASIR_REPLY_REVIEW',
                'ServiceReview',
                $review->id,
                $ticketCode,
                ['kasir_reply' => $oldReply],
                ['kasir_reply' => $newReply],
                'Kasir membalas ulasan pelanggan #' . $review->id . ' (Tiket: ' . $ticketCode . ')',
                $kasirUser?->id
            );
        });

        Cache::forget('workshop_review_summary');

        return back()->with('success', 'Balasan resmi berhasil dikirim dan langsung tampil di riwayat transaksi pelanggan.');
    }

    public function toggleFeatured(int $id): RedirectResponse
    {
        $kasirUser = Auth::guard('kasir')->user() ?? Auth::user();

        $newState = DB::transaction(function () use ($id, $kasirUser) {
            $review = ServiceReview::with('booking')->where('id', $id)->lockForUpdate()->firstOrFail();
            $nextState = !$review->is_featured;

            $review->update([
                'is_featured' => $nextState,
            ]);

            $ticketCode = $review->booking->booking_code ?? ('REV-' . $review->id);

            AuditLog::record(
                $nextState ? 'PIN_FEATURED_REVIEW' : 'UNPIN_FEATURED_REVIEW',
                'ServiceReview',
                $review->id,
                $ticketCode,
                ['is_featured' => !$nextState],
                ['is_featured' => $nextState],
                ($nextState ? 'Menyematkan' : 'Melepas') . ' ulasan unggulan #' . $review->id,
                $kasirUser?->id
            );

            return $nextState;
        });

        Cache::forget('workshop_review_summary');

        return back()->with(
            'success',
            $newState
                ? 'Ulasan berhasil disematkan sebagai Ulasan Unggulan (★).'
                : 'Status Ulasan Unggulan berhasil dilepas.'
        );
    }
}
