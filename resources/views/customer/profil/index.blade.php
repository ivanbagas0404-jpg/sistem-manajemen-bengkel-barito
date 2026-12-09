@extends('layouts.customer')

@section('title', 'Garasi Profil Kendaraan - Auto Barito Garage')

@section('content')
<style>
    .hud-cut {
        clip-path: polygon(11px 0, 100% 0, 100% calc(100% - 11px), calc(100% - 11px) 100%, 0 100%, 0 11px);
    }
    .luxury-gold-bar {
        background: linear-gradient(90deg, #92400e 0%, #d97706 25%, #fef08a 50%, #d97706 75%, #0891b2 100%);
    }
    .luxury-gold-text {
        background: linear-gradient(135deg, #fde68a 0%, #f59e0b 50%, #fef3c7 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .obsidian-hero {
        background:
            radial-gradient(circle at 88% 15%, rgba(245, 158, 11, 0.18), transparent 45%),
            radial-gradient(circle at 12% 85%, rgba(6, 182, 212, 0.15), transparent 45%),
            linear-gradient(135deg, #060912 0%, #0f172a 55%, #080c16 100%);
    }
    .bay-telemetry-stage {
        background:
            radial-gradient(circle at 85% 20%, rgba(245, 158, 11, 0.14), transparent 45%),
            radial-gradient(circle at 15% 85%, rgba(6, 182, 212, 0.14), transparent 45%),
            linear-gradient(180deg, #0b1120 0%, #060912 100%);
    }
    .plate-embossed {
        background: linear-gradient(180deg, #1e293b 0%, #050811 100%);
        box-shadow:
            inset 0 1px 1px rgba(255, 255, 255, 0.25),
            inset 0 -2px 4px rgba(0, 0, 0, 0.9),
            0 10px 24px rgba(0, 0, 0, 0.55);
    }
    .luxury-bay-card {
        box-shadow:
            0 20px 40px -15px rgba(15, 23, 42, 0.08),
            0 4px 12px -4px rgba(15, 23, 42, 0.04);
    }
    @keyframes modalPop {
        from {
            opacity: 0;
            transform: scale(0.96) translateY(10px);
        }
        to {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }
    .animate-modal {
        animation: modalPop 0.26s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
</style>

@php
    $fleet = ($vehicles ?? collect());
    $totalCount = $fleet->count();
    $count4W = $fleet->where('jumlah_roda', 4)->count();
    $count2W = $fleet->where('jumlah_roda', 2)->count();

    $urlCreate = route('customer.kendaraan.create');
    $urlBooking = route('customer.layanan');

    function resolvePaintHex($colorName) {
        $c = strtolower((string) $colorName);
        if (str_contains($c, 'putih') || str_contains($c, 'white')) return '#F8FAFC';
        if (str_contains($c, 'hitam') || str_contains($c, 'black')) return '#0F172A';
        if (str_contains($c, 'silver')) return '#CBD5E1';
        if (str_contains($c, 'abu') || str_contains($c, 'grey') || str_contains($c, 'gray')) return '#64748B';
        if (str_contains($c, 'merah') || str_contains($c, 'red')) return '#DC2626';
        if (str_contains($c, 'biru') || str_contains($c, 'blue')) return '#2563EB';
        if (str_contains($c, 'cokelat') || str_contains($c, 'bronze') || str_contains($c, 'brown')) return '#78350F';
        if (str_contains($c, 'kuning') || str_contains($c, 'gold') || str_contains($c, 'emas')) return '#F59E0B';
        if (str_contains($c, 'hijau') || str_contains($c, 'green')) return '#16A34A';
        if (str_contains($c, 'oranye') || str_contains($c, 'orange')) return '#EA580C';
        return '#38BDF8';
    }
@endphp

<div class="max-w-6xl mx-auto space-y-6 pb-20">

    <!-- FLASH NOTIFICATION -->
    @if(session('success'))
        <div id="flashToast" class="p-4 rounded-2xl bg-slate-950 text-white border border-emerald-400/50 shadow-xl flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 font-black flex items-center justify-center shrink-0">✓</span>
                <div>
                    <span class="block font-mono text-[9px] font-black uppercase tracking-widest text-emerald-400">SYSTEM_UPDATED</span>
                    <p class="text-xs font-bold text-slate-100">{{ session('success') }}</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('flashToast').remove()" class="text-slate-400 hover:text-white text-xs font-bold px-2 cursor-pointer">✕</button>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-950 text-white border border-rose-500 shadow-xl space-y-1">
            <p class="text-xs font-mono font-black uppercase text-rose-300">GAGAL MEMPROSES DATA:</p>
            <ul class="list-disc list-inside text-xs text-rose-100">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- OBSIDIAN SHOWROOM HERO BANNER -->
    <div class="obsidian-hero rounded-3xl border border-slate-800 shadow-2xl overflow-hidden text-white">
        <div class="h-1.5 w-full luxury-gold-bar"></div>

        <div class="p-6 md:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-3 max-w-2xl">
                <div class="flex flex-wrap items-center gap-2 font-mono text-[10px] font-black uppercase tracking-widest">
                    <span class="px-2.5 py-1 rounded-md bg-emerald-500/15 border border-emerald-400/30 text-emerald-300">
                        ● SIGNATURE SHOWROOM • AUTO BARITO GARAGE
                    </span>
                    <span class="px-2.5 py-1 rounded-md bg-amber-400/15 border border-amber-400/30 text-amber-300">
                        VIP FLEET HANGAR
                    </span>
                </div>

                <h1 class="text-2xl md:text-4xl font-black italic uppercase tracking-tight leading-none">
                    GARASI PROFIL <span class="luxury-gold-text">KENDARAAN</span>
                </h1>

                <p class="text-xs md:text-sm text-slate-300/90 leading-relaxed">
                    Pusat kendali armada pribadi Anda. Kelola identitas unit, ubah spesifikasi tipe & warna, atur <strong>Primary Machine</strong>, dan reservasi pit bengkel dalam satu klik.
                </p>

                <!-- TELEMETRY COUNTERS -->
                <div class="flex flex-wrap items-center gap-2.5 pt-1 font-mono text-[11px]">
                    <div class="px-3.5 py-2 rounded-xl bg-white/[0.05] border border-white/10">
                        <span class="text-slate-400">TOTAL ARMADA:</span>
                        <strong class="text-white ml-1">{{ str_pad($totalCount, 2, '0', STR_PAD_LEFT) }} UNIT</strong>
                    </div>
                    <div class="px-3.5 py-2 rounded-xl bg-white/[0.05] border border-white/10">
                        <span class="text-slate-400">RODA 4 (MOBIL):</span>
                        <strong class="text-cyan-300 ml-1">{{ $count4W }}</strong>
                    </div>
                    <div class="px-3.5 py-2 rounded-xl bg-white/[0.05] border border-white/10">
                        <span class="text-slate-400">RODA 2 (MOTOR):</span>
                        <strong class="text-amber-300 ml-1">{{ $count2W }}</strong>
                    </div>
                </div>
            </div>

            <!-- RIGHT ACTION BOX -->
            <div class="flex flex-col sm:flex-row lg:flex-col items-stretch sm:items-center lg:items-end gap-3 shrink-0">
                <div class="px-4 py-2.5 rounded-2xl bg-black/50 border border-white/10 text-left lg:text-right font-mono">
                    <span class="block text-[9px] text-slate-400 uppercase tracking-widest">STATUS AKSES ARMADA</span>
                    <span class="block text-xs font-black text-emerald-400 mt-0.5">
                        {{ $totalCount > 0 ? 'VIP PIT READY ✓' : 'MENUNGGU UNIT PERTAMA' }}
                    </span>
                </div>

                <a href="{{ $urlCreate }}"
                   class="px-5 py-3.5 bg-gradient-to-r from-amber-400 via-amber-300 to-cyan-300 hover:brightness-110 text-slate-950 font-black text-xs uppercase tracking-wider hud-cut shadow-lg shadow-amber-500/20 transition-all inline-flex items-center justify-center gap-2">
                    <span>+ TAMBAH UNIT BARU</span>
                </a>
            </div>
        </div>
    </div>

    @if($totalCount === 0)
        <!-- TAMPILAN SAAT GARASI MASIH KOSONG (0 UNIT) -->
        @include('customer.profil.partials.empty-garasi')
    @else
        <!-- COMMAND & FILTER BAR -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 font-mono text-[10px]">
                <button type="button" onclick="filterFleet('ALL', this)" class="fleet-filter-btn px-3.5 py-2 rounded-xl bg-slate-950 text-amber-300 font-black uppercase cursor-pointer transition-all">
                    SEMUA UNIT ({{ $totalCount }})
                </button>
                <button type="button" onclick="filterFleet('4', this)" class="fleet-filter-btn px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold uppercase cursor-pointer transition-all">
                    RODA 4 • MOBIL ({{ $count4W }})
                </button>
                <button type="button" onclick="filterFleet('2', this)" class="fleet-filter-btn px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold uppercase cursor-pointer transition-all">
                    RODA 2 • MOTOR ({{ $count2W }})
                </button>
                <button type="button" onclick="filterFleet('PRIMARY', this)" class="fleet-filter-btn px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold uppercase cursor-pointer transition-all">
                    ★ PRIMARY
                </button>
            </div>

            <div class="flex items-center gap-2">
                <div class="relative flex-1 md:w-64">
                    <input type="text"
                           id="fleetSearchInput"
                           oninput="applyFleetFilter()"
                           placeholder="Cari plat, wilayah, merek..."
                           class="w-full pl-9 pr-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs font-semibold text-slate-800">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>

                <a href="{{ $urlBooking }}"
                   class="px-4 py-2 rounded-xl bg-slate-950 hover:bg-cyan-600 text-white font-mono text-[10px] font-black uppercase tracking-wider transition-colors shrink-0">
                    PILIH LAYANAN ›
                </a>
            </div>
        </div>

        <!-- PIT BAY GRID -->
        <div id="fleetGridContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

            @foreach($fleet as $index => $unit)
                @php
                    $bayNumber = str_pad($index + 1, 2, '0', STR_PAD_LEFT);
                    $roda = (int) ($unit->jumlah_roda ?? 4);
                    $is4W = $roda === 4;
                    $tipeNama = $unit->tipeKendaraan->nama_tipe ?? ($is4W ? 'MOBIL (RODA 4)' : 'MOTOR (RODA 2)');
                    $tipeKeterangan = $unit->tipeKendaraan->keterangan ?? '';
                    $paintHex = resolvePaintHex($unit->color ?? 'Putih');

                    $unitPayload = [
                        'id'                => $unit->id,
                        'bay'               => 'BAY_' . $bayNumber,
                        'plate_number'      => $unit->plate_number,
                        'jumlah_roda'       => $roda,
                        'tipe_kendaraan_id' => $unit->tipe_kendaraan_id,
                        'tipe_nama'         => $tipeNama,
                        'tipe_keterangan'   => $tipeKeterangan,
                        'brand'             => $unit->brand ?? 'UMUM',
                        'vehicle_name'      => $unit->vehicle_name,
                        'year'              => $unit->year ?? '-',
                        'color'             => $unit->color ?? 'Putih (Super White)',
                        'is_primary'        => (bool) $unit->is_primary,
                        'paint_hex'         => $paintHex,
                    ];
                @endphp

                <div class="fleet-card bg-white rounded-3xl border {{ $unit->is_primary ? 'border-amber-400/80 ring-2 ring-amber-400/20' : 'border-slate-200/90' }} luxury-bay-card overflow-hidden flex flex-col justify-between transition-all hover:-translate-y-1"
                     data-roda="{{ $roda }}"
                     data-primary="{{ $unit->is_primary ? '1' : '0' }}"
                     data-search="{{ strtolower(($unit->plate_number ?? '') . ' ' . ($unit->brand ?? '') . ' ' . ($unit->vehicle_name ?? '') . ' ' . ($unit->year ?? '') . ' ' . $tipeNama) }}"
                     data-vehicle='@json($unitPayload)'>

                    <div class="h-1 w-full {{ $unit->is_primary ? 'luxury-gold-bar' : 'bg-slate-200' }}"></div>

                    <div class="p-5 space-y-4 flex-1 flex flex-col justify-between">
                        <div class="space-y-4">
                            <!-- BAY HEADER & QUICK CRUD ICONS -->
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-[10px] font-black text-slate-400">BAY_{{ $bayNumber }}</span>
                                    @if($unit->is_primary)
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 border border-amber-300 font-mono text-[9px] font-black text-amber-900 uppercase">
                                            ★ PRIMARY MACHINE
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('customer.kendaraan.primary', $unit->id) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    title="Tetapkan sebagai Unit Utama"
                                                    class="px-2 py-0.5 rounded-full bg-slate-100 hover:bg-amber-100 border border-slate-200 hover:border-amber-300 font-mono text-[9px] font-bold text-slate-600 hover:text-amber-900 uppercase transition-colors cursor-pointer">
                                                ☆ JADIKAN UTAMA
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                <!-- QUICK ACTION BUTTONS: DETAIL, EDIT, DELETE -->
                                <div class="flex items-center gap-1">
                                    <button type="button"
                                            onclick="openDetailModal(this)"
                                            title="Detail & Spesifikasi"
                                            class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-950 text-slate-600 hover:text-cyan-300 flex items-center justify-center transition-colors cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </button>

                                    <button type="button"
                                            onclick="openEditModal(this)"
                                            title="Edit Kendaraan"
                                            class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-amber-400 text-slate-600 hover:text-slate-950 flex items-center justify-center transition-colors cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>

                                    <button type="button"
                                            onclick="openDeleteModal(this)"
                                            title="Hapus Kendaraan"
                                            class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white flex items-center justify-center transition-colors cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- OBSIDIAN TELEMETRY & PLATE STAGE -->
                            <div class="bay-telemetry-stage rounded-2xl p-4 text-white border border-slate-800 space-y-3.5 relative overflow-hidden">
                                <div class="pointer-events-none absolute -right-4 -top-4 w-28 h-28 rounded-full blur-2xl opacity-30"
                                     style="background: {{ $paintHex }};"></div>

                                <div class="relative z-10 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="block font-mono text-[8px] font-bold tracking-widest text-amber-300 uppercase">CHASSIS TELEMETRY</span>
                                        <span class="block font-mono text-[10px] font-black text-white mt-0.5">
                                            {{ $is4W ? '4-WHEEL FULL PIT' : '2-WHEEL EXPRESS' }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 font-mono text-[8px] text-emerald-400 mt-1">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> VERIFIED_SPEC
                                        </span>
                                    </div>

                                    @if($is4W)
                                        <svg class="w-24 h-11 text-cyan-300 drop-shadow-[0_0_8px_rgba(34,211,238,0.4)] shrink-0" viewBox="0 0 160 64" fill="none" stroke="currentColor" stroke-width="2.2">
                                            <path d="M16 42 L22 26 L48 15 L106 15 L134 26 L146 32 L146 44 L132 44" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M46 44 L112 44" stroke-linecap="round"/>
                                            <path d="M52 19 L52 28 L104 28 L100 19 Z" stroke-width="1.5" opacity="0.8"/>
                                            <circle cx="36" cy="45" r="11" />
                                            <circle cx="36" cy="45" r="4.5" />
                                            <circle cx="122" cy="45" r="11" />
                                            <circle cx="122" cy="45" r="4.5" />
                                        </svg>
                                    @else
                                        <svg class="w-20 h-11 text-amber-300 drop-shadow-[0_0_8px_rgba(245,158,11,0.5)] shrink-0" viewBox="0 0 140 64" fill="none" stroke="currentColor" stroke-width="2.2">
                                            <circle cx="30" cy="46" r="13" />
                                            <circle cx="30" cy="46" r="5" />
                                            <circle cx="110" cy="46" r="13" />
                                            <circle cx="110" cy="46" r="5" />
                                            <path d="M30 46 L54 28 L82 26 L110 46" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M48 24 L68 20 L86 16 L96 24" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M84 16 L92 10 L100 12" stroke-linecap="round"/>
                                        </svg>
                                    @endif
                                </div>

                                <!-- EMBOSSED PLATE BOX + WILAYAH TNKB -->
                                <div class="plate-embossed rounded-xl p-3 border border-slate-700/80 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <span class="block font-mono text-[8px] text-slate-400 uppercase tracking-widest">NOMOR REGISTRASI UNIT</span>
                                        <span class="block font-mono text-lg font-black tracking-[0.18em] text-white mt-0.5">
                                            {{ strtoupper($unit->plate_number) }}
                                        </span>
                                        <span class="plate-region-badge hidden mt-1 px-2 py-0.5 rounded bg-amber-400/15 border border-amber-400/30 font-mono text-[8px] font-black text-amber-300 uppercase truncate max-w-[190px]"
                                              data-plate="{{ strtoupper($unit->plate_number) }}">
                                        </span>
                                    </div>
                                    <span class="px-2 py-1 rounded bg-white/10 border border-white/15 font-mono text-[9px] font-black text-cyan-300 uppercase text-right shrink-0">
                                        RODA {{ $roda }}<br>
                                        <span class="text-amber-300">{{ strtoupper($tipeNama) }}</span>
                                    </span>
                                </div>
                            </div>

                            <!-- BRAND, MODEL & CHIPS -->
                            <div class="space-y-2.5">
                                <div class="flex items-center gap-2 font-mono text-[10px]">
                                    <span class="px-2 py-0.5 rounded bg-slate-950 text-amber-300 font-black uppercase">{{ $unit->brand ?? 'UNIT' }}</span>
                                    <span class="text-slate-500 font-bold">{{ $tipeNama }}</span>
                                </div>

                                <h3 class="text-base font-black italic uppercase tracking-tight text-slate-950 leading-snug">
                                    {{ $unit->vehicle_name }}
                                </h3>

                                <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold text-slate-600">
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200/80 font-mono text-[10px]">
                                        TAHUN {{ $unit->year ?? '-' }}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200/80 text-[11px]">
                                        <span class="w-2.5 h-2.5 rounded-full border border-slate-400 shrink-0" style="background: {{ $paintHex }};"></span>
                                        <span class="truncate max-w-[140px]">{{ $unit->color ?? 'Putih' }}</span>
                                    </span>
                                </div>
                            </div>

                            <!-- PIT ACCESS SERVICES -->
                            <div class="pt-2 border-t border-slate-100 space-y-1.5">
                                <div class="flex items-center justify-between font-mono text-[9px] font-black uppercase text-slate-400">
                                    <span>PIT_ACCESS UNLOCKED</span>
                                    <span class="text-emerald-600">{{ $is4W ? 'SERVIS • CUCI • COMBO' : 'CUCI MOTOR EXPRESS' }}</span>
                                </div>
                                <div class="flex flex-wrap gap-1.5 text-[10px] font-extrabold">
                                    @if($is4W)
                                        <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200/70">Servis Berkala</span>
                                        <span class="px-2.5 py-1 rounded-lg bg-cyan-50 text-cyan-700 border border-cyan-200/70">Cuci Mobil</span>
                                        <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200/70">Paket Combo</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200/70">Cuci Motor Express (Rp 15.000)</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- FOOTER CRUD & BOOKING BAR -->
                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <button type="button"
                                        onclick="openEditModal(this)"
                                        class="px-2.5 py-2 rounded-xl border border-slate-200 hover:border-slate-950 hover:bg-slate-950 hover:text-amber-300 text-[10px] font-mono font-black text-slate-700 uppercase transition-all cursor-pointer">
                                    EDIT
                                </button>
                                <button type="button"
                                        onclick="openDeleteModal(this)"
                                        class="px-2.5 py-2 rounded-xl border border-rose-200 hover:bg-rose-600 text-[10px] font-mono font-black text-rose-600 hover:text-white uppercase transition-all cursor-pointer">
                                    HAPUS
                                </button>
                            </div>

                            <a href="{{ $urlBooking }}?vehicle_id={{ $unit->id }}"
                               class="px-4 py-2 bg-slate-950 hover:bg-amber-400 text-amber-300 hover:text-slate-950 font-mono text-[10px] font-black uppercase tracking-wider hud-cut transition-all inline-flex items-center gap-1.5">
                                <span>PILIH LAYANAN</span>
                                <span>›</span>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach

            <!-- EMPTY SEARCH STATE -->
            <div id="emptyFilterState" class="hidden col-span-full p-10 rounded-3xl bg-white border border-dashed border-slate-300 text-center space-y-2">
                <p class="text-sm font-black uppercase text-slate-900">Tidak ada unit yang sesuai dengan filter</p>
                <p class="text-xs text-slate-500">Coba ubah kata kunci pencarian atau pilih kategori "Semua Unit".</p>
            </div>

            <!-- PIT BAY SLOT: TAMBAH UNIT BARU -->
            <a href="{{ $urlCreate }}"
               class="group obsidian-hero rounded-3xl border border-slate-800 hover:border-amber-400/70 shadow-xl p-6 flex flex-col justify-between min-h-[420px] text-white transition-all hover:-translate-y-1">
                <div class="flex items-center justify-between font-mono text-[10px]">
                    <span class="text-slate-400 font-bold">BAY_{{ str_pad($totalCount + 1, 2, '0', STR_PAD_LEFT) }} // +SLOT</span>
                    <span class="px-2.5 py-0.5 rounded bg-cyan-500/15 border border-cyan-400/30 text-cyan-300 font-black">OPEN BAY</span>
                </div>

                <div class="text-center space-y-4 my-auto py-8">
                    <div class="w-16 h-16 mx-auto rounded-2xl bg-gradient-to-br from-cyan-400 to-blue-600 group-hover:from-amber-300 group-hover:to-amber-500 text-slate-950 flex items-center justify-center text-2xl font-black shadow-lg shadow-cyan-500/25 transition-all group-hover:scale-110">
                        +
                    </div>
                    <div class="space-y-1.5">
                        <h3 class="text-base font-black italic uppercase tracking-wide text-white">
                            TAMBAH UNIT KE GARASI
                        </h3>
                        <p class="text-xs text-slate-400 max-w-xs mx-auto leading-relaxed">
                            Daftarkan mobil atau motor tambahan untuk membuka akses booking cepat & riwayat servis terpisah.
                        </p>
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-2 px-5 py-2.5 bg-cyan-400 group-hover:bg-amber-300 text-slate-950 font-mono text-[11px] font-black uppercase tracking-wider hud-cut transition-colors">
                            + INPUT KENDARAAN
                        </span>
                    </div>
                </div>

                <div class="text-center font-mono text-[9px] text-slate-500 uppercase tracking-widest border-t border-white/10 pt-3">
                    AUTO BARITO GARAGE • FLEET EXPANSION
                </div>
            </a>

        </div>
    @endif

    <!-- KETENTUAN LAYANAN FOOTER CARD -->
    <div class="bg-white rounded-3xl border border-slate-200/90 p-5 md:p-6 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-2xl bg-slate-950 text-amber-300 font-black flex items-center justify-center shrink-0">
                i
            </div>
            <div>
                <h4 class="text-xs md:text-sm font-black uppercase text-slate-950">
                    Ketentuan Layanan Berdasarkan Kategori Kendaraan
                </h4>
                <p class="text-xs text-slate-500 mt-0.5">
                    Sistem otomatis menyesuaikan paket perawatan bengkel berdasarkan spesifikasi jumlah roda unit yang Anda pilih.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 font-mono text-[11px] font-bold">
            <span class="px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800">
                ● Roda 4: Servis, Cuci & Combo
            </span>
            <span class="px-3.5 py-2 rounded-xl bg-cyan-50 border border-cyan-200 text-cyan-800">
                ● Roda 2: Khusus Cuci Motor
            </span>
        </div>
    </div>

</div>

<!-- MODAL 1: DETAIL & TELEMETRI KENDARAAN (READ) -->
<div id="detailVehicleModal" class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs items-center justify-center p-4">
    <div class="animate-modal bg-white rounded-3xl border border-slate-200 max-w-lg w-full overflow-hidden shadow-2xl">
        <div class="h-1.5 w-full luxury-gold-bar"></div>

        <div class="obsidian-hero p-6 text-white flex items-start justify-between gap-4">
            <div>
                <span id="detailBayBadge" class="font-mono text-[10px] font-black text-amber-300 uppercase tracking-widest">BAY_01 // TELEMETRY</span>
                <h3 id="detailModelTitle" class="text-xl font-black italic uppercase tracking-tight mt-1">-</h3>
                <p id="detailBrandSub" class="font-mono text-xs text-slate-300 mt-0.5">-</p>
            </div>
            <button type="button" onclick="closeModal('detailVehicleModal')" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold flex items-center justify-center cursor-pointer">✕</button>
        </div>

        <div class="p-6 space-y-4">
            <div class="plate-embossed rounded-2xl p-4 text-center text-white border border-slate-700">
                <span class="block font-mono text-[9px] text-slate-400 uppercase tracking-widest">LICENSE PLATE</span>
                <span id="detailPlateText" class="block font-mono text-2xl font-black tracking-[0.22em] mt-1">-</span>
                <span id="detailPlateRegionBadge" class="hidden inline-block mt-1.5 px-2.5 py-0.5 rounded bg-amber-400/15 border border-amber-400/30 font-mono text-[9px] font-black text-amber-300 uppercase">-</span>
            </div>

            <div class="grid grid-cols-2 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <span class="block font-mono text-[9px] text-slate-400 uppercase">KONFIGURASI RODA</span>
                    <strong id="detailRodaText" class="text-slate-900 mt-0.5 block">-</strong>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <span class="block font-mono text-[9px] text-slate-400 uppercase">TIPE KENDARAAN</span>
                    <strong id="detailTipeText" class="text-slate-900 mt-0.5 block">-</strong>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <span class="block font-mono text-[9px] text-slate-400 uppercase">TAHUN PERAKITAN</span>
                    <strong id="detailYear" class="text-slate-900 mt-0.5 block">-</strong>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <span class="block font-mono text-[9px] text-slate-400 uppercase">WARNA CAT</span>
                    <div class="flex items-center gap-2 mt-0.5">
                        <span id="detailColorDot" class="w-3 h-3 rounded-full border border-slate-400 shrink-0"></span>
                        <strong id="detailColor" class="text-slate-900 truncate">-</strong>
                    </div>
                </div>
            </div>

            <div id="detailKeteranganBox" class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200/80 text-xs">
                <span class="block font-mono text-[9px] font-black text-amber-900 uppercase">KETERANGAN TIPE</span>
                <p id="detailKeteranganText" class="text-slate-700 mt-1">-</p>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeModal('detailVehicleModal')" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-extrabold text-slate-700 hover:bg-slate-100 cursor-pointer">
                    Tutup
                </button>
                <a id="detailBookingLink" href="{{ $urlBooking }}" class="px-5 py-2.5 bg-slate-950 hover:bg-amber-400 text-amber-300 hover:text-slate-950 font-mono text-xs font-black uppercase hud-cut transition-colors">
                    BOOKING LAYANAN ›
                </a>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 2: EDIT KENDARAAN (UPDATE) -->
<div id="editVehicleModal" class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs items-center justify-center p-4 overflow-y-auto">
    <div class="animate-modal bg-white rounded-3xl border border-slate-200 max-w-2xl w-full overflow-hidden shadow-2xl my-8">
        <div class="h-1.5 w-full luxury-gold-bar"></div>

        <div class="obsidian-hero px-6 py-5 text-white flex items-center justify-between gap-4">
            <div>
                <span class="font-mono text-[10px] font-black text-amber-300 uppercase tracking-widest">UPDATE_VEHICLE_SPEC</span>
                <h3 class="text-lg font-black italic uppercase tracking-tight mt-0.5">EDIT DATA KENDARAAN</h3>
            </div>
            <button type="button" onclick="closeModal('editVehicleModal')" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold flex items-center justify-center cursor-pointer">✕</button>
        </div>

        <form id="editVehicleForm" method="POST" action="" class="p-6 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label class="block font-mono text-[10px] font-black uppercase text-slate-600">NOMOR POLISI *</label>
                        <span id="editPlateRegionHint" class="font-mono text-[9px] font-black text-amber-700 uppercase truncate"></span>
                    </div>
                    <input type="text"
                           name="plate_number"
                           id="editPlateInput"
                           oninput="syncEditPlateRegion(this.value)"
                           required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none font-mono text-sm font-black uppercase tracking-widest">
                </div>

                <div>
                    <label class="block font-mono text-[10px] font-black uppercase text-slate-600 mb-1">KATEGORI RODA *</label>
                    <select name="jumlah_roda" id="editRodaSelect" onchange="filterEditTipeOptions()" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs font-extrabold">
                        <option value="4">Roda 4 (Mobil)</option>
                        <option value="2">Roda 2 (Motor)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-mono text-[10px] font-black uppercase text-slate-600 mb-1">MEREK / PABRIKAN *</label>
                    <input type="text" name="brand" id="editBrandInput" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs font-black uppercase">
                </div>

                <div>
                    <label class="block font-mono text-[10px] font-black uppercase text-slate-600 mb-1">NAMA MODEL *</label>
                    <input type="text" name="vehicle_name" id="editModelInput" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs font-extrabold">
                </div>

                <div>
                    <label class="block font-mono text-[10px] font-black uppercase text-slate-600 mb-1">TIPE KENDARAAN</label>
                    <select name="tipe_kendaraan_id" id="editTipeSelect" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs font-bold">
                        <option value="">-- Umum / Sesuai Kategori Roda --</option>
                        @foreach($tipeKendaraans as $tipe)
                            <option value="{{ $tipe->id }}" data-roda="{{ $tipe->jumlah_roda }}">
                                {{ $tipe->nama_tipe }} (Roda {{ $tipe->jumlah_roda }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-mono text-[10px] font-black uppercase text-slate-600 mb-1">TAHUN PERAKITAN</label>
                    <input type="text" name="year" id="editYearInput" maxlength="10" placeholder="2023" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none font-mono text-xs font-black">
                </div>
            </div>

            <div>
                <label class="block font-mono text-[10px] font-black uppercase text-slate-600 mb-1">WARNA CAT KENDARAAN</label>
                <input type="text" name="color" id="editColorInput" placeholder="Putih (Super White)" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs font-bold">
            </div>

            <label class="flex items-center gap-2.5 p-3 rounded-xl bg-amber-50 border border-amber-200 cursor-pointer">
                <input type="checkbox" name="is_primary" id="editPrimaryCheckbox" value="1" class="w-4 h-4 accent-amber-500 rounded">
                <span class="text-xs font-extrabold text-amber-950">Tetapkan sebagai Primary Machine (Unit Utama)</span>
            </label>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                <button type="button" onclick="closeModal('editVehicleModal')" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-extrabold text-slate-700 hover:bg-slate-100 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-6 py-2.5 bg-slate-950 hover:bg-amber-400 text-amber-300 hover:text-slate-950 font-mono text-xs font-black uppercase tracking-wider hud-cut transition-colors cursor-pointer">
                    ✓ SIMPAN PERUBAHAN
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 3: KONFIRMASI HAPUS KENDARAAN (DELETE) -->
<div id="deleteVehicleModal" class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs items-center justify-center p-4">
    <div class="animate-modal bg-white rounded-3xl border border-slate-200 max-w-md w-full overflow-hidden shadow-2xl">
        <div class="h-1.5 w-full bg-rose-600"></div>

        <div class="p-6 space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center font-black text-lg shrink-0">
                    !
                </div>
                <div>
                    <span class="font-mono text-[10px] font-black text-rose-600 uppercase tracking-widest">CONFIRM_REMOVAL</span>
                    <h3 class="text-base font-black uppercase text-slate-950">HAPUS UNIT DARI GARASI?</h3>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-950 text-white border border-slate-800">
                <span id="deletePlateText" class="block font-mono text-lg font-black tracking-widest text-amber-300">-</span>
                <span id="deleteModelText" class="block text-xs font-bold text-slate-300 mt-0.5">-</span>
            </div>

            <p class="text-xs text-slate-500 leading-relaxed">
                Unit yang dihapus tidak akan muncul lagi pada pilihan kendaraan saat booking layanan. Tindakan ini tidak dapat dibatalkan.
            </p>

            <form id="deleteVehicleForm" method="POST" action="" class="pt-2 flex items-center justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button type="button" onclick="closeModal('deleteVehicleModal')" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-extrabold text-slate-700 hover:bg-slate-100 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-mono text-xs font-black uppercase tracking-wider hud-cut transition-colors cursor-pointer">
                    YA, HAPUS UNIT
                </button>
            </form>
        </div>
    </div>
</div>

<!-- DATABASE PLAT NOMOR SELURUH INDONESIA -->
<script src="{{ asset('js/plat-nomor-indonesia.js') }}"></script>

<script>
    let activeCategoryFilter = 'ALL';

    function resolveWilayahText(plateNumber) {
        if (!window.PlatNomorIndonesia) return '';
        const hasil = window.PlatNomorIndonesia.detect(plateNumber);
        if (!hasil.valid) return '';
        return `${hasil.labelLengkap} (${hasil.kodeDepan})`;
    }

    function syncEditPlateRegion(val) {
        const hint = document.getElementById('editPlateRegionHint');
        if (!hint) return;
        const wilayah = resolveWilayahText(val);
        hint.textContent = wilayah ? `WILAYAH: ${wilayah}` : '';
    }

    function filterFleet(category, btn) {
        activeCategoryFilter = category;
        document.querySelectorAll('.fleet-filter-btn').forEach(b => {
            b.className = 'fleet-filter-btn px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold uppercase cursor-pointer transition-all';
        });
        if (btn) {
            btn.className = 'fleet-filter-btn px-3.5 py-2 rounded-xl bg-slate-950 text-amber-300 font-black uppercase cursor-pointer transition-all';
        }
        applyFleetFilter();
    }

    function applyFleetFilter() {
        const query = (document.getElementById('fleetSearchInput')?.value || '').trim().toLowerCase();
        const cards = document.querySelectorAll('.fleet-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const roda = card.dataset.roda || '';
            const isPrimary = card.dataset.primary === '1';
            const searchPool = card.dataset.search || '';

            let matchCategory = true;
            if (activeCategoryFilter === '4') matchCategory = roda === '4';
            else if (activeCategoryFilter === '2') matchCategory = roda === '2';
            else if (activeCategoryFilter === 'PRIMARY') matchCategory = isPrimary;

            const matchSearch = query === '' || searchPool.includes(query);

            if (matchCategory && matchSearch) {
                card.classList.remove('hidden');
                visibleCount++;
            } else {
                card.classList.add('hidden');
            }
        });

        const emptyState = document.getElementById('emptyFilterState');
        if (emptyState) {
            if (cards.length > 0 && visibleCount === 0) emptyState.classList.remove('hidden');
            else emptyState.classList.add('hidden');
        }
    }

    function getVehicleFromTrigger(btn) {
        const card = btn.closest('.fleet-card');
        if (!card || !card.dataset.vehicle) return null;
        try {
            return JSON.parse(card.dataset.vehicle);
        } catch (e) {
            return null;
        }
    }

    function openModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function openDetailModal(btn) {
        const v = getVehicleFromTrigger(btn);
        if (!v) return;

        document.getElementById('detailBayBadge').textContent = v.bay + ' // CHASSIS TELEMETRY';
        document.getElementById('detailModelTitle').textContent = v.vehicle_name;
        document.getElementById('detailBrandSub').textContent = v.brand + ' • Roda ' + v.jumlah_roda;
        document.getElementById('detailPlateText').textContent = v.plate_number;

        const detailRegionBadge = document.getElementById('detailPlateRegionBadge');
        const wilayah = resolveWilayahText(v.plate_number);
        if (detailRegionBadge) {
            if (wilayah) {
                detailRegionBadge.textContent = wilayah;
                detailRegionBadge.classList.remove('hidden');
            } else {
                detailRegionBadge.classList.add('hidden');
            }
        }

        document.getElementById('detailRodaText').textContent = 'Roda ' + v.jumlah_roda + (v.jumlah_roda === 4 ? ' (Mobil)' : ' (Motor)');
        document.getElementById('detailTipeText').textContent = v.tipe_nama;
        document.getElementById('detailYear').textContent = 'Tahun ' + v.year;
        document.getElementById('detailColor').textContent = v.color;
        document.getElementById('detailColorDot').style.background = v.paint_hex || '#F8FAFC';
        document.getElementById('detailKeteranganText').textContent = v.tipe_keterangan
            ? v.tipe_keterangan
            : (v.jumlah_roda === 4 ? 'Mendukung layanan Servis Berkala, Cuci Mobil, dan Paket Combo.' : 'Mendukung layanan Cuci Motor Express.');
        document.getElementById('detailBookingLink').href = '{{ $urlBooking }}?vehicle_id=' + v.id;

        openModal('detailVehicleModal');
    }

    function filterEditTipeOptions() {
        const roda = document.getElementById('editRodaSelect').value;
        const select = document.getElementById('editTipeSelect');
        Array.from(select.options).forEach(opt => {
            if (!opt.value) {
                opt.hidden = false;
                return;
            }
            opt.hidden = opt.dataset.roda !== roda;
        });
    }

    function openEditModal(btn) {
        const v = getVehicleFromTrigger(btn);
        if (!v) return;

        document.getElementById('editVehicleForm').action = '{{ url('/customer/garasi') }}/' + v.id;
        document.getElementById('editPlateInput').value = v.plate_number;
        syncEditPlateRegion(v.plate_number);
        document.getElementById('editRodaSelect').value = String(v.jumlah_roda);
        filterEditTipeOptions();
        document.getElementById('editTipeSelect').value = v.tipe_kendaraan_id || '';
        document.getElementById('editBrandInput').value = v.brand;
        document.getElementById('editModelInput').value = v.vehicle_name;
        document.getElementById('editYearInput').value = v.year === '-' ? '' : v.year;
        document.getElementById('editColorInput').value = v.color;
        document.getElementById('editPrimaryCheckbox').checked = Boolean(v.is_primary);

        openModal('editVehicleModal');
    }

    function openDeleteModal(btn) {
        const v = getVehicleFromTrigger(btn);
        if (!v) return;

        document.getElementById('deleteVehicleForm').action = '{{ url('/customer/garasi') }}/' + v.id;
        document.getElementById('deletePlateText').textContent = v.plate_number;
        document.getElementById('deleteModelText').textContent = v.brand + ' ' + v.vehicle_name + ' (' + v.year + ')';

        openModal('deleteVehicleModal');
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.plate-region-badge').forEach(badge => {
            const plate = badge.getAttribute('data-plate') || '';
            const wilayah = resolveWilayahText(plate);
            if (wilayah) {
                badge.textContent = wilayah;
                badge.classList.remove('hidden');
                badge.classList.add('inline-block');

                const card = badge.closest('.fleet-card');
                if (card) {
                    card.dataset.search = (card.dataset.search || '') + ' ' + wilayah.toLowerCase();
                }
            }
        });
    });

    ['detailVehicleModal', 'editVehicleModal', 'deleteVehicleModal'].forEach(modalId => {
        const el = document.getElementById(modalId);
        if (el) {
            el.addEventListener('click', function (e) {
                if (e.target === el) closeModal(modalId);
            });
        }
    });
</script>
@endsection
