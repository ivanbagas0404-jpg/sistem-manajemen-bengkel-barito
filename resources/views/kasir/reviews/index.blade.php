@extends('layouts.app')
@section('title', 'Ulasan & Rating Pelanggan')

@section('content')
@php
    $hasReviewTable = \Illuminate\Support\Facades\Schema::hasTable('service_reviews');

    $reviewCollection = isset($reviews)
        ? $reviews
        : ($hasReviewTable
            ? \App\Models\ServiceReview::with(['booking.vehicle', 'user', 'replier'])->latest()->get()
            : collect());

    $totalReviews   = $reviewCollection->count();
    $avgRating      = $totalReviews > 0 ? round((float) $reviewCollection->avg('rating'), 2) : 0.0;
    $avgMechanic    = $totalReviews > 0 ? round((float) ($reviewCollection->whereNotNull('rating_mechanic')->avg('rating_mechanic') ?: $avgRating), 1) : 0.0;
    $avgSpeed       = $totalReviews > 0 ? round((float) ($reviewCollection->whereNotNull('rating_speed')->avg('rating_speed') ?: $avgRating), 1) : 0.0;
    $avgService     = $totalReviews > 0 ? round((float) ($reviewCollection->whereNotNull('rating_service')->avg('rating_service') ?: $avgRating), 1) : 0.0;

    $satisfiedCount = $reviewCollection->where('rating', '>=', 4)->count();
    $satisfactionPct = $totalReviews > 0 ? (int) round(($satisfiedCount / $totalReviews) * 100) : 0;
    $needsReplyCount = $reviewCollection->whereNull('kasir_reply')->count();
    $lowRatingCount  = $reviewCollection->where('rating', '<=', 3)->count();
    $featuredCount   = $reviewCollection->where('is_featured', true)->count();
@endphp

