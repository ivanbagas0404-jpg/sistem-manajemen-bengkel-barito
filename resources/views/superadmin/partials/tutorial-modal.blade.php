<div id="saTutorialModal" onclick="if(event.target === this) closeTutorialModal()" class="fixed inset-0 z-50 hidden bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="lux-card bg-white rounded-2xl max-w-lg w-full overflow-hidden border-2 border-amber-400/70 shadow-2xl">
        <div class="bg-gradient-to-r from-[#0F0E0C] via-slate-950 to-slate-900 text-white px-6 py-4 flex items-center justify-between border-b border-amber-400/30">
            <div>
                <div class="text-[11px] font-mono font-extrabold uppercase tracking-[0.2em] text-amber-300">MISSION BRIEFING • SUPER ADMIN</div>
                <h3 class="font-hud text-lg font-bold tracking-wide mt-0.5 text-white">@yield('tutorial_title', 'Panduan Pusat Kontrol Super Admin')</h3>
            </div>
            <button type="button" onclick="closeTutorialModal()" class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-sm font-bold transition cursor-pointer">✕</button>
        </div>
        <div class="p-6 text-xs sm:text-sm text-slate-700 space-y-3 leading-relaxed">
            @yield('tutorial_body')
        </div>
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end">
            <button type="button" onclick="closeTutorialModal()"
                    class="min-h-[40px] px-5 py-2 rounded-xl bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-orange-500 text-slate-950 text-xs font-black shadow-xs transition cursor-pointer">
                Mengerti & Tutup
            </button>
        </div>
    </div>
</div>

<script>
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const modal = document.getElementById('saTutorialModal');
            if (modal && !modal.classList.contains('hidden') && typeof closeTutorialModal === 'function') {
                closeTutorialModal();
            }
        }
    });
</script>
