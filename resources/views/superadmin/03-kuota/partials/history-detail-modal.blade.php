<div id="historyDetailModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-4xl w-full border border-slate-200 shadow-2xl overflow-hidden my-auto">
        <div class="bg-slate-900 text-white p-5 flex items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span id="modalArchiveBadge" class="px-2.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-mono text-[10px] font-extrabold uppercase">REKAP HARIAN</span>
                    <span id="modalPolicyBadge" class="px-2.5 py-0.5 rounded bg-white/10 text-amber-300 font-mono text-[10px] font-extrabold uppercase">STANDAR GLOBAL</span>
                </div>
                <h3 id="modalDateTitle" class="font-hud text-xl font-bold mt-1.5">Rincian Operasional</h3>
                <p id="modalDateNote" class="text-xs text-slate-300 mt-0.5">-</p>
            </div>
            <button type="button" onclick="closeHistoryModal()" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-rose-600 text-white font-black flex items-center justify-center cursor-pointer transition">✕</button>
        </div>

        <div class="p-5 space-y-4 max-h-[78vh] overflow-y-auto">
            <div class="p-4 rounded-xl border bg-slate-50 border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="font-mono text-[10px] font-extrabold uppercase text-slate-500">EVALUASI KONDISI BENGKEL:</span>
                    <h4 id="modalConditionTitle" class="text-sm font-extrabold text-slate-900 mt-0.5">-</h4>
                    <p id="modalConditionDesc" class="text-xs text-slate-600 mt-0.5">-</p>
                </div>
                <div class="text-right font-mono">
                    <span class="block text-[10px] text-slate-400">UTILISASI PIT</span>
                    <span id="modalUtilPit" class="text-lg font-black text-slate-900">0%</span>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 font-mono">
                <div class="p-3 rounded-xl bg-blue-50 border border-blue-200">
                    <span class="block text-[9px] font-extrabold text-blue-700">SERVIS (PIT)</span>
                    <span id="modalServisStat" class="block text-sm font-black text-slate-900 mt-1">0 / 0</span>
                </div>
                <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200">
                    <span class="block text-[9px] font-extrabold text-indigo-700">KOMBO</span>
                    <span id="modalKomboStat" class="block text-sm font-black text-slate-900 mt-1">0 / 0</span>
                </div>
                <div class="p-3 rounded-xl bg-teal-50 border border-teal-200">
                    <span class="block text-[9px] font-extrabold text-teal-700">CUCI (UNLIMITED)</span>
                    <span id="modalCuciStat" class="block text-sm font-black text-teal-800 mt-1">0 Unit</span>
                </div>
                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200">
                    <span class="block text-[9px] font-extrabold text-amber-800">OMZET LUNAS</span>
                    <span id="modalRevenueStat" class="block text-sm font-black text-slate-900 mt-1">Rp 0</span>
                </div>
            </div>

            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 font-mono text-[9px] font-black uppercase text-slate-500">
                            <th class="py-2.5 px-3">Jam / Kode</th>
                            <th class="py-2.5 px-3">Plat & Kendaraan</th>
                            <th class="py-2.5 px-3">Layanan</th>
                            <th class="py-2.5 px-3">Sumber</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody id="modalUnitsTableBody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
