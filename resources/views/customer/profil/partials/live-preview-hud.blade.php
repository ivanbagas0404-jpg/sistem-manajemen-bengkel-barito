<div class="lg:col-span-4 lg:sticky lg:top-24">
    <div class="hud-showroom-bg rounded-3xl border border-slate-800/90 text-white shadow-2xl overflow-hidden">
        <div class="h-1.5 w-full luxury-gold-bar"></div>

        <div class="p-6 space-y-5">
            <div class="flex items-center justify-between text-xs">
                <span class="inline-flex items-center gap-1.5 text-amber-300 font-black tracking-wider uppercase">
                    <span class="w-2 h-2 rounded-full bg-amber-400 animate-ping"></span>
                    Pratinjau Unit
                </span>
                <span class="px-2.5 py-0.5 rounded bg-white/5 border border-amber-400/20 text-slate-200 font-bold">Garasi VIP</span>
            </div>

            <!-- STAGE SILUET KENDARAAN DENGAN AMBIENT COLOR SPOTLIGHT -->
            <div class="relative rounded-2xl bg-black/60 border border-white/10 p-4 flex items-center justify-between gap-2 overflow-hidden">
                <div id="previewAmbientGlow"
                     class="pointer-events-none absolute -right-6 -bottom-6 w-36 h-36 rounded-full blur-2xl opacity-30 transition-all duration-500"
                     style="background: #F8FAFC;"></div>

                <div class="relative z-10">
                    <span id="previewWheelSubtitle" class="block text-[11px] font-bold uppercase tracking-wider text-amber-300">
                        Menunggu Pilihan Roda
                    </span>
                    <span id="previewClassBadge" class="inline-block mt-1.5 px-2.5 py-0.5 rounded bg-white/10 border border-white/15 text-xs font-black text-cyan-300 uppercase">
                        Belum Pilih Kelas
                    </span>
                </div>

                <!-- Siluet Mobil -->
                <svg id="previewSvg4W" class="relative z-10 w-28 h-12 text-amber-200 drop-shadow-[0_0_12px_rgba(251,191,36,0.45)] shrink-0 transition-all" viewBox="0 0 160 64" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="M16 42 L22 26 L48 15 L106 15 L134 26 L146 32 L146 44 L132 44" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M46 44 L112 44" stroke-linecap="round"/>
                    <path d="M52 19 L52 28 L104 28 L100 19 Z" stroke-width="1.5" opacity="0.8"/>
                    <circle cx="36" cy="45" r="11" />
                    <circle cx="36" cy="45" r="4.5" />
                    <circle cx="122" cy="45" r="11" />
                    <circle cx="122" cy="45" r="4.5" />
                </svg>

                <!-- Siluet Motor -->
                <svg id="previewSvg2W" class="relative z-10 hidden w-24 h-12 text-amber-300 drop-shadow-[0_0_12px_rgba(245,158,11,0.55)] shrink-0 transition-all" viewBox="0 0 140 64" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="30" cy="46" r="13" />
                    <circle cx="30" cy="46" r="5" />
                    <circle cx="110" cy="46" r="13" />
                    <circle cx="110" cy="46" r="5" />
                    <path d="M30 46 L54 28 L82 26 L110 46" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M48 24 L68 20 L86 16 L96 24" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M84 16 L92 10 L100 12" stroke-linecap="round"/>
                </svg>
            </div>

            <!-- EMBOSSED LICENSE PLATE PREVIEW -->
            <div class="plate-embossed rounded-2xl p-4 border border-slate-700/80 text-center relative">
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <span class="text-[11px] font-bold tracking-wider text-slate-300 uppercase">
                        Nomor Polisi
                    </span>
                    <span id="previewPlateRegionTag" class="hidden px-2 py-0.5 rounded bg-amber-400/15 border border-amber-400/30 text-amber-300 text-[11px] font-black uppercase"></span>
                </div>
                <span id="previewPlateText" class="block font-mono text-2xl font-black tracking-[0.24em] text-white mt-1.5">
                    {{ $oldPlate !== '' ? strtoupper($oldPlate) : 'AB 0000 XX' }}
                </span>
                <div class="h-0.5 w-28 mx-auto mt-3 luxury-gold-bar rounded-full"></div>
            </div>

            <!-- NAMA UNIT & STATUS -->
            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-300">Identitas Unit</span>
                    <span id="previewStatusText" class="text-xs text-slate-400 font-bold">-</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <span id="previewColorDot" class="w-4 h-4 rounded-full border border-white/70 shrink-0 shadow" style="background: #F8FAFC;"></span>
                    <h3 id="previewModelTitle" class="text-base sm:text-lg font-black italic uppercase tracking-tight text-white leading-snug">
                        {{ $oldModel !== '' ? $oldModel : 'Pilih Kategori Roda' }}
                    </h3>
                </div>
            </div>

            <!-- 3 KOTAK SPESIFIKASI -->
            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="p-2.5 rounded-xl bg-white/[0.05] border border-white/10">
                    <span class="block text-[10px] text-slate-300 uppercase">Merek</span>
                    <span id="previewBrandText" class="block text-xs font-black text-white mt-0.5 truncate">{{ $oldBrand !== '' ? $oldBrand : '-' }}</span>
                </div>
                <div class="p-2.5 rounded-xl bg-white/[0.05] border border-white/10">
                    <span class="block text-[10px] text-slate-300 uppercase">Tahun</span>
                    <span id="previewYearText" class="block text-xs font-black text-amber-300 mt-0.5">{{ $oldYear !== '' ? $oldYear : '-' }}</span>
                </div>
                <div class="p-2.5 rounded-xl bg-white/[0.05] border border-white/10">
                    <span class="block text-[10px] text-slate-300 uppercase">Warna</span>
                    <span id="previewColorText" class="block text-xs font-black text-slate-100 mt-0.5 truncate">Putih</span>
                </div>
            </div>

            <!-- POWERTRAIN, EXTERIOR & READINESS METER -->
            <div class="pt-3 border-t border-white/10 space-y-2.5 text-xs">
                <div class="flex items-center justify-between text-slate-300">
                    <span>Mesin & Transmisi</span>
                    <span id="previewPowertrainText" class="text-emerald-300 font-bold">
                        {{ strtoupper($oldFuel) }} • {{ str_contains($oldTrans, 'Manual') ? 'MT' : 'AT / CVT' }}
                    </span>
                </div>

                <div class="flex items-center justify-between text-slate-300">
                    <span>Finishing Cat</span>
                    <span id="previewFinishText" class="text-amber-300 font-bold">GLOSSY / METALIK</span>
                </div>

                <div class="space-y-1.5 pt-1">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-300">Kelengkapan Data</span>
                        <span id="readinessPercentText" class="text-amber-300 font-black">0%</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-white/10 overflow-hidden">
                        <div id="readinessBarFill" class="h-full luxury-gold-bar transition-all duration-300" style="width: 0%;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
