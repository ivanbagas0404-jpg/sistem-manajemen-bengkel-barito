@extends('layouts.auth')
@section('title', 'Login')

@section('content')
@include('components.loading')

<!-- CSS Khusus Tema "White Racing HUD" -->
<style>
    .bg-racing-stripes {
        background-image: repeating-linear-gradient(
            -45deg,
            transparent,
            transparent 10px,
            rgba(0, 0, 0, 0.02) 10px,
            rgba(0, 0, 0, 0.02) 20px
        );
    }
    .tech-border {
        clip-path: polygon(0 0, calc(100% - 20px) 0, 100% 20px, 100% 100%, 20px 100%, 0 calc(100% - 20px));
    }
    .btn-tech {
        clip-path: polygon(15px 0, 100% 0, 100% calc(100% - 15px), calc(100% - 15px) 100%, 0 100%, 0 15px);
    }
    @keyframes glint {
        0% { transform: translateX(-100%) skewX(-15deg); }
        100% { transform: translateX(200%) skewX(-15deg); }
    }
</style>

<div class="relative z-10 w-full max-w-md">

    <!-- Kartu Utama dengan Sudut Terpotong -->
    <div class="bg-white shadow-[0_20px_60px_rgba(0,0,0,0.15)] border-2 border-slate-100 relative tech-border">

        <!-- Watermark Garis Balap Diagonal -->
        <div class="absolute inset-0 bg-racing-stripes pointer-events-none"></div>

        <!-- Garis Aksen Kecepatan Atas -->
        <div class="h-1.5 w-full bg-gradient-to-r from-cyan-400 via-blue-500 to-orange-500"></div>

        <!-- Header / HUD Panel -->
        <div class="relative px-8 pt-8 pb-4 text-center border-b border-slate-100">
            <div class="absolute top-4 left-5 text-[9px] font-mono text-slate-400 font-bold tracking-widest text-left">
                SYS_AUTH <br> <span class="text-cyan-500">V.2.40_ON</span>
            </div>
            <div class="absolute top-4 right-5 text-[9px] font-mono text-slate-400 font-bold tracking-widest text-right">
                BARITO_OS <br> <span class="text-orange-500">SECURE_LINK</span>
            </div>

            <img src="{{ asset('images/Logo Bengkel.png') }}" alt="Auto Barito Garage" class="w-48 mx-auto drop-shadow-xl hover:scale-105 transition-transform duration-500 relative z-10 mt-5 mb-2">

            <h2 class="text-2xl font-black text-slate-900 tracking-tighter uppercase italic mt-4">Driver Login</h2>
            <p class="text-[10px] text-slate-500 font-bold tracking-[0.3em] uppercase mt-1">Telemetry & Service System</p>
        </div>

        <!-- Form Area -->
        <div class="relative px-8 pb-8 pt-6">

            {{-- Notifikasi Error / Sukses ala HUD --}}
            @if ($errors->any())
                <div class="mb-4 px-3.5 py-2.5 bg-red-50 border-l-4 border-red-500 text-red-700 text-xs font-semibold">
                    <span class="block font-mono text-[9px] uppercase tracking-widest text-red-500">AUTH_REJECTED</span>
                    {{ $errors->first() }}
                </div>
            @endif

            @if (session('success'))
                <div class="mb-4 px-3.5 py-2.5 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 text-xs font-semibold">
                    <span class="block font-mono text-[9px] uppercase tracking-widest text-emerald-600">SYS_OK</span>
                    {{ session('success') }}
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST" class="space-y-5">
                @csrf

                <!-- Field Email Ala Dasbor Mobil -->
                <div class="relative group">
                    <label class="flex justify-between items-end mb-1.5">
                        <span class="text-[10px] font-black text-slate-800 uppercase tracking-widest">Alamat Email</span>
                        <span class="text-[8px] font-mono text-cyan-500 tracking-widest opacity-0 group-hover:opacity-100 transition-opacity">INPUT_REQ</span>
                    </label>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@perusahaan.com" class="w-full px-4 py-3.5 bg-slate-50 border-y border-r border-slate-200 border-l-[5px] border-l-cyan-500 focus:bg-white focus:border-cyan-500 focus:border-l-orange-500 outline-none text-sm transition-all duration-300 font-semibold text-slate-800">
                </div>

                <!-- Field Kata Sandi Ala Dasbor Mobil -->
                <div class="relative group">
                    <label class="flex justify-between items-end mb-1.5">
                        <span class="text-[10px] font-black text-slate-800 uppercase tracking-widest">Kata Sandi</span>
                        <span class="text-[8px] font-mono text-cyan-500 tracking-widest opacity-0 group-hover:opacity-100 transition-opacity">AUTH_KEY</span>
                    </label>
                    <input type="password" name="password" required placeholder="••••••••" class="w-full px-4 py-3.5 bg-slate-50 border-y border-r border-slate-200 border-l-[5px] border-l-cyan-500 focus:bg-white focus:border-cyan-500 focus:border-l-orange-500 outline-none text-sm transition-all duration-300 font-semibold text-slate-800 font-sans">
                </div>

                <!-- Tombol IGNITION START -->
                <button type="submit" class="w-full mt-8 relative group overflow-hidden bg-slate-900 text-white font-black py-4 btn-tech transition-all duration-300 hover:shadow-[0_10px_30px_rgba(249,115,22,0.4)]">
                    <div class="absolute inset-0 w-full h-full bg-gradient-to-r from-transparent via-white/30 to-transparent -translate-x-full group-hover:animate-[glint_0.6s_ease-in-out_forwards] z-20"></div>
                    <div class="absolute inset-0 w-full h-full bg-gradient-to-r from-orange-600 to-red-600 origin-left scale-x-0 group-hover:scale-x-100 transition-transform duration-300 ease-out z-0"></div>

                    <div class="relative z-10 flex justify-center items-center gap-3 text-sm tracking-[0.3em]">
                        IGNITION START
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 5l7 7-7 7M5 5l7 7-7 7"></path></svg>
                    </div>
                </button>
            </form>

            <!-- Status Indikator Bawah -->
            <div class="mt-6 pt-5 border-t border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-2 h-2 rounded-full bg-cyan-500 animate-pulse shadow-[0_0_8px_#06b6d4]"></div>
                    <span class="text-[9px] font-mono text-slate-500 tracking-[0.2em] uppercase font-bold">Auto-Routing Active</span>
                </div>
                <div class="text-[9px] font-mono text-slate-400">#001_SYSTEM</div>
            </div>
        </div>
    </div>

    <!-- Teks Navigasi Bawah ala Menu Game -->
    <div class="mt-6 text-center text-xs text-slate-600 font-bold tracking-widest uppercase relative z-10">
        Belum terdaftar?
        <a href="{{ url('/register') }}" class="text-orange-600 hover:text-orange-700 transition-colors ml-1 relative after:content-[''] after:absolute after:-bottom-1 after:left-0 after:w-full after:h-[2px] after:bg-orange-600 after:scale-x-0 hover:after:scale-x-100 after:transition-transform after:origin-left">
            Registrasi Pit Stop
        </a>
    </div>
</div>
@endsection
