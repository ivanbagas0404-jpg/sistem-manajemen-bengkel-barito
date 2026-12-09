@extends('layouts.app')
@section('title', 'Validasi & Check-In Kendaraan')

@section('content')
@php
    $checkinState = app(\App\Services\Kasir\KasirCheckinService::class)->prepareCheckinConsole(
        $semuaAntrean ?? collect(),
        $dataAktif ?? null,
        request('q')
    );

    $antreanList          = $checkinState['antreanList'];
    $dataAktif            = $checkinState['dataAktif'];
    $searchedTicketRecord = $checkinState['searchedTicketRecord'];
    $isActiveWash         = $checkinState['isActiveWash'];
    $activeCode           = $checkinState['activeCode'];

    $searchedCode         = request('q');
    $isScannedReq         = request('scanned') === '1';
    $scanMethod           = request('method', 'QR SCANNER');

    $activeJadwalMulai    = $dataAktif?->jadwal_mulai_wib;
    $activeBatasCheckIn   = $dataAktif?->batas_checkin_wib;
@endphp

<style>
    @keyframes scanLaser {
        0%, 100% { top: 12%; opacity: 0.4; }
        50% { top: 86%; opacity: 1; }
    }
    .qr-laser-line {
        animation: scanLaser 2.2s ease-in-out infinite;
    }
    @keyframes verifiedPulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.45); }
        50% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
    }
    .verified-glow {
        animation: verifiedPulse 2s infinite;
    }
</style>

