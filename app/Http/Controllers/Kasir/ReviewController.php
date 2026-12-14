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
    public function index(Request $request): View
    {
        $ratingFilter = $request->query('rating');
        $replyFilter  = $request->query('reply_status');
        $search       = trim((string) $request->query('q', ''));

        $reviews = ServiceReview::with([
                'booking:id,booking_code,booking_type,kendaraan_id',
                'booking.kendaraan:id,plate_number,vehicle_name,brand,jumlah_roda',
                'user:id,name,phone,email',
                'replier:id,name',
            ])
            ->when($ratingFilter !== null && $ratingFilter !== '', function ($q) use ($ratingFilter) {
                $q->where('rating', (int) $ratingFilter);
            })
            ->when($replyFilter === 'unreplied', fn ($q) => $q->whereNull('kasir_reply'))
            ->when($replyFilter === 'replied', fn ($q) => $q->whereNotNull('kasir_reply'))
            ->when($search !== '', function ($q) use ($search) {
                $escaped = addcslashes($search, '%_');
                $term    = '%' . $escaped . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('reviewer_name', 'like', $term)
                        ->orWhere('comment', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term))
                        ->orWhereHas('booking', function ($b) use ($term) {
                            $b->where('booking_code', 'like', $term)
                                ->orWhereHas('kendaraan', function ($v) use ($term) {
                                    $v->where('plate_number', 'like', $term)
                                        ->orWhere('vehicle_name', 'like', $term);
                                });
                        });
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $reviews->getCollection()->each(function ($review) {
            if ($review->booking && $review->booking->relationLoaded('kendaraan')) {
                $review->booking->setRelation('vehicle', $review->booking->kendaraan);
            }
        });

        $statsRow = ServiceReview::selectRaw('
                COUNT(*) as total,
                COALESCE(AVG(rating), 0) as avg_rating,
                COALESCE(SUM(CASE WHEN kasir_reply IS NULL THEN 1 ELSE 0 END), 0) as unreplied,
                COALESCE(SUM(CASE WHEN is_featured = 1 THEN 1 ELSE 0 END), 0) as featured
            ')
            ->first();

        $reviewStats = [
            'total'      => (int) ($statsRow->total ?? 0),
            'avg_rating' => round((float) ($statsRow->avg_rating ?? 0), 1),
            'unreplied'  => (int) ($statsRow->unreplied ?? 0),
            'featured'   => (int) ($statsRow->featured ?? 0),
        ];

        return view('kasir.reviews.index', compact('reviews', 'reviewStats'));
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

        $operatorUser = Auth::guard('kasir')->user()
            ?? Auth::guard('superadmin')->user()
            ?? Auth::user();

        DB::transaction(function () use ($id, $validated, $operatorUser) {
            $review = ServiceReview::with('booking')->where('id', $id)->lockForUpdate()->firstOrFail();

            $oldReply = $review->kasir_reply;
            $newReply = trim($validated['kasir_reply']);

            $review->update([
                'kasir_reply' => $newReply,
                'replied_by'  => $operatorUser?->id,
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
                $operatorUser?->id
            );
        });

        Cache::forget('workshop_review_summary');

        return back()->with('success', 'Balasan resmi berhasil dikirim dan langsung tampil di riwayat transaksi pelanggan.');
    }

    public function toggleFeatured(int $id): RedirectResponse
    {
        $operatorUser = Auth::guard('kasir')->user()
            ?? Auth::guard('superadmin')->user()
            ?? Auth::user();

        $newState = DB::transaction(function () use ($id, $operatorUser) {
            $review    = ServiceReview::with('booking')->where('id', $id)->lockForUpdate()->firstOrFail();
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
                $operatorUser?->id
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
