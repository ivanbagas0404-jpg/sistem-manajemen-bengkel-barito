<aside id="kasirSidebar" class="fixed inset-y-0 left-0 z-40 w-[276px] bg-[#0A0F1C] text-slate-300 flex flex-col h-full flex-shrink-0 border-r border-slate-800/70 shadow-2xl transform -translate-x-full xl:translate-x-0 xl:static xl:z-20 transition-transform duration-300 ease-out">

    {{-- Header Sidebar --}}
    <div class="h-32 flex flex-col items-center justify-center border-b border-slate-800/70 px-4 relative overflow-hidden shrink-0">
        <div class="absolute inset-0 bg-gradient-to-b from-cyan-900/25 to-transparent"></div>

        <button type="button" onclick="closeKasirSidebar()" aria-label="Tutup Menu" class="xl:hidden absolute top-3 right-3 z-20 w-10 h-10 rounded-lg bg-slate-800/90 border border-slate-700 text-slate-200 hover:text-white flex items-center justify-center cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>

        <img src="{{ asset('images/Logo Bengkel.png') }}" alt="Auto Barito Garage" class="h-16 w-auto object-contain relative z-10 drop-shadow-[0_0_10px_rgba(6,182,212,0.3)]">
        <div class="flex items-center gap-2 mt-3 relative z-10">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse shadow-[0_0_8px_rgba(52,211,153,0.8)]"></span>
            <span class="text-xs font-bold text-cyan-300 tracking-widest uppercase">Sistem Aktif</span>
        </div>
    </div>

    {{-- Menu Navigasi --}}
    <nav class="flex-1 px-4 py-5 space-y-1.5 overflow-y-auto custom-scrollbar" aria-label="Navigasi Terminal Kasir">
        @php $menuClass = "nav-menu-link group flex items-center gap-3 px-4 py-3.5 rounded-xl transition-all duration-200 text-sm font-semibold relative cursor-pointer"; @endphp

        <a href="{{ url('/kasir/dashboard') }}" @if(request()->is('kasir/dashboard')) aria-current="page" @endif class="{{ $menuClass }} {{ request()->is('kasir/dashboard') ? 'bg-cyan-500/15 text-cyan-300 ring-1 ring-cyan-500/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
            @if(request()->is('kasir/dashboard')) <div class="absolute left-0 top-1/2 -translate-y-1/2 h-2/3 w-1 bg-cyan-400 rounded-r-md shadow-[0_0_10px_rgba(6,182,212,0.5)]"></div> @endif
            <svg class="w-5 h-5 shrink-0 {{ request()->is('kasir/dashboard') ? 'text-cyan-400' : 'text-slate-400 group-hover:text-slate-200' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
            <span class="truncate">Dashboard Pusat</span>
        </a>

        <a href="{{ url('/kasir/validasi') }}" @if(request()->is('kasir/validasi*')) aria-current="page" @endif title="Pintasan: Alt + V" class="{{ $menuClass }} justify-between {{ request()->is('kasir/validasi*') ? 'bg-cyan-500/15 text-cyan-300 ring-1 ring-cyan-500/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
            @if(request()->is('kasir/validasi*')) <div class="absolute left-0 top-1/2 -translate-y-1/2 h-2/3 w-1 bg-cyan-400 rounded-r-md shadow-[0_0_10px_rgba(6,182,212,0.5)]"></div> @endif
            <div class="flex items-center gap-3 min-w-0">
                <svg class="w-5 h-5 shrink-0 {{ request()->is('kasir/validasi*') ? 'text-cyan-400' : 'text-slate-400 group-hover:text-slate-200' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span class="truncate">Validasi Check-in</span>
            </div>
            <kbd class="hidden xl:inline-block px-1.5 py-0.5 rounded bg-slate-800 text-[10px] font-mono text-slate-400">Alt+V</kbd>
        </a>

        <a href="{{ url('/kasir/walk-in') }}" @if(request()->is('kasir/walk-in*')) aria-current="page" @endif title="Pintasan: Alt + W" class="{{ $menuClass }} justify-between {{ request()->is('kasir/walk-in*') ? 'bg-cyan-500/15 text-cyan-300 ring-1 ring-cyan-500/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
            @if(request()->is('kasir/walk-in*')) <div class="absolute left-0 top-1/2 -translate-y-1/2 h-2/3 w-1 bg-cyan-400 rounded-r-md shadow-[0_0_10px_rgba(6,182,212,0.5)]"></div> @endif
            <div class="flex items-center gap-3 min-w-0">
                <svg class="w-5 h-5 shrink-0 {{ request()->is('kasir/walk-in*') ? 'text-cyan-400' : 'text-slate-400 group-hover:text-slate-200' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span class="truncate">Registrasi Unit</span>
            </div>
            <kbd class="hidden xl:inline-block px-1.5 py-0.5 rounded bg-slate-800 text-[10px] font-mono text-slate-400">Alt+W</kbd>
        </a>

        <a href="{{ url('/kasir/antrean') }}" @if(request()->is('kasir/antrean*')) aria-current="page" @endif title="Pintasan: Alt + A" class="{{ $menuClass }} justify-between {{ request()->is('kasir/antrean*') ? 'bg-cyan-500/15 text-cyan-300 ring-1 ring-cyan-500/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
            @if(request()->is('kasir/antrean*')) <div class="absolute left-0 top-1/2 -translate-y-1/2 h-2/3 w-1 bg-cyan-400 rounded-r-md shadow-[0_0_10px_rgba(6,182,212,0.5)]"></div> @endif
            <div class="flex items-center gap-3 min-w-0">
                <svg class="w-5 h-5 shrink-0 {{ request()->is('kasir/antrean*') ? 'text-cyan-400' : 'text-slate-400 group-hover:text-slate-200' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                <span class="truncate">Monitor Pengerjaan</span>
            </div>
            <kbd class="hidden xl:inline-block px-1.5 py-0.5 rounded bg-slate-800 text-[10px] font-mono text-slate-400">Alt+A</kbd>
        </a>

        <a href="{{ url('/kasir/pembayaran') }}" @if(request()->is('kasir/pembayaran*')) aria-current="page" @endif title="Pintasan: Alt + P" class="{{ $menuClass }} justify-between {{ request()->is('kasir/pembayaran*') ? 'bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
            @if(request()->is('kasir/pembayaran*')) <div class="absolute left-0 top-1/2 -translate-y-1/2 h-2/3 w-1 bg-emerald-400 rounded-r-md shadow-[0_0_10px_rgba(16,185,129,0.5)]"></div> @endif
            <div class="flex items-center gap-3 min-w-0">
                <svg class="w-5 h-5 shrink-0 {{ request()->is('kasir/pembayaran*') ? 'text-emerald-400' : 'text-slate-400 group-hover:text-slate-200' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <span class="truncate">Terminal POS</span>
            </div>
            <kbd class="hidden xl:inline-block px-1.5 py-0.5 rounded bg-slate-800 text-[10px] font-mono text-slate-400">Alt+P</kbd>
        </a>

        <a href="{{ url('/kasir/reviews') }}" @if(request()->is('kasir/reviews*')) aria-current="page" @endif class="{{ $menuClass }} justify-between {{ request()->is('kasir/reviews*') ? 'bg-amber-500/15 text-amber-300 ring-1 ring-amber-500/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
            @if(request()->is('kasir/reviews*')) <div class="absolute left-0 top-1/2 -translate-y-1/2 h-2/3 w-1 bg-amber-400 rounded-r-md shadow-[0_0_10px_rgba(245,158,11,0.5)]"></div> @endif
            <div class="flex items-center gap-3 min-w-0">
                <svg class="w-5 h-5 shrink-0 {{ request()->is('kasir/reviews*') ? 'text-amber-400' : 'text-slate-400 group-hover:text-slate-200' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                <span class="truncate">Ulasan Pelanggan</span>
            </div>
            @if($unrepliedReviewBadge > 0)
                <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-amber-500/20 text-amber-200 border border-amber-400/40 shrink-0">
                    {{ $unrepliedReviewBadge }}
                </span>
            @endif
        </a>

        <a href="{{ url('/kasir/sos-report') }}" @if(request()->is('kasir/sos-report*')) aria-current="page" @endif class="{{ $menuClass }} justify-between {{ request()->is('kasir/sos-report*') ? 'bg-rose-500/15 text-rose-300 ring-1 ring-rose-500/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
            @if(request()->is('kasir/sos-report*')) <div class="absolute left-0 top-1/2 -translate-y-1/2 h-2/3 w-1 bg-rose-500 rounded-r-md shadow-[0_0_10px_rgba(244,63,94,0.6)]"></div> @endif
            <div class="flex items-center gap-3 min-w-0">
                <svg class="w-5 h-5 shrink-0 {{ request()->is('kasir/sos-report*') ? 'text-rose-400' : 'text-slate-400 group-hover:text-rose-300' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                <span class="truncate">Pusat S.O.S</span>
            </div>
            @if($pendingSosBadge > 0)
                <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-rose-500/20 text-rose-200 border border-rose-400/40 shrink-0 animate-pulse">
                    {{ $pendingSosBadge }}
                </span>
            @endif
        </a>
    </nav>

    {{-- Pengaturan Bawah --}}
    <div class="p-4 border-t border-slate-800/70 bg-[#060913] space-y-3 shrink-0">
        <div class="flex items-center justify-between p-3 border border-slate-800 rounded-xl bg-[#0A0F1C]">
            <div>
                <p class="text-xs text-slate-300 tracking-wider uppercase font-bold mb-0.5">Status Bengkel (Live)</p>
                <p id="shopStatusText" class="text-xs font-black text-emerald-400">MEMUAT...</p>
            </div>
            <button type="button" onclick="syncWorkshopStatusLive()" title="Segarkan Status Bengkel" aria-label="Segarkan Status Bengkel" class="w-10 h-10 rounded-lg border border-slate-700 bg-slate-800 flex items-center justify-center transition-colors hover:bg-slate-700 cursor-pointer">
                <div id="shopStatusIndicator" class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse shadow-[0_0_8px_rgba(52,211,153,0.8)]"></div>
            </button>
        </div>

        @if($isOwnerSupervision && \Illuminate\Support\Facades\Route::has('superadmin.dashboard'))
            <a href="{{ route('superadmin.dashboard') }}" class="w-full py-2.5 rounded-xl bg-amber-400/15 hover:bg-amber-400/25 border border-amber-400/50 text-amber-300 text-xs font-black transition-colors flex justify-center items-center gap-2">
                <span>← KEMBALI KE COMMAND CENTER</span>
            </a>
        @endif

        <form action="{{ \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : url('/logout') }}" method="POST">
            @csrf
            <input type="hidden" name="guard" value="kasir">
            <button type="submit" class="w-full py-3 rounded-xl border border-slate-700/70 hover:bg-red-500/15 text-slate-300 hover:text-red-300 text-xs font-bold transition-colors flex justify-center items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                LOGOUT
            </button>
        </form>
    </div>
</aside>
