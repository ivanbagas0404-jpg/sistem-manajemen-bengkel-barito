<!-- KOLOM KANAN: SHOWROOM LIVE_TICKET_PREVIEW HUD (4 Kolom) -->
<div class="lg:col-span-4 lg:sticky lg:top-6">
    <div class="hud-showroom-bg rounded-3xl border border-slate-800/90 text-white shadow-2xl overflow-hidden">
        <div class="h-1.5 w-full luxury-gold-bar"></div>

        <div class="p-6 space-y-5">
            <div class="flex items-center justify-between font-mono text-xs">
                <span class="inline-flex items-center gap-2 text-amber-300 font-black tracking-wider">
                    <span class="w-2 h-2 rounded-full bg-amber-400 animate-ping"></span>
                    LIVE WALK-IN TICKET
                </span>
                <span class="px-2.5 py-1 rounded-lg bg-white/10 border border-amber-400/30 text-slate-200 font-bold">CONCIERGE</span>
            </div>

            <!-- STAGE SILUET KENDARAAN + AMBIENT GLOW -->
            <div class="relative rounded-2xl bg-black/60 border border-white/15 p-4 flex items-center justify-between gap-3 overflow-hidden">
                <div id="previewAmbientGlow"
                     class="pointer-events-none absolute -right-6 -bottom-6 w-36 h-36 rounded-full blur-2xl opacity-30 transition-all duration-500"
                     style="background: #F8FAFC;"></div>

                <div class="relative z-10">
                    <span id="previewWheelSubtitle" class="block font-mono text-xs font-extrabold uppercase tracking-wider text-amber-300">
                        MENUNGGU PILIHAN RODA
                    </span>
                    <span id="previewClassBadge" class="inline-block mt-2 px-3 py-1 rounded-lg bg-white/10 border border-white/20 font-mono text-xs font-black text-cyan-200 uppercase">
                        BELUM PILIH KELAS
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
            <div class="plate-embossed rounded-2xl p-4 border border-slate-700 text-center relative">
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <span class="font-mono text-xs font-bold tracking-widest text-slate-300 uppercase">
                        PLAT NOMOR
                    </span>
                    <span id="previewPlateRegionTag" class="hidden px-2.5 py-0.5 rounded bg-amber-400/20 border border-amber-400/40 text-amber-200 font-mono text-xs font-black uppercase"></span>
                </div>
                <span id="previewPlateText" class="block font-mono text-2xl font-black tracking-[0.22em] text-white mt-1.5">
                    {{ $oldPlate !== '' ? strtoupper($oldPlate) : 'AB 0000 XX' }}
                </span>
                <div class="h-0.5 w-28 mx-auto mt-3 luxury-gold-bar rounded-full"></div>
            </div>

            <!-- NAMA UNIT & STATUS -->
            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-xs font-bold uppercase tracking-wider text-slate-300">SPESIFIKASI UNIT</span>
                    <span id="previewStatusText" class="font-mono text-xs text-slate-300 font-bold">-</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <span id="previewColorDot" class="w-4 h-4 rounded-full border border-white/80 shrink-0 shadow" style="background: #F8FAFC;"></span>
                    <h3 id="previewModelTitle" class="text-base md:text-lg font-black italic uppercase tracking-tight text-white leading-snug">
                        {{ $oldModel !== '' ? $oldModel : 'PILIH KATEGORI RODA' }}
                    </h3>
                </div>
            </div>

            <!-- 3 KOTAK SPESIFIKASI -->
            <div class="grid grid-cols-3 gap-2 text-center font-mono">
                <div class="p-3 rounded-xl bg-white/[0.06] border border-white/15">
                    <span class="block text-xs text-slate-300 uppercase">MEREK</span>
                    <span id="previewBrandText" class="block text-xs font-black text-white mt-1 truncate">{{ $oldBrand !== '' ? $oldBrand : '-' }}</span>
                </div>
                <div class="p-3 rounded-xl bg-white/[0.06] border border-white/15">
                    <span class="block text-xs text-slate-300 uppercase">TAHUN</span>
                    <span id="previewYearText" class="block text-xs font-black text-amber-300 mt-1">{{ $oldYear !== '' ? $oldYear : '-' }}</span>
                </div>
                <div class="p-3 rounded-xl bg-white/[0.06] border border-white/15">
                    <span class="block text-xs text-slate-300 uppercase">WARNA</span>
                    <span id="previewColorText" class="block text-xs font-black text-slate-100 mt-1 truncate">Putih</span>
                </div>
            </div>

            <!-- RINGKASAN LAYANAN & PELANGGAN WALK-IN -->
            <div class="p-4 rounded-2xl bg-white/[0.06] border border-amber-400/30 space-y-2.5 font-mono text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-300">PELANGGAN</span>
                    <span id="previewCustomerName" class="text-white font-black truncate max-w-[180px]">Pelanggan Umum</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-300">LAYANAN UTAMA</span>
                    <span id="previewServiceBadge" class="px-2.5 py-0.5 rounded bg-emerald-500/25 text-emerald-200 border border-emerald-400/40 font-black uppercase">
                        {{ strtoupper($oldService) }}
                    </span>
                </div>
            </div>

            <!-- POWERTRAIN, EXTERIOR & READINESS METER -->
            <div class="pt-3 border-t border-white/15 space-y-2.5 font-mono text-xs">
                <div class="flex items-center justify-between text-slate-300">
                    <span>MESIN & TRANS</span>
                    <span id="previewPowertrainText" class="text-emerald-300 font-bold">
                        {{ strtoupper($oldFuel) }} • {{ str_contains($oldTrans, 'Manual') ? 'MT' : 'AT / CVT' }}
                    </span>
                </div>

                <div class="flex items-center justify-between text-slate-300">
                    <span>FINISHING CAT</span>
                    <span id="previewFinishText" class="text-amber-300 font-bold">GLOSSY / METALIK</span>
                </div>

                <div class="space-y-1.5 pt-1">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-300">KELENGKAPAN TIKET</span>
                        <span id="readinessPercentText" class="text-amber-300 font-black">0%</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-white/15 overflow-hidden">
                        <div id="readinessBarFill" class="h-full luxury-gold-bar transition-all duration-300" style="width: 0%;"></div>
                    </div>
                </div>
            </div>

            <button type="submit"
                    class="js-walkin-submit min-h-[48px] w-full py-3.5 rounded-2xl bg-gradient-to-r from-amber-400 via-amber-500 to-cyan-400 hover:brightness-110 text-slate-950 font-black text-xs md:text-sm uppercase tracking-wider shadow-lg transition-all active:scale-95 cursor-pointer flex items-center justify-center gap-2">
                <span>Daftarkan ke Antrean</span>
                <span>→</span>
            </button>
        </div>
    </div>
</div>
