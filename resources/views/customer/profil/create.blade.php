@extends('layouts.customer')

@section('title', 'Tambah Kendaraan - Auto Barito Garage')

@push('styles')
<style>
    .hud-cut {
        clip-path: polygon(12px 0, 100% 0, 100% calc(100% - 12px), calc(100% - 12px) 100%, 0 100%, 0 12px);
    }
    .luxury-gold-bar {
        background: linear-gradient(90deg, #92400e 0%, #d97706 25%, #fef08a 50%, #d97706 75%, #0891b2 100%);
    }
    .luxury-gold-text {
        background: linear-gradient(135deg, #fde68a 0%, #f59e0b 50%, #fef3c7 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .obsidian-header {
        background:
            radial-gradient(circle at 90% 10%, rgba(245, 158, 11, 0.16), transparent 45%),
            radial-gradient(circle at 10% 90%, rgba(6, 182, 212, 0.14), transparent 45%),
            linear-gradient(135deg, #070b14 0%, #0f172a 55%, #090d16 100%);
    }
    .hud-showroom-bg {
        background:
            radial-gradient(circle at 80% 12%, rgba(245, 158, 11, 0.15), transparent 42%),
            radial-gradient(circle at 20% 88%, rgba(6, 182, 212, 0.15), transparent 45%),
            linear-gradient(180deg, #090e1a 0%, #050811 100%);
    }
    .plate-embossed {
        background: linear-gradient(180deg, #1e293b 0%, #060913 100%);
        box-shadow:
            inset 0 1px 1px rgba(255, 255, 255, 0.28),
            inset 0 -2px 4px rgba(0, 0, 0, 0.9),
            0 14px 30px rgba(0, 0, 0, 0.65);
    }
    .luxury-card-shadow {
        box-shadow:
            0 20px 45px -15px rgba(15, 23, 42, 0.08),
            0 4px 16px -4px rgba(15, 23, 42, 0.04);
    }
    .custom-scroll::-webkit-scrollbar {
        width: 5px;
    }
    .custom-scroll::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 9999px;
    }
    .custom-scroll::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }
    .custom-scroll::-webkit-scrollbar-thumb:hover {
        background: #475569;
    }
    @keyframes revealStep {
        from {
            opacity: 0;
            transform: translateY(16px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    .animate-reveal {
        animation: revealStep 0.42s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
</style>
@endpush

@section('content')
@php
    $urlGarasi = \Illuminate\Support\Facades\Route::has('customer.garasi')
        ? route('customer.garasi')
        : url('/customer/garasi');

    $urlStore = \Illuminate\Support\Facades\Route::has('customer.kendaraan.store')
        ? route('customer.kendaraan.store')
        : url('/customer/garasi/simpan');

    $dbCatalog = isset($tipeKendaraans) ? collect($tipeKendaraans)->values()->all() : [];

    $oldRoda  = (string) old('jumlah_roda', '');
    $oldWheel = old('wheel_type', $oldRoda === '2' ? 'Roda 2' : ($oldRoda === '4' ? 'Roda 4' : ''));
    $oldBrand = old('brand', '');
    $oldModel = old('vehicle_name', '');
    $oldBody  = old('vehicle_type', '');
    $oldFuel  = old('fuel_type', 'Bensin');
    $oldTrans = old('transmission', 'Automatic (AT / CVT)');
    $oldYear  = old('year', '');
    $oldColor = old('color', 'Putih (Super White)');
    $oldPlate = old('plate_number', '');
@endphp

<div class="max-w-6xl mx-auto space-y-6 pb-20">

    <!-- TOP CONCIERGE NAVIGATION BAR -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ $urlGarasi }}"
           class="group min-h-[42px] px-4 py-2.5 bg-white hover:bg-slate-950 hover:text-amber-300 border border-slate-200/90 hover:border-slate-950 text-xs font-extrabold uppercase tracking-wider text-slate-800 hud-cut transition-all inline-flex items-center gap-2.5 shadow-sm">
            <span class="transition-transform group-hover:-translate-x-0.5">‹</span>
            <span>Kembali ke Garasi</span>
        </a>

        <div class="flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-slate-950 text-slate-200 border border-amber-500/30 shadow-md text-xs font-bold uppercase">
            <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
            <span>Konfigurator Unit • <strong class="text-amber-300">Garasi VIP</strong></span>
        </div>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-950 text-white border border-rose-500/70 shadow-xl space-y-1">
            <p class="text-xs font-black uppercase text-rose-300">Periksa Data Kendaraan:</p>
            <ul class="list-disc list-inside text-xs sm:text-sm text-rose-100">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- ALERT VALIDASI CLIENT-SIDE -->
    <div id="clientValidationAlert" class="hidden p-4 rounded-2xl bg-slate-950 text-white border border-amber-400/80 shadow-xl items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-amber-300 to-amber-500 text-slate-950 font-black flex items-center justify-center shrink-0 shadow">!</span>
            <p id="clientValidationMessage" class="text-xs sm:text-sm font-extrabold tracking-wide"></p>
        </div>
        <button type="button" onclick="document.getElementById('clientValidationAlert').classList.add('hidden')" class="text-amber-300 hover:text-white text-sm font-bold cursor-pointer px-2">✕</button>
    </div>

    <!-- MAIN FORM & SHOWROOM PREVIEW GRID -->
    <form method="POST" action="{{ $urlStore }}" id="unitConfiguratorForm" class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
        @csrf

        <input type="hidden" name="jumlah_roda" id="hiddenJumlahRoda" value="{{ $oldRoda }}">
        <input type="hidden" name="wheel_type" id="hiddenWheelType" value="{{ $oldWheel }}">
        <input type="hidden" name="brand" id="hiddenBrand" value="{{ $oldBrand }}">
        <input type="hidden" name="vehicle_name" id="hiddenVehicleName" value="{{ $oldModel }}">
        <input type="hidden" name="vehicle_type" id="hiddenVehicleType" value="{{ $oldBody }}">
        <input type="hidden" name="fuel_type" id="hiddenFuelType" value="{{ $oldFuel }}">
        <input type="hidden" name="transmission" id="hiddenTransmission" value="{{ $oldTrans }}">
        <input type="hidden" name="year" id="hiddenYear" value="{{ $oldYear }}">
        <input type="hidden" name="color" id="hiddenColor" value="{{ $oldColor }}">

        <!-- KOLOM KIRI: LUXURY CONFIGURATOR -->
        <div class="lg:col-span-8 bg-white rounded-3xl border border-slate-200/80 luxury-card-shadow overflow-hidden">
            <div class="h-1.5 w-full luxury-gold-bar"></div>

            <!-- OBSIDIAN SHOWROOM HEADER BANNER -->
            <div class="obsidian-header px-6 py-7 md:px-8 md:py-8 text-white border-b border-slate-800 space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-white/5 border border-amber-400/25 text-xs font-black uppercase tracking-wider text-amber-300">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                            Registrasi Unit • Auto Barito Garage
                        </span>
                        <h1 class="text-2xl md:text-3xl font-black italic uppercase tracking-tight text-white mt-2.5">
                            DAFTARKAN <span class="luxury-gold-text">UNIT KENDARAAN</span>
                        </h1>
                        <p class="text-xs md:text-sm text-slate-200 mt-1 max-w-xl leading-relaxed">
                            Isi nomor polisi dan pilih kategori roda untuk membuka pilihan merek, model, spesifikasi mesin, dan warna kendaraan.
                        </p>
                    </div>
                </div>

                <!-- 4-STEP TRACKER -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-1 text-xs">
                    <div id="stepPill01" class="px-3 py-2.5 rounded-xl bg-white/10 border border-amber-400/50 text-amber-300 font-black flex items-center justify-between transition-all">
                        <span>01. Kelas</span>
                        <span id="stepDot01" class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                    </div>
                    <div id="stepPill02" class="px-3 py-2.5 rounded-xl bg-white/[0.03] border border-white/10 text-slate-300 font-bold flex items-center justify-between transition-all">
                        <span>02. Model</span>
                        <span id="stepDot02" class="w-2 h-2 rounded-full bg-slate-600"></span>
                    </div>
                    <div id="stepPill03" class="px-3 py-2.5 rounded-xl bg-white/[0.03] border border-white/10 text-slate-300 font-bold flex items-center justify-between transition-all">
                        <span>03. Mesin</span>
                        <span id="stepDot03" class="w-2 h-2 rounded-full bg-slate-600"></span>
                    </div>
                    <div id="stepPill04" class="px-3 py-2.5 rounded-xl bg-white/[0.03] border border-white/10 text-slate-300 font-bold flex items-center justify-between transition-all">
                        <span>04. Finishing</span>
                        <span id="stepDot04" class="w-2 h-2 rounded-full bg-slate-600"></span>
                    </div>
                </div>
            </div>

            <!-- BODY FORM -->
            <div class="p-6 md:p-8 space-y-9">

                <!-- 01 NOMOR POLISI & KELAS KENDARAAN -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-3">
                            <span class="w-7 h-7 rounded-lg bg-slate-950 text-amber-300 border border-amber-500/30 font-mono text-xs font-black flex items-center justify-center">01</span>
                            <h2 class="text-xs md:text-sm font-black uppercase tracking-wider text-slate-950">
                                Nomor Polisi & Kategori Kendaraan <span class="text-rose-500">*</span>
                            </h2>
                        </div>
                        <span class="text-xs font-bold text-slate-500 uppercase">Langkah 1</span>
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <label for="plateInput" class="block text-xs font-black uppercase tracking-wider text-slate-700">
                                Nomor Polisi / Plat Kendaraan <span class="text-rose-500">*</span>
                            </label>
                            <span id="plateRegionHint" class="text-xs font-black text-amber-700 uppercase"></span>
                        </div>
                        <div class="relative">
                            <input type="text"
                                   name="plate_number"
                                   id="plateInput"
                                   value="{{ $oldPlate }}"
                                   placeholder="AB 1842 XY"
                                   required
                                   oninput="syncLivePlate(this.value)"
                                   class="w-full px-4 py-4 rounded-2xl bg-slate-50/80 border border-slate-200/90 focus:bg-white focus:border-slate-950 focus:ring-4 focus:ring-amber-500/10 focus:outline-none font-mono text-lg font-black uppercase tracking-[0.25em] text-slate-950 transition-all">
                            <span class="hidden sm:inline-block absolute right-4 top-1/2 -translate-y-1/2 px-2.5 py-1 rounded-md bg-slate-200/70 text-[11px] font-black text-slate-700 uppercase">
                                Plat Nomor
                            </span>
                        </div>
                    </div>

                    <div class="space-y-2.5 pt-1">
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-700">
                            Pilih Kategori Roda untuk Membuka Pilihan Model <span class="text-rose-500">*</span>
                        </label>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- KARTU RODA 4 -->
                            <button type="button"
                                    id="btnClass4W"
                                    onclick="selectWheelClass('Roda 4')"
                                    class="group p-5 rounded-2xl border-2 border-slate-200/90 bg-white hover:border-slate-950 hover:shadow-xl hover:shadow-slate-900/5 text-left flex items-center justify-between gap-3 transition-all cursor-pointer">
                                <div class="flex items-center gap-3.5">
                                    <div id="iconBox4W" class="w-12 h-12 rounded-2xl bg-slate-100 group-hover:bg-slate-950 border border-slate-200 flex items-center justify-center text-slate-800 group-hover:text-amber-300 shrink-0 transition-colors">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h8l2 5h2v5h-2m-12 0H4v-5h2l2-5zm0 10a2 2 0 100-4 2 2 0 000 4zm8 0a2 2 0 100-4 2 2 0 000 4z"></path>
                                        </svg>
                                    </div>
                                    <div>
                                        <span class="block text-[11px] font-black text-cyan-600 uppercase tracking-wider">Layanan Lengkap</span>
                                        <span class="wheel-title block text-sm font-black text-slate-950 uppercase mt-0.5">Roda Empat (Mobil)</span>
                                        <span class="wheel-sub block text-xs text-slate-600 mt-0.5">Servis Berkala, Cuci & Detailing</span>
                                    </div>
                                </div>
                                <span id="badgeClass4W" class="px-3 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 text-xs font-black uppercase">
                                    Pilih
                                </span>
                            </button>

                            <!-- KARTU RODA 2 -->
                            <button type="button"
                                    id="btnClass2W"
                                    onclick="selectWheelClass('Roda 2')"
                                    class="group p-5 rounded-2xl border-2 border-slate-200/90 bg-white hover:border-slate-950 hover:shadow-xl hover:shadow-slate-900/5 text-left flex items-center justify-between gap-3 transition-all cursor-pointer">
                                <div class="flex items-center gap-3.5">
                                    <div id="iconBox2W" class="w-12 h-12 rounded-2xl bg-slate-100 group-hover:bg-slate-950 border border-slate-200 flex items-center justify-center text-slate-800 group-hover:text-amber-300 shrink-0 transition-colors">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <circle cx="6" cy="17" r="3" stroke-width="2"/>
                                            <circle cx="18" cy="17" r="3" stroke-width="2"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 17l4-7h4l4 7M10 10l2-3h3"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <span class="block text-[11px] font-black text-amber-600 uppercase tracking-wider">Jalur Cuci Cepat</span>
                                        <span class="wheel-title block text-sm font-black text-slate-950 uppercase mt-0.5">Roda Dua (Motor)</span>
                                        <span class="wheel-sub block text-xs text-slate-600 mt-0.5">Cuci Premium & Perawatan Bodi</span>
                                    </div>
                                </div>
                                <span id="badgeClass2W" class="px-3 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 text-xs font-black uppercase">
                                    Pilih
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- PROMPT ELEGAN SEBELUM KLIK RODA 4 / RODA 2 -->
                <div id="wheelSelectionPrompt" class="p-9 rounded-3xl obsidian-header border border-slate-800 text-center space-y-3 shadow-inner">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-white/10 border border-amber-400/30 text-amber-300 flex items-center justify-center shadow-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5"></path>
                        </svg>
                    </div>
                    <h3 class="text-sm sm:text-base font-black uppercase tracking-wider text-white">
                        Pilih Kategori Roda Empat atau Roda Dua
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-300 max-w-md mx-auto leading-relaxed">
                        Katalog merek global, pilihan model, deteksi mesin otomatis, tahun perakitan, dan warna cat eksklusif akan terbuka setelah Anda memilih kategori kendaraan.
                    </p>
                </div>

                <!-- TAHAP 02, 03, 04 (MUNCUL SETELAH PILIH RODA 4 / RODA 2) -->
                <div id="configuratorDetailsWrapper" class="hidden space-y-9">

                    <!-- 02 PILIH MEREK & MODEL KENDARAAN -->
                    <div class="space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-lg bg-slate-950 text-amber-300 border border-amber-500/30 font-mono text-xs font-black flex items-center justify-center">02</span>
                                <h2 class="text-xs md:text-sm font-black uppercase tracking-wider text-slate-950">
                                    Pilih Merek & Model Kendaraan <span class="text-rose-500">*</span>
                                </h2>
                            </div>
                            <span class="text-xs font-bold text-cyan-700 uppercase">Katalog Kendaraan</span>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <div class="relative flex-1">
                                <input type="text"
                                       id="vehicleSearchInput"
                                       oninput="renderBrandAndModelGrid()"
                                       placeholder="Cari cepat merek atau model... (contoh: Fortuner, Zenix, Brio, Scoopy, NMAX)"
                                       class="w-full min-h-[42px] pl-10 pr-4 py-3 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs sm:text-sm font-medium text-slate-800 transition-all">
                                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                            </div>
                            <button type="button" onclick="resetCatalogFilter()" class="min-h-[42px] px-4 py-3 rounded-xl border border-slate-200 hover:bg-slate-950 hover:text-white text-slate-700 text-xs font-bold cursor-pointer transition-colors">
                                ✕ Reset Filter
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="text-slate-500 font-bold uppercase mr-1">Asal Pabrikan:</span>
                            <button type="button" onclick="setRegionFilter('ALL', this)" class="region-pill min-h-[36px] px-3.5 py-1.5 rounded-lg bg-slate-950 text-amber-300 font-black uppercase cursor-pointer">
                                Semua Pabrikan
                            </button>
                            <button type="button" onclick="setRegionFilter('JPN', this)" class="region-pill min-h-[36px] px-3.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold uppercase cursor-pointer">
                                Jepang (JDM)
                            </button>
                            <button type="button" onclick="setRegionFilter('KOR_CHN', this)" class="region-pill min-h-[36px] px-3.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold uppercase cursor-pointer">
                                Korea & China
                            </button>
                            <button type="button" onclick="setRegionFilter('EUR_USA', this)" class="region-pill min-h-[36px] px-3.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold uppercase cursor-pointer">
                                Eropa & Amerika
                            </button>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between text-xs font-black uppercase text-slate-600">
                                <span>A. Klik Merek / Pabrikan</span>
                                <span id="brandCountLabel" class="text-slate-900">0 Pabrikan</span>
                            </div>
                            <div id="brandGridContainer" class="custom-scroll grid grid-cols-2 sm:grid-cols-4 gap-2.5 max-h-56 overflow-y-auto pr-1"></div>
                        </div>

                        <div class="space-y-2 pt-1">
                            <div class="flex items-center justify-between text-xs font-black uppercase text-slate-600">
                                <span>B. Klik Model Kendaraan</span>
                                <span id="modelCountLabel" class="text-amber-700">Pilih Pabrikan di Atas</span>
                            </div>
                            <div id="modelGridContainer" class="custom-scroll grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-60 overflow-y-auto pr-1"></div>
                        </div>

                        <!-- Toggle Input Manual -->
                        <div class="pt-1">
                            <button type="button"
                                    onclick="toggleManualEntryBox()"
                                    class="inline-flex items-center gap-2 text-xs font-bold text-slate-600 hover:text-slate-950 transition-colors cursor-pointer">
                                <span id="manualToggleIcon" class="w-5 h-5 rounded-md bg-slate-100 border border-slate-200 flex items-center justify-center font-black text-slate-800">+</span>
                                <span>Unit tidak ada di katalog? Ketik Merek & Model secara manual</span>
                            </button>

                            <div id="manualEntryBox" class="hidden mt-3 p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5 animate-reveal">
                                <span class="block text-xs font-black uppercase text-slate-700">
                                    Input Unit Custom / Non-Katalog:
                                </span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <input type="text" id="manualBrandInput" placeholder="Ketik Merek (Misal: TOYOTA)" oninput="syncManualInput()" class="min-h-[42px] px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 focus:border-slate-950 focus:outline-none text-xs sm:text-sm font-bold uppercase">
                                    <input type="text" id="manualModelInput" placeholder="Ketik Model (Misal: Kijang Kapsul LGX)" oninput="syncManualInput()" class="min-h-[42px] px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 focus:border-slate-950 focus:outline-none text-xs sm:text-sm font-bold">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 03 SPESIFIKASI BODI, MESIN & TRANSMISI -->
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-lg bg-slate-950 text-amber-300 border border-amber-500/30 font-mono text-xs font-black flex items-center justify-center">03</span>
                                <h2 class="text-xs md:text-sm font-black uppercase tracking-wider text-slate-950">
                                    Spesifikasi Bodi, Mesin & Transmisi
                                </h2>
                            </div>
                            <span id="smartSpecBadge" class="px-3 py-0.5 rounded-full bg-slate-950 text-amber-300 border border-amber-500/30 text-xs font-black uppercase">
                                Deteksi Otomatis
                            </span>
                        </div>

                        <div class="space-y-2">
                            <label class="block text-xs font-black uppercase tracking-wider text-slate-700">
                                A. Tipe Bodi Kendaraan
                            </label>
                            <div id="bodyTypePillsContainer" class="flex flex-wrap gap-2"></div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                            <div class="space-y-2">
                                <label class="block text-xs font-black uppercase tracking-wider text-slate-700">
                                    B. Jenis Mesin / Bahan Bakar
                                </label>
                                <div id="fuelPillsContainer" class="grid grid-cols-2 gap-2"></div>
                            </div>

                            <div class="space-y-2">
                                <label class="block text-xs font-black uppercase tracking-wider text-slate-700">
                                    C. Sistem Transmisi
                                </label>
                                <div id="transmissionPillsContainer" class="grid grid-cols-1 gap-2"></div>
                            </div>
                        </div>
                    </div>

                    <!-- 04 TAHUN PERAKITAN, WARNA CAT & CATATAN TEKNIS -->
                    <div class="space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-lg bg-slate-950 text-amber-300 border border-amber-500/30 font-mono text-xs font-black flex items-center justify-center">04</span>
                                <h2 class="text-xs md:text-sm font-black uppercase tracking-wider text-slate-950">
                                    Tahun Perakitan, Warna & Catatan Teknis <span class="text-rose-500">*</span>
                                </h2>
                            </div>
                            <span class="text-xs font-bold text-slate-500 uppercase">Eksterior & Catatan</span>
                        </div>

                        <!-- 4A. TAHUN PERAKITAN -->
                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="block text-xs font-black uppercase tracking-wider text-slate-700">
                                    A. Tahun Perakitan <span class="text-rose-500">*</span>
                                </label>
                                <span id="yearGenerationBadge" class="hidden px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-300 text-xs font-black text-amber-900 uppercase"></span>
                            </div>

                            <div class="grid grid-cols-4 sm:grid-cols-6 gap-2">
                                @foreach(range(2026, 2015) as $yr)
                                    <button type="button"
                                            data-year="{{ $yr }}"
                                            onclick="selectYear('{{ $yr }}', this)"
                                            class="year-pill min-h-[42px] py-2.5 px-2 rounded-xl border {{ (string)$oldYear === (string)$yr ? 'bg-slate-950 text-amber-300 border-slate-950 font-black shadow-md' : 'bg-white text-slate-800 border-slate-200 hover:border-slate-950 font-bold' }} font-mono text-xs sm:text-sm text-center cursor-pointer transition-all">
                                        {{ $yr }}
                                    </button>
                                @endforeach
                            </div>

                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <span class="text-xs font-bold text-slate-600 uppercase">Tahun Lebih Lama:</span>
                                <select id="fullYearSelect"
                                        onchange="selectYear(this.value, null)"
                                        class="min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-300 bg-slate-50 hover:border-slate-950 font-mono text-xs font-black text-slate-900 cursor-pointer">
                                    <option value="">Pilih Tahun (2014 – 1980)...</option>
                                    @for($y = 2014; $y >= 1980; $y--)
                                        <option value="{{ $y }}" {{ (string)$oldYear === (string)$y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>

                        <!-- 4B. WARNA CAT & FINISHING EXTERIOR -->
                        <div class="space-y-3 pt-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="block text-xs font-black uppercase tracking-wider text-slate-700">
                                    B. Warna Cat Kendaraan & Finishing
                                </label>
                                <span class="text-xs text-slate-500">Menyesuaikan SOP Cuci & Detailing</span>
                            </div>

                            <div id="paintSwatchContainer" class="flex flex-wrap items-center gap-2"></div>

                            <!-- Input Warna Custom -->
                            <div id="customColorBox" class="hidden p-3.5 rounded-2xl bg-slate-50 border border-slate-200 flex flex-wrap items-center gap-3 animate-reveal">
                                <input type="color" id="customColorPicker" value="#d97706" oninput="syncCustomColor()" class="w-10 h-10 rounded-lg border border-slate-300 cursor-pointer bg-transparent">
                                <input type="text" id="customColorNameInput" placeholder="Ketik nama warna (Misal: Nardo Grey / Champagne Gold)" oninput="syncCustomColor()" class="flex-1 min-w-[200px] min-h-[40px] px-3.5 py-2 rounded-xl bg-white border border-slate-200 focus:border-slate-950 focus:outline-none text-xs sm:text-sm font-bold">
                            </div>

                            <!-- Finishing Cat -->
                            <div class="pt-1 flex flex-wrap items-center gap-2">
                                <span class="text-xs font-black uppercase text-slate-600 mr-1">Finishing Cat:</span>
                                @foreach([
                                    ['Glossy / Metalik', 'Standar Kilap'],
                                    ['Matte / Doff', 'Perawatan Khusus Doff'],
                                    ['Full PPF / Wrapping', 'Lapisan Pelindung'],
                                ] as [$fName, $fHint])
                                    <button type="button"
                                            data-finish="{{ $fName }}"
                                            onclick="selectPaintFinish('{{ $fName }}', this)"
                                            class="finish-pill min-h-[38px] px-3.5 py-1.5 rounded-xl border {{ $fName === 'Glossy / Metalik' ? 'border-slate-950 bg-slate-950 text-amber-300 font-black shadow-xs' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-400 font-bold' }} text-xs cursor-pointer transition-all inline-flex items-center gap-1.5">
                                        <span>{{ $fName }}</span>
                                        <span class="text-[11px] opacity-75 hidden sm:inline">• {{ $fHint }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- 4C. ODOMETER & CATATAN PINTAR -->
                        <div class="space-y-3 pt-1">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-4">
                                    <label for="odometerInput" class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1">
                                        Odometer / KM (Opsional)
                                    </label>
                                    <div class="relative">
                                        <input type="text"
                                               id="odometerInput"
                                               inputmode="numeric"
                                               placeholder="45.000"
                                               oninput="formatOdometerInput(this)"
                                               class="w-full min-h-[42px] pl-3.5 pr-10 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none font-mono text-xs sm:text-sm font-black text-slate-900">
                                        <span class="absolute right-3 top-3 font-mono text-xs font-black text-slate-500">KM</span>
                                    </div>
                                </div>

                                <div class="sm:col-span-8">
                                    <label for="notesInput" class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1">
                                        Catatan Khusus Mekanik / Cuci (Opsional)
                                    </label>
                                    <input type="text"
                                           name="notes"
                                           id="notesInput"
                                           value="{{ old('notes') }}"
                                           placeholder="Klik tag cepat di bawah atau ketik catatan unit..."
                                           class="w-full min-h-[42px] px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs sm:text-sm text-slate-800">
                                </div>
                            </div>

                            <!-- 1-Click Quick Tags -->
                            <div class="space-y-1.5">
                                <span class="block text-xs font-bold uppercase tracking-wider text-slate-500">
                                    Klik Tag Cepat untuk Menambahkan ke Catatan:
                                </span>
                                <div id="quickNoteTagsContainer" class="flex flex-wrap gap-1.5"></div>
                            </div>

                            <!-- VIP Primary Machine Toggle -->
                            <label class="flex items-center justify-between gap-3 p-4 rounded-2xl obsidian-header border border-amber-500/30 cursor-pointer hover:border-amber-400 transition-all shadow-md">
                                <div class="flex items-center gap-3">
                                    <input type="checkbox" name="is_primary" value="1" {{ old('is_primary') ? 'checked' : '' }} class="w-4 h-4 accent-amber-400 rounded">
                                    <div>
                                        <span class="block text-xs sm:text-sm font-black uppercase tracking-wide text-amber-300">
                                            Tetapkan sebagai Unit Utama (Primary Machine)
                                        </span>
                                        <span class="block text-xs text-slate-200 mt-0.5">
                                            Otomatis menjadi pilihan pertama saat melakukan reservasi servis maupun cuci.
                                        </span>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-md bg-amber-400/15 border border-amber-400/30 text-xs font-black text-amber-300 uppercase shrink-0">Unit Utama</span>
                            </label>
                        </div>
                    </div>

                    <!-- FOOTER SUBMIT BAR -->
                    <div class="pt-5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div id="formChecklistHint" class="text-xs font-bold text-slate-600">
                            Lengkapi pelat nomor, model & tahun untuk menyimpan.
                        </div>

                        <div class="flex items-center justify-end gap-3">
                            <a href="{{ $urlGarasi }}" class="min-h-[44px] inline-flex items-center px-5 py-3 rounded-xl border border-slate-300 text-xs sm:text-sm font-extrabold text-slate-700 hover:bg-slate-100 transition-colors">
                                Batal
                            </a>
                            <button type="submit"
                                    class="min-h-[46px] px-7 py-3.5 bg-slate-950 hover:bg-amber-500 text-amber-300 hover:text-slate-950 border border-amber-500/40 font-black text-xs sm:text-sm uppercase tracking-wider hud-cut shadow-xl shadow-slate-950/20 transition-all cursor-pointer">
                                ✓ Simpan Unit ke Garasi
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- KOLOM KANAN: STICKY SHOWROOM LIVE PREVIEW -->
        @include('customer.profil.partials.live-preview-hud')

    </form>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/vehicle-catalog.js') }}"></script>
    <script src="{{ asset('js/plat-nomor-indonesia.js') }}"></script>
    @include('customer.profil.partials.configurator-scripts')
@endpush
