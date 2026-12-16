<!DOCTYPE html>
<html lang="id" class="text-[15px]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Super Admin') — Auto Barito Garage</title>

    <link rel="icon" type="image/png" href="{{ asset('images/Logo Bengkel.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/Logo Bengkel.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/Logo Bengkel.png') }}">

    @include('layouts.partials.superadmin.styles')
    <style>
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
    <script>
        (function () {
            try {
                if (localStorage.getItem('ab_superadmin_font_scale') === 'large') {
                    document.documentElement.classList.remove('text-[15px]');
                    document.documentElement.classList.add('text-[16.5px]');
                }
            } catch (e) {}
        })();
    </script>
    @stack('styles')
</head>
<body class="text-slate-900 antialiased selection:bg-amber-400 selection:text-slate-950 pb-20 lg:pb-0">

    {{-- Top Slim Progress Bar --}}
    <div id="saTopProgressBar" class="fixed top-0 left-0 right-0 h-1 z-[99998] pointer-events-none opacity-0 transition-opacity duration-200">
        <div id="saTopProgressFill" class="h-full w-0 bg-gradient-to-r from-amber-500 via-yellow-300 to-blue-500 shadow-[0_0_12px_rgba(245,158,11,0.85)] transition-all duration-300 ease-out"></div>
    </div>

    {{-- Backdrop Mobile --}}
    <div id="sidebarBackdrop" onclick="toggleSuperadminSidebar()"
         class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-30 hidden lg:hidden"></div>

    {{-- Sidebar Obsidian Dark + Royal Gold --}}
    @include('layouts.partials.superadmin.sidebar')

    {{-- Main Area --}}
    <div class="lg:pl-72 min-h-screen flex flex-col">
        @include('layouts.partials.superadmin.topbar')

        {{-- Flash Alert --}}
        @if (session('success') || session('warning') || session('error') || $errors->any())
            <div class="px-4 lg:px-8 pt-4 max-w-[1640px] w-full mx-auto space-y-2">
                @if (session('success'))
                    <div role="status" class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-950 text-xs md:text-sm font-bold flex items-center justify-between shadow-xs">
                        <span class="flex items-center gap-2.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                            <span>{{ session('success') }}</span>
                        </span>
                        <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup Notifikasi" class="min-w-[34px] min-h-[34px] text-emerald-800 hover:text-emerald-950 font-black ml-3 cursor-pointer">✕</button>
                    </div>
                @endif
                @if (session('warning'))
                    <div role="status" class="p-3.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-950 text-xs md:text-sm font-bold flex items-center justify-between shadow-xs">
                        <span class="flex items-center gap-2.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                            <span>{{ session('warning') }}</span>
                        </span>
                        <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup Peringatan" class="min-w-[34px] min-h-[34px] text-amber-800 hover:text-amber-950 font-black ml-3 cursor-pointer">✕</button>
                    </div>
                @endif
                @if (session('error'))
                    <div role="alert" class="p-3.5 rounded-xl bg-rose-50 border border-rose-300 text-rose-950 text-xs md:text-sm font-bold flex items-center justify-between shadow-xs">
                        <span>{{ session('error') }}</span>
                        <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup Peringatan" class="min-w-[34px] min-h-[34px] text-rose-800 hover:text-rose-950 font-black ml-3 cursor-pointer">✕</button>
                    </div>
                @endif
                @if ($errors->any())
                    <div role="alert" class="p-3.5 rounded-xl bg-rose-50 border border-rose-300 text-rose-950 text-xs md:text-sm font-bold flex items-start justify-between gap-3 shadow-xs">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                        <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup Daftar Error" class="min-w-[34px] min-h-[34px] text-rose-800 hover:text-rose-950 font-black shrink-0 cursor-pointer">✕</button>
                    </div>
                @endif
            </div>
        @endif

        <main class="flex-1 px-4 lg:px-8 py-6 max-w-[1640px] w-full mx-auto">
            @yield('content')
        </main>
    </div>

    {{-- Mobile Bottom Quick-Dock --}}
    @include('layouts.partials.superadmin.mobile-dock')

    {{-- Executive Command Palette Modal (Ctrl+K / Cmd+K) --}}
    @include('layouts.partials.superadmin.command-palette')

    {{-- Modal Panduan Interaktif --}}
    @includeIf('superadmin.partials.tutorial-modal')

    @include('layouts.partials.superadmin.scripts')
    @stack('scripts')
</body>
</html>
