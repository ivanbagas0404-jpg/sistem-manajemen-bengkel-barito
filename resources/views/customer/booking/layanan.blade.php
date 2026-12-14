@extends('layouts.customer')

@section('title', 'Pilih Layanan - Auto Barito Garage')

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
    @php
        $wsHours      = $workshopHours ?? \App\Http\Controllers\SuperAdmin\MonitoringController::getWorkshopHours();
        $wsStatus     = $workshopStatus ?? \App\Http\Controllers\SuperAdmin\MonitoringController::evaluateOperatingStatus();
        $quotaToday   = $todayQuota ?? \App\Services\DailyQuotaService::getQuotaForDate(now('Asia/Jakarta')->toDateString());
        $openTime     = $wsHours['jam_buka'] ?? '08:00';
        $closeTime    = $wsHours['jam_tutup'] ?? '17:00';
        $isGarageOpen = (bool) ($wsStatus['is_open'] ?? true);
    @endphp

    <div class="max-w-6xl mx-auto space-y-6 pb-12">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('customer.dashboard') }}"
               class="inline-flex items-center gap-2 min-h-[44px] px-4 py-2 bg-white border border-slate-300 hover:border-slate-900 hover:bg-slate-900 hover:text-white text-xs sm:text-sm font-extrabold uppercase tracking-wider text-slate-800 shadow-sm hud-btn transition-all">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
                <span>Kembali ke Dashboard</span>
            </a>

            <div class="flex items-center gap-2 text-xs sm:text-sm font-bold text-slate-600">
                <span class="w-2.5 h-2.5 rounded-full bg-cyan-500 animate-pulse"></span>
                <span>Langkah 1 dari 2:</span>
                <span class="text-slate-950 font-extrabold">Pilih Kendaraan &amp; Paket Layanan</span>
            </div>
        </div>

        <div class="relative carbon-bg text-white shadow-xl border border-slate-800 overflow-hidden hud-cut">
            <div class="h-1.5 w-full bg-gradient-to-r from-cyan-400 via-blue-600 to-orange-500"></div>

            <div class="p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-cyan-500/15 border border-cyan-400/30 text-cyan-300 text-xs font-extrabold uppercase tracking-wider">
                            <i data-lucide="layers" class="w-3.5 h-3.5"></i>
                            Katalog Layanan Bengkel
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 {{ $isGarageOpen ? 'bg-emerald-500/15 border-emerald-400/30 text-emerald-300' : 'bg-amber-500/15 border-amber-400/30 text-amber-300' }} border text-xs font-extrabold uppercase">
                            <span class="w-2 h-2 rounded-full {{ $isGarageOpen ? 'bg-emerald-400 animate-ping' : 'bg-amber-400' }}"></span>
                            {{ $isGarageOpen ? 'Bengkel Buka & Terhubung ke Kasir' : 'Reservasi Online Tetap Aktif 24 Jam' }}
                        </span>
                    </div>

                    <h1 class="text-2xl sm:text-4xl font-black italic uppercase tracking-tight leading-tight">
                        Pilih Paket <span class="text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 to-blue-400">Layanan Bengkel</span>
                    </h1>

                    <p class="text-xs sm:text-sm text-slate-200 max-w-2xl leading-relaxed">
                        Pilih unit kendaraan dari Garasi Profil Anda, lalu tentukan paket perawatan yang diinginkan. Pesanan langsung tercatat otomatis di antrean Kasir Auto Barito Garage.
                    </p>

                    <div class="pt-1 flex flex-wrap items-center gap-2.5 text-xs font-bold">
                        <span class="px-3 py-1.5 rounded-lg bg-white/10 border border-white/15 text-slate-100">
                            Slot Servis Hari Ini: <strong class="font-mono text-cyan-300">{{ $quotaToday['sisa_servis'] ?? 0 }}/{{ $quotaToday['kuota_servis'] ?? 0 }}</strong>
                        </span>
                        <span class="px-3 py-1.5 rounded-lg bg-white/10 border border-white/15 text-slate-100">
                            Slot Combo Hari Ini: <strong class="font-mono text-amber-300">{{ $quotaToday['sisa_kombo'] ?? 0 }}/{{ $quotaToday['kuota_kombo'] ?? 0 }}</strong>
                        </span>
                        <span class="px-3 py-1.5 rounded-lg bg-white/10 border border-white/15 text-slate-100">
                            Cuci Kendaraan: <strong class="font-mono text-emerald-300">TERSEDIA</strong>
                        </span>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row lg:flex-col items-stretch sm:items-center lg:items-end gap-2.5 shrink-0">
                    <a href="{{ route('customer.kendaraan.create') }}"
                       class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-3 bg-white/10 hover:bg-cyan-500 hover:text-slate-950 border border-white/20 hover:border-cyan-400 text-white text-xs sm:text-sm font-black uppercase tracking-wider hud-btn transition-all">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                        <span>Tambah Unit Lain</span>
                    </a>
                    <span class="font-mono text-xs text-slate-300 font-bold text-center lg:text-right">
                        OPERASIONAL: {{ $openTime }} – {{ $closeTime }} WIB
                    </span>
                </div>
            </div>
        </div>

        @include('customer.booking.partials.vehicle-selector')

        @include('customer.booking.partials.service-cards')

    </div>
@endsection