<div class="max-w-[1650px] mx-auto space-y-6 sm:space-y-7 pb-12">

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-bold flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-black cursor-pointer">✕</button>
        </div>
    @endif

    @if(!$hasReviewTable)
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-amber-900 text-xs sm:text-sm font-bold flex items-center gap-3">
            <span class="px-2.5 py-1 rounded-lg bg-amber-500 text-white text-[10px] font-black uppercase">MIGRASI DIPERLUKAN</span>
            <span>Tabel <code class="font-mono bg-amber-100 px-1.5 py-0.5 rounded">service_reviews</code> belum dibuat di database. Jalankan <code class="font-mono bg-amber-100 px-1.5 py-0.5 rounded">php artisan migrate</code> di terminal Laragon Anda.</span>
        </div>
    @endif

    <!-- 1. EXECUTIVE HERO TELEMETRY -->
    <div class="bg-slate-900 rounded-3xl shadow-2xl p-5 sm:p-7 md:p-8 relative overflow-hidden border border-slate-800">
        <div class="absolute -top-24 -left-24 w-96 h-96 bg-amber-500/15 blur-[110px] rounded-full pointer-events-none"></div>
        <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-cyan-500/15 blur-[110px] rounded-full pointer-events-none"></div>

        <div class="relative z-10 flex flex-col xl:flex-row xl:items-center justify-between gap-6">
            <div class="space-y-2.5 max-w-2xl">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-[10px] font-black tracking-widest uppercase bg-amber-500/15 text-amber-300 border border-amber-400/40">
                        ★ CUSTOMER VOICE & QUALITY RADAR
                    </span>
                    <a href="{{ url('/kasir/dashboard') }}" class="px-3 py-1 rounded-full text-[10px] font-black tracking-wider uppercase bg-slate-800 hover:bg-slate-700 text-cyan-400 border border-slate-700 transition-colors">
                        ← Kembali ke Command Center
                    </a>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">
                    Ulasan & Indeks Kepuasan Pelanggan
                </h1>
                <p class="text-xs sm:text-sm text-slate-400 font-medium leading-relaxed">
                    Pantau penilaian pasca-servis secara real-time, balas masukan pelanggan secara profesional, dan sematkan ulasan terbaik untuk ditampilkan di halaman publik bengkel.
                </p>
            </div>

            <!-- Sub-Rating Telemetry Pills -->
            <div class="grid grid-cols-3 gap-3 sm:gap-4 bg-slate-800/80 border border-slate-700/80 p-4 rounded-2xl shrink-0">
                <div class="text-center px-2">
                    <p class="text-[10px] font-black text-cyan-400 uppercase tracking-wider">KUALITAS HASIL</p>
                    <p class="text-xl sm:text-2xl font-black text-white mt-1">{{ number_format($avgMechanic, 1) }}<span class="text-xs text-slate-400">/5</span></p>
                    <p class="text-[10px] text-slate-400 font-mono mt-0.5">Teknis & Cuci</p>
                </div>
                <div class="text-center px-2 border-x border-slate-700">
                    <p class="text-[10px] font-black text-amber-400 uppercase tracking-wider">KECEPATAN PIT</p>
                    <p class="text-xl sm:text-2xl font-black text-white mt-1">{{ number_format($avgSpeed, 1) }}<span class="text-xs text-slate-400">/5</span></p>
                    <p class="text-[10px] text-slate-400 font-mono mt-0.5">Ketepatan Waktu</p>
                </div>
                <div class="text-center px-2">
                    <p class="text-[10px] font-black text-emerald-400 uppercase tracking-wider">PELAYANAN</p>
                    <p class="text-xl sm:text-2xl font-black text-white mt-1">{{ number_format($avgService, 1) }}<span class="text-xs text-slate-400">/5</span></p>
                    <p class="text-[10px] text-slate-400 font-mono mt-0.5">Kasir & Kru</p>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. KPI CARDS -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-xs">
            <span class="text-[10px] font-black text-amber-600 bg-amber-50 px-2.5 py-1 rounded uppercase tracking-wider">SKOR RATA-RATA</span>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl sm:text-4xl font-black text-slate-900">{{ number_format($avgRating, 2) }}</span>
                <span class="text-sm font-black text-amber-500">★ / 5.0</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 mt-1">Dari total {{ $totalReviews }} ulasan masuk</p>
        </div>

        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-xs">
            <span class="text-[10px] font-black text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded uppercase tracking-wider">INDEKS KEPUASAN</span>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl sm:text-4xl font-black text-slate-900">{{ $satisfactionPct }}%</span>
                <span class="text-xs font-bold text-emerald-600">Puas (4–5★)</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 mt-1">{{ $satisfiedCount }} pelanggan memberikan rating tinggi</p>
        </div>

        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-xs">
            <span class="text-[10px] font-black text-cyan-600 bg-cyan-50 px-2.5 py-1 rounded uppercase tracking-wider">BELUM DIBALAS</span>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl sm:text-4xl font-black text-slate-900">{{ $needsReplyCount }}</span>
                <span class="text-xs font-bold text-slate-400">Ulasan</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 mt-1">Segera respons untuk menjaga loyalitas</p>
        </div>

        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-xs">
            <span class="text-[10px] font-black text-rose-600 bg-rose-50 px-2.5 py-1 rounded uppercase tracking-wider">PERLU EVALUASI</span>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl sm:text-4xl font-black text-slate-900">{{ $lowRatingCount }}</span>
                <span class="text-xs font-bold text-rose-500">≤ 3 Bintang</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 mt-1">{{ $featuredCount }} ulasan disematkan sebagai unggulan</p>
        </div>
    </div>

    <!-- 3. FILTER & SEARCH BAR -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-1.5 bg-slate-100 p-1.5 rounded-2xl">
            <button type="button" onclick="filterReviews('all', this)" class="rev-filter-btn px-3.5 py-2 rounded-xl text-xs font-black bg-white text-slate-900 shadow-xs cursor-pointer transition-all">
                Semua ({{ $totalReviews }})
            </button>
            <button type="button" onclick="filterReviews('unreplied', this)" class="rev-filter-btn px-3.5 py-2 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer transition-all">
                Belum Dibalas ({{ $needsReplyCount }})
            </button>
            <button type="button" onclick="filterReviews('five', this)" class="rev-filter-btn px-3.5 py-2 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer transition-all">
                5 Bintang ★
            </button>
            <button type="button" onclick="filterReviews('low', this)" class="rev-filter-btn px-3.5 py-2 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer transition-all">
                Evaluasi ≤ 3★ ({{ $lowRatingCount }})
            </button>
            <button type="button" onclick="filterReviews('featured', this)" class="rev-filter-btn px-3.5 py-2 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer transition-all">
                Unggulan ({{ $featuredCount }})
            </button>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <select id="categoryReviewFilter" onchange="applyReviewFilters()" class="px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700 focus:outline-none focus:border-cyan-500">
                <option value="all">Semua Layanan</option>
                <option value="cuci">Cuci Kendaraan</option>
                <option value="servis">Servis Mesin</option>
                <option value="kombo">Paket Kombo</option>
            </select>

            <input type="text" id="reviewSearchInput" oninput="applyReviewFilters()" placeholder="Cari plat nomor, kode booking, nama..." class="px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-cyan-500 w-full sm:w-64">
        </div>
    </div>

    <!-- 4. DAFTAR ULASAN PELANGGAN -->
    <div id="reviewsListContainer" class="space-y-4">
        @forelse($reviewCollection as $review)
            @php
                $booking     = $review->booking;
                $bookingCode = $booking->booking_code ?? ('TKT-' . $review->booking_id);
                $plate       = strtoupper($review->vehicle->plate_number ?? $booking?->vehicle?->plate_number ?? 'NON-PLAT');
                $cat         = strtolower((string) ($review->service_category ?? $booking?->booking_type ?? 'umum'));
                $isReplied   = !empty($review->kasir_reply);
                $ratingVal   = (int) $review->rating;

                $ratingBadgeClass = $ratingVal >= 4
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                    : ($ratingVal === 3 ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200');

                $replyActionUrl = \Illuminate\Support\Facades\Route::has('kasir.reviews.reply')
                    ? route('kasir.reviews.reply', $review->id)
                    : url('/kasir/reviews/' . $review->id . '/reply');

                $featuredActionUrl = \Illuminate\Support\Facades\Route::has('kasir.reviews.featured')
                    ? route('kasir.reviews.featured', $review->id)
                    : url('/kasir/reviews/' . $review->id . '/featured');
            @endphp

            <div class="review-card bg-white rounded-3xl border {{ $review->is_featured ? 'border-amber-300 ring-2 ring-amber-500/10' : 'border-slate-200' }} p-5 sm:p-6 shadow-xs transition-all hover:shadow-md"
                 data-rating="{{ $ratingVal }}"
                 data-replied="{{ $isReplied ? '1' : '0' }}"
                 data-featured="{{ $review->is_featured ? '1' : '0' }}"
                 data-category="{{ $cat }}"
                 data-search="{{ strtolower($review->display_reviewer_name . ' ' . $plate . ' ' . $bookingCode . ' ' . ($review->comment ?? '')) }}">

                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4 pb-4 border-b border-slate-100">
                    <!-- Info Pelanggan & Kendaraan -->
                    <div class="flex items-start gap-3.5">
                        <div class="w-11 h-11 rounded-2xl bg-slate-900 text-cyan-400 font-black text-sm flex items-center justify-center shrink-0 uppercase">
                            {{ mb_substr($review->display_reviewer_name, 0, 2) }}
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm sm:text-base font-extrabold text-slate-900">{{ $review->display_reviewer_name }}</h3>
                                <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 border border-slate-200 text-[11px] font-black text-slate-800 tracking-wide">
                                    {{ $plate }}
                                </span>
                                <span class="px-2 py-0.5 rounded-md bg-cyan-50 text-cyan-700 text-[10px] font-black uppercase">
                                    {{ strtoupper($cat) }}
                                </span>
                                @if($review->is_featured)
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-500/15 border border-amber-400/50 text-amber-700 text-[10px] font-black uppercase">
                                        ★ UNGGULAN
                                    </span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2 mt-1 text-xs text-slate-500 font-semibold">
                                <a href="{{ url('/kasir/transaksi/detail/' . $bookingCode) }}" class="font-mono font-bold text-cyan-600 hover:underline">
                                    {{ $bookingCode }}
                                </a>
                                <span>•</span>
                                <span>{{ $review->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</span>
                            </div>
                        </div>
                    </div>

                    <!-- Bintang & Tombol Pin Unggulan -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <div class="flex items-center gap-1 px-3 py-1.5 rounded-xl border {{ $ratingBadgeClass }}">
                            <span class="text-sm font-black">{{ $ratingVal }}.0</span>
                            <span class="text-amber-500 text-sm tracking-tight">
                                {{ str_repeat('★', $ratingVal) }}<span class="text-slate-300">{{ str_repeat('★', max(0, 5 - $ratingVal)) }}</span>
                            </span>
                            <span class="text-[10px] font-black uppercase ml-1">• {{ $review->sentiment_label }}</span>
                        </div>

                        <form action="{{ $featuredActionUrl }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="px-3 py-1.5 rounded-xl text-[11px] font-black border transition-colors cursor-pointer {{ $review->is_featured ? 'bg-amber-500 text-white border-amber-500 hover:bg-amber-600' : 'bg-white text-slate-600 border-slate-200 hover:border-amber-400 hover:text-amber-600' }}">
                                {{ $review->is_featured ? '★ Lepas Unggulan' : '☆ Jadikan Unggulan' }}
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Isi Ulasan, Sub-Rating & Tags -->
                <div class="py-4 space-y-3">
                    @if($review->rating_mechanic || $review->rating_speed || $review->rating_service)
                        <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold text-slate-600">
                            @if($review->rating_mechanic)
                                <span class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200">Kualitas Hasil: <strong class="text-slate-900">{{ $review->rating_mechanic }}/5 ★</strong></span>
                            @endif
                            @if($review->rating_speed)
                                <span class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200">Kecepatan Pit: <strong class="text-slate-900">{{ $review->rating_speed }}/5 ★</strong></span>
                            @endif
                            @if($review->rating_service)
                                <span class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200">Pelayanan Kasir: <strong class="text-slate-900">{{ $review->rating_service }}/5 ★</strong></span>
                            @endif
                        </div>
                    @endif

                    @if(!empty($review->tags) && is_array($review->tags))
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($review->tags as $tag)
                                <span class="px-2.5 py-1 rounded-full bg-cyan-50/80 border border-cyan-200/70 text-[11px] font-bold text-cyan-800">
                                    ✓ {{ $tag }}
                                </span>
                            @endforeach
                        </div>
                    @endif

                    <p class="text-sm text-slate-800 leading-relaxed font-medium">
                        {{ $review->comment ?: 'Pelanggan memberikan penilaian bintang tanpa catatan tambahan.' }}
                    </p>
                </div>

                <!-- Balasan Resmi Kasir -->
                <div class="pt-3 border-t border-slate-100">
                    @if($isReplied)
                        <div class="p-4 rounded-2xl bg-slate-900 text-slate-200 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-black text-cyan-400 uppercase tracking-widest">
                                    ↳ BALASAN RESMI AUTO BARITO GARAGE ({{ $review->replier->name ?? 'KASIR' }})
                                </span>
                                <span class="text-[10px] font-mono text-slate-400">
                                    {{ $review->replied_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-white leading-relaxed">{{ $review->kasir_reply }}</p>
                        </div>
                    @endif

                    <form action="{{ $replyActionUrl }}" method="POST" class="mt-3 space-y-2.5">
                        @csrf
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[10px] font-black text-slate-400 uppercase mr-1">Balasan Cepat:</span>
                            <button type="button" onclick="fillQuickReply(this, 'Terima kasih banyak atas kepercayaannya kepada Auto Barito Garage! Ditunggu kunjungan berikutnya di Bantul.')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-cyan-50 text-[11px] font-bold text-slate-600 hover:text-cyan-700 cursor-pointer transition-colors">
                                + Apresiasi Kunjungan
                            </button>
                            <button type="button" onclick="fillQuickReply(this, 'Terima kasih atas masukannya. Evaluasi ini langsung kami teruskan ke Kepala Bengkel untuk peningkatan kualitas pelayanan kami.')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-amber-50 text-[11px] font-bold text-slate-600 hover:text-amber-700 cursor-pointer transition-colors">
                                + Tindak Lanjut Evaluasi
                            </button>
                        </div>
                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <input type="text" name="kasir_reply" value="{{ old('kasir_reply', $review->kasir_reply) }}" required placeholder="Tulis balasan resmi kasir untuk pelanggan ini..." class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs sm:text-sm font-medium text-slate-800 focus:outline-none focus:border-cyan-500 focus:bg-white">
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-cyan-600 text-white text-xs font-black uppercase tracking-wider cursor-pointer transition-colors shrink-0">
                                {{ $isReplied ? 'Perbarui Balasan' : 'Kirim Balasan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-3xl border border-slate-200 py-16 px-4 text-center">
                <div class="w-16 h-16 rounded-2xl bg-amber-50 border border-amber-200 text-amber-500 flex items-center justify-center mx-auto mb-4 text-2xl">
                    ★
                </div>
                <h3 class="text-base font-extrabold text-slate-900">Belum Ada Ulasan Pelanggan</h3>
                <p class="text-xs font-semibold text-slate-500 mt-1 max-w-md mx-auto">
                    Ulasan akan otomatis muncul di sini setelah pelanggan menyelesaikan pembayaran dan mengirimkan rating dari halaman riwayat transaksi mereka.
                </p>
            </div>
        @endforelse

        <div id="reviewEmptyFilterState" class="hidden bg-white rounded-3xl border border-slate-200 py-12 text-center">
            <p class="text-sm font-bold text-slate-500">Tidak ada ulasan yang cocok dengan filter pencarian.</p>
        </div>
    </div>
</div>

<script>
    let activeReviewTab = 'all';

    function filterReviews(tab, btnEl) {
        activeReviewTab = tab;
        document.querySelectorAll('.rev-filter-btn').forEach(btn => {
            btn.className = 'rev-filter-btn px-3.5 py-2 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer transition-all';
        });
        if (btnEl) {
            btnEl.className = 'rev-filter-btn px-3.5 py-2 rounded-xl text-xs font-black bg-white text-slate-900 shadow-xs cursor-pointer transition-all';
        }
        applyReviewFilters();
    }

    function applyReviewFilters() {
        const catFilter = (document.getElementById('categoryReviewFilter')?.value || 'all').toLowerCase();
        const keyword   = (document.getElementById('reviewSearchInput')?.value || '').trim().toLowerCase();
        const cards     = document.querySelectorAll('.review-card');
        let shown       = 0;

        cards.forEach(card => {
            const rating   = Number(card.getAttribute('data-rating') || 0);
            const replied  = card.getAttribute('data-replied') === '1';
            const featured = card.getAttribute('data-featured') === '1';
            const category = (card.getAttribute('data-category') || '').toLowerCase();
            const haystack = (card.getAttribute('data-search') || '').toLowerCase();

            let matchTab = true;
            if (activeReviewTab === 'unreplied') matchTab = !replied;
            else if (activeReviewTab === 'five') matchTab = rating === 5;
            else if (activeReviewTab === 'low') matchTab = rating <= 3;
            else if (activeReviewTab === 'featured') matchTab = featured;

            const matchCat = catFilter === 'all' || category.includes(catFilter);
            const matchKey = keyword === '' || haystack.includes(keyword);

            if (matchTab && matchCat && matchKey) {
                card.style.display = 'block';
                shown++;
            } else {
                card.style.display = 'none';
            }
        });

        const emptyEl = document.getElementById('reviewEmptyFilterState');
        if (emptyEl) {
            emptyEl.style.display = (shown === 0 && cards.length > 0) ? 'block' : 'none';
        }
    }

    function fillQuickReply(btnEl, text) {
        const form = btnEl.closest('form');
        const input = form ? form.querySelector('input[name="kasir_reply"]') : null;
        if (input) {
            input.value = text;
            input.focus();
        }
    }
</script>
@endsection
