@extends('layouts.app')
@section('title', 'Registrasi Walk-In Kasir')

@section('content')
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
        width: 6px;
    }
    .custom-scroll::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 9999px;
    }
    .custom-scroll::-webkit-scrollbar-thumb {
        background: #94a3b8;
        border-radius: 9999px;
    }
    .custom-scroll::-webkit-scrollbar-thumb:hover {
        background: #475569;
    }
    @keyframes revealStep {
        from {
            opacity: 0;
            transform: translateY(14px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    .animate-reveal {
        animation: revealStep 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
</style>

@php
    $dbCatalog       = isset($tipeKendaraans) ? collect($tipeKendaraans)->values()->all() : [];
    $daftarLayanan   = isset($layanans) ? collect($layanans) : collect();
    $existingUnits   = isset($registeredUnits) ? collect($registeredUnits)->values()->all() : [];
    $quotaToday      = $todayQuota ?? \App\Services\DailyQuotaService::getQuotaForDate(now('Asia/Jakarta')->toDateString());

    $isWorkshopOpen  = (bool) ($quotaToday['is_open'] ?? true);
    $sisaServis      = (int) ($quotaToday['sisa_servis'] ?? 0);
    $sisaKombo       = (int) ($quotaToday['sisa_kombo'] ?? 0);
    $terpakaiCuci    = (int) ($quotaToday['terpakai_cuci'] ?? 0);

    $canCuci         = (bool) ($quotaToday['can_accept_cuci'] ?? $isWorkshopOpen);
    $canServis       = (bool) ($quotaToday['can_accept_servis'] ?? ($isWorkshopOpen && $sisaServis > 0));
    $canKombo        = (bool) ($quotaToday['can_accept_kombo'] ?? ($isWorkshopOpen && $sisaKombo > 0));

    $defaultServiceChoice = $canCuci ? 'Cuci' : ($canServis ? 'Servis' : ($canKombo ? 'Kombo' : 'Cuci'));

    $oldWheel   = old('wheel_type', '');
    $oldBrand   = old('brand', '');
    $oldModel   = old('vehicle_name', '');
    $oldBody    = old('vehicle_type', '');
    $oldFuel    = old('fuel_type', 'Bensin');
    $oldTrans   = old('transmission', 'Automatic (AT / CVT)');
    $oldYear    = old('year', '');
    $oldColor   = old('color', 'Putih (Super White)');
    $oldPlate   = old('plate_number', '');
    $oldService = old('booking_type', $defaultServiceChoice);
    $maxYear    = max(2026, (int) now('Asia/Jakarta')->year);
@endphp

<div class="max-w-[1650px] mx-auto space-y-6 pb-16">

    <!-- TOP CONCIERGE BAR -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 px-4 py-2 rounded-full bg-slate-950 text-slate-200 border border-amber-500/40 shadow-md font-mono text-xs font-bold tracking-wider uppercase">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-pulse"></span>
            <span>WALK-IN CONCIERGE // <strong class="text-amber-300">BANTUAN PELANGGAN LANGSUNG</strong></span>
        </div>

        <button type="button" onclick="openWalkinTutorial()" class="min-h-[44px] px-4 py-2.5 rounded-xl bg-slate-950 hover:bg-amber-400 text-amber-300 hover:text-slate-950 border border-amber-500/50 text-xs md:text-sm font-black tracking-wide transition-all shadow-sm flex items-center gap-2.5 cursor-pointer active:scale-95">
            <span class="w-6 h-6 rounded-full bg-amber-400 text-slate-950 font-black flex items-center justify-center text-xs">?</span>
            Panduan Walk-In Concierge
        </button>
    </div>

    <!-- BANNER KUOTA HARIAN LIVE (TERSINKRON DENGAN SUPER ADMIN MENU 03) -->
    <x-daily-quota-banner />

    @if(session('error'))
        <div role="alert" class="p-4 rounded-2xl bg-rose-950 text-white border border-rose-500/80 shadow-xl flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-rose-600 text-white font-black flex items-center justify-center shrink-0">!</span>
            <div>
                <p class="text-xs font-mono font-black uppercase text-rose-200">PENDAFTARAN DITAHAN SISTEM KUOTA / OPERASIONAL:</p>
                <p class="text-xs md:text-sm text-rose-100 mt-0.5">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div role="alert" class="p-4 rounded-2xl bg-rose-950 text-white border border-rose-500/80 shadow-xl space-y-1">
            <p class="text-xs font-mono font-black uppercase text-rose-200">PERIKSA DATA REGISTRASI WALK-IN:</p>
            <ul class="list-disc list-inside text-xs md:text-sm text-rose-100">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- ALERT VALIDASI CLIENT-SIDE -->
    <div id="clientValidationAlert" role="alert" class="hidden p-4 rounded-2xl bg-slate-950 text-white border-2 border-amber-400 shadow-xl items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-amber-300 to-amber-500 text-slate-950 font-black flex items-center justify-center shrink-0 shadow">!</span>
            <p id="clientValidationMessage" class="text-xs md:text-sm font-extrabold tracking-wide"></p>
        </div>
        <button type="button" onclick="document.getElementById('clientValidationAlert').classList.add('hidden')" class="min-w-[40px] min-h-[40px] text-amber-300 hover:text-white text-sm font-black cursor-pointer">✕</button>
    </div>

    <!-- MAIN FORM & SHOWROOM LIVE TICKET PREVIEW GRID -->
    <form method="POST" action="{{ route('cashier.booking.store') }}" id="walkinConfiguratorForm" class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
        @csrf

        <input type="hidden" name="wheel_type" id="hiddenWheelType" value="{{ $oldWheel }}">
        <input type="hidden" name="brand" id="hiddenBrand" value="{{ $oldBrand }}">
        <input type="hidden" name="vehicle_name" id="hiddenVehicleName" value="{{ $oldModel }}">
        <input type="hidden" name="vehicle_type" id="hiddenVehicleType" value="{{ $oldBody }}">
        <input type="hidden" name="fuel_type" id="hiddenFuelType" value="{{ $oldFuel }}">
        <input type="hidden" name="transmission" id="hiddenTransmission" value="{{ $oldTrans }}">
        <input type="hidden" name="year" id="hiddenYear" value="{{ $oldYear }}">
        <input type="hidden" name="color" id="hiddenColor" value="{{ $oldColor }}">

        <!-- KOLOM KIRI: BESPOKE WALK-IN & VEHICLE CONFIGURATOR (8 Kolom) -->
        <div class="lg:col-span-8 bg-white rounded-3xl border border-slate-200 luxury-card-shadow overflow-hidden">
            <div class="h-1.5 w-full luxury-gold-bar"></div>

            <!-- OBSIDIAN HEADER BANNER -->
            <div class="obsidian-header px-6 py-7 md:px-8 md:py-8 text-white border-b border-slate-800 space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-lg bg-white/10 border border-amber-400/35 font-mono text-xs font-black uppercase tracking-wider text-amber-300">
                            <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                            AUTO BARITO CONCIERGE // WALK-IN DESK
                        </span>
                        <h1 class="text-2xl md:text-3xl font-black italic uppercase tracking-tight text-white mt-2.5">
                            REGISTRASI <span class="luxury-gold-text">UNIT & LAYANAN WALK-IN</span>
                        </h1>
                        <p class="text-xs md:text-sm text-slate-200 mt-1.5 max-w-2xl leading-relaxed">
                            Bantu pelanggan yang datang langsung (termasuk pelanggan lansia atau tanpa aplikasi) untuk mendaftarkan spesifikasi kendaraan serta memilih layanan bengkel secara presisi.
                        </p>
                    </div>
                </div>

                <!-- 5-STEP LUXURY TELEMETRY TRACKER -->
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 pt-1 font-mono text-xs">
                    <div id="stepPill01" class="px-3 py-2.5 rounded-xl bg-white/15 border border-amber-400/60 text-amber-200 font-black flex items-center justify-between transition-all">
                        <span>01. KELAS</span>
                        <span id="stepDot01" class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                    </div>
                    <div id="stepPill02" class="px-3 py-2.5 rounded-xl bg-white/[0.05] border border-white/15 text-slate-300 font-bold flex items-center justify-between transition-all">
                        <span>02. MODEL</span>
                        <span id="stepDot02" class="w-2 h-2 rounded-full bg-slate-500"></span>
                    </div>
                    <div id="stepPill03" class="px-3 py-2.5 rounded-xl bg-white/[0.05] border border-white/15 text-slate-300 font-bold flex items-center justify-between transition-all">
                        <span>03. MESIN</span>
                        <span id="stepDot03" class="w-2 h-2 rounded-full bg-slate-500"></span>
                    </div>
                    <div id="stepPill04" class="px-3 py-2.5 rounded-xl bg-white/[0.05] border border-white/15 text-slate-300 font-bold flex items-center justify-between transition-all">
                        <span>04. WARNA</span>
                        <span id="stepDot04" class="w-2 h-2 rounded-full bg-slate-500"></span>
                    </div>
                    <div id="stepPill05" class="col-span-2 sm:col-span-1 px-3 py-2.5 rounded-xl bg-white/[0.05] border border-white/15 text-slate-300 font-bold flex items-center justify-between transition-all">
                        <span>05. LAYANAN</span>
                        <span id="stepDot05" class="w-2 h-2 rounded-full bg-slate-500"></span>
                    </div>
                </div>
            </div>

            <!-- BODY FORM -->
            <div class="p-6 md:p-8 space-y-9">

                <!-- 01 NOMOR POLISI & KATEGORI KENDARAAN -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-lg bg-slate-950 text-amber-300 border border-amber-500/40 font-mono text-xs font-black flex items-center justify-center">01</span>
                            <h2 class="text-sm md:text-base font-black uppercase tracking-wider text-slate-950">
                                NOMOR POLISI & KATEGORI KENDARAAN <span class="text-rose-600">*</span>
                            </h2>
                        </div>
                        <span class="font-mono text-xs font-bold text-slate-600 uppercase tracking-wider">PLAT & KELAS</span>
                    </div>

                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <label for="plateInput" class="block font-mono text-xs font-black uppercase tracking-wider text-slate-800">
                                NOMOR POLISI / PLAT KENDARAAN <span class="text-rose-600">*</span>
                            </label>
                            <span id="plateRegionHint" class="font-mono text-xs font-black text-amber-800 uppercase"></span>
                        </div>
                        <div class="relative">
                            <input type="text"
                                   name="plate_number"
                                   id="plateInput"
                                   value="{{ $oldPlate }}"
                                   placeholder="AB 1842 XY"
                                   required
                                   oninput="syncLivePlate(this.value)"
                                   class="min-h-[54px] w-full px-4 py-3.5 rounded-2xl bg-slate-50 border-2 border-slate-300 focus:bg-white focus:border-slate-950 focus:ring-4 focus:ring-amber-500/15 focus:outline-none font-mono text-lg md:text-xl font-black uppercase tracking-[0.22em] text-slate-950 transition-all">
                            <span class="hidden sm:inline-block absolute right-4 top-1/2 -translate-y-1/2 px-2.5 py-1 rounded-md bg-slate-200 font-mono text-xs font-black text-slate-700 uppercase">
                                PLAT ID
                            </span>
                        </div>

                        <!-- SMART AUTO-LOOKUP PELANGGAN LAMA (MEMBANTU LANSIA / REPEAT CUSTOMER) -->
                        <div id="existingUnitMatchBanner" class="hidden mt-3 p-4 rounded-2xl bg-emerald-50 border-2 border-emerald-400 items-center justify-between gap-3 animate-reveal">
                            <div class="flex items-center gap-3">
                                <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white font-black text-sm flex items-center justify-center shrink-0">✓</span>
                                <div>
                                    <p class="text-xs md:text-sm font-black text-emerald-950" id="existingUnitTitle">Kendaraan Pernah Terdaftar!</p>
                                    <p class="text-xs font-semibold text-emerald-800" id="existingUnitSubtitle">-</p>
                                </div>
                            </div>
                            <button type="button" onclick="applyMatchedExistingUnit()" class="min-h-[44px] px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-black uppercase tracking-wider shrink-0 cursor-pointer shadow-sm">
                                Isi Otomatis Data Unit
                            </button>
                        </div>
                    </div>

                    <div class="space-y-2.5 pt-1">
                        <label class="block font-mono text-xs font-black uppercase tracking-wider text-slate-800">
                            PILIH KATEGORI RODA UNTUK MEMBUKA KONFIGURATOR <span class="text-rose-600">*</span>
                        </label>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- KARTU RODA 4 -->
                            <button type="button"
                                    id="btnClass4W"
                                    onclick="selectWheelClass('Roda 4')"
                                    class="group min-h-[82px] p-5 rounded-2xl border-2 border-slate-300 bg-white hover:border-slate-950 hover:shadow-xl hover:shadow-slate-900/5 text-left flex items-center justify-between gap-3 transition-all cursor-pointer">
                                <div class="flex items-center gap-3.5">
                                    <div id="iconBox4W" class="w-12 h-12 rounded-2xl bg-slate-100 group-hover:bg-slate-950 border border-slate-300 flex items-center justify-center text-slate-800 group-hover:text-amber-300 shrink-0 transition-colors">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h8l2 5h2v5h-2m-12 0H4v-5h2l2-5zm0 10a2 2 0 100-4 2 2 0 000 4zm8 0a2 2 0 100-4 2 2 0 000 4z"></path>
                                        </svg>
                                    </div>
                                    <div>
                                        <span class="block font-mono text-xs font-black text-cyan-700 uppercase tracking-wider">4W • FULL SERVICE</span>
                                        <span class="wheel-card-title block text-sm md:text-base font-black text-slate-950 uppercase mt-0.5">RODA EMPAT (MOBIL)</span>
                                        <span class="wheel-card-desc block text-xs text-slate-600 mt-0.5">Mendukung Cuci, Servis & Kombo</span>
                                    </div>
                                </div>
                                <span id="badgeClass4W" class="px-3 py-1 rounded-lg border border-slate-300 bg-slate-50 text-slate-700 font-mono text-xs font-black uppercase">
                                    PILIH
                                </span>
                            </button>

                            <!-- KARTU RODA 2 -->
                            <button type="button"
                                    id="btnClass2W"
                                    onclick="selectWheelClass('Roda 2')"
                                    class="group min-h-[82px] p-5 rounded-2xl border-2 border-slate-300 bg-white hover:border-slate-950 hover:shadow-xl hover:shadow-slate-900/5 text-left flex items-center justify-between gap-3 transition-all cursor-pointer">
                                <div class="flex items-center gap-3.5">
                                    <div id="iconBox2W" class="w-12 h-12 rounded-2xl bg-slate-100 group-hover:bg-slate-950 border border-slate-300 flex items-center justify-center text-slate-800 group-hover:text-amber-300 shrink-0 transition-colors">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <circle cx="6" cy="17" r="3" stroke-width="2"/>
                                            <circle cx="18" cy="17" r="3" stroke-width="2"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 17l4-7h4l4 7M10 10l2-3h3"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <span class="block font-mono text-xs font-black text-amber-700 uppercase tracking-wider">2W • EXPRESS WASH</span>
                                        <span class="wheel-card-title block text-sm md:text-base font-black text-slate-950 uppercase mt-0.5">RODA DUA (MOTOR)</span>
                                        <span class="wheel-card-desc block text-xs text-slate-600 mt-0.5">Khusus Layanan Cuci Kendaraan</span>
                                    </div>
                                </div>
                                <span id="badgeClass2W" class="px-3 py-1 rounded-lg border border-slate-300 bg-slate-50 text-slate-700 font-mono text-xs font-black uppercase">
                                    PILIH
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- PROMPT ELEGAN SEBELUM PILIH RODA 4 / RODA 2 -->
                <div id="wheelSelectionPrompt" class="p-9 rounded-3xl obsidian-header border border-slate-800 text-center space-y-3 shadow-inner">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-white/10 border border-amber-400/40 text-amber-300 flex items-center justify-center shadow-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5"></path>
                        </svg>
                    </div>
                    <h3 class="text-sm md:text-base font-black uppercase tracking-wider text-white">
                        PILIH KATEGORI RODA EMPAT ATAU RODA DUA
                    </h3>
                    <p class="text-xs md:text-sm text-slate-200 max-w-md mx-auto leading-relaxed">
                        Katalog merek global, pilihan model, deteksi mesin otomatis, warna cat, dan pilihan layanan untuk pelanggan akan terbuka setelah Anda memilih kategori kendaraan.
                    </p>
                </div>

                <!-- TAHAP 02, 03, 04, 05 (MUNCUL SETELAH PILIH RODA 4 / RODA 2) -->
                <div id="configuratorDetailsWrapper" class="hidden space-y-9">

                    <!-- 02 PILIH MEREK & MODEL KENDARAAN -->
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                            <div class="flex items-center gap-3">
                                <span class="w-8 h-8 rounded-lg bg-slate-950 text-amber-300 border border-amber-500/40 font-mono text-xs font-black flex items-center justify-center">02</span>
                                <h2 class="text-sm md:text-base font-black uppercase tracking-wider text-slate-950">
                                    PILIH MEREK & MODEL KENDARAAN <span class="text-rose-600">*</span>
                                </h2>
                            </div>
                            <span class="font-mono text-xs font-bold text-cyan-800 uppercase tracking-wider">KATALOG KENDARAAN</span>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <div class="relative flex-1">
                                <input type="text"
                                       id="vehicleSearchInput"
                                       oninput="renderBrandAndModelGrid()"
                                       placeholder="Cari cepat merek atau model... (contoh: Avanza, Innova, Brio, Scoopy, Vario)"
                                       class="min-h-[46px] w-full pl-10 pr-4 py-3 rounded-xl bg-slate-50 border border-slate-300 focus:bg-white focus:border-slate-950 focus:outline-none text-xs md:text-sm font-medium text-slate-900 transition-all">
                                <svg class="w-4 h-4 text-slate-500 absolute left-3.5 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                            </div>
                            <button type="button" onclick="resetCatalogFilter()" class="min-h-[46px] px-4 py-3 rounded-xl border border-slate-300 hover:bg-slate-950 hover:text-white text-slate-800 font-mono text-xs font-bold cursor-pointer transition-colors">
                                ✕ Reset Filter
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 font-mono text-xs">
                            <span class="text-slate-600 font-bold uppercase mr-1">REGION:</span>
                            <button type="button" onclick="setRegionFilter('ALL', this)" class="region-pill min-h-[38px] px-3.5 py-1.5 rounded-xl bg-slate-950 text-amber-300 font-black uppercase cursor-pointer shadow-xs">
                                SEMUA PABRIKAN
                            </button>
                            <button type="button" onclick="setRegionFilter('JPN', this)" class="region-pill min-h-[38px] px-3.5 py-1.5 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold uppercase cursor-pointer">
                                JEPANG (JDM)
                            </button>
                            <button type="button" onclick="setRegionFilter('KOR_CHN', this)" class="region-pill min-h-[38px] px-3.5 py-1.5 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold uppercase cursor-pointer">
                                KOREA & CHINA
                            </button>
                            <button type="button" onclick="setRegionFilter('EUR_USA', this)" class="region-pill min-h-[38px] px-3.5 py-1.5 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold uppercase cursor-pointer">
                                EROPA & AMERIKA
                            </button>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between font-mono text-xs font-black uppercase text-slate-700">
                                <span>A. KLIK MEREK / PABRIKAN</span>
                                <span id="brandCountLabel" class="text-slate-950">0 PABRIKAN</span>
                            </div>
                            <div id="brandGridContainer" class="custom-scroll grid grid-cols-2 sm:grid-cols-4 gap-2.5 max-h-60 overflow-y-auto pr-1"></div>
                        </div>

                        <div class="space-y-2 pt-1">
                            <div class="flex items-center justify-between font-mono text-xs font-black uppercase text-slate-700">
                                <span>B. KLIK MODEL KENDARAAN</span>
                                <span id="modelCountLabel" class="text-amber-800">PILIH PABRIKAN DI ATAS</span>
                            </div>
                            <div id="modelGridContainer" class="custom-scroll grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-60 overflow-y-auto pr-1"></div>
                        </div>

                        <!-- Toggle Input Manual -->
                        <div class="pt-1">
                            <button type="button"
                                    onclick="toggleManualEntryBox()"
                                    class="min-h-[42px] inline-flex items-center gap-2.5 text-xs font-mono font-bold text-slate-700 hover:text-slate-950 transition-colors cursor-pointer">
                                <span id="manualToggleIcon" class="w-6 h-6 rounded-lg bg-slate-100 border border-slate-300 flex items-center justify-center font-black text-slate-900">+</span>
                                <span>Unit tidak ada di katalog? Input Merek & Model secara manual</span>
                            </button>

                            <div id="manualEntryBox" class="hidden mt-3 p-4 rounded-2xl bg-slate-50 border border-slate-300 space-y-2.5 animate-reveal">
                                <span class="block font-mono text-xs font-black uppercase text-slate-800">
                                    INPUT UNIT CUSTOM / NON-KATALOG:
                                </span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <input type="text" id="manualBrandInput" placeholder="Ketik Merek (Misal: TOYOTA)" oninput="syncManualInput()" class="min-h-[44px] px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 focus:border-slate-950 focus:outline-none text-xs md:text-sm font-bold uppercase">
                                    <input type="text" id="manualModelInput" placeholder="Ketik Model (Misal: Kijang Kapsul LGX)" oninput="syncManualInput()" class="min-h-[44px] px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 focus:border-slate-950 focus:outline-none text-xs md:text-sm font-bold">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 03 SPESIFIKASI BODI, MESIN & TRANSMISI -->
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                            <div class="flex items-center gap-3">
                                <span class="w-8 h-8 rounded-lg bg-slate-950 text-amber-300 border border-amber-500/40 font-mono text-xs font-black flex items-center justify-center">03</span>
                                <h2 class="text-sm md:text-base font-black uppercase tracking-wider text-slate-950">
                                    SPESIFIKASI BODI, MESIN & TRANSMISI
                                </h2>
                            </div>
                            <span id="smartSpecBadge" class="px-3 py-1 rounded-full bg-slate-950 text-amber-300 border border-amber-500/40 font-mono text-xs font-black uppercase">
                                DETEKSI OTOMATIS
                            </span>
                        </div>

                        <div class="space-y-2">
                            <label class="block font-mono text-xs font-black uppercase tracking-wider text-slate-800">
                                A. TIPE BODI KENDARAAN
                            </label>
                            <div id="bodyTypePillsContainer" class="flex flex-wrap gap-2"></div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                            <div class="space-y-2">
                                <label class="block font-mono text-xs font-black uppercase tracking-wider text-slate-800">
                                    B. JENIS MESIN / BAHAN BAKAR
                                </label>
                                <div id="fuelPillsContainer" class="grid grid-cols-2 gap-2.5"></div>
                            </div>

                            <div class="space-y-2">
                                <label class="block font-mono text-xs font-black uppercase tracking-wider text-slate-800">
                                    C. SISTEM TRANSMISI
                                </label>
                                <div id="transmissionPillsContainer" class="grid grid-cols-1 gap-2.5"></div>
                            </div>
                        </div>
                    </div>

                    <!-- 04 TAHUN PERAKITAN, WARNA CAT & CATATAN FISIK UNIT -->
                    <div class="space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                            <div class="flex items-center gap-3">
                                <span class="w-8 h-8 rounded-lg bg-slate-950 text-amber-300 border border-amber-500/40 font-mono text-xs font-black flex items-center justify-center">04</span>
                                <h2 class="text-sm md:text-base font-black uppercase tracking-wider text-slate-950">
                                    TAHUN PERAKITAN, WARNA & KONDISI UNIT <span class="text-rose-600">*</span>
                                </h2>
                            </div>
                            <span class="font-mono text-xs font-bold text-slate-600 uppercase tracking-wider">EKSTERIOR & KONDISI</span>
                        </div>

                        <!-- 4A. TAHUN PERAKITAN -->
                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="block font-mono text-xs font-black uppercase tracking-wider text-slate-800">
                                    A. TAHUN PERAKITAN <span class="text-rose-600">*</span>
                                </label>
                                <span id="yearGenerationBadge" class="hidden px-3 py-0.5 rounded-full bg-amber-100 border border-amber-400 font-mono text-xs font-black text-amber-950 uppercase"></span>
                            </div>

                            <div class="grid grid-cols-4 sm:grid-cols-6 gap-2">
                                @foreach(range($maxYear, 2015) as $yr)
                                    <button type="button"
                                            data-year="{{ $yr }}"
                                            onclick="selectYear('{{ $yr }}', this)"
                                            class="year-pill min-h-[44px] py-2.5 px-2 rounded-xl border {{ (string)$oldYear === (string)$yr ? 'bg-slate-950 text-amber-300 border-slate-950 font-black shadow-md' : 'bg-white text-slate-800 border-slate-300 hover:border-slate-950 font-bold' }} font-mono text-xs text-center cursor-pointer transition-all">
                                        {{ $yr }}
                                    </button>
                                @endforeach
                            </div>

                            <div class="flex flex-wrap items-center gap-2.5 pt-1">
                                <span class="font-mono text-xs font-bold text-slate-700 uppercase">TAHUN LEBIH LAMA:</span>
                                <select id="fullYearSelect"
                                        onchange="selectYear(this.value, null)"
                                        class="min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-300 bg-slate-50 hover:border-slate-950 font-mono text-xs font-black text-slate-950 cursor-pointer">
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
                                <label class="block font-mono text-xs font-black uppercase tracking-wider text-slate-800">
                                    B. WARNA CAT KENDARAAN & FINISHING
                                </label>
                                <span class="font-mono text-xs text-slate-600 font-semibold">Menyesuaikan SOP Cuci & Detailing</span>
                            </div>

                            <div id="paintSwatchContainer" class="flex flex-wrap items-center gap-2"></div>

                            <!-- Input Warna Custom -->
                            <div id="customColorBox" class="hidden p-3.5 rounded-2xl bg-slate-50 border border-slate-300 flex flex-wrap items-center gap-3 animate-reveal">
                                <input type="color" id="customColorPicker" value="#d97706" oninput="syncCustomColor()" class="w-10 h-10 rounded-lg border border-slate-300 cursor-pointer bg-transparent">
                                <input type="text" id="customColorNameInput" placeholder="Ketik nama warna (Misal: Nardo Grey / Champagne Gold)" oninput="syncCustomColor()" class="min-h-[44px] flex-1 min-w-[200px] px-3.5 py-2 rounded-xl bg-white border border-slate-300 focus:border-slate-950 focus:outline-none text-xs md:text-sm font-bold">
                            </div>

                            <!-- Finishing Cat -->
                            <div class="pt-1 flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-black uppercase text-slate-700 mr-1">FINISHING CAT:</span>
                                @foreach([
                                    ['Glossy / Metalik', 'Standar Kilap'],
                                    ['Matte / Doff', 'Perawatan Khusus Doff'],
                                    ['Full PPF / Wrapping', 'Lapisan Pelindung'],
                                ] as [$fName, $fHint])
                                    <button type="button"
                                            data-finish="{{ $fName }}"
                                            onclick="selectPaintFinish('{{ $fName }}', this)"
                                            class="finish-pill min-h-[40px] px-3.5 py-2 rounded-xl border {{ $fName === 'Glossy / Metalik' ? 'border-slate-950 bg-slate-950 text-amber-300 font-black shadow-xs' : 'border-slate-300 bg-white text-slate-800 hover:border-slate-600 font-bold' }} text-xs cursor-pointer transition-all inline-flex items-center gap-1.5">
                                        <span>{{ $fName }}</span>
                                        <span class="opacity-80 hidden sm:inline">• {{ $fHint }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- 4C. ODOMETER & CATATAN KONDISI UNIT -->
                        <div class="space-y-3 pt-1">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-4">
                                    <label for="odometerInput" class="block font-mono text-xs font-black uppercase tracking-wider text-slate-800 mb-1.5">
                                        ODOMETER / KM (OPSIONAL)
                                    </label>
                                    <div class="relative">
                                        <input type="text"
                                               id="odometerInput"
                                               inputmode="numeric"
                                               placeholder="45.000"
                                               oninput="formatOdometerInput(this)"
                                               class="min-h-[44px] w-full pl-3.5 pr-11 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:bg-white focus:border-slate-950 focus:outline-none font-mono text-xs md:text-sm font-black text-slate-950">
                                        <span class="absolute right-3 top-3 font-mono text-xs font-black text-slate-600">KM</span>
                                    </div>
                                </div>

                                <div class="sm:col-span-8">
                                    <label for="notesInput" class="block font-mono text-xs font-black uppercase tracking-wider text-slate-800 mb-1.5">
                                        CATATAN KONDISI FISIK UNIT (OPSIONAL)
                                    </label>
                                    <input type="text"
                                           name="notes"
                                           id="notesInput"
                                           value="{{ old('notes') }}"
                                           placeholder="Klik tag cepat di bawah atau ketik catatan kondisi unit..."
                                           class="min-h-[44px] w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-300 focus:bg-white focus:border-slate-950 focus:outline-none text-xs md:text-sm text-slate-900">
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <span class="block font-mono text-xs font-bold uppercase tracking-wider text-slate-600">
                                    KLIK TAG CEPAT KONDISI UNIT:
                                </span>
                                <div id="quickNoteTagsContainer" class="flex flex-wrap gap-2"></div>
                            </div>
                        </div>
                    </div>

                    <!-- 05 DATA PELANGGAN & PILIHAN LAYANAN (CONCIERGE WALK-IN) -->
                    <div class="space-y-5 pt-3 border-t-2 border-dashed border-slate-300">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <span class="w-8 h-8 rounded-lg bg-amber-400 text-slate-950 font-mono text-xs font-black flex items-center justify-center shadow-xs">05</span>
                                <div>
                                    <h2 class="text-sm md:text-base font-black uppercase tracking-wider text-slate-950">
                                        IDENTITAS PELANGGAN & PILIHAN LAYANAN <span class="text-rose-600">*</span>
                                    </h2>
                                    <p class="text-xs text-slate-600">Isi nama pelanggan & pilih layanan sesuai keinginan pelanggan di meja kasir.</p>
                                </div>
                            </div>
                            <span id="serviceRuleBadge" class="px-3 py-1 rounded-full bg-cyan-50 text-cyan-900 border border-cyan-300 font-mono text-xs font-black uppercase">
                                4 RODA: CUCI / SERVIS / KOMBO
                            </span>
                        </div>

                        <!-- Nama & WhatsApp Pelanggan -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="inputCustomer" class="block font-mono text-xs font-black uppercase tracking-wider text-slate-800 mb-1.5">
                                    NAMA PELANGGAN / BAPAK / IBU (OPSIONAL)
                                </label>
                                <input type="text"
                                       name="customer_name"
                                       id="inputCustomer"
                                       value="{{ old('customer_name') }}"
                                       oninput="syncCustomerAndServicePreview()"
                                       placeholder="Cth: Bapak Sutrisno / Ibu Hartini"
                                       class="min-h-[46px] w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-300 focus:bg-white focus:border-slate-950 focus:outline-none text-xs md:text-sm font-bold text-slate-950">
                            </div>

                            <div>
                                <label for="inputCustomerPhone" class="block font-mono text-xs font-black uppercase tracking-wider text-slate-800 mb-1.5">
                                    NO. WHATSAPP PELANGGAN / KELUARGA (OPSIONAL)
                                </label>
                                <input type="text"
                                       name="customer_phone"
                                       id="inputCustomerPhone"
                                       value="{{ old('customer_phone') }}"
                                       placeholder="Cth: 08123456789 (Kosongkan jika tidak ada)"
                                       class="min-h-[46px] w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-300 focus:bg-white focus:border-slate-950 focus:outline-none font-mono text-xs md:text-sm font-bold text-slate-950">
                            </div>
                        </div>

                        <!-- Pilihan Kategori Layanan Utama -->
                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="block font-mono text-xs font-black uppercase tracking-wider text-slate-800">
                                    PILIH LAYANAN YANG DIINGINKAN PELANGGAN <span class="text-rose-600">*</span>
                                </label>
                                <span id="quotaSlotNotice" class="font-mono text-xs font-bold text-slate-700">
                                    Slot Harian: Servis <strong id="noticeSisaServis" class="text-slate-950">{{ $sisaServis }}</strong> • Kombo <strong id="noticeSisaKombo" class="text-slate-950">{{ $sisaKombo }}</strong> • Cuci <strong id="noticeCuciStatus" class="text-emerald-700">Tanpa Batas ({{ $terpakaiCuci }} unit)</strong>
                                </span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <!-- KARTU 1: CUCI KENDARAAN -->
                                <label id="cardCuci" onclick="selectServiceType('Cuci')" class="service-card cursor-pointer p-4 rounded-2xl border-2 border-slate-950 bg-slate-950 text-white flex flex-col justify-between gap-2.5 transition-all shadow-md">
                                    <div class="flex items-center justify-between gap-1.5">
                                        <input type="radio" name="booking_type" value="Cuci" id="radioCuci" {{ $oldService === 'Cuci' ? 'checked' : '' }} class="w-4 h-4 accent-amber-400">
                                        <span id="badgeQuotaCuci" class="px-2.5 py-0.5 rounded {{ $canCuci ? 'bg-emerald-500/25 text-emerald-200 border-emerald-400/40' : 'bg-rose-500/25 text-rose-200 border-rose-400/40' }} border font-mono text-xs font-black uppercase">
                                            {{ $canCuci ? 'TANPA BATAS (' . $terpakaiCuci . ' UNIT)' : 'BENGKEL TUTUP' }}
                                        </span>
                                    </div>
                                    <div>
                                        <p class="text-sm font-black uppercase">Cuci Kendaraan</p>
                                        <p class="service-card-desc text-xs text-slate-200 mt-1">Cuci bersih bodi, kolong & vakum interior</p>
                                    </div>
                                </label>

                                <!-- KARTU 2: SERVIS MESIN / UMUM -->
                                <label id="cardServis" onclick="selectServiceType('Servis')" class="service-card cursor-pointer p-4 rounded-2xl border-2 border-slate-300 bg-white hover:border-slate-950 text-slate-900 flex flex-col justify-between gap-2.5 transition-all">
                                    <div class="flex items-center justify-between gap-1.5">
                                        <input type="radio" name="booking_type" value="Servis" id="radioServis" {{ $oldService === 'Servis' ? 'checked' : '' }} class="w-4 h-4 accent-amber-500">
                                        <span id="badgeQuotaServis" class="px-2.5 py-0.5 rounded {{ $canServis ? 'bg-blue-50 text-blue-800 border-blue-300' : 'bg-rose-50 text-rose-800 border-rose-300' }} border font-mono text-xs font-black uppercase">
                                            {{ $canServis ? 'SISA ' . $sisaServis . ' SLOT' : ($isWorkshopOpen ? 'KUOTA PENUH' : 'BENGKEL TUTUP') }}
                                        </span>
                                    </div>
                                    <div>
                                        <p class="text-sm font-black uppercase">Servis Mesin / Umum</p>
                                        <p class="service-card-desc text-xs text-slate-600 mt-1">Ganti oli, tune up, rem, kaki-kaki & perbaikan</p>
                                    </div>
                                </label>

                                <!-- KARTU 3: KOMBO SERVIS + CUCI -->
                                <label id="cardKombo" onclick="selectServiceType('Kombo')" class="service-card cursor-pointer p-4 rounded-2xl border-2 border-slate-300 bg-white hover:border-slate-950 text-slate-900 flex flex-col justify-between gap-2.5 transition-all">
                                    <div class="flex items-center justify-between gap-1.5">
                                        <input type="radio" name="booking_type" value="Kombo" id="radioKombo" {{ $oldService === 'Kombo' ? 'checked' : '' }} class="w-4 h-4 accent-amber-500">
                                        <span id="badgeQuotaKombo" class="px-2.5 py-0.5 rounded {{ $canKombo ? 'bg-indigo-50 text-indigo-800 border-indigo-300' : 'bg-rose-50 text-rose-800 border-rose-300' }} border font-mono text-xs font-black uppercase">
                                            {{ $canKombo ? 'SISA ' . $sisaKombo . ' SLOT' : ($isWorkshopOpen ? 'KUOTA PENUH' : 'BENGKEL TUTUP') }}
                                        </span>
                                    </div>
                                    <div>
                                        <p class="text-sm font-black uppercase">Servis + Cuci</p>
                                        <p class="service-card-desc text-xs text-slate-600 mt-1">Perawatan mesin sekaligus cuci bersih</p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Pilihan Paket Spesifik -->
                        @if($daftarLayanan->isNotEmpty())
                            <div>
                                <label for="layananSelect" class="block font-mono text-xs font-black uppercase tracking-wider text-slate-800 mb-1.5">
                                    PAKET LAYANAN SPESIFIK (OPSIONAL • BISA DIINPUT DI SPK NANTI)
                                </label>
                                <select name="layanan_id" id="layananSelect" onchange="syncCustomerAndServicePreview()" class="min-h-[46px] w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-300 focus:bg-white focus:border-slate-950 focus:outline-none text-xs md:text-sm font-bold text-slate-900">
                                    <option value="">-- Sesuai Keluhan Pelanggan / Cek Mekanik --</option>
                                    @foreach($daftarLayanan as $srv)
                                        @php
                                            $srvNama  = $srv->nama_layanan ?? $srv->name ?? 'Layanan';
                                            $srvHarga = (int) ($srv->harga ?? $srv->price ?? 0);
                                        @endphp
                                        <option value="{{ $srv->id }}" {{ (string)old('layanan_id') === (string)$srv->id ? 'selected' : '' }}>
                                            {{ $srvNama }} {{ $srvHarga > 0 ? '(Rp ' . number_format($srvHarga, 0, ',', '.') . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <!-- Keluhan / Permintaan Khusus Pelanggan -->
                        <div class="space-y-2">
                            <label for="complaintInput" class="block font-mono text-xs font-black uppercase tracking-wider text-slate-800">
                                KELUHAN / PERMINTAAN KHUSUS PELANGGAN (DITULISKAN KASIR)
                            </label>
                            <textarea name="complaint"
                                      id="complaintInput"
                                      rows="2"
                                      placeholder="Cth: Bapak minta ganti oli mesin, cek kampas rem depan berdecit, dan cuci bersih luar dalam..."
                                      class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-300 focus:bg-white focus:border-slate-950 focus:outline-none text-xs md:text-sm font-medium text-slate-900">{{ old('complaint') }}</textarea>

                            <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                <span class="font-mono text-xs font-bold uppercase text-slate-600 mr-1">KELUHAN UMUM:</span>
                                @foreach([
                                    'Ganti Oli Mesin & Filter',
                                    'Tune Up / Mesin Kurang Bertenaga',
                                    'Cek Rem & Kaki-Kaki',
                                    'AC Kurang Dingin',
                                    'Cuci Bersih Luar Dalam & Kolong',
                                    'Cek Aki & Kelistrikan'
                                ] as $qComplaint)
                                    <button type="button"
                                            onclick="appendQuickComplaint('{{ $qComplaint }}')"
                                            class="min-h-[38px] px-3 py-1.5 rounded-xl border border-slate-300 bg-slate-50 hover:border-slate-950 hover:bg-white text-xs font-bold text-slate-800 cursor-pointer transition-all">
                                        + {{ $qComplaint }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- FOOTER SUBMIT BAR -->
                    <div class="pt-5 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div id="formChecklistHint" class="text-xs font-mono font-bold text-slate-700">
                            Lengkapi pelat nomor, model & tahun untuk menerbitkan tiket.
                        </div>

                        <button type="submit"
                                class="js-walkin-submit min-h-[48px] px-7 py-3.5 bg-slate-950 hover:bg-amber-400 text-amber-300 hover:text-slate-950 border border-amber-500/50 font-black text-xs md:text-sm uppercase tracking-wider hud-cut shadow-xl shadow-slate-950/20 transition-all cursor-pointer">
                            ✓ DAFTARKAN UNIT & TERBITKAN TIKET →
                        </button>
                    </div>
                </div>

            </div>
        </div>

        @includeIf('kasir.transaksi.partials.walkin-hud-preview')

    </form>
</div>

@includeIf('kasir.transaksi.partials.walkin-guide-modal')

<!-- KONFIGURASI DATA & KATALOG KENDARAAN GLOBAL -->
<script>
    window.WALKIN_CONFIG = {
        dbCatalog: @json($dbCatalog),
        registeredUnits: @json($existingUnits),
        todayQuota: @json($quotaToday),
        oldWheel: @json($oldWheel),
        oldBrand: @json($oldBrand),
        oldModel: @json($oldModel),
        oldBody: @json($oldBody),
        oldFuel: @json($oldFuel),
        oldTrans: @json($oldTrans),
        oldYear: @json($oldYear),
        oldColor: @json($oldColor),
        oldPlate: @json($oldPlate),
        oldService: @json($oldService),
        quotaLiveUrl: @json(route('quota.live_status'))
    };
</script>
<script src="{{ asset('js/vehicle-catalog.js') }}"></script>
<script src="{{ asset('js/kasir/walkin-configurator.js') }}"></script>
@endsection
