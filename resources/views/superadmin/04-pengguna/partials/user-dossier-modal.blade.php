<div id="userDossierModal" class="fixed inset-0 z-50 hidden bg-slate-950/70 backdrop-blur-xs p-4 flex items-center justify-center"
     onclick="if (event.target === this) closeUserDossierModal()">
    <div class="bg-white w-full max-w-2xl rounded-2xl border border-amber-300 shadow-2xl overflow-hidden">
        <div class="px-5 py-4 bg-gradient-to-r from-[#14100A] via-slate-950 to-slate-900 text-white flex items-center justify-between border-b border-amber-500/30">
            <div class="flex items-center gap-3 min-w-0">
                <div id="dosAvatar" class="w-11 h-11 rounded-xl bg-amber-400 text-slate-950 font-hud font-bold text-sm flex items-center justify-center shrink-0">
                    AB
                </div>
                <div class="min-w-0">
                    <span id="dosMemberCode" class="px-2 py-0.5 rounded bg-amber-400/20 border border-amber-400/40 text-amber-300 font-mono text-[10px] font-black">#ABG-0000</span>
                    <h3 id="dosName" class="font-hud text-lg font-bold text-white mt-1 truncate">Profil Dossier 360°</h3>
                    <p id="dosMeta" class="text-[11px] text-slate-300 truncate">Memuat intelijen akun...</p>
                </div>
            </div>
            <button type="button" onclick="closeUserDossierModal()" class="text-slate-400 hover:text-white font-mono text-sm font-bold cursor-pointer">✕</button>
        </div>

        <div id="dosBody" class="p-5 max-h-[72vh] overflow-y-auto text-xs space-y-4">
            <div class="text-center py-8 text-slate-500 font-bold">Mengambil data intelijen pengguna...</div>
        </div>
    </div>
</div>
