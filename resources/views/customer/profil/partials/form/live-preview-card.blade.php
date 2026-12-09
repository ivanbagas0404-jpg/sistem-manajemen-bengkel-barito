<div class="lg:col-span-4 lg:sticky lg:top-24 space-y-4">
    <div class="carbon-bg text-white shadow-2xl border border-slate-800 overflow-hidden hud-cut">
        {{-- Top Paint Finish Accent Strip --}}
        <div id="previewPaintBar" class="h-2 w-full bg-gradient-to-r from-cyan-400 via-blue-600 to-orange-500 transition-all duration-300"></div>

        <div class="p-6 space-y-5">
            {{-- Header Card --}}
            <div class="flex items-center justify-between border-b border-white/10 pb-3">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-cyan-400 animate-ping"></span>
                    <span class="font-mono text-[10px] font-bold uppercase tracking-widest text-cyan-400">
                        LIVE_UNIT_TELEMETRY
                    </span>
                </div>
                <span class="font-mono text-[10px] text-slate-400">GARAGE_BAY</span>
            </div>

            {{-- Visual Plat Nomor Gaya Otomotif --}}
            <div class="p-4 bg-slate-950 border-2 border-slate-700 text-center relative">
                <span class="block font-mono text-[8px] tracking-[0.35em] text-slate-500 uppercase mb-1">
                    AUTO BARITO • LICENSE PLATE
                </span>
                <span id="previewPlate" class="font-mono text-2xl font-black tracking-widest text-white block">
                    AB 0000 XX
                </span>
                <div class="h-0.5 w-28 mx-auto bg-gradient-to-r from-cyan-400 to-orange-500 mt-2"></div>
            </div>

            {{-- Identitas Model & Paint Swatch Dot --}}
            <div class="space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span id="previewClassBadge" class="px-2.5 py-0.5 bg-cyan-500/15 border border-cyan-400/30 font-mono text-[10px] font-bold uppercase text-cyan-300">
                        MENUNGGU PILIH RODA
                    </span>
                    <span id="previewBodyBadge" class="font-mono text-[11px] font-bold text-amber-400">
                        -
                    </span>
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <span id="previewPaintDot"
                          class="w-5 h-5 rounded-full border-2 border-white/50 shrink-0 shadow-md transition-all"
                          style="background: #334155;"></span>
                    <h3 id="previewName" class="text-lg font-black italic uppercase tracking-tight text-white leading-snug">
                        Pilih Merek & Model
                    </h3>
                </div>
            </div>

            {{-- Grid Spesifikasi --}}
            <div class="grid grid-cols-3 gap-2 pt-3 border-t border-white/10 text-center">
                <div class="p-2.5 bg-white/5 border border-white/5">
                    <span class="block font-mono text-[9px] text-slate-400">BRAND</span>
                    <span id="previewBrand" class="text-xs font-extrabold text-white truncate block mt-0.5">-</span>
                </div>
                <div class="p-2.5 bg-white/5 border border-white/5">
                    <span class="block font-mono text-[9px] text-slate-400">YEAR</span>
                    <span id="previewYear" class="font-mono text-xs font-extrabold text-white block mt-0.5">-</span>
                </div>
                <div class="p-2.5 bg-white/5 border border-white/5">
                    <span class="block font-mono text-[9px] text-slate-400">COLOR</span>
                    <span id="previewColor" class="text-xs font-extrabold text-white truncate block mt-0.5">-</span>
                </div>
            </div>

            {{-- Checklist Kelengkapan Data --}}
            <div class="pt-3 border-t border-white/10 space-y-2">
                <span class="font-mono text-[9px] font-bold uppercase tracking-widest text-slate-400 block">
                    SYSTEM_READINESS_CHECK
                </span>

                <div id="chkPlate" class="flex items-center justify-between text-[11px] text-slate-300">
                    <span>1. Nomor Polisi / Plat</span>
                    <span class="font-mono text-[9px] font-bold px-1.5 py-0.5 bg-white/5 text-slate-500">WAIT</span>
                </div>

                <div id="chkModel" class="flex items-center justify-between text-[11px] text-slate-300">
                    <span>2. Kelas, Merek & Model</span>
                    <span class="font-mono text-[9px] font-bold px-1.5 py-0.5 bg-white/5 text-slate-500">WAIT</span>
                </div>

                <div id="chkSpec" class="flex items-center justify-between text-[11px] text-slate-300">
                    <span>3. Tahun & Warna Cat</span>
                    <span class="font-mono text-[9px] font-bold px-1.5 py-0.5 bg-white/5 text-slate-500">WAIT</span>
                </div>
            </div>
        </div>
    </div>
</div>
