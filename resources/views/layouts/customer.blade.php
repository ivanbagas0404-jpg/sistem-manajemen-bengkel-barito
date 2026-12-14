<!DOCTYPE html>
<html lang="id" class="text-[15px]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Pelanggan') - Auto Barito Garage</title>

    <link rel="icon" type="image/png" href="{{ asset('images/Logo Bengkel.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/Logo Bengkel.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/Logo Bengkel.png') }}">

    {{-- Google Fonts: Plus Jakarta Sans & JetBrains Mono --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Tailwind CSS (Safe Vite Manifest Loader + CDN Fallback) --}}
    @if (file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @elseif (file_exists(public_path('build/manifest.json')))
        @php
            $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        @endphp
        @if (!empty($manifest['resources/css/app.css']['file']))
            <link rel="stylesheet" href="{{ asset('build/' . $manifest['resources/css/app.css']['file']) }}">
        @endif
        @if (!empty($manifest['resources/js/app.js']['file']))
            <script type="module" src="{{ asset('build/' . $manifest['resources/js/app.js']['file']) }}"></script>
        @endif
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                            mono: ['"JetBrains Mono"', 'monospace'],
                        },
                        colors: {
                            barito: {
                                900: '#0F172A',
                                800: '#1E293B',
                                700: '#334155',
                                accent: '#2563EB',
                            }
                        }
                    }
                }
            }
        </script>
    @endif

    <style>
        .barito-showroom-strip {
            background: linear-gradient(90deg, #0f172a 0%, #d97706 30%, #fef08a 50%, #0891b2 80%, #0f172a 100%);
        }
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
                if (localStorage.getItem('ab_customer_font_scale') === 'large') {
                    document.documentElement.classList.remove('text-[15px]');
                    document.documentElement.classList.add('text-[17px]');
                }
            } catch (e) {}
        })();
    </script>

    {{-- Lucide Icons (Non-blocking defer) --}}
    <script src="https://unpkg.com/lucide@latest" defer></script>
    @stack('styles')
</head>
<body class="bg-[#F8FAFC] text-slate-800 font-sans antialiased min-h-screen flex flex-col selection:bg-amber-400 selection:text-slate-950">

    {{-- Showroom Signature Gold-Cyan Accent Line --}}
    <div class="h-1 w-full barito-showroom-strip shrink-0"></div>

    {{-- 1. Top Navbar --}}
    @include('layouts.partials.customer.navbar')

    {{-- 2. Toast / Flash Alert --}}
    @include('layouts.partials.customer.toast')

    {{-- 3. Konten Utama Halaman --}}
    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7">
        {{-- Baris Bantuan Keterbacaan Lintas Usia (Remaja, Dewasa, Lansia) --}}
        <div class="flex flex-wrap items-center justify-between gap-2 mb-5 px-3.5 py-2 rounded-2xl bg-white border border-slate-200/90 shadow-2xs">
            <div class="flex items-center gap-2 text-xs font-bold text-slate-700">
                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                <span>Auto Barito Garage • Portal Layanan & Garasi Digital</span>
            </div>
            <div class="flex items-center gap-1.5" role="group" aria-label="Pengaturan Ukuran Huruf">
                <span class="text-xs font-semibold text-slate-600 mr-1 hidden sm:inline">Ukuran Teks:</span>
                <button type="button"
                        id="btnFontNormal"
                        onclick="setCustomerFontScale('normal')"
                        class="min-h-[34px] px-3 py-1 rounded-xl border text-xs font-extrabold transition-all cursor-pointer">
                    A Normal
                </button>
                <button type="button"
                        id="btnFontLarge"
                        onclick="setCustomerFontScale('large')"
                        class="min-h-[34px] px-3 py-1 rounded-xl border text-xs font-extrabold transition-all cursor-pointer">
                    A+ Besar
                </button>
            </div>
        </div>

        @yield('content')
    </main>

    {{-- 4. Footer --}}
    @include('layouts.partials.customer.footer')

    <script>
        function syncFontScaleButtons(mode) {
            const btnNormal = document.getElementById('btnFontNormal');
            const btnLarge  = document.getElementById('btnFontLarge');
            if (!btnNormal || !btnLarge) return;

            if (mode === 'large') {
                btnLarge.className  = 'min-h-[34px] px-3 py-1 rounded-xl border border-slate-950 bg-slate-950 text-amber-300 text-xs font-black transition-all cursor-pointer';
                btnNormal.className = 'min-h-[34px] px-3 py-1 rounded-xl border border-slate-300 bg-slate-50 text-slate-700 hover:border-slate-950 text-xs font-bold transition-all cursor-pointer';
            } else {
                btnNormal.className = 'min-h-[34px] px-3 py-1 rounded-xl border border-slate-950 bg-slate-950 text-amber-300 text-xs font-black transition-all cursor-pointer';
                btnLarge.className  = 'min-h-[34px] px-3 py-1 rounded-xl border border-slate-300 bg-slate-50 text-slate-700 hover:border-slate-950 text-xs font-bold transition-all cursor-pointer';
            }
        }

        function setCustomerFontScale(mode) {
            const html = document.documentElement;
            if (mode === 'large') {
                html.classList.remove('text-[15px]');
                html.classList.add('text-[17px]');
            } else {
                html.classList.remove('text-[17px]');
                html.classList.add('text-[15px]');
            }
            try {
                localStorage.setItem('ab_customer_font_scale', mode);
            } catch (e) {}
            syncFontScaleButtons(mode);
        }

        document.addEventListener('DOMContentLoaded', function () {
            let currentScale = 'normal';
            try {
                if (localStorage.getItem('ab_customer_font_scale') === 'large') {
                    currentScale = 'large';
                }
            } catch (e) {}
            syncFontScaleButtons(currentScale);

            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
