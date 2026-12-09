<div id="vehicleHistoryModal" class="fixed inset-0 z-50 hidden bg-slate-950/70 backdrop-blur-xs p-4 flex items-center justify-center"
     onclick="if (event.target === this) closeVehicleHistoryModal()">
    <div class="bg-white w-full max-w-2xl rounded-2xl border border-amber-300 shadow-2xl overflow-hidden">
        <div class="px-5 py-4 bg-gradient-to-r from-[#14100A] via-slate-950 to-slate-900 text-white flex items-center justify-between border-b border-amber-500/30">
            <div>
                <span id="vhPlateBadge" class="px-2.5 py-0.5 rounded bg-amber-400 text-slate-950 font-mono text-[10px] font-black tracking-wider">PLAT NOMOR</span>
                <h3 id="vhTitle" class="font-hud text-lg font-bold text-white mt-1">Riwayat Servis Kendaraan</h3>
                <p id="vhSubtitle" class="text-[11px] text-slate-300">Memuat informasi unit...</p>
            </div>
            <button type="button" onclick="closeVehicleHistoryModal()" class="text-slate-400 hover:text-white font-mono text-sm font-bold cursor-pointer">✕</button>
        </div>

        <div id="vhBody" class="p-5 max-h-[65vh] overflow-y-auto text-xs space-y-2.5">
            <div class="text-center py-8 text-slate-500 font-bold">Mengambil data riwayat servis...</div>
        </div>
    </div>
</div>
