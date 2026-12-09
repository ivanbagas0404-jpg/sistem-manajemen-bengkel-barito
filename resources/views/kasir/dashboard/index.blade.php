@extends('layouts.app')
@section('title', 'Dashboard Pusat')

@section('content')
@php
    $countSemua       = $tiketHariIni->count();
    $countPending     = $tiketHariIni->whereIn('status', ['pending', 'checking', 'confirmed', 'checked_in'])->count();
    $countProses      = $tiketHariIni->whereIn('status', ['processing', 'in_progress', 'working'])->count();
    $countWaitingPart = $tiketHariIni->where('status', 'waiting_approval')->count();
    $countSelesai     = $tiketHariIni->whereIn('status', ['completed', 'waiting_payment', 'paid', 'finished', 'ready'])->count();
    $countSos         = $tiketHariIni->whereIn('status', ['cancelled', 'batal'])->count();

    // Data Kuota Harian Dinamis dari SuperAdmin (DailyQuotaService)
    $qData = $quotaSummary ?? [];
    $kuotaServisTerpakai = (int) ($qData['servis_used'] ?? 0);
    $kuotaServisMax      = (int) ($qData['servis_max'] ?? 0);
    $kuotaServisSisa     = (int) ($qData['servis_rem'] ?? max(0, $kuotaServisMax - $kuotaServisTerpakai));
    $persenServis        = (int) ($qData['servis_pct'] ?? ($kuotaServisMax > 0 ? min(100, round(($kuotaServisTerpakai / $kuotaServisMax) * 100)) : 0));

    $kuotaKomboTerpakai  = (int) ($qData['kombo_used'] ?? 0);
    $kuotaKomboMax       = (int) ($qData['kombo_max'] ?? 0);
    $kuotaKomboSisa      = (int) ($qData['kombo_rem'] ?? max(0, $kuotaKomboMax - $kuotaKomboTerpakai));
    $persenKombo         = (int) ($qData['kombo_pct'] ?? ($kuotaKomboMax > 0 ? min(100, round(($kuotaKomboTerpakai / $kuotaKomboMax) * 100)) : 0));

    $kuotaCuciTerpakai   = (int) ($qData['cuci_used'] ?? 0);
    $isDateOpen          = (bool) ($qData['is_open'] ?? true);
    $dateNote            = $qData['catatan'] ?? null;

    // Target Harian Dinamis mengikuti kapasitas slot SuperAdmin (fallback 20 unit)
    $dynamicQuotaCapacity = $kuotaServisMax + $kuotaKomboMax;
    $targetHarian = $dynamicQuotaCapacity > 0 ? $dynamicQuotaCapacity : 20;
    $progress = $countSemua > 0 ? min(100, round(($countSemua / $targetHarian) * 100)) : 0;

    if ($countSelesai >= max(15, (int) round($targetHarian * 0.85))) {
        $rankTitle = 'PERFORMA PUNCAK';
        $rankBadge = 'bg-amber-500/20 text-amber-300 border-amber-500/50 shadow-[0_0_15px_rgba(245,158,11,0.35)]';
        $rankIcon = '🏆';
    } elseif ($countSelesai >= max(8, (int) round($targetHarian * 0.5))) {
        $rankTitle = 'RITME CEPAT';
        $rankBadge = 'bg-emerald-500/20 text-emerald-300 border-emerald-500/50 shadow-[0_0_15px_rgba(16,185,129,0.35)]';
        $rankIcon = '🏁';
    } elseif ($countSelesai >= 3) {
        $rankTitle = 'PIT AKTIF';
        $rankBadge = 'bg-cyan-500/20 text-cyan-300 border-cyan-500/50 shadow-[0_0_15px_rgba(6,182,212,0.35)]';
        $rankIcon = '⚡';
    } else {
        $rankTitle = 'SIAP MELAYANI';
        $rankBadge = 'bg-slate-700/70 text-slate-200 border-slate-500';
        $rankIcon = '🔥';
    }

    // Status Operasional Bengkel dari SuperAdmin (MonitoringController)
    $wsStatus            = $workshopStatus ?? [];
    $isWorkshopOpen      = (bool) ($wsStatus['is_open'] ?? true) && $isDateOpen;
    $wsStatusLabel       = !$isDateOpen ? 'LIBUR / TUTUP TANGGAL' : ($wsStatus['status_label'] ?? ($isWorkshopOpen ? 'BENGKEL BUKA' : 'BENGKEL TUTUP'));
    $wsJadwalText        = $wsStatus['jadwal_text'] ?? '08:00 – 17:00 WIB';
    $wsLastEntry         = $wsStatus['last_entry_time'] ?? '16:30';

    // Ringkasan Rating Pelanggan
    $revData         = $reviewSummary ?? [];
    $liveReviewCount = (int) ($revData['count'] ?? 0);
    $liveAvgRating   = (float) ($revData['avg'] ?? 0.0);
    $liveUnreplied   = (int) ($revData['unreplied'] ?? 0);
@endphp

