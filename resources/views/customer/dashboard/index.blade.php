@extends('layouts.customer')

@section('title', 'Dashboard Pelanggan - Auto Barito Garage')

@push('styles')
<style>
    .showroom-carbon {
        background-color: #060913;
        background-image:
            radial-gradient(circle at 86% 18%, rgba(6, 182, 212, 0.22), transparent 44%),
            radial-gradient(circle at 12% 88%, rgba(245, 158, 11, 0.14), transparent 46%),
            linear-gradient(rgba(255, 255, 255, 0.025) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.025) 1px, transparent 1px);
        background-size: 100% 100%, 100% 100%, 24px 24px, 24px 24px;
    }
    .luxury-gold-line {
        background: linear-gradient(90deg, #06b6d4 0%, #f59e0b 50%, #10b981 100%);
    }
    .hud-chamfer {
        clip-path: polygon(10px 0, 100% 0, 100% calc(100% - 10px), calc(100% - 10px) 100%, 0 100%, 0 10px);
    }
    .auto-plate {
        background: linear-gradient(180deg, #1e293b 0%, #090d16 100%);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.22), 0 4px 12px rgba(2, 6, 23, 0.25);
    }
    .showroom-card {
        transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    }
    .showroom-card:hover {
        transform: translateY(-2px);
    }
    .touch-target-accessible {
        min-height: 48px;
        min-width: 48px;
    }
    @keyframes calmBreath {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.45; transform: scale(0.92); }
    }
    .status-beacon {
        animation: calmBreath 2.6s ease-in-out infinite;
    }
    @keyframes waSlideUp {
        from { opacity: 0; transform: translateY(18px) scale(0.97); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .wa-live-bubble {
        animation: waSlideUp 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }
    @media (prefers-reduced-motion: reduce) {
        .status-beacon, .wa-live-bubble, .showroom-card {
            animation: none !important;
            transition: none !important;
        }
    }
    .cust-scroll::-webkit-scrollbar {
        width: 5px;
    }
    .cust-scroll::-webkit-scrollbar-thumb {
        background: rgba(148, 163, 184, 0.45);
        border-radius: 9999px;
    }
</style>
@endpush

@php
    $quotaToday        = $todayQuota ?? \App\Services\DailyQuotaService::getQuotaForDate(now('Asia/Jakarta')->toDateString());
    $workshopStatus    = $workshopStatus ?? \App\Http\Controllers\SuperAdmin\MonitoringController::evaluateOperatingStatus();
    $unratedTicket     = $unratedBooking ?? null;
    $quickReviewAction = $unratedTicket ? route('customer.booking.review', ['kode' => $unratedTicket->booking_code]) : '#';
@endphp

@section('content')
    <div class="max-w-6xl mx-auto space-y-6 pb-10 text-base">

        <div class="showroom-carbon rounded-2xl border border-slate-800/90 overflow-hidden shadow-lg" role="status" aria-live="polite">
            <div class="h-0.5 w-full luxury-gold-line"></div>
            <div class="px-4 py-3.5 flex flex-wrap items-center justify-between gap-3 text-sm">
                <div class="flex items-center gap-3">
                    <span class="w-3 h-3 rounded-full bg-emerald-400 status-beacon shrink-0"></span>
                    <span class="font-extrabold uppercase tracking-wider text-emerald-300">AUTO BARITO VIP TELEMETRY</span>
                    <span class="hidden md:inline text-slate-200">• Terhubung Langsung dengan Meja Kasir & Pit Mekanik</span>
                </div>
                <span id="customerSyncHeartbeatLabel" class="font-mono text-xs sm:text-sm font-bold text-cyan-300">
                    ● SINKRONISASI AKTIF
                </span>
            </div>
        </div>

        <div id="customerJustCompletedBanner" class="hidden showroom-carbon rounded-3xl p-5 sm:p-6 border border-emerald-500/60 text-white shadow-2xl" role="region" aria-label="Notifikasi Pembayaran Lunas">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 border border-emerald-400/50 text-emerald-300 flex items-center justify-center font-black text-2xl shrink-0">
                        ✓
                    </div>
                    <div>
                        <span class="inline-block px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 font-mono text-xs font-black uppercase tracking-wider mb-1.5">
                            PEMBAYARAN LUNAS TERVERIFIKASI
                        </span>
                        <h3 id="justCompletedTitle" class="text-lg sm:text-xl font-black text-white leading-snug">
                            Transaksi Kendaraan Anda Telah Selesai!
                        </h3>
                        <p class="text-sm sm:text-base text-slate-200 mt-1 leading-relaxed">
                            Nota digital resmi telah diterbitkan. Anda dapat melihat rincian transaksi atau memberikan penilaian layanan mekanik.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a id="justCompletedStrukLink" href="#" class="touch-target-accessible inline-flex items-center justify-center px-5 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-sm uppercase tracking-wider shadow-lg transition-colors">
                        Lihat Struk Digital
                    </a>
                    <button type="button" id="justCompletedRateBtn" data-action="open-review" data-review-url="" data-review-label="" class="hidden touch-target-accessible inline-flex items-center justify-center px-5 py-3 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-sm uppercase tracking-wider shadow-lg transition-colors cursor-pointer">
                        ★ Beri Rating
                    </button>
                </div>
            </div>
        </div>

        @include('customer.dashboard.partials.welcome-header')

        <x-daily-quota-banner />

        @include('customer.dashboard.partials.onboarding-steps')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">
            @include('customer.dashboard.partials.card-garasi')
            @include('customer.dashboard.partials.card-layanan')
            @include('customer.dashboard.partials.card-riwayat')
        </div>

        <div id="customerActiveBookingWrapper">
            @include('customer.dashboard.partials.active-booking')
        </div>

        @include('customer.dashboard.partials.help-banner')

    </div>

    <div id="customerFloatingPartStack" class="fixed bottom-4 right-4 sm:bottom-5 sm:right-5 z-50 w-[92vw] max-w-md max-h-[78vh] overflow-y-auto cust-scroll space-y-3 pointer-events-none pr-0.5" aria-live="assertive"></div>

    <div id="quickReviewModal" class="hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="quickReviewModalTitle">
        <div class="bg-white rounded-3xl max-w-md w-full border border-slate-200 shadow-2xl overflow-hidden">
            <div class="showroom-carbon p-5 text-white flex items-center justify-between gap-3">
                <div>
                    <span class="text-xs font-mono font-black uppercase tracking-widest text-amber-400">VIP FEEDBACK</span>
                    <h3 id="quickReviewModalTitle" class="text-lg font-black mt-0.5">Nilai Layanan Bengkel</h3>
                </div>
                <button type="button" data-action="close-review" aria-label="Tutup modal penilaian" class="touch-target-accessible rounded-xl bg-white/15 hover:bg-white/25 text-white text-lg font-bold flex items-center justify-center cursor-pointer">✕</button>
            </div>
            <form id="quickReviewForm" method="POST" action="{{ $quickReviewAction }}" class="p-5 sm:p-6 space-y-5">
                @csrf
                <div>
                    <label class="block text-base font-extrabold text-slate-900 mb-2">Seberapa puas Anda dengan hasil pengerjaan?</label>
                    <div class="flex items-center justify-center gap-2 py-2" id="quickStarContainer">
                        @for($star = 1; $star <= 5; $star++)
                            <button type="button" data-action="select-star" data-star="{{ $star }}" aria-label="Beri {{ $star }} bintang" class="quick-star-btn touch-target-accessible text-4xl text-amber-400 transition-transform hover:scale-110 cursor-pointer flex items-center justify-center">★</button>
                        @endfor
                    </div>
                    <input type="hidden" name="rating" id="quickRatingInput" value="5" required>
                </div>

                <div>
                    <label class="block text-base font-extrabold text-slate-900 mb-2">Poin Unggulan (Opsional)</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach(['Mekanik Rapi & Teliti', 'Estimasi Transparan', 'Pengerjaan Cepat', 'Hasil Cuci Bersih', 'Pelayanan Ramah'] as $tag)
                            <label class="cursor-pointer">
                                <input type="checkbox" name="service_tags[]" value="{{ $tag }}" class="peer hidden">
                                <span class="inline-flex items-center min-h-[42px] px-4 py-2 rounded-full text-sm font-bold bg-slate-100 text-slate-800 border border-slate-200 peer-checked:bg-cyan-700 peer-checked:text-white peer-checked:border-cyan-700 transition-colors">
                                    {{ $tag }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="quickReviewComment" class="block text-base font-extrabold text-slate-900 mb-1.5">Ulasan Singkat</label>
                    <textarea id="quickReviewComment" name="comment" rows="3" placeholder="Ceritakan pengalaman servis atau cuci kendaraan Anda di Auto Barito Garage..." class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-300 text-base font-medium text-slate-900 focus:outline-none focus:border-cyan-600 focus:ring-2 focus:ring-cyan-600/20"></textarea>
                </div>

                <button type="submit" id="quickReviewSubmitBtn" class="touch-target-accessible w-full py-3.5 rounded-xl bg-slate-900 hover:bg-cyan-700 text-white font-black text-base uppercase tracking-wider transition-colors cursor-pointer">
                    Kirim Penilaian ke Bengkel
                </button>
            </form>
        </div>
    </div>

    <div id="customerInstantToast" class="hidden fixed top-5 right-5 z-50 bg-slate-950 text-white border-2 border-emerald-400/70 px-5 py-4 rounded-2xl shadow-2xl items-center gap-3.5 max-w-md" role="alert" aria-live="polite">
        <span class="w-10 h-10 rounded-xl bg-emerald-400 text-slate-950 flex items-center justify-center font-black text-base shrink-0">✓</span>
        <p id="customerInstantToastMsg" class="text-sm sm:text-base font-bold text-slate-100 leading-relaxed"></p>
    </div>
@endsection

@push('scripts')
<script>
    const CUSTOMER_SYNC_URL       = @json(route('customer.dashboard.sync'));
    const CUSTOMER_STATUS_URL     = @json(route('workshop.status.live'));
    const CUSTOMER_CSRF           = @json(csrf_token());
    const CUSTOMER_TODAY_QUOTA    = @json($quotaToday);
    let CUSTOMER_WORKSHOP_STATUS  = @json($workshopStatus);
    const ORIGINAL_CUSTOMER_TITLE = document.title;

    let lastCustomerSignature = null;
    let lastCustomerEtag = null;
    let knownPendingItemIds = new Set();
    let isSubmittingCustomerDecision = false;
    let sharedAudioCtx = null;
    window.isCustomerUploadingProof = false;

    function playCustomerChime() {
        try {
            if (navigator.vibrate) {
                navigator.vibrate([120, 60, 120]);
            }
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;

            if (!sharedAudioCtx) {
                sharedAudioCtx = new AudioCtx();
            }
            if (sharedAudioCtx.state === 'suspended') {
                sharedAudioCtx.resume();
            }

            const now = sharedAudioCtx.currentTime;
            const osc = sharedAudioCtx.createOscillator();
            const gain = sharedAudioCtx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(660, now);
            osc.frequency.exponentialRampToValueAtTime(880, now + 0.14);
            gain.gain.setValueAtTime(0.1, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.34);
            osc.connect(gain);
            gain.connect(sharedAudioCtx.destination);
            osc.start(now);
            osc.stop(now + 0.35);
        } catch (e) {}
    }

    function showCustomerToast(msg, isError = false) {
        const toast = document.getElementById('customerInstantToast');
        const msgEl = document.getElementById('customerInstantToastMsg');
        if (!toast || !msgEl) return;
        msgEl.textContent = msg;
        toast.classList.toggle('border-rose-400/80', isError);
        toast.classList.toggle('border-emerald-400/70', !isError);
        toast.classList.remove('hidden');
        toast.classList.add('flex');
        clearTimeout(window.__custToastTimer);
        window.__custToastTimer = setTimeout(() => {
            toast.classList.add('hidden');
            toast.classList.remove('flex');
        }, 5500);
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatRupiahJs(num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    }

    function selectQuickStar(val) {
        const input = document.getElementById('quickRatingInput');
        if (input) input.value = val;
        document.querySelectorAll('.quick-star-btn').forEach(btn => {
            const s = Number(btn.dataset.star || 0);
            btn.classList.toggle('text-amber-400', s <= val);
            btn.classList.toggle('text-slate-300', s > val);
        });
    }

    function openQuickReviewModal(reviewUrl = null, label = null) {
        const modal = document.getElementById('quickReviewModal');
        const form = document.getElementById('quickReviewForm');
        const title = document.getElementById('quickReviewModalTitle');
        if (reviewUrl && form) form.action = reviewUrl;
        if (label && title) title.textContent = 'Nilai Layanan • ' + label;
        selectQuickStar(5);
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeQuickReviewModal() {
        const modal = document.getElementById('quickReviewModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    function renderJustCompletedBanner(payload) {
        const banner = document.getElementById('customerJustCompletedBanner');
        if (!banner) return;

        if (!payload) {
            banner.classList.add('hidden');
            return;
        }

        const titleEl = document.getElementById('justCompletedTitle');
        const strukEl = document.getElementById('justCompletedStrukLink');
        const rateBtn = document.getElementById('justCompletedRateBtn');

        if (titleEl) {
            titleEl.textContent = `${payload.vehicle_name} (${payload.plate}) — Tiket #${payload.booking_code} LUNAS!`;
        }
        if (strukEl && payload.struk_url) {
            strukEl.href = payload.struk_url;
        }
        if (rateBtn) {
            if (!payload.is_rated && payload.review_url) {
                rateBtn.classList.remove('hidden');
                rateBtn.dataset.reviewUrl = payload.review_url;
                rateBtn.dataset.reviewLabel = `${payload.plate} (#${payload.booking_code})`;
            } else {
                rateBtn.classList.add('hidden');
            }
        }
        banner.classList.remove('hidden');
    }

    function renderFloatingPartAlerts(alerts) {
        const stack = document.getElementById('customerFloatingPartStack');
        if (!stack) return;

        if (!alerts || alerts.length === 0) {
            stack.innerHTML = '';
            knownPendingItemIds.clear();
            document.title = ORIGINAL_CUSTOMER_TITLE;
            return;
        }

        document.title = `(${alerts.length}) Konfirmasi Mekanik - Auto Barito`;

        let hasBrandNewItem = false;
        alerts.forEach(a => {
            if (!knownPendingItemIds.has(a.item_id)) {
                hasBrandNewItem = true;
                knownPendingItemIds.add(a.item_id);
            }
        });

        if (hasBrandNewItem) {
            playCustomerChime();
        }

        const uniqueCodes = [...new Set(alerts.map(a => a.booking_code))];
        const totalBatchPrice = alerts.reduce((sum, a) => sum + Number(a.price || 0), 0);
        const batchHeaderHtml = (alerts.length > 1 && uniqueCodes.length === 1) ? `
            <div class="wa-live-bubble pointer-events-auto rounded-2xl bg-slate-950/95 text-white border-2 border-amber-400/80 px-4 py-3.5 shadow-2xl flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-black uppercase tracking-wider text-amber-300">
                        ⚡ ${alerts.length} Temuan Mekanik (${escapeHtml(alerts[0].plate)})
                    </p>
                    <p class="text-sm text-slate-100 mt-0.5">
                        Total tambahan: <strong class="font-mono text-emerald-400">${formatRupiahJs(totalBatchPrice)}</strong>
                    </p>
                </div>
                <button type="button"
                        data-action="part-decision"
                        data-url="${escapeHtml(alerts[0].action_url)}"
                        data-item-id="all"
                        data-decision="approve"
                        class="touch-target-accessible px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs sm:text-sm font-black uppercase tracking-wider shadow-lg transition-colors cursor-pointer shrink-0">
                    ✓ Setujui Semua
                </button>
            </div>
        ` : '';

        stack.innerHTML = batchHeaderHtml + alerts.map(a => `
            <div class="wa-live-bubble pointer-events-auto rounded-3xl bg-[#0B141A] text-white border-2 ${a.is_urgent ? 'border-rose-500 shadow-[0_12px_40px_rgba(244,63,94,0.35)]' : 'border-emerald-500 shadow-[0_12px_40px_rgba(16,185,129,0.28)]'} overflow-hidden">
                <div class="px-4 py-3 ${a.is_urgent ? 'bg-rose-950/95 border-b border-rose-500/40' : 'bg-[#1F2C34] border-b border-emerald-500/25'} flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full ${a.is_urgent ? 'bg-rose-400' : 'bg-emerald-400'} status-beacon"></span>
                        <span class="text-xs sm:text-sm font-black uppercase tracking-wider ${a.is_urgent ? 'text-rose-200' : 'text-emerald-300'}">
                            KONFIRMASI MEKANIK
                        </span>
                    </div>
                    <span class="px-2.5 py-1 rounded bg-black/60 font-mono text-xs sm:text-sm font-black text-amber-300">
                        ${escapeHtml(a.plate)}
                    </span>
                </div>

                <div class="p-4 space-y-3.5">
                    <div class="p-3.5 rounded-2xl bg-[#1F2C34]/95 border border-white/10 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-1 rounded text-xs font-black uppercase ${a.is_urgent ? 'bg-rose-600 text-white' : 'bg-amber-400 text-slate-950'}">
                                ${a.is_urgent ? 'DARURAT (WAJIB CEK)' : 'OPSIONAL'}
                            </span>
                            <span class="font-mono text-base sm:text-lg font-black text-emerald-400">
                                ${escapeHtml(a.price_fmt)}
                            </span>
                        </div>
                        <p class="text-base font-extrabold text-white leading-snug">
                            ${escapeHtml(a.item_name)}
                        </p>
                        ${a.note ? `<p class="text-sm text-slate-200 italic">"${escapeHtml(a.note)}"</p>` : ''}
                        <p class="text-xs sm:text-sm text-slate-300 pt-0.5">
                            Unit: <strong class="text-white">${escapeHtml(a.vehicle_name)}</strong> • Tiket ${escapeHtml(a.booking_code)}
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button"
                                data-action="part-decision"
                                data-url="${escapeHtml(a.action_url)}"
                                data-item-id="${escapeHtml(a.item_id)}"
                                data-decision="approve"
                                class="touch-target-accessible py-3 px-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs sm:text-sm font-black uppercase tracking-wider shadow-lg transition-colors cursor-pointer">
                            ✓ Setuju Ganti
                        </button>
                        <button type="button"
                                data-action="part-decision"
                                data-url="${escapeHtml(a.action_url)}"
                                data-item-id="${escapeHtml(a.item_id)}"
                                data-decision="reject"
                                class="touch-target-accessible py-3 px-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-100 border border-slate-500 text-xs sm:text-sm font-black uppercase tracking-wider transition-colors cursor-pointer">
                            ⏳ Pakai Dulu
                        </button>
                    </div>
                </div>
            </div>
        `).join('');
    }

    async function submitCustomerPartDecision(actionUrl, itemId, decision, btnEl) {
        if (isSubmittingCustomerDecision || !actionUrl) return;
        isSubmittingCustomerDecision = true;
        const originalText = btnEl ? btnEl.textContent : '';
        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = 'Mengirim...';
        }

        try {
            const formData = new FormData();
            formData.append('_token', CUSTOMER_CSRF);
            formData.append('item_id', itemId);
            formData.append('decision', decision);

            const res = await fetch(actionUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            if (!res.ok) {
                throw new Error('HTTP ' + res.status);
            }

            const data = await res.json();
            if (data && data.message) {
                showCustomerToast(data.message);
            }
            if (itemId === 'all') {
                knownPendingItemIds.clear();
            } else {
                knownPendingItemIds.delete(Number(itemId));
                knownPendingItemIds.delete(String(itemId));
            }
            lastCustomerEtag = null;
            await pollCustomerDashboardSync(true);
        } catch (err) {
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.textContent = originalText;
            }
            showCustomerToast('Gagal mengirim keputusan. Periksa koneksi internet Anda lalu coba lagi.', true);
        } finally {
            isSubmittingCustomerDecision = false;
        }
    }

    async function refreshActiveBookingSectionSilently() {
        if (window.isCustomerUploadingProof) return;
        try {
            const res = await fetch(window.location.href, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-Partial-Target': 'active-booking'
                }
            });
            if (!res.ok) return;
            const partialHtml = await res.text();
            const trimmed = partialHtml.trim();

            // Cegah injeksi dokumen HTML penuh ke dalam wrapper partial
            if (!trimmed || /^\s*<!doctype/i.test(trimmed) || /^\s*<html/i.test(trimmed)) {
                return;
            }

            const current = document.getElementById('customerActiveBookingWrapper');
            if (current) {
                current.innerHTML = trimmed;
                if (typeof refreshBookingCountdowns === 'function') {
                    refreshBookingCountdowns();
                }
            }
        } catch (e) {}
    }

    async function pollWorkshopLiveStatus() {
        if (document.visibilityState !== 'visible') return;
        try {
            const res = await fetch(CUSTOMER_STATUS_URL, {
                headers: { 'Accept': 'application/json' }
            });
            if (res.ok) {
                CUSTOMER_WORKSHOP_STATUS = await res.json();
                updateCustomerWibTelemetry();
            }
        } catch (e) {}
    }

    async function pollCustomerDashboardSync(forceDomRefresh = false) {
        if (!forceDomRefresh && document.visibilityState !== 'visible') return;
        try {
            const headers = {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            };
            if (lastCustomerEtag && !forceDomRefresh) {
                headers['If-None-Match'] = lastCustomerEtag;
            }

            const res = await fetch(CUSTOMER_SYNC_URL, { headers });

            if (res.status === 304) {
                return;
            }
            if (!res.ok) return;

            const newEtag = res.headers.get('ETag');
            if (newEtag) {
                lastCustomerEtag = newEtag;
            }

            const data = await res.json();
            const alerts = data.pending_alerts || [];
            renderFloatingPartAlerts(alerts);
            renderJustCompletedBanner(data.just_completed || null);

            if (lastCustomerSignature !== null && data.signature !== lastCustomerSignature) {
                if (alerts.length === 0) {
                    playCustomerChime();
                    showCustomerToast(data.status_message || 'Status pengerjaan atau tagihan kendaraan Anda baru saja diperbarui oleh Kasir!');
                }
                await refreshActiveBookingSectionSilently();
            } else if (forceDomRefresh) {
                await refreshActiveBookingSectionSilently();
            }
            lastCustomerSignature = data.signature;
        } catch (e) {}
    }

    function updateCustomerWibTelemetry() {
        const now = new Date();

        const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Jakarta',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false
        }).formatToParts(now);

        const hh = parts.find(p => p.type === 'hour')?.value || '00';
        const mm = parts.find(p => p.type === 'minute')?.value || '00';
        const ss = parts.find(p => p.type === 'second')?.value || '00';

        const clockEl = document.getElementById('customerLiveWibClock');
        if (clockEl) clockEl.textContent = `${hh}:${mm}:${ss}`;

        const dateEl = document.getElementById('customerLiveWibDate');
        if (dateEl) {
            dateEl.textContent = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                weekday: 'long',
                day: '2-digit',
                month: 'long',
                year: 'numeric'
            }).format(now);
        }

        const ws        = CUSTOMER_WORKSHOP_STATUS || {};
        const curHm     = `${hh}:${mm}`;
        const jamBuka   = ws.jam_buka || '08:00';
        const jamTutup  = ws.jam_tutup || '17:00';
        const mode      = ws.mode || 'auto';
        const quotaOpen = !(CUSTOMER_TODAY_QUOTA && (CUSTOMER_TODAY_QUOTA.is_open === false || CUSTOMER_TODAY_QUOTA.status === 'closed'));

        let isOpen = false;
        if (mode === 'force_open') {
            isOpen = true;
        } else if (mode === 'force_closed') {
            isOpen = false;
        } else if (typeof ws.is_open === 'boolean') {
            const withinHours = jamBuka <= jamTutup
                ? (curHm >= jamBuka && curHm < jamTutup)
                : (curHm >= jamBuka || curHm < jamTutup);
            isOpen = quotaOpen && withinHours;
        }

        const badgeEl = document.getElementById('customerPitStatusBadge');
        const dotEl   = document.getElementById('customerPitStatusDot');
        const labelEl = document.getElementById('customerPitStatusLabel');

        if (badgeEl && dotEl && labelEl) {
            if (isOpen) {
                badgeEl.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full font-mono text-xs sm:text-sm font-black uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-400/40';
                dotEl.className   = 'w-2.5 h-2.5 rounded-full bg-emerald-400 status-beacon';
                labelEl.textContent = ws.is_break_now ? 'JEDA ISTIRAHAT' : 'PIT OPERASIONAL';
            } else {
                badgeEl.className = 'inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full font-mono text-xs sm:text-sm font-black uppercase bg-rose-500/20 text-rose-300 border border-rose-400/40';
                dotEl.className   = 'w-2.5 h-2.5 rounded-full bg-rose-400';
                labelEl.textContent = ws.status_label || 'BENGKEL TUTUP';
            }
        }
    }

    function openPortalGuideModal() {
        const modal = document.getElementById('portalGuideModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closePortalGuideModal() {
        const modal = document.getElementById('portalGuideModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    document.addEventListener('click', function (e) {
        const partBtn = e.target.closest('[data-action="part-decision"]');
        if (partBtn) {
            submitCustomerPartDecision(
                partBtn.dataset.url,
                partBtn.dataset.itemId,
                partBtn.dataset.decision,
                partBtn
            );
            return;
        }

        const reviewBtn = e.target.closest('[data-action="open-review"]');
        if (reviewBtn) {
            openQuickReviewModal(reviewBtn.dataset.reviewUrl, reviewBtn.dataset.reviewLabel);
            return;
        }

        const closeReviewBtn = e.target.closest('[data-action="close-review"]');
        if (closeReviewBtn) {
            closeQuickReviewModal();
            return;
        }

        const starBtn = e.target.closest('[data-action="select-star"]');
        if (starBtn) {
            selectQuickStar(Number(starBtn.dataset.star || 5));
            return;
        }

        const modal = document.getElementById('quickReviewModal');
        if (modal && e.target === modal) {
            closeQuickReviewModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeQuickReviewModal();
            closePortalGuideModal();
        }
    });

    document.addEventListener('visibilitychange', function () {
        const hbLabel = document.getElementById('customerSyncHeartbeatLabel');
        if (document.visibilityState === 'visible') {
            if (hbLabel) hbLabel.textContent = '● SINKRONISASI AKTIF';
            pollCustomerDashboardSync();
            pollWorkshopLiveStatus();
        } else if (hbLabel) {
            hbLabel.textContent = '⏸ MODE HEMAT DAYA (TAB LATAR)';
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        updateCustomerWibTelemetry();
        setInterval(updateCustomerWibTelemetry, 1000);

        const reviewForm = document.getElementById('quickReviewForm');
        if (reviewForm) {
            reviewForm.addEventListener('submit', function () {
                const submitBtn = document.getElementById('quickReviewSubmitBtn');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Mengirim Penilaian...';
                }
            });
        }

        pollCustomerDashboardSync();
        setInterval(() => {
            if (!isSubmittingCustomerDecision && !window.isCustomerUploadingProof) {
                pollCustomerDashboardSync();
            }
        }, 5000);

        setInterval(pollWorkshopLiveStatus, 25000);
    });
</script>
@endpush
