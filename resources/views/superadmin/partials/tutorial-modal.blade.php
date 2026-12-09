<div id="saTutorialModal" class="fixed inset-0 z-50 hidden bg-slate-900/45 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="lux-card bg-white rounded-2xl max-w-lg w-full overflow-hidden border border-slate-200 shadow-2xl">
        <div class="bg-gradient-to-r from-blue-700 via-indigo-700 to-blue-800 text-white px-6 py-4 flex items-center justify-between">
            <div>
                <div class="text-[10px] font-mono font-extrabold uppercase tracking-[0.2em] text-amber-300">MISSION BRIEFING • SUPER ADMIN</div>
                <h3 class="font-hud text-lg font-bold tracking-wide mt-0.5 text-white">@yield('tutorial_title', 'Panduan Pusat Kontrol Super Admin')</h3>
            </div>
            <button type="button" onclick="closeTutorialModal()" class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-sm font-bold transition">✕</button>
        </div>
        <div class="p-6 text-xs text-slate-700 space-y-3 leading-relaxed">
            @yield('tutorial_body')
        </div>
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end">
            <button type="button" onclick="closeTutorialModal()"
                    class="px-5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-extrabold shadow-xs transition">
                Mengerti & Tutup
            </button>
        </div>
    </div>
</div>
