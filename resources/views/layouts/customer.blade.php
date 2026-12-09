<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Pelanggan') - Auto Barito Garage</title>

    {{-- Google Fonts: Plus Jakarta Sans & JetBrains Mono --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Tailwind CSS (Vite jika tersedia, fallback CDN agar langsung jalan) --}}
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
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

    {{-- Lucide Icons --}}
    <script src="https://unpkg.com/lucide@latest"></script>
    @stack('styles')
</head>
<body class="bg-[#F8FAFC] text-slate-800 font-sans antialiased min-h-screen flex flex-col">

    {{-- 1. Top Navbar --}}
    @include('layouts.partials.customer.navbar')

    {{-- 2. Toast / Flash Alert --}}
    @include('layouts.partials.customer.toast')

    {{-- 3. Konten Utama Halaman --}}
    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7">
        @yield('content')
    </main>

    {{-- 4. Footer --}}
    @include('layouts.partials.customer.footer')

    <script>
        lucide.createIcons();
    </script>
    @stack('scripts')
</body>
</html>
