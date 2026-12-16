<!DOCTYPE html>
<html lang="id" class="text-[15px]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Akses Portal') — Auto Barito Garage</title>

    <link rel="icon" type="image/png" href="{{ asset('images/Logo Bengkel.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/Logo Bengkel.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/Logo Bengkel.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @elseif (file_exists(public_path('build/manifest.json')))
        @php
            $authManifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        @endphp
        @if (!empty($authManifest['resources/css/app.css']['file']))
            <link rel="stylesheet" href="{{ asset('build/' . $authManifest['resources/css/app.css']['file']) }}">
        @endif
        @if (!empty($authManifest['resources/js/app.js']['file']))
            <script type="module" src="{{ asset('build/' . $authManifest['resources/js/app.js']['file']) }}"></script>
        @endif
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #070B14;
            background-image:
                radial-gradient(circle at 18% 15%, rgba(245, 158, 11, 0.14), transparent 42%),
                radial-gradient(circle at 82% 85%, rgba(37, 99, 235, 0.16), transparent 45%),
                linear-gradient(rgba(255, 255, 255, 0.025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.025) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 36px 36px, 36px 36px;
        }
        .font-hud { font-family: 'Chakra Petch', sans-serif; }
    </style>
    @stack('styles')
</head>
<body class="text-slate-900 font-sans antialiased selection:bg-amber-400 selection:text-slate-950">

    <div class="h-1 w-full bg-gradient-to-r from-slate-900 via-amber-400 to-blue-600 fixed top-0 inset-x-0 z-50"></div>

    <div class="min-h-screen flex flex-col justify-center items-center py-10 px-4">
        @yield('content')
    </div>

    @stack('scripts')
</body>
</html>
