@extends('layouts.customer')

@section('title', 'Pilih Layanan')

@push('styles')
<style>
    .hud-cut {
        clip-path: polygon(0 0, calc(100% - 18px) 0, 100% 18px, 100% 100%, 18px 100%, 0 calc(100% - 18px));
    }
    .hud-btn {
        clip-path: polygon(10px 0, 100% 0, 100% calc(100% - 10px), calc(100% - 10px) 100%, 0 100%, 0 10px);
    }
    .carbon-bg {
        background-color: #070b14;
        background-image:
            radial-gradient(circle at 88% 18%, rgba(6, 182, 212, 0.26), transparent 45%),
            radial-gradient(circle at 12% 92%, rgba(249, 115, 22, 0.18), transparent 42%),
            linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
        background-size: 100% 100%, 100% 100%, 22px 22px, 22px 22px;
    }
</style>
@endpush

@section('content')
    <div class="max-w-6xl mx-auto space-y-6">

        {{-- Top Bar: 1 Tombol Kembali Tunggal --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('customer.dashboard') }}"
               class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 hover:border-slate-900 hover:bg-slate-900 hover:text-white text-xs font-extrabold uppercase tracking-wider text-slate-800 shadow-sm hud-btn transition-all">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
                <span>Kembali ke Dashboard</span>
            </a>

            <div class="flex items-center gap-2 text-[11px] font-mono font-bold text-slate-500">
                <span class="w-2 h-2 rounded-full bg-cyan-500 animate-pulse"></span>
                <span>STAGE_01 //</span>
                <span class="text-slate-900">SELECT_SERVICE_PACKAGE</span>
            </div>
        </div>

        {{-- Hero Banner Showroom HUD --}}
        <div class="relative carbon-bg text-white shadow-xl border border-slate-800 overflow-hidden hud-cut">
            <div class="h-1.5 w-full bg-gradient-to-r from-cyan-400 via-blue-600 to-orange-500"></div>

            <div class="p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-cyan-500/15 border border-cyan-400/30 text-cyan-300 font-mono text-[10px] font-bold uppercase tracking-widest">
                            <i data-lucide="layers" class="w-3 h-3"></i>
                            STEP 1 OF 2 // SERVICE CATALOG
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 font-mono text-[10px] font-bold uppercase">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                            CASHIER_SYNC_ACTIVE
                        </span>
                    </div>

                    <h1 class="text-2xl sm:text-4xl font-black italic uppercase tracking-tight leading-none">
                        Pilih Paket <span class="text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 to-blue-500">Layanan Bengkel</span>
                    </h1>

                    <p class="text-xs sm:text-sm text-slate-300 max-w-2xl leading-relaxed">
                        Tentukan unit kendaraan Anda dari Garasi Profil, lalu pilih paket perawatan yang diinginkan. Seluruh pesanan langsung tersinkron ke antrean Kasir Auto Barito Garage.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row lg:flex-col items-stretch sm:items-center lg:items-end gap-2.5 shrink-0">
                    <a href="{{ route('customer.kendaraan.create') }}"
                       class="inline-flex items-center justify-center gap-2 px-5 py-3 bg-white/10 hover:bg-cyan-500 hover:text-slate-950 border border-white/20 hover:border-cyan-400 text-white text-xs font-black uppercase tracking-wider hud-btn transition-all">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                        <span>Tambah Unit Lain</span>
                    </a>
                    <span class="font-mono text-[10px] text-slate-400 text-center lg:text-right">
                        OPERASIONAL: 08.00 – 17.00 WIB
                    </span>
                </div>
            </div>
        </div>

        {{-- Partial 1: Pemilih Unit Kendaraan --}}
        @include('customer.booking.partials.vehicle-selector')

        {{-- Partial 2: Daftar Kartu Paket Layanan --}}
        @include('customer.booking.partials.service-cards')

    </div>
@endsection
