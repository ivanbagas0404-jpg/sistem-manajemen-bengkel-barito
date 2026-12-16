@extends('layouts.superadmin')

@section('title', '01. Dashboard Super Admin')

@section('tutorial_title', '01. Dashboard — Pusat Pengawasan Eksekutif')
@section('tutorial_body')
    <p><strong>Halaman 01. Dashboard</strong> beroperasi secara <strong class="text-emerald-700">Real-Time Auto-Sync</strong> (memperbarui telemetri bengkel secara otomatis setiap 5 detik tanpa muat ulang halaman).</p>
    <ul class="list-disc pl-4 space-y-1.5 text-slate-700">
        <li><strong class="text-slate-900">6 Kartu KPI Telemetri:</strong> Masing-masing dibedakan warnanya di atas kartu putih (Indigo, Sky Blue, Sunset Orange, Emerald, Royal Violet, dan Champagne Gold).</li>
        <li><strong class="text-slate-900">Telemetry Bay Pit & Wash:</strong> Pit Mekanikal bertema <em>Royal Sapphire Blue</em> dan Bay Cuci bertema <em>Aqua Emerald Teal</em> agar mudah dibedakan sekilas.</li>
        <li><strong class="text-slate-900">Indeks Kepuasan Pelanggan (CSAT) & Ledger Audit:</strong> Terhubung langsung dengan ulasan portal pelanggan dan transaksi terkunci kasir.</li>
    </ul>
@endsection