<div class="max-w-[1600px] mx-auto space-y-6 pb-8">

    <!-- NON-BLOCKING HUD NOTIFICATION BANNER -->
    <div id="checkinHudAlertBanner" role="status" aria-live="polite"
         class="hidden fixed bottom-5 right-5 z-[60] max-w-md bg-[#0A0F1C] text-white border-2 border-cyan-400 px-5 py-4 rounded-2xl shadow-2xl items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span id="checkinHudAlertIcon" class="w-8 h-8 rounded-xl bg-cyan-400 text-slate-950 flex items-center justify-center font-black shrink-0">ℹ</span>
            <p id="checkinHudAlertText" class="text-xs md:text-sm font-bold leading-snug"></p>
        </div>
        <button type="button" onclick="hideCheckinHudAlert()" class="min-w-[36px] min-h-[36px] rounded-lg bg-slate-800 text-slate-200 hover:text-white font-black cursor-pointer">✕</button>
    </div>

    <!-- HEADER & QUEST BAR -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="px-3 py-1 rounded-md bg-cyan-50 text-cyan-800 border border-cyan-200 text-xs font-extrabold uppercase tracking-wider">
                    STAGE 01 • CHECK-IN ENTRY
                </span>
                <span class="text-xs font-bold text-slate-600">
                    Cuci: Scan QR → Mulai Wash Bay | Servis/Combo: Scan QR → Auto-SPK → Cek Fisik
                </span>
            </div>
            <h1 class="text-2xl md:text-3xl font-extrabold text-slate-900 tracking-tight">Konsol Check-In Kendaraan</h1>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <!-- Toggle Auto-Download / Cetak SPK Saat Scan QR -->
            <button type="button" onclick="toggleAutoSpkScan()" id="btnAutoSpkToggle"
                    class="min-h-[44px] px-4 py-2.5 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-300 text-xs font-extrabold tracking-wide transition-all flex items-center gap-2 cursor-pointer active:scale-95">
                <span id="autoSpkDot" class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span id="autoSpkLabel">AUTO-SPK SCAN: ON</span>
            </button>

            <!-- Tombol Scan QR E-Ticket -->
            <button type="button" onclick="openQrScannerModal()"
                    class="min-h-[44px] px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-600 to-blue-600 hover:from-cyan-500 hover:to-blue-500 text-white text-xs font-extrabold tracking-wide transition-all shadow-md shadow-cyan-600/20 flex items-center gap-2 cursor-pointer active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                </svg>
                Scan QR E-Ticket (F4)
            </button>

            <!-- Tombol Panduan -->
            <button type="button" onclick="openCheckInGuide()"
                    class="min-h-[44px] px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold tracking-wide transition-all shadow-sm flex items-center gap-2 cursor-pointer active:scale-95">
                <span class="w-5 h-5 rounded-full bg-cyan-400 text-slate-950 font-black flex items-center justify-center text-xs">?</span>
                Panduan Check-In
            </button>

            <a href="{{ url('/kasir/walk-in') }}"
               class="min-h-[44px] px-4 py-2.5 rounded-xl bg-cyan-50 hover:bg-cyan-100 text-cyan-800 border border-cyan-300 text-xs font-extrabold transition-all inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"></path></svg>
                Input Walk-In
            </a>
        </div>
    </div>

    <!-- BANNER TELEMETRI STATUS HASIL SCAN QR E-TICKET -->
    @if($searchedCode && !$dataAktif)
        @php
            $foundStatusRaw = strtolower((string) ($searchedTicketRecord->status ?? ''));
            $isExpiredFound = in_array($foundStatusRaw, ['expired', 'hangus'], true);
            $isAlreadyProcessed = $searchedTicketRecord && !$isExpiredFound && !in_array($foundStatusRaw, ['pending', 'confirmed'], true);
        @endphp

        @if($isExpiredFound)
            <div class="p-5 rounded-2xl bg-amber-950 text-white border-2 border-amber-500 shadow-lg flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-start sm:items-center gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-amber-500 text-slate-950 flex items-center justify-center shrink-0 font-black text-lg shadow-inner">
                        ⏰
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded bg-amber-500 text-slate-950 font-mono text-xs font-black uppercase">
                                TICKET_EXPIRED • HANGUS OTOMATIS
                            </span>
                            <span class="font-mono text-xs md:text-sm font-bold text-amber-200">{{ strtoupper($searchedCode) }}</span>
                        </div>
                        <p class="text-sm font-extrabold text-white mt-1">
                            Tiket Sudah Hangus Karena Melewati Batas Toleransi Check-In ({{ \App\Models\Booking::LATE_GRACE_MINUTES }} Menit / Tutup {{ \App\Models\Booking::WORKSHOP_CLOSE_TIME }} WIB)
                        </p>
                        <p class="text-xs text-amber-100 mt-1">
                            Kuota pit untuk tiket ini telah dilepas otomatis. Jika pelanggan baru tiba dan pit masih tersedia, daftarkan ulang melalui <strong>Input Walk-In</strong>.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ url('/kasir/walk-in') }}" class="min-h-[44px] px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black uppercase tracking-wider inline-flex items-center">
                        + Daftarkan Walk-In
                    </a>
                    <button type="button" onclick="openQrScannerModal()" class="min-h-[44px] px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white border border-amber-500/40 text-xs font-extrabold uppercase tracking-wider cursor-pointer">
                        Scan Ulang
                    </button>
                </div>
            </div>
        @elseif($isAlreadyProcessed)
            <div class="p-5 rounded-2xl bg-slate-900 text-white border-2 border-cyan-500/60 shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-cyan-500 text-slate-950 flex items-center justify-center shrink-0 font-black text-lg">
                        ℹ
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded bg-cyan-500/20 border border-cyan-400/40 text-cyan-200 font-mono text-xs font-black uppercase">
                                ALREADY_CHECKED_IN • STATUS: {{ strtoupper($foundStatusRaw) }}
                            </span>
                            <span class="font-mono text-xs md:text-sm font-bold text-cyan-200">{{ strtoupper($searchedCode) }}</span>
                        </div>
                        <p class="text-sm font-extrabold text-white mt-1">
                            Tiket Ini Sudah Melewati Tahap Check-In
                        </p>
                        <p class="text-xs text-slate-200 mt-1">
                            Unit sudah berada di antrean pengerjaan / kasir pembayaran. Pantau progresnya di Monitor Antrean atau Konsol Pembayaran.
                        </p>
                    </div>
                </div>
                <button type="button" onclick="openQrScannerModal()" class="min-h-[44px] px-4 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-extrabold uppercase tracking-wider shrink-0 cursor-pointer">
                    Scan Tiket Lain
                </button>
            </div>
        @else
            <div class="p-5 rounded-2xl bg-rose-950 text-white border-2 border-rose-500 shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-rose-600 text-white flex items-center justify-center shrink-0 font-black text-lg shadow-inner">
                        ✕
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded bg-rose-500/20 border border-rose-400/40 text-rose-200 font-mono text-xs font-black uppercase">
                                QR_VALIDATION_FAILED
                            </span>
                            <span class="font-mono text-xs md:text-sm font-bold text-rose-200">{{ strtoupper($searchedCode) }}</span>
                        </div>
                        <p class="text-sm font-extrabold text-white mt-1">
                            Tiket Tidak Ditemukan di Antrean Masuk atau Sudah Check-In
                        </p>
                        <p class="text-xs text-rose-100 mt-1">
                            Pastikan pelanggan menunjukkan E-Ticket yang masih berstatus menunggu validasi hari ini.
                        </p>
                    </div>
                </div>
                <button type="button" onclick="openQrScannerModal()" class="min-h-[44px] px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold uppercase tracking-wider shrink-0 cursor-pointer">
                    Scan Ulang QR
                </button>
            </div>
        @endif
    @elseif($dataAktif)
        <div id="qrVerifiedHeroBanner" class="hidden p-5 rounded-2xl bg-gradient-to-r from-emerald-950 via-slate-900 to-emerald-950 text-white border-2 border-emerald-400 shadow-xl shadow-emerald-900/15 flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-start sm:items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-emerald-500 text-slate-950 flex items-center justify-center shrink-0 verified-glow">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                    </svg>
                </div>
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded bg-emerald-500 text-slate-950 font-mono text-xs font-black uppercase tracking-widest">
                            QR E-TICKET TERVERIFIKASI ✓
                        </span>
                        <span id="qrBannerMethodBadge" class="px-2.5 py-0.5 rounded bg-white/10 border border-white/15 text-emerald-300 font-mono text-xs font-bold uppercase">
                            METHOD: {{ strtoupper($scanMethod) }}
                        </span>
                        <span id="qrBannerTimeBadge" class="font-mono text-xs font-bold text-cyan-300">
                            --:-- WIB
                        </span>
                        <span id="autoSpkTriggeredBadge" class="hidden px-2.5 py-0.5 rounded bg-cyan-400 text-slate-950 font-mono text-xs font-black uppercase">
                            SPK OTOMATIS DIPROSES ✓
                        </span>
                    </div>
                    <p class="text-sm md:text-base font-extrabold text-white">
                        Identitas Tiket <span class="font-mono text-emerald-300">{{ $activeCode }}</span> Sah & Terkunci pada Unit <span class="font-mono text-cyan-300">{{ strtoupper($dataAktif->vehicle->plate_number ?? '-') }}</span>
                    </p>
                    <p class="text-xs md:text-sm text-slate-200">
                        @if($isActiveWash)
                            Layanan <strong class="text-emerald-300">CUCI (Fast-Track)</strong> tidak memerlukan SPK mekanik. Klik tombol mulai cuci untuk memindahkan unit ke Wash Bay.
                        @else
                            Lembar SPK otomatis disiapkan saat scan berhasil. Lanjutkan centang serah terima kunci untuk memasukkan unit ke pit mekanik.
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 self-start lg:self-center shrink-0">
                @if(!$isActiveWash)
                    <a href="{{ url('/kasir/transaksi/spk?kode=' . $dataAktif->booking_code . '&auto_download=1') }}" target="_blank" onclick="playGameClick()"
                       class="min-h-[44px] px-4 py-2.5 rounded-xl bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-mono text-xs font-black uppercase tracking-wider transition-all shadow inline-flex items-center">
                        ↓ Unduh / Cetak SPK
                    </a>
                @endif
                <span class="px-3.5 py-2 rounded-xl bg-emerald-500/15 border border-emerald-400/40 font-mono text-xs font-black text-emerald-300">
                    {{ $isActiveWash ? 'WASH_FAST_TRACK // READY' : 'AUTH_MATCH // READY' }}
                </span>
            </div>
        </div>
    @endif

    <!-- MAIN 2-COLUMN CONSOLE -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- PANEL KIRI: RADAR ANTREAN MASUK (4 Kolom) -->
        <div class="lg:col-span-4 bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
            <div class="p-5 bg-[#0A0F1C] text-white flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-cyan-400 animate-ping"></span>
                    <h2 class="text-xs md:text-sm font-extrabold uppercase tracking-wider">Daftar Antrean Masuk</h2>
                </div>
                <span class="px-3 py-1 rounded-full bg-cyan-500/20 text-cyan-200 border border-cyan-500/40 text-xs font-extrabold">
                    {{ $antreanList->count() }} Unit
                </span>
            </div>

            <!-- Filter Cepat Antrean & Input USB QR Scanner -->
            <div class="p-3.5 border-b border-slate-200 bg-slate-50">
                <div class="relative flex items-center gap-2">
                    <input type="text"
                           id="searchCheckin"
                           onkeyup="filterCheckinList(event)"
                           placeholder="Scan / ketik kode ABG-... (F2)"
                           class="min-h-[44px] w-full pl-4 pr-3 py-2.5 text-xs md:text-sm font-semibold bg-white border border-slate-300 rounded-xl focus:outline-none focus:border-cyan-600 text-slate-900">
                    <button type="button"
                            onclick="openQrScannerModal()"
                            title="Buka Kamera Scan QR"
                            class="w-11 h-11 rounded-xl bg-slate-900 hover:bg-cyan-600 text-white transition-colors shrink-0 flex items-center justify-center cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="p-3.5 space-y-3 max-h-[580px] overflow-y-auto" id="checkinQueueList">
                @forelse($antreanList as $item)
                    @php
                        $isSelected    = $dataAktif && $dataAktif->id === $item->id;
                        $plate         = $item->vehicle->plate_number ?? 'NON-PLAT';
                        $vName         = $item->vehicle->vehicle_name ?? 'Kendaraan Umum';
                        $uName         = $item->user->name ?? 'Walk-in';
                        $itemCodeUpper = strtoupper($item->booking_code);
                        $itemIsWash    = (bool) $item->is_wash_fast_track;
                        $itemMulaiWib  = $item->jadwal_mulai_wib;
                        $itemBatas     = $item->batas_checkin_wib;
                    @endphp
                    <a href="{{ url('/kasir/validasi?q=' . $item->booking_code) }}"
                       onclick="playGameClick()"
                       data-booking-code="{{ $itemCodeUpper }}"
                       data-search="{{ strtolower($item->booking_code . ' ' . $plate . ' ' . $vName . ' ' . $uName) }}"
                       class="checkin-item block p-4 rounded-2xl border-2 transition-all duration-200 active:scale-[0.99] {{ $isSelected ? 'bg-cyan-50/80 border-cyan-500 ring-2 ring-cyan-500/20 shadow-sm' : 'bg-white border-slate-200 hover:border-cyan-400 hover:bg-slate-50' }}">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="px-3 py-1 rounded-lg bg-slate-900 text-white font-mono text-xs md:text-sm font-extrabold tracking-wider">
                                    {{ strtoupper($plate) }}
                                </span>
                                <span class="queue-qr-badge hidden px-2.5 py-0.5 rounded-md bg-emerald-100 text-emerald-900 border border-emerald-300 font-mono text-xs font-black uppercase">
                                    QR SCANNED ✓
                                </span>
                            </div>
                            <span class="text-xs font-mono font-bold text-slate-600 shrink-0">
                                Sesi {{ $itemMulaiWib->format('H:i') }} WIB
                            </span>
                        </div>
                        <p class="text-sm md:text-base font-extrabold text-slate-900">{{ $vName }}</p>
                        <div class="flex items-center justify-between mt-2 text-xs font-bold text-amber-900 bg-amber-50 border border-amber-300/80 px-3 py-1.5 rounded-lg">
                            <span>Batas Check-In: {{ $itemBatas->format('H:i') }} WIB</span>
                            <span class="kasir-checkin-countdown font-mono" data-deadline-iso="{{ $itemBatas->toIso8601String() }}">Aktif</span>
                        </div>
                        <div class="flex items-center justify-between mt-2.5 pt-2 border-t border-slate-200/80">
                            <span class="text-xs font-semibold text-slate-600">{{ $uName }}</span>
                            <span class="px-2.5 py-0.5 rounded text-xs font-extrabold uppercase {{ $itemIsWash ? 'bg-emerald-50 text-emerald-800 border border-emerald-300' : 'bg-cyan-50 text-cyan-800 border border-cyan-300' }}">
                                {{ $item->booking_type ?? 'Servis' }}
                            </span>
                        </div>
                    </a>
                @empty
                    <div class="py-16 px-4 text-center">
                        <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center mx-auto mb-3">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <p class="text-base font-extrabold text-slate-800">Semua Antrean Tervalidasi</p>
                        <p class="text-xs md:text-sm text-slate-600 mt-1">Belum ada unit baru yang menunggu check-in.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- PANEL KANAN: KARTU INSPEKSI & EKSEKUSI UNIT (8 Kolom) -->
        <div class="lg:col-span-8 bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            @if($dataAktif)
                <!-- Header Unit Aktif -->
                <div class="p-6 md:p-8 bg-gradient-to-r from-[#0A0F1C] to-[#131C31] text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-extrabold {{ $isActiveWash ? 'text-emerald-300' : 'text-cyan-300' }} uppercase tracking-wider">
                                {{ $isActiveWash ? 'FAST-TRACK WASH BAY LOCKED' : 'TARGET UNIT PIT TERKUNCI' }}
                            </span>
                            <span id="headerQrVerifiedPill" class="hidden inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-400 text-slate-950 font-mono text-xs font-black uppercase tracking-wider shadow">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                QR VERIFIED
                            </span>
                            <span id="headerManualSelectPill" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white/15 text-slate-200 font-mono text-xs font-bold uppercase">
                                MANUAL SELECT
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 mt-2.5">
                            <span class="px-4 py-1.5 rounded-xl bg-white text-slate-950 font-mono text-lg font-black tracking-widest shadow">
                                {{ strtoupper($dataAktif->vehicle->plate_number ?? 'NON-PLAT') }}
                            </span>
                            <h2 class="text-xl md:text-2xl font-extrabold">{{ $dataAktif->vehicle->vehicle_name ?? 'Unit Kendaraan' }}</h2>
                        </div>
                    </div>
                    <div class="text-left sm:text-right space-y-1.5">
                        <p class="text-xs font-bold text-slate-300 uppercase tracking-wider">Kode Tiket</p>
                        <p class="text-base md:text-lg font-mono font-extrabold text-cyan-300">{{ $dataAktif->booking_code }}</p>
                        <p id="headerScanTimestamp" class="hidden text-xs font-mono font-bold text-emerald-300">
                            Scan: --:-- WIB
                        </p>
                        @if(!empty($dataAktif->eticket_url))
                            <a href="{{ $dataAktif->eticket_url }}" target="_blank" class="min-h-[38px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-xs font-extrabold text-cyan-200 transition-colors">
                                🎟️ Lihat E-Ticket
                            </a>
                        @endif
                    </div>
                </div>

                <div class="p-6 md:p-8 space-y-6">

                    <!-- TELEMETRI JADWAL & BATAS TOLERANSI CHECK-IN (WIB) -->
                    @if($activeJadwalMulai && $activeBatasCheckIn)
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-1">
                                <span class="text-xs font-extrabold text-slate-600 uppercase tracking-wider block">
                                    Jadwal Kedatangan & Batas Toleransi Check-In
                                </span>
                                <p class="text-sm font-extrabold text-slate-900">
                                    Sesi <span class="font-mono text-cyan-800">{{ $activeJadwalMulai->format('d M Y • H:i') }} WIB</span>
                                    <span class="text-slate-400 mx-1">•</span>
                                    Batas Check-In: <span class="font-mono text-rose-700">{{ $activeBatasCheckIn->format('H:i') }} WIB</span>
                                </p>
                            </div>
                            <span class="kasir-checkin-countdown px-3.5 py-2 rounded-xl bg-amber-100 text-amber-950 border border-amber-300 font-mono text-xs font-black self-start sm:self-center shrink-0"
                                  data-deadline-iso="{{ $activeBatasCheckIn->toIso8601String() }}">
                                Batas {{ $activeBatasCheckIn->format('H:i') }} WIB
                            </span>
                        </div>
                    @endif

                    @if($isActiveWash)
                        <!-- MODE CUCI (FAST-TRACK): SIMPEL TANPA SPK & TANPA CHECKLIST -->
                        <div class="p-5 rounded-2xl bg-emerald-950 text-white border border-emerald-500/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3.5">
                                <div class="w-10 h-10 rounded-xl bg-emerald-400 text-slate-950 font-mono text-base font-black flex items-center justify-center shrink-0">
                                    ✓
                                </div>
                                <div>
                                    <span class="font-mono text-xs font-black uppercase tracking-widest text-emerald-300 block">
                                        WASH BAY EXPRESS PIPELINE • TANPA SPK MEKANIK
                                    </span>
                                    <p class="text-xs md:text-sm font-bold text-slate-100 mt-0.5">
                                        Unit cuci tidak memerlukan pencetakan SPK mekanik. Langsung mulai pencucian setelah pelanggan tiba.
                                    </p>
                                </div>
                            </div>
                            <span class="font-mono text-xs font-black px-3.5 py-1.5 rounded-lg bg-emerald-400 text-slate-950 uppercase shrink-0 self-start sm:self-center">
                                SIAP CUCI ✓
                            </span>
                        </div>

                        <!-- Grid Info Pelanggan & Paket Cuci -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                                <p class="text-xs font-extrabold text-slate-600 uppercase tracking-wider">Pemilik / Customer</p>
                                <p class="text-sm md:text-base font-extrabold text-slate-900 mt-1">{{ $dataAktif->user->name ?? 'Pelanggan Walk-In' }}</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-emerald-50/80 border border-emerald-300">
                                <p class="text-xs font-extrabold text-emerald-800 uppercase tracking-wider">Paket Layanan</p>
                                <p class="text-sm md:text-base font-extrabold text-emerald-950 mt-1">{{ $dataAktif->booking_type ?? 'Cuci Kendaraan' }}</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                                <p class="text-xs font-extrabold text-slate-600 uppercase tracking-wider">Jadwal Kedatangan</p>
                                <p class="text-sm md:text-base font-mono font-extrabold text-slate-900 mt-1">
                                    {{ $activeJadwalMulai ? $activeJadwalMulai->format('H:i') : ($dataAktif->booking_time ?? \Carbon\Carbon::parse($dataAktif->created_at)->format('H:i')) }} WIB
                                </p>
                            </div>
                        </div>

                        <!-- ACTION DECK KHUSUS CUCI -->
                        <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4">
                            <p class="text-xs md:text-sm text-slate-700 font-medium">
                                Menekan tombol validasi akan langsung memindahkan unit ke tahap <strong>Sedang Dikerjakan (Wash Bay)</strong>.
                            </p>

                            <form action="{{ route('cashier.update.status') }}" method="POST"
                                  onsubmit="lockCheckinSubmitButton(this, 'Memindahkan ke Wash Bay...')"
                                  class="w-full sm:w-auto">
                                @csrf
                                <input type="hidden" name="booking_id" value="{{ $dataAktif->id }}">
                                <input type="hidden" name="status" value="processing">
                                <button type="submit" onclick="playGameClick()"
                                        class="min-h-[48px] w-full px-8 py-3.5 rounded-2xl bg-gradient-to-r from-emerald-500 to-cyan-600 hover:from-emerald-400 hover:to-cyan-500 text-slate-950 hover:text-white text-xs md:text-sm font-black uppercase tracking-wider shadow-lg shadow-emerald-600/25 flex items-center justify-center gap-2 transition-all active:scale-95 cursor-pointer">
                                    <span>Validasi & Mulai Cuci (Wash Bay)</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6"></path></svg>
                                </button>
                            </form>
                        </div>

                    @else
                        <!-- MODE SERVIS & COMBO: LENGKAP DENGAN CHECKLIST & CETAK SPK -->
                        <div class="p-4 md:p-5 rounded-2xl bg-slate-900 text-white border border-slate-800 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono text-xs font-black uppercase tracking-widest text-cyan-300">
                                    PIT-ENTRY TELEMETRY PIPELINE
                                </span>
                                <span id="pipelineOverallStatus" class="font-mono text-xs font-black px-3 py-1 rounded bg-amber-400/20 text-amber-200 border border-amber-400/40">
                                    MENUNGGU CHECKLIST FISIK
                                </span>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                                <div id="pipeStepQr" class="p-3 rounded-xl bg-slate-800/90 border border-slate-700 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="block font-mono text-xs text-slate-300">01. TIKET / QR</span>
                                        <span id="pipeStepQrLabel" class="font-extrabold text-cyan-300 text-xs">DIPILIH</span>
                                    </div>
                                    <span id="pipeStepQrIcon" class="w-7 h-7 rounded-lg bg-cyan-500/20 text-cyan-300 font-mono text-xs font-black flex items-center justify-center">•</span>
                                </div>

                                <div id="pipeStep1" class="p-3 rounded-xl bg-slate-800/70 border border-slate-700 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="block font-mono text-xs text-slate-300">02. KUNCI & STNK</span>
                                        <span class="pipe-state font-extrabold text-slate-200 text-xs">BELUM</span>
                                    </div>
                                    <span class="pipe-icon w-7 h-7 rounded-lg bg-slate-700 text-slate-300 font-mono text-xs font-black flex items-center justify-center">1</span>
                                </div>

                                <div id="pipeStep2" class="p-3 rounded-xl bg-slate-800/70 border border-slate-700 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="block font-mono text-xs text-slate-300">03. KABIN AMAN</span>
                                        <span class="pipe-state font-extrabold text-slate-200 text-xs">BELUM</span>
                                    </div>
                                    <span class="pipe-icon w-7 h-7 rounded-lg bg-slate-700 text-slate-300 font-mono text-xs font-black flex items-center justify-center">2</span>
                                </div>

                                <div id="pipeStep3" class="p-3 rounded-xl bg-slate-800/70 border border-slate-700 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="block font-mono text-xs text-slate-300">04. SPK SESUAI</span>
                                        <span class="pipe-state font-extrabold text-slate-200 text-xs">BELUM</span>
                                    </div>
                                    <span class="pipe-icon w-7 h-7 rounded-lg bg-slate-700 text-slate-300 font-mono text-xs font-black flex items-center justify-center">3</span>
                                </div>
                            </div>
                        </div>

                        <!-- Grid Info Pelanggan & Paket -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                                <p class="text-xs font-extrabold text-slate-600 uppercase tracking-wider">Pemilik / Customer</p>
                                <p class="text-sm md:text-base font-extrabold text-slate-900 mt-1">{{ $dataAktif->user->name ?? 'Pelanggan Walk-In' }}</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                                <p class="text-xs font-extrabold text-slate-600 uppercase tracking-wider">Paket Layanan</p>
                                <p class="text-sm md:text-base font-extrabold text-cyan-800 mt-1">{{ $dataAktif->booking_type ?? 'Servis Umum' }}</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                                <p class="text-xs font-extrabold text-slate-600 uppercase tracking-wider">Sumber Kedatangan</p>
                                <p class="text-sm md:text-base font-extrabold text-slate-900 mt-1">{{ $dataAktif->booking_source ?? ($dataAktif->source ?? 'Online / Walk-In') }}</p>
                            </div>
                        </div>

                        <!-- Catatan Keluhan -->
                        <div class="p-5 rounded-2xl bg-amber-50 border border-amber-300">
                            <p class="text-xs font-extrabold text-amber-900 uppercase tracking-wider mb-1">Keluhan / Catatan Awal Pelanggan</p>
                            <p class="text-sm md:text-base font-semibold text-slate-800 leading-relaxed">
                                {{ $dataAktif->complaint ?: 'Tidak ada catatan keluhan khusus. Lakukan pemeriksaan standar bengkel.' }}
                            </p>
                        </div>

                        <!-- INTERACTIVE CHECKLIST SERAH TERIMA -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs md:text-sm font-extrabold text-slate-900 uppercase tracking-wider">Checklist Serah Terima Pit (Klik untuk Centang)</h3>
                                <span id="checklistProgress" class="text-xs md:text-sm font-extrabold text-cyan-700">0 / 3 Selesai</span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <label class="cursor-pointer min-h-[72px] p-4 rounded-2xl border-2 border-slate-200 hover:border-cyan-500 bg-white flex items-start gap-3 transition-all select-none">
                                    <input type="checkbox" onchange="updateChecklistProgress()" data-pipe="pipeStep1" class="checkin-task mt-0.5 w-5 h-5 accent-cyan-600 rounded shrink-0">
                                    <div>
                                        <p class="text-xs md:text-sm font-extrabold text-slate-900">1. Kunci & STNK</p>
                                        <p class="text-xs text-slate-600 mt-0.5">Kunci kendaraan diterima kasir</p>
                                    </div>
                                </label>

                                <label class="cursor-pointer min-h-[72px] p-4 rounded-2xl border-2 border-slate-200 hover:border-cyan-500 bg-white flex items-start gap-3 transition-all select-none">
                                    <input type="checkbox" onchange="updateChecklistProgress()" data-pipe="pipeStep2" class="checkin-task mt-0.5 w-5 h-5 accent-cyan-600 rounded shrink-0">
                                    <div>
                                        <p class="text-xs md:text-sm font-extrabold text-slate-900">2. Barang Berharga</p>
                                        <p class="text-xs text-slate-600 mt-0.5">Konfirmasi kabin aman & kosong</p>
                                    </div>
                                </label>

                                <label class="cursor-pointer min-h-[72px] p-4 rounded-2xl border-2 border-slate-200 hover:border-cyan-500 bg-white flex items-start gap-3 transition-all select-none">
                                    <input type="checkbox" onchange="updateChecklistProgress()" data-pipe="pipeStep3" class="checkin-task mt-0.5 w-5 h-5 accent-cyan-600 rounded shrink-0">
                                    <div>
                                        <p class="text-xs md:text-sm font-extrabold text-slate-900">3. Keluhan Sesuai</p>
                                        <p class="text-xs text-slate-600 mt-0.5">Siap dicetak ke lembar SPK</p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- ACTION DECK SERVIS & COMBO -->
                        <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4">
                            <a href="{{ url('/kasir/transaksi/spk?kode=' . $dataAktif->booking_code) }}" target="_blank" onclick="playGameClick()"
                               class="min-h-[48px] px-5 py-3.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-900 border border-slate-300 text-xs font-extrabold uppercase tracking-wider flex items-center justify-center gap-2 transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                Cetak SPK Mekanik
                            </a>

                            <form action="{{ route('cashier.update.status') }}" method="POST"
                                  onsubmit="return validateServicePitSubmit(event, this)"
                                  class="flex-1 sm:flex-initial">
                                @csrf
                                <input type="hidden" name="booking_id" value="{{ $dataAktif->id }}">
                                <input type="hidden" name="status" value="processing">
                                <button type="submit"
                                        class="min-h-[48px] w-full px-7 py-3.5 rounded-2xl bg-gradient-to-r from-cyan-600 to-blue-600 hover:from-cyan-500 hover:to-blue-500 text-white text-xs md:text-sm font-extrabold uppercase tracking-wider shadow-lg shadow-cyan-600/25 flex items-center justify-center gap-2 transition-all active:scale-95 cursor-pointer">
                                    <span>Validasi & Masukkan ke Pit Mekanik</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6"></path></svg>
                                </button>
                            </form>
                        </div>
                    @endif

                </div>
            @else
                <!-- STANDBY SCREEN SAAT BELUM ADA UNIT DIPILIH -->
                <div class="min-h-[540px] flex flex-col items-center justify-center p-8 text-center">
                    <div class="w-20 h-20 rounded-3xl bg-cyan-50 border border-cyan-200 text-cyan-600 flex items-center justify-center mb-4 shadow-inner">
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                    </div>
                    <h3 class="text-lg md:text-xl font-extrabold text-slate-900">Scan QR E-Ticket atau Pilih Kendaraan</h3>
                    <p class="text-xs md:text-sm text-slate-600 max-w-md mt-2 leading-relaxed">
                        Pindai QR Code pada E-Ticket pelanggan untuk mengunci kendaraan secara instan, atau klik salah satu kartu kendaraan pada panel antrean di sebelah kiri.
                    </p>
                    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                        <button type="button" onclick="openQrScannerModal()"
                                class="min-h-[46px] px-5 py-3 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-extrabold transition-all shadow-md cursor-pointer flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            Mulai Scan QR E-Ticket
                        </button>
                        <button type="button" onclick="openCheckInGuide()"
                                class="min-h-[46px] px-5 py-3 rounded-xl bg-slate-900 text-white text-xs font-extrabold hover:bg-slate-800 transition-all cursor-pointer">
                            Lihat Tutorial Cara Kerja →
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@include('kasir.transaksi.partials.validasi-qr-modal')
@include('kasir.transaksi.partials.validasi-guide-modal')