<style>
    .typewriter-text::after { content: '|'; animation: blink 1s step-start infinite; font-weight: bold; color: #22d3ee; }
    @keyframes blink { 50% { opacity: 0; } }
    .ps5-card { transition: transform 0.25s cubic-bezier(0.25, 0.8, 0.25, 1), box-shadow 0.25s ease, border-color 0.25s ease; }
    .ps5-card:hover { transform: translateY(-4px); z-index: 10; box-shadow: 0 14px 28px rgba(6, 182, 212, 0.14); }
    .xp-flare { position: absolute; right: 0; top: 0; bottom: 0; width: 20px; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.8), transparent); filter: blur(2px); animation: pulseFlare 1.5s infinite alternate; }
    @keyframes pulseFlare { 0% { opacity: 0.5; width: 10px; } 100% { opacity: 1; width: 30px; box-shadow: 0 0 15px #fff; } }
    @keyframes scaleIn {
        from { opacity: 0; transform: scale(0.97) translateY(8px); }
        to { opacity: 1; transform: scale(1) translateY(0); }
    }
    .market-grid-bg {
        background-image:
            linear-gradient(to right, rgba(148, 163, 184, 0.06) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(148, 163, 184, 0.06) 1px, transparent 1px);
        background-size: 28px 28px;
    }
</style>

<div class="max-w-[1650px] mx-auto space-y-6 sm:space-y-7 pb-10 relative">

    <!-- 1. HERO BANNER: DARK COMMAND CENTER -->
    <div class="bg-slate-900 rounded-3xl shadow-2xl p-5 sm:p-7 md:p-8 relative overflow-hidden border border-slate-800">
        <div class="absolute -top-20 -left-20 w-96 h-96 bg-blue-600/20 blur-[100px] rounded-full pointer-events-none"></div>
        <div class="absolute top-10 -right-20 w-80 h-80 bg-cyan-500/20 blur-[100px] rounded-full pointer-events-none"></div>

        <div class="relative z-10 flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-6 sm:gap-8">
            <div class="flex-1 space-y-5">
                <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
                    <span class="px-4 py-1.5 rounded-full text-[11px] font-black tracking-wider uppercase border {{ $rankBadge }} flex items-center gap-2">
                        <span class="text-sm">{{ $rankIcon }}</span>
                        STATUS SHIFT: {{ $rankTitle }}
                    </span>
                    <a href="{{ url('/kasir/reviews') }}" onclick="playClickSound()" class="px-4 py-1.5 rounded-full text-[11px] font-black tracking-wider uppercase bg-amber-500/15 text-amber-200 border border-amber-400/40 hover:bg-amber-500 hover:text-slate-950 transition-all flex items-center gap-1.5">
                        <span>★ RATING {{ $liveReviewCount > 0 ? number_format($liveAvgRating, 1) . '/5' : 'BARU' }}</span>
                        @if($liveUnreplied > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-amber-400 text-slate-950 font-black">{{ $liveUnreplied }}</span>
                        @endif
                    </a>
                    <a href="{{ url('/kasir/sos-report') }}" onclick="playClickSound()" class="px-4 py-1.5 rounded-full text-[11px] font-black tracking-wider uppercase bg-rose-500/15 text-rose-200 border border-rose-500/40 hover:bg-rose-600 hover:text-white transition-all flex items-center gap-1.5 shadow-[0_0_12px_rgba(244,63,94,0.25)]">
                        <span class="w-2 h-2 rounded-full bg-rose-400 animate-ping"></span>
                        <span>🚨 LAPOR S.O.S</span>
                    </a>
                    <button type="button" onclick="toggleAudioFx()" id="audioToggleBtn" class="px-4 py-1.5 rounded-full text-[11px] font-black tracking-wider uppercase bg-slate-800 text-cyan-300 border border-slate-700 hover:bg-slate-700 transition-all flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"></path></svg>
                        <span id="audioToggleText">SUARA: ON</span>
                    </button>
                    <button type="button" onclick="openDashTutorial()" class="px-4 py-1.5 rounded-full text-[11px] font-black tracking-wider uppercase bg-cyan-500/15 text-cyan-300 border border-cyan-500/40 hover:bg-cyan-500 hover:text-slate-950 transition-all flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        PANDUAN KASIR
                    </button>
                </div>

                <div>
                    <h1 class="text-2xl sm:text-3xl md:text-4xl font-black text-white tracking-tight">
                        Pusat Kendali Operasional Bengkel
                    </h1>
                    <p class="text-xs sm:text-sm text-cyan-300 font-bold mt-2 min-h-[1.25rem]">
                        <span class="typewriter-text" id="motivationalText">Sistem operasional aktif. Siap melayani kendaraan masuk.</span>
                    </p>
                </div>

                <div class="bg-slate-800/80 border border-slate-700 p-4 sm:p-5 rounded-2xl max-w-2xl relative overflow-hidden shadow-inner">
                    <div class="flex flex-wrap justify-between items-center gap-2 mb-3 relative z-10">
                        <span class="text-xs font-black text-slate-200 uppercase tracking-wider flex items-center gap-2">
                            <svg class="w-4 h-4 text-cyan-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            Capaian Unit Hari Ini
                        </span>
                        <div class="flex items-baseline gap-1.5">
                            <span id="xpCurrentCount" class="text-xl sm:text-2xl font-black text-cyan-300">{{ $countSemua }}</span>
                            <span id="xpTargetLabel" class="text-xs font-bold text-slate-300">/ {{ $targetHarian }} Unit ({{ $progress }}%)</span>
                        </div>
                    </div>
                    <div class="w-full bg-slate-950 rounded-full h-3.5 overflow-hidden border border-slate-900 relative z-10 shadow-inner">
                        <div id="xpProgressBar" class="bg-gradient-to-r from-cyan-600 via-blue-500 to-cyan-400 h-full rounded-full transition-all duration-700 ease-out relative shadow-[0_0_10px_rgba(6,182,212,0.5)]" style="width: {{ $progress }}%">
                            <div class="xp-flare"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PANEL KUOTA HARIAN & STATUS SUPERADMIN (LIVE SYNC) -->
            <div class="bg-slate-800/95 border border-slate-700 px-4 py-4 sm:px-6 sm:py-5 rounded-3xl shrink-0 shadow-lg flex flex-col justify-between gap-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-700/80">
                    <span id="liveWorkshopBadge" class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider {{ $isWorkshopOpen ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/40' : 'bg-rose-500/15 text-rose-300 border border-rose-500/40' }}">
                        <span id="liveWorkshopDot" class="w-2 h-2 rounded-full {{ $isWorkshopOpen ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400' }}"></span>
                        <span id="liveWorkshopText">{{ $wsStatusLabel }}</span>
                    </span>
                    <span id="liveWorkshopHours" class="text-[11px] font-bold text-slate-300">
                        {{ $wsJadwalText }} • Batas Masuk {{ $wsLastEntry }}
                    </span>
                </div>

                @if(!empty($dateNote))
                    <div id="liveQuotaNoteBanner" class="px-3.5 py-2 rounded-xl bg-amber-500/15 border border-amber-400/30 text-xs font-bold text-amber-200">
                        Catatan Jadwal: {{ $dateNote }}
                    </div>
                @else
                    <div id="liveQuotaNoteBanner" class="hidden px-3.5 py-2 rounded-xl bg-amber-500/15 border border-amber-400/30 text-xs font-bold text-amber-200"></div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5 items-center">
                    <!-- 1. SLOT SERVIS -->
                    <div class="flex items-center gap-3.5 group">
                        <div class="relative w-14 h-14 sm:w-16 sm:h-16 flex items-center justify-center shrink-0">
                            <svg class="w-14 h-14 sm:w-16 sm:h-16 -rotate-90 transform" viewBox="0 0 80 80">
                                <circle cx="40" cy="40" r="34" stroke="#334155" stroke-width="6" fill="transparent" />
                                <circle id="ringServisCircle" cx="40" cy="40" r="34" stroke="#22d3ee" stroke-width="6" fill="transparent"
                                    stroke-dasharray="213" stroke-dashoffset="{{ 213 - (213 * $persenServis / 100) }}" stroke-linecap="round" class="transition-all duration-500 ease-out" />
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <span id="ringServisPct" class="text-xs font-black text-white">{{ $persenServis }}%</span>
                            </div>
                        </div>
                        <div>
                            <p class="text-[11px] font-black text-cyan-300 uppercase tracking-wider">SLOT SERVIS</p>
                            <p class="text-lg sm:text-xl font-black text-white leading-tight mt-0.5">
                                <span id="servisUsedText">{{ $kuotaServisTerpakai }}</span><span class="text-xs font-bold text-slate-300">/<span id="servisMaxText">{{ $kuotaServisMax }}</span></span>
                            </p>
                            <p id="servisRemText" class="text-[11px] font-bold {{ $kuotaServisSisa > 0 ? 'text-cyan-200' : 'text-rose-300' }}">
                                {{ $kuotaServisSisa > 0 ? 'Sisa ' . $kuotaServisSisa . ' slot' : 'Kuota Penuh' }}
                            </p>
                        </div>
                    </div>

                    <!-- 2. SLOT KOMBO -->
                    <div class="flex items-center gap-3.5 border-t border-slate-700/60 pt-3 sm:pt-0 sm:border-t-0 sm:border-l sm:border-slate-700/80 sm:pl-5 group">
                        <div class="relative w-14 h-14 sm:w-16 sm:h-16 flex items-center justify-center shrink-0">
                            <svg class="w-14 h-14 sm:w-16 sm:h-16 -rotate-90 transform" viewBox="0 0 80 80">
                                <circle cx="40" cy="40" r="34" stroke="#334155" stroke-width="6" fill="transparent" />
                                <circle id="ringKomboCircle" cx="40" cy="40" r="34" stroke="#e879f9" stroke-width="6" fill="transparent"
                                    stroke-dasharray="213" stroke-dashoffset="{{ 213 - (213 * $persenKombo / 100) }}" stroke-linecap="round" class="transition-all duration-500 ease-out" />
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <span id="ringKomboPct" class="text-xs font-black text-white">{{ $persenKombo }}%</span>
                            </div>
                        </div>
                        <div>
                            <p class="text-[11px] font-black text-fuchsia-300 uppercase tracking-wider">SLOT KOMBO</p>
                            <p class="text-lg sm:text-xl font-black text-white leading-tight mt-0.5">
                                <span id="komboUsedText">{{ $kuotaKomboTerpakai }}</span><span class="text-xs font-bold text-slate-300">/<span id="komboMaxText">{{ $kuotaKomboMax }}</span></span>
                            </p>
                            <p id="komboRemText" class="text-[11px] font-bold {{ $kuotaKomboSisa > 0 ? 'text-fuchsia-200' : 'text-rose-300' }}">
                                {{ $kuotaKomboSisa > 0 ? 'Sisa ' . $kuotaKomboSisa . ' slot' : 'Kuota Penuh' }}
                            </p>
                        </div>
                    </div>

                    <!-- 3. SLOT CUCI -->
                    <div class="flex items-center gap-3.5 border-t border-slate-700/60 pt-3 sm:pt-0 sm:border-t-0 sm:border-l sm:border-slate-700/80 sm:pl-5 group">
                        <div class="relative w-14 h-14 sm:w-16 sm:h-16 flex items-center justify-center shrink-0">
                            <svg class="w-14 h-14 sm:w-16 sm:h-16 -rotate-90 transform" viewBox="0 0 80 80">
                                <circle cx="40" cy="40" r="34" stroke="#334155" stroke-width="6" fill="transparent" />
                                <circle cx="40" cy="40" r="34" stroke="#34d399" stroke-width="6" fill="transparent"
                                    stroke-dasharray="213" stroke-dashoffset="0" stroke-linecap="round" />
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <span class="text-base font-black text-emerald-300">∞</span>
                            </div>
                        </div>
                        <div>
                            <p class="text-[11px] font-black text-emerald-300 uppercase tracking-wider">SLOT CUCI</p>
                            <p class="text-lg sm:text-xl font-black text-white leading-tight mt-0.5">
                                <span id="cuciUsedText">{{ $kuotaCuciTerpakai }}</span><span class="text-xs font-bold text-slate-300"> unit</span>
                            </p>
                            <p class="text-[11px] font-bold text-emerald-200">TANPA BATAS</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. MENU AKSI CEPAT KASIR -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
        <a href="{{ url('/kasir/walk-in') }}" id="btnShortcutWalkIn" onclick="playClickSound()" class="ps5-card group bg-white border border-slate-200 rounded-2xl sm:rounded-3xl p-4 sm:p-5 shadow-xs hover:border-cyan-500 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-cyan-50 group-hover:bg-cyan-600 text-cyan-700 group-hover:text-white flex items-center justify-center transition-colors shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-extrabold text-slate-900 group-hover:text-cyan-700 transition-colors">Daftar Walk-In</p>
                    <p class="text-xs font-semibold text-slate-600 mt-0.5 truncate">Input kendaraan datang langsung</p>
                </div>
            </div>
            <kbd class="hidden sm:inline-block px-2.5 py-1 text-[11px] font-black text-slate-600 bg-slate-100 rounded-lg border border-slate-200 shrink-0">ALT+W</kbd>
        </a>

        <a href="{{ url('/kasir/validasi') }}" onclick="playClickSound()" class="ps5-card group bg-white border border-slate-200 rounded-2xl sm:rounded-3xl p-4 sm:p-5 shadow-xs hover:border-blue-500 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-blue-50 group-hover:bg-blue-600 text-blue-700 group-hover:text-white flex items-center justify-center transition-colors shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-extrabold text-slate-900 group-hover:text-blue-700 transition-colors">Validasi Check-In</p>
                    <p class="text-xs font-semibold text-slate-600 mt-0.5 truncate">Cek fisik & cetak SPK mekanik</p>
                </div>
            </div>
        </a>

        <a href="{{ url('/kasir/antrean') }}" onclick="playClickSound()" class="ps5-card group bg-white border border-slate-200 rounded-2xl sm:rounded-3xl p-4 sm:p-5 shadow-xs hover:border-indigo-500 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-indigo-50 group-hover:bg-indigo-600 text-indigo-700 group-hover:text-white flex items-center justify-center transition-colors shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-extrabold text-slate-900 group-hover:text-indigo-700 transition-colors">Monitor Antrean Pit</p>
                    <p class="text-xs font-semibold text-slate-600 mt-0.5 truncate">Pantau progres tiap mekanik</p>
                </div>
            </div>
        </a>

        <a href="{{ url('/kasir/pembayaran') }}" onclick="playClickSound()" class="ps5-card group bg-white border border-slate-200 rounded-2xl sm:rounded-3xl p-4 sm:p-5 shadow-xs hover:border-emerald-500 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 group-hover:bg-emerald-600 text-emerald-700 group-hover:text-white flex items-center justify-center transition-colors shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-extrabold text-slate-900 group-hover:text-emerald-700 transition-colors">Terminal Kasir POS</p>
                    <p class="text-xs font-semibold text-slate-600 mt-0.5 truncate">Pembayaran & cetak struk lunas</p>
                </div>
            </div>
        </a>
    </div>

    <!-- 3. RINGKASAN STATUS UNIT HARI INI -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
        <div onclick="triggerFilterFromCard('processing')" class="ps5-card cursor-pointer bg-white rounded-2xl p-4 sm:p-6 border-2 border-slate-200/80 hover:border-cyan-500 shadow-xs relative overflow-hidden group">
            <div class="relative z-10 flex justify-between items-start gap-2">
                <div class="min-w-0">
                    <span class="text-[11px] font-black text-cyan-800 bg-cyan-50 border border-cyan-200 px-2.5 py-1 rounded-lg uppercase tracking-wider inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-cyan-500 animate-pulse shrink-0"></span> DIKERJAKAN
                    </span>
                    <div class="mt-3 sm:mt-4 flex items-baseline gap-2">
                        <span id="questInProgressCount" class="text-3xl sm:text-5xl font-black text-slate-900 tracking-tight">{{ $countProses }}</span>
                        <span class="text-xs sm:text-sm font-bold text-slate-600">Unit</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-full bg-cyan-50 border border-cyan-100 flex items-center justify-center text-cyan-600 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                </div>
            </div>
        </div>

        <div onclick="triggerFilterFromCard('pending')" class="ps5-card cursor-pointer bg-white rounded-2xl p-4 sm:p-6 border-2 border-slate-200/80 hover:border-amber-500 shadow-xs relative overflow-hidden group">
            <div class="relative z-10 flex justify-between items-start gap-2">
                <div class="min-w-0">
                    <span class="text-[11px] font-black text-amber-800 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-lg uppercase tracking-wider inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span> MENUNGGU / PART
                    </span>
                    <div class="mt-3 sm:mt-4 flex items-baseline gap-2">
                        <span id="questHoldCount" class="text-3xl sm:text-5xl font-black text-slate-900 tracking-tight">{{ $countPending + $countWaitingPart }}</span>
                        <span class="text-xs sm:text-sm font-bold text-slate-600">Unit</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-full bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
        </div>

        <div onclick="triggerFilterFromCard('completed')" class="ps5-card cursor-pointer bg-white rounded-2xl p-4 sm:p-6 border-2 border-slate-200/80 hover:border-emerald-500 shadow-xs relative overflow-hidden group">
            <div class="relative z-10 flex justify-between items-start gap-2">
                <div class="min-w-0">
                    <span class="text-[11px] font-black text-emerald-800 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg uppercase tracking-wider inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping shrink-0"></span> SIAP BAYAR / LUNAS
                    </span>
                    <div class="mt-3 sm:mt-4 flex items-baseline gap-2">
                        <span id="questReadyCount" class="text-3xl sm:text-5xl font-black text-slate-900 tracking-tight">{{ $countSelesai }}</span>
                        <span class="text-xs sm:text-sm font-bold text-slate-600">Unit</span>
                    </div>
                </div>
                <div class="w-10 h-10 rounded-full bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
        </div>

        <div onclick="triggerFilterFromCard('cancelled')" class="ps5-card cursor-pointer bg-white rounded-2xl p-4 sm:p-6 border-2 border-slate-200/80 hover:border-rose-500 shadow-xs relative overflow-hidden group">
            <div class="relative z-10 flex justify-between items-start gap-2">
                <div class="min-w-0">
                    <span class="text-[11px] font-black text-rose-800 bg-rose-50 border border-rose-200 px-2.5 py-1 rounded-lg uppercase tracking-wider inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span> S.O.S / BATAL
                    </span>
                    <div class="mt-3 sm:mt-4 flex items-baseline gap-2">
                        <span id="questSosCount" class="text-3xl sm:text-5xl font-black text-slate-900 tracking-tight">{{ $countSos }}</span>
                        <span class="text-xs sm:text-sm font-bold text-slate-600">Unit</span>
                    </div>
                </div>
                <a href="{{ url('/kasir/sos-report') }}" onclick="event.stopPropagation(); playClickSound();" title="Buka Formulir Laporan S.O.S" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 hover:border-rose-600 text-[11px] font-black uppercase tracking-wider transition-colors shrink-0">
                    + S.O.S
                </a>
            </div>
        </div>
    </div>

    <!-- 4. DAFTAR KENDARAAN DI BENGKEL HARI INI -->
    <div class="bg-white rounded-3xl shadow-xs border border-slate-200 overflow-hidden flex flex-col">
        <div class="p-4 sm:p-6 border-b border-slate-200 bg-slate-50 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-md bg-slate-900 text-white text-[11px] font-black uppercase tracking-wider inline-flex items-center gap-1.5 shrink-0">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span> LIVE
                    </span>
                    <h3 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">Daftar Kendaraan di Bengkel Hari Ini</h3>
                </div>
                <p class="text-xs text-slate-600 font-semibold mt-0.5">Pantau pergerakan setiap kendaraan dari registrasi masuk hingga pembayaran lunas.</p>
            </div>

            <div class="flex bg-slate-200/80 p-1.5 rounded-xl overflow-x-auto gap-1 max-w-full w-full lg:w-auto">
                <button type="button" onclick="setStatusFilter('Semua', this)" data-filter="Semua" class="filter-btn active px-4 py-2 rounded-lg text-xs font-black transition-all bg-white text-slate-900 shadow-xs whitespace-nowrap cursor-pointer">
                    SEMUA <span id="tabAllCount" class="bg-slate-100 px-2 py-0.5 rounded text-slate-700 ml-1">{{ $countSemua }}</span>
                </button>
                <button type="button" onclick="setStatusFilter('pending', this)" data-filter="pending" class="filter-btn px-4 py-2 rounded-lg text-xs font-bold text-slate-700 hover:text-slate-900 hover:bg-white/60 transition-all whitespace-nowrap cursor-pointer">
                    MENUNGGU
                </button>
                <button type="button" onclick="setStatusFilter('processing', this)" data-filter="processing" class="filter-btn px-4 py-2 rounded-lg text-xs font-bold text-slate-700 hover:text-slate-900 hover:bg-white/60 transition-all whitespace-nowrap cursor-pointer">
                    DIKERJAKAN
                </button>
                <button type="button" onclick="setStatusFilter('completed', this)" data-filter="completed" class="filter-btn px-4 py-2 rounded-lg text-xs font-bold text-slate-700 hover:text-slate-900 hover:bg-white/60 transition-all whitespace-nowrap cursor-pointer">
                    SELESAI
                </button>
            </div>
        </div>

        <div class="divide-y divide-slate-100 max-h-[520px] overflow-y-auto" id="ticketContainer">
            @forelse($tiketHariIni as $tiket)
            @php
                $st = strtolower((string) $tiket->status);
                $statusColor = 'bg-slate-100 text-slate-700 border-slate-200';
                $statusDot = 'bg-slate-500';
                $statusLabel = str_replace('_', ' ', $st);

                if (in_array($st, ['pending', 'checking', 'confirmed', 'checked_in'], true)) {
                    $statusColor = 'bg-amber-50 text-amber-800 border-amber-200'; $statusDot = 'bg-amber-500'; $statusLabel = 'ANTRE CHECK-IN';
                } elseif (in_array($st, ['processing', 'in_progress', 'working'], true)) {
                    $statusColor = 'bg-cyan-50 text-cyan-800 border-cyan-200'; $statusDot = 'bg-cyan-500 animate-ping'; $statusLabel = 'SEDANG DIKERJAKAN';
                } elseif ($st === 'waiting_approval') {
                    $statusColor = 'bg-orange-50 text-orange-800 border-orange-200'; $statusDot = 'bg-orange-500'; $statusLabel = 'TUNGGU KONFIRMASI PART';
                } elseif (in_array($st, ['waiting_payment', 'ready'], true)) {
                    $statusColor = 'bg-emerald-50 text-emerald-800 border-emerald-200'; $statusDot = 'bg-emerald-500 animate-pulse'; $statusLabel = 'SIAP BAYAR (KASIR)';
                } elseif (in_array($st, ['completed', 'paid', 'finished'], true)) {
                    $statusColor = 'bg-teal-50 text-teal-800 border-teal-200'; $statusDot = 'bg-teal-500'; $statusLabel = 'SELESAI & LUNAS';
                } elseif (in_array($st, ['cancelled', 'batal'], true)) {
                    $statusColor = 'bg-rose-50 text-rose-800 border-rose-200'; $statusDot = 'bg-rose-500'; $statusLabel = 'S.O.S / DIBATALKAN';
                }

                $plate = $tiket->vehicle->plate_number ?? 'NON-PLAT';
                $ownerName = $tiket->user->name ?? 'Walk-In';
                $jamMasuk = \Carbon\Carbon::parse($tiket->created_at)->timezone('Asia/Jakarta')->format('H:i');
            @endphp

            <div class="ticket-row p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-slate-50 transition-colors group" data-status="{{ $st }}">
                <div class="flex items-center gap-4 sm:gap-5 flex-1">
                    <div class="hidden sm:flex flex-col items-center justify-center w-16 h-14 rounded-2xl bg-slate-50 border border-slate-200 text-slate-700 shrink-0 group-hover:border-cyan-500 group-hover:text-cyan-700 transition-colors">
                        <span class="text-sm font-black">{{ $jamMasuk }}</span>
                        <span class="text-[11px] font-bold text-slate-500">WIB</span>
                    </div>

                    <div class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 items-center">
                        <div>
                            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                                KODE TIKET
                                <span class="sm:hidden text-[11px] font-bold text-slate-600 ml-1">• {{ $jamMasuk }} WIB</span>
                            </p>
                            <a href="{{ url('/kasir/transaksi/detail/'.$tiket->booking_code) }}" class="inline-flex items-center gap-1.5 text-sm font-extrabold text-cyan-700 hover:text-cyan-900 font-mono tracking-tight">
                                {{ $tiket->booking_code ?? 'TKT-'.$tiket->id }}
                            </a>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">PLAT NOMOR</p>
                            <p class="text-sm font-black text-slate-900 tracking-wide">{{ strtoupper($plate) }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">PEMILIK KENDARAAN</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-800">{{ $ownerName }} <span class="font-semibold text-slate-500 ml-1">[{{ $tiket->booking_type ?? 'UMUM' }}]</span></p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between md:justify-end gap-3.5 border-t border-slate-100 md:border-none pt-3.5 md:pt-0 mt-1 md:mt-0 w-full md:w-auto">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 text-[11px] font-black uppercase tracking-wider rounded-xl border {{ $statusColor }}">
                        <span class="w-2 h-2 rounded-full {{ $statusDot }}"></span>
                        {{ $statusLabel }}
                    </span>
                    <a href="{{ url('/kasir/transaksi/detail/'.$tiket->booking_code) }}" title="Buka Konsol Detail Unit" class="w-10 h-10 rounded-xl bg-white border border-slate-300 text-slate-600 flex items-center justify-center hover:bg-cyan-600 hover:text-white hover:border-cyan-600 transition-all shadow-xs shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                    </a>
                </div>
            </div>
            @empty
            <div class="py-16 px-4 text-center">
                <div class="w-16 h-16 rounded-2xl bg-slate-50 border border-slate-200 text-slate-400 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                </div>
                <p class="text-base font-extrabold text-slate-800">Belum Ada Kendaraan Hari Ini</p>
                <p class="text-xs font-semibold text-slate-600 mt-1">Klik tombol 'Daftar Walk-In' di atas untuk mencatat kendaraan pertama yang masuk.</p>
            </div>
            @endforelse

            <div id="emptyState" class="hidden py-16 text-center">
                <p class="text-sm font-bold text-slate-600">Tidak ada kendaraan pada kategori status ini.</p>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 5. PANEL RINGKASAN TRAFIK & GRAFIK ANALITIK (TERSEMBUNYI SAMPAI DIKLIK)    -->
    <!-- ========================================================================= -->
    <div class="bg-slate-950 rounded-3xl border border-slate-800 shadow-xl overflow-hidden text-white">

        <div class="px-4 py-4 sm:px-6 bg-gradient-to-r from-slate-900 via-slate-950 to-slate-900 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-[11px] font-black uppercase tracking-wider text-emerald-300">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    RINGKASAN HARIAN
                </span>
                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-200">
                    <span class="font-semibold">Hari Ini:</span>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-cyan-300 font-bold">Cuci <b id="miniCuciCount">0</b></span>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-amber-300 font-bold">Servis <b id="miniServisCount">0</b></span>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-fuchsia-300 font-bold">Kombo <b id="miniKomboCount">0</b></span>
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 font-black" id="miniOmzetCount">Rp 0</span>
                </div>
            </div>

            <button type="button" onclick="toggleMarketDrawer()" id="toggleMarketBtn" class="w-full lg:w-auto px-5 py-3 rounded-2xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-black uppercase tracking-wider flex items-center justify-center gap-2.5 cursor-pointer shadow-[0_0_20px_rgba(6,182,212,0.3)] transition-all shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path></svg>
                <span id="toggleMarketBtnText">BUKA GRAFIK & ANALITIK BENGKEL</span>
                <svg id="toggleMarketChevron" class="w-4 h-4 transition-transform duration-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
            </button>
        </div>

        <div id="marketTelemetryDrawer" class="hidden border-t border-slate-800 animate-[scaleIn_0.2s_ease-out]">

            <!-- FILTER PERIODE & SYNC BAR -->
            <div class="bg-slate-900/80 border-b border-slate-800 px-4 py-3.5 sm:px-6 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5 text-xs">
                    <span id="marketTrendStatusPill" class="px-3 py-1 rounded-lg bg-slate-800 text-slate-200 font-black uppercase">
                        STATUS TREN: -
                    </span>
                    <span id="marketLastSyncText" class="text-[11px] font-semibold text-slate-300">
                        DIPERBARUI: {{ now('Asia/Jakarta')->format('H:i:s') }} WIB
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-bold text-slate-300 uppercase mr-1">PERIODE:</span>
                    <button type="button" onclick="setMarketRange(7, this)" class="market-range-btn px-3.5 py-1.5 rounded-xl bg-cyan-500 text-slate-950 text-xs font-black uppercase tracking-wider cursor-pointer transition-all">
                        7 HARI
                    </button>
                    <button type="button" onclick="setMarketRange(14, this)" class="market-range-btn px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-bold uppercase tracking-wider cursor-pointer transition-all">
                        14 HARI
                    </button>
                    <button type="button" onclick="setMarketRange(30, this)" class="market-range-btn px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-bold uppercase tracking-wider cursor-pointer transition-all">
                        30 HARI
                    </button>
                    <button type="button" onclick="refreshMarketData(true)" title="Perbarui Grafik Sekarang" class="px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-slate-700 text-xs font-black cursor-pointer transition-all">
                        ↻ SEGARKAN
                    </button>
                </div>
            </div>

            <!-- LIVE TICKER CARDS -->
            <div class="grid grid-cols-2 md:grid-cols-5 border-b border-slate-800 bg-slate-900/40">
                <div class="p-4 border-b border-r md:border-b-0 border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-black text-cyan-300 uppercase tracking-wider">LAYANAN CUCI</span>
                        <p class="text-lg sm:text-xl font-black text-white mt-0.5"><span id="tickerCuciVal">0</span> <span class="text-xs font-bold text-slate-300">unit</span></p>
                    </div>
                    <span id="tickerCuciDelta" class="px-2.5 py-1 rounded-lg text-[11px] font-black bg-slate-800 text-slate-300">0</span>
                </div>

                <div class="p-4 border-b md:border-b-0 md:border-r border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-black text-amber-300 uppercase tracking-wider">LAYANAN SERVIS</span>
                        <p class="text-lg sm:text-xl font-black text-white mt-0.5"><span id="tickerServisVal">0</span> <span class="text-xs font-bold text-slate-300">unit</span></p>
                    </div>
                    <span id="tickerServisDelta" class="px-2.5 py-1 rounded-lg text-[11px] font-black bg-slate-800 text-slate-300">0</span>
                </div>

                <div class="p-4 border-b border-r md:border-b-0 border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-black text-fuchsia-300 uppercase tracking-wider">PAKET KOMBO</span>
                        <p class="text-lg sm:text-xl font-black text-white mt-0.5"><span id="tickerKomboVal">0</span> <span class="text-xs font-bold text-slate-300">unit</span></p>
                    </div>
                    <span id="tickerKomboDelta" class="px-2.5 py-1 rounded-lg text-[11px] font-black bg-slate-800 text-slate-300">0</span>
                </div>

                <div class="p-4 border-b md:border-b-0 md:border-r border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-black text-emerald-300 uppercase tracking-wider">OMZET HARI INI</span>
                        <p id="tickerRevenueVal" class="text-base sm:text-lg font-black text-emerald-300 mt-0.5">Rp 0</p>
                    </div>
                    <span id="tickerRevenueDelta" class="px-2.5 py-1 rounded-lg text-[11px] font-black bg-slate-800 text-slate-300">0%</span>
                </div>

                <div class="col-span-2 md:col-span-1 p-4 flex items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-black text-indigo-300 uppercase tracking-wider">UNIT LUNAS</span>
                        <p class="text-lg sm:text-xl font-black text-white mt-0.5"><span id="tickerPaidRatioVal">0%</span></p>
                    </div>
                    <span id="tickerFavoriteBadge" class="px-2.5 py-1 rounded-lg text-[11px] font-black bg-amber-500/20 text-amber-200 border border-amber-400/30 uppercase">
                        TOP: -
                    </span>
                </div>
            </div>

            <!-- METRIK INDIKATOR HARIAN -->
            <div class="grid grid-cols-1 md:grid-cols-3 border-b border-slate-800 divide-y md:divide-y-0 md:divide-x divide-slate-800 bg-slate-950/90">
                <div class="p-4 flex items-center justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-black text-sky-300 uppercase tracking-wider">RATA-RATA TRANSAKSI / UNIT</span>
                        <p id="avgTicketSizeVal" class="text-base sm:text-lg font-black text-white mt-0.5">Rp 0</p>
                        <p class="text-xs text-slate-300 mt-0.5">Rata-rata belanja tiap kendaraan lunas</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-sky-500/15 border border-sky-500/30 text-[11px] font-black text-sky-200 shrink-0">RATA-RATA</span>
                </div>

                <div class="p-4 flex items-center justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-black text-amber-300 uppercase tracking-wider">KONTRIBUSI OMZET LAYANAN</span>
                        <p id="valueShareText" class="text-xs sm:text-sm font-black text-white mt-1">Cuci 0% • Servis 0% • Kombo 0%</p>
                        <p class="text-xs text-slate-300 mt-0.5">Porsi pemasukan rupiah tiap layanan</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-amber-500/15 border border-amber-500/30 text-[11px] font-black text-amber-200 shrink-0">PORSI</span>
                </div>

                <div class="p-4 flex items-center justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-black text-purple-300 uppercase tracking-wider">ESTIMASI UNIT DI PIT</span>
                        <p id="pipelineValueVal" class="text-base sm:text-lg font-black text-purple-200 mt-0.5">Rp 0 <span class="text-xs font-bold text-slate-300">(0 unit)</span></p>
                        <p class="text-xs text-slate-300 mt-0.5">Nilai tagihan unit yang masih dikerjakan</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-purple-500/15 border border-purple-500/30 text-[11px] font-black text-purple-200 shrink-0">PROSES</span>
                </div>
            </div>

            <!-- BODY GRAFIK -->
            <div class="p-4 sm:p-6 md:p-7 space-y-6 market-grid-bg">

                <!-- ROW 1: GRAFIK GABUNGAN 3 LAYANAN & GRAFIK OMZET HARIAN -->
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 sm:gap-6">
                    <div class="xl:col-span-6 bg-slate-900/90 border border-slate-800 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-2.5">
                            <div>
                                <span class="text-[11px] font-black text-cyan-300 uppercase tracking-wider">GRAFIK 01 • PERBANDINGAN 3 LAYANAN</span>
                                <h3 class="text-base sm:text-lg font-black text-white mt-0.5">Jumlah Kendaraan (Cuci • Servis • Kombo)</h3>
                                <p class="text-xs text-slate-300 mt-0.5">Perbandingan langsung trafik harian ketiga layanan bengkel.</p>
                            </div>
                            <span id="favoriteServicePill" class="px-3 py-1 rounded-xl bg-amber-500/15 border border-amber-400/40 text-[11px] font-black text-amber-200 uppercase shrink-0">
                                ★ TERLARIS: -
                            </span>
                        </div>

                        <div class="relative h-60 sm:h-64 w-full">
                            <canvas id="serviceStockChart"></canvas>
                        </div>

                        <div class="grid grid-cols-3 gap-2.5 pt-2 border-t border-slate-800 text-center">
                            <div class="p-2.5 rounded-xl bg-slate-950/80 border border-cyan-500/20">
                                <span class="block text-[11px] font-black text-cyan-300">TOTAL CUCI</span>
                                <span id="periodTotalCuci" class="block text-sm font-black text-white mt-0.5">0 Unit</span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-950/80 border border-amber-500/20">
                                <span class="block text-[11px] font-black text-amber-300">TOTAL SERVIS</span>
                                <span id="periodTotalServis" class="block text-sm font-black text-white mt-0.5">0 Unit</span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-950/80 border border-fuchsia-500/20">
                                <span class="block text-[11px] font-black text-fuchsia-300">TOTAL KOMBO</span>
                                <span id="periodTotalKombo" class="block text-sm font-black text-white mt-0.5">0 Unit</span>
                            </div>
                        </div>
                    </div>

                    <div class="xl:col-span-6 bg-slate-900/90 border border-slate-800 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-2.5">
                            <div>
                                <span class="text-[11px] font-black text-emerald-300 uppercase tracking-wider">GRAFIK 02 • PEMASUKAN HARIAN</span>
                                <h3 class="text-base sm:text-lg font-black text-white mt-0.5">Omzet Harian & Garis Rata-Rata</h3>
                                <p class="text-xs text-slate-300 mt-0.5">Garis hijau = omzet harian, garis kuning putus-putus = rata-rata periode.</p>
                            </div>
                            <div id="revenueTrendBadge" class="px-3 py-1 rounded-xl bg-emerald-500/15 border border-emerald-400/40 text-[11px] font-black text-emerald-200 uppercase shrink-0">
                                STABIL
                            </div>
                        </div>

                        <div class="relative h-60 sm:h-64 w-full">
                            <canvas id="revenueStockChart"></canvas>
                        </div>

                        <div class="grid grid-cols-3 gap-2.5 pt-2 border-t border-slate-800 text-center">
                            <div class="p-2.5 rounded-xl bg-slate-950/80 border border-emerald-500/20">
                                <span class="block text-[11px] font-black text-emerald-300">TOTAL PERIODE</span>
                                <span id="periodTotalRevenue" class="block text-xs sm:text-sm font-black text-white mt-0.5">Rp 0</span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-700">
                                <span class="block text-[11px] font-black text-slate-300">RATA-RATA / HARI</span>
                                <span id="periodAvgRevenue" class="block text-xs sm:text-sm font-black text-cyan-300 mt-0.5">Rp 0</span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-950/80 border border-amber-500/20">
                                <span class="block text-[11px] font-black text-amber-300">REKOR HARIAN</span>
                                <span id="periodPeakRevenue" class="block text-xs sm:text-sm font-black text-amber-200 mt-0.5">Rp 0</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ROW 2: 3 GRAFIK DETAIL PER LAYANAN -->
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 px-1">
                        <div>
                            <span class="text-[11px] font-black text-slate-300 uppercase tracking-wider">RINCIAN PER LAYANAN</span>
                            <h4 class="text-sm sm:text-base font-black text-white">Grafik Pergerakan Individu: Cuci, Servis, dan Kombo</h4>
                        </div>
                        <span class="text-xs text-slate-300">Garis Solid = Unit Masuk • Garis Putus = Unit Lunas</span>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6">
                        <div class="bg-slate-900/90 border border-cyan-500/25 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="text-[11px] font-black text-cyan-300 uppercase tracking-wider">LAYANAN 01</span>
                                    <h4 class="text-base font-black text-white mt-0.5">Grafik Layanan Cuci</h4>
                                </div>
                                <span id="cardCuciDelta" class="px-2.5 py-1 rounded-lg text-[11px] font-black bg-slate-800 text-slate-300 shrink-0">0</span>
                            </div>

                            <div class="relative h-48 w-full">
                                <canvas id="cuciSingleChart"></canvas>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-slate-800 text-xs">
                                <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800">
                                    <span class="block text-[11px] text-slate-300">MASUK / LUNAS</span>
                                    <span id="singleCuciCountText" class="text-cyan-300 font-black">0 / 0 Unit</span>
                                </div>
                                <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800">
                                    <span class="block text-[11px] text-slate-300">OMZET CUCI</span>
                                    <span id="singleCuciRevText" class="text-emerald-300 font-black">Rp 0</span>
                                </div>
                            </div>
                        </div>

                        <div class="bg-slate-900/90 border border-amber-500/25 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="text-[11px] font-black text-amber-300 uppercase tracking-wider">LAYANAN 02</span>
                                    <h4 class="text-base font-black text-white mt-0.5">Grafik Layanan Servis</h4>
                                </div>
                                <span id="cardServisDelta" class="px-2.5 py-1 rounded-lg text-[11px] font-black bg-slate-800 text-slate-300 shrink-0">0</span>
                            </div>

                            <div class="relative h-48 w-full">
                                <canvas id="servisSingleChart"></canvas>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-slate-800 text-xs">
                                <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800">
                                    <span class="block text-[11px] text-slate-300">MASUK / LUNAS</span>
                                    <span id="singleServisCountText" class="text-amber-300 font-black">0 / 0 Unit</span>
                                </div>
                                <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800">
                                    <span class="block text-[11px] text-slate-300">OMZET SERVIS</span>
                                    <span id="singleServisRevText" class="text-emerald-300 font-black">Rp 0</span>
                                </div>
                            </div>
                        </div>

                        <div class="bg-slate-900/90 border border-fuchsia-500/25 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="text-[11px] font-black text-fuchsia-300 uppercase tracking-wider">LAYANAN 03</span>
                                    <h4 class="text-base font-black text-white mt-0.5">Grafik Paket Kombo</h4>
                                </div>
                                <span id="cardKomboDelta" class="px-2.5 py-1 rounded-lg text-[11px] font-black bg-slate-800 text-slate-300 shrink-0">0</span>
                            </div>

                            <div class="relative h-48 w-full">
                                <canvas id="komboSingleChart"></canvas>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-slate-800 text-xs">
                                <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800">
                                    <span class="block text-[11px] text-slate-300">MASUK / LUNAS</span>
                                    <span id="singleKomboCountText" class="text-fuchsia-300 font-black">0 / 0 Unit</span>
                                </div>
                                <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800">
                                    <span class="block text-[11px] text-slate-300">OMZET KOMBO</span>
                                    <span id="singleKomboRevText" class="text-emerald-300 font-black">Rp 0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ROW 3: GRAFIK BOOKING VS LUNAS + GRAFIK JAM SIBUK -->
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 sm:gap-6">
                    <div class="xl:col-span-6 bg-slate-900/90 border border-slate-800 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                        <div>
                            <span class="text-[11px] font-black text-indigo-300 uppercase tracking-wider">GRAFIK 03 • PENYELESAIAN PEMBAYARAN</span>
                            <h3 class="text-base sm:text-lg font-black text-white mt-0.5">Perbandingan Unit Masuk vs Unit Lunas</h3>
                            <p class="text-xs text-slate-300 mt-0.5">Memantau unit yang sudah terdaftar dibandingkan yang sudah lunas dibayar.</p>
                        </div>

                        <div class="relative h-56 w-full">
                            <canvas id="bookingVsPaidChart"></canvas>
                        </div>

                        <div class="grid grid-cols-3 gap-2.5 pt-2 border-t border-slate-800 text-xs">
                            <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-1">
                                <span class="text-cyan-300 font-black">CUCI</span>
                                <span id="convCuciText" class="text-white font-black">0 / 0 (0%)</span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-1">
                                <span class="text-amber-300 font-black">SERVIS</span>
                                <span id="convServisText" class="text-white font-black">0 / 0 (0%)</span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-1">
                                <span class="text-fuchsia-300 font-black">KOMBO</span>
                                <span id="convKomboText" class="text-white font-black">0 / 0 (0%)</span>
                            </div>
                        </div>
                    </div>

                    <div class="xl:col-span-6 bg-slate-900/90 border border-slate-800 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <span class="text-[11px] font-black text-sky-300 uppercase tracking-wider">GRAFIK 04 • DISTRIBUSI JAM KEDATANGAN</span>
                                <h3 class="text-base sm:text-lg font-black text-white mt-0.5">Jam Sibuk Bengkel (Padat vs Lengang)</h3>
                                <p class="text-xs text-slate-300 mt-0.5">Membantu kasir dan mekanik mengantisipasi jam antrean tertinggi.</p>
                            </div>
                            <span id="peakSessionBadge" class="px-3 py-1 rounded-xl bg-sky-500/15 border border-sky-400/40 text-[11px] font-black text-sky-200 uppercase shrink-0">
                                TERPADAT: -
                            </span>
                        </div>

                        <div class="relative h-56 w-full">
                            <canvas id="peakSessionChart"></canvas>
                        </div>

                        <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800 text-xs text-slate-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-1">
                            <span>Saran Saat Jam Lengang:</span>
                            <span class="text-cyan-300 font-bold">Tawarkan paket Cuci Cepat atau Pemeriksaan Gratis</span>
                        </div>
                    </div>
                </div>

                <!-- ROW 4: EVALUASI & PANDUAN SINGKAT -->
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 sm:gap-6">
                    <div class="xl:col-span-7 bg-slate-900/90 border border-slate-800 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                        <div>
                            <span class="text-[11px] font-black text-amber-300 uppercase tracking-wider">EVALUASI OTOMATIS</span>
                            <h3 class="text-base sm:text-lg font-black text-white mt-0.5">Ringkasan Evaluasi Operasional</h3>
                            <p class="text-xs text-slate-300 mt-0.5">Rangkuman otomatis berdasarkan data transaksi harian bengkel.</p>
                        </div>

                        <div id="workshopInsightsContainer" class="grid grid-cols-1 md:grid-cols-3 gap-3"></div>

                        <div class="p-3.5 rounded-xl bg-cyan-950/40 border border-cyan-500/30 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                            <p class="text-xs text-cyan-100 leading-relaxed">
                                <strong>Tips Kasir:</strong> Jika paket <em>Kombo</em> masih sedikit, tawarkan paket <strong>Servis + Cuci</strong> saat pelanggan melakukan check-in untuk meningkatkan nilai transaksi.
                            </p>
                            <a href="{{ url('/kasir/walk-in') }}" class="w-full sm:w-auto text-center px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-black uppercase shrink-0 transition-all">
                                + Input Unit
                            </a>
                        </div>
                    </div>

                    <div class="xl:col-span-5 bg-slate-900/90 border border-slate-800 rounded-2xl p-4 sm:p-5 space-y-3">
                        <div>
                            <span class="text-[11px] font-black text-emerald-300 uppercase tracking-wider">PANDUAN MEMBACA GRAFIK</span>
                            <h3 class="text-base font-black text-white mt-0.5">Keterangan Indikator Bengkel</h3>
                        </div>

                        <div class="space-y-2.5 text-xs text-slate-200 leading-relaxed">
                            <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800">
                                <strong class="text-amber-300">1. Garis Rata-Rata:</strong> Jika garis hijau omzet hari ini berada di atas garis kuning putus-putus, pemasukan bengkel melampaui rata-rata harian.
                            </div>
                            <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800">
                                <strong class="text-sky-300">2. Rata-Rata Transaksi / Unit:</strong> Nilai rupiah rata-rata dari setiap kendaraan yang lunas. Paket Kombo dan penggantian sparepart menaikkan angka ini.
                            </div>
                            <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800">
                                <strong class="text-purple-300">3. Jumlah Unit vs Nilai Rupiah:</strong> Layanan Cuci biasanya unggul di jumlah unit, sedangkan Servis dan Kombo unggul di besar pemasukan rupiah.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL PANDUAN LENGKAP DASHBOARD KASIR        -->
<!-- ========================================== -->
<div id="dashboardTutorialModal" onclick="if(event.target === this) closeDashTutorial()" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#050B14]/90 backdrop-blur-md p-4 transition-all duration-300">
    <div class="bg-[#0A0F1C] rounded-2xl max-w-3xl w-full overflow-hidden shadow-[0_0_50px_rgba(6,182,212,0.15)] border border-slate-800 animate-[scaleIn_0.2s_ease-out] relative">
        <div class="p-5 sm:p-6 border-b border-slate-800 flex items-center justify-between gap-3 bg-slate-900/60">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-cyan-500/20 border border-cyan-500/50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div>
                    <span class="text-[11px] font-black text-cyan-400 uppercase tracking-wider block">PANDUAN OPERASIONAL</span>
                    <h3 class="text-base font-black text-white">Cara Menggunakan Dashboard Kasir</h3>
                </div>
            </div>
            <button type="button" onclick="closeDashTutorial()" class="w-9 h-9 rounded-xl bg-slate-800 border border-slate-700 text-slate-300 hover:text-white flex items-center justify-center cursor-pointer shrink-0">✕</button>
        </div>

        <div class="p-5 sm:p-6 max-h-[65vh] overflow-y-auto space-y-4">
            <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-4 sm:p-5">
                <div class="flex items-start gap-3.5">
                    <div class="w-8 h-8 rounded-lg bg-slate-800 text-cyan-300 flex items-center justify-center font-black text-sm shrink-0 border border-slate-700">1</div>
                    <div>
                        <h4 class="text-sm font-black text-white">Kuota Slot & Jam Operasional Otomatis</h4>
                        <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">
                            Panel atas menampilkan sisa <strong>Slot Servis</strong>, <strong>Slot Kombo</strong>, dan <strong>Slot Cuci (Tanpa Batas)</strong> yang terhubung langsung dengan pengaturan kuota harian SuperAdmin.
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-4 sm:p-5">
                <div class="flex items-start gap-3.5">
                    <div class="w-8 h-8 rounded-lg bg-slate-800 text-amber-300 flex items-center justify-center font-black text-sm shrink-0 border border-slate-700">2</div>
                    <div>
                        <h4 class="text-sm font-black text-white">Filter Cepat Status Kendaraan</h4>
                        <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">
                            Klik salah satu dari 4 kotak status (<strong>Dikerjakan</strong>, <strong>Menunggu / Part</strong>, <strong>Siap Bayar / Lunas</strong>, atau <strong>S.O.S / Batal</strong>) untuk menyaring daftar kendaraan di bawahnya secara otomatis, atau tekan <kbd class="px-2 py-0.5 bg-slate-800 rounded text-cyan-300">Alt + W</kbd> untuk mendaftarkan Walk-In baru.
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-4 sm:p-5">
                <div class="flex items-start gap-3.5">
                    <div class="w-8 h-8 rounded-lg bg-slate-800 text-emerald-300 flex items-center justify-center font-black text-sm shrink-0 border border-slate-700">3</div>
                    <div>
                        <h4 class="text-sm font-black text-white">Grafik & Analitik Bengkel</h4>
                        <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">
                            Klik tombol <strong>"Buka Grafik & Analitik Bengkel"</strong> di bagian bawah jika Anda ingin melihat tren omzet 7–30 hari terakhir maupun jam kedatangan terpadat.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="p-4 sm:p-5 border-t border-slate-800 bg-[#0A0F1C] flex justify-end">
            <button type="button" onclick="closeDashTutorial()" class="w-full sm:w-auto px-7 py-3 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-black uppercase tracking-wider cursor-pointer transition-all">
                MENGERTI, TUTUP PANDUAN
            </button>
        </div>
    </div>
</div>

<!-- CHART.JS CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

@php
    $marketPayload = $marketAnalytics ?? [
        'days' => [],
        'today' => [],
        'yesterday' => [],
        'pipeline_units' => 0,
        'pipeline_value' => 0,
    ];
    $initialQuotaPayload = $quotaSummary ?? [];
    $initialWorkshopPayload = $workshopStatus ?? [];
@endphp

<script>
    let marketData = @json($marketPayload);
    let liveQuotaData = @json($initialQuotaPayload);
    let liveWorkshopData = @json($initialWorkshopPayload);
    let activeRangeDays = 7;
    let isMarketDrawerOpen = false;

    let serviceChartInstance = null;
    let revenueChartInstance = null;
    let cuciSingleChartInstance = null;
    let servisSingleChartInstance = null;
    let komboSingleChartInstance = null;
    let bookingPaidChartInstance = null;
    let peakSessionChartInstance = null;

    function updateQuotaAndStatusUI(quota, ws, quest) {
        if (quota) {
            liveQuotaData = quota;
            const sUsed = Number(quota.servis_used || 0);
            const sMax  = Number(quota.servis_max || 0);
            const sRem  = Number(quota.servis_rem || 0);
            const sPct  = Number(quota.servis_pct || 0);

            const kUsed = Number(quota.kombo_used || 0);
            const kMax  = Number(quota.kombo_max || 0);
            const kRem  = Number(quota.kombo_rem || 0);
            const kPct  = Number(quota.kombo_pct || 0);

            const cUsed = Number(quota.cuci_used || 0);

            const sCircle = document.getElementById('ringServisCircle');
            const kCircle = document.getElementById('ringKomboCircle');
            if (sCircle) sCircle.setAttribute('stroke-dashoffset', String(213 - (213 * Math.min(100, sPct) / 100)));
            if (kCircle) kCircle.setAttribute('stroke-dashoffset', String(213 - (213 * Math.min(100, kPct) / 100)));

            const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
            setTxt('ringServisPct', sPct + '%');
            setTxt('servisUsedText', sUsed);
            setTxt('servisMaxText', sMax);
            const sRemEl = document.getElementById('servisRemText');
            if (sRemEl) {
                sRemEl.textContent = sRem > 0 ? `Sisa ${sRem} slot` : 'Kuota Penuh';
                sRemEl.className = `text-[11px] font-bold ${sRem > 0 ? 'text-cyan-200' : 'text-rose-300'}`;
            }

            setTxt('ringKomboPct', kPct + '%');
            setTxt('komboUsedText', kUsed);
            setTxt('komboMaxText', kMax);
            const kRemEl = document.getElementById('komboRemText');
            if (kRemEl) {
                kRemEl.textContent = kRem > 0 ? `Sisa ${kRem} slot` : 'Kuota Penuh';
                kRemEl.className = `text-[11px] font-bold ${kRem > 0 ? 'text-fuchsia-200' : 'text-rose-300'}`;
            }

            setTxt('cuciUsedText', cUsed);

            const noteBanner = document.getElementById('liveQuotaNoteBanner');
            if (noteBanner) {
                if (quota.catatan) {
                    noteBanner.textContent = 'Catatan Jadwal: ' + quota.catatan;
                    noteBanner.classList.remove('hidden');
                } else {
                    noteBanner.classList.add('hidden');
                }
            }
        }

        if (ws) {
            liveWorkshopData = ws;
            const dateOpen = quota ? Boolean(quota.is_open) : true;
            const isOpen   = Boolean(ws.is_open) && dateOpen;
            const label    = !dateOpen ? 'LIBUR / TUTUP TANGGAL' : (ws.status_label || (isOpen ? 'BENGKEL BUKA' : 'BENGKEL TUTUP'));

            const badge = document.getElementById('liveWorkshopBadge');
            const dot   = document.getElementById('liveWorkshopDot');
            const txt   = document.getElementById('liveWorkshopText');
            const hrs   = document.getElementById('liveWorkshopHours');

            if (badge) {
                badge.className = `inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider ${isOpen ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/40' : 'bg-rose-500/15 text-rose-300 border border-rose-500/40'}`;
            }
            if (dot) {
                dot.className = `w-2 h-2 rounded-full ${isOpen ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400'}`;
            }
            if (txt) txt.textContent = label;
            if (hrs && ws.jadwal_text) {
                hrs.textContent = `${ws.jadwal_text} • Batas Masuk ${ws.last_entry_time || '16:30'}`;
            }

            const sideText = document.getElementById('shopStatusText');
            const sideInd  = document.getElementById('shopStatusIndicator');
            if (sideText) {
                sideText.innerText = isOpen ? 'BUKA' : 'TUTUP';
                sideText.className = isOpen ? 'text-xs font-black text-emerald-400' : 'text-xs font-black text-red-400';
            }
            if (sideInd) {
                sideInd.className = isOpen
                    ? 'w-2.5 h-2.5 rounded-full bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.8)] animate-pulse'
                    : 'w-2.5 h-2.5 rounded-full bg-red-500 shadow-[0_0_8px_rgba(239,68,68,0.8)] animate-pulse';
            }
        }

        if (quest) {
            const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
            setTxt('questInProgressCount', quest.in_progress ?? 0);
            setTxt('questHoldCount', quest.hold_queue ?? 0);
            setTxt('questReadyCount', quest.ready_to_pay ?? 0);
            setTxt('questSosCount', quest.sos ?? 0);
            setTxt('tabAllCount', quest.semua ?? 0);

            const totalAll = Number(quest.semua || 0);
            const activeQuotaCap = Number((quota?.servis_max || liveQuotaData?.servis_max || 0)) + Number((quota?.kombo_max || liveQuotaData?.kombo_max || 0));
            const targetHarian = activeQuotaCap > 0 ? activeQuotaCap : 20;
            const pct = totalAll > 0 ? Math.min(100, Math.round((totalAll / targetHarian) * 100)) : 0;

            setTxt('xpCurrentCount', totalAll);
            setTxt('xpTargetLabel', `/ ${targetHarian} Unit (${pct}%)`);
            const xpBar = document.getElementById('xpProgressBar');
            if (xpBar) xpBar.style.width = pct + '%';
        }
    }

    function toggleMarketDrawer() {
        playClickSound();
        const drawer  = document.getElementById('marketTelemetryDrawer');
        const btnText = document.getElementById('toggleMarketBtnText');
        const chevron = document.getElementById('toggleMarketChevron');
        const btn     = document.getElementById('toggleMarketBtn');

        isMarketDrawerOpen = !isMarketDrawerOpen;

        if (isMarketDrawerOpen) {
            drawer.classList.remove('hidden');
            btnText.textContent = 'TUTUP PANEL GRAFIK';
            chevron.classList.add('rotate-180');
            btn.className = 'w-full lg:w-auto px-5 py-3 rounded-2xl bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-cyan-500/40 text-xs font-black uppercase tracking-wider flex items-center justify-center gap-2.5 cursor-pointer transition-all shrink-0';

            renderAllMarketCharts();
            setTimeout(() => {
                drawer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }, 60);
        } else {
            drawer.classList.add('hidden');
            btnText.textContent = 'BUKA GRAFIK & ANALITIK BENGKEL';
            chevron.classList.remove('rotate-180');
            btn.className = 'w-full lg:w-auto px-5 py-3 rounded-2xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-black uppercase tracking-wider flex items-center justify-center gap-2.5 cursor-pointer shadow-[0_0_20px_rgba(6,182,212,0.3)] transition-all shrink-0';
        }
    }

    function formatRupiah(amount) {
        const num = Math.round(Number(amount || 0));
        return 'Rp ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function formatCompactRupiah(amount) {
        const num = Number(amount || 0);
        if (num >= 1000000) return 'Rp ' + (num / 1000000).toFixed(1).replace('.0', '') + ' jt';
        if (num >= 1000) return 'Rp ' + Math.round(num / 1000) + ' rb';
        return 'Rp ' + num;
    }

    function applyDeltaBadge(el, diff, suffix = '') {
        if (!el) return;
        if (diff > 0) {
            el.textContent = '▲ +' + diff + suffix;
            el.className = 'px-2.5 py-1 rounded-lg text-[11px] font-black bg-emerald-500/20 text-emerald-200 border border-emerald-500/30';
        } else if (diff < 0) {
            el.textContent = '▼ ' + diff + suffix;
            el.className = 'px-2.5 py-1 rounded-lg text-[11px] font-black bg-rose-500/20 text-rose-200 border border-rose-500/30';
        } else {
            el.textContent = '• 0' + suffix;
            el.className = 'px-2.5 py-1 rounded-lg text-[11px] font-black bg-slate-800 text-slate-300 border border-slate-700';
        }
    }

    function setMarketRange(days, btnEl) {
        playClickSound();
        activeRangeDays = days;
        document.querySelectorAll('.market-range-btn').forEach(btn => {
            btn.className = 'market-range-btn px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-bold uppercase tracking-wider cursor-pointer transition-all';
        });
        if (btnEl) {
            btnEl.className = 'market-range-btn px-3.5 py-1.5 rounded-xl bg-cyan-500 text-slate-950 text-xs font-black uppercase tracking-wider cursor-pointer transition-all';
        }
        renderAllMarketCharts();
    }

    let isFetchingMarket = false;
    async function refreshMarketData(manual = false) {
        if (isFetchingMarket) return;
        isFetchingMarket = true;
        if (manual) playClickSound();
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('market_feed', '1');
            const res = await fetch(url.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const payload = await res.json();
            if (payload) {
                if (payload.quota || payload.workshop_status || payload.quest) {
                    updateQuotaAndStatusUI(payload.quota, payload.workshop_status, payload.quest);
                }
                if (payload.market) {
                    marketData = payload.market;
                    const syncEl = document.getElementById('marketLastSyncText');
                    if (syncEl && payload.updated_at) {
                        syncEl.textContent = 'DIPERBARUI: ' + payload.updated_at + ' WIB';
                    }
                    updateMiniSummaryBar();
                    if (isMarketDrawerOpen) {
                        renderAllMarketCharts();
                    }
                }
            }
        } catch (e) {
        } finally {
            isFetchingMarket = false;
        }
    }

    function updateMiniSummaryBar() {
        const allDays = Array.isArray(marketData.days) ? marketData.days : [];
        const today = marketData.today || (allDays.length ? allDays[allDays.length - 1] : {});

        const cuciToday   = Number(today.cuci_booked || 0);
        const servisToday = Number(today.servis_booked || 0);
        const komboToday  = Number(today.kombo_booked || 0);
        const revToday    = Number(today.revenue || 0);

        const miniCuci   = document.getElementById('miniCuciCount');
        const miniServis = document.getElementById('miniServisCount');
        const miniKombo  = document.getElementById('miniKomboCount');
        const miniOmzet  = document.getElementById('miniOmzetCount');

        if (miniCuci) miniCuci.textContent = cuciToday;
        if (miniServis) miniServis.textContent = servisToday;
        if (miniKombo) miniKombo.textContent = komboToday;
        if (miniOmzet) miniOmzet.textContent = formatRupiah(revToday);
    }

    function upsertSingleServiceChart(canvasId, existingChart, labels, bookedData, paidData, strokeColor, fillColor) {
        const canvasEl = document.getElementById(canvasId);
        if (!canvasEl || typeof Chart === 'undefined') return existingChart;

        if (existingChart) {
            existingChart.data.labels = labels;
            existingChart.data.datasets[0].data = bookedData;
            existingChart.data.datasets[1].data = paidData;
            existingChart.update('none');
            return existingChart;
        }

        return new Chart(canvasEl.getContext('2d'), {
            type: 'line',
            data: {
                labels,
                datasets: [
                    {
                        label: 'Unit Masuk',
                        data: bookedData,
                        borderColor: strokeColor,
                        backgroundColor: fillColor,
                        borderWidth: 2.5,
                        tension: 0.22,
                        fill: true,
                        pointRadius: 3.5,
                        pointHoverRadius: 6,
                        pointBackgroundColor: strokeColor
                    },
                    {
                        label: 'Unit Lunas',
                        data: paidData,
                        borderColor: '#34d399',
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        borderDash: [4, 4],
                        tension: 0.22,
                        fill: false,
                        pointRadius: 2.5,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#34d399'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        display: true,
                        labels: { color: '#cbd5e1', boxWidth: 12, font: { weight: 'bold', size: 11 } }
                    },
                    tooltip: {
                        backgroundColor: '#020617',
                        borderColor: '#334155',
                        borderWidth: 1,
                        titleColor: '#f8fafc',
                        bodyColor: '#e2e8f0',
                        callbacks: {
                            label: ctx => ` ${ctx.dataset.label}: ${ctx.parsed.y} Unit`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(148, 163, 184, 0.08)' },
                        ticks: { color: '#cbd5e1', font: { size: 11 } }
                    },
                    y: {
                        min: 0,
                        beginAtZero: true,
                        grid: { color: 'rgba(148, 163, 184, 0.08)' },
                        ticks: {
                            precision: 0,
                            color: '#cbd5e1',
                            font: { size: 11 },
                            callback: v => v + ' u'
                        }
                    }
                }
            }
        });
    }

    function renderAllMarketCharts() {
        updateMiniSummaryBar();

        const allDays = Array.isArray(marketData.days) ? marketData.days : [];
        if (allDays.length === 0) return;

        const sliceDays = allDays.slice(-activeRangeDays);
        const today     = marketData.today || allDays[allDays.length - 1];
        const yesterday = marketData.yesterday || (allDays.length >= 2 ? allDays[allDays.length - 2] : today);

        const cuciToday   = Number(today.cuci_booked || 0);
        const servisToday = Number(today.servis_booked || 0);
        const komboToday  = Number(today.kombo_booked || 0);

        const cuciDiff   = cuciToday - Number(yesterday.cuci_booked || 0);
        const servisDiff = servisToday - Number(yesterday.servis_booked || 0);
        const komboDiff  = komboToday - Number(yesterday.kombo_booked || 0);

        document.getElementById('tickerCuciVal').textContent   = cuciToday;
        document.getElementById('tickerServisVal').textContent = servisToday;
        document.getElementById('tickerKomboVal').textContent  = komboToday;

        applyDeltaBadge(document.getElementById('tickerCuciDelta'), cuciDiff);
        applyDeltaBadge(document.getElementById('tickerServisDelta'), servisDiff);
        applyDeltaBadge(document.getElementById('tickerKomboDelta'), komboDiff);

        applyDeltaBadge(document.getElementById('cardCuciDelta'), cuciDiff, ' hr ini');
        applyDeltaBadge(document.getElementById('cardServisDelta'), servisDiff, ' hr ini');
        applyDeltaBadge(document.getElementById('cardKomboDelta'), komboDiff, ' hr ini');

        const revToday = Number(today.revenue || 0);
        const revYest  = Number(yesterday.revenue || 0);
        document.getElementById('tickerRevenueVal').textContent = formatRupiah(revToday);

        let revPct = 0;
        if (revYest > 0) {
            revPct = Math.round(((revToday - revYest) / revYest) * 100);
        } else if (revToday > 0) {
            revPct = 100;
        }
        applyDeltaBadge(document.getElementById('tickerRevenueDelta'), revPct, '%');

        const todayBooked = Number(today.total_booked || 0);
        const todayPaid   = Number(today.total_paid || 0);
        const todayRatio  = todayBooked > 0 ? Math.round((todayPaid / todayBooked) * 100) : 0;
        document.getElementById('tickerPaidRatioVal').textContent = todayPaid + '/' + todayBooked + ' (' + todayRatio + '%)';

        let sumCuciBooked = 0, sumServisBooked = 0, sumKomboBooked = 0;
        let sumCuciPaid = 0, sumServisPaid = 0, sumKomboPaid = 0;
        let sumRevCuci = 0, sumRevServis = 0, sumRevKombo = 0;
        let sumRevenue = 0, peakRevenue = 0, peakDateLabel = '-';

        const sessionTotals = { '08-10': 0, '10-12': 0, '12-14': 0, '14-16': 0, '16-18': 0 };

        const labels           = [];
        const cuciSeries       = [];
        const servisSeries     = [];
        const komboSeries      = [];
        const cuciPaidSeries   = [];
        const servisPaidSeries = [];
        const komboPaidSeries  = [];
        const revSeries        = [];
        const movingAvgSeries  = [];

        sliceDays.forEach((d, idx) => {
            labels.push(d.label);
            const cb = Number(d.cuci_booked || 0);
            const sb = Number(d.servis_booked || 0);
            const kb = Number(d.kombo_booked || 0);

            const cp = Number(d.cuci_paid || 0);
            const sp = Number(d.servis_paid || 0);
            const kp = Number(d.kombo_paid || 0);

            const rv = Number(d.revenue || 0);

            cuciSeries.push(cb);
            servisSeries.push(sb);
            komboSeries.push(kb);

            cuciPaidSeries.push(cp);
            servisPaidSeries.push(sp);
            komboPaidSeries.push(kp);

            revSeries.push(rv);

            const subSlice = revSeries.slice(0, idx + 1);
            const runningAvg = Math.round(subSlice.reduce((a, b) => a + b, 0) / subSlice.length);
            movingAvgSeries.push(runningAvg);

            if (d.sessions) {
                Object.keys(sessionTotals).forEach(slot => {
                    sessionTotals[slot] += Number(d.sessions[slot] || 0);
                });
            }

            sumCuciBooked   += cb;
            sumServisBooked += sb;
            sumKomboBooked  += kb;

            sumCuciPaid   += cp;
            sumServisPaid += sp;
            sumKomboPaid  += kp;

            sumRevCuci   += Number(d.revenue_cuci || 0);
            sumRevServis += Number(d.revenue_servis || 0);
            sumRevKombo  += Number(d.revenue_kombo || 0);

            sumRevenue += rv;
            if (rv >= peakRevenue) {
                peakRevenue = rv;
                peakDateLabel = d.label;
            }
        });

        const avgRevenue = sliceDays.length > 0 ? Math.round(sumRevenue / sliceDays.length) : 0;
        const totalPaidAll = sumCuciPaid + sumServisPaid + sumKomboPaid;

        const avgTicketSize = totalPaidAll > 0 ? Math.round(sumRevenue / totalPaidAll) : 0;
        document.getElementById('avgTicketSizeVal').textContent = formatRupiah(avgTicketSize);

        const shareCuci   = sumRevenue > 0 ? Math.round((sumRevCuci / sumRevenue) * 100) : 0;
        const shareServis = sumRevenue > 0 ? Math.round((sumRevServis / sumRevenue) * 100) : 0;
        const shareKombo  = sumRevenue > 0 ? Math.max(0, 100 - shareCuci - shareServis) : 0;
        document.getElementById('valueShareText').textContent = sumRevenue > 0
            ? `Cuci ${shareCuci}% • Servis ${shareServis}% • Kombo ${shareKombo}%`
            : 'Cuci 0% • Servis 0% • Kombo 0%';

        const pipeUnits = Number(marketData.pipeline_units || 0);
        const pipeVal   = Number(marketData.pipeline_value || 0);
        document.getElementById('pipelineValueVal').innerHTML = `${formatRupiah(pipeVal)} <span class="text-xs font-bold text-slate-300">(${pipeUnits} unit)</span>`;

        document.getElementById('periodTotalCuci').textContent   = sumCuciBooked + ' Unit';
        document.getElementById('periodTotalServis').textContent = sumServisBooked + ' Unit';
        document.getElementById('periodTotalKombo').textContent  = sumKomboBooked + ' Unit';

        document.getElementById('singleCuciCountText').textContent   = `${sumCuciBooked} / ${sumCuciPaid} Unit`;
        document.getElementById('singleCuciRevText').textContent     = formatRupiah(sumRevCuci);

        document.getElementById('singleServisCountText').textContent = `${sumServisBooked} / ${sumServisPaid} Unit`;
        document.getElementById('singleServisRevText').textContent   = formatRupiah(sumRevServis);

        document.getElementById('singleKomboCountText').textContent  = `${sumKomboBooked} / ${sumKomboPaid} Unit`;
        document.getElementById('singleKomboRevText').textContent    = formatRupiah(sumRevKombo);

        document.getElementById('periodTotalRevenue').textContent = formatRupiah(sumRevenue);
        document.getElementById('periodAvgRevenue').textContent   = formatRupiah(avgRevenue);
        document.getElementById('periodPeakRevenue').textContent  = formatCompactRupiah(peakRevenue) + ' (' + peakDateLabel + ')';

        const ranking = [
            { name: 'CUCI KENDARAAN', short: 'CUCI', count: sumCuciBooked, paid: sumCuciPaid },
            { name: 'SERVIS MESIN', short: 'SERVIS', count: sumServisBooked, paid: sumServisPaid },
            { name: 'PAKET KOMBO', short: 'KOMBO', count: sumKomboBooked, paid: sumKomboPaid }
        ].sort((a, b) => b.count - a.count);

        const topService = ranking[0];
        const lowService = ranking[ranking.length - 1];

        document.getElementById('tickerFavoriteBadge').textContent = topService.count > 0 ? ('★ TOP: ' + topService.short) : 'TOP: BELUM ADA';
        document.getElementById('favoriteServicePill').textContent = topService.count > 0
            ? ('★ TERLARIS (' + activeRangeDays + 'H): ' + topService.name + ' (' + topService.count + ' UNIT)')
            : '★ TERLARIS: MENUNGGU DATA';

        const revTrendEl = document.getElementById('revenueTrendBadge');
        const marketStatusPill = document.getElementById('marketTrendStatusPill');
        if (revToday >= avgRevenue && revToday > 0) {
            revTrendEl.textContent = '▲ DI ATAS RATA-RATA';
            revTrendEl.className = 'px-3 py-1 rounded-xl bg-emerald-500/15 border border-emerald-400/40 text-[11px] font-black text-emerald-200 uppercase shrink-0';
            if (marketStatusPill) {
                marketStatusPill.textContent = 'STATUS TREN: ▲ NAIK (DI ATAS RATA-RATA)';
                marketStatusPill.className = 'px-3 py-1 rounded-lg bg-emerald-500/15 text-emerald-200 border border-emerald-500/30 font-black uppercase';
            }
        } else {
            revTrendEl.textContent = '• KEJAR RATA-RATA HARIAN';
            revTrendEl.className = 'px-3 py-1 rounded-xl bg-amber-500/15 border border-amber-400/40 text-[11px] font-black text-amber-200 uppercase shrink-0';
            if (marketStatusPill) {
                marketStatusPill.textContent = 'STATUS TREN: • STABIL / DORONG TARGET';
                marketStatusPill.className = 'px-3 py-1 rounded-lg bg-amber-500/15 text-amber-200 border border-amber-500/30 font-black uppercase';
            }
        }

        const pctCuci   = sumCuciBooked > 0 ? Math.round((sumCuciPaid / sumCuciBooked) * 100) : 0;
        const pctServis = sumServisBooked > 0 ? Math.round((sumServisPaid / sumServisBooked) * 100) : 0;
        const pctKombo  = sumKomboBooked > 0 ? Math.round((sumKomboPaid / sumKomboBooked) * 100) : 0;

        document.getElementById('convCuciText').textContent   = `${sumCuciPaid}/${sumCuciBooked} (${pctCuci}%)`;
        document.getElementById('convServisText').textContent = `${sumServisPaid}/${sumServisBooked} (${pctServis}%)`;
        document.getElementById('convKomboText').textContent  = `${sumKomboPaid}/${sumKomboBooked} (${pctKombo}%)`;

        const sessionLabels = ['08:00-10:00', '10:00-12:00', '12:00-14:00', '14:00-16:00', '16:00-18:00'];
        const sessionValues = [
            sessionTotals['08-10'],
            sessionTotals['10-12'],
            sessionTotals['12-14'],
            sessionTotals['14-16'],
            sessionTotals['16-18']
        ];
        const maxSessionVal = Math.max(...sessionValues);
        const peakIdx = sessionValues.indexOf(maxSessionVal);
        document.getElementById('peakSessionBadge').textContent = maxSessionVal > 0
            ? `TERPADAT: ${sessionLabels[peakIdx]} (${maxSessionVal} UNIT)`
            : 'TERPADAT: BELUM ADA DATA';

        renderWorkshopInsights({
            activeRangeDays,
            topService,
            lowService,
            totalBookedPeriod: sumCuciBooked + sumServisBooked + sumKomboBooked,
            totalPaidPeriod: totalPaidAll
        });

        if (!isMarketDrawerOpen || typeof Chart === 'undefined') return;

        // CHART 1: GABUNGAN 3 LAYANAN (IN-PLACE UPDATE)
        if (serviceChartInstance) {
            serviceChartInstance.data.labels = labels;
            serviceChartInstance.data.datasets[0].data = cuciSeries;
            serviceChartInstance.data.datasets[1].data = servisSeries;
            serviceChartInstance.data.datasets[2].data = komboSeries;
            serviceChartInstance.update('none');
        } else {
            const ctx1 = document.getElementById('serviceStockChart').getContext('2d');
            serviceChartInstance = new Chart(ctx1, {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        { label: 'Cuci', data: cuciSeries, borderColor: '#22d3ee', backgroundColor: 'rgba(34, 211, 238, 0.12)', borderWidth: 2.5, tension: 0.22, fill: true, pointRadius: 3.5, pointHoverRadius: 6, pointBackgroundColor: '#22d3ee' },
                        { label: 'Servis', data: servisSeries, borderColor: '#f59e0b', backgroundColor: 'rgba(245, 158, 11, 0.10)', borderWidth: 2.5, tension: 0.22, fill: true, pointRadius: 3.5, pointHoverRadius: 6, pointBackgroundColor: '#f59e0b' },
                        { label: 'Kombo', data: komboSeries, borderColor: '#e879f9', backgroundColor: 'rgba(232, 121, 249, 0.10)', borderWidth: 2.5, tension: 0.22, fill: true, pointRadius: 3.5, pointHoverRadius: 6, pointBackgroundColor: '#e879f9' }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { labels: { color: '#e2e8f0', font: { weight: 'bold', size: 11 } } },
                        tooltip: {
                            backgroundColor: '#020617',
                            borderColor: '#334155',
                            borderWidth: 1,
                            callbacks: { label: ctx => ` ${ctx.dataset.label}: ${ctx.parsed.y} Unit` }
                        }
                    },
                    scales: {
                        x: { grid: { color: 'rgba(148, 163, 184, 0.08)' }, ticks: { color: '#cbd5e1', font: { size: 11 } } },
                        y: { min: 0, beginAtZero: true, grid: { color: 'rgba(148, 163, 184, 0.08)' }, ticks: { precision: 0, color: '#cbd5e1', font: { size: 11 }, callback: v => v + ' unit' } }
                    }
                }
            });
        }

        // CHART 2: OMZET HARIAN + MOVING AVERAGE (IN-PLACE UPDATE)
        if (revenueChartInstance) {
            revenueChartInstance.data.labels = labels;
            revenueChartInstance.data.datasets[0].data = revSeries;
            revenueChartInstance.data.datasets[1].data = movingAvgSeries;
            revenueChartInstance.update('none');
        } else {
            const ctx2 = document.getElementById('revenueStockChart').getContext('2d');
            revenueChartInstance = new Chart(ctx2, {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        { label: 'Omzet Harian (Rp)', data: revSeries, borderColor: '#34d399', backgroundColor: 'rgba(52, 211, 153, 0.16)', borderWidth: 3, tension: 0.22, fill: true, pointRadius: 4, pointHoverRadius: 7, pointBackgroundColor: '#10b981', pointBorderColor: '#ecfdf5', pointBorderWidth: 1.5 },
                        { label: 'Garis Rata-Rata', data: movingAvgSeries, borderColor: '#fbbf24', backgroundColor: 'transparent', borderWidth: 2, borderDash: [6, 4], tension: 0.25, fill: false, pointRadius: 0, pointHoverRadius: 5 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { labels: { color: '#e2e8f0', font: { weight: 'bold', size: 11 } } },
                        tooltip: {
                            backgroundColor: '#020617',
                            borderColor: '#059669',
                            borderWidth: 1,
                            callbacks: { label: ctx => ` ${ctx.dataset.label}: ` + formatRupiah(ctx.parsed.y) }
                        }
                    },
                    scales: {
                        x: { grid: { color: 'rgba(148, 163, 184, 0.08)' }, ticks: { color: '#cbd5e1', font: { size: 11 } } },
                        y: { min: 0, beginAtZero: true, grid: { color: 'rgba(148, 163, 184, 0.08)' }, ticks: { color: '#cbd5e1', font: { size: 11 }, callback: v => formatCompactRupiah(v) } }
                    }
                }
            });
        }

        // CHART 3-5: GRAFIK INDIVIDU (IN-PLACE UPDATE)
        cuciSingleChartInstance = upsertSingleServiceChart('cuciSingleChart', cuciSingleChartInstance, labels, cuciSeries, cuciPaidSeries, '#22d3ee', 'rgba(34, 211, 238, 0.15)');
        servisSingleChartInstance = upsertSingleServiceChart('servisSingleChart', servisSingleChartInstance, labels, servisSeries, servisPaidSeries, '#f59e0b', 'rgba(245, 158, 11, 0.15)');
        komboSingleChartInstance = upsertSingleServiceChart('komboSingleChart', komboSingleChartInstance, labels, komboSeries, komboPaidSeries, '#e879f9', 'rgba(232, 121, 249, 0.15)');

        // CHART 6: BOOKING VS LUNAS (IN-PLACE UPDATE)
        if (bookingPaidChartInstance) {
            bookingPaidChartInstance.data.datasets[0].data = [sumCuciBooked, sumServisBooked, sumKomboBooked];
            bookingPaidChartInstance.data.datasets[1].data = [sumCuciPaid, sumServisPaid, sumKomboPaid];
            bookingPaidChartInstance.update('none');
        } else {
            const ctx3 = document.getElementById('bookingVsPaidChart').getContext('2d');
            bookingPaidChartInstance = new Chart(ctx3, {
                type: 'bar',
                data: {
                    labels: ['Cuci Kendaraan', 'Servis Mesin', 'Paket Kombo'],
                    datasets: [
                        { label: 'Unit Masuk', data: [sumCuciBooked, sumServisBooked, sumKomboBooked], backgroundColor: 'rgba(56, 189, 248, 0.75)', borderColor: '#38bdf8', borderWidth: 1.5, borderRadius: 8 },
                        { label: 'Sudah Lunas', data: [sumCuciPaid, sumServisPaid, sumKomboPaid], backgroundColor: 'rgba(16, 185, 129, 0.85)', borderColor: '#10b981', borderWidth: 1.5, borderRadius: 8 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: '#e2e8f0', font: { weight: 'bold', size: 11 } } },
                        tooltip: { backgroundColor: '#020617', borderColor: '#334155', borderWidth: 1, callbacks: { label: ctx => ` ${ctx.dataset.label}: ${ctx.parsed.y} Unit` } }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: '#f8fafc', font: { weight: 'bold', size: 11 } } },
                        y: { min: 0, beginAtZero: true, grid: { color: 'rgba(148, 163, 184, 0.08)' }, ticks: { precision: 0, color: '#cbd5e1', font: { size: 11 }, callback: v => v + ' unit' } }
                    }
                }
            });
        }

        // CHART 7: JAM SIBUK (IN-PLACE UPDATE)
        const barColors = sessionValues.map(v => v === maxSessionVal && v > 0 ? 'rgba(245, 158, 11, 0.85)' : 'rgba(56, 189, 248, 0.55)');
        const barBorders = sessionValues.map(v => v === maxSessionVal && v > 0 ? '#f59e0b' : '#38bdf8');
        if (peakSessionChartInstance) {
            peakSessionChartInstance.data.datasets[0].data = sessionValues;
            peakSessionChartInstance.data.datasets[0].backgroundColor = barColors;
            peakSessionChartInstance.data.datasets[0].borderColor = barBorders;
            peakSessionChartInstance.update('none');
        } else {
            const ctx4 = document.getElementById('peakSessionChart').getContext('2d');
            peakSessionChartInstance = new Chart(ctx4, {
                type: 'bar',
                data: {
                    labels: sessionLabels,
                    datasets: [{ label: 'Kedatangan Unit', data: sessionValues, backgroundColor: barColors, borderColor: barBorders, borderWidth: 1.5, borderRadius: 8 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { backgroundColor: '#020617', borderColor: '#334155', borderWidth: 1, callbacks: { label: ctx => ` Total Kedatangan: ${ctx.parsed.y} Unit` } }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: '#e2e8f0', font: { size: 11 } } },
                        y: { min: 0, beginAtZero: true, grid: { color: 'rgba(148, 163, 184, 0.08)' }, ticks: { precision: 0, color: '#cbd5e1', font: { size: 11 }, callback: v => v + ' u' } }
                    }
                }
            });
        }
    }

    function renderWorkshopInsights(stats) {
        const container = document.getElementById('workshopInsightsContainer');
        if (!container) return;

        const unpaidGap = Math.max(0, stats.totalBookedPeriod - stats.totalPaidPeriod);

        const cards = [
            {
                badge: 'LAYANAN TERLARIS',
                badgeClass: 'text-amber-200 bg-amber-500/15 border-amber-400/30',
                title: stats.topService.count > 0
                    ? `${stats.topService.name} (${stats.topService.count} Unit)`
                    : 'Belum Ada Transaksi',
                desc: stats.topService.count > 0
                    ? `Layanan paling diminati dalam ${stats.activeRangeDays} hari terakhir. Pastikan stok dan area ${stats.topService.short} selalu siap.`
                    : 'Daftarkan transaksi walk-in atau booking untuk memantau layanan terlaris.'
            },
            {
                badge: 'PELUANG PENAWARAN',
                badgeClass: 'text-fuchsia-200 bg-fuchsia-500/15 border-fuchsia-400/30',
                title: `Tingkatkan ${stats.lowService.name}`,
                desc: `Permintaan ${stats.lowService.name} (${stats.lowService.count} unit) paling rendah. Tawarkan paket Kombo saat kendaraan masuk.`
            },
            {
                badge: 'STATUS PELUNASAN',
                badgeClass: unpaidGap > 0
                    ? 'text-cyan-200 bg-cyan-500/15 border-cyan-400/30'
                    : 'text-emerald-200 bg-emerald-500/15 border-emerald-400/30',
                title: unpaidGap > 0
                    ? `${unpaidGap} Unit Belum Lunas`
                    : '100% Unit Sudah Lunas',
                desc: unpaidGap > 0
                    ? `Dari ${stats.totalBookedPeriod} unit masuk, ${stats.totalPaidPeriod} sudah lunas. Pantau unit selesai agar segera diproses di kasir.`
                    : `Seluruh ${stats.totalPaidPeriod} unit dalam ${stats.activeRangeDays} hari terakhir telah selesai dibayar.`
            }
        ];

        container.innerHTML = cards.map(c => `
            <div class="p-3.5 rounded-xl bg-slate-950/90 border border-slate-800 space-y-1.5">
                <span class="inline-block px-2.5 py-0.5 rounded border text-[11px] font-black uppercase ${c.badgeClass}">
                    ${c.badge}
                </span>
                <p class="text-xs sm:text-sm font-black text-white pt-0.5">${c.title}</p>
                <p class="text-xs text-slate-300 leading-relaxed">${c.desc}</p>
            </div>
        `).join('');
    }

    function openDashTutorial() {
        playClickSound();
        const modal = document.getElementById('dashboardTutorialModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeDashTutorial() {
        playClickSound();
        const modal = document.getElementById('dashboardTutorialModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    let soundEnabled = localStorage.getItem('abg_sound_fx') !== 'off';
    function updateAudioBtnUI() {
        const txt = document.getElementById('audioToggleText');
        if (txt) txt.innerText = soundEnabled ? 'SUARA: ON' : 'SUARA: OFF';
    }
    updateAudioBtnUI();

    function toggleAudioFx() {
        soundEnabled = !soundEnabled;
        localStorage.setItem('abg_sound_fx', soundEnabled ? 'on' : 'off');
        updateAudioBtnUI();
        if (soundEnabled) playClickSound();
    }

    let sharedAudioCtx = null;
    function playClickSound() {
        if (!soundEnabled) return;
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            if (!sharedAudioCtx) sharedAudioCtx = new AudioCtx();
            if (sharedAudioCtx.state === 'suspended') sharedAudioCtx.resume();

            const osc = sharedAudioCtx.createOscillator();
            const gain = sharedAudioCtx.createGain();
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(600, sharedAudioCtx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(300, sharedAudioCtx.currentTime + 0.05);
            gain.gain.setValueAtTime(0.08, sharedAudioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, sharedAudioCtx.currentTime + 0.05);
            osc.connect(gain);
            gain.connect(sharedAudioCtx.destination);
            osc.start();
            osc.stop(sharedAudioCtx.currentTime + 0.06);
        } catch (e) {}
    }

    document.addEventListener('keydown', function (e) {
        if (e.altKey && (e.key === 'w' || e.key === 'W')) {
            e.preventDefault();
            playClickSound();
            const walkInLink = document.getElementById('btnShortcutWalkIn');
            if (walkInLink && walkInLink.href) {
                window.location.href = walkInLink.href;
            }
        }
    });

    const motivations = [
        "Sistem operasional aktif. Siap melayani kendaraan masuk.",
        "Kecepatan dan ketelitian tinggi menjaga kepuasan pelanggan.",
        "Pastikan data plat nomor dan keluhan unit tercatat lengkap.",
        "Tim mekanik bersiap di Pit. Segera validasi tiket check-in."
    ];
    let motIndex = Math.floor(Math.random() * motivations.length);
    let motChar = 0;
    const txtElement = document.getElementById('motivationalText');

    function typeWriter() {
        if (!txtElement) return;
        if (motChar === 0) txtElement.textContent = '';
        if (motChar < motivations[motIndex].length) {
            txtElement.textContent += motivations[motIndex].charAt(motChar);
            motChar++;
            setTimeout(typeWriter, 40);
        }
    }
    setTimeout(typeWriter, 400);

    document.addEventListener('DOMContentLoaded', () => {
        updateQuotaAndStatusUI(liveQuotaData, liveWorkshopData, null);
        updateMiniSummaryBar();

        setInterval(() => {
            if (!document.hidden) {
                refreshMarketData(false);
            }
        }, 15000);
    });

    let currentStatusFilter = 'Semua';
    function setStatusFilter(statusTarget, btnElement) {
        playClickSound();
        currentStatusFilter = statusTarget;
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.className = 'filter-btn px-4 py-2 rounded-lg text-xs font-bold text-slate-700 hover:text-slate-900 hover:bg-white/60 transition-all whitespace-nowrap cursor-pointer';
        });
        btnElement.className = 'filter-btn active px-4 py-2 rounded-lg text-xs font-black transition-all bg-white text-slate-900 shadow-xs whitespace-nowrap cursor-pointer';
        applyFilters();
    }

    function triggerFilterFromCard(statusTarget) {
        playClickSound();
        const targetBtn = document.querySelector(`.filter-btn[data-filter="${statusTarget}"]`);
        if (targetBtn) {
            setStatusFilter(statusTarget, targetBtn);
        }
        document.getElementById('ticketContainer').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function applyFilters() {
        const rows = document.querySelectorAll('.ticket-row');
        let visibleCount = 0;
        rows.forEach(row => {
            const status = row.getAttribute('data-status');
            const matchStatus =
                currentStatusFilter === 'Semua' ||
                status === currentStatusFilter ||
                (currentStatusFilter === 'pending' && ['pending', 'checking', 'confirmed', 'checked_in', 'waiting_approval'].includes(status)) ||
                (currentStatusFilter === 'processing' && ['processing', 'in_progress', 'working'].includes(status)) ||
                (currentStatusFilter === 'completed' && ['completed', 'waiting_payment', 'paid', 'finished', 'ready'].includes(status)) ||
                (currentStatusFilter === 'cancelled' && ['cancelled', 'batal'].includes(status));

            if (matchStatus) {
                row.style.display = 'flex';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });
        const emptyEl = document.getElementById('emptyState');
        if (emptyEl) {
            emptyEl.style.display = (visibleCount === 0 && rows.length > 0) ? 'block' : 'none';
        }
    }
</script>
@endsection