@section('content')
    @php
        $persenKuota   = $batasKuotaServis > 0 ? min(100, round(($terpakaiServis / $batasKuotaServis) * 100)) : 0;
        $pitCount      = min(4, $unitDiPit->count());
        $washCount     = min(4, $unitDiWash->count());
        $pitPercent    = round(($pitCount / 4) * 100);
        $washPercent   = round(($washCount / 4) * 100);
        $circ          = 150.8; // 2 * pi * 24
        $sosCountVal   = $sosMenungguCount ?? $sosMenunggu->count();
        $avgRatingVal  = $avgRating ?? 0.0;
        $totalRevVal   = $totalReview ?? 0;
        $selectedDate  = request('tanggal', now('Asia/Jakarta')->toDateString());
    @endphp

    {{-- HERO COMMAND HEADER — OBSIDIAN & CHAMPAGNE GOLD EXECUTIVE AUTHORITY --}}
    <div class="lux-card rounded-2xl p-5 sm:p-6 mb-6 bg-gradient-to-br from-[#0F0E0C] via-slate-950 to-slate-900 border border-amber-400/45 text-white shadow-xl relative overflow-hidden">
        <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-gradient-to-b from-amber-300 via-amber-500 to-cyan-400"></div>
        <div class="absolute -right-16 -top-16 w-72 h-72 rounded-full bg-amber-500/10 blur-3xl pointer-events-none"></div>

        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 relative z-10">
            <div class="flex items-center gap-4">
                <div class="hidden sm:flex w-20 h-20 rounded-2xl bg-white p-1.5 items-center justify-center shadow-lg ring-2 ring-amber-400 shrink-0">
                    <img src="{{ asset('images/Logo Bengkel.png') }}"
                         alt="Logo Resmi Auto Barito Garage"
                         class="w-full h-full object-contain contrast-[1.05]">
                </div>

                <div>
                    <div class="flex flex-wrap items-center gap-2 text-xs font-mono font-extrabold uppercase tracking-widest">
                        <span class="px-2.5 py-0.5 rounded-md bg-amber-400 text-slate-950 font-black shadow-2xs">MODULE 01 • OWNER AUTHORITY</span>
                        <span class="text-slate-600">•</span>
                        <span class="text-amber-300">GARAGE TELEMETRY & EXECUTIVE CONSOLIDATION</span>
                    </div>
                    <h1 class="font-hud text-2xl sm:text-3xl lg:text-4xl font-bold text-white tracking-wide mt-1 uppercase">
                        Dashboard Super Admin
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-300 mt-0.5 font-medium">
                        Pusat kendali tertinggi untuk seluruh lini servis mekanikal, jalur cuci ekspres, kapasitas pit, ulasan klien, dan brankas pendapatan terkunci.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                {{-- Indeks Kepuasan Pelanggan (CSAT Live dari Portal Pelanggan) --}}
                <div class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-xl bg-white/10 border border-amber-400/40 backdrop-blur-md text-xs font-extrabold">
                    <span class="text-amber-400 text-base">★</span>
                    <div>
                        <div class="font-mono text-white leading-none text-sm">
                            <span id="csatAvgRating">{{ number_format((float) $avgRatingVal, 1) }}</span><span class="text-slate-400">/5.0</span>
                        </div>
                        <div id="csatTotalReview" class="text-[11px] font-semibold text-amber-200 mt-0.5">{{ $totalRevVal }} Ulasan Klien</div>
                    </div>
                </div>

                {{-- Live Real-Time Pill --}}
                <div class="inline-flex items-center gap-2.5 px-4 py-2.5 rounded-xl bg-emerald-950/80 border border-emerald-400/40 text-xs font-extrabold">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-400"></span>
                    </span>
                    <span class="font-mono text-emerald-300 tracking-wider">LIVE SYNC</span>
                    <span class="text-emerald-700">|</span>
                    <span id="liveSyncTime" class="font-mono text-xs text-white">{{ now('Asia/Jakarta')->format('H:i:s') }} WIB</span>
                </div>

                <a href="{{ route('superadmin.dashboard.export', ['tanggal' => $selectedDate]) }}"
                   class="min-h-[42px] inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-300 hover:to-orange-400 text-slate-950 text-xs font-black shadow-md shadow-amber-500/25 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Unduh Ringkasan Harian
                </a>
            </div>
        </div>

        {{-- BILAH KENDALI CEPAT EKSEKUTIF & FILTER TANGGAL TELEMETRI --}}
        <div class="mt-4 pt-4 border-t border-white/10 flex flex-col lg:flex-row lg:items-center justify-between gap-3 relative z-10">
            <div class="flex flex-wrap items-center gap-2 text-xs font-extrabold">
                <span class="font-mono text-[11px] text-amber-300 uppercase tracking-wider mr-1">AKSES CEPAT:</span>
                <a href="{{ route('superadmin.monitoring') }}" class="px-3 py-1.5 rounded-lg bg-blue-500/20 hover:bg-blue-600 text-blue-200 hover:text-white border border-blue-400/35 transition">
                    02. Radar Pit & S.O.S
                </a>
                <a href="{{ route('superadmin.kuota') }}" class="px-3 py-1.5 rounded-lg bg-violet-500/20 hover:bg-violet-600 text-violet-200 hover:text-white border border-violet-400/35 transition">
                    03. Kuota & Jadwal Libur
                </a>
                <a href="{{ route('superadmin.transaksi') }}" class="px-3 py-1.5 rounded-lg bg-amber-500/20 hover:bg-amber-500 text-amber-200 hover:text-slate-950 border border-amber-400/35 transition">
                    06. Audit Lock Transaksi
                </a>
                <a href="{{ route('superadmin.laporan') }}" class="px-3 py-1.5 rounded-lg bg-emerald-500/20 hover:bg-emerald-600 text-emerald-200 hover:text-white border border-emerald-400/35 transition">
                    07. Laporan & Log Audit
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('superadmin.dashboard') }}" class="inline-flex items-center gap-1.5">
                    <label for="dashDateFilter" class="font-mono text-[11px] text-slate-400 uppercase font-bold">Tanggal:</label>
                    <input type="date" id="dashDateFilter" name="tanggal" value="{{ $selectedDate }}" onchange="this.form.submit()"
                           class="px-3 py-1.5 rounded-lg bg-white/10 border border-white/20 text-white font-mono text-xs font-bold focus:outline-none focus:border-amber-400">
                    @if($selectedDate !== now('Asia/Jakarta')->toDateString())
                        <a href="{{ route('superadmin.dashboard') }}" class="px-2.5 py-1.5 rounded-lg bg-amber-400 text-slate-950 font-mono text-[11px] font-black">
                            Hari Ini
                        </a>
                    @endif
                </form>

                <a href="{{ url('/kasir/dashboard') }}" class="px-3.5 py-1.5 rounded-lg bg-white text-slate-950 hover:bg-amber-300 font-extrabold text-xs transition shadow-xs">
                    Konsol Kasir POS →
                </a>
            </div>
        </div>
    </div>

    {{-- BANNER PERINGATAN S.O.S REAL-TIME --}}
    <div id="sosAlertContainer" class="{{ $sosCountVal > 0 ? '' : 'hidden' }} mb-6 p-4 rounded-2xl bg-rose-50 border-2 border-rose-400 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            <span id="sosAlertBadge" class="px-3 py-1 rounded-lg bg-rose-600 text-white font-mono text-xs font-black uppercase tracking-wider shrink-0 mt-0.5 animate-pulse">
                S.O.S KASIR ({{ $sosCountVal }})
            </span>
            <div class="text-xs sm:text-sm text-rose-950">
                <div class="font-extrabold text-rose-900">Terdapat laporan kendala operasional dari Kasir yang menunggu keputusan Owner.</div>
                <div id="sosAlertSummary" class="text-rose-800 mt-0.5 font-medium">
                    @if ($sosMenunggu->isNotEmpty())
                        {{ $sosMenunggu->first()->jenis_error }} — "{{ \Illuminate\Support\Str::limit($sosMenunggu->first()->keterangan_kasir, 90) }}"
                    @endif
                </div>
            </div>
        </div>
        <a href="{{ route('superadmin.monitoring') }}"
           class="min-h-[42px] inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shrink-0 text-center shadow-xs transition">
            Tinjau S.O.S →
        </a>
    </div>

    {{-- BARIS 1: 6 KARTU KPI BERBASIS PUTIH DENGAN WARNA AKSEN BERBEDA --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
        {{-- KPI 1: Total Antrean (Indigo) --}}
        <div class="lux-card rounded-2xl p-4 bg-white border-t-4 border-t-indigo-600 border border-indigo-100 hover:-translate-y-0.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-mono font-extrabold uppercase tracking-wider text-indigo-700">Total Antrean</span>
                <span class="w-8 h-8 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span id="kpiTotalAntrean" class="font-hud text-4xl font-bold text-slate-900">{{ $kpiTotalAntrean }}</span>
                <span class="text-xs font-bold text-indigo-600">Tiket Aktif</span>
            </div>
            <div class="mt-2 text-xs text-slate-600 font-medium">Konsolidasi Servis & Cuci</div>
        </div>

        {{-- KPI 2: Dalam Proses (Sky Blue) --}}
        <div class="lux-card rounded-2xl p-4 bg-white border-t-4 border-t-sky-500 border border-sky-100 hover:-translate-y-0.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-mono font-extrabold uppercase tracking-wider text-sky-700">Dalam Proses</span>
                <span class="w-8 h-8 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span id="kpiDalamProses" class="font-hud text-4xl font-bold text-sky-700">{{ $kpiDalamProses }}</span>
                <span class="text-xs font-bold text-sky-600">Unit</span>
            </div>
            <div class="mt-2 text-xs text-slate-600 font-medium">Di Pit Hoist & Wash Bay</div>
        </div>

        {{-- KPI 3: Pending / Hold (Sunset Orange) --}}
        <div class="lux-card rounded-2xl p-4 bg-white border-t-4 border-t-orange-500 border border-orange-100 hover:-translate-y-0.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-mono font-extrabold uppercase tracking-wider text-orange-700">Pending / Hold</span>
                <span class="w-8 h-8 rounded-xl bg-orange-100 text-orange-700 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span id="kpiPendingHold" class="font-hud text-4xl font-bold text-orange-600">{{ $kpiPendingHold }}</span>
                <span class="text-xs font-bold text-orange-600">Unit</span>
            </div>
            <div class="mt-2 text-xs text-slate-600 font-medium">Antre / Konfirmasi Part</div>
        </div>

        {{-- KPI 4: Selesai / Ready (Emerald Jade) --}}
        <div class="lux-card rounded-2xl p-4 bg-white border-t-4 border-t-emerald-500 border border-emerald-100 hover:-translate-y-0.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-mono font-extrabold uppercase tracking-wider text-emerald-700">Selesai / Ready</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span id="kpiSelesaiReady" class="font-hud text-4xl font-bold text-emerald-700">{{ $kpiSelesaiReady }}</span>
                <span class="text-xs font-bold text-emerald-600">Unit</span>
            </div>
            <div class="mt-2 text-xs text-slate-600 font-medium">Siap Bayar & Lunas</div>
        </div>

        {{-- KPI 5: Kuota Servis (Royal Violet) --}}
        <div class="lux-card rounded-2xl p-4 bg-white border-t-4 border-t-violet-600 border border-violet-100 hover:-translate-y-0.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-mono font-extrabold uppercase tracking-wider text-violet-700">Kuota Servis</span>
                <a href="{{ route('superadmin.kuota') }}" class="px-2.5 py-1 rounded-md bg-violet-100 hover:bg-violet-600 text-violet-800 hover:text-white text-[11px] font-mono font-extrabold transition">ATUR →</a>
            </div>
            <div class="mt-2.5 flex items-baseline gap-1.5">
                <span id="kpiTerpakaiServis" class="font-hud text-4xl font-bold text-slate-900">{{ $terpakaiServis }}</span>
                <span id="kpiBatasKuota" class="text-xs font-mono font-bold text-violet-600">/ {{ $batasKuotaServis }} Slot</span>
            </div>
            <div class="w-full h-2 bg-violet-100 rounded-full overflow-hidden mt-3 p-[1px]">
                <div id="kpiKuotaBar" class="h-full bg-gradient-to-r from-violet-600 to-fuchsia-500 rounded-full transition-all duration-500" style="width: {{ $persenKuota }}%"></div>
            </div>
        </div>

        {{-- KPI 6: Pendapatan Terkunci (Champagne Gold on White) --}}
        <div class="lux-card rounded-2xl p-4 bg-gradient-to-br from-amber-50/75 via-white to-white border-t-4 border-t-amber-500 border border-amber-200 hover:-translate-y-0.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-mono font-extrabold uppercase tracking-wider text-amber-800">Pendapatan Terkunci</span>
                <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <div id="kpiPendapatan" class="mt-2.5 font-hud text-2xl xl:text-[26px] font-bold tracking-tight text-slate-900">
                Rp {{ number_format($pendapatanTerkunci, 0, ',', '.') }}
            </div>
            <div id="kpiJumlahLunas" class="mt-2 text-xs font-extrabold text-amber-800">
                {{ $jumlahTransaksiLunas }} Transaksi Lunas
            </div>
        </div>
    </div>

    {{-- BARIS 2: 3 PANEL TELEMETRI PUTIH DENGAN WARNA IDENTITAS BERBEDA --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">

        {{-- PANEL 1: PIT HOIST MEKANIKAL — PUTIH + ROYAL SAPPHIRE BLUE --}}
        <div class="lux-card rounded-2xl bg-white border border-blue-200/90 overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-5 py-4 bg-gradient-to-r from-blue-600 via-blue-600 to-indigo-600 text-white flex items-center justify-between">
                    <div>
                        <div class="text-[11px] font-mono font-extrabold uppercase tracking-widest text-amber-300">BAY TELEMETRY // 01</div>
                        <h2 class="font-hud text-lg font-bold tracking-wide text-white">Pit Hoist Mekanikal</h2>
                        <p class="text-xs text-blue-100">Kapasitas Tetap: 4 Pit (Servis & Kombo)</p>
                    </div>

                    <div class="relative w-14 h-14 flex items-center justify-center shrink-0">
                        <svg class="w-14 h-14 -rotate-90" viewBox="0 0 56 56">
                            <circle cx="28" cy="28" r="24" fill="none" stroke="rgba(255,255,255,0.25)" stroke-width="5"/>
                            <circle id="pitRing" cx="28" cy="28" r="24" fill="none" stroke="#FBBF24" stroke-width="5"
                                    stroke-linecap="round"
                                    stroke-dasharray="{{ $circ }}"
                                    stroke-dashoffset="{{ $circ - ($pitPercent / 100) * $circ }}"
                                    class="transition-all duration-500"/>
                        </svg>
                        <span id="pitCountBadge" class="absolute font-mono text-xs font-black text-white">
                            {{ $pitCount }}/4
                        </span>
                    </div>
                </div>

                <div id="pitGridContainer" class="p-5 grid grid-cols-2 gap-3 bg-white">
                    @for ($p = 0; $p < 4; $p++)
                        @php $item = $unitDiPit->get($p); @endphp
                        <div class="p-3 rounded-xl border-t-4 border transition-all
                            {{ $item
                                ? 'bg-blue-600 text-white border-blue-600 border-t-amber-400 shadow-md shadow-blue-600/20'
                                : 'bg-blue-50/40 border-blue-200/80 border-t-blue-500' }}">
                            <div class="flex items-center justify-between text-[11px] font-mono font-extrabold">
                                <span class="{{ $item ? 'text-amber-300' : 'text-blue-700' }}">PIT 0{{ $p + 1 }}</span>
                                <span class="px-2 py-0.5 rounded text-[11px]
                                    {{ $item
                                        ? 'bg-amber-400 text-slate-950 font-black'
                                        : 'bg-blue-100 text-blue-800' }}">
                                    {{ $item ? ($item->status === 'waiting_approval' ? 'HOLD PART' : 'AKTIF') : 'KOSONG' }}
                                </span>
                            </div>
                            <div class="font-mono text-xs sm:text-sm font-extrabold {{ $item ? 'text-white' : 'text-slate-900' }} truncate mt-2">
                                {{ $item->vehicle->plate_number ?? 'STANDBY BAY' }}
                            </div>
                            <div class="text-xs {{ $item ? 'text-blue-100' : 'text-slate-600' }} truncate mt-0.5">
                                {{ $item->vehicle->vehicle_name ?? 'Siap Menerima Unit' }}
                            </div>
                        </div>
                    @endfor
                </div>
            </div>

            <div class="px-5 py-3 bg-blue-50/70 border-t border-blue-100 flex items-center justify-between text-xs">
                <span class="text-slate-600 font-semibold">Pantau estimasi & mekanik</span>
                <a href="{{ route('superadmin.monitoring') }}" class="font-mono font-extrabold text-blue-700 hover:text-blue-900 transition">
                    RADAR DETAIL →
                </a>
            </div>
        </div>

        {{-- PANEL 2: BAY CUCI KENDARAAN — PUTIH + AQUA EMERALD TEAL --}}
        <div class="lux-card rounded-2xl bg-white border border-teal-200/90 overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-5 py-4 bg-gradient-to-r from-cyan-600 via-teal-600 to-emerald-600 text-white flex items-center justify-between">
                    <div>
                        <div class="text-[11px] font-mono font-extrabold uppercase tracking-widest text-cyan-100">BAY TELEMETRY // 02</div>
                        <h2 class="font-hud text-lg font-bold tracking-wide text-white">Bay Cuci Kendaraan</h2>
                        <p class="text-xs text-cyan-50">Jalur Cepat: 4 Wash Bay (R4 & R2)</p>
                    </div>

                    <div class="relative w-14 h-14 flex items-center justify-center shrink-0">
                        <svg class="w-14 h-14 -rotate-90" viewBox="0 0 56 56">
                            <circle cx="28" cy="28" r="24" fill="none" stroke="rgba(255,255,255,0.25)" stroke-width="5"/>
                            <circle id="washRing" cx="28" cy="28" r="24" fill="none" stroke="#FFFFFF" stroke-width="5"
                                    stroke-linecap="round"
                                    stroke-dasharray="{{ $circ }}"
                                    stroke-dashoffset="{{ $circ - ($washPercent / 100) * $circ }}"
                                    class="transition-all duration-500"/>
                        </svg>
                        <span id="washCountBadge" class="absolute font-mono text-xs font-black text-white">
                            {{ $washCount }}/4
                        </span>
                    </div>
                </div>

                <div id="washGridContainer" class="p-5 grid grid-cols-2 gap-3 bg-white">
                    @for ($w = 0; $w < 4; $w++)
                        @php $washItem = $unitDiWash->get($w); @endphp
                        <div class="p-3 rounded-xl border-t-4 border transition-all
                            {{ $washItem
                                ? 'bg-teal-600 text-white border-teal-600 border-t-white shadow-md shadow-teal-600/20'
                                : 'bg-teal-50/40 border-teal-200/80 border-t-teal-500' }}">
                            <div class="flex items-center justify-between text-[11px] font-mono font-extrabold">
                                <span class="{{ $washItem ? 'text-cyan-100' : 'text-teal-700' }}">WASH 0{{ $w + 1 }}</span>
                                <span class="px-2 py-0.5 rounded text-[11px]
                                    {{ $washItem
                                        ? 'bg-white text-teal-900 font-black'
                                        : 'bg-teal-100 text-teal-800' }}">
                                    {{ $washItem ? 'CUCI' : 'TERSEDIA' }}
                                </span>
                            </div>
                            <div class="font-mono text-xs sm:text-sm font-extrabold {{ $washItem ? 'text-white' : 'text-slate-900' }} truncate mt-2">
                                {{ $washItem->vehicle->plate_number ?? 'JALUR KOSONG' }}
                            </div>
                            <div class="text-xs {{ $washItem ? 'text-cyan-50' : 'text-slate-600' }} truncate mt-0.5">
                                {{ $washItem->vehicle->vehicle_name ?? 'Siap Cuci Cepat' }}
                            </div>
                        </div>
                    @endfor
                </div>
            </div>

            <div class="px-5 py-3 bg-teal-50/70 border-t border-teal-100 flex items-center justify-between text-xs">
                <span class="text-slate-600 font-semibold">Tanpa batas kuota harian</span>
                <a href="{{ route('superadmin.monitoring') }}" class="font-mono font-extrabold text-teal-700 hover:text-teal-900 transition">
                    ANTREAN CUCI →
                </a>
            </div>
        </div>

        {{-- PANEL 3: DISTRIBUSI & SEGMENTASI — PUTIH + ROYAL VIOLET & SUNSET GOLD --}}
        <div class="lux-card rounded-2xl bg-white border border-purple-200/90 overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-5 py-4 bg-gradient-to-r from-purple-600 via-violet-600 to-fuchsia-600 text-white flex items-center justify-between">
                    <div>
                        <div class="text-[11px] font-mono font-extrabold uppercase tracking-widest text-purple-200">FLEET ANALYTICS // 03</div>
                        <h2 class="font-hud text-lg font-bold tracking-wide text-white">Distribusi & Segmentasi</h2>
                        <p class="text-xs text-purple-100">Proporsi Layanan & Jenis Kendaraan</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-white/20 border border-white/30 font-mono text-[11px] font-extrabold text-white">
                        SNAPSHOT
                    </span>
                </div>

                @php $totalSeg = max(1, $countServis + $countCuci + $countKombo); @endphp
                <div class="p-5 space-y-4 text-xs sm:text-sm bg-white">
                    <div>
                        <div class="flex justify-between font-bold mb-1.5">
                            <span class="text-slate-800 flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                                Servis Berkala / Perbaikan
                            </span>
                            <span id="segServisCount" class="font-mono text-blue-700 font-black">{{ $countServis }} Unit</span>
                        </div>
                        <div class="w-full h-2.5 bg-blue-100 rounded-full overflow-hidden">
                            <div id="segServisBar" class="h-full bg-gradient-to-r from-blue-600 to-indigo-500 rounded-full transition-all duration-500" style="width: {{ round(($countServis / $totalSeg) * 100) }}%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between font-bold mb-1.5">
                            <span class="text-slate-800 flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-teal-500"></span>
                                Cuci Kendaraan
                            </span>
                            <span id="segCuciCount" class="font-mono text-teal-700 font-black">{{ $countCuci }} Unit</span>
                        </div>
                        <div class="w-full h-2.5 bg-teal-100 rounded-full overflow-hidden">
                            <div id="segCuciBar" class="h-full bg-gradient-to-r from-cyan-500 to-teal-500 rounded-full transition-all duration-500" style="width: {{ round(($countCuci / $totalSeg) * 100) }}%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between font-bold mb-1.5">
                            <span class="text-slate-800 flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-orange-500"></span>
                                Kombo (Servis + Cuci)
                            </span>
                            <span id="segKomboCount" class="font-mono text-orange-700 font-black">{{ $countKombo }} Unit</span>
                        </div>
                        <div class="w-full h-2.5 bg-orange-100 rounded-full overflow-hidden">
                            <div id="segKomboBar" class="h-full bg-gradient-to-r from-orange-500 to-amber-400 rounded-full transition-all duration-500" style="width: {{ round(($countKombo / $totalSeg) * 100) }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 bg-purple-50/70 border-t border-purple-100 grid grid-cols-2 gap-3">
                <div class="p-3 rounded-xl bg-gradient-to-br from-indigo-600 to-blue-600 text-white shadow-xs text-center">
                    <div class="text-[11px] font-mono font-extrabold text-indigo-100 uppercase">Roda 4 (Mobil)</div>
                    <div id="segRoda4Count" class="font-hud text-xl font-bold text-white mt-0.5">{{ $countRoda4 }} Unit</div>
                </div>
                <div class="p-3 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white shadow-xs text-center">
                    <div class="text-[11px] font-mono font-extrabold text-amber-100 uppercase">Roda 2 (Motor)</div>
                    <div id="segRoda2Count" class="font-hud text-xl font-bold text-white mt-0.5">{{ $countRoda2 }} Unit</div>
                </div>
            </div>
        </div>
    </div>

    {{-- BARIS 3: LEDGER AUDIT — PUTIH BERSIH + HEADER CHAMPAGNE GOLD --}}
    <div class="lux-card rounded-2xl bg-white border border-amber-200/90 overflow-hidden">
        <div class="px-5 py-4 border-b border-amber-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gradient-to-r from-amber-100/80 via-amber-50/70 to-white">
            <div>
                <div class="text-[11px] font-mono font-extrabold uppercase tracking-widest text-amber-800 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    VERIFIED TRANSACTION STREAM
                </div>
                <h2 class="font-hud text-lg font-bold text-slate-900 tracking-wide mt-0.5">Aktivitas Transaksi Terkini (Ledger Audit)</h2>
                <p class="text-xs text-slate-600 font-medium">Menampilkan 5 transaksi terakhir secara real-time. Buka kunci & koreksi tersedia di Menu 06.</p>
            </div>
            <a href="{{ route('superadmin.transaksi') }}"
               class="min-h-[42px] inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white text-xs font-extrabold self-start sm:self-auto shadow-sm transition">
                Kelola Semua Transaksi (Menu 06) →
            </a>
        </div>

        <div class="overflow-x-auto bg-white">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-amber-50/60 text-xs font-mono font-extrabold uppercase tracking-wider text-amber-900 border-b border-amber-200/70">
                        <th class="py-3.5 px-4">No. Invoice</th>
                        <th class="py-3.5 px-4">Waktu</th>
                        <th class="py-3.5 px-4">Customer & Unit</th>
                        <th class="py-3.5 px-4">Layanan</th>
                        <th class="py-3.5 px-4">Metode</th>
                        <th class="py-3.5 px-4 text-right">Total Bayar</th>
                        <th class="py-3.5 px-4 text-center">Status Audit</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="recentLedgerBody" class="divide-y divide-slate-100 text-xs sm:text-sm bg-white">
                    @forelse ($recentLedgers as $trx)
                        @php
                            $nominal = (int) ($trx->total_amount ?: $trx->total_price ?: $trx->subtotal ?: ($trx->booking->total_price ?? 0));
                            $layananRaw = strtolower((string) ($trx->booking->booking_type ?? ''));
                            $layananBadge = str_contains($layananRaw, 'kombo') || str_contains($layananRaw, 'combo')
                                ? 'bg-purple-50 text-purple-700 border-purple-200'
                                : (str_contains($layananRaw, 'cuci')
                                    ? 'bg-teal-50 text-teal-700 border-teal-200'
                                    : 'bg-blue-50 text-blue-700 border-blue-200');

                            $metodeRaw = strtoupper((string) ($trx->payment_method ?? 'CASH'));
                            $metodeBadge = str_contains($metodeRaw, 'QRIS')
                                ? 'bg-indigo-50 text-indigo-700 border-indigo-200'
                                : 'bg-emerald-50 text-emerald-700 border-emerald-200';
                        @endphp
                        <tr class="odd:bg-white even:bg-amber-50/20 hover:bg-amber-50/60 transition">
                            <td class="py-3.5 px-4 font-mono font-extrabold text-slate-900">
                                {{ $trx->invoice_number ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 font-mono text-xs">
                                {{ optional($trx->created_at)->timezone('Asia/Jakarta')->format('H:i') }} WIB
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900">{{ $trx->booking->user->name ?? 'Pelanggan' }}</div>
                                <div class="text-xs font-mono text-slate-600">
                                    {{ $trx->booking->vehicle->plate_number ?? '-' }} • <span class="font-sans text-slate-500">{{ $trx->booking->vehicle->vehicle_name ?? '-' }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-md border font-bold text-xs {{ $layananBadge }}">
                                    {{ $trx->booking->booking_type ?? '-' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-md border font-mono uppercase font-bold text-xs {{ $metodeBadge }}">
                                    {{ $metodeRaw }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-black text-slate-900">
                                Rp {{ number_format($nominal, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if ($trx->is_locked ?? true)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-300 font-mono text-[11px] font-extrabold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        LOCKED
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-600 text-white font-mono text-[11px] font-extrabold">
                                        UNLOCKED
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <a href="{{ route('superadmin.transaksi', ['q' => $trx->invoice_number]) }}"
                                   class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-amber-500 text-amber-300 hover:text-slate-950 font-mono text-[11px] font-extrabold transition">
                                    Audit →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-slate-500 font-semibold bg-white">
                                Belum ada transaksi yang tercatat pada tanggal ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const liveUrlObj = new URL("{{ route('superadmin.dashboard') }}", window.location.origin);
        const currentParams = new URLSearchParams(window.location.search);
        currentParams.forEach((val, key) => liveUrlObj.searchParams.set(key, val));
        liveUrlObj.searchParams.set('live', '1');
        const liveEndpoint = liveUrlObj.toString();
        const transaksiBaseUrl = "{{ route('superadmin.transaksi') }}";

        const CIRC = 150.8;
        let isSyncingDashboard = false;

        function esc(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function getLayananBadgeClass(layanan) {
            const val = String(layanan ?? '').toLowerCase();
            if (val.includes('kombo') || val.includes('combo')) return 'bg-purple-50 text-purple-700 border-purple-200';
            if (val.includes('cuci')) return 'bg-teal-50 text-teal-700 border-teal-200';
            return 'bg-blue-50 text-blue-700 border-blue-200';
        }

        function getMetodeBadgeClass(metode) {
            const val = String(metode ?? '').toUpperCase();
            return val.includes('QRIS') ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200';
        }

        async function syncDashboardRealtime() {
            if (isSyncingDashboard || document.hidden) return;
            isSyncingDashboard = true;
            try {
                const res = await fetch(liveEndpoint, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data.status !== 'ok') return;

                const syncEl = document.getElementById('liveSyncTime');
                if (syncEl) syncEl.textContent = data.synced_at;

                if (data.csat) {
                    const avgEl = document.getElementById('csatAvgRating');
                    const totEl = document.getElementById('csatTotalReview');
                    if (avgEl) avgEl.textContent = Number(data.csat.avg_rating || 0).toFixed(1);
                    if (totEl) totEl.textContent = `${data.csat.total_review || 0} Ulasan Klien`;
                }

                document.getElementById('kpiTotalAntrean').textContent   = data.kpi.total_antrean;
                document.getElementById('kpiDalamProses').textContent    = data.kpi.dalam_proses;
                document.getElementById('kpiPendingHold').textContent    = data.kpi.pending_hold;
                document.getElementById('kpiSelesaiReady').textContent   = data.kpi.selesai_ready;
                document.getElementById('kpiTerpakaiServis').textContent = data.kpi.terpakai_servis;
                document.getElementById('kpiBatasKuota').textContent     = '/ ' + data.kpi.batas_kuota_servis + ' Slot';
                document.getElementById('kpiKuotaBar').style.width       = data.kpi.persen_kuota + '%';
                document.getElementById('kpiPendapatan').textContent     = data.kpi.pendapatan_format;
                document.getElementById('kpiJumlahLunas').textContent    = data.kpi.jumlah_lunas + ' Transaksi Lunas';

                const sosBox = document.getElementById('sosAlertContainer');
                if (data.sos.count > 0) {
                    sosBox.classList.remove('hidden');
                    document.getElementById('sosAlertBadge').textContent = `S.O.S KASIR (${data.sos.count})`;
                    document.getElementById('sosAlertSummary').textContent = data.sos.summary;
                } else {
                    sosBox.classList.add('hidden');
                }

                const activePits = data.pits.filter(p => p.active).length;
                const pitPercent = Math.round((activePits / 4) * 100);
                document.getElementById('pitCountBadge').textContent = `${activePits}/4`;
                const pitRing = document.getElementById('pitRing');
                if (pitRing) pitRing.style.strokeDashoffset = CIRC - (pitPercent / 100) * CIRC;

                document.getElementById('pitGridContainer').innerHTML = data.pits.map(p => `
                    <div class="p-3 rounded-xl border-t-4 border transition-all ${p.active
                        ? 'bg-blue-600 text-white border-blue-600 border-t-amber-400 shadow-md shadow-blue-600/20'
                        : 'bg-blue-50/40 border-blue-200/80 border-t-blue-500'}">
                        <div class="flex items-center justify-between text-[11px] font-mono font-extrabold">
                            <span class="${p.active ? 'text-amber-300' : 'text-blue-700'}">${esc(p.slot)}</span>
                            <span class="px-2 py-0.5 rounded text-[11px] ${p.active ? 'bg-amber-400 text-slate-950 font-black' : 'bg-blue-100 text-blue-800'}">${esc(p.status)}</span>
                        </div>
                        <div class="font-mono text-xs sm:text-sm font-extrabold ${p.active ? 'text-white' : 'text-slate-900'} truncate mt-2">${esc(p.active ? p.plate : 'STANDBY BAY')}</div>
                        <div class="text-xs ${p.active ? 'text-blue-100' : 'text-slate-600'} truncate mt-0.5">${esc(p.active ? p.unit : 'Siap Menerima Unit')}</div>
                    </div>
                `).join('');

                const activeWashes = data.washes.filter(w => w.active).length;
                const washPercent = Math.round((activeWashes / 4) * 100);
                document.getElementById('washCountBadge').textContent = `${activeWashes}/4`;
                const washRing = document.getElementById('washRing');
                if (washRing) washRing.style.strokeDashoffset = CIRC - (washPercent / 100) * CIRC;

                document.getElementById('washGridContainer').innerHTML = data.washes.map(w => `
                    <div class="p-3 rounded-xl border-t-4 border transition-all ${w.active
                        ? 'bg-teal-600 text-white border-teal-600 border-t-white shadow-md shadow-teal-600/20'
                        : 'bg-teal-50/40 border-teal-200/80 border-t-teal-500'}">
                        <div class="flex items-center justify-between text-[11px] font-mono font-extrabold">
                            <span class="${w.active ? 'text-cyan-100' : 'text-teal-700'}">${esc(w.slot)}</span>
                            <span class="px-2 py-0.5 rounded text-[11px] ${w.active ? 'bg-white text-teal-900 font-black' : 'bg-teal-100 text-teal-800'}">${esc(w.status)}</span>
                        </div>
                        <div class="font-mono text-xs sm:text-sm font-extrabold ${w.active ? 'text-white' : 'text-slate-900'} truncate mt-2">${esc(w.active ? w.plate : 'JALUR KOSONG')}</div>
                        <div class="text-xs ${w.active ? 'text-cyan-50' : 'text-slate-600'} truncate mt-0.5">${esc(w.active ? w.unit : 'Siap Cuci Cepat')}</div>
                    </div>
                `).join('');

                const totalSeg = Math.max(1, data.segmentasi.servis + data.segmentasi.cuci + data.segmentasi.kombo);
                document.getElementById('segServisCount').textContent = `${data.segmentasi.servis} Unit`;
                document.getElementById('segServisBar').style.width   = `${Math.round((data.segmentasi.servis / totalSeg) * 100)}%`;
                document.getElementById('segCuciCount').textContent   = `${data.segmentasi.cuci} Unit`;
                document.getElementById('segCuciBar').style.width     = `${Math.round((data.segmentasi.cuci / totalSeg) * 100)}%`;
                document.getElementById('segKomboCount').textContent  = `${data.segmentasi.kombo} Unit`;
                document.getElementById('segKomboBar').style.width    = `${Math.round((data.segmentasi.kombo / totalSeg) * 100)}%`;
                document.getElementById('segRoda4Count').textContent  = `${data.segmentasi.roda4} Unit`;
                document.getElementById('segRoda2Count').textContent  = `${data.segmentasi.roda2} Unit`;

                const tbody = document.getElementById('recentLedgerBody');
                if (data.ledgers.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="8" class="py-10 text-center text-slate-500 font-semibold bg-white">Belum ada transaksi yang tercatat pada tanggal ini.</td></tr>`;
                } else {
                    tbody.innerHTML = data.ledgers.map(item => `
                        <tr class="odd:bg-white even:bg-amber-50/20 hover:bg-amber-50/60 transition">
                            <td class="py-3.5 px-4 font-mono font-extrabold text-slate-900">${esc(item.invoice)}</td>
                            <td class="py-3.5 px-4 text-slate-600 font-mono text-xs">${esc(item.waktu)}</td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900">${esc(item.customer)}</div>
                                <div class="text-xs font-mono text-slate-600">${esc(item.vehicle)}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-md border font-bold text-xs ${getLayananBadgeClass(item.layanan)}">${esc(item.layanan)}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-md border font-mono uppercase font-bold text-xs ${getMetodeBadgeClass(item.metode)}">${esc(item.metode)}</span>
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-black text-slate-900">${esc(item.total)}</td>
                            <td class="py-3.5 px-4 text-center">
                                ${item.is_locked
                                    ? '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-300 font-mono text-[11px] font-extrabold"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>LOCKED</span>'
                                    : '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-600 text-white font-mono text-[11px] font-extrabold">UNLOCKED</span>'}
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <a href="${transaksiBaseUrl}?q=${encodeURIComponent(item.invoice || '')}"
                                   class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-amber-500 text-amber-300 hover:text-slate-950 font-mono text-[11px] font-extrabold transition">
                                    Audit →
                                </a>
                            </td>
                        </tr>
                    `).join('');
                }
            } catch (err) {
                console.warn('Telemetry sync retrying...', err);
            } finally {
                isSyncingDashboard = false;
            }
        }

        setInterval(syncDashboardRealtime, 5000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) syncDashboardRealtime();
        });
    })();
</script>
@endpush
