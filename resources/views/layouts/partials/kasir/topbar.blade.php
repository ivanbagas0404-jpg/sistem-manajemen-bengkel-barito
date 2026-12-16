<header class="min-h-[74px] md:h-20 bg-white border-b border-slate-200 flex items-center justify-between gap-2 sm:gap-4 px-4 sm:px-6 lg:px-8 flex-shrink-0 z-20 shadow-xs">
    <div class="flex items-center gap-2.5 min-w-0">
        <button type="button" onclick="openKasirSidebar()" aria-label="Buka Menu Navigasi" class="xl:hidden w-11 h-11 rounded-xl bg-slate-900 hover:bg-slate-800 text-cyan-400 flex items-center justify-center shrink-0 shadow-xs cursor-pointer transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>

        @if($isOwnerSupervision)
            <span class="inline-flex items-center gap-2 text-xs font-black text-amber-300 tracking-wide bg-slate-950 px-3.5 py-2 rounded-lg border border-amber-400/60 whitespace-nowrap truncate shadow-xs">
                <span class="w-2 h-2 rounded-full bg-amber-400 animate-ping"></span>
                MODE SUPERVISI OWNER
            </span>
        @else
            <span class="text-xs font-extrabold text-slate-800 tracking-wide bg-slate-100 px-3.5 py-2 rounded-lg border border-slate-200 whitespace-nowrap truncate">
                AUTO BARITO BANTUL
            </span>
        @endif
    </div>

    <div class="text-center bg-slate-50 px-4 sm:px-5 py-1.5 rounded-xl border border-slate-200 shadow-xs shrink-0">
        <p id="liveTime" class="text-sm sm:text-base lg:text-lg font-black text-slate-900 tracking-tight leading-tight font-mono">00:00:00 WIB</p>
        <p id="liveDate" class="text-xs font-bold text-slate-600 uppercase tracking-wider hidden sm:block">Memuat Tanggal...</p>
    </div>

    <div class="flex items-center gap-2.5 sm:gap-3 text-right min-w-0">
        {{-- Sakelar Kenyamanan Mata Kasir (A / A+) --}}
        <div class="hidden md:flex items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200" role="group" aria-label="Ukuran Teks">
            <button type="button" id="kasirBtnFontNormal" onclick="setKasirFontScale('normal')"
                    class="min-h-[30px] px-2.5 rounded-lg text-[11px] font-black transition cursor-pointer">A</button>
            <button type="button" id="kasirBtnFontLarge" onclick="setKasirFontScale('large')"
                    class="min-h-[30px] px-2.5 rounded-lg text-[11px] font-black transition cursor-pointer">A+</button>
        </div>

        <div class="hidden md:block min-w-0">
            <p class="text-sm font-extrabold text-slate-900 truncate max-w-[180px] lg:max-w-[230px]">{{ $kasirUser->name ?? 'KASIR UTAMA' }}</p>
            <p class="text-xs {{ $isOwnerSupervision ? 'text-amber-700' : 'text-cyan-700' }} font-bold uppercase tracking-widest">
                {{ $isOwnerSupervision ? 'SuperAdmin Clearance' : 'Akses Operasional' }}
            </p>
        </div>
        <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-full {{ $isOwnerSupervision ? 'bg-slate-950 text-amber-300 ring-amber-400/50' : 'bg-cyan-600 text-white ring-slate-100' }} flex items-center justify-center text-xs sm:text-sm font-black shadow-md border-2 border-white ring-2 shrink-0">
            {{ $kasirUser?->initials ?? 'KU' }}
        </div>
    </div>
</header>
