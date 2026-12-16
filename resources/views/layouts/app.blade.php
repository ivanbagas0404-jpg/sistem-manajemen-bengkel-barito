<!DOCTYPE html>
<html lang="id" class="text-[15px]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Terminal Kasir') — Auto Barito Garage</title>

    <link rel="icon" type="image/png" href="{{ asset('images/Logo Bengkel.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/Logo Bengkel.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/Logo Bengkel.png') }}">

    @include('layouts.partials.kasir.styles')
    <script>
        (function () {
            try {
                if (localStorage.getItem('ab_kasir_font_scale') === 'large') {
                    document.documentElement.classList.remove('text-[15px]');
                    document.documentElement.classList.add('text-[16.5px]');
                }
            } catch (e) {}
        })();
    </script>
    @stack('styles')
</head>
@php
    $isOwnerSupervision = \Illuminate\Support\Facades\Auth::guard('superadmin')->check();
    $kasirUser = \Illuminate\Support\Facades\Auth::guard('kasir')->user()
        ?? ($isOwnerSupervision ? \Illuminate\Support\Facades\Auth::guard('superadmin')->user() : null)
        ?? \Illuminate\Support\Facades\Auth::user();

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
            return (int) \App\Models\SosReport::menunggu()->count();
        } catch (\Throwable $e) {
            return 0;
        }
    });

    $workshopStatusUrl = \Illuminate\Support\Facades\Route::has('workshop.status.live')
        ? route('workshop.status.live')
        : url('/api/workshop-status');
@endphp
<body class="text-slate-800 flex h-screen overflow-hidden antialiased selection:bg-cyan-500 selection:text-white">

    {{-- Top Slim Progress Bar --}}
    <div id="topNavProgressBar" class="fixed top-0 left-0 right-0 h-1 z-[99998] pointer-events-none opacity-0 transition-opacity duration-200">
        <div id="topNavProgressFill" class="h-full w-0 bg-gradient-to-r from-cyan-400 via-blue-500 to-emerald-400 shadow-[0_0_10px_rgba(6,182,212,0.8)] transition-all duration-300 ease-out"></div>
    </div>

    {{-- Global Splash Screen (1x per sesi) --}}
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

    {{-- Backdrop Overlay Sidebar --}}
    <div id="kasirSidebarBackdrop" onclick="closeKasirSidebar()" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-30 hidden xl:hidden transition-opacity duration-300"></div>

    {{-- Sidebar Kasir --}}
    @include('layouts.partials.kasir.sidebar')

    {{-- Main Konten --}}
    <main class="flex-1 flex flex-col min-w-0 h-full bg-[#F8FAFC]">
        @include('layouts.partials.kasir.topbar')

        {{-- Area Konten --}}
        <div class="flex-1 overflow-y-auto overflow-x-hidden p-4 sm:p-6 lg:p-8 relative">
            @include('layouts.partials.kasir.toast')
            @yield('content')
        </div>
    </main>

    @include('layouts.partials.kasir.scripts')
    @stack('scripts')
</body>
</html>