<script>
    const VALIDASI_BASE_URL   = @json(url('/kasir/validasi'));
    const SPK_BASE_URL        = @json(url('/kasir/transaksi/spk'));
    const ACTIVE_TICKET_CODE  = @json($activeCode);
    const IS_SCANNED_PARAM    = @json($isScannedReq);
    const IS_ACTIVE_WASH      = @json($isActiveWash);
    const URL_SCAN_METHOD     = @json(strtoupper($scanMethod));

    let html5QrInstance       = null;
    let isCameraScanning      = false;
    let autoSpkEnabled        = localStorage.getItem('abg_auto_spk_scan') !== 'off';
    let sharedCheckinAudioCtx = null;
    let qrLibLoadPromise      = null;
    let checkinHudTimer       = null;

    function showCheckinHudAlert(message, type = 'info') {
        const banner = document.getElementById('checkinHudAlertBanner');
        const icon   = document.getElementById('checkinHudAlertIcon');
        const text   = document.getElementById('checkinHudAlertText');
        if (!banner || !icon || !text) return;

        text.textContent = message;
        if (type === 'error') {
            banner.className = 'fixed bottom-5 right-5 z-[60] max-w-md bg-rose-950 text-rose-100 border-2 border-rose-400 px-5 py-4 rounded-2xl shadow-2xl flex items-center justify-between gap-3';
            icon.className   = 'w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center font-black shrink-0';
            icon.textContent = '!';
        } else {
            banner.className = 'fixed bottom-5 right-5 z-[60] max-w-md bg-[#0A0F1C] text-white border-2 border-cyan-400 px-5 py-4 rounded-2xl shadow-2xl flex items-center justify-between gap-3';
            icon.className   = 'w-8 h-8 rounded-xl bg-cyan-400 text-slate-950 flex items-center justify-center font-black shrink-0';
            icon.textContent = 'ℹ';
        }

        clearTimeout(checkinHudTimer);
        checkinHudTimer = setTimeout(hideCheckinHudAlert, 4500);
    }

    function hideCheckinHudAlert() {
        const banner = document.getElementById('checkinHudAlertBanner');
        if (banner) {
            banner.classList.add('hidden');
            banner.classList.remove('flex');
        }
    }

    function lockCheckinSubmitButton(formEl, loadingLabel = 'Memproses...') {
        if (!formEl) return;
        const btn = formEl.querySelector('button[type="submit"]');
        if (btn && !btn.disabled) {
            btn.disabled = true;
            btn.classList.add('opacity-70', 'cursor-not-allowed');
            const span = btn.querySelector('span');
            if (span) span.textContent = loadingLabel;
            else btn.textContent = loadingLabel;
        }
    }

    function validateServicePitSubmit(event, formEl) {
        const tasks = document.querySelectorAll('.checkin-task');
        let checked = 0;
        tasks.forEach(t => { if (t.checked) checked++; });

        if (tasks.length > 0 && checked < tasks.length) {
            event.preventDefault();
            playGameClick();
            showCheckinHudAlert(
                `Lengkapi seluruh ${tasks.length} checklist serah terima fisik (${checked}/${tasks.length} selesai) sebelum memasukkan unit ke Pit Mekanik.`,
                'error'
            );
            return false;
        }

        playGameClick();
        lockCheckinSubmitButton(formEl, 'Memasukkan ke Pit Mekanik...');
        return true;
    }

    // Lazy-load html5-qrcode HANYA saat dibutuhkan
    function ensureHtml5QrcodeLoaded() {
        if (typeof Html5Qrcode !== 'undefined') return Promise.resolve(true);
        if (qrLibLoadPromise) return qrLibLoadPromise;

        qrLibLoadPromise = new Promise((resolve) => {
            const script = document.createElement('script');
            script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
            script.async = true;
            script.onload = () => resolve(true);
            script.onerror = () => resolve(false);
            document.head.appendChild(script);
        });

        return qrLibLoadPromise;
    }

    function getSharedCheckinAudioCtx() {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return null;
        if (!sharedCheckinAudioCtx) {
            sharedCheckinAudioCtx = new AudioCtx();
        }
        if (sharedCheckinAudioCtx.state === 'suspended') {
            sharedCheckinAudioCtx.resume().catch(() => {});
        }
        return sharedCheckinAudioCtx;
    }

    function updateAutoSpkToggleUI() {
        const btn   = document.getElementById('btnAutoSpkToggle');
        const dot   = document.getElementById('autoSpkDot');
        const label = document.getElementById('autoSpkLabel');
        if (!btn || !dot || !label) return;

        if (autoSpkEnabled) {
            btn.className   = 'min-h-[44px] px-4 py-2.5 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-300 text-xs font-extrabold tracking-wide transition-all flex items-center gap-2 cursor-pointer active:scale-95';
            dot.className   = 'w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse';
            label.textContent = 'AUTO-SPK SCAN: ON';
        } else {
            btn.className   = 'min-h-[44px] px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 border border-slate-300 text-xs font-extrabold tracking-wide transition-all flex items-center gap-2 cursor-pointer active:scale-95';
            dot.className   = 'w-2.5 h-2.5 rounded-full bg-slate-400';
            label.textContent = 'AUTO-SPK SCAN: OFF';
        }
    }

    function toggleAutoSpkScan() {
        playGameClick();
        autoSpkEnabled = !autoSpkEnabled;
        localStorage.setItem('abg_auto_spk_scan', autoSpkEnabled ? 'on' : 'off');
        updateAutoSpkToggleUI();
    }

    function triggerAutoSpkDownload(ticketCode) {
        if (!ticketCode || IS_ACTIVE_WASH || !autoSpkEnabled) return;

        const onceKey = `abg_spk_auto_downloaded_${ticketCode}`;
        if (sessionStorage.getItem(onceKey)) return;
        sessionStorage.setItem(onceKey, '1');

        const spkUrl = `${SPK_BASE_URL}?kode=${encodeURIComponent(ticketCode)}&auto_download=1`;
        const a = document.createElement('a');
        a.href = spkUrl;
        a.target = '_blank';
        a.rel = 'noopener';
        document.body.appendChild(a);
        a.click();
        a.remove();

        const spkBadge = document.getElementById('autoSpkTriggeredBadge');
        if (spkBadge) spkBadge.classList.remove('hidden');
    }

    function getCurrentWibTime() {
        try {
            return new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            }).format(new Date()).replace(/\./g, ':') + ' WIB';
        } catch (e) {
            return 'TERVERIFIKASI WIB';
        }
    }

    function playGameClick() {
        try {
            const ctx = getSharedCheckinAudioCtx();
            if (!ctx) return;
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(620, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(300, ctx.currentTime + 0.04);
            gain.gain.setValueAtTime(0.07, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.04);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.045);
        } catch (e) {}
    }

    function playScanSuccessBeep() {
        try {
            const ctx = getSharedCheckinAudioCtx();
            if (!ctx) return;
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, ctx.currentTime);
            osc.frequency.setValueAtTime(1174.66, ctx.currentTime + 0.08);
            osc.frequency.setValueAtTime(1567.98, ctx.currentTime + 0.16);
            gain.gain.setValueAtTime(0.11, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.30);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.32);
        } catch (e) {}
    }

    function filterCheckinList(event) {
        const input = document.getElementById('searchCheckin');
        const rawVal = (input.value || '').trim();
        const q = rawVal.toLowerCase();

        if (event && event.key === 'Enter' && rawVal !== '') {
            handleDecodedTicket(rawVal, 'USB SCANNER GUN');
            return;
        }

        document.querySelectorAll('.checkin-item').forEach(el => {
            el.style.display = el.getAttribute('data-search').includes(q) ? 'block' : 'none';
        });
    }

    function updateChecklistProgress() {
        playGameClick();
        const tasks = document.querySelectorAll('.checkin-task');
        let checked = 0;

        tasks.forEach(t => {
            const pipeId = t.getAttribute('data-pipe');
            const pipeEl = pipeId ? document.getElementById(pipeId) : null;

            if (t.checked) {
                checked++;
                if (pipeEl) {
                    pipeEl.className = 'p-3 rounded-xl bg-emerald-500/15 border border-emerald-400/50 flex items-center justify-between gap-2 transition-all';
                    const state = pipeEl.querySelector('.pipe-state');
                    const icon  = pipeEl.querySelector('.pipe-icon');
                    if (state) { state.textContent = 'OK ✓'; state.className = 'pipe-state font-extrabold text-emerald-300 text-xs'; }
                    if (icon)  { icon.textContent = '✓'; icon.className = 'pipe-icon w-7 h-7 rounded-lg bg-emerald-400 text-slate-950 font-mono text-xs font-black flex items-center justify-center'; }
                }
            } else {
                if (pipeEl) {
                    pipeEl.className = 'p-3 rounded-xl bg-slate-800/70 border border-slate-700 flex items-center justify-between gap-2 transition-all';
                    const state = pipeEl.querySelector('.pipe-state');
                    const icon  = pipeEl.querySelector('.pipe-icon');
                    if (state) { state.textContent = 'BELUM'; state.className = 'pipe-state font-extrabold text-slate-200 text-xs'; }
                    if (icon)  { icon.textContent = pipeId.replace('pipeStep', ''); icon.className = 'pipe-icon w-7 h-7 rounded-lg bg-slate-700 text-slate-300 font-mono text-xs font-black flex items-center justify-center'; }
                }
            }
        });

        const label = document.getElementById('checklistProgress');
        if (label) label.innerText = `${checked} / ${tasks.length} Selesai`;

        const overallEl = document.getElementById('pipelineOverallStatus');
        if (overallEl) {
            if (checked === tasks.length) {
                overallEl.textContent = 'SIAP MASUK PIT MEKANIK ✓';
                overallEl.className = 'font-mono text-xs font-black px-3 py-1 rounded bg-emerald-400 text-slate-950';
            } else {
                overallEl.textContent = `CHECKLIST ${checked}/${tasks.length} LENGKAPI FISIK`;
                overallEl.className = 'font-mono text-xs font-black px-3 py-1 rounded bg-amber-400/20 text-amber-200 border border-amber-400/40';
            }
        }
    }

    function applyQrVerificationTelemetry() {
        if (ACTIVE_TICKET_CODE && IS_SCANNED_PARAM) {
            const existingRaw = sessionStorage.getItem(`abg_qr_scan_${ACTIVE_TICKET_CODE}`);
            const record = existingRaw ? JSON.parse(existingRaw) : {
                code: ACTIVE_TICKET_CODE,
                method: URL_SCAN_METHOD || 'QR SCANNER',
                timeWib: getCurrentWibTime()
            };
            sessionStorage.setItem(`abg_qr_scan_${ACTIVE_TICKET_CODE}`, JSON.stringify(record));
            playScanSuccessBeep();

            triggerAutoSpkDownload(ACTIVE_TICKET_CODE);

            const cleanUrl = `${VALIDASI_BASE_URL}?q=${encodeURIComponent(ACTIVE_TICKET_CODE)}`;
            window.history.replaceState({}, document.title, cleanUrl);
        }

        document.querySelectorAll('.checkin-item').forEach(card => {
            const code = card.getAttribute('data-booking-code');
            if (code && sessionStorage.getItem(`abg_qr_scan_${code}`)) {
                const badge = card.querySelector('.queue-qr-badge');
                if (badge) badge.classList.remove('hidden');
            }
        });

        if (ACTIVE_TICKET_CODE) {
            const savedRaw = sessionStorage.getItem(`abg_qr_scan_${ACTIVE_TICKET_CODE}`);
            if (savedRaw) {
                const info = JSON.parse(savedRaw);

                const heroBanner = document.getElementById('qrVerifiedHeroBanner');
                const methodBadge = document.getElementById('qrBannerMethodBadge');
                const timeBadge = document.getElementById('qrBannerTimeBadge');
                const headerVerifiedPill = document.getElementById('headerQrVerifiedPill');
                const headerManualPill = document.getElementById('headerManualSelectPill');
                const headerTimestamp = document.getElementById('headerScanTimestamp');
                const spkBadge = document.getElementById('autoSpkTriggeredBadge');

                const pipeQr = document.getElementById('pipeStepQr');
                const pipeQrLabel = document.getElementById('pipeStepQrLabel');
                const pipeQrIcon = document.getElementById('pipeStepQrIcon');

                if (heroBanner) {
                    heroBanner.classList.remove('hidden');
                    heroBanner.classList.add('flex');
                }
                if (methodBadge) methodBadge.textContent = `METODE: ${info.method}`;
                if (timeBadge) timeBadge.textContent = `TERVERIFIKASI PUKUL ${info.timeWib}`;
                if (headerVerifiedPill) headerVerifiedPill.classList.remove('hidden');
                if (headerManualPill) headerManualPill.classList.add('hidden');
                if (headerTimestamp) {
                    headerTimestamp.textContent = `QR Verified • ${info.timeWib}`;
                    headerTimestamp.classList.remove('hidden');
                }
                if (spkBadge && sessionStorage.getItem(`abg_spk_auto_downloaded_${ACTIVE_TICKET_CODE}`)) {
                    spkBadge.classList.remove('hidden');
                }

                if (pipeQr) {
                    pipeQr.className = 'p-3 rounded-xl bg-emerald-500/20 border border-emerald-400 flex items-center justify-between gap-2';
                }
                if (pipeQrLabel) {
                    pipeQrLabel.textContent = 'QR VERIFIED ✓';
                    pipeQrLabel.className = 'font-extrabold text-emerald-300 text-xs';
                }
                if (pipeQrIcon) {
                    pipeQrIcon.textContent = '✓';
                    pipeQrIcon.className = 'w-7 h-7 rounded-lg bg-emerald-400 text-slate-950 font-mono text-xs font-black flex items-center justify-center';
                }
            }
        }
    }

    function refreshKasirCheckinCountdowns() {
        const nowMs = Date.now();
        let newlyExpiredDetected = false;

        document.querySelectorAll('.kasir-checkin-countdown').forEach(el => {
            const iso = el.getAttribute('data-deadline-iso');
            if (!iso) return;
            const deadlineMs = Date.parse(iso);
            if (Number.isNaN(deadlineMs)) return;

            const diffSec = Math.floor((deadlineMs - nowMs) / 1000);
            if (diffSec > 0) {
                const hrs = Math.floor(diffSec / 3600);
                const mins = Math.floor((diffSec % 3600) / 60);
                el.textContent = hrs > 0 ? `Sisa ${hrs}j ${mins}m` : `Sisa ${mins} mnt`;
            } else {
                if (el.getAttribute('data-expired-notified') !== '1') {
                    el.setAttribute('data-expired-notified', '1');
                    newlyExpiredDetected = true;
                }
                el.textContent = 'HANGUS (EXPIRED)';
                el.classList.remove('bg-amber-100', 'text-amber-950');
                el.classList.add('bg-rose-100', 'text-rose-900');
            }
        });

        if (newlyExpiredDetected && !isCameraScanning) {
            showCheckinHudAlert('Ada tiket yang melewati batas toleransi check-in. Klik tiket lain atau muat ulang daftar antrean.', 'error');
        }
    }

    function setScannerStatus(message, type = 'info') {
        const box = document.getElementById('scannerStatusBox');
        if (!box) return;
        box.textContent = message;
        box.className = 'p-3.5 rounded-xl border text-xs md:text-sm font-semibold text-center ';
        if (type === 'success') {
            box.className += 'bg-emerald-950/80 border-emerald-500/50 text-emerald-300';
        } else if (type === 'error') {
            box.className += 'bg-rose-950/80 border-rose-500/50 text-rose-300';
        } else {
            box.className += 'bg-slate-900 border-slate-700 text-cyan-300';
        }
    }

    async function handleDecodedTicket(rawCode, scanMethod = 'QR SCANNER') {
        const rawTrimmed = String(rawCode || '').trim().toUpperCase();
        if (!rawTrimmed) return;

        const match = rawTrimmed.match(/ABG-[A-Z0-9-]+/);
        const cleanCode = match ? match[0] : rawTrimmed;
        const timeWib = getCurrentWibTime();

        sessionStorage.setItem(`abg_qr_scan_${cleanCode}`, JSON.stringify({
            code: cleanCode,
            method: scanMethod,
            timeWib: timeWib
        }));
        sessionStorage.removeItem(`abg_spk_auto_downloaded_${cleanCode}`);

        playScanSuccessBeep();
        await stopCameraScanner();

        const overlay = document.getElementById('qrLockSuccessOverlay');
        const codeEl  = document.getElementById('lockOverlayCodeText');
        const metaEl  = document.getElementById('lockOverlayMetaText');
        if (overlay && codeEl && metaEl) {
            codeEl.textContent = cleanCode;
            metaEl.textContent = `${scanMethod} • ${timeWib} — Mengunci unit & menyiapkan SPK...`;
            overlay.classList.remove('hidden');
        }

        setTimeout(() => {
            window.location.href = `${VALIDASI_BASE_URL}?q=${encodeURIComponent(cleanCode)}&scanned=1&method=${encodeURIComponent(scanMethod)}`;
        }, 550);
    }

    async function startCameraScanner() {
        const loaded = await ensureHtml5QrcodeLoaded();
        if (!loaded || typeof Html5Qrcode === 'undefined') {
            setScannerStatus('Library scanner belum termuat. Gunakan upload file atau input manual.', 'error');
            return;
        }

        await stopCameraScanner();

        try {
            setScannerStatus('Mengaktifkan kamera pemindai QR...', 'info');
            html5QrInstance = new Html5Qrcode('qrReaderViewport');
            await html5QrInstance.start(
                { facingMode: 'environment' },
                { fps: 12, qrbox: { width: 220, height: 220 } },
                (decodedText) => {
                    handleDecodedTicket(decodedText, 'CAMERA LIVE');
                },
                () => {}
            );
            isCameraScanning = true;
            setScannerStatus('Kamera aktif! Arahkan QR Code E-Ticket ke bingkai kamera.', 'info');
        } catch (err) {
            isCameraScanning = false;
            setScannerStatus('Kamera tidak tersedia / izin ditolak. Silakan gunakan Tab "Upload Gambar E-Ticket" atau input kode.', 'error');
        }
    }

    async function stopCameraScanner() {
        if (html5QrInstance && isCameraScanning) {
            try {
                await html5QrInstance.stop();
                await html5QrInstance.clear();
            } catch (e) {}
        }
        isCameraScanning = false;
    }

    async function switchScanTab(mode) {
        playGameClick();
        const btnCam  = document.getElementById('tabBtnCamera');
        const btnFile = document.getElementById('tabBtnFile');
        const panCam  = document.getElementById('scanPanelCamera');
        const panFile = document.getElementById('scanPanelFile');

        if (mode === 'camera') {
            btnCam.className  = 'min-h-[44px] flex-1 py-2.5 px-3 rounded-xl bg-cyan-600 text-white text-xs font-extrabold uppercase tracking-wider transition-all cursor-pointer';
            btnFile.className = 'min-h-[44px] flex-1 py-2.5 px-3 rounded-xl bg-slate-800 text-slate-200 hover:text-white text-xs font-extrabold uppercase tracking-wider transition-all cursor-pointer';
            panCam.classList.remove('hidden');
            panFile.classList.add('hidden');
            await startCameraScanner();
        } else {
            await stopCameraScanner();
            btnFile.className = 'min-h-[44px] flex-1 py-2.5 px-3 rounded-xl bg-cyan-600 text-white text-xs font-extrabold uppercase tracking-wider transition-all cursor-pointer';
            btnCam.className  = 'min-h-[44px] flex-1 py-2.5 px-3 rounded-xl bg-slate-800 text-slate-200 hover:text-white text-xs font-extrabold uppercase tracking-wider transition-all cursor-pointer';
            panFile.classList.remove('hidden');
            panCam.classList.add('hidden');
            setScannerStatus('Silakan pilih file gambar E-Ticket (PNG/JPG) untuk dipindai.', 'info');
        }
    }

    async function handleQrFileUpload(event) {
        const file = event.target.files && event.target.files[0];
        if (!file) return;

        const loaded = await ensureHtml5QrcodeLoaded();
        if (!loaded || typeof Html5Qrcode === 'undefined') {
            setScannerStatus('Library scanner tidak tersedia.', 'error');
            return;
        }

        await stopCameraScanner();
        setScannerStatus('Membaca QR Code dari file gambar E-Ticket...', 'info');

        try {
            const fileScanner = new Html5Qrcode('qrReaderViewport');
            const decodedText = await fileScanner.scanFile(file, false);
            await handleDecodedTicket(decodedText, 'E-TICKET PNG FILE');
        } catch (err) {
            setScannerStatus('QR Code tidak terbaca pada gambar tersebut. Pastikan menggunakan file E-Ticket asli.', 'error');
        } finally {
            event.target.value = '';
        }
    }

    function submitManualTicketCode(event) {
        event.preventDefault();
        const code = (document.getElementById('manualScannerInput').value || '').trim();
        if (code) {
            handleDecodedTicket(code, 'MANUAL / USB SCANNER');
        }
    }

    async function openQrScannerModal() {
        playGameClick();
        const overlay = document.getElementById('qrLockSuccessOverlay');
        if (overlay) overlay.classList.add('hidden');

        const modal = document.getElementById('qrScannerModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');

        setTimeout(() => {
            const manualInput = document.getElementById('manualScannerInput');
            if (manualInput) manualInput.focus();
        }, 150);

        await switchScanTab('camera');
    }

    async function closeQrScannerModal() {
        playGameClick();
        await stopCameraScanner();
        const modal = document.getElementById('qrScannerModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function openCheckInGuide() {
        playGameClick();
        const modal = document.getElementById('checkInGuideModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeCheckInGuide() {
        playGameClick();
        const modal = document.getElementById('checkInGuideModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    // Pintasan keyboard Check-In (F2 Fokus Scan/Cari, F4 Buka Kamera QR, Esc Tutup Modal)
    document.addEventListener('keydown', (e) => {
        if (e.key === 'F2') {
            e.preventDefault();
            document.getElementById('searchCheckin')?.focus();
        } else if (e.key === 'F4') {
            e.preventDefault();
            openQrScannerModal();
        } else if (e.key === 'Escape') {
            closeQrScannerModal();
            closeCheckInGuide();
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        updateAutoSpkToggleUI();
        applyQrVerificationTelemetry();
        refreshKasirCheckinCountdowns();
        setInterval(refreshKasirCheckinCountdowns, 30000);
    });
</script>
@endsection
