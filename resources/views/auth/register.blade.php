<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>New Challenger Registration - Auto Barito Garage</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:ital,wght@0,500;0,600;0,700;0,800;1,800;1,900&display=swap" rel="stylesheet">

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
                        }
                    }
                }
            }
        </script>
    @endif

    <style>
        .bg-diagonal-stripes {
            background-color: #ffffff;
            background-image: repeating-linear-gradient(
                -45deg,
                #f8fafc,
                #f8fafc 12px,
                #ffffff 12px,
                #ffffff 24px
            );
        }
        .btn-chamfer {
            clip-path: polygon(0 0, 100% 0, 100% calc(100% - 14px), calc(100% - 14px) 100%, 0 100%);
        }
    </style>
</head>
<body class="bg-[#F4F6FA] min-h-screen flex items-center justify-center p-4 sm:p-8 font-sans antialiased text-slate-900">

    <div class="w-full max-w-[440px] bg-diagonal-stripes shadow-[0_20px_50px_rgba(15,23,42,0.10)] border border-slate-200/80 overflow-hidden">
        {{-- Top Racing Accent Bar --}}
        <div class="h-1.5 w-full bg-gradient-to-r from-orange-500 via-amber-400 to-blue-600"></div>

        <div class="p-6 sm:p-8">
            {{-- Telemetry Header --}}
            <div class="flex items-start justify-between text-[10px] font-mono uppercase tracking-widest mb-4">
                <div>
                    <p class="text-slate-400 font-semibold">NEW_USER</p>
                    <p class="text-orange-500 font-bold">REG.MOD</p>
                </div>
                <div class="text-right">
                    <p class="text-slate-400 font-semibold">BARITO_OS</p>
                    <p class="text-cyan-500 font-bold">STANDBY</p>
                </div>
            </div>

            {{-- Brand Logo Resmi --}}
            <div class="flex flex-col items-center text-center mb-6">
                <img src="{{ asset('images/Logo Bengkel.png') }}"
                     alt="Auto Barito Garage"
                     class="h-28 w-auto object-contain mb-3 drop-shadow">

                <h1 class="text-2xl sm:text-[26px] font-black italic tracking-tight text-slate-950 uppercase leading-none">
                    NEW CHALLENGER
                </h1>
                <p class="text-[11px] font-mono font-semibold tracking-[0.22em] text-slate-400 uppercase mt-2">
                    DRIVER REGISTRATION FORM
                </p>
            </div>

            {{-- Global Error Alert --}}
            @if ($errors->any())
                <div class="mb-5 p-3.5 bg-rose-50 border-l-4 border-rose-500 text-rose-700 text-xs space-y-1">
                    <p class="font-bold uppercase tracking-wider">Registrasi Gagal:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Registration Form --}}
            <form action="{{ route('register.store') }}" method="POST" autocomplete="off" class="space-y-4">
                @csrf

                {{-- 1. Nama Pembalap / Pelanggan --}}
                <div>
                    <label for="name" class="block text-[10px] font-extrabold tracking-widest text-slate-700 uppercase mb-1.5">
                        NAMA PEMBALAP / PELANGGAN
                    </label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="Contoh: Budi Pratama"
                        required
                        autofocus
                        class="w-full bg-[#EEF2F7] border-0 border-l-[3px] border-orange-500 px-3.5 py-3 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-orange-500/30 focus:outline-none transition"
                    >
                </div>

                {{-- 2. Transmisi / No. Telp --}}
                <div>
                    <label for="phone" class="block text-[10px] font-extrabold tracking-widest text-slate-700 uppercase mb-1.5">
                        TRANSMISI / NO. TELP
                    </label>
                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        value="{{ old('phone') }}"
                        placeholder="0812-3456-7890"
                        required
                        class="w-full bg-[#EEF2F7] border-0 border-l-[3px] border-orange-500 px-3.5 py-3 text-sm font-mono font-semibold text-slate-900 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-orange-500/30 focus:outline-none transition"
                    >
                </div>

                {{-- 3. Alamat Email --}}
                <div>
                    <label for="email" class="block text-[10px] font-extrabold tracking-widest text-slate-700 uppercase mb-1.5">
                        ALAMAT EMAIL
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="nama@email.com"
                        autocomplete="new-email"
                        required
                        class="w-full bg-[#EEF2F7] border-0 border-l-[3px] border-orange-500 px-3.5 py-3 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-orange-500/30 focus:outline-none transition"
                    >
                </div>

                {{-- 4. Kata Sandi (Auth Key) --}}
                <div>
                    <label for="password" class="block text-[10px] font-extrabold tracking-widest text-slate-700 uppercase mb-1.5">
                        KATA SANDI (AUTH KEY)
                    </label>
                    <div class="relative">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Minimal 6 karakter"
                            autocomplete="new-password"
                            required
                            class="w-full bg-[#EEF2F7] border-0 border-l-[3px] border-orange-500 px-3.5 py-3 pr-16 text-sm font-semibold text-slate-900 placeholder-slate-400 focus:bg-white focus:ring-2 focus:ring-orange-500/30 focus:outline-none transition"
                        >
                        <button
                            type="button"
                            onclick="toggleRegPass()"
                            id="btnTogglePass"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] font-mono font-bold uppercase tracking-wider text-slate-500 hover:text-orange-600"
                        >
                            LIHAT
                        </button>
                    </div>
                </div>

                {{-- Submit Button --}}
                <div class="pt-2">
                    <button
                        type="submit"
                        class="btn-chamfer w-full bg-[#0B1221] hover:bg-slate-800 active:scale-[0.99] text-white font-extrabold text-xs tracking-[0.2em] uppercase py-4 px-6 flex items-center justify-center gap-2.5 shadow-lg shadow-slate-900/20 transition cursor-pointer"
                    >
                        <span>CREATE PROFILE</span>
                        <span class="text-orange-400 text-base leading-none">&rsaquo;</span>
                    </button>
                </div>
            </form>

            {{-- Footer Link to Login --}}
            <div class="mt-6 pt-4 border-t border-slate-200/80 text-center">
                <p class="text-xs text-slate-500">
                    Sudah punya akun driver?
                    <a href="{{ route('login') }}" class="font-bold text-slate-900 hover:text-orange-600 underline underline-offset-4 transition">
                        Masuk ke Portal
                    </a>
                </p>
            </div>
        </div>
    </div>

    <script>
        function toggleRegPass() {
            const input = document.getElementById('password');
            const btn = document.getElementById('btnTogglePass');
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = 'TUTUP';
            } else {
                input.type = 'password';
                btn.textContent = 'LIHAT';
            }
        }
    </script>
</body>
</html>
