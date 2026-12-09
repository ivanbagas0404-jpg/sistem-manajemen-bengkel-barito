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
            transform: translateY(14px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    .animate-reveal {
        animation: revealStep 0.38s cubic-bezier(0.16, 1, 0.3, 1) forwards;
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
@endphp

<div class="max-w-[1650px] mx-auto space-y-6 pb-16">

    <!-- TOP CONCIERGE BAR -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-slate-950 text-slate-300 border border-amber-500/30 shadow-md font-mono text-[10px] font-bold tracking-widest uppercase">
            <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
            <span>WALKIN_CONCIERGE_DESK // <strong class="text-amber-300">BANTUAN PELANGGAN LANGSUNG</strong></span>
        </div>

        <button type="button" onclick="openWalkinTutorial()" class="px-4 py-2.5 rounded-xl bg-slate-950 hover:bg-amber-500 text-amber-300 hover:text-slate-950 border border-amber-500/40 text-xs font-black tracking-wide transition-all shadow-sm flex items-center gap-2 cursor-pointer active:scale-95">
            <span class="w-5 h-5 rounded-full bg-amber-400 text-slate-950 font-black flex items-center justify-center text-[11px]">?</span>
            Panduan Walk-In Concierge
        </button>
    </div>

    <!-- BANNER KUOTA HARIAN LIVE (TERSINKRON DENGAN SUPER ADMIN MENU 03) -->
    <x-daily-quota-banner />

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-950 text-white border border-rose-500/70 shadow-xl flex items-center gap-3">
            <span class="w-8 h-8 rounded-xl bg-rose-600 text-white font-black flex items-center justify-center shrink-0">!</span>
            <div>
                <p class="text-xs font-mono font-black uppercase text-rose-300">PENDAFTARAN DITAHAN SISTEM KUOTA / OPERASIONAL:</p>
                <p class="text-xs text-rose-100 mt-0.5">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-950 text-white border border-rose-500/70 shadow-xl space-y-1">
            <p class="text-xs font-mono font-black uppercase text-rose-300">PERIKSA DATA REGISTRASI WALK-IN:</p>
            <ul class="list-disc list-inside text-xs text-rose-100">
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
            <p id="clientValidationMessage" class="text-xs font-extrabold tracking-wide"></p>
        </div>
        <button type="button" onclick="document.getElementById('clientValidationAlert').classList.add('hidden')" class="text-amber-300 hover:text-white text-xs font-bold cursor-pointer px-2">✕</button>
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
        <div class="lg:col-span-8 bg-white rounded-3xl border border-slate-200/80 luxury-card-shadow overflow-hidden">
            <div class="h-1.5 w-full luxury-gold-bar"></div>

            <!-- OBSIDIAN HEADER BANNER -->
            <div class="obsidian-header px-6 py-7 md:px-8 md:py-8 text-white border-b border-slate-800 space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-white/5 border border-amber-400/25 font-mono text-[10px] font-black uppercase tracking-widest text-amber-300">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                            AUTO BARITO CONCIERGE // WALK_IN_ASSISTANCE
                        </span>
                        <h1 class="text-2xl md:text-3xl font-black italic uppercase tracking-tight text-white mt-2.5">
                            REGISTRASI <span class="luxury-gold-text">UNIT & LAYANAN WALK-IN</span>
                        </h1>
                        <p class="text-xs md:text-sm text-slate-300/90 mt-1 max-w-2xl leading-relaxed">
                            Bantu pelanggan yang datang langsung (termasuk pelanggan lansia atau yang tidak memakai aplikasi) untuk mendaftarkan spesifikasi kendaraan serta memilih layanan bengkel secara presisi.
                        </p>
                    </div>
                </div>

                <!-- 5-STEP LUXURY TELEMETRY TRACKER -->
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 pt-1 font-mono text-[10px]">
                    <div id="stepPill01" class="px-3 py-2.5 rounded-xl bg-white/10 border border-amber-400/50 text-amber-300 font-black flex items-center justify-between transition-all">
                        <span>01. KELAS</span>
                        <span id="stepDot01" class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                    </div>
                    <div id="stepPill02" class="px-3 py-2.5 rounded-xl bg-white/[0.03] border border-white/10 text-slate-400 font-bold flex items-center justify-between transition-all">
                        <span>02. MODEL</span>
                        <span id="stepDot02" class="w-2 h-2 rounded-full bg-slate-600"></span>
                    </div>
                    <div id="stepPill03" class="px-3 py-2.5 rounded-xl bg-white/[0.03] border border-white/10 text-slate-400 font-bold flex items-center justify-between transition-all">
                        <span>03. MESIN</span>
                        <span id="stepDot03" class="w-2 h-2 rounded-full bg-slate-600"></span>
                    </div>
                    <div id="stepPill04" class="px-3 py-2.5 rounded-xl bg-white/[0.03] border border-white/10 text-slate-400 font-bold flex items-center justify-between transition-all">
                        <span>04. WARNA</span>
                        <span id="stepDot04" class="w-2 h-2 rounded-full bg-slate-600"></span>
                    </div>
                    <div id="stepPill05" class="col-span-2 sm:col-span-1 px-3 py-2.5 rounded-xl bg-white/[0.03] border border-white/10 text-slate-400 font-bold flex items-center justify-between transition-all">
                        <span>05. LAYANAN</span>
                        <span id="stepDot05" class="w-2 h-2 rounded-full bg-slate-600"></span>
                    </div>
                </div>
            </div>

            <!-- BODY FORM -->
            <div class="p-6 md:p-8 space-y-9">

                <!-- 01 NOMOR POLISI & KATEGORI KENDARAAN -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-3">
                            <span class="w-7 h-7 rounded-lg bg-slate-950 text-amber-300 border border-amber-500/30 font-mono text-xs font-black flex items-center justify-center">01</span>
                            <h2 class="text-xs md:text-sm font-black uppercase tracking-wider text-slate-950">
                                NOMOR POLISI & KATEGORI KENDARAAN <span class="text-rose-500">*</span>
                            </h2>
                        </div>
                        <span class="font-mono text-[10px] font-bold text-slate-400 uppercase tracking-widest">PLATE_&_CLASS</span>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-700">
                                NOMOR POLISI / PLAT KENDARAAN <span class="text-rose-500">*</span>
                            </label>
                            <span id="plateRegionHint" class="font-mono text-[10px] font-black text-amber-700 uppercase"></span>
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
                            <span class="hidden sm:inline-block absolute right-4 top-1/2 -translate-y-1/2 px-2.5 py-1 rounded-md bg-slate-200/70 font-mono text-[9px] font-black text-slate-600 uppercase">
                                ID_PLATE
                            </span>
                        </div>

                        <!-- SMART AUTO-LOOKUP PELANGGAN LAMA (MEMBANTU LANSIA / REPEAT CUSTOMER) -->
                        <div id="existingUnitMatchBanner" class="hidden mt-2.5 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-300 items-center justify-between gap-3 animate-reveal">
                            <div class="flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-lg bg-emerald-600 text-white font-black text-xs flex items-center justify-center shrink-0">✓</span>
                                <div>
                                    <p class="text-xs font-black text-emerald-950" id="existingUnitTitle">Kendaraan Pernah Terdaftar!</p>
                                    <p class="text-[11px] text-emerald-700" id="existingUnitSubtitle">-</p>
                                </div>
                            </div>
                            <button type="button" onclick="applyMatchedExistingUnit()" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-black uppercase tracking-wider shrink-0 cursor-pointer shadow-sm">
                                Isi Otomatis Data Unit
                            </button>
                        </div>
                    </div>

                    <div class="space-y-2.5 pt-1">
                        <label class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-700">
                            PILIH KATEGORI RODA UNTUK MEMBUKA KONFIGURATOR <span class="text-rose-500">*</span>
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
                                        <span class="block font-mono text-[9px] font-black text-cyan-600 uppercase tracking-widest">CLASS_4W // FULL_SERVICE</span>
                                        <span class="block text-sm font-black text-slate-950 uppercase mt-0.5">RODA EMPAT (MOBIL)</span>
                                        <span class="block text-[11px] text-slate-500 mt-0.5">Mendukung Cuci, Servis & Kombo</span>
                                    </div>
                                </div>
                                <span id="badgeClass4W" class="px-3 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-600 font-mono text-[10px] font-black uppercase">
                                    PILIH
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
                                        <span class="block font-mono text-[9px] font-black text-amber-600 uppercase tracking-widest">CLASS_2W // EXPRESS_WASH</span>
                                        <span class="block text-sm font-black text-slate-950 uppercase mt-0.5">RODA DUA (MOTOR)</span>
                                        <span class="block text-[11px] text-slate-500 mt-0.5">Khusus Layanan Cuci Kendaraan</span>
                                    </div>
                                </div>
                                <span id="badgeClass2W" class="px-3 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-600 font-mono text-[10px] font-black uppercase">
                                    PILIH
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- PROMPT ELEGAN SEBELUM PILIH RODA 4 / RODA 2 -->
                <div id="wheelSelectionPrompt" class="p-9 rounded-3xl obsidian-header border border-slate-800 text-center space-y-3 shadow-inner">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-white/10 border border-amber-400/30 text-amber-300 flex items-center justify-center shadow-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5"></path>
                        </svg>
                    </div>
                    <h3 class="text-sm font-black uppercase tracking-wider text-white">
                        PILIH KATEGORI RODA EMPAT ATAU RODA DUA
                    </h3>
                    <p class="text-xs text-slate-400 max-w-md mx-auto leading-relaxed">
                        Katalog merek global, pilihan model, deteksi mesin otomatis, warna cat, dan pilihan layanan untuk pelanggan akan terbuka setelah Anda memilih kategori kendaraan.
                    </p>
                </div>

                <!-- TAHAP 02, 03, 04, 05 (MUNCUL SETELAH PILIH RODA 4 / RODA 2) -->
                <div id="configuratorDetailsWrapper" class="hidden space-y-9">

                    <!-- 02 PILIH MEREK & MODEL KENDARAAN -->
                    <div class="space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-lg bg-slate-950 text-amber-300 border border-amber-500/30 font-mono text-xs font-black flex items-center justify-center">02</span>
                                <h2 class="text-xs md:text-sm font-black uppercase tracking-wider text-slate-950">
                                    PILIH MEREK & MODEL KENDARAAN <span class="text-rose-500">*</span>
                                </h2>
                            </div>
                            <span class="font-mono text-[10px] font-bold text-cyan-700 uppercase tracking-widest">GLOBAL_VEHICLE_DATABASE</span>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <div class="relative flex-1">
                                <input type="text"
                                       id="vehicleSearchInput"
                                       oninput="renderBrandAndModelGrid()"
                                       placeholder="Cari cepat merek atau model... (contoh: Avanza, Innova, Brio, Scoopy, Vario)"
                                       class="w-full pl-10 pr-4 py-3 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs font-medium text-slate-800 transition-all">
                                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                            </div>
                            <button type="button" onclick="resetCatalogFilter()" class="px-4 py-3 rounded-xl border border-slate-200 hover:bg-slate-950 hover:text-white text-slate-600 font-mono text-xs font-bold cursor-pointer transition-colors">
                                ✕ Reset Filter
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 font-mono text-[10px]">
                            <span class="text-slate-400 font-bold uppercase mr-1">REGION:</span>
                            <button type="button" onclick="setRegionFilter('ALL', this)" class="region-pill px-3.5 py-1.5 rounded-lg bg-slate-950 text-amber-300 font-black uppercase cursor-pointer shadow-xs">
                                SEMUA PABRIKAN
                            </button>
                            <button type="button" onclick="setRegionFilter('JPN', this)" class="region-pill px-3.5 py-1.5 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200 font-bold uppercase cursor-pointer">
                                JEPANG (JDM)
                            </button>
                            <button type="button" onclick="setRegionFilter('KOR_CHN', this)" class="region-pill px-3.5 py-1.5 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200 font-bold uppercase cursor-pointer">
                                KOREA & CHINA
                            </button>
                            <button type="button" onclick="setRegionFilter('EUR_USA', this)" class="region-pill px-3.5 py-1.5 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200 font-bold uppercase cursor-pointer">
                                EROPA & AMERIKA
                            </button>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between font-mono text-[10px] font-black uppercase text-slate-500">
                                <span>A. KLIK MEREK / PABRIKAN</span>
                                <span id="brandCountLabel" class="text-slate-900">0 PABRIKAN</span>
                            </div>
                            <div id="brandGridContainer" class="custom-scroll grid grid-cols-2 sm:grid-cols-4 gap-2.5 max-h-52 overflow-y-auto pr-1"></div>
                        </div>

                        <div class="space-y-2 pt-1">
                            <div class="flex items-center justify-between font-mono text-[10px] font-black uppercase text-slate-500">
                                <span>B. KLIK MODEL KENDARAAN</span>
                                <span id="modelCountLabel" class="text-amber-700">PILIH PABRIKAN DI ATAS</span>
                            </div>
                            <div id="modelGridContainer" class="custom-scroll grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-56 overflow-y-auto pr-1"></div>
                        </div>

                        <!-- Toggle Input Manual -->
                        <div class="pt-1">
                            <button type="button"
                                    onclick="toggleManualEntryBox()"
                                    class="inline-flex items-center gap-2 text-[11px] font-mono font-bold text-slate-500 hover:text-slate-950 transition-colors cursor-pointer">
                                <span id="manualToggleIcon" class="w-5 h-5 rounded-md bg-slate-100 border border-slate-200 flex items-center justify-center font-black text-slate-800">+</span>
                                <span>Unit tidak ada di katalog? Input Merek & Model secara manual</span>
                            </button>

                            <div id="manualEntryBox" class="hidden mt-3 p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5 animate-reveal">
                                <span class="block font-mono text-[10px] font-black uppercase text-slate-600">
                                    INPUT UNIT CUSTOM / NON-KATALOG:
                                </span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <input type="text" id="manualBrandInput" placeholder="Ketik Merek (Misal: TOYOTA)" oninput="syncManualInput()" class="px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 focus:border-slate-950 focus:outline-none text-xs font-bold uppercase">
                                    <input type="text" id="manualModelInput" placeholder="Ketik Model (Misal: Kijang Kapsul LGX)" oninput="syncManualInput()" class="px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 focus:border-slate-950 focus:outline-none text-xs font-bold">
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
                                    SPESIFIKASI BODI, MESIN & TRANSMISI
                                </h2>
                            </div>
                            <span id="smartSpecBadge" class="px-2.5 py-0.5 rounded-full bg-slate-950 text-amber-300 border border-amber-500/30 font-mono text-[10px] font-black uppercase">
                                SMART_AUTO_DETECT
                            </span>
                        </div>

                        <div class="space-y-2">
                            <label class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-600">
                                A. TIPE BODI KENDARAAN
                            </label>
                            <div id="bodyTypePillsContainer" class="flex flex-wrap gap-2"></div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                            <div class="space-y-2">
                                <label class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-600">
                                    B. JENIS MESIN / BAHAN BAKAR
                                </label>
                                <div id="fuelPillsContainer" class="grid grid-cols-2 gap-2"></div>
                            </div>

                            <div class="space-y-2">
                                <label class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-600">
                                    C. SISTEM TRANSMISI
                                </label>
                                <div id="transmissionPillsContainer" class="grid grid-cols-1 gap-2"></div>
                            </div>
                        </div>
                    </div>

                    <!-- 04 TAHUN PERAKITAN, WARNA CAT & CATATAN FISIK UNIT -->
                    <div class="space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-lg bg-slate-950 text-amber-300 border border-amber-500/30 font-mono text-xs font-black flex items-center justify-center">04</span>
                                <h2 class="text-xs md:text-sm font-black uppercase tracking-wider text-slate-950">
                                    TAHUN PERAKITAN, WARNA & KONDISI UNIT <span class="text-rose-500">*</span>
                                </h2>
                            </div>
                            <span class="font-mono text-[10px] font-bold text-slate-400 uppercase tracking-widest">EXTERIOR_&_CONDITION</span>
                        </div>

                        <!-- 4A. TAHUN PERAKITAN -->
                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-600">
                                    A. TAHUN PERAKITAN <span class="text-rose-500">*</span>
                                </label>
                                <span id="yearGenerationBadge" class="hidden px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-300 font-mono text-[10px] font-black text-amber-900 uppercase"></span>
                            </div>

                            <div class="grid grid-cols-4 sm:grid-cols-6 gap-2">
                                @foreach(range(2026, 2015) as $yr)
                                    <button type="button"
                                            data-year="{{ $yr }}"
                                            onclick="selectYear('{{ $yr }}', this)"
                                            class="year-pill py-2.5 px-2 rounded-xl border {{ (string)$oldYear === (string)$yr ? 'bg-slate-950 text-amber-300 border-slate-950 font-black shadow-md' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-950 font-bold' }} font-mono text-xs text-center cursor-pointer transition-all">
                                        {{ $yr }}
                                    </button>
                                @endforeach
                            </div>

                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <span class="font-mono text-[10px] font-bold text-slate-400 uppercase">TAHUN LEBIH LAMA:</span>
                                <select id="fullYearSelect"
                                        onchange="selectYear(this.value, null)"
                                        class="px-3.5 py-2 rounded-xl border border-slate-300 bg-slate-50 hover:border-slate-950 font-mono text-xs font-black text-slate-900 cursor-pointer">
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
                                <label class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-600">
                                    B. WARNA CAT KENDARAAN & FINISHING
                                </label>
                                <span class="font-mono text-[10px] text-slate-400">Menyesuaikan SOP Cuci & Detailing</span>
                            </div>

                            <div id="paintSwatchContainer" class="flex flex-wrap items-center gap-2"></div>

                            <!-- Input Warna Custom -->
                            <div id="customColorBox" class="hidden p-3.5 rounded-2xl bg-slate-50 border border-slate-200 flex flex-wrap items-center gap-3 animate-reveal">
                                <input type="color" id="customColorPicker" value="#d97706" oninput="syncCustomColor()" class="w-9 h-9 rounded-lg border border-slate-300 cursor-pointer bg-transparent">
                                <input type="text" id="customColorNameInput" placeholder="Ketik nama warna (Misal: Nardo Grey / Champagne Gold)" oninput="syncCustomColor()" class="flex-1 min-w-[200px] px-3.5 py-2 rounded-xl bg-white border border-slate-200 focus:border-slate-950 focus:outline-none text-xs font-bold">
                            </div>

                            <!-- Finishing Cat -->
                            <div class="pt-1 flex flex-wrap items-center gap-2">
                                <span class="font-mono text-[10px] font-black uppercase text-slate-500 mr-1">FINISHING CAT:</span>
                                @foreach([
                                    ['Glossy / Metalik', 'Standar Kilap'],
                                    ['Matte / Doff', 'Perawatan Khusus Doff'],
                                    ['Full PPF / Wrapping', 'Lapisan Pelindung'],
                                ] as [$fName, $fHint])
                                    <button type="button"
                                            data-finish="{{ $fName }}"
                                            onclick="selectPaintFinish('{{ $fName }}', this)"
                                            class="finish-pill px-3.5 py-1.5 rounded-xl border {{ $fName === 'Glossy / Metalik' ? 'border-slate-950 bg-slate-950 text-amber-300 font-black shadow-xs' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-400 font-bold' }} text-[11px] cursor-pointer transition-all inline-flex items-center gap-1.5">
                                        <span>{{ $fName }}</span>
                                        <span class="text-[9px] opacity-70 hidden sm:inline">• {{ $fHint }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- 4C. ODOMETER & CATATAN KONDISI UNIT -->
                        <div class="space-y-3 pt-1">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-4">
                                    <label class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1">
                                        ODOMETER / KM (OPSIONAL)
                                    </label>
                                    <div class="relative">
                                        <input type="text"
                                               id="odometerInput"
                                               inputmode="numeric"
                                               placeholder="45.000"
                                               oninput="formatOdometerInput(this)"
                                               class="w-full pl-3.5 pr-10 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none font-mono text-xs font-black text-slate-900">
                                        <span class="absolute right-3 top-2.5 font-mono text-[10px] font-black text-slate-400">KM</span>
                                    </div>
                                </div>

                                <div class="sm:col-span-8">
                                    <label class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1">
                                        CATATAN KONDISI FISIK UNIT (OPSIONAL)
                                    </label>
                                    <input type="text"
                                           name="notes"
                                           id="notesInput"
                                           value="{{ old('notes') }}"
                                           placeholder="Klik tag cepat di bawah atau ketik catatan kondisi unit..."
                                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs text-slate-800">
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <span class="block font-mono text-[9px] font-bold uppercase tracking-wider text-slate-400">
                                    KLIK TAG CEPAT KONDISI UNIT:
                                </span>
                                <div id="quickNoteTagsContainer" class="flex flex-wrap gap-1.5"></div>
                            </div>
                        </div>
                    </div>

                    <!-- 05 DATA PELANGGAN & PILIHAN LAYANAN (CONCIERGE WALK-IN) -->
                    <div class="space-y-5 pt-2 border-t-2 border-dashed border-slate-200">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-lg bg-amber-500 text-slate-950 font-mono text-xs font-black flex items-center justify-center shadow-xs">05</span>
                                <div>
                                    <h2 class="text-xs md:text-sm font-black uppercase tracking-wider text-slate-950">
                                        IDENTITAS PELANGGAN & PILIHAN LAYANAN <span class="text-rose-500">*</span>
                                    </h2>
                                    <p class="text-[11px] text-slate-500">Isi nama pelanggan & pilih layanan sesuai keinginan pelanggan di meja kasir.</p>
                                </div>
                            </div>
                            <span id="serviceRuleBadge" class="px-3 py-1 rounded-full bg-cyan-50 text-cyan-800 border border-cyan-200 font-mono text-[10px] font-black uppercase">
                                4 RODA: CUCI / SERVIS / KOMBO
                            </span>
                        </div>

                        <!-- Nama & WhatsApp Pelanggan -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-700 mb-1.5">
                                    NAMA PELANGGAN / BAPAK / IBU (OPSIONAL)
                                </label>
                                <input type="text"
                                       name="customer_name"
                                       id="inputCustomer"
                                       value="{{ old('customer_name') }}"
                                       oninput="syncCustomerAndServicePreview()"
                                       placeholder="Cth: Bapak Sutrisno / Ibu Hartini"
                                       class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs font-bold text-slate-900">
                            </div>

                            <div>
                                <label class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-700 mb-1.5">
                                    NO. WHATSAPP PELANGGAN / KELUARGA (OPSIONAL)
                                </label>
                                <input type="text"
                                       name="customer_phone"
                                       id="inputCustomerPhone"
                                       value="{{ old('customer_phone') }}"
                                       placeholder="Cth: 08123456789 (Kosongkan jika tidak ada)"
                                       class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none font-mono text-xs font-bold text-slate-900">
                            </div>
                        </div>

                        <!-- Pilihan Kategori Layanan Utama (Tersinkron Live dengan Kuota Servis, Kombo & Cuci Tanpa Batas) -->
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-700">
                                    PILIH LAYANAN YANG DIINGINKAN PELANGGAN <span class="text-rose-500">*</span>
                                </label>
                                <span id="quotaSlotNotice" class="font-mono text-[10px] font-bold text-slate-500">
                                    Slot Harian: Servis <strong id="noticeSisaServis" class="text-slate-900">{{ $sisaServis }}</strong> • Kombo <strong id="noticeSisaKombo" class="text-slate-900">{{ $sisaKombo }}</strong> • Cuci <strong id="noticeCuciStatus" class="text-emerald-700">Tanpa Batas ({{ $terpakaiCuci }} unit)</strong>
                                </span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <!-- KARTU 1: CUCI KENDARAAN (UNLIMITED / TERPANTAU) -->
                                <label id="cardCuci" onclick="selectServiceType('Cuci')" class="service-card cursor-pointer p-4 rounded-2xl border-2 border-slate-950 bg-slate-950 text-white flex flex-col justify-between gap-2 transition-all shadow-md">
                                    <div class="flex items-center justify-between gap-1.5">
                                        <input type="radio" name="booking_type" value="Cuci" id="radioCuci" {{ $oldService === 'Cuci' ? 'checked' : '' }} class="w-4 h-4 accent-amber-400">
                                        <span id="badgeQuotaCuci" class="px-2 py-0.5 rounded {{ $canCuci ? 'bg-emerald-500/20 text-emerald-300 border-emerald-400/30' : 'bg-rose-500/20 text-rose-300 border-rose-400/30' }} border font-mono text-[9px] font-black uppercase">
                                            {{ $canCuci ? 'TANPA BATAS (' . $terpakaiCuci . ' UNIT)' : 'BENGKEL TUTUP' }}
                                        </span>
                                    </div>
                                    <div>
                                        <p class="text-sm font-black uppercase">Cuci Kendaraan</p>
                                        <p class="text-[11px] text-slate-300 mt-0.5">Cuci bersih bodi, kolong & vakum interior</p>
                                    </div>
                                </label>

                                <!-- KARTU 2: SERVIS MESIN / UMUM (BERKUOTA) -->
                                <label id="cardServis" onclick="selectServiceType('Servis')" class="service-card cursor-pointer p-4 rounded-2xl border-2 border-slate-200 bg-white hover:border-slate-950 text-slate-900 flex flex-col justify-between gap-2 transition-all">
                                    <div class="flex items-center justify-between gap-1.5">
                                        <input type="radio" name="booking_type" value="Servis" id="radioServis" {{ $oldService === 'Servis' ? 'checked' : '' }} class="w-4 h-4 accent-amber-500">
                                        <span id="badgeQuotaServis" class="px-2 py-0.5 rounded {{ $canServis ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-rose-50 text-rose-700 border-rose-200' }} border font-mono text-[9px] font-black uppercase">
                                            {{ $canServis ? 'SISA ' . $sisaServis . ' SLOT' : ($isWorkshopOpen ? 'KUOTA PENUH' : 'BENGKEL TUTUP') }}
                                        </span>
                                    </div>
                                    <div>
                                        <p class="text-sm font-black uppercase">Servis Mesin / Umum</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Ganti oli, tune up, rem, kaki-kaki & perbaikan</p>
                                    </div>
                                </label>

                                <!-- KARTU 3: KOMBO SERVIS + CUCI (BERKUOTA KHUSUS KOMBO) -->
                                <label id="cardKombo" onclick="selectServiceType('Kombo')" class="service-card cursor-pointer p-4 rounded-2xl border-2 border-slate-200 bg-white hover:border-slate-950 text-slate-900 flex flex-col justify-between gap-2 transition-all">
                                    <div class="flex items-center justify-between gap-1.5">
                                        <input type="radio" name="booking_type" value="Kombo" id="radioKombo" {{ $oldService === 'Kombo' ? 'checked' : '' }} class="w-4 h-4 accent-amber-500">
                                        <span id="badgeQuotaKombo" class="px-2 py-0.5 rounded {{ $canKombo ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-rose-50 text-rose-700 border-rose-200' }} border font-mono text-[9px] font-black uppercase">
                                            {{ $canKombo ? 'SISA ' . $sisaKombo . ' SLOT' : ($isWorkshopOpen ? 'KUOTA PENUH' : 'BENGKEL TUTUP') }}
                                        </span>
                                    </div>
                                    <div>
                                        <p class="text-sm font-black uppercase">Servis + Cuci</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Perawatan mesin sekaligus cuci bersih</p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Pilihan Paket Spesifik (Jika Ada di Master Layanans) -->
                        @if($daftarLayanan->isNotEmpty())
                            <div>
                                <label class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-700 mb-1.5">
                                    PAKET LAYANAN SPESIFIK (OPSIONAL • BISA DIINPUT DI SPK NANTI)
                                </label>
                                <select name="layanan_id" id="layananSelect" onchange="syncCustomerAndServicePreview()" class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs font-bold text-slate-800">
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
                            <label class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-700">
                                KELUHAN / PERMINTAAN KHUSUS PELANGGAN (DITULISKAN KASIR)
                            </label>
                            <textarea name="complaint"
                                      id="complaintInput"
                                      rows="2"
                                      placeholder="Cth: Bapak minta ganti oli mesin, cek kampas rem depan berdecit, dan cuci bersih luar dalam..."
                                      class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs font-medium text-slate-800">{{ old('complaint') }}</textarea>

                            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                <span class="font-mono text-[9px] font-bold uppercase text-slate-400 mr-1">KELUHAN UMUM:</span>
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
                                            class="px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:border-slate-950 hover:bg-white text-[11px] font-semibold text-slate-700 cursor-pointer transition-all">
                                        + {{ $qComplaint }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- FOOTER SUBMIT BAR -->
                    <div class="pt-5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div id="formChecklistHint" class="text-xs font-mono font-bold text-slate-500">
                            Lengkapi pelat nomor, model & tahun untuk menerbitkan tiket.
                        </div>

                        <button type="submit"
                                onclick="playWalkinClick()"
                                class="px-7 py-3.5 bg-slate-950 hover:bg-amber-500 text-amber-300 hover:text-slate-950 border border-amber-500/40 font-black text-xs uppercase tracking-wider hud-cut shadow-xl shadow-slate-950/20 transition-all cursor-pointer">
                            ✓ DAFTARKAN UNIT & TERBITKAN TIKET →
                        </button>
                    </div>
                </div>

            </div>
        </div>

        <!-- KOLOM KANAN: SHOWROOM LIVE_TICKET_PREVIEW HUD (4 Kolom) -->
        <div class="lg:col-span-4 lg:sticky lg:top-6">
            <div class="hud-showroom-bg rounded-3xl border border-slate-800/90 text-white shadow-2xl overflow-hidden">
                <div class="h-1.5 w-full luxury-gold-bar"></div>

                <div class="p-6 space-y-5">
                    <div class="flex items-center justify-between font-mono text-[10px]">
                        <span class="inline-flex items-center gap-1.5 text-amber-300 font-black tracking-widest">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-ping"></span>
                            LIVE_WALKIN_TICKET
                        </span>
                        <span class="px-2 py-0.5 rounded bg-white/5 border border-amber-400/20 text-slate-300 font-bold">CONCIERGE_HUD</span>
                    </div>

                    <!-- STAGE SILUET KENDARAAN + AMBIENT GLOW -->
                    <div class="relative rounded-2xl bg-black/60 border border-white/10 p-4 flex items-center justify-between gap-2 overflow-hidden">
                        <div id="previewAmbientGlow"
                             class="pointer-events-none absolute -right-6 -bottom-6 w-36 h-36 rounded-full blur-2xl opacity-30 transition-all duration-500"
                             style="background: #F8FAFC;"></div>

                        <div class="relative z-10">
                            <span id="previewWheelSubtitle" class="block font-mono text-[9px] font-bold uppercase tracking-widest text-amber-300">
                                MENUNGGU PILIHAN RODA
                            </span>
                            <span id="previewClassBadge" class="inline-block mt-1.5 px-2.5 py-0.5 rounded bg-white/10 border border-white/15 font-mono text-[10px] font-black text-cyan-300 uppercase">
                                BELUM PILIH KELAS
                            </span>
                        </div>

                        <!-- Siluet Mobil -->
                        <svg id="previewSvg4W" class="relative z-10 w-28 h-12 text-amber-200 drop-shadow-[0_0_12px_rgba(251,191,36,0.45)] shrink-0 transition-all" viewBox="0 0 160 64" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M16 42 L22 26 L48 15 L106 15 L134 26 L146 32 L146 44 L132 44" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M46 44 L112 44" stroke-linecap="round"/>
                            <path d="M52 19 L52 28 L104 28 L100 19 Z" stroke-width="1.5" opacity="0.8"/>
                            <circle cx="36" cy="45" r="11" />
                            <circle cx="36" cy="45" r="4.5" />
                            <circle cx="122" cy="45" r="11" />
                            <circle cx="122" cy="45" r="4.5" />
                        </svg>

                        <!-- Siluet Motor -->
                        <svg id="previewSvg2W" class="relative z-10 hidden w-24 h-12 text-amber-300 drop-shadow-[0_0_12px_rgba(245,158,11,0.55)] shrink-0 transition-all" viewBox="0 0 140 64" fill="none" stroke="currentColor" stroke-width="2.2">
                            <circle cx="30" cy="46" r="13" />
                            <circle cx="30" cy="46" r="5" />
                            <circle cx="110" cy="46" r="13" />
                            <circle cx="110" cy="46" r="5" />
                            <path d="M30 46 L54 28 L82 26 L110 46" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M48 24 L68 20 L86 16 L96 24" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M84 16 L92 10 L100 12" stroke-linecap="round"/>
                        </svg>
                    </div>

                    <!-- EMBOSSED LICENSE PLATE PREVIEW -->
                    <div class="plate-embossed rounded-2xl p-4 border border-slate-700/80 text-center relative">
                        <div class="flex items-center justify-center gap-2">
                            <span class="font-mono text-[9px] font-bold tracking-widest text-slate-400 uppercase">
                                LICENSE PLATE
                            </span>
                            <span id="previewPlateRegionTag" class="hidden px-2 py-0.5 rounded bg-amber-400/15 border border-amber-400/30 text-amber-300 font-mono text-[8px] font-black uppercase"></span>
                        </div>
                        <span id="previewPlateText" class="block font-mono text-2xl font-black tracking-[0.24em] text-white mt-1.5">
                            {{ $oldPlate !== '' ? strtoupper($oldPlate) : 'AB 0000 XX' }}
                        </span>
                        <div class="h-0.5 w-28 mx-auto mt-3 luxury-gold-bar rounded-full"></div>
                    </div>

                    <!-- NAMA UNIT & STATUS -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-[9px] font-bold uppercase tracking-wider text-slate-400">UNIT SPECIFICATION</span>
                            <span id="previewStatusText" class="font-mono text-[10px] text-slate-400 font-bold">-</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span id="previewColorDot" class="w-3.5 h-3.5 rounded-full border border-white/70 shrink-0 shadow" style="background: #F8FAFC;"></span>
                            <h3 id="previewModelTitle" class="text-base font-black italic uppercase tracking-tight text-white leading-snug">
                                {{ $oldModel !== '' ? $oldModel : 'PILIH KATEGORI RODA' }}
                            </h3>
                        </div>
                    </div>

                    <!-- 3 KOTAK SPESIFIKASI -->
                    <div class="grid grid-cols-3 gap-2 text-center font-mono">
                        <div class="p-2.5 rounded-xl bg-white/[0.04] border border-white/10">
                            <span class="block text-[8px] text-slate-400 uppercase">BRAND</span>
                            <span id="previewBrandText" class="block text-[11px] font-black text-white mt-0.5 truncate">{{ $oldBrand !== '' ? $oldBrand : '-' }}</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-white/[0.04] border border-white/10">
                            <span class="block text-[8px] text-slate-400 uppercase">YEAR</span>
                            <span id="previewYearText" class="block text-[11px] font-black text-amber-300 mt-0.5">{{ $oldYear !== '' ? $oldYear : '-' }}</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-white/[0.04] border border-white/10">
                            <span class="block text-[8px] text-slate-400 uppercase">COLOR</span>
                            <span id="previewColorText" class="block text-[11px] font-black text-slate-200 mt-0.5 truncate">Putih</span>
                        </div>
                    </div>

                    <!-- RINGKASAN LAYANAN & PELANGGAN WALK-IN -->
                    <div class="p-3.5 rounded-2xl bg-white/[0.04] border border-amber-400/25 space-y-2 font-mono text-[10px]">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">PELANGGAN</span>
                            <span id="previewCustomerName" class="text-white font-black truncate max-w-[175px]">Pelanggan Umum</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">LAYANAN UTAMA</span>
                            <span id="previewServiceBadge" class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 font-black uppercase">
                                {{ strtoupper($oldService) }}
                            </span>
                        </div>
                    </div>

                    <!-- POWERTRAIN, EXTERIOR & READINESS METER -->
                    <div class="pt-3 border-t border-white/10 space-y-2.5 font-mono text-[10px]">
                        <div class="flex items-center justify-between text-slate-400">
                            <span>POWERTRAIN</span>
                            <span id="previewPowertrainText" class="text-emerald-300 font-bold">
                                {{ strtoupper($oldFuel) }} • {{ str_contains($oldTrans, 'Manual') ? 'MT' : 'AT / CVT' }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between text-slate-400">
                            <span>EXTERIOR FINISH</span>
                            <span id="previewFinishText" class="text-amber-300 font-bold">GLOSSY / METALIK</span>
                        </div>

                        <div class="space-y-1.5 pt-1">
                            <div class="flex items-center justify-between text-[9px]">
                                <span class="text-slate-400">TICKET READINESS</span>
                                <span id="readinessPercentText" class="text-amber-300 font-black">0%</span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-white/10 overflow-hidden">
                                <div id="readinessBarFill" class="h-full luxury-gold-bar transition-all duration-300" style="width: 0%;"></div>
                            </div>
                        </div>
                    </div>

                    <button type="submit"
                            onclick="playWalkinClick()"
                            class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-amber-400 via-amber-500 to-cyan-400 hover:brightness-110 text-slate-950 font-black text-xs uppercase tracking-widest shadow-lg transition-all active:scale-95 cursor-pointer flex items-center justify-center gap-2">
                        <span>Daftarkan ke Antrean</span>
                        <span>→</span>
                    </button>
                </div>
            </div>
        </div>

    </form>
</div>

<!-- MODAL PANDUAN WALK-IN CONCIERGE -->
<div id="walkinTutorialModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#050B14]/90 backdrop-blur-md p-4 transition-all duration-300">
    <div class="bg-[#0A0F1C] rounded-2xl max-w-2xl w-full overflow-hidden shadow-[0_0_50px_rgba(245,158,11,0.18)] border border-slate-800 relative">
        <div class="p-6 border-b border-slate-800 flex items-center justify-between bg-slate-900/50">
            <div>
                <span class="text-[9px] font-black text-amber-400 uppercase tracking-widest block mb-0.5">CONCIERGE WALK-IN GUIDE</span>
                <h3 class="text-base font-black text-white tracking-wide">Cara Membantu Pelanggan Walk-In di Meja Kasir</h3>
            </div>
            <button type="button" onclick="closeWalkinTutorial()" class="w-8 h-8 rounded-lg bg-slate-800 border border-slate-700 text-slate-400 hover:text-white flex items-center justify-center cursor-pointer">✕</button>
        </div>

        <div class="p-6 space-y-3.5">
            <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-4">
                <h4 class="text-sm font-black text-amber-300">1. Ketik Plat Nomor (Otomatis Deteksi Pelanggan Lama)</h4>
                <p class="text-xs text-slate-300 mt-1">Jika pelanggan (misal Bapak/Ibu lansia) pernah datang sebelumnya, sistem langsung memunculkan tombol <strong>"Isi Otomatis Data Unit"</strong> sehingga merek, model, tahun, warna, dan nama pemilik langsung terisi.</p>
            </div>
            <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-4">
                <h4 class="text-sm font-black text-amber-300">2. Pilih Kategori Roda & Spesifikasi Unit</h4>
                <p class="text-xs text-slate-300 mt-1">Pilih <strong>Roda Empat (Mobil)</strong> atau <strong>Roda Dua (Motor)</strong>. Untuk Motor, sistem otomatis mengunci layanan ke <strong>Cuci Kendaraan</strong> sesuai SOP Auto Barito Garage.</p>
            </div>
            <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-4">
                <h4 class="text-sm font-black text-amber-300">3. Pantau Sisa Kuota Servis & Kombo Live</h4>
                <p class="text-xs text-slate-300 mt-1">Kartu <strong>Servis</strong> dan <strong>Kombo</strong> menampilkan sisa slot yang ditetapkan Super Admin (otomatis terkunci jika 0), sedangkan <strong>Cuci Kendaraan</strong> terbuka tanpa batas selama bengkel buka. Isi nama pelanggan, catat keluhan, lalu klik <strong>Daftarkan ke Antrean</strong>.</p>
            </div>
        </div>

        <div class="p-5 border-t border-slate-800 flex justify-end">
            <button type="button" onclick="closeWalkinTutorial()" class="px-8 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black uppercase tracking-widest cursor-pointer">
                Mengerti, Mulai Bantu Pelanggan!
            </button>
        </div>
    </div>
</div>

<!-- KATALOG KENDARAAN GLOBAL -->
<script src="{{ asset('js/vehicle-catalog.js') }}"></script>

<script>
    const DB_CATALOG_ITEMS   = @json($dbCatalog);
    const REGISTERED_UNITS   = @json($existingUnits);
    let TODAY_QUOTA          = @json($quotaToday);
    let matchedExistingUnit  = null;

    const CATALOG_DATA = Array.isArray(window.VEHICLE_CATALOG)
        ? window.VEHICLE_CATALOG.map(item => ({
            brand: String(item.brand || '').toUpperCase(),
            rawBrand: String(item.brand || ''),
            origin: item.origin || '',
            code: String(item.code || 'JPN').toUpperCase(),
            roda: Number(item.roda || 4),
            wheel: Number(item.roda) === 2 ? 'Roda 2' : 'Roda 4',
            models: Array.isArray(item.models) ? item.models : []
        }))
        : [];

    if (Array.isArray(DB_CATALOG_ITEMS) && DB_CATALOG_ITEMS.length > 0) {
        DB_CATALOG_ITEMS.forEach(item => {
            if (!item.brand || !item.name) return;
            const bUpper = String(item.brand).toUpperCase();
            let brandEntry = CATALOG_DATA.find(b => b.brand === bUpper && b.wheel === item.wheel_type);
            if (!brandEntry) {
                brandEntry = {
                    brand: bUpper,
                    rawBrand: item.brand,
                    origin: 'Database Bengkel',
                    code: 'DB',
                    roda: item.wheel_type === 'Roda 2' ? 2 : 4,
                    wheel: item.wheel_type,
                    models: []
                };
                CATALOG_DATA.push(brandEntry);
            }
            const exists = brandEntry.models.some(m => m.name.toLowerCase() === item.name.toLowerCase());
            if (!exists) {
                brandEntry.models.unshift({ name: item.name, body: item.vehicle_type || (brandEntry.roda === 2 ? 'Matic / Skutik' : 'MPV') });
            }
        });
    }

    const SWATCH_LIST = Array.isArray(window.PAINT_SWATCHES) && window.PAINT_SWATCHES.length > 0
        ? window.PAINT_SWATCHES
        : [
            { name: "Putih (Super White)", hex: "#F8FAFC", border: "#CBD5E1" },
            { name: "Hitam (Attitude Black)", hex: "#0F172A", border: "#334155" },
            { name: "Silver Metallic", hex: "#CBD5E1", border: "#94A3B8" },
            { name: "Abu-Abu (Gunmetal Grey)", hex: "#475569", border: "#334155" },
            { name: "Merah (Crimson Red)", hex: "#DC2626", border: "#991B1B" },
            { name: "Biru (Deep Blue Mica)", hex: "#1D4ED8", border: "#1E3A8A" },
        ];

    const BODY_OPTIONS_4W = [
        'MPV',
        'SUV',
        'Crossover / Compact SUV',
        'LCGC',
        'Hatchback',
        'Sedan',
        'Pick Up / Double Cabin',
        'Minibus / Van / Niaga',
        'Sport / Coupe'
    ];

    const BODY_OPTIONS_2W = [
        'Matic / Skutik',
        'Bebek / Cub',
        'Sport / Naked',
        'Trail / Adventure',
        'Big Bike / Moge (>250cc)'
    ];

    const FUEL_OPTIONS_4W = [
        { value: 'Bensin', label: 'Bensin', sub: 'Gasoline' },
        { value: 'Diesel', label: 'Diesel', sub: 'Solar / Dex' },
        { value: 'Hybrid', label: 'Hybrid', sub: 'HEV / e-Power' },
        { value: 'Listrik (EV)', label: 'Listrik (EV)', sub: 'Full Electric' }
    ];

    const FUEL_OPTIONS_2W = [
        { value: 'Bensin', label: 'Bensin', sub: 'Pertalite / Pertamax' },
        { value: 'Listrik (EV)', label: 'Listrik (EV)', sub: 'Motor Listrik' }
    ];

    const TRANS_OPTIONS_4W = [
        { value: 'Automatic (AT / CVT)', label: 'Automatic (AT / CVT)', short: 'AT / CVT' },
        { value: 'Manual (MT)', label: 'Manual (MT)', short: 'MT' }
    ];

    const TRANS_OPTIONS_2W = [
        { value: 'Matic (CVT)', label: 'Otomatis / Matic (CVT)', short: 'MATIC' },
        { value: 'Manual Kopling', label: 'Manual Kopling (Sport / Trail)', short: 'MANUAL' },
        { value: 'Semi-Otomatis (Bebek)', label: 'Semi-Otomatis (Bebek / Cub)', short: 'SEMI-AUTO' }
    ];

    const QUICK_TAGS_4W = [
        'Oli Full Synthetic',
        'Mesin Turbo / Diesel',
        'Full PPF / Nano Coating',
        'Velg Aftermarket R18+',
        'Suspensi Ceper / Airsus',
        'Kondisi Kotor Berlumpur'
    ];

    const QUICK_TAGS_2W = [
        'Oli Matic / Scooter',
        'Full Coating / Cat Doff',
        'Knalpot Racing / Aftermarket',
        'Velg Repaint / Jari-Jari',
        'Cuci Kolong & Rantai Bersih'
    ];

    const PLATE_PREFIX_MAP = {
        'AB': 'DIY • YOGYAKARTA',
        'AD': 'SOLO RAYA',
        'AA': 'KEDU / MAGELANG',
        'H':  'SEMARANG',
        'R':  'BANYUMAS',
        'G':  'PEKALONGAN',
        'K':  'PATI',
        'B':  'JABODETABEK',
        'D':  'BANDUNG',
        'F':  'BOGOR / SUKABUMI',
        'E':  'CIREBON',
        'T':  'KARAWANG / PURWAKARTA',
        'Z':  'GARUT / TASIKMALAYA',
        'L':  'SURABAYA',
        'W':  'SIDOARJO / GRESIK',
        'N':  'MALANG / PASURUAN',
        'AG': 'KEDIRI / BLITAR',
        'AE': 'MADIUN / PONOROGO',
        'P':  'BESUKI / BANYUWANGI',
        'M':  'MADURA',
        'DK': 'BALI',
        'BG': 'SUMATERA SELATAN',
        'BK': 'SUMATERA UTARA',
        'BA': 'SUMATERA BARAT',
        'BM': 'RIAU',
        'BH': 'JAMBI',
        'BE': 'LAMPUNG'
    };

    let currentWheelClass   = @json($oldWheel);
    let currentRegion       = 'ALL';
    let selectedBrandObj    = null;
    let selectedModelName   = @json($oldModel);
    let currentBodyType     = @json($oldBody);
    let currentFuelType     = @json($oldFuel);
    let currentTransmission = @json($oldTrans);
    let currentPaintFinish  = 'Glossy / Metalik';
    let currentServiceType  = @json($oldService);

    function canAcceptService(srv) {
        if (!TODAY_QUOTA) return true;
        if (srv === 'Cuci') return Boolean(TODAY_QUOTA.can_accept_cuci ?? TODAY_QUOTA.is_open ?? true);
        if (srv === 'Servis') return Boolean(TODAY_QUOTA.can_accept_servis);
        if (srv === 'Kombo') return Boolean(TODAY_QUOTA.can_accept_kombo);
        return true;
    }

    function playWalkinClick() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(700, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(350, ctx.currentTime + 0.04);
            gain.gain.setValueAtTime(0.06, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.04);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.045);
        } catch (e) {}
    }

    function formatShortColor(fullColorName) {
        if (!fullColorName) return '-';
        return fullColorName.split('(')[0].trim();
    }

    function detectPlateRegion(plate) {
        const clean = plate.trim().toUpperCase();
        const match = clean.match(/^([A-Z]{1,2})\s*\d/);
        if (match && PLATE_PREFIX_MAP[match[1]]) {
            return PLATE_PREFIX_MAP[match[1]];
        }
        return '';
    }

    function syncLivePlate(val) {
        const clean = val.trim().toUpperCase();
        document.getElementById('previewPlateText').textContent = clean !== '' ? clean : 'AB 0000 XX';

        const regionText = detectPlateRegion(clean);
        const hintEl = document.getElementById('plateRegionHint');
        const hudTag = document.getElementById('previewPlateRegionTag');

        if (regionText !== '') {
            if (hintEl) hintEl.textContent = 'WILAYAH: ' + regionText;
            if (hudTag) {
                hudTag.textContent = regionText;
                hudTag.classList.remove('hidden');
            }
        } else {
            if (hintEl) hintEl.textContent = '';
            if (hudTag) hudTag.classList.add('hidden');
        }

        // Cek apakah plat nomor sudah pernah terdaftar (membantu pelanggan lansia/repeat)
        const compact = clean.replace(/\s+/g, '');
        const banner = document.getElementById('existingUnitMatchBanner');
        if (compact.length >= 4 && Array.isArray(REGISTERED_UNITS)) {
            const found = REGISTERED_UNITS.find(u => u.plate.replace(/\s+/g, '') === compact);
            if (found) {
                matchedExistingUnit = found;
                document.getElementById('existingUnitTitle').textContent =
                    `Unit Terdaftar: ${found.brand} ${found.vehicle_name} (${found.year || '-'})`;
                document.getElementById('existingUnitSubtitle').textContent =
                    `Pemilik: ${found.owner_name || 'Pelanggan'} • Warna: ${found.color || '-'}`;
                banner.classList.remove('hidden');
                banner.classList.add('flex');
            } else {
                matchedExistingUnit = null;
                banner.classList.add('hidden');
                banner.classList.remove('flex');
            }
        } else {
            matchedExistingUnit = null;
            banner.classList.add('hidden');
            banner.classList.remove('flex');
        }

        updateReadinessAndStepper();
    }

    function applyMatchedExistingUnit() {
        if (!matchedExistingUnit) return;
        playWalkinClick();
        const u = matchedExistingUnit;

        selectWheelClass(u.wheel_type || 'Roda 4', false);

        selectedBrandObj = CATALOG_DATA.find(b => b.brand === u.brand && b.wheel === u.wheel_type) || null;
        selectedModelName = u.vehicle_name;

        document.getElementById('hiddenBrand').value = u.brand;
        document.getElementById('hiddenVehicleName').value = u.vehicle_name;
        document.getElementById('previewBrandText').textContent = u.brand || '-';
        document.getElementById('previewModelTitle').textContent = u.vehicle_name || '-';
        document.getElementById('previewStatusText').textContent = 'REPEAT_UNIT ✓';
        document.getElementById('previewStatusText').className = 'font-mono text-[10px] text-emerald-400 font-black';

        if (u.vehicle_type) currentBodyType = u.vehicle_type;
        if (u.fuel_type) currentFuelType = u.fuel_type;
        if (u.transmission) currentTransmission = u.transmission;

        renderPowertrainControls(currentWheelClass);
        renderBrandAndModelGrid();

        if (u.year) {
            const yrBtn = document.querySelector(`.year-pill[data-year="${u.year}"]`);
            selectYear(u.year, yrBtn);
            if (!yrBtn) {
                const sel = document.getElementById('fullYearSelect');
                if (sel) sel.value = u.year;
            }
        }

        if (u.color) {
            document.getElementById('hiddenColor').value = u.color;
            document.getElementById('previewColorText').textContent = formatShortColor(u.color);
            const swIdx = SWATCH_LIST.findIndex(s => s.name.toLowerCase() === u.color.toLowerCase());
            if (swIdx >= 0) {
                const swBtn = document.querySelector(`.color-pill[data-swatch-idx="${swIdx}"]`);
                selectColorByIndex(swIdx, swBtn);
            }
        }

        if (u.owner_name && !u.owner_name.startsWith('Pelanggan Walk-In')) {
            document.getElementById('inputCustomer').value = u.owner_name;
        }
        if (u.owner_phone) {
            document.getElementById('inputCustomerPhone').value = u.owner_phone;
        }

        syncCustomerAndServicePreview();
        updateReadinessAndStepper();
    }

    function toggleManualEntryBox() {
        const box = document.getElementById('manualEntryBox');
        const icon = document.getElementById('manualToggleIcon');
        if (!box) return;

        const isHidden = box.classList.contains('hidden');
        if (isHidden) {
            box.classList.remove('hidden');
            if (icon) icon.textContent = '−';
        } else {
            box.classList.add('hidden');
            if (icon) icon.textContent = '+';
        }
    }

    function inferSmartSpecs(brandName, modelName, bodyType, wheel) {
        const text = (brandName + ' ' + modelName + ' ' + bodyType).toLowerCase();

        if (wheel === 'Roda 2') {
            let fuel = 'Bensin';
            if (/\b(ev|electric|gesits|alva|polytron)\b/.test(text)) {
                fuel = 'Listrik (EV)';
            }

            let trans = 'Matic (CVT)';
            if (bodyType.includes('Bebek') || /\b(supra|revo|sonic|mx king|jupiter|satria)\b/.test(text)) {
                trans = 'Semi-Otomatis (Bebek)';
            } else if (
                bodyType.includes('Sport') ||
                bodyType.includes('Trail') ||
                (bodyType.includes('Big Bike') && !/\b(forza|xmax|gts)\b/.test(text))
            ) {
                trans = 'Manual Kopling';
            }

            return { fuel, trans };
        }

        let fuel = 'Bensin';
        if (/\b(ev|ioniq|air ev|binguo|cloud|atto|seal|dolphin|bz4x|leaf)\b/.test(text)) {
            fuel = 'Listrik (EV)';
        } else if (/\b(hybrid|zenix|e-power|300h)\b/.test(text)) {
            fuel = 'Hybrid';
        } else if (/\b(2\.8|2\.4|diesel|pajero|triton|l300|hilux|hiace|panther|mu-x|d-max|traga|elf|ranger|everest|trailblazer|colorado|gran max|carry)\b/.test(text)) {
            fuel = 'Diesel';
        }

        let trans = 'Automatic (AT / CVT)';
        if (/\b(l300|carry|gran max|traga|elf|civic type r|gr yaris|gr86|wrx)\b/.test(text)) {
            trans = 'Manual (MT)';
        }

        return { fuel, trans };
    }

    function renderPowertrainControls(wheel) {
        const bodyOptions  = wheel === 'Roda 2' ? BODY_OPTIONS_2W : BODY_OPTIONS_4W;
        const fuelOptions  = wheel === 'Roda 2' ? FUEL_OPTIONS_2W : FUEL_OPTIONS_4W;
        const transOptions = wheel === 'Roda 2' ? TRANS_OPTIONS_2W : TRANS_OPTIONS_4W;

        if (!bodyOptions.includes(currentBodyType)) currentBodyType = bodyOptions[0];
        if (!fuelOptions.some(f => f.value === currentFuelType)) currentFuelType = fuelOptions[0].value;
        if (!transOptions.some(t => t.value === currentTransmission)) currentTransmission = transOptions[0].value;

        const bodyContainer = document.getElementById('bodyTypePillsContainer');
        if (bodyContainer) {
            bodyContainer.innerHTML = bodyOptions.map(b => {
                const active = currentBodyType === b;
                const safeB = b.replace(/'/g, "\\'");
                return `
                    <button type="button"
                            onclick="selectBodyType('${safeB}')"
                            class="px-3.5 py-2 rounded-xl border ${active ? 'border-slate-950 bg-slate-950 text-amber-300 font-black shadow-sm' : 'border-slate-200 bg-slate-50/70 hover:bg-white hover:border-slate-950 text-slate-700 font-bold'} text-xs transition-all cursor-pointer">
                        ${b}
                    </button>
                `;
            }).join('');
        }

        const fuelContainer = document.getElementById('fuelPillsContainer');
        if (fuelContainer) {
            fuelContainer.innerHTML = fuelOptions.map(f => {
                const active = currentFuelType === f.value;
                return `
                    <button type="button"
                            onclick="selectFuelType('${f.value}')"
                            class="p-3 rounded-xl border ${active ? 'border-slate-950 bg-slate-950 text-white shadow-sm' : 'border-slate-200 bg-white hover:border-slate-400 text-slate-700'} text-left transition-all cursor-pointer">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-black ${active ? 'text-amber-300' : ''}">${f.label}</span>
                            ${active ? '<span class="w-2 h-2 rounded-full bg-emerald-400"></span>' : ''}
                        </div>
                        <span class="block font-mono text-[9px] ${active ? 'text-slate-300' : 'text-slate-400'} mt-0.5">${f.sub}</span>
                    </button>
                `;
            }).join('');
        }

        const transContainer = document.getElementById('transmissionPillsContainer');
        if (transContainer) {
            transContainer.innerHTML = transOptions.map(t => {
                const active = currentTransmission === t.value;
                return `
                    <button type="button"
                            onclick="selectTransmission('${t.value}')"
                            class="px-3.5 py-2.5 rounded-xl border ${active ? 'border-slate-950 bg-slate-950 text-white shadow-sm' : 'border-slate-200 bg-white hover:border-slate-400 text-slate-700'} flex items-center justify-between text-left transition-all cursor-pointer">
                        <span class="text-xs font-extrabold">${t.label}</span>
                        <span class="px-2 py-0.5 rounded ${active ? 'bg-amber-400 text-slate-950' : 'bg-slate-100 text-slate-500'} font-mono text-[9px] font-black">${t.short}</span>
                    </button>
                `;
            }).join('');
        }

        syncAllHiddenAndPreview();
    }

    function syncAllHiddenAndPreview() {
        document.getElementById('hiddenVehicleType').value = currentBodyType;
        document.getElementById('hiddenFuelType').value = currentFuelType;
        document.getElementById('hiddenTransmission').value = currentTransmission;

        if (currentWheelClass) {
            document.getElementById('previewClassBadge').textContent = currentWheelClass.toUpperCase() + ' • ' + currentBodyType;
        }

        const transObj = (currentWheelClass === 'Roda 2' ? TRANS_OPTIONS_2W : TRANS_OPTIONS_4W)
            .find(t => t.value === currentTransmission);
        const shortTrans = transObj ? transObj.short : currentTransmission;

        document.getElementById('previewPowertrainText').textContent = currentFuelType.toUpperCase() + ' • ' + shortTrans;
    }

    function selectBodyType(bodyType) {
        currentBodyType = bodyType;
        if (currentWheelClass === 'Roda 2' && selectedModelName) {
            const inferred = inferSmartSpecs('', selectedModelName, bodyType, 'Roda 2');
            currentTransmission = inferred.trans;
        }
        renderPowertrainControls(currentWheelClass || 'Roda 4');
    }

    function selectFuelType(fuel) {
        currentFuelType = fuel;
        renderPowertrainControls(currentWheelClass || 'Roda 4');
    }

    function selectTransmission(trans) {
        currentTransmission = trans;
        renderPowertrainControls(currentWheelClass || 'Roda 4');
    }

    function renderPaintSwatches() {
        const container = document.getElementById('paintSwatchContainer');
        const currentColor = document.getElementById('hiddenColor').value;
        if (!container) return;

        const swatchButtons = SWATCH_LIST.map((sw, idx) => {
            const isSelected = currentColor === sw.name;
            return `
                <button type="button"
                        data-swatch-idx="${idx}"
                        onclick="selectColorByIndex(${idx}, this)"
                        class="color-pill inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border ${isSelected ? 'border-slate-950 bg-slate-950 text-amber-300 font-black shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-500 font-bold'} text-xs cursor-pointer transition-all">
                    <span class="w-3.5 h-3.5 rounded-full border shrink-0" style="background: ${sw.hex}; border-color: ${sw.border || '#cbd5e1'};"></span>
                    <span>${sw.name}</span>
                </button>
            `;
        }).join('');

        const customButton = `
            <button type="button"
                    id="btnCustomColorPill"
                    onclick="openCustomColorBox()"
                    class="color-pill inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 hover:border-slate-950 text-slate-700 font-bold text-xs cursor-pointer transition-all">
                <span>+ Warna Custom...</span>
            </button>
        `;

        container.innerHTML = swatchButtons + customButton;
    }

    function selectColorByIndex(idx, btn) {
        const sw = SWATCH_LIST[idx];
        if (!sw) return;

        const customBox = document.getElementById('customColorBox');
        if (customBox) customBox.classList.add('hidden');

        document.getElementById('hiddenColor').value = sw.name;
        document.getElementById('previewColorText').textContent = formatShortColor(sw.name);
        document.getElementById('previewColorDot').style.background = sw.hex;

        const glow = document.getElementById('previewAmbientGlow');
        if (glow) glow.style.background = sw.hex.includes('gradient') ? '#F59E0B' : sw.hex;

        document.querySelectorAll('.color-pill').forEach(p => {
            if (p.id === 'btnCustomColorPill') {
                p.className = 'color-pill inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 hover:border-slate-950 text-slate-700 font-bold text-xs cursor-pointer transition-all';
            } else {
                p.className = 'color-pill inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 hover:border-slate-500 font-bold text-xs cursor-pointer transition-all';
            }
        });
        if (btn) {
            btn.className = 'color-pill inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-950 bg-slate-950 text-amber-300 font-black shadow-sm text-xs cursor-pointer transition-all';
        }
    }

    function openCustomColorBox() {
        const customBox = document.getElementById('customColorBox');
        if (customBox) customBox.classList.remove('hidden');

        document.querySelectorAll('.color-pill').forEach(p => {
            p.className = 'color-pill inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 hover:border-slate-500 font-bold text-xs cursor-pointer transition-all';
        });
        const customBtn = document.getElementById('btnCustomColorPill');
        if (customBtn) {
            customBtn.className = 'color-pill inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-950 bg-slate-950 text-amber-300 font-black text-xs cursor-pointer transition-all';
        }
        syncCustomColor();
    }

    function syncCustomColor() {
        const hex = document.getElementById('customColorPicker').value;
        const name = document.getElementById('customColorNameInput').value.trim() || 'Custom Paint';
        document.getElementById('hiddenColor').value = name;
        document.getElementById('previewColorText').textContent = name;
        document.getElementById('previewColorDot').style.background = hex;

        const glow = document.getElementById('previewAmbientGlow');
        if (glow) glow.style.background = hex;
    }

    function selectPaintFinish(finishName, btn) {
        currentPaintFinish = finishName;
        document.getElementById('previewFinishText').textContent = finishName.toUpperCase();

        document.querySelectorAll('.finish-pill').forEach(p => {
            p.className = 'finish-pill px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-600 hover:border-slate-400 font-bold text-[11px] cursor-pointer transition-all inline-flex items-center gap-1.5';
        });
        if (btn) {
            btn.className = 'finish-pill px-3.5 py-1.5 rounded-xl border border-slate-950 bg-slate-950 text-amber-300 font-black shadow-xs text-[11px] cursor-pointer transition-all inline-flex items-center gap-1.5';
        }
    }

    function renderQuickNoteTags(wheel) {
        const container = document.getElementById('quickNoteTagsContainer');
        if (!container) return;

        const tags = wheel === 'Roda 2' ? QUICK_TAGS_2W : QUICK_TAGS_4W;
        container.innerHTML = tags.map(tag => {
            const safeTag = tag.replace(/'/g, "\\'");
            return `
                <button type="button"
                        onclick="toggleQuickNoteTag('${safeTag}', this)"
                        class="note-tag-pill px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:border-slate-950 hover:bg-white text-[11px] font-semibold text-slate-700 cursor-pointer transition-all">
                    + ${tag}
                </button>
            `;
        }).join('');
    }

    function toggleQuickNoteTag(tagText, btn) {
        const input = document.getElementById('notesInput');
        if (!input) return;

        let parts = input.value.split(',').map(s => s.trim()).filter(Boolean);
        const idx = parts.findIndex(p => p.toLowerCase() === tagText.toLowerCase());
        if (idx >= 0) {
            parts.splice(idx, 1);
            if (btn) {
                btn.className = 'note-tag-pill px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:border-slate-950 hover:bg-white text-[11px] font-semibold text-slate-700 cursor-pointer transition-all';
                btn.textContent = '+ ' + tagText;
            }
        } else {
            parts.push(tagText);
            if (btn) {
                btn.className = 'note-tag-pill px-2.5 py-1 rounded-lg border border-slate-950 bg-slate-950 text-amber-300 text-[11px] font-bold cursor-pointer transition-all';
                btn.textContent = '✓ ' + tagText;
            }
        }
        input.value = parts.join(', ');
    }

    function appendQuickComplaint(text) {
        playWalkinClick();
        const el = document.getElementById('complaintInput');
        if (!el) return;
        const current = el.value.trim();
        if (current.toLowerCase().includes(text.toLowerCase())) return;
        el.value = current !== '' ? (current + ', ' + text) : text;
    }

    function formatOdometerInput(el) {
        const digits = el.value.replace(/\D/g, '');
        el.value = digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    }

    function refreshQuotaBadgesFromState() {
        if (!TODAY_QUOTA) return;
        const isOpen = Boolean(TODAY_QUOTA.is_open ?? true);
        const sLeft  = Number(TODAY_QUOTA.sisa_servis ?? 0);
        const kLeft  = Number(TODAY_QUOTA.sisa_kombo ?? 0);
        const cUsed  = Number(TODAY_QUOTA.terpakai_cuci ?? 0);

        const nServis = document.getElementById('noticeSisaServis');
        const nKombo  = document.getElementById('noticeSisaKombo');
        const nCuci   = document.getElementById('noticeCuciStatus');
        if (nServis) nServis.textContent = sLeft;
        if (nKombo)  nKombo.textContent  = kLeft;
        if (nCuci)   nCuci.textContent   = isOpen ? `Tanpa Batas (${cUsed} unit)` : 'Tutup';

        const bCuci = document.getElementById('badgeQuotaCuci');
        if (bCuci) {
            const ok = canAcceptService('Cuci');
            bCuci.textContent = ok ? `TANPA BATAS (${cUsed} UNIT)` : 'BENGKEL TUTUP';
            bCuci.className = `px-2 py-0.5 rounded ${ok ? 'bg-emerald-500/20 text-emerald-300 border-emerald-400/30' : 'bg-rose-500/20 text-rose-300 border-rose-400/30'} border font-mono text-[9px] font-black uppercase`;
        }

        const bServis = document.getElementById('badgeQuotaServis');
        if (bServis) {
            const ok = canAcceptService('Servis');
            bServis.textContent = ok ? `SISA ${sLeft} SLOT` : (isOpen ? 'KUOTA PENUH' : 'BENGKEL TUTUP');
            bServis.className = `px-2 py-0.5 rounded ${ok ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-rose-50 text-rose-700 border-rose-200'} border font-mono text-[9px] font-black uppercase`;
        }

        const bKombo = document.getElementById('badgeQuotaKombo');
        if (bKombo) {
            const ok = canAcceptService('Kombo');
            bKombo.textContent = ok ? `SISA ${kLeft} SLOT` : (isOpen ? 'KUOTA PENUH' : 'BENGKEL TUTUP');
            bKombo.className = `px-2 py-0.5 rounded ${ok ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-rose-50 text-rose-700 border-rose-200'} border font-mono text-[9px] font-black uppercase`;
        }
    }

    function applyServiceCardsAvailability() {
        const is2W = currentWheelClass === 'Roda 2';
        const rules = {
            Cuci:   canAcceptService('Cuci'),
            Servis: !is2W && canAcceptService('Servis'),
            Kombo:  !is2W && canAcceptService('Kombo'),
        };

        const cardMap = { Cuci: 'cardCuci', Servis: 'cardServis', Kombo: 'cardKombo' };
        Object.keys(cardMap).forEach(key => {
            const cEl = document.getElementById(cardMap[key]);
            if (!cEl) return;
            if (rules[key]) {
                cEl.style.opacity = '1';
                cEl.style.pointerEvents = 'auto';
            } else {
                cEl.style.opacity = '0.35';
                cEl.style.pointerEvents = 'none';
            }
        });

        // Jika layanan aktif saat ini penuh/tidak tersedia, pindahkan otomatis ke layanan yang masih punya slot
        if (!rules[currentServiceType]) {
            const fallback = ['Cuci', 'Servis', 'Kombo'].find(k => rules[k]);
            if (fallback) {
                selectServiceType(fallback, true);
            }
        }
    }

    function selectServiceType(srv, force = false) {
        if (currentWheelClass === 'Roda 2' && srv !== 'Cuci') return;
        if (!force && !canAcceptService(srv)) return;

        playWalkinClick();
        currentServiceType = srv;

        const radioMap = { Cuci: 'radioCuci', Servis: 'radioServis', Kombo: 'radioKombo' };
        const cardMap  = { Cuci: 'cardCuci', Servis: 'cardServis', Kombo: 'cardKombo' };

        Object.keys(cardMap).forEach(key => {
            const cEl = document.getElementById(cardMap[key]);
            const rEl = document.getElementById(radioMap[key]);
            if (!cEl || !rEl) return;

            if (key === srv) {
                rEl.checked = true;
                cEl.className = 'service-card cursor-pointer p-4 rounded-2xl border-2 border-slate-950 bg-slate-950 text-white flex flex-col justify-between gap-2 transition-all shadow-md';
                cEl.querySelector('p.text-\\[11px\\]').className = 'text-[11px] text-slate-300 mt-0.5';
            } else {
                rEl.checked = false;
                cEl.className = 'service-card cursor-pointer p-4 rounded-2xl border-2 border-slate-200 bg-white hover:border-slate-950 text-slate-900 flex flex-col justify-between gap-2 transition-all';
                cEl.querySelector('p.text-\\[11px\\]').className = 'text-[11px] text-slate-500 mt-0.5';
            }
        });

        syncCustomerAndServicePreview();
    }

    function syncCustomerAndServicePreview() {
        const custName = (document.getElementById('inputCustomer')?.value || '').trim();
        const prevCust = document.getElementById('previewCustomerName');
        const prevSrv  = document.getElementById('previewServiceBadge');

        if (prevCust) {
            prevCust.textContent = custName !== '' ? custName : 'Pelanggan Umum';
        }
        if (prevSrv) {
            prevSrv.textContent = currentServiceType.toUpperCase();
        }
    }

    function updateReadinessAndStepper() {
        const plate = document.getElementById('plateInput').value.trim();
        const wheel = document.getElementById('hiddenWheelType').value.trim();
        const brand = document.getElementById('hiddenBrand').value.trim();
        const model = document.getElementById('hiddenVehicleName').value.trim();
        const year  = document.getElementById('hiddenYear').value.trim();

        let score = 0;
        const missing = [];
        if (plate !== '') score += 20; else missing.push('Pelat Nomor');
        if (wheel !== '') score += 20; else missing.push('Kategori Roda');
        if (brand !== '' && model !== '') score += 25; else missing.push('Merek & Model');
        if (year !== '') score += 15; else missing.push('Tahun Perakitan');
        if (currentServiceType !== '') score += 20;

        document.getElementById('readinessPercentText').textContent = score + '%';
        document.getElementById('readinessBarFill').style.width = score + '%';

        const hintEl = document.getElementById('formChecklistHint');
        if (hintEl) {
            if (missing.length === 0) {
                hintEl.innerHTML = '<span class="text-emerald-600">✓ Data lengkap — tiket siap diterbitkan ke antrean bengkel!</span>';
            } else {
                hintEl.textContent = 'Belum diisi: ' + missing.join(', ');
            }
        }

        setStepState('stepPill01', 'stepDot01', wheel !== '' && plate !== '', true);
        setStepState('stepPill02', 'stepDot02', brand !== '' && model !== '', wheel !== '');
        setStepState('stepPill03', 'stepDot03', brand !== '' && model !== '', brand !== '' && model !== '');
        setStepState('stepPill04', 'stepDot04', year !== '', brand !== '' && model !== '');
        setStepState('stepPill05', 'stepDot05', year !== '' && currentServiceType !== '', year !== '');
    }

    function setStepState(pillId, dotId, isDone, isActive) {
        const pill = document.getElementById(pillId);
        const dot  = document.getElementById(dotId);
        if (!pill || !dot) return;

        if (isDone) {
            pill.className = 'px-3 py-2.5 rounded-xl bg-emerald-500/15 border border-emerald-400/40 text-emerald-300 font-black flex items-center justify-between transition-all';
            dot.className  = 'w-2 h-2 rounded-full bg-emerald-400';
        } else if (isActive) {
            pill.className = 'px-3 py-2.5 rounded-xl bg-white/10 border border-amber-400/50 text-amber-300 font-black flex items-center justify-between transition-all';
            dot.className  = 'w-2 h-2 rounded-full bg-amber-400 animate-pulse';
        } else {
            pill.className = 'px-3 py-2.5 rounded-xl bg-white/[0.03] border border-white/10 text-slate-400 font-bold flex items-center justify-between transition-all';
            dot.className  = 'w-2 h-2 rounded-full bg-slate-600';
        }
    }

    function selectWheelClass(wheel, resetSelection = true) {
        playWalkinClick();
        currentWheelClass = wheel;
        document.getElementById('hiddenWheelType').value = wheel;

        const promptBox = document.getElementById('wheelSelectionPrompt');
        const wrapper   = document.getElementById('configuratorDetailsWrapper');
        if (promptBox) promptBox.classList.add('hidden');
        if (wrapper && wrapper.classList.contains('hidden')) {
            wrapper.classList.remove('hidden');
            wrapper.classList.add('animate-reveal');
        }

        const btn4 = document.getElementById('btnClass4W');
        const btn2 = document.getElementById('btnClass2W');
        const bdg4 = document.getElementById('badgeClass4W');
        const bdg2 = document.getElementById('badgeClass2W');
        const ico4 = document.getElementById('iconBox4W');
        const ico2 = document.getElementById('iconBox2W');
        const svg4 = document.getElementById('previewSvg4W');
        const svg2 = document.getElementById('previewSvg2W');
        const srvRule = document.getElementById('serviceRuleBadge');

        if (wheel === 'Roda 4') {
            btn4.className = 'group p-5 rounded-2xl border-2 border-slate-950 bg-slate-950 text-white shadow-xl text-left flex items-center justify-between gap-3 transition-all cursor-pointer';
            btn4.querySelector('span.text-sm').className = 'block text-sm font-black text-white uppercase mt-0.5';
            btn4.querySelector('span.text-\\[11px\\]').className = 'block text-[11px] text-slate-300 mt-0.5';
            ico4.className = 'w-12 h-12 rounded-2xl bg-white/10 border border-amber-400/30 flex items-center justify-center text-amber-300 shrink-0';
            bdg4.className = 'px-3 py-1 rounded-lg bg-amber-400 text-slate-950 font-mono text-[10px] font-black uppercase';
            bdg4.textContent = 'AKTIF';

            btn2.className = 'group p-5 rounded-2xl border-2 border-slate-200/90 bg-white hover:border-slate-950 text-left flex items-center justify-between gap-3 transition-all cursor-pointer';
            btn2.querySelector('span.text-sm').className = 'block text-sm font-black text-slate-950 uppercase mt-0.5';
            btn2.querySelector('span.text-\\[11px\\]').className = 'block text-[11px] text-slate-500 mt-0.5';
            ico2.className = 'w-12 h-12 rounded-2xl bg-slate-100 group-hover:bg-slate-950 border border-slate-200 flex items-center justify-center text-slate-800 group-hover:text-amber-300 shrink-0 transition-colors';
            bdg2.className = 'px-3 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-600 font-mono text-[10px] font-black uppercase';
            bdg2.textContent = 'PILIH';

            if (svg4) svg4.classList.remove('hidden');
            if (svg2) svg2.classList.add('hidden');
            document.getElementById('previewWheelSubtitle').textContent = '4-WHEEL FULL PIT • MOBIL';
            if (srvRule) srvRule.textContent = '4 RODA: CUCI / SERVIS / KOMBO';

            if (resetSelection) {
                currentBodyType = 'MPV';
                currentFuelType = 'Bensin';
                currentTransmission = 'Automatic (AT / CVT)';
            }
        } else {
            btn2.className = 'group p-5 rounded-2xl border-2 border-slate-950 bg-slate-950 text-white shadow-xl text-left flex items-center justify-between gap-3 transition-all cursor-pointer';
            btn2.querySelector('span.text-sm').className = 'block text-sm font-black text-white uppercase mt-0.5';
            btn2.querySelector('span.text-\\[11px\\]').className = 'block text-[11px] text-slate-300 mt-0.5';
            ico2.className = 'w-12 h-12 rounded-2xl bg-white/10 border border-amber-400/30 flex items-center justify-center text-amber-300 shrink-0';
            bdg2.className = 'px-3 py-1 rounded-lg bg-amber-400 text-slate-950 font-mono text-[10px] font-black uppercase';
            bdg2.textContent = 'AKTIF';

            btn4.className = 'group p-5 rounded-2xl border-2 border-slate-200/90 bg-white hover:border-slate-950 text-left flex items-center justify-between gap-3 transition-all cursor-pointer';
            btn4.querySelector('span.text-sm').className = 'block text-sm font-black text-slate-950 uppercase mt-0.5';
            btn4.querySelector('span.text-\\[11px\\]').className = 'block text-[11px] text-slate-500 mt-0.5';
            ico4.className = 'w-12 h-12 rounded-2xl bg-slate-100 group-hover:bg-slate-950 border border-slate-200 flex items-center justify-center text-slate-800 group-hover:text-amber-300 shrink-0 transition-colors';
            bdg4.className = 'px-3 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-600 font-mono text-[10px] font-black uppercase';
            bdg4.textContent = 'PILIH';

            if (svg2) svg2.classList.remove('hidden');
            if (svg4) svg4.classList.add('hidden');
            document.getElementById('previewWheelSubtitle').textContent = '2-WHEEL EXPRESS • MOTOR';

            // Kunci Motor hanya ke layanan Cuci
            selectServiceType('Cuci', true);
            if (srvRule) srvRule.textContent = '2 RODA: KHUSUS CUCI KENDARAAN';

            if (resetSelection) {
                currentBodyType = 'Matic / Skutik';
                currentFuelType = 'Bensin';
                currentTransmission = 'Matic (CVT)';
            }
        }

        if (resetSelection) {
            selectedBrandObj = null;
            selectedModelName = '';
            document.getElementById('hiddenBrand').value = '';
            document.getElementById('hiddenVehicleName').value = '';
            document.getElementById('previewBrandText').textContent = '-';
            document.getElementById('previewModelTitle').textContent = 'PILIH MEREK & MODEL';
            document.getElementById('previewStatusText').textContent = '-';
            document.getElementById('previewStatusText').className = 'font-mono text-[10px] text-slate-400 font-bold';
        }

        applyServiceCardsAvailability();
        renderPowertrainControls(wheel);
        renderQuickNoteTags(wheel);
        renderBrandAndModelGrid();
        syncCustomerAndServicePreview();
        updateReadinessAndStepper();
    }

    function setRegionFilter(region, btn) {
        currentRegion = region;
        document.querySelectorAll('.region-pill').forEach(p => {
            p.className = 'region-pill px-3.5 py-1.5 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200 font-mono text-[10px] font-bold uppercase cursor-pointer';
        });
        if (btn) {
            btn.className = 'region-pill px-3.5 py-1.5 rounded-lg bg-slate-950 text-amber-300 font-mono text-[10px] font-black uppercase cursor-pointer shadow-xs';
        }
        renderBrandAndModelGrid();
    }

    function resetCatalogFilter() {
        document.getElementById('vehicleSearchInput').value = '';
        setRegionFilter('ALL', document.querySelector('.region-pill'));
    }

    function matchRegionCode(code, filterRegion) {
        if (filterRegion === 'ALL') return true;
        if (filterRegion === 'JPN') return code === 'JPN';
        if (filterRegion === 'KOR_CHN') return code === 'KOR' || code === 'CHN';
        if (filterRegion === 'EUR_USA') return code === 'EUR' || code === 'USA';
        return true;
    }

    function renderBrandAndModelGrid() {
        const keyword = document.getElementById('vehicleSearchInput').value.trim().toLowerCase();
        const brandGrid = document.getElementById('brandGridContainer');
        const modelGrid = document.getElementById('modelGridContainer');

        const filteredBrands = CATALOG_DATA.filter(b => {
            if (b.wheel !== currentWheelClass) return false;
            if (!matchRegionCode(b.code, currentRegion)) return false;
            if (keyword === '') return true;
            const matchBrand = b.brand.toLowerCase().includes(keyword) || b.origin.toLowerCase().includes(keyword);
            const matchModel = b.models.some(m => m.name.toLowerCase().includes(keyword));
            return matchBrand || matchModel;
        });

        document.getElementById('brandCountLabel').textContent = filteredBrands.length + ' PABRIKAN';

        brandGrid.innerHTML = filteredBrands.map(b => {
            const isSelected = selectedBrandObj && selectedBrandObj.brand === b.brand;
            return `
                <button type="button"
                        onclick="selectBrand('${b.brand.replace(/'/g, "\\'")}')"
                        class="p-3 rounded-xl border ${isSelected ? 'border-slate-950 bg-slate-950 text-white shadow-md ring-2 ring-amber-400/40' : 'border-slate-200 bg-white hover:border-slate-950 text-slate-900'} text-left transition-all cursor-pointer">
                    <div class="flex items-center justify-between font-mono text-[9px] ${isSelected ? 'text-amber-300' : 'text-slate-400'}">
                        <span>${b.code} • ${b.roda}W</span>
                        <span>${b.models.length}</span>
                    </div>
                    <span class="block text-xs font-black tracking-wide mt-1 truncate">${b.brand}</span>
                    <span class="block text-[10px] ${isSelected ? 'text-slate-300' : 'text-slate-400'} truncate mt-0.5">${b.origin}</span>
                </button>
            `;
        }).join('');

        let modelsToShow = [];
        if (selectedBrandObj) {
            modelsToShow = selectedBrandObj.models
                .filter(m => keyword === '' || m.name.toLowerCase().includes(keyword) || selectedBrandObj.brand.toLowerCase().includes(keyword))
                .map(m => ({ ...m, brand: selectedBrandObj.brand, origin: selectedBrandObj.origin }));
            document.getElementById('modelCountLabel').textContent = selectedBrandObj.brand + ' (' + modelsToShow.length + ' MODEL)';
        } else if (keyword !== '') {
            filteredBrands.forEach(b => {
                b.models.forEach(m => {
                    if (m.name.toLowerCase().includes(keyword) || b.brand.toLowerCase().includes(keyword)) {
                        modelsToShow.push({ ...m, brand: b.brand, origin: b.origin });
                    }
                });
            });
            document.getElementById('modelCountLabel').textContent = modelsToShow.length + ' HASIL PENCARIAN';
        } else {
            document.getElementById('modelCountLabel').textContent = 'PILIH PABRIKAN DI ATAS';
            modelGrid.innerHTML = `
                <div class="col-span-full p-4 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs text-slate-500">
                    Klik salah satu kotak merek/pabrikan di atas untuk menampilkan daftar model kendaraan.
                </div>
            `;
            return;
        }

        if (modelsToShow.length === 0) {
            modelGrid.innerHTML = `
                <div class="col-span-full p-4 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs text-slate-500">
                    Model tidak ditemukan di daftar. Klik tombol input manual di bawah untuk mengetik unit pelanggan.
                </div>
            `;
            return;
        }

        modelGrid.innerHTML = modelsToShow.map(m => {
            const active = selectedModelName === m.name;
            const safeBrand = m.brand.replace(/'/g, "\\'");
            const safeModel = m.name.replace(/'/g, "\\'");
            const safeBody  = m.body.replace(/'/g, "\\'");
            return `
                <button type="button"
                        onclick="selectModel('${safeBrand}', '${safeModel}', '${safeBody}')"
                        class="p-3.5 rounded-xl border ${active ? 'border-slate-950 bg-amber-50/70 text-slate-950 font-black shadow-xs ring-1 ring-amber-400' : 'border-slate-200 bg-white hover:border-slate-950 text-slate-800'} text-left flex items-center justify-between gap-2 transition-all cursor-pointer">
                    <div>
                        <span class="block text-xs font-extrabold">${m.name}</span>
                        <span class="block font-mono text-[9px] text-slate-400 mt-0.5">${m.brand} • ${m.origin}</span>
                    </div>
                    <span class="px-2 py-0.5 rounded ${active ? 'bg-slate-950 text-amber-300' : 'bg-slate-900 text-white'} font-mono text-[9px] font-black shrink-0">${m.body}</span>
                </button>
            `;
        }).join('');
    }

    function selectBrand(brandName) {
        playWalkinClick();
        selectedBrandObj = CATALOG_DATA.find(b => b.brand === brandName && b.wheel === currentWheelClass) || null;
        document.getElementById('hiddenBrand').value = brandName;
        document.getElementById('previewBrandText').textContent = brandName;
        renderBrandAndModelGrid();
        updateReadinessAndStepper();
    }

    function selectModel(brandName, modelName, bodyType) {
        playWalkinClick();
        selectedModelName = modelName;
        document.getElementById('hiddenBrand').value = brandName;
        document.getElementById('hiddenVehicleName').value = modelName;

        document.getElementById('previewBrandText').textContent = brandName;
        document.getElementById('previewModelTitle').textContent = modelName;
        document.getElementById('previewStatusText').textContent = 'VERIFIED ✓';
        document.getElementById('previewStatusText').className = 'font-mono text-[10px] text-emerald-400 font-black';

        currentBodyType = bodyType;
        const smart = inferSmartSpecs(brandName, modelName, bodyType, currentWheelClass);
        currentFuelType = smart.fuel;
        currentTransmission = smart.trans;

        const badge = document.getElementById('smartSpecBadge');
        if (badge) {
            badge.textContent = 'SMART_DETECTED: ' + smart.fuel.toUpperCase() + ' ✓';
            badge.className = 'px-2.5 py-0.5 rounded-full bg-emerald-950 border border-emerald-500/40 font-mono text-[10px] font-black text-emerald-300 uppercase';
        }

        renderPowertrainControls(currentWheelClass);
        renderBrandAndModelGrid();
        updateReadinessAndStepper();
    }

    function syncManualInput() {
        const b = document.getElementById('manualBrandInput').value.trim().toUpperCase();
        const m = document.getElementById('manualModelInput').value.trim();

        if (b !== '') {
            document.getElementById('hiddenBrand').value = b;
            document.getElementById('previewBrandText').textContent = b;
        }
        if (m !== '') {
            selectedModelName = m;
            document.getElementById('hiddenVehicleName').value = m;
            document.getElementById('previewModelTitle').textContent = m;
            document.getElementById('previewStatusText').textContent = 'CUSTOM ✓';
            document.getElementById('previewStatusText').className = 'font-mono text-[10px] text-amber-300 font-black';

            const smart = inferSmartSpecs(b, m, currentBodyType, currentWheelClass);
            currentFuelType = smart.fuel;
            currentTransmission = smart.trans;
            renderPowertrainControls(currentWheelClass);
        }
        updateReadinessAndStepper();
    }

    function selectYear(yr, btn) {
        if (!yr) return;
        const numYear = parseInt(yr, 10);
        document.getElementById('hiddenYear').value = yr;
        document.getElementById('previewYearText').textContent = yr;

        const genBadge = document.getElementById('yearGenerationBadge');
        if (genBadge && !isNaN(numYear)) {
            let label = '';
            if (numYear >= 2024) label = 'UNIT BARU / GARANSI PABRIK';
            else if (numYear >= 2019) label = 'GENERASI MODERN';
            else if (numYear >= 2010) label = 'PERAWATAN BERKALA / TUNE-UP';
            else label = 'UNIT KLASIK / KOLEKSI';

            genBadge.textContent = label;
            genBadge.classList.remove('hidden');
        }

        document.querySelectorAll('.year-pill').forEach(p => {
            p.className = 'year-pill py-2.5 px-2 rounded-xl border bg-white text-slate-700 border-slate-200 hover:border-slate-950 font-bold font-mono text-xs text-center cursor-pointer transition-all';
        });
        if (btn) {
            btn.className = 'year-pill py-2.5 px-2 rounded-xl border bg-slate-950 text-amber-300 border-slate-950 font-black font-mono text-xs text-center shadow-md cursor-pointer transition-all';
            document.getElementById('fullYearSelect').value = '';
        }
        updateReadinessAndStepper();
    }

    function openWalkinTutorial() {
        playWalkinClick();
        const modal = document.getElementById('walkinTutorialModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeWalkinTutorial() {
        playWalkinClick();
        const modal = document.getElementById('walkinTutorialModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.getElementById('walkinConfiguratorForm').addEventListener('submit', function (e) {
        const plate = document.getElementById('plateInput').value.trim();
        const wheel = document.getElementById('hiddenWheelType').value.trim();
        const brand = document.getElementById('hiddenBrand').value.trim();
        const model = document.getElementById('hiddenVehicleName').value.trim();
        const year  = document.getElementById('hiddenYear').value.trim();

        let errMsg = '';
        if (!plate) errMsg = 'Nomor polisi / plat kendaraan wajib diisi terlebih dahulu.';
        else if (!wheel) errMsg = 'Silakan pilih kategori Roda Empat (Mobil) atau Roda Dua (Motor).';
        else if (!brand || !model) errMsg = 'Silakan pilih Merek & Model kendaraan dari katalog (atau isi manual).';
        else if (!year) errMsg = 'Silakan pilih Tahun Perakitan kendaraan pada bagian 04.';
        else if (!canAcceptService(currentServiceType)) {
            errMsg = `Kuota layanan "${currentServiceType}" untuk hari ini sudah PENUH atau bengkel sedang ditutup oleh Super Admin.`;
        }

        if (errMsg !== '') {
            e.preventDefault();
            const alertBox = document.getElementById('clientValidationAlert');
            document.getElementById('clientValidationMessage').textContent = errMsg;
            alertBox.classList.remove('hidden');
            alertBox.classList.add('flex');
            alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        const notesEl = document.getElementById('notesInput');
        const odoEl   = document.getElementById('odometerInput');
        const extraMeta = [];

        if (currentPaintFinish && currentPaintFinish !== 'Glossy / Metalik') {
            extraMeta.push('Cat: ' + currentPaintFinish);
        }
        if (odoEl && odoEl.value.trim() !== '') {
            extraMeta.push('Odo: ' + odoEl.value.trim() + ' KM');
        }

        if (extraMeta.length > 0 && notesEl) {
            const rawNote = notesEl.value.trim();
            const prefix = '[' + extraMeta.join(' • ') + ']';
            notesEl.value = rawNote !== '' ? (prefix + ' ' + rawNote) : prefix;
        }
    });

    // Live Sync kuota Servis, Kombo, & Cuci Tanpa Batas dari Super Admin setiap 6 detik
    setInterval(async () => {
        try {
            const res = await fetch(@json(route('quota.live_status')), {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const data = await res.json();
            if (!data.ok || !data.quota) return;

            TODAY_QUOTA = data.quota;
            refreshQuotaBadgesFromState();
            applyServiceCardsAvailability();
        } catch (e) {}
    }, 6000);

    document.addEventListener('DOMContentLoaded', function () {
        renderPaintSwatches();

        const initialSwatchIdx = SWATCH_LIST.findIndex(s => s.name === @json($oldColor));
        if (initialSwatchIdx >= 0) {
            const btn = document.querySelector(`.color-pill[data-swatch-idx="${initialSwatchIdx}"]`);
            selectColorByIndex(initialSwatchIdx, btn);
        }

        const initialPlate = @json($oldPlate);
        if (initialPlate) {
            syncLivePlate(initialPlate);
        }

        const initialYear = @json($oldYear);
        if (initialYear) {
            const yrBtn = document.querySelector(`.year-pill[data-year="${initialYear}"]`);
            selectYear(initialYear, yrBtn);
        }

        const initialWheel = @json($oldWheel);
        const initialBrand = @json($oldBrand);

        if (initialWheel === 'Roda 4' || initialWheel === 'Roda 2') {
            if (initialBrand) {
                selectedBrandObj = CATALOG_DATA.find(b => b.brand === initialBrand && b.wheel === initialWheel) || null;
            }
            selectWheelClass(initialWheel, false);
        }

        refreshQuotaBadgesFromState();
        selectServiceType(@json($oldService), true);
        applyServiceCardsAvailability();
        updateReadinessAndStepper();
    });
</script>
@endsection
