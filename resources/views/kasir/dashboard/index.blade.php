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

    $wsStatus       = $workshopStatus ?? [];
    $isWorkshopOpen = (bool) ($wsStatus['is_open'] ?? true) && $isDateOpen;
    $wsStatusLabel  = !$isDateOpen ? 'LIBUR / TUTUP TANGGAL' : ($wsStatus['status_label'] ?? ($isWorkshopOpen ? 'BENGKEL BUKA' : 'BENGKEL TUTUP'));
    $wsJadwalText   = $wsStatus['jadwal_text'] ?? '08:00 – 17:00 WIB';
    $wsLastEntry    = $wsStatus['last_entry_time'] ?? '16:30';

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

    <div class="bg-slate-900 rounded-3xl shadow-2xl p-5 sm:p-7 md:p-8 relative overflow-hidden border border-slate-800">
        <div class="absolute -top-20 -left-20 w-96 h-96 bg-blue-600/20 blur-[100px] rounded-full pointer-events-none"></div>
        <div class="absolute top-10 -right-20 w-80 h-80 bg-cyan-500/20 blur-[100px] rounded-full pointer-events-none"></div>

        <div class="relative z-10 flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-6 sm:gap-8">
            <div class="flex-1 space-y-5">
                <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
                    <span class="px-4 py-1.5 rounded-full text-xs font-black tracking-wider uppercase border {{ $rankBadge }} flex items-center gap-2">
                        <span class="text-sm">{{ $rankIcon }}</span>
                        STATUS SHIFT: {{ $rankTitle }}
                    </span>
                    <a href="{{ url('/kasir/reviews') }}" onclick="playClickSound()" class="px-4 py-1.5 rounded-full text-xs font-black tracking-wider uppercase bg-amber-500/15 text-amber-200 border border-amber-400/40 hover:bg-amber-500 hover:text-slate-950 transition-all flex items-center gap-1.5">
                        <span>★ RATING {{ $liveReviewCount > 0 ? number_format($liveAvgRating, 1) . '/5' : 'BARU' }}</span>
                        @if($liveUnreplied > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-amber-400 text-slate-950 font-black">{{ $liveUnreplied }}</span>
                        @endif
                    </a>
                    <a href="{{ url('/kasir/sos-report') }}" onclick="playClickSound()" class="px-4 py-1.5 rounded-full text-xs font-black tracking-wider uppercase bg-rose-500/15 text-rose-200 border border-rose-500/40 hover:bg-rose-600 hover:text-white transition-all flex items-center gap-1.5 shadow-[0_0_12px_rgba(244,63,94,0.25)]">
                        <span class="w-2 h-2 rounded-full bg-rose-400 animate-ping"></span>
                        <span>🚨 LAPOR S.O.S</span>
                    </a>
                    <button type="button" onclick="toggleAudioFx()" id="audioToggleBtn" class="px-4 py-1.5 rounded-full text-xs font-black tracking-wider uppercase bg-slate-800 text-cyan-300 border border-slate-700 hover:bg-slate-700 transition-all flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"></path></svg>
                        <span id="audioToggleText">SUARA: ON</span>
                    </button>
                    <button type="button" onclick="openDashTutorial()" class="px-4 py-1.5 rounded-full text-xs font-black tracking-wider uppercase bg-cyan-500/15 text-cyan-300 border border-cyan-500/40 hover:bg-cyan-500 hover:text-slate-950 transition-all flex items-center gap-1.5 cursor-pointer">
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

            <div class="bg-slate-800/95 border border-slate-700 px-4 py-4 sm:px-6 sm:py-5 rounded-3xl shrink-0 shadow-lg flex flex-col justify-between gap-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-700/80">
                    <span id="liveWorkshopBadge" class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider {{ $isWorkshopOpen ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/40' : 'bg-rose-500/15 text-rose-300 border border-rose-500/40' }}">
                        <span id="liveWorkshopDot" class="w-2 h-2 rounded-full {{ $isWorkshopOpen ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400' }}"></span>
                        <span id="liveWorkshopText">{{ $wsStatusLabel }}</span>
                    </span>
                    <span id="liveWorkshopHours" class="text-xs font-bold text-slate-300">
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
                            <p class="text-xs font-black text-cyan-300 uppercase tracking-wider">SLOT SERVIS</p>
                            <p class="text-lg sm:text-xl font-black text-white leading-tight mt-0.5">
                                <span id="servisUsedText">{{ $kuotaServisTerpakai }}</span><span class="text-xs font-bold text-slate-300">/<span id="servisMaxText">{{ $kuotaServisMax }}</span></span>
                            </p>
                            <p id="servisRemText" class="text-xs font-bold {{ $kuotaServisSisa > 0 ? 'text-cyan-200' : 'text-rose-300' }}">
                                {{ $kuotaServisSisa > 0 ? 'Sisa ' . $kuotaServisSisa . ' slot' : 'Kuota Penuh' }}
                            </p>
                        </div>
                    </div>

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
                            <p class="text-xs font-black text-fuchsia-300 uppercase tracking-wider">SLOT KOMBO</p>
                            <p class="text-lg sm:text-xl font-black text-white leading-tight mt-0.5">
                                <span id="komboUsedText">{{ $kuotaKomboTerpakai }}</span><span class="text-xs font-bold text-slate-300">/<span id="komboMaxText">{{ $kuotaKomboMax }}</span></span>
                            </p>
                            <p id="komboRemText" class="text-xs font-bold {{ $kuotaKomboSisa > 0 ? 'text-fuchsia-200' : 'text-rose-300' }}">
                                {{ $kuotaKomboSisa > 0 ? 'Sisa ' . $kuotaKomboSisa . ' slot' : 'Kuota Penuh' }}
                            </p>
                        </div>
                    </div>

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
                            <p class="text-xs font-black text-emerald-300 uppercase tracking-wider">SLOT CUCI</p>
                            <p class="text-lg sm:text-xl font-black text-white leading-tight mt-0.5">
                                <span id="cuciUsedText">{{ $kuotaCuciTerpakai }}</span><span class="text-xs font-bold text-slate-300"> unit</span>
                            </p>
                            <p class="text-xs font-bold text-emerald-200">TANPA BATAS</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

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
            <kbd class="hidden sm:inline-block px-2.5 py-1 text-xs font-black text-slate-600 bg-slate-100 rounded-lg border border-slate-200 shrink-0">ALT+W</kbd>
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

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
        <div onclick="triggerFilterFromCard('processing')" class="ps5-card cursor-pointer bg-white rounded-2xl p-4 sm:p-6 border-2 border-slate-200/80 hover:border-cyan-500 shadow-xs relative overflow-hidden group">
            <div class="relative z-10 flex justify-between items-start gap-2">
                <div class="min-w-0">
                    <span class="text-xs font-black text-cyan-800 bg-cyan-50 border border-cyan-200 px-2.5 py-1 rounded-lg uppercase tracking-wider inline-flex items-center gap-1.5">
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
                    <span class="text-xs font-black text-amber-800 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-lg uppercase tracking-wider inline-flex items-center gap-1.5">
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
                    <span class="text-xs font-black text-emerald-800 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg uppercase tracking-wider inline-flex items-center gap-1.5">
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
                    <span class="text-xs font-black text-rose-800 bg-rose-50 border border-rose-200 px-2.5 py-1 rounded-lg uppercase tracking-wider inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span> S.O.S / BATAL
                    </span>
                    <div class="mt-3 sm:mt-4 flex items-baseline gap-2">
                        <span id="questSosCount" class="text-3xl sm:text-5xl font-black text-slate-900 tracking-tight">{{ $countSos }}</span>
                        <span class="text-xs sm:text-sm font-bold text-slate-600">Unit</span>
                    </div>
                </div>
                <a href="{{ url('/kasir/sos-report') }}" onclick="event.stopPropagation(); playClickSound();" title="Buka Formulir Laporan S.O.S" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 hover:border-rose-600 text-xs font-black uppercase tracking-wider transition-colors shrink-0">
                    + S.O.S
                </a>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-3xl shadow-xs border border-slate-200 overflow-hidden flex flex-col">
        <div class="p-4 sm:p-6 border-b border-slate-200 bg-slate-50 flex flex-col xl:flex-row justify-between items-start xl:items-center gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-md bg-slate-900 text-white text-xs font-black uppercase tracking-wider inline-flex items-center gap-1.5 shrink-0">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span> LIVE
                    </span>
                    <h3 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">Daftar Kendaraan di Bengkel Hari Ini</h3>
                </div>
                <p class="text-xs text-slate-600 font-semibold mt-0.5">Pantau pergerakan setiap kendaraan dari registrasi masuk hingga pembayaran lunas.</p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full xl:w-auto">
                <div class="relative flex-1 sm:w-64">
                    <input type="text"
                           id="ticketSearchInput"
                           oninput="applyFilters()"
                           placeholder="Cari plat, kode tiket, pemilik..."
                           class="w-full min-h-[40px] pl-9 pr-3 py-2 bg-white border border-slate-300 focus:border-cyan-600 rounded-xl text-xs font-bold text-slate-900 placeholder:text-slate-400 focus:outline-none">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z"></path>
                    </svg>
                </div>

                <div class="flex bg-slate-200/80 p-1.5 rounded-xl overflow-x-auto gap-1">
                    <button type="button" onclick="setStatusFilter('Semua', this)" data-filter="Semua" class="filter-btn active px-3.5 py-1.5 rounded-lg text-xs font-black transition-all bg-white text-slate-900 shadow-xs whitespace-nowrap cursor-pointer">
                        SEMUA <span id="tabAllCount" class="bg-slate-100 px-2 py-0.5 rounded text-slate-700 ml-1">{{ $countSemua }}</span>
                    </button>
                    <button type="button" onclick="setStatusFilter('pending', this)" data-filter="pending" class="filter-btn px-3.5 py-1.5 rounded-lg text-xs font-bold text-slate-700 hover:text-slate-900 hover:bg-white/60 transition-all whitespace-nowrap cursor-pointer">
                        MENUNGGU
                    </button>
                    <button type="button" onclick="setStatusFilter('processing', this)" data-filter="processing" class="filter-btn px-3.5 py-1.5 rounded-lg text-xs font-bold text-slate-700 hover:text-slate-900 hover:bg-white/60 transition-all whitespace-nowrap cursor-pointer">
                        DIKERJAKAN
                    </button>
                    <button type="button" onclick="setStatusFilter('completed', this)" data-filter="completed" class="filter-btn px-3.5 py-1.5 rounded-lg text-xs font-bold text-slate-700 hover:text-slate-900 hover:bg-white/60 transition-all whitespace-nowrap cursor-pointer">
                        SELESAI
                    </button>
                </div>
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

                $plate = strtoupper((string) ($tiket->vehicle->plate_number ?? 'NON-PLAT'));
                $ownerName = (string) ($tiket->user->name ?? 'Walk-In');
                $codeStr = (string) ($tiket->booking_code ?? 'TKT-' . $tiket->id);
                $jamMasuk = \Carbon\Carbon::parse($tiket->created_at)->timezone('Asia/Jakarta')->format('H:i');
                $searchHaystack = strtolower($codeStr . ' ' . $plate . ' ' . $ownerName . ' ' . ($tiket->booking_type ?? ''));
            @endphp

            <div class="ticket-row p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-slate-50 transition-colors group"
                 data-status="{{ $st }}"
                 data-search="{{ $searchHaystack }}">
                <div class="flex items-center gap-4 sm:gap-5 flex-1">
                    <div class="hidden sm:flex flex-col items-center justify-center w-16 h-14 rounded-2xl bg-slate-50 border border-slate-200 text-slate-700 shrink-0 group-hover:border-cyan-500 group-hover:text-cyan-700 transition-colors">
                        <span class="text-sm font-black">{{ $jamMasuk }}</span>
                        <span class="text-xs font-bold text-slate-500">WIB</span>
                    </div>

                    <div class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 items-center">
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">
                                KODE TIKET
                                <span class="sm:hidden text-xs font-bold text-slate-600 ml-1">• {{ $jamMasuk }} WIB</span>
                            </p>
                            <a href="{{ url('/kasir/transaksi/detail/' . $codeStr) }}" class="inline-flex items-center gap-1.5 text-sm font-extrabold text-cyan-700 hover:text-cyan-900 font-mono tracking-tight">
                                {{ $codeStr }}
                            </a>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">PLAT NOMOR</p>
                            <p class="text-sm font-black text-slate-900 tracking-wide">{{ $plate }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">PEMILIK KENDARAAN</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-800">{{ $ownerName }} <span class="font-semibold text-slate-500 ml-1">[{{ $tiket->booking_type ?? 'UMUM' }}]</span></p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between md:justify-end gap-3.5 border-t border-slate-100 md:border-none pt-3.5 md:pt-0 mt-1 md:mt-0 w-full md:w-auto">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 text-xs font-black uppercase tracking-wider rounded-xl border {{ $statusColor }}">
                        <span class="w-2 h-2 rounded-full {{ $statusDot }}"></span>
                        {{ $statusLabel }}
                    </span>
                    <a href="{{ url('/kasir/transaksi/detail/' . $codeStr) }}" title="Buka Konsol Detail Unit" class="w-10 h-10 rounded-xl bg-white border border-slate-300 text-slate-600 flex items-center justify-center hover:bg-cyan-600 hover:text-white hover:border-cyan-600 transition-all shadow-xs shrink-0">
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
                <p class="text-sm font-bold text-slate-600">Tidak ada kendaraan yang cocok dengan filter atau pencarian ini.</p>
            </div>
        </div>
    </div>

    @include('kasir.dashboard.partials.market-analytics-drawer')

</div>

@include('kasir.dashboard.partials.tutorial-modal')
@include('kasir.dashboard.partials.dashboard-scripts')
@endsection
