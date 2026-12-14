<div id="historyReviewModal" class="hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="historyReviewModalTitle">
    <div class="bg-white rounded-3xl max-w-md w-full border border-slate-200 shadow-2xl overflow-hidden">
        <div class="carbon-banner p-5 text-white flex items-center justify-between gap-3">
            <div>
                <span class="text-xs font-mono font-black uppercase tracking-widest text-amber-400">VIP FEEDBACK</span>
                <h3 id="historyReviewModalTitle" class="text-lg font-black mt-0.5">Nilai Layanan Bengkel</h3>
            </div>
            <button type="button" onclick="closeHistoryReviewModal()" aria-label="Tutup modal penilaian" class="min-h-[44px] min-w-[44px] rounded-xl bg-white/15 hover:bg-white/25 text-white text-lg font-bold flex items-center justify-center cursor-pointer transition-colors">✕</button>
        </div>

        <form id="historyReviewForm" method="POST" action="#" class="p-5 sm:p-6 space-y-5">
            @csrf
            <div>
                <label class="block text-base font-extrabold text-slate-900 mb-2">Seberapa puas Anda dengan hasil pengerjaan?</label>
                <div class="flex items-center justify-center gap-2 py-2" id="historyStarContainer">
                    @for($star = 1; $star <= 5; $star++)
                        <button type="button" onclick="selectHistoryStar({{ $star }})" data-star="{{ $star }}" aria-label="Beri {{ $star }} bintang" class="history-star-btn min-h-[48px] min-w-[48px] text-4xl text-amber-400 transition-transform hover:scale-110 cursor-pointer flex items-center justify-center">★</button>
                    @endfor
                </div>
                <input type="hidden" name="rating" id="historyRatingInput" value="5" required>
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
                <label for="historyReviewComment" class="block text-base font-extrabold text-slate-900 mb-1.5">Ulasan Singkat</label>
                <textarea id="historyReviewComment" name="comment" rows="3" placeholder="Ceritakan pengalaman servis atau cuci kendaraan Anda di Auto Barito Garage..." class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-300 text-base font-medium text-slate-900 focus:outline-none focus:border-cyan-600 focus:ring-2 focus:ring-cyan-600/20"></textarea>
            </div>

            <button type="submit" id="historyReviewSubmitBtn" class="min-h-[48px] w-full py-3.5 rounded-xl bg-slate-900 hover:bg-cyan-700 text-white font-black text-base uppercase tracking-wider transition-colors cursor-pointer">
                Kirim Penilaian ke Bengkel
            </button>
        </form>
    </div>
</div>

<script>
    function selectHistoryStar(val) {
        const input = document.getElementById('historyRatingInput');
        if (input) input.value = val;
        document.querySelectorAll('.history-star-btn').forEach(btn => {
            const s = Number(btn.dataset.star || 0);
            btn.classList.toggle('text-amber-400', s <= val);
            btn.classList.toggle('text-slate-300', s > val);
        });
    }

    function openHistoryReviewModal(reviewUrl, label) {
        const modal = document.getElementById('historyReviewModal');
        const form = document.getElementById('historyReviewForm');
        const title = document.getElementById('historyReviewModalTitle');
        const comment = document.getElementById('historyReviewComment');
        const submitBtn = document.getElementById('historyReviewSubmitBtn');

        if (reviewUrl && form) form.action = reviewUrl;
        if (label && title) title.textContent = 'Nilai Layanan • ' + label;
        if (comment) comment.value = '';
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Kirim Penilaian ke Bengkel';
        }
        document.querySelectorAll('#historyReviewForm input[type="checkbox"]').forEach(cb => cb.checked = false);
        selectHistoryStar(5);

        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeHistoryReviewModal() {
        const modal = document.getElementById('historyReviewModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('historyReviewModal');
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    closeHistoryReviewModal();
                }
            });
        }

        const form = document.getElementById('historyReviewForm');
        if (form) {
            form.addEventListener('submit', function () {
                const btn = document.getElementById('historyReviewSubmitBtn');
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = 'Mengirim Penilaian...';
                }
            });
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeHistoryReviewModal();
        }
    });
</script>
