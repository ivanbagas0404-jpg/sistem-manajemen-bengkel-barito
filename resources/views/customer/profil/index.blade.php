@extends('layouts.customer')

@section('title', 'Garasi Profil Kendaraan - Auto Barito Garage')

@push('styles')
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
@endpush

@section('content')
@php
    $fleet      = ($vehicles ?? collect());
    $totalCount = $fleet->count();
    $count4W    = $fleet->where('jumlah_roda', 4)->count();
    $count2W    = $fleet->where('jumlah_roda', 2)->count();

    $urlCreate  = route('customer.kendaraan.create');
    $urlBooking = route('customer.layanan');

    $resolvePaintHex = static function (?string $colorName): string {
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
    };
@endphp

<div class="max-w-6xl mx-auto space-y-6 pb-20">

    <!-- FLASH NOTIFICATION -->
    @if(session('success'))
        <div id="flashToast" class="p-4 rounded-2xl bg-slate-950 text-white border border-emerald-400/50 shadow-xl flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 font-black flex items-center justify-center shrink-0">✓</span>
                <div>
                    <span class="block font-mono text-[11px] font-black uppercase tracking-wider text-emerald-400">DATA DIPERBARUI</span>
                    <p class="text-xs sm:text-sm font-bold text-slate-100">{{ session('success') }}</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('flashToast').remove()" class="text-slate-400 hover:text-white text-sm font-bold px-2.5 py-1 cursor-pointer">✕</button>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-950 text-white border border-rose-500 shadow-xl space-y-1">
            <p class="text-xs font-mono font-black uppercase text-rose-300">GAGAL MEMPROSES DATA:</p>
            <ul class="list-disc list-inside text-xs sm:text-sm text-rose-100">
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
                <div class="flex flex-wrap items-center gap-2 text-xs font-extrabold uppercase tracking-wider">
                    <span class="px-3 py-1 rounded-md bg-emerald-500/15 border border-emerald-400/30 text-emerald-300">
                        ● Showroom Garasi Pribadi • Auto Barito Garage
                    </span>
                    <span class="px-3 py-1 rounded-md bg-amber-400/15 border border-amber-400/30 text-amber-300">
                        Garasi VIP
                    </span>
                </div>

                <h1 class="text-2xl md:text-4xl font-black italic uppercase tracking-tight leading-tight">
                    GARASI PROFIL <span class="luxury-gold-text">KENDARAAN</span>
                </h1>

                <p class="text-xs md:text-sm text-slate-200 leading-relaxed">
                    Pusat kendali seluruh kendaraan Anda. Kelola pelat nomor, ubah spesifikasi tipe & warna, tetapkan <strong>Unit Utama (Primary)</strong>, dan pesan layanan bengkel dalam satu klik.
                </p>

                <!-- RINGKASAN JUMLAH ARMADA -->
                <div class="flex flex-wrap items-center gap-2.5 pt-1 font-mono text-xs">
                    <div class="px-3.5 py-2 rounded-xl bg-white/[0.06] border border-white/10">
                        <span class="text-slate-300">TOTAL UNIT:</span>
                        <strong class="text-white ml-1">{{ str_pad($totalCount, 2, '0', STR_PAD_LEFT) }} UNIT</strong>
                    </div>
                    <div class="px-3.5 py-2 rounded-xl bg-white/[0.06] border border-white/10">
                        <span class="text-slate-300">RODA 4 (MOBIL):</span>
                        <strong class="text-cyan-300 ml-1">{{ $count4W }}</strong>
                    </div>
                    <div class="px-3.5 py-2 rounded-xl bg-white/[0.06] border border-white/10">
                        <span class="text-slate-300">RODA 2 (MOTOR):</span>
                        <strong class="text-amber-300 ml-1">{{ $count2W }}</strong>
                    </div>
                </div>
            </div>

            <!-- RIGHT ACTION BOX -->
            <div class="flex flex-col sm:flex-row lg:flex-col items-stretch sm:items-center lg:items-end gap-3 shrink-0">
                <div class="px-4 py-2.5 rounded-2xl bg-black/50 border border-white/10 text-left lg:text-right font-mono">
                    <span class="block text-[11px] text-slate-300 uppercase tracking-wider">STATUS AKSES GARASI</span>
                    <span class="block text-xs font-black text-emerald-400 mt-0.5">
                        {{ $totalCount > 0 ? 'SIAP RESERVASI PIT ✓' : 'MENUNGGU UNIT PERTAMA' }}
                    </span>
                </div>

                <a href="{{ $urlCreate }}"
                   class="min-h-[46px] px-5 py-3.5 bg-gradient-to-r from-amber-400 via-amber-300 to-cyan-300 hover:brightness-110 text-slate-950 font-black text-xs sm:text-sm uppercase tracking-wider hud-cut shadow-lg shadow-amber-500/20 transition-all inline-flex items-center justify-center gap-2">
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
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <button type="button" onclick="filterFleet('ALL', this)" class="fleet-filter-btn min-h-[40px] px-3.5 py-2 rounded-xl bg-slate-950 text-amber-300 font-black uppercase cursor-pointer transition-all">
                    Semua Unit ({{ $totalCount }})
                </button>
                <button type="button" onclick="filterFleet('4', this)" class="fleet-filter-btn min-h-[40px] px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold uppercase cursor-pointer transition-all">
                    Roda 4 • Mobil ({{ $count4W }})
                </button>
                <button type="button" onclick="filterFleet('2', this)" class="fleet-filter-btn min-h-[40px] px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold uppercase cursor-pointer transition-all">
                    Roda 2 • Motor ({{ $count2W }})
                </button>
                <button type="button" onclick="filterFleet('PRIMARY', this)" class="fleet-filter-btn min-h-[40px] px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold uppercase cursor-pointer transition-all">
                    ★ Unit Utama
                </button>
            </div>

            <div class="flex items-center gap-2">
                <div class="relative flex-1 md:w-64">
                    <input type="text"
                           id="fleetSearchInput"
                           oninput="applyFleetFilter()"
                           placeholder="Cari plat, wilayah, merek..."
                           class="w-full min-h-[40px] pl-9 pr-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs font-semibold text-slate-800">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>

                <a href="{{ $urlBooking }}"
                   class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl bg-slate-950 hover:bg-cyan-600 text-white text-xs font-black uppercase tracking-wider transition-colors shrink-0">
                    Pilih Layanan ›
                </a>
            </div>
        </div>

        <!-- PIT BAY GRID -->
        <div id="fleetGridContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

            @foreach($fleet as $index => $unit)
                @php
                    $bayNumber      = str_pad($index + 1, 2, '0', STR_PAD_LEFT);
                    $roda           = (int) ($unit->jumlah_roda ?? 4);
                    $is4W           = $roda === 4;
                    $tipeNama       = $unit->tipeKendaraan->nama_tipe ?? ($is4W ? 'MOBIL (RODA 4)' : 'MOTOR (RODA 2)');
                    $tipeKeterangan = $unit->tipeKendaraan->keterangan ?? '';
                    $paintHex       = $resolvePaintHex($unit->color ?? 'Putih');

                    $unitPayload = [
                        'id'                => $unit->id,
                        'bay'               => 'SLOT_' . $bayNumber,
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
                                    <span class="font-mono text-xs font-black text-slate-500">#{{ $bayNumber }}</span>
                                    @if($unit->is_primary)
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 border border-amber-300 text-[11px] font-black text-amber-900 uppercase">
                                            ★ Unit Utama
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('customer.kendaraan.primary', $unit->id) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    title="Tetapkan sebagai Unit Utama"
                                                    class="px-2.5 py-0.5 rounded-full bg-slate-100 hover:bg-amber-100 border border-slate-200 hover:border-amber-300 text-[11px] font-bold text-slate-700 hover:text-amber-900 uppercase transition-colors cursor-pointer">
                                                ☆ Jadikan Utama
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                <!-- QUICK ACTION BUTTONS: DETAIL, EDIT, DELETE -->
                                <div class="flex items-center gap-1.5">
                                    <button type="button"
                                            onclick="openDetailModal(this)"
                                            title="Detail & Spesifikasi"
                                            aria-label="Lihat Detail Kendaraan"
                                            class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-950 text-slate-700 hover:text-cyan-300 flex items-center justify-center transition-colors cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </button>

                                    <button type="button"
                                            onclick="openEditModal(this)"
                                            title="Edit Kendaraan"
                                            aria-label="Edit Data Kendaraan"
                                            class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-amber-400 text-slate-700 hover:text-slate-950 flex items-center justify-center transition-colors cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </button>

                                    <button type="button"
                                            onclick="openDeleteModal(this)"
                                            title="Hapus Kendaraan"
                                            aria-label="Hapus Unit Kendaraan"
                                            class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white flex items-center justify-center transition-colors cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                                        <span class="block text-[10px] font-bold tracking-wider text-amber-300 uppercase">Spesifikasi Sasis</span>
                                        <span class="block text-xs font-black text-white mt-0.5">
                                            {{ $is4W ? 'Mobil • Roda 4' : 'Motor • Roda 2' }}
                                        </span>
                                        <span class="inline-flex items-center gap-1.5 text-[11px] text-emerald-400 font-bold mt-1">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Terdaftar Aktif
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
                                        <span class="block text-[10px] text-slate-300 uppercase tracking-wider">Nomor Polisi</span>
                                        <span class="block font-mono text-lg font-black tracking-[0.18em] text-white mt-0.5">
                                            {{ strtoupper($unit->plate_number) }}
                                        </span>
                                        <span class="plate-region-badge hidden mt-1 px-2 py-0.5 rounded bg-amber-400/15 border border-amber-400/30 text-[10px] font-black text-amber-300 uppercase truncate max-w-[190px]"
                                              data-plate="{{ strtoupper($unit->plate_number) }}">
                                        </span>
                                    </div>
                                    <span class="px-2.5 py-1 rounded bg-white/10 border border-white/15 text-[10px] font-black text-cyan-300 uppercase text-right shrink-0">
                                        RODA {{ $roda }}<br>
                                        <span class="text-amber-300">{{ strtoupper($tipeNama) }}</span>
                                    </span>
                                </div>
                            </div>

                            <!-- BRAND, MODEL & CHIPS -->
                            <div class="space-y-2.5">
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="px-2.5 py-0.5 rounded bg-slate-950 text-amber-300 font-black uppercase">{{ $unit->brand ?? 'UNIT' }}</span>
                                    <span class="text-slate-600 font-bold">{{ $tipeNama }}</span>
                                </div>

                                <h3 class="text-base sm:text-lg font-black italic uppercase tracking-tight text-slate-950 leading-snug">
                                    {{ $unit->vehicle_name }}
                                </h3>

                                <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-slate-700">
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200/80 font-mono">
                                        Tahun {{ $unit->year ?? '-' }}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200/80">
                                        <span class="w-3 h-3 rounded-full border border-slate-400 shrink-0" style="background: {{ $paintHex }};"></span>
                                        <span class="truncate max-w-[140px]">{{ $unit->color ?? 'Putih' }}</span>
                                    </span>
                                </div>
                            </div>

                            <!-- PIT ACCESS SERVICES -->
                            <div class="pt-2 border-t border-slate-100 space-y-1.5">
                                <div class="flex items-center justify-between text-[11px] font-extrabold uppercase text-slate-500">
                                    <span>Layanan Tersedia</span>
                                    <span class="text-emerald-700">{{ $is4W ? 'Servis • Cuci • Combo' : 'Cuci Motor Express' }}</span>
                                </div>
                                <div class="flex flex-wrap gap-1.5 text-xs font-extrabold">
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
                                        class="min-h-[38px] px-3 py-2 rounded-xl border border-slate-200 hover:border-slate-950 hover:bg-slate-950 hover:text-amber-300 text-xs font-black text-slate-700 uppercase transition-all cursor-pointer">
                                    Edit
                                </button>
                                <button type="button"
                                        onclick="openDeleteModal(this)"
                                        class="min-h-[38px] px-3 py-2 rounded-xl border border-rose-200 hover:bg-rose-600 text-xs font-black text-rose-600 hover:text-white uppercase transition-all cursor-pointer">
                                    Hapus
                                </button>
                            </div>

                            <a href="{{ $urlBooking }}?vehicle_id={{ $unit->id }}"
                               class="min-h-[38px] px-4 py-2 bg-slate-950 hover:bg-amber-400 text-amber-300 hover:text-slate-950 text-xs font-black uppercase tracking-wider hud-cut transition-all inline-flex items-center gap-1.5">
                                <span>Pilih Layanan</span>
                                <span>›</span>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach

            <!-- EMPTY SEARCH STATE -->
            <div id="emptyFilterState" class="hidden col-span-full p-10 rounded-3xl bg-white border border-dashed border-slate-300 text-center space-y-2">
                <p class="text-sm font-black uppercase text-slate-900">Tidak ada unit yang sesuai dengan pencarian</p>
                <p class="text-xs sm:text-sm text-slate-600">Coba ubah kata kunci pencarian atau pilih kategori "Semua Unit".</p>
            </div>

            <!-- PIT BAY SLOT: TAMBAH UNIT BARU -->
            <a href="{{ $urlCreate }}"
               class="group obsidian-hero rounded-3xl border border-slate-800 hover:border-amber-400/70 shadow-xl p-6 flex flex-col justify-between min-h-[420px] text-white transition-all hover:-translate-y-1">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-300 font-bold">Slot #{{ str_pad($totalCount + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="px-2.5 py-0.5 rounded bg-cyan-500/15 border border-cyan-400/30 text-cyan-300 font-black">Slot Tersedia</span>
                </div>

                <div class="text-center space-y-4 my-auto py-8">
                    <div class="w-16 h-16 mx-auto rounded-2xl bg-gradient-to-br from-cyan-400 to-blue-600 group-hover:from-amber-300 group-hover:to-amber-500 text-slate-950 flex items-center justify-center text-2xl font-black shadow-lg shadow-cyan-500/25 transition-all group-hover:scale-110">
                        +
                    </div>
                    <div class="space-y-1.5">
                        <h3 class="text-base sm:text-lg font-black italic uppercase tracking-wide text-white">
                            TAMBAH UNIT KE GARASI
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-300 max-w-xs mx-auto leading-relaxed">
                            Daftarkan mobil atau motor tambahan untuk booking cepat & catatan riwayat servis terpisah.
                        </p>
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-2 px-5 py-3 bg-cyan-400 group-hover:bg-amber-300 text-slate-950 text-xs font-black uppercase tracking-wider hud-cut transition-colors">
                            + Input Kendaraan
                        </span>
                    </div>
                </div>

                <div class="text-center text-xs text-slate-400 uppercase tracking-wider border-t border-white/10 pt-3">
                    Auto Barito Garage • Garasi Pribadi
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
                <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                    Sistem otomatis menyesuaikan paket perawatan bengkel berdasarkan jumlah roda unit yang Anda pilih.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 text-xs font-bold">
            <span class="px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800">
                ● Roda 4 (Mobil): Servis, Cuci & Combo
            </span>
            <span class="px-3.5 py-2 rounded-xl bg-cyan-50 border border-cyan-200 text-cyan-800">
                ● Roda 2 (Motor): Khusus Cuci Motor
            </span>
        </div>
    </div>

</div>

{{-- Partial Modal Detail, Edit & Hapus Kendaraan --}}
@include('customer.profil.partials.vehicle-modals')
@endsection

@push('scripts')
    <script src="{{ asset('js/plat-nomor-indonesia.js') }}"></script>
    @include('customer.profil.partials.garasi-scripts')
@endpush
