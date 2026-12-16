@php
    $saUser = \Illuminate\Support\Facades\Auth::guard('superadmin')->user() ?? \Illuminate\Support\Facades\Auth::user();
@endphp

<header class="sticky top-0 z-30 bg-white/95 backdrop-blur-xl border-b border-slate-200/85 px-4 lg:px-8 py-3 shadow-[0_4px_20px_-10px_rgba(15,23,42,0.06)]">
    <div class="flex flex-wrap items-center justify-between gap-3 max-w-[1640px] mx-auto">
        <div class="flex items-center gap-3">
            <button type="button" onclick="toggleSuperadminSidebar()" aria-label="Buka Navigasi Utama"
                    class="lg:hidden min-w-[42px] min-h-[42px] p-2 rounded-xl bg-slate-100 border border-slate-200 text-slate-700 hover:bg-slate-200 flex items-center justify-center cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <div class="hidden sm:flex items-center gap-2.5 text-xs font-bold">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-lg bg-slate-950 text-amber-300 border border-amber-400/50 font-mono text-[10px] font-extrabold tracking-widest uppercase shadow-2xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-ping"></span>
                    COMMAND CENTER • OTORITAS MUTLAK
                </span>
                <span class="text-slate-300">|</span>
                <span id="saLiveClock" class="font-mono text-[11px] font-bold text-slate-700 tracking-wide">
                    {{ now('Asia/Jakarta')->translatedFormat('l, d M Y • H:i:s') }} WIB
                </span>
            </div>
        </div>

        <div class="flex items-center gap-2 sm:gap-2.5">
            {{-- Sakelar Kenyamanan Mata (A / A+) --}}
            <div class="hidden md:flex items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200" role="group" aria-label="Ukuran Teks">
                <button type="button" id="saBtnFontNormal" onclick="setSuperadminFontScale('normal')"
                        class="min-h-[30px] px-2.5 rounded-lg text-[11px] font-black transition cursor-pointer">A</button>
                <button type="button" id="saBtnFontLarge" onclick="setSuperadminFontScale('large')"
                        class="min-h-[30px] px-2.5 rounded-lg text-[11px] font-black transition cursor-pointer">A+</button>
            </div>

            {{-- Tombol Pemicu Command Palette --}}
            <button type="button" onclick="openCommandPalette()"
                    class="min-h-[38px] inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-950 hover:bg-slate-800 text-amber-300 border border-amber-500/40 text-xs font-extrabold transition cursor-pointer shadow-2xs">
                <svg class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span class="hidden md:inline">Omni-Search</span>
                <kbd class="px-1.5 py-0.5 rounded bg-white/10 text-[10px] font-mono text-slate-200">Ctrl+K</kbd>
            </button>

            <span class="hidden xl:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-mono font-extrabold tracking-wider">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                AUDIT ENGINE READY
            </span>

            <button type="button" onclick="openTutorialModal()"
                    class="min-h-[38px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 text-xs font-extrabold transition cursor-pointer">
                <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="hidden sm:inline">Panduan</span>
            </button>

            <div class="flex items-center gap-2.5 pl-2.5 sm:pl-3 border-l border-slate-200">
                <div class="text-right hidden sm:block">
                    <div class="text-xs font-extrabold text-slate-900 leading-tight">
                        {{ $saUser->name ?? 'Super Admin' }}
                    </div>
                    <div class="text-[9px] font-mono font-extrabold text-amber-700 uppercase tracking-widest mt-0.5">
                        OWNER • FULL CLEARANCE
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <input type="hidden" name="guard" value="superadmin">
                    <button type="submit" title="Keluar Sistem" aria-label="Keluar Sistem"
                            class="min-w-[38px] min-h-[38px] p-2 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 hover:border-rose-600 flex items-center justify-center transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
