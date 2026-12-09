<div id="auditDiffModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[90vh] overflow-hidden shadow-2xl border border-slate-200 flex flex-col">
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
            <div>
                <div class="text-[10px] font-mono font-extrabold text-amber-400 uppercase tracking-widest">FORENSIC STATE DIFF INSPECTOR</div>
                <h3 id="admTitle" class="font-hud text-xl font-bold tracking-wide">Memuat Jejak Audit...</h3>
            </div>
            <button type="button" onclick="closeAuditDiffModal()" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white font-black cursor-pointer">✕</button>
        </div>

        <div id="admBody" class="p-6 overflow-y-auto space-y-5 text-xs">
            <div class="text-center py-8 text-slate-500 font-bold">Mengambil data forensik dari server...</div>
        </div>
    </div>
</div>
