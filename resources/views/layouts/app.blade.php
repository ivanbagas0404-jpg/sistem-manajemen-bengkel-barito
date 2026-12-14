<!DOCTYPE html>
<html lang="id" class="text-[15px]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') - Auto Barito Garage</title>

    <link rel="icon" type="image/png" href="{{ asset('images/Logo Bengkel.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/Logo Bengkel.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/Logo Bengkel.png') }}">

    @if(file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @elseif(file_exists(public_path('build/manifest.json')))
        @php
            $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        @endphp
        @if(!empty($manifest['resources/css/app.css']['file']))
            <link rel="stylesheet" href="{{ asset('build/' . $manifest['resources/css/app.css']['file']) }}">
        @endif
        @if(!empty($manifest['resources/js/app.js']['file']))
            <script type="module" src="{{ asset('build/' . $manifest['resources/js/app.js']['file']) }}"></script>
        @endif
    @else
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F8FAFC; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
    @stack('styles')
</head>
@php
    $kasirUser = \Illuminate\Support\Facades\Auth::guard('kasir')->user() ?? \Illuminate\Support\Facades\Auth::user();

    $unrepliedReviewBadge = \Illuminate\Support\Facades\Cache::remember('kasir_unreplied_review_badge', 20, function () {
        try {
            $summary = \App\Services\WorkshopTelemetryService::getReviewSummary();
            return (int) ($summary['unreplied'] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    });

    $pendingSosBadge = \Illuminate\Support\Facades\Cache::remember('kasir_pending_sos_badge', 15, function () {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('sos_reports')) {
                return 0;
            }
            return (int) \App\Models\SosReport::whereIn('status_resolusi', [
                'menunggu', 'pending', 'open', 'baru',
                'MENUNGGU', 'PENDING', 'OPEN', 'BARU',
            ])->count();
        } catch (\Throwable $e) {
            return 0;
        }
    });

    $workshopStatusUrl = \Illuminate\Support\Facades\Route::has('workshop.status.live')
        ? route('workshop.status.live')
        : url('/api/workshop-status');
@endphp
<body class="text-slate-800 flex h-screen overflow-hidden antialiased selection:bg-cyan-500 selection:text-white">

    <!-- TOP SLIM PROGRESS BAR -->
    <div id="topNavProgressBar" class="fixed top-0 left-0 right-0 h-1 z-[99998] pointer-events-none opacity-0 transition-opacity duration-200">
        <div id="topNavProgressFill" class="h-full w-0 bg-gradient-to-r from-cyan-400 via-blue-500 to-emerald-400 shadow-[0_0_10px_rgba(6,182,212,0.8)] transition-all duration-300 ease-out"></div>
    </div>

    <!-- GLOBAL SPLASH SCREEN (AKTIF 1X SAAT SESI PERTAMA) -->
    <div id="globalSplashScreen" style="display: none;" class="fixed inset-0 z-[99999] bg-[#070B14] flex flex-col items-center justify-center transition-all duration-500 ease-in-out">
        <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
            <div class="w-96 h-96 bg-cyan-600/10 blur-[100px] rounded-full"></div>
            <div class="absolute w-72 h-72 bg-blue-600/10 blur-[80px] rounded-full"></div>
        </div>

        <div class="relative w-32 h-32 mb-7 flex items-center justify-center">
            <div class="absolute inset-0 rounded-full border-t-[2px] border-r-[2px] border-cyan-500/70 animate-[spin_3s_linear_infinite]"></div>
            <div class="absolute inset-3 rounded-full border-b-[2px] border-l-[2px] border-blue-400/60 animate-[spin_2s_linear_infinite_reverse]"></div>

            <div class="relative z-10 w-20 h-20 bg-[#0A0F1C] rounded-full p-2 shadow-[0_0_25px_rgba(6,182,212,0.4)] flex items-center justify-center">
                <img src="{{ asset('images/Logo Bengkel.png') }}" alt="Auto Barito Logo" class="w-full h-full object-contain drop-shadow-[0_0_10px_rgba(6,182,212,0.6)]">
            </div>
        </div>

        <h1 class="text-2xl font-black text-white tracking-[0.2em] uppercase mb-1 drop-shadow-lg flex items-center gap-2">
            AUTO BARITO <span class="text-cyan-500">OS</span>
        </h1>
        <p class="text-sm font-bold text-slate-300 mb-7 tracking-wide">
            Selamat Bertugas, {{ $kasirUser->name ?? 'Kasir' }}!
        </p>

        <div class="w-72 sm:w-80 flex flex-col items-center">
            <div class="w-full flex justify-between items-end mb-2 px-1">
                <span class="text-xs font-black text-cyan-400 uppercase tracking-widest">Menyiapkan Terminal</span>
                <span id="splashPercentage" class="text-xs font-black text-cyan-400 font-mono tracking-wider">0%</span>
            </div>
            <div class="w-full h-2 bg-slate-800 rounded-full overflow-hidden shadow-inner relative">
                <div id="splashGlobalBar" class="h-full bg-cyan-400 w-0 relative transition-all ease-out shadow-[0_0_15px_rgba(6,182,212,1)]" style="transition-duration: 120ms;">
                    <div class="absolute right-0 top-0 bottom-0 w-4 bg-white blur-[2px]"></div>
                </div>
            </div>
        </div>

        <div class="h-6 mt-5 flex items-center justify-center px-4">
            <p id="splashGlobalTips" class="text-xs font-semibold text-slate-300 text-center tracking-wide transition-opacity duration-200"></p>
        </div>
    </div>

    <!-- BACKDROP OVERLAY SIDEBAR -->
    <div id="kasirSidebarBackdrop" onclick="closeKasirSidebar()" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-30 hidden xl:hidden transition-opacity duration-300"></div>

    <!-- SIDEBAR KASIR -->
    <aside id="kasirSidebar" class="fixed inset-y-0 left-0 z-40 w-[276px] bg-[#0A0F1C] text-slate-300 flex flex-col h-full flex-shrink-0 border-r border-slate-800/70 shadow-2xl transform -translate-x-full xl:translate-x-0 xl:static xl:z-20 transition-transform duration-300 ease-out">

        <!-- HEADER SIDEBAR -->
        <div class="h-32 flex flex-col items-center justify-center border-b border-slate-800/70 px-4 relative overflow-hidden shrink-0">
            <div class="absolute inset-0 bg-gradient-to-b from-cyan-900/20 to-transparent"></div>

            <button type="button" onclick="closeKasirSidebar()" aria-label="Tutup Menu" class="xl:hidden absolute top-3 right-3 z-20 w-10 h-10 rounded-lg bg-slate-800/90 border border-slate-700 text-slate-200 hover:text-white flex items-center justify-center cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>

            <img src="{{ asset('images/Logo Bengkel.png') }}" alt="Auto Barito Garage" class="h-16 w-auto object-contain relative z-10 drop-shadow-[0_0_10px_rgba(6,182,212,0.3)]">
            <div class="flex items-center gap-2 mt-3 relative z-10">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse shadow-[0_0_8px_rgba(52,211,153,0.8)]"></span>
                <span class="text-xs font-bold text-cyan-300 tracking-widest uppercase">Sistem Aktif</span>
            </div>
        </div>

        <!-- MENU NAVIGASI -->
        <nav class="flex-1 px-4 py-5 space-y-1.5 overflow-y-auto custom-scrollbar">
            @php $menuClass = "nav-menu-link group flex items-center gap-3 px-4 py-3.5 rounded-xl transition-all duration-200 text-sm font-semibold relative cursor-pointer"; @endphp

            <a href="{{ url('/kasir/dashboard') }}" class="{{ $menuClass }} {{ request()->is('kasir/dashboard') ? 'bg-cyan-500/15 text-cyan-300 ring-1 ring-cyan-500/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                @if(request()->is('kasir/dashboard')) <div class="absolute left-0 top-1/2 -translate-y-1/2 h-2/3 w-1 bg-cyan-400 rounded-r-md shadow-[0_0_10px_rgba(6,182,212,0.5)]"></div> @endif
                <svg class="w-5 h-5 shrink-0 {{ request()->is('kasir/dashboard') ? 'text-cyan-400' : 'text-slate-400 group-hover:text-slate-200' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                <span class="truncate">Dashboard Pusat</span>
            </a>

            <a href="{{ url('/kasir/validasi') }}" title="Pintasan: Alt + V" class="{{ $menuClass }} {{ request()->is('kasir/validasi*') ? 'bg-cyan-500/15 text-cyan-300 ring-1 ring-cyan-500/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                @if(request()->is('kasir/validasi*')) <div class="absolute left-0 top-1/2 -translate-y-1/2 h-2/3 w-1 bg-cyan-400 rounded-r-md shadow-[0_0_10px_rgba(6,182,212,0.5)]"></div> @endif
                <svg class="w-5 h-5 shrink-0 {{ request()->is('kasir/validasi*') ? 'text-cyan-400' : 'text-slate-400 group-hover:text-slate-200' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span class="truncate">Validasi Check-in</span>
            </a>

            <a href="{{ url('/kasir/walk-in') }}" title="Pintasan: Alt + W" class="{{ $menuClass }} {{ request()->is('kasir/walk-in*') ? 'bg-cyan-500/15 text-cyan-300 ring-1 ring-cyan-500/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                @if(request()->is('kasir/walk-in*')) <div class="absolute left-0 top-1/2 -translate-y-1/2 h-2/3 w-1 bg-cyan-400 rounded-r-md shadow-[0_0_10px_rgba(6,182,212,0.5)]"></div> @endif
                <svg class="w-5 h-5 shrink-0 {{ request()->is('kasir/walk-in*') ? 'text-cyan-400' : 'text-slate-400 group-hover:text-slate-200' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span class="truncate">Registrasi Unit</span>
            </a>

            <a href="{{ url('/kasir/antrean') }}" title="Pintasan: Alt + A" class="{{ $menuClass }} {{ request()->is('kasir/antrean*') ? 'bg-cyan-500/15 text-cyan-300 ring-1 ring-cyan-500/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                @if(request()->is('kasir/antrean*')) <div class="absolute left-0 top-1/2 -translate-y-1/2 h-2/3 w-1 bg-cyan-400 rounded-r-md shadow-[0_0_10px_rgba(6,182,212,0.5)]"></div> @endif
                <svg class="w-5 h-5 shrink-0 {{ request()->is('kasir/antrean*') ? 'text-cyan-400' : 'text-slate-400 group-hover:text-slate-200' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                <span class="truncate">Monitor Pengerjaan</span>
            </a>

            <a href="{{ url('/kasir/pembayaran') }}" title="Pintasan: Alt + P" class="{{ $menuClass }} {{ request()->is('kasir/pembayaran*') ? 'bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
                @if(request()->is('kasir/pembayaran*')) <div class="absolute left-0 top-1/2 -translate-y-1/2 h-2/3 w-1 bg-emerald-400 rounded-r-md shadow-[0_0_10px_rgba(16,185,129,0.5)]"></div> @endif
                <svg class="w-5 h-5 shrink-0 {{ request()->is('kasir/pembayaran*') ? 'text-emerald-400' : 'text-slate-400 group-hover:text-slate-200' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <span class="truncate">Terminal POS</span>
            </a>

            <a href="{{ url('/kasir/reviews') }}" class="{{ $menuClass }} justify-between {{ request()->is('kasir/reviews*') ? 'bg-amber-500/15 text-amber-300 ring-1 ring-amber-500/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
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

            <a href="{{ url('/kasir/sos-report') }}" class="{{ $menuClass }} justify-between {{ request()->is('kasir/sos-report*') ? 'bg-rose-500/15 text-rose-300 ring-1 ring-rose-500/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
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

        <!-- PENGATURAN BAWAH -->
        <div class="p-4 border-t border-slate-800/70 bg-[#060913] space-y-3 shrink-0">
            <div class="flex items-center justify-between p-3 border border-slate-800 rounded-xl bg-[#0A0F1C]">
                <div>
                    <p class="text-xs text-slate-300 tracking-wider uppercase font-bold mb-0.5">Status Bengkel (Live)</p>
                    <p id="shopStatusText" class="text-xs font-black text-emerald-400">MEMUAT...</p>
                </div>
                <button type="button" onclick="syncWorkshopStatusLive()" title="Segarkan Status Bengkel" class="w-10 h-10 rounded-lg border border-slate-700 bg-slate-800 flex items-center justify-center transition-colors hover:bg-slate-700 cursor-pointer">
                    <div id="shopStatusIndicator" class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse shadow-[0_0_8px_rgba(52,211,153,0.8)]"></div>
                </button>
            </div>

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

    <!-- MAIN KONTEN -->
    <main class="flex-1 flex flex-col min-w-0 h-full bg-[#F8FAFC]">

        <!-- HEADER UTAMA -->
        <header class="min-h-[74px] md:h-20 bg-white border-b border-slate-200 flex items-center justify-between gap-2 sm:gap-4 px-4 sm:px-6 lg:px-8 flex-shrink-0 z-20 shadow-xs">
            <div class="flex items-center gap-2.5 min-w-0">
                <button type="button" onclick="openKasirSidebar()" aria-label="Buka Menu Navigasi" class="xl:hidden w-11 h-11 rounded-xl bg-slate-900 hover:bg-slate-800 text-cyan-400 flex items-center justify-center shrink-0 shadow-xs cursor-pointer transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <span class="text-xs font-extrabold text-slate-800 tracking-wide bg-slate-100 px-3.5 py-2 rounded-lg border border-slate-200 whitespace-nowrap truncate">
                    AUTO BARITO BANTUL
                </span>
            </div>

            <div class="text-center bg-slate-50 px-4 sm:px-5 py-1.5 rounded-xl border border-slate-200 shadow-xs shrink-0">
                <p id="liveTime" class="text-sm sm:text-base lg:text-lg font-black text-slate-900 tracking-tight leading-tight">00:00:00 WIB</p>
                <p id="liveDate" class="text-xs font-bold text-slate-600 uppercase tracking-wider hidden sm:block">Memuat Tanggal...</p>
            </div>

            <div class="flex items-center gap-2.5 sm:gap-3 text-right min-w-0">
                <div class="hidden md:block min-w-0">
                    <p class="text-sm font-extrabold text-slate-900 truncate max-w-[180px] lg:max-w-[230px]">{{ $kasirUser->name ?? 'KASIR UTAMA' }}</p>
                    <p class="text-xs text-cyan-700 font-bold uppercase tracking-widest">Akses Operasional</p>
                </div>
                <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-cyan-600 flex items-center justify-center text-white text-xs sm:text-sm font-bold shadow-md border-2 border-white ring-2 ring-slate-100 shrink-0">
                    {{ $kasirUser?->initials ?? 'KU' }}
                </div>
            </div>
        </header>

        <!-- AREA KONTEN -->
        <div class="flex-1 overflow-y-auto overflow-x-hidden p-4 sm:p-6 lg:p-8 relative">
            @yield('content')
        </div>
    </main>

    <script>
        let isSyncingWorkshopStatus = false;

        function openKasirSidebar() {
            const sidebar  = document.getElementById('kasirSidebar');
            const backdrop = document.getElementById('kasirSidebarBackdrop');
            if (sidebar) sidebar.classList.remove('-translate-x-full');
            if (backdrop) backdrop.classList.remove('hidden');
        }

        function closeKasirSidebar() {
            const sidebar  = document.getElementById('kasirSidebar');
            const backdrop = document.getElementById('kasirSidebarBackdrop');
            if (sidebar) sidebar.classList.add('-translate-x-full');
            if (backdrop) backdrop.classList.add('hidden');
        }

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1280) {
                const backdrop = document.getElementById('kasirSidebarBackdrop');
                if (backdrop) backdrop.classList.add('hidden');
            }
        });

        // PINTASAN KEYBOARD KASIR (Alt + W / V / A / P)
        document.addEventListener('keydown', (e) => {
            if (!e.altKey || e.ctrlKey || e.metaKey) return;
            const key = e.key.toLowerCase();
            const shortcutRoutes = {
                w: @json(url('/kasir/walk-in')),
                v: @json(url('/kasir/validasi')),
                a: @json(url('/kasir/antrean')),
                p: @json(url('/kasir/pembayaran'))
            };
            if (shortcutRoutes[key]) {
                e.preventDefault();
                window.location.href = shortcutRoutes[key];
            }
        });

        // SPLASH SCREEN 1X PER SESI
        document.addEventListener("DOMContentLoaded", () => {
            const splash = document.getElementById('globalSplashScreen');
            if (!splash) return;

            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const alreadyBooted  = sessionStorage.getItem('ab_kasir_os_booted') === '1';

            if (alreadyBooted || prefersReduced) {
                splash.style.display = 'none';
                sessionStorage.setItem('ab_kasir_os_booted', '1');
                return;
            }

            splash.style.display = 'flex';

            const tips = [
                "Pintasan Cepat: Alt+W (Walk-In), Alt+V (Validasi), Alt+P (Terminal POS).",
                "Tips: Cocokkan catatan kertas SPK mekanik sebelum cetak struk POS.",
                "Sistem: Menyinkronkan antrean Pit & kuota harian bengkel..."
            ];

            const tipEl     = document.getElementById('splashGlobalTips');
            const barEl     = document.getElementById('splashGlobalBar');
            const percentEl = document.getElementById('splashPercentage');

            if (tipEl) {
                tipEl.innerText = tips[Math.floor(Math.random() * tips.length)];
            }

            let progress = 0;
            const progressInterval = setInterval(() => {
                progress += 25;
                if (progress > 100) progress = 100;

                if (barEl) barEl.style.width = progress + '%';
                if (percentEl) percentEl.innerText = progress + '%';

                if (progress === 100) {
                    clearInterval(progressInterval);
                    sessionStorage.setItem('ab_kasir_os_booted', '1');

                    setTimeout(() => {
                        splash.style.opacity = '0';
                        splash.style.pointerEvents = 'none';
                        setTimeout(() => {
                            splash.style.display = 'none';
                        }, 350);
                    }, 150);
                }
            }, 90);
        });

        // TOP PROGRESS BAR INSTAN SAAT MENU SIDEBAR DIKLIK
        document.querySelectorAll('.nav-menu-link').forEach(link => {
            link.addEventListener('click', function () {
                closeKasirSidebar();
                if (this.href === window.location.href || this.href === window.location.href.split('#')[0]) {
                    return;
                }
                const bar  = document.getElementById('topNavProgressBar');
                const fill = document.getElementById('topNavProgressFill');
                if (bar && fill) {
                    bar.style.opacity = '1';
                    fill.style.width  = '80%';
                }
            });
        });

        // JAM REALTIME WIB
        function updateRealtimeClock() {
            const now = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', timeZone: 'Asia/Jakarta' };
            const dateEl = document.getElementById('liveDate');
            if (dateEl) dateEl.innerText = now.toLocaleDateString('id-ID', dateOptions);

            const timeOptions = { hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: 'Asia/Jakarta', hour12: false };
            const timeString = now.toLocaleTimeString('en-GB', timeOptions);
            const timeEl = document.getElementById('liveTime');
            if (timeEl) timeEl.innerText = timeString + ' WIB';
        }

        // STATUS BENGKEL REALTIME (TEROPTIMASI SAAT TAB AKTIF)
        async function syncWorkshopStatusLive() {
            if (document.hidden || isSyncingWorkshopStatus) return;
            const indicator = document.getElementById('shopStatusIndicator');
            const text = document.getElementById('shopStatusText');
            if (!indicator || !text) return;

            isSyncingWorkshopStatus = true;
            try {
                const res = await fetch(@json($workshopStatusUrl), {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const data = await res.json();
                const isOpen = Boolean(data.is_open ?? data.open ?? false);

                if (isOpen) {
                    indicator.className = 'w-2.5 h-2.5 rounded-full bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.8)] animate-pulse';
                    text.innerText = 'BUKA';
                    text.className = 'text-xs font-black text-emerald-400';
                } else {
                    indicator.className = 'w-2.5 h-2.5 rounded-full bg-red-500 shadow-[0_0_8px_rgba(239,68,68,0.8)] animate-pulse';
                    text.innerText = 'TUTUP';
                    text.className = 'text-xs font-black text-red-400';
                }
            } catch (e) {
                const hour = parseInt(new Date().toLocaleTimeString('en-GB', { hour: '2-digit', timeZone: 'Asia/Jakarta', hour12: false }), 10);
                const fallbackOpen = (hour >= 8 && hour < 17);
                indicator.className = fallbackOpen
                    ? 'w-2.5 h-2.5 rounded-full bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.8)] animate-pulse'
                    : 'w-2.5 h-2.5 rounded-full bg-red-500 shadow-[0_0_8px_rgba(239,68,68,0.8)] animate-pulse';
                text.innerText = fallbackOpen ? 'BUKA' : 'TUTUP';
                text.className = fallbackOpen ? 'text-xs font-black text-emerald-400' : 'text-xs font-black text-red-400';
            } finally {
                isSyncingWorkshopStatus = false;
            }
        }

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) syncWorkshopStatusLive();
        });

        setInterval(updateRealtimeClock, 1000);
        updateRealtimeClock();
        syncWorkshopStatusLive();
        setInterval(syncWorkshopStatusLive, 15000);
    </script>
    @stack('scripts')
</body>
</html>
