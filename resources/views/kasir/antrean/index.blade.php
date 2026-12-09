@extends('layouts.app')
@section('title', 'Monitor Operasional (Kanban)')

@section('content')
@php
    $listMenunggu   = $menunggu ?? collect();
    $listProses     = $proses ?? collect();
    $listKonfirmasi = $konfirmasi ?? collect();
    $listSelesai    = $selesai ?? collect();

    $totalUnitAktif = $listMenunggu->count() + $listProses->count() + $listKonfirmasi->count() + $listSelesai->count();
    $overdueCount   = $listKonfirmasi->filter(function ($b) {
        $first = ($b->pendingPartItems ?? collect())->first();
        return $first && $first->created_at && $first->created_at->diffInMinutes(now()) >= 3;
    })->count();
    $siapBayarTotal = $listSelesai->sum(function ($b) {
        return (int) ($b->total_price ?: ($b->approvedItems ?? collect())->sum('agreed_price'));
    });

    $quickPresets = [
        ['label' => 'Vanbelt / Fanbelt', 'name' => 'Vanbelt / Fanbelt Retak', 'price' => 245000, 'urg' => 'emergency', 'note' => 'Karet belt retak dalam, berisiko putus di jalan'],
        ['label' => 'Kampas Rem Depan', 'name' => 'Kampas Rem Depan (Set)', 'price' => 360000, 'urg' => 'emergency', 'note' => 'Kampas rem tipis mendekati batas besi'],
        ['label' => 'Aki / Battery', 'name' => 'Aki / Battery Drop', 'price' => 890000, 'urg' => 'emergency', 'note' => 'Tegangan starter drop, berisiko mogok'],
        ['label' => 'Link Stabilizer', 'name' => 'Link Stabilizer / Tie Rod', 'price' => 320000, 'urg' => 'emergency', 'note' => 'Karet boot sobek & oblak di jalan bergelombang'],
        ['label' => 'Busi Iridium (Set)', 'name' => 'Busi Iridium (1 Set)', 'price' => 420000, 'urg' => 'emergency', 'note' => 'Pengapian pincang & elektroda aus'],
        ['label' => 'Filter Kabin AC', 'name' => 'Filter Kabin AC Kotor', 'price' => 95000, 'urg' => 'optional', 'note' => 'Masih bisa dipakai sementara, opsional ganti sekalian'],
        ['label' => 'Karet Wiper', 'name' => 'Karet Wiper Depan (Pair)', 'price' => 110000, 'urg' => 'optional', 'note' => 'Sapuan air mulai bergaris, opsional penggantian'],
        ['label' => 'Minyak Rem DOT 4', 'name' => 'Kuras Minyak Rem DOT 4', 'price' => 135000, 'urg' => 'optional', 'note' => 'Kadar air minyak rem tinggi, disarankan kuras'],
    ];
@endphp

<style>
    .hud-arena {
        background:
            radial-gradient(circle at 12% 0%, rgba(6, 182, 212, 0.14), transparent 36%),
            radial-gradient(circle at 88% 8%, rgba(245, 158, 11, 0.12), transparent 34%),
            linear-gradient(180deg, #060913 0%, #0A0F1D 100%);
    }
    .hud-grid-pattern {
        background-image:
            linear-gradient(to right, rgba(148, 163, 184, 0.05) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(148, 163, 184, 0.05) 1px, transparent 1px);
        background-size: 28px 28px;
    }
    .hud-lane {
        background: linear-gradient(180deg, rgba(15, 23, 42, 0.88) 0%, rgba(9, 13, 24, 0.96) 100%);
        backdrop-filter: blur(12px);
    }
    .hud-card {
        background: linear-gradient(145deg, rgba(22, 31, 51, 0.95) 0%, rgba(12, 18, 32, 0.98) 100%);
        transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
        animation: hudCardEnter 0.18s ease-out;
    }
    .hud-card:hover {
        transform: translateY(-2px);
    }
    .hud-plate {
        background: linear-gradient(180deg, #1E293B 0%, #090D16 100%);
        box-shadow: inset 0 1px 0 rgba(255,255,255,0.18), 0 2px 8px rgba(0,0,0,0.45);
    }
    .hud-scroll::-webkit-scrollbar {
        width: 5px;
    }
    .hud-scroll::-webkit-scrollbar-thumb {
        background: rgba(100, 116, 139, 0.45);
        border-radius: 9999px;
    }
    @keyframes hudCardEnter {
        from { opacity: 0; transform: translateY(5px) scale(0.99); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
</style>

<div id="kanbanWorkspaceRoot" class="hud-arena hud-grid-pattern rounded-[2rem] p-4 sm:p-6 max-w-[1700px] mx-auto space-y-5 border border-slate-800/90 shadow-2xl text-slate-100">

    <!-- FLOATING HUD TOAST -->
    <div id="instantActionToast" class="hidden fixed bottom-6 right-6 z-50 bg-slate-950/95 backdrop-blur-xl text-white border border-cyan-400/50 px-5 py-3.5 rounded-2xl shadow-[0_0_30px_rgba(6,182,212,0.3)] items-center gap-3">
        <span id="instantToastBadge" class="w-8 h-8 rounded-xl bg-gradient-to-br from-cyan-400 to-emerald-400 text-slate-950 flex items-center justify-center font-black text-xs shadow-lg">⚡</span>
        <div>
            <p id="instantToastTitle" class="text-[10px] font-black uppercase tracking-widest text-cyan-400">TELEMETRY SYNCED</p>
            <p id="instantToastMsg" class="text-xs font-bold text-slate-100">Status unit diperbarui.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-950/90 text-emerald-200 border border-emerald-500/40 px-5 py-3.5 rounded-2xl flex items-center justify-between shadow-lg">
            <div class="flex items-center gap-3">
                <span class="w-7 h-7 rounded-lg bg-emerald-400 text-slate-950 flex items-center justify-center font-black text-xs">✓</span>
                <p class="text-xs font-extrabold">{{ session('success') }}</p>
            </div>
            <button type="button" data-no-loader="true" onclick="this.parentElement.remove()" class="text-emerald-300 hover:text-white font-bold text-sm cursor-pointer">✕</button>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-950/90 text-rose-200 border border-rose-500/40 px-5 py-3.5 rounded-2xl flex items-center justify-between shadow-lg">
            <p class="text-xs font-extrabold">{{ session('error') }}</p>
            <button type="button" data-no-loader="true" onclick="this.parentElement.remove()" class="text-rose-300 hover:text-white font-bold text-sm cursor-pointer">✕</button>
        </div>
    @endif

    <!-- CONSOLE COMMAND HEADER -->
    <div class="rounded-3xl p-5 bg-slate-900/75 backdrop-blur-md border border-slate-800 shadow-xl space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-cyan-500/15 text-cyan-300 border border-cyan-400/30 text-[10px] font-black uppercase tracking-widest flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-cyan-400 animate-ping"></span>
                        AUTO BARITO • PIT-WALL HUD v3.2
                    </span>
                    <span id="hudLiveSyncIndicator" class="px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-400/25 text-[10px] font-mono font-bold">
                        LIVE SYNC • {{ now('Asia/Jakarta')->format('H:i:s') }} WIB
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-black tracking-tight text-white">Monitor Operasional (Kanban)</h1>
                <p class="text-xs text-slate-400">Kontrol pit-lane real-time multi-kendaraan, eskalasi multi-part preset maupun input manual custom ke pemilik mobil.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <svg class="w-4 h-4 text-cyan-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" id="kanbanSearchInput" oninput="filterKanbanCards()" placeholder="Cari plat, mobil, pemilik..."
                           class="pl-10 pr-4 py-2.5 rounded-xl bg-slate-950/90 border border-slate-700 focus:outline-none focus:border-cyan-400 text-xs font-bold text-white placeholder-slate-500 w-52 sm:w-56">
                </div>

                <!-- TOMBOL MUTE / UNMUTE SUARA PIT ALERT -->
                <button type="button" id="btnPitSoundToggle" data-no-loader="true" onclick="togglePitAlertSound()"
                        title="Aktif/Nonaktifkan Suara Notifikasi"
                        class="px-3 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-slate-700 text-xs font-extrabold transition-all cursor-pointer">
                    🔊 Suara
                </button>

                <!-- TOMBOL SYNC MANUAL INSTAN -->
                <button type="button" data-no-loader="true" onclick="refreshKanbanColumnsSilently('Data Pit-Wall berhasil disinkronkan!', null, true)"
                        title="Sinkronkan Sekarang"
                        class="px-3 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-extrabold transition-all cursor-pointer">
                    ↻ Sync
                </button>

                <!-- TOMBOL LONCENG RIWAYAT RESPON PELANGGAN -->
                <button type="button" data-no-loader="true" onclick="toggleKasirResponseLog()" class="relative px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-300 border border-amber-400/30 text-xs font-extrabold flex items-center gap-2 transition-all cursor-pointer">
                    <span>🔔 Respon Pelanggan</span>
                    <span id="kasirBellBadge" class="hidden px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-black animate-bounce">0</span>
                </button>

                <button type="button" data-no-loader="true" onclick="openKanbanGuide()" class="px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-extrabold flex items-center gap-2 transition-all cursor-pointer">
                    <span class="w-4 h-4 rounded-full bg-cyan-400 text-slate-950 font-black flex items-center justify-center text-[10px]">?</span>
                    Panduan
                </button>

                <a href="{{ url('/kasir/walk-in') }}" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-cyan-400 to-emerald-400 hover:from-cyan-300 hover:to-emerald-300 text-slate-950 text-xs font-black transition-all shadow-[0_0_20px_rgba(6,182,212,0.3)]">
                    + Input Walk-In Baru
                </a>
            </div>
        </div>

        <!-- QUICK FILTER CHIPS -->
        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-800/80">
            <div class="flex flex-wrap items-center gap-1.5" id="kanbanQuickFilterBar">
                <span class="text-[10px] font-black uppercase tracking-widest text-slate-500 mr-1">Filter Cepat:</span>
                <button type="button" data-no-loader="true" data-filter-mode="all" onclick="setKanbanFilterMode('all', this)"
                        class="js-filter-chip px-3 py-1 rounded-lg bg-cyan-400 text-slate-950 text-[10px] font-black uppercase tracking-wider cursor-pointer transition-all">
                    Semua Unit
                </button>
                <button type="button" data-no-loader="true" data-filter-mode="walkin" onclick="setKanbanFilterMode('walkin', this)"
                        class="js-filter-chip px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-300 border border-slate-700 text-[10px] font-black uppercase tracking-wider cursor-pointer transition-all">
                    Walk-In
                </button>
                <button type="button" data-no-loader="true" data-filter-mode="online" onclick="setKanbanFilterMode('online', this)"
                        class="js-filter-chip px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-indigo-300 border border-slate-700 text-[10px] font-black uppercase tracking-wider cursor-pointer transition-all">
                    Booking Online
                </button>
                <button type="button" data-no-loader="true" data-filter-mode="urgent" onclick="setKanbanFilterMode('urgent', this)"
                        class="js-filter-chip px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-rose-300 border border-slate-700 text-[10px] font-black uppercase tracking-wider cursor-pointer transition-all">
                    ⚠️ Hold / Respon Baru
                </button>
            </div>
            <span id="kanbanFilterCounter" class="text-[10px] font-mono font-bold text-slate-400">
                Menampilkan {{ $totalUnitAktif }} dari {{ $totalUnitAktif }} unit aktif
            </span>
        </div>

        <!-- HUD TELEMETRY STRIP -->
        <div id="kanbanTelemetryStrip" class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="p-3.5 rounded-2xl bg-slate-950/80 border border-slate-800 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">TOTAL UNIT DI ARENA</p>
                    <p class="text-lg font-black text-white mt-0.5">{{ $totalUnitAktif }} <span class="text-xs font-semibold text-slate-400">Kendaraan</span></p>
                </div>
                <span class="w-9 h-9 rounded-xl bg-slate-800/90 border border-slate-700 text-cyan-400 flex items-center justify-center font-mono text-xs font-black">HUD</span>
            </div>

            <div class="p-3.5 rounded-2xl bg-cyan-950/35 border border-cyan-500/30 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-cyan-300">BAY PIT AKTIF</p>
                    <p class="text-lg font-black text-white mt-0.5">{{ $listProses->count() }} <span class="text-xs font-semibold text-cyan-200/70">Dikerjakan</span></p>
                </div>
                <span class="w-9 h-9 rounded-xl bg-cyan-500/20 border border-cyan-400/30 text-cyan-300 flex items-center justify-center text-sm font-black">⚙️</span>
            </div>

            <div class="p-3.5 rounded-2xl {{ $overdueCount > 0 ? 'bg-rose-950/45 border-rose-500/50' : 'bg-amber-950/35 border-amber-500/30' }} border flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest {{ $overdueCount > 0 ? 'text-rose-300' : 'text-amber-300' }}">BUTUH KONFIRMASI</p>
                    <p class="text-lg font-black text-white mt-0.5">
                        {{ $listKonfirmasi->count() }}
                        @if($overdueCount > 0)
                            <span class="text-[10px] font-black px-2 py-0.5 rounded-full bg-rose-600 text-white ml-1 animate-pulse">{{ $overdueCount }} >3 Mnt</span>
                        @else
                            <span class="text-xs font-semibold text-amber-200/70">Hold Part</span>
                        @endif
                    </p>
                </div>
                <span class="w-9 h-9 rounded-xl {{ $overdueCount > 0 ? 'bg-rose-500/20 text-rose-300' : 'bg-amber-500/20 text-amber-300' }} flex items-center justify-center text-sm font-black">📲</span>
            </div>

            <div class="p-3.5 rounded-2xl bg-emerald-950/35 border border-emerald-500/30 flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-emerald-300">SIAP KASIR (POS)</p>
                    <p class="text-lg font-black text-white mt-0.5">Rp {{ number_format($siapBayarTotal, 0, ',', '.') }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-xl bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 font-mono text-xs font-black">{{ $listSelesai->count() }} Unit</span>
            </div>
        </div>
    </div>

    <!-- 4 KOLOM HUD PIT-LANE -->
    <div id="kanbanColumnsGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 items-start">

        <!-- KOLOM 1: MENUNGGU PIT -->
        <div class="hud-lane rounded-3xl border border-slate-800 shadow-xl p-3.5 space-y-3 min-h-[600px]">
            <div class="flex items-center justify-between px-1.5 pb-2.5 border-b border-slate-800">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                    <h2 class="text-xs font-black text-slate-200 uppercase tracking-wider">1. MENUNGGU PIT</h2>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-slate-800 text-slate-200 border border-slate-700 text-[10px] font-black">
                    {{ $listMenunggu->count() }} Tiket
                </span>
            </div>

            <div class="space-y-2.5 max-h-[72vh] overflow-y-auto hud-scroll pr-0.5">
                @forelse($listMenunggu as $item)
                    @php
                        $veh      = $item->vehicle ?? $item->kendaraan;
                        $plate    = strtoupper($veh->plate_number ?? 'NON-PLAT');
                        $vName    = $veh->vehicle_name ?? 'Kendaraan Terdaftar';
                        $uName    = $item->user->name ?? 'Pelanggan Walk-In';
                        $isWalkIn = str_starts_with((string) $item->booking_code, 'WLK-')
                                    || str_contains(strtolower((string) ($item->booking_source ?? '')), 'walk')
                                    || str_ends_with((string) ($item->user->email ?? ''), '@autobarito.local');
                        $sinceTs  = optional($item->updated_at ?? $item->created_at)->timestamp ?? time();
                        $elapsedM = max(0, (int) floor((time() - $sinceTs) / 60));
                    @endphp
                    <div data-kanban-search="{{ strtolower($plate . ' ' . $vName . ' ' . $uName . ' ' . $item->booking_code) }}"
                         data-card-source="{{ $isWalkIn ? 'walkin' : 'online' }}"
                         data-card-urgent="0"
                         class="hud-card p-3 rounded-2xl border border-slate-700/80 border-l-4 border-l-slate-400 space-y-2.5">
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="hud-plate px-2.5 py-0.5 rounded-lg border border-slate-600 text-white font-mono text-[11px] font-black tracking-widest">
                                {{ $plate }}
                            </span>
                            <div class="flex items-center gap-1">
                                <span class="px-1.5 py-0.5 rounded text-[8px] font-black uppercase {{ $isWalkIn ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-indigo-500/20 text-indigo-300 border border-indigo-400/30' }}">
                                    {{ $isWalkIn ? 'WALK-IN' : 'ONLINE' }}
                                </span>
                                <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 text-[9px] font-black uppercase">
                                    {{ $item->booking_type ?? 'SERVIS' }}
                                </span>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-xs font-extrabold text-white leading-snug truncate" title="{{ $vName }}">{{ $vName }}</h3>
                                <span data-pit-since="{{ $sinceTs }}" class="text-[9px] font-mono font-bold {{ $elapsedM >= 30 ? 'text-amber-400' : 'text-slate-400' }} shrink-0">
                                    ⏱ {{ $elapsedM }}m
                                </span>
                            </div>
                            <p class="text-[11px] font-medium text-slate-400 truncate">{{ $uName }} • <span class="font-mono text-[10px] text-slate-500">{{ $item->booking_code }}</span></p>
                            @if($item->complaint)
                                <p class="text-[10px] text-slate-300/90 italic mt-1 line-clamp-1">"{{ $item->complaint }}"</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-1.5 pt-0.5">
                            <a href="{{ route('kasir.spk', ['kode' => $item->booking_code]) }}" target="_blank"
                               class="px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-[10px] font-extrabold transition-all">
                                SPK
                            </a>
                            <form action="{{ route('cashier.update.status') }}" method="POST" data-instant-kanban="true" data-no-loader="true" class="flex-1">
                                @csrf
                                <input type="hidden" name="booking_id" value="{{ $item->id }}">
                                <input type="hidden" name="status" value="processing">
                                <button type="submit" data-no-loader="true" class="w-full py-1.5 px-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-sky-500 hover:from-cyan-400 hover:to-sky-400 text-slate-950 text-[11px] font-black transition-all cursor-pointer active:scale-95">
                                    Masuk Pit →
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="h-44 rounded-2xl border border-dashed border-slate-800 flex flex-col items-center justify-center text-center p-4">
                        <p class="text-xs font-black text-slate-500 uppercase tracking-wider">SLOT PIT KOSONG</p>
                        <p class="text-[11px] text-slate-600 mt-0.5">Siap menerima unit masuk</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- KOLOM 2: SEDANG DIKERJAKAN -->
        <div class="hud-lane rounded-3xl border border-cyan-500/30 shadow-xl p-3.5 space-y-3 min-h-[600px]">
            <div class="flex items-center justify-between px-1.5 pb-2.5 border-b border-cyan-500/20">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-cyan-400 animate-ping"></span>
                    <h2 class="text-xs font-black text-cyan-300 uppercase tracking-wider">2. SEDANG DIKERJAKAN</h2>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-cyan-500/20 text-cyan-300 border border-cyan-400/30 text-[10px] font-black">
                    {{ $listProses->count() }} Tiket
                </span>
            </div>

            <div class="space-y-2.5 max-h-[72vh] overflow-y-auto hud-scroll pr-0.5">
                @forelse($listProses as $item)
                    @php
                        $veh      = $item->vehicle ?? $item->kendaraan;
                        $plate    = strtoupper($veh->plate_number ?? 'NON-PLAT');
                        $vName    = $veh->vehicle_name ?? 'Kendaraan Terdaftar';
                        $uName    = $item->user->name ?? 'Pelanggan Walk-In';
                        $isWash   = $item->isWashOnly();
                        $isWalkIn = str_starts_with((string) $item->booking_code, 'WLK-')
                                    || str_contains(strtolower((string) ($item->booking_source ?? '')), 'walk')
                                    || str_ends_with((string) ($item->user->email ?? ''), '@autobarito.local');

                        $runningTotal = (int) ($item->total_price ?: ($item->approvedItems ?? collect())->sum('agreed_price'));
                        $sinceTs  = optional($item->updated_at ?? $item->created_at)->timestamp ?? time();
                        $elapsedM = max(0, (int) floor((time() - $sinceTs) / 60));

                        $decidedParts = ($item->items ?? collect())->whereIn('approval_status', ['approved', 'rejected'])->filter(function ($i) {
                            $n = (string) ($i->mechanic_note ?? '');
                            return str_starts_with($n, '[DARURAT]') || str_starts_with($n, '[OPSIONAL]');
                        });
                        $hasFreshCustomerReply = $decidedParts->filter(function ($dp) {
                            return $dp->responded_at && $dp->responded_at->diffInMinutes(now()) <= 10;
                        })->isNotEmpty();
                    @endphp
                    <div data-kanban-search="{{ strtolower($plate . ' ' . $vName . ' ' . $uName . ' ' . $item->booking_code) }}"
                         data-card-source="{{ $isWalkIn ? 'walkin' : 'online' }}"
                         data-card-urgent="{{ $hasFreshCustomerReply ? '1' : '0' }}"
                         data-plate-card="{{ $plate }}"
                         class="hud-card p-3 rounded-2xl border {{ $hasFreshCustomerReply ? 'border-amber-400 border-l-4 border-l-amber-400 shadow-[0_0_25px_rgba(245,158,11,0.22)]' : 'border-cyan-500/40 border-l-4 border-l-cyan-400 shadow-[0_0_20px_rgba(6,182,212,0.08)]' }} space-y-2.5">
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="hud-plate px-2.5 py-0.5 rounded-lg border border-cyan-500/40 text-cyan-300 font-mono text-[11px] font-black tracking-widest">
                                {{ $plate }}
                            </span>
                            <div class="flex items-center gap-1">
                                <span class="px-1.5 py-0.5 rounded text-[8px] font-black uppercase {{ $isWalkIn ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-indigo-500/20 text-indigo-300 border border-indigo-400/30' }}">
                                    {{ $isWalkIn ? 'WALK-IN' : 'ONLINE' }}
                                </span>
                                @if($hasFreshCustomerReply)
                                    <span class="px-2 py-0.5 rounded bg-amber-400 text-slate-950 text-[9px] font-black uppercase animate-pulse">
                                        📢 INFOKAN MEKANIK
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-cyan-500/20 text-cyan-300 border border-cyan-400/30 text-[9px] font-black uppercase">
                                        IN PROGRESS
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-xs font-extrabold text-white leading-snug truncate" title="{{ $vName }}">{{ $vName }}</h3>
                                <span data-pit-since="{{ $sinceTs }}" class="text-[9px] font-mono font-bold {{ $elapsedM >= 60 ? 'text-rose-400' : ($elapsedM >= 35 ? 'text-amber-300' : 'text-cyan-300') }} shrink-0">
                                    ⏱ {{ $elapsedM }}m
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <p class="font-medium text-slate-400 truncate">
                                    {{ $uName }} • <span class="text-cyan-400 font-extrabold uppercase">{{ $item->booking_type ?? 'SERVIS' }}</span>
                                </p>
                                @if($runningTotal > 0)
                                    <span class="font-mono text-[10px] font-extrabold text-emerald-400 shrink-0">
                                        Rp {{ number_format($runningTotal, 0, ',', '.') }}
                                    </span>
                                @endif
                            </div>
                            @if($item->complaint)
                                <p class="text-[10px] text-slate-300/90 italic mt-1 line-clamp-1">"{{ $item->complaint }}"</p>
                            @endif

                            @if($decidedParts->isNotEmpty())
                                <div class="mt-1.5 px-2.5 py-1.5 rounded-xl bg-slate-950/95 border {{ $hasFreshCustomerReply ? 'border-amber-400/60' : 'border-cyan-500/30' }} space-y-1">
                                    @foreach($decidedParts as $dp)
                                        @php
                                            $isFreshItem = $dp->responded_at && $dp->responded_at->diffInMinutes(now()) <= 10;
                                        @endphp
                                        <p data-decided-id="{{ $dp->id }}"
                                           data-decided-fresh="{{ $isFreshItem ? '1' : '0' }}"
                                           class="text-[10px] font-extrabold truncate {{ $dp->approval_status === 'approved' ? 'text-emerald-400' : 'text-amber-300' }}">
                                            {{ $dp->approval_status === 'approved' ? '✓ ACC:' : '⏳ Tunda:' }} {{ $dp->item_name }}
                                        </p>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center gap-1.5 pt-0.5">
                            <a href="{{ route('kasir.spk', ['kode' => $item->booking_code]) }}" target="_blank"
                               title="Cetak Ulang SPK Mekanik"
                               class="px-2 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 text-[10px] font-extrabold transition-all">
                                SPK
                            </a>

                            @if(!$isWash)
                                <form action="{{ route('cashier.update.status') }}" method="POST" data-instant-kanban="true" data-no-loader="true">
                                    @csrf
                                    <input type="hidden" name="booking_id" value="{{ $item->id }}">
                                    <input type="hidden" name="status" value="waiting_approval">
                                    <button type="submit" data-no-loader="true" class="px-3 py-1.5 rounded-xl bg-gradient-to-r from-amber-400 to-orange-400 hover:from-amber-300 hover:to-orange-300 text-slate-950 text-[11px] font-black transition-all cursor-pointer active:scale-95">
                                        Part?
                                    </button>
                                </form>
                            @endif

                            <form action="{{ route('cashier.update.status') }}" method="POST" class="flex-1">
                                @csrf
                                <input type="hidden" name="booking_id" value="{{ $item->id }}">
                                <input type="hidden" name="status" value="waiting_payment">
                                <input type="hidden" name="redirect_to_pos" value="1">
                                <button type="submit" class="w-full py-1.5 px-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 text-[11px] font-black transition-all cursor-pointer active:scale-95">
                                    Selesai ✓
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="h-44 rounded-2xl border border-dashed border-cyan-500/25 flex flex-col items-center justify-center text-center p-4">
                        <p class="text-xs font-black text-cyan-400/60 uppercase tracking-wider">BELUM ADA UNIT DI PIT</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">Klik "Masuk Pit" dari kolom kiri</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- KOLOM 3: BUTUH KONFIRMASI (HUD CONSOLE + MULTI-PART + AUTO-COLLAPSE SETELAH KIRIM) -->
        <div class="hud-lane rounded-3xl border border-amber-500/35 shadow-xl p-3.5 space-y-3 min-h-[600px]">
            <div class="flex items-center justify-between px-1.5 pb-2.5 border-b border-amber-500/20">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-ping"></span>
                    <h2 class="text-xs font-black text-amber-300 uppercase tracking-wider">3. BUTUH KONFIRMASI</h2>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-black">
                    {{ $listKonfirmasi->count() }} Tiket
                </span>
            </div>

            <div class="space-y-2.5 max-h-[72vh] overflow-y-auto hud-scroll pr-0.5">
                @forelse($listKonfirmasi as $item)
                    @php
                        $veh      = $item->vehicle ?? $item->kendaraan;
                        $plate    = strtoupper($veh->plate_number ?? 'NON-PLAT');
                        $vName    = $veh->vehicle_name ?? 'Kendaraan Terdaftar';
                        $uName    = $item->user->name ?? 'Pelanggan Walk-In';
                        $uPhone   = trim((string) ($item->user->phone_number ?? $item->user->phone ?? ''));
                        $pending  = $item->pendingPartItems ?? collect();
                        $isWalkIn = str_starts_with((string) $item->booking_code, 'WLK-')
                                    || str_contains(strtolower((string) ($item->booking_source ?? '')), 'walk')
                                    || str_ends_with((string) ($item->user->email ?? ''), '@autobarito.local');

                        $decidedPartsCol3 = ($item->items ?? collect())->whereIn('approval_status', ['approved', 'rejected'])->filter(function ($i) {
                            $n = (string) ($i->mechanic_note ?? '');
                            return str_starts_with($n, '[DARURAT]') || str_starts_with($n, '[OPSIONAL]');
                        });

                        $rawWa = preg_replace('/[^0-9]/', '', $uPhone);
                        if (str_starts_with($rawWa, '0')) {
                            $rawWa = '62' . substr($rawWa, 1);
                        } elseif (str_starts_with($rawWa, '8')) {
                            $rawWa = '62' . $rawWa;
                        }

                        $firstPending = $pending->first();
                        $minutesWaiting = $firstPending && $firstPending->created_at
                            ? (int) $firstPending->created_at->diffInMinutes(now())
                            : 0;
                        $isOverdue = $pending->isNotEmpty() && $minutesWaiting >= 3;

                        $partLinesWa = $pending->map(function ($p) {
                            $rawN = (string) ($p->mechanic_note ?? '');
                            $urg  = str_starts_with($rawN, '[DARURAT]') ? 'DARURAT' : 'TIDAK DARURAT';
                            $cleanN = trim(preg_replace('/^\[(DARURAT|OPSIONAL|SPK_AWAL|DIAGNOSA_AWAL)\]\s*/', '', $rawN));
                            $harga = number_format((int) $p->agreed_price, 0, ',', '.');
                            return "• *{$p->item_name}* ({$urg}) — Rp {$harga}" . ($cleanN !== '' ? " ({$cleanN})" : '');
                        })->join("\n");

                        $totalPendingWa = number_format((int) $pending->sum('agreed_price'), 0, ',', '.');

                        if ($isWalkIn) {
                            $waConfirmText = "Halo *{$uName}*,\n"
                                . "Saat mekanik mengerjakan kendaraan *{$vName} ({$plate})* (Tiket *{$item->booking_code}*) di *Auto Barito Garage*, ditemukan bagian/sparepart lain yang ikut bermasalah:\n\n"
                                . ($partLinesWa !== '' ? $partLinesWa : "• Sparepart tambahan temuan mekanik") . "\n"
                                . ($pending->count() > 1 ? "\n*Total Estimasi Tambahan: Rp {$totalPendingWa}*\n" : "\n")
                                . "Apakah Anda setuju untuk langsung diganti sekalian atau dipakai dulu sementara? Silakan balas pesan ini (*SETUJU GANTI* / *PAKAI DULU*) atau konfirmasi ke kasir di ruang tunggu. Terima kasih!";
                        } else {
                            $waConfirmText = "Halo *{$uName}*,\n"
                                . "Saat mekanik mengerjakan kendaraan *{$vName} ({$plate})* (Tiket *{$item->booking_code}*) di *Auto Barito Garage*, ditemukan bagian/sparepart lain yang ikut bermasalah:\n\n"
                                . ($partLinesWa !== '' ? $partLinesWa : "• Sparepart tambahan temuan mekanik") . "\n"
                                . ($pending->count() > 1 ? "\n*Total Estimasi Tambahan: Rp {$totalPendingWa}*\n" : "\n")
                                . "Mohon konfirmasi persetujuan Anda melalui Dashboard Pelanggan:\n"
                                . url('/customer/dashboard') . "\n\n"
                                . "Atau balas pesan ini (*SETUJU GANTI* / *PAKAI DULU*). Terima kasih!";
                        }
                    @endphp

                    <div data-kanban-search="{{ strtolower($plate . ' ' . $vName . ' ' . $uName . ' ' . $item->booking_code) }}"
                         data-card-source="{{ $isWalkIn ? 'walkin' : 'online' }}"
                         data-card-urgent="1"
                         data-booking-card-id="{{ $item->id }}"
                         class="hud-card p-3 rounded-2xl border {{ $isOverdue ? 'border-rose-500/70 border-l-4 border-l-rose-500 shadow-[0_0_25px_rgba(244,63,94,0.16)]' : 'border-amber-500/45 border-l-4 border-l-amber-400' }} space-y-2.5">

                        <!-- BARIS ATAS HUD: PLAT + SUMBER + TIMER -->
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="hud-plate px-2.5 py-0.5 rounded-lg border border-amber-400/40 text-amber-300 font-mono text-[11px] font-black tracking-widest">
                                {{ $plate }}
                            </span>
                            <div class="flex items-center gap-1">
                                <span class="px-1.5 py-0.5 rounded text-[8px] font-black uppercase {{ $isWalkIn ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-indigo-500/20 text-indigo-300 border border-indigo-400/30' }}">
                                    {{ $isWalkIn ? 'WALK-IN' : 'ONLINE' }}
                                </span>
                                @if($pending->isNotEmpty())
                                    <span class="px-2 py-0.5 rounded-full {{ $isOverdue ? 'bg-rose-600 text-white animate-pulse' : 'bg-amber-500/20 text-amber-300 border border-amber-400/30' }} text-[9px] font-black uppercase">
                                        ⏳ {{ $minutesWaiting }} Mnt • {{ $pending->count() }} Part
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-400/30 text-[9px] font-black uppercase">
                                        MENUNGGU PART
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- TELEMETRY UNIT & PEMILIK -->
                        <div class="p-2.5 rounded-xl bg-slate-950/95 border border-slate-800 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-xs font-extrabold text-white truncate" title="{{ $vName }}">{{ $vName }}</h3>
                                <span class="text-[9px] font-mono text-slate-500 shrink-0">{{ $item->booking_code }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2 text-[10px]">
                                <span class="text-slate-300 truncate">{{ $uName }}</span>
                                @if($uPhone !== '')
                                    <button type="button" data-no-loader="true" onclick="copyOwnerPhone('{{ addslashes($uPhone) }}')" title="Salin Nomor WA"
                                            class="font-mono font-bold text-emerald-400 hover:text-emerald-300 shrink-0 cursor-pointer">
                                        📱 {{ $uPhone }} ⧉
                                    </button>
                                @else
                                    <span class="font-mono text-slate-500 shrink-0">Walk-in (Tanpa WA)</span>
                                @endif
                            </div>
                        </div>

                        <!-- STATUS PART YANG SUDAH DIRESPON PARSIAL (JIKA ADA >1 PART) -->
                        @if($decidedPartsCol3->isNotEmpty())
                            <div class="px-2.5 py-1.5 rounded-xl bg-slate-950/95 border border-emerald-500/40 space-y-1">
                                @foreach($decidedPartsCol3 as $dp)
                                    @php
                                        $isFreshItem = $dp->responded_at && $dp->responded_at->diffInMinutes(now()) <= 10;
                                    @endphp
                                    <p data-decided-id="{{ $dp->id }}"
                                       data-decided-fresh="{{ $isFreshItem ? '1' : '0' }}"
                                       class="text-[10px] font-extrabold truncate {{ $dp->approval_status === 'approved' ? 'text-emerald-400' : 'text-amber-300' }}">
                                        {{ $dp->approval_status === 'approved' ? '✓ ACC:' : '⏳ Tunda:' }} {{ $dp->item_name }}
                                    </p>
                                @endforeach
                            </div>
                        @endif

                        @if($isOverdue)
                            <div class="px-2.5 py-1.5 rounded-xl bg-rose-950/80 border border-rose-500/40 text-[10px] font-extrabold text-rose-200">
                                ⚠️ > 3 menit belum dibalas! Segera klik <strong>WA</strong> di bawah.
                            </div>
                        @endif

                        <!-- BAR AKSI COMPACT (HEMAT RUANG SAAT BANYAK MOBIL) -->
                        <div class="flex items-center gap-1.5">
                            <button type="button"
                                    data-no-loader="true"
                                    onclick="togglePartDrawer({{ $item->id }})"
                                    id="toggleBtn-{{ $item->id }}"
                                    class="flex-1 py-2 px-2.5 rounded-xl {{ $pending->isEmpty() ? 'bg-gradient-to-r from-amber-400 to-orange-400 hover:from-amber-300 hover:to-orange-300 text-slate-950' : 'bg-slate-800 hover:bg-slate-700 text-amber-300 border border-amber-400/30' }} text-[10px] font-black uppercase tracking-wider flex items-center justify-center gap-1.5 transition-all cursor-pointer">
                                <span>{{ $pending->isEmpty() ? '+ Input Part' : '📋 Rincian (' . $pending->count() . ')' }}</span>
                                <span id="toggleChevron-{{ $item->id }}" class="text-[9px]">▼</span>
                            </button>

                            @if($rawWa !== '')
                                <a href="https://wa.me/{{ $rawWa }}?text={{ urlencode($waConfirmText) }}"
                                   target="_blank"
                                   data-no-loader="true"
                                   title="Kirim Konfirmasi ke WhatsApp Pemilik"
                                   class="px-3 py-2 rounded-xl {{ $isOverdue ? 'bg-emerald-500 hover:bg-emerald-400 text-slate-950 shadow-[0_0_15px_rgba(16,185,129,0.4)]' : 'bg-emerald-500/20 hover:bg-emerald-500 text-emerald-300 hover:text-slate-950 border border-emerald-400/30' }} text-[10px] font-black uppercase flex items-center gap-1 transition-all">
                                    <span>📲</span> WA
                                </a>
                            @endif

                            @if($pending->isEmpty())
                                <form action="{{ route('cashier.update.status') }}" method="POST" data-instant-kanban="true" data-no-loader="true">
                                    @csrf
                                    <input type="hidden" name="booking_id" value="{{ $item->id }}">
                                    <input type="hidden" name="status" value="processing">
                                    <button type="submit" data-no-loader="true" title="Kembalikan ke Pit" class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 text-[10px] font-black cursor-pointer">
                                        ← Pit
                                    </button>
                                </form>
                            @endif
                        </div>

                        <!-- CONSOLE DRAWER INPUT PART (TERTUTUP OTOMATIS SETELAH DIKIRIM) -->
                        <div id="partDrawer-{{ $item->id }}" class="hidden space-y-2.5 pt-2.5 border-t border-slate-800">

                            @if($pending->isNotEmpty())
                                <div class="space-y-1.5">
                                    @foreach($pending as $pItem)
                                        @php
                                            $rawNote   = (string) ($pItem->mechanic_note ?? '');
                                            $isUrgent  = str_starts_with($rawNote, '[DARURAT]');
                                            $cleanNote = trim(preg_replace('/^\[(DARURAT|OPSIONAL|SPK_AWAL|DIAGNOSA_AWAL)\]\s*/', '', $rawNote));
                                        @endphp
                                        <div class="p-2.5 rounded-xl bg-slate-950/90 border {{ $isUrgent ? 'border-rose-500/40' : 'border-amber-500/30' }} space-y-1.5">
                                            <div class="flex items-center justify-between gap-1">
                                                <span class="px-1.5 py-0.5 rounded text-[8px] font-black uppercase {{ $isUrgent ? 'bg-rose-600 text-white' : 'bg-amber-400 text-slate-950' }}">
                                                    {{ $isUrgent ? '🔴 DARURAT' : '🟡 TIDAK DARURAT' }}
                                                </span>
                                                <span class="font-mono text-[11px] font-black text-emerald-400">
                                                    Rp {{ number_format($pItem->agreed_price, 0, ',', '.') }}
                                                </span>
                                            </div>
                                            <p class="text-xs font-extrabold text-white">{{ $pItem->item_name }}</p>
                                            @if($cleanNote !== '')
                                                <p class="text-[10px] text-slate-400 italic">"{{ $cleanNote }}"</p>
                                            @endif

                                            <div class="flex items-center gap-1.5 pt-0.5">
                                                <form action="{{ route('kasir.transaksi.item.decide', $pItem->id) }}" method="POST" data-instant-kanban="true" data-no-loader="true" class="flex-1">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="approved">
                                                    <button type="submit" data-no-loader="true" class="w-full py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-[9px] font-black uppercase cursor-pointer">
                                                        ✓ ACC Ganti
                                                    </button>
                                                </form>
                                                <form action="{{ route('kasir.transaksi.item.decide', $pItem->id) }}" method="POST" data-instant-kanban="true" data-no-loader="true" class="flex-1">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="rejected">
                                                    <button type="submit" data-no-loader="true" class="w-full py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-[9px] font-black uppercase cursor-pointer">
                                                        ⏳ Pakai Dulu
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <!-- FORM CONSOLE PART: TAB PILIH PRESET VS INPUT MANUAL CUSTOM + MULTI-KOMPONEN -->
                            <form action="{{ route('cashier.update.status') }}" method="POST"
                                  data-instant-kanban="true"
                                  data-no-loader="true"
                                  oninput="recalcDrawerPartsTotal(this)"
                                  onfocusin="isTypingPart = true"
                                  onfocusout="isTypingPart = false"
                                  class="p-3 rounded-2xl bg-slate-950/95 border border-slate-800 space-y-2.5">
                                @csrf
                                <input type="hidden" name="booking_id" value="{{ $item->id }}">
                                <input type="hidden" name="status" value="waiting_approval">

                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-black text-amber-400 uppercase tracking-widest">
                                        PART CONSOLE
                                    </span>
                                    <button type="button" data-no-loader="true" onclick="togglePartDrawer({{ $item->id }})" class="text-[10px] font-bold text-slate-400 hover:text-white cursor-pointer">
                                        Tutup ✕
                                    </button>
                                </div>

                                <!-- SWITCH MODE: PILIH PRESET CEPAT VS INPUT MANUAL SPAREPART LAIN -->
                                <div class="grid grid-cols-2 gap-1 p-1 rounded-xl bg-slate-900 border border-slate-800">
                                    <button type="button" data-no-loader="true"
                                            onclick="switchPartInputMode(this, 'preset')"
                                            class="js-tab-preset py-1.5 px-2 rounded-lg bg-amber-400 text-slate-950 text-[10px] font-black uppercase tracking-wider transition-all cursor-pointer">
                                        ⚡ Pilih Preset
                                    </button>
                                    <button type="button" data-no-loader="true"
                                            onclick="switchPartInputMode(this, 'manual')"
                                            class="js-tab-manual py-1.5 px-2 rounded-lg text-slate-400 hover:text-white text-[10px] font-black uppercase tracking-wider transition-all cursor-pointer">
                                        ✍️ Input Manual
                                    </button>
                                </div>

                                <!-- PANEL 1: PRESET SPAREPART CEPAT -->
                                <div class="js-panel-preset space-y-1.5">
                                    <p class="text-[9px] font-bold text-slate-400">Klik sparepart umum untuk isi otomatis:</p>
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($quickPresets as $qp)
                                            <button type="button" data-no-loader="true"
                                                    onclick="applyCardPartPreset(this, '{{ addslashes($qp['name']) }}', {{ $qp['price'] }}, '{{ $qp['urg'] }}', '{{ addslashes($qp['note']) }}')"
                                                    class="px-2 py-1 rounded-lg bg-slate-900 hover:bg-amber-400 text-slate-200 hover:text-slate-950 border border-slate-700 text-[9px] font-extrabold transition-all cursor-pointer">
                                                + {{ $qp['label'] }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- PANEL 2: INPUT MANUAL SPAREPART CUSTOM (YANG TIDAK ADA DI DAFTAR) -->
                                <div class="js-panel-manual hidden p-2 rounded-xl bg-cyan-950/35 border border-cyan-500/30 space-y-1.5">
                                    <p class="text-[9px] font-black text-cyan-300 uppercase tracking-wider">
                                        ✍️ Mode Manual (Part Tidak Ada di Daftar)
                                    </p>
                                    <select onchange="applyManualCategoryPrefix(this)"
                                            class="w-full px-2.5 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-[11px] font-bold text-slate-200 focus:outline-none focus:border-cyan-400">
                                        <option value="">-- Pilih Sistem Kendaraan (Opsional) --</option>
                                        <option value="Mesin / Transmisi">🔧 Sistem Mesin & Transmisi</option>
                                        <option value="Pengereman">🛑 Sistem Pengereman</option>
                                        <option value="Kaki-Kaki & Suspensi">🛞 Kaki-Kaki & Suspensi</option>
                                        <option value="Kelistrikan & Sensor">⚡ Kelistrikan, ECU & Sensor</option>
                                        <option value="Pendingin / Radiator / AC">❄️ Pendingin, Radiator & AC</option>
                                        <option value="Body / Aksesoris">🚘 Body, Kaca & Aksesoris</option>
                                    </select>
                                </div>

                                <!-- DAFTAR BARIS KOMPONEN (MENDUKUNG 1 ATAU >1 KOMPONEN SEKALIGUS) -->
                                <div class="js-parts-rows-container space-y-2.5">
                                    <div class="js-part-row p-2.5 rounded-xl bg-slate-900/70 border border-slate-800 space-y-2">
                                        <div class="flex items-center justify-between">
                                            <span class="js-row-label text-[9px] font-black uppercase tracking-wider text-slate-400">Komponen #1</span>
                                        </div>

                                        <!-- PILIHAN DARURAT / TIDAK DARURAT -->
                                        <div class="grid grid-cols-2 gap-1.5">
                                            <label class="cursor-pointer">
                                                <input type="radio" name="parts[0][urgency]" value="emergency" class="peer sr-only js-urg-emergency" checked>
                                                <div class="py-1.5 px-2 rounded-xl bg-slate-900 border border-slate-700 peer-checked:border-rose-500 peer-checked:bg-rose-950/70 text-center text-[10px] font-black text-rose-300 transition-all">
                                                    🔴 DARURAT
                                                </div>
                                            </label>
                                            <label class="cursor-pointer">
                                                <input type="radio" name="parts[0][urgency]" value="optional" class="peer sr-only js-urg-optional">
                                                <div class="py-1.5 px-2 rounded-xl bg-slate-900 border border-slate-700 peer-checked:border-amber-400 peer-checked:bg-amber-950/60 text-center text-[10px] font-black text-amber-300 transition-all">
                                                    🟡 TIDAK DARURAT
                                                </div>
                                            </label>
                                        </div>

                                        <input type="text" name="parts[0][part_name]" required placeholder="Ketik nama sparepart yang kendala..."
                                               class="js-part-name w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 focus:border-cyan-400 focus:outline-none text-xs font-bold text-white placeholder-slate-500">

                                        <input type="number" name="parts[0][part_price]" required min="0" step="1000" placeholder="Harga estimasi + pasang (Rp)"
                                               class="js-part-price w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 focus:border-cyan-400 focus:outline-none font-mono text-xs font-black text-emerald-300 placeholder-slate-500">

                                        <input type="text" name="parts[0][mechanic_note]" placeholder="Catatan mekanik / kondisi kerusakan..."
                                               class="js-part-note w-full px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-700 focus:border-cyan-400 focus:outline-none text-[11px] text-slate-200 placeholder-slate-500">
                                    </div>
                                </div>

                                <!-- TOMBOL TAMBAH KOMPONEN KE-2, KE-3 DST DALAM 1 KIRIMAN -->
                                <button type="button" data-no-loader="true" onclick="addExtraPartRow(this)"
                                        class="w-full py-1.5 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-cyan-300 border border-dashed border-cyan-500/40 text-[10px] font-black uppercase tracking-wider transition-all cursor-pointer">
                                    + Tambah Komponen Lain (Multi-Part)
                                </button>

                                <!-- RINGKASAN ESTIMASI LIVE -->
                                <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-[10px]">
                                    <span class="font-bold text-slate-400">Estimasi Tambahan:</span>
                                    <span class="js-drawer-parts-total font-mono font-black text-emerald-400">Rp 0</span>
                                </div>

                                <button type="submit" data-no-loader="true" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-amber-400 to-orange-400 hover:from-amber-300 hover:to-orange-300 text-slate-950 text-[11px] font-black uppercase tracking-wider shadow-lg transition-all cursor-pointer active:scale-95">
                                    Kirim ke Dashboard Pemilik →
                                </button>
                            </form>

                            <button type="button" data-no-loader="true" onclick="togglePartDrawer({{ $item->id }})"
                                    class="w-full py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-slate-400 hover:text-white border border-slate-800 text-[10px] font-black uppercase tracking-wider transition-all cursor-pointer">
                                ▲ Tutup Rincian & Kembalikan Ukuran Kartu
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="h-44 rounded-2xl border border-dashed border-amber-500/25 flex flex-col items-center justify-center text-center p-4">
                        <p class="text-xs font-black text-amber-400/60 uppercase tracking-wider">TIDAK ADA HOLD</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">Semua part & estimasi aman</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- KOLOM 4: SELESAI (KASIR) -->
        <div class="hud-lane rounded-3xl border border-emerald-500/30 shadow-xl p-3.5 space-y-3 min-h-[600px]">
            <div class="flex items-center justify-between px-1.5 pb-2.5 border-b border-emerald-500/20">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                    <h2 class="text-xs font-black text-emerald-300 uppercase tracking-wider">4. SELESAI (KASIR)</h2>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 text-[10px] font-black">
                    {{ $listSelesai->count() }} Tiket
                </span>
            </div>

            <div class="space-y-2.5 max-h-[72vh] overflow-y-auto hud-scroll pr-0.5">
                @forelse($listSelesai as $item)
                    @php
                        $veh      = $item->vehicle ?? $item->kendaraan;
                        $plate    = strtoupper($veh->plate_number ?? 'NON-PLAT');
                        $vName    = $veh->vehicle_name ?? 'Kendaraan Terdaftar';
                        $uName    = $item->user->name ?? 'Pelanggan Walk-In';
                        $uPhone   = trim((string) ($item->user->phone_number ?? $item->user->phone ?? ''));
                        $total    = (int) ($item->total_price ?: ($item->approvedItems ?? collect())->sum('agreed_price'));
                        $onlineConfirm = ($item->transaksi->payment_status ?? '') === 'pending_verification';
                        $isWalkIn = str_starts_with((string) $item->booking_code, 'WLK-')
                                    || str_contains(strtolower((string) ($item->booking_source ?? '')), 'walk')
                                    || str_ends_with((string) ($item->user->email ?? ''), '@autobarito.local');

                        $rawWaDone = preg_replace('/[^0-9]/', '', $uPhone);
                        if (str_starts_with($rawWaDone, '0')) {
                            $rawWaDone = '62' . substr($rawWaDone, 1);
                        } elseif (str_starts_with($rawWaDone, '8')) {
                            $rawWaDone = '62' . $rawWaDone;
                        }
                        $waDoneMsg = urlencode(
                            "Halo *{$uName}*,\n"
                            . "Pengerjaan kendaraan *{$vName} ({$plate})* (Tiket *{$item->booking_code}*) di *Auto Barito Garage* telah *SELESAI*.\n"
                            . "Total Tagihan: *Rp " . number_format($total, 0, ',', '.') . "*\n"
                            . "Silakan menuju meja kasir untuk penyelesaian pembayaran & serah terima kunci. Terima kasih!"
                        );
                    @endphp
                    <div data-kanban-search="{{ strtolower($plate . ' ' . $vName . ' ' . $uName . ' ' . $item->booking_code) }}"
                         data-card-source="{{ $isWalkIn ? 'walkin' : 'online' }}"
                         data-card-urgent="{{ $onlineConfirm ? '1' : '0' }}"
                         class="hud-card p-3 rounded-2xl border border-emerald-500/40 border-l-4 border-l-emerald-400 space-y-2.5">
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="hud-plate px-2.5 py-0.5 rounded-lg border border-emerald-400/40 text-emerald-300 font-mono text-[11px] font-black tracking-widest">
                                {{ $plate }}
                            </span>
                            <div class="flex items-center gap-1">
                                <span class="px-1.5 py-0.5 rounded text-[8px] font-black uppercase {{ $isWalkIn ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-indigo-500/20 text-indigo-300 border border-indigo-400/30' }}">
                                    {{ $isWalkIn ? 'WALK-IN' : 'ONLINE' }}
                                </span>
                                @if($onlineConfirm)
                                    <span class="px-2 py-0.5 rounded bg-cyan-500 text-slate-950 text-[9px] font-black uppercase animate-pulse">
                                        Bayar Online
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 text-[9px] font-black uppercase">
                                        SIAP BAYAR
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div>
                            <h3 class="text-xs font-extrabold text-white truncate" title="{{ $vName }}">{{ $vName }}</h3>
                            <p class="text-[11px] font-medium text-slate-400 truncate">{{ $uName }}</p>
                            <p class="text-xs font-mono font-black text-emerald-400 mt-1">
                                Rp {{ number_format($total, 0, ',', '.') }}
                            </p>
                        </div>

                        <div class="flex items-center gap-1.5">
                            @if($rawWaDone !== '')
                                <a href="https://wa.me/{{ $rawWaDone }}?text={{ $waDoneMsg }}"
                                   target="_blank"
                                   data-no-loader="true"
                                   title="Info Pelanggan Unit Sudah Selesai via WA"
                                   class="px-2.5 py-2 rounded-xl bg-emerald-500/20 hover:bg-emerald-500 text-emerald-300 hover:text-slate-950 border border-emerald-400/30 text-[10px] font-black uppercase transition-all shrink-0">
                                    📲 WA
                                </a>
                            @endif

                            <a href="{{ url('/kasir/pembayaran?q=' . $item->booking_code) }}"
                               class="flex-1 py-2 px-3 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 text-[11px] font-black uppercase tracking-wider flex items-center justify-center transition-all shadow-md">
                                Proses Bayar →
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="h-44 rounded-2xl border border-dashed border-emerald-500/25 flex flex-col items-center justify-center text-center p-4">
                        <p class="text-xs font-black text-emerald-400/60 uppercase tracking-wider">BELUM ADA UNIT SELESAI</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">Unit selesai muncul di sini</p>
                    </div>
                @endforelse
            </div>
        </div>

    </div>
</div>

<!-- MODAL ANTI-MELENG: MUNCUL DI TENGAH LAYAR KASIR SAAT PELANGGAN MERESPON PART -->
<div id="kasirAntiMelengModal" class="fixed inset-0 z-[70] hidden items-center justify-center bg-black/80 backdrop-blur-md p-4">
    <div class="bg-[#0B1120] border-2 border-amber-400 rounded-3xl max-w-lg w-full overflow-hidden shadow-[0_0_60px_rgba(245,158,11,0.45)] text-white animate-bounce">
        <div class="px-6 py-4 bg-gradient-to-r from-amber-500 to-orange-500 text-slate-950 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="text-xl">📢</span>
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest">PERHATIAN KASIR • RESPON PELANGGAN MASUK</p>
                    <h3 class="text-sm font-black uppercase">SEGERA INFOKAN KE MEKANIK DI PIT!</h3>
                </div>
            </div>
        </div>
        <div id="kasirAntiMelengBody" class="p-6 space-y-3 max-h-[60vh] overflow-y-auto"></div>
        <div class="px-6 py-4 bg-slate-950 border-t border-slate-800 flex justify-end">
            <button type="button" data-no-loader="true" onclick="acknowledgeAntiMelengAlert()"
                    class="w-full py-3 px-5 rounded-2xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black uppercase tracking-wider shadow-lg cursor-pointer">
                👍 OK, SUDAH SAYA INFOKAN KE MEKANIK
            </button>
        </div>
    </div>
</div>

<!-- DRAWER LOG RESPON PELANGGAN HARI INI -->
<div id="kasirResponseLogDrawer" class="hidden fixed top-20 right-6 z-50 w-96 max-w-[92vw] rounded-3xl bg-slate-950 border border-slate-700 shadow-2xl text-white overflow-hidden">
    <div class="px-4 py-3 bg-slate-900 border-b border-slate-800 flex items-center justify-between">
        <span class="text-xs font-black uppercase tracking-wider text-amber-300">🔔 Log Keputusan Pelanggan</span>
        <button type="button" data-no-loader="true" onclick="toggleKasirResponseLog()" class="text-slate-400 hover:text-white text-xs font-bold cursor-pointer">✕</button>
    </div>
    <div id="kasirResponseLogList" class="p-4 space-y-2 max-h-80 overflow-y-auto text-xs text-slate-400">
        Belum ada respon baru masuk.
    </div>
</div>

<!-- MODAL PANDUAN KANBAN -->
<div id="kanbanGuideModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#050B14]/85 backdrop-blur-sm p-4">
    <div class="bg-[#0A0F1C] rounded-3xl max-w-xl w-full overflow-hidden border border-slate-800 text-white shadow-2xl">
        <div class="p-5 border-b border-slate-800 flex items-center justify-between">
            <h3 class="text-sm font-black uppercase tracking-wider text-cyan-400">Panduan Pit-Wall HUD Kanban</h3>
            <button type="button" data-no-loader="true" onclick="closeKanbanGuide()" class="w-8 h-8 rounded-lg bg-slate-800 text-slate-400 hover:text-white flex items-center justify-center cursor-pointer">✕</button>
        </div>
        <div class="p-6 space-y-3 text-xs text-slate-300 leading-relaxed">
            <p><strong class="text-white">1. Menunggu Pit:</strong> Tiket yang sudah divalidasi & dicetak SPK-nya. Klik <strong>Masuk Pit →</strong> secara instan tanpa loading.</p>
            <p><strong class="text-white">2. Sedang Dikerjakan:</strong> Klik <strong>Selesai ✓</strong> jika beres, atau klik <strong>Part?</strong> untuk menggeser kartu ke kolom <strong>Butuh Konfirmasi</strong>.</p>
            <p><strong class="text-white">3. Butuh Konfirmasi (Multi-Part & Auto-Collapse):</strong> Klik <strong>+ Input Part</strong> pada mobil terkait. Bisa input 1 komponen maupun klik <strong>+ Tambah Komponen Lain</strong> untuk mengirim beberapa part sekaligus. Setelah terkirim, laci otomatis menutup agar kartu tetap ringkas.</p>
            <p><strong class="text-white">4. Selesai (Kasir):</strong> Kirim pemberitahuan via <strong>📲 WA</strong> jika perlu, lalu lanjut ke Terminal POS untuk selesaikan pembayaran.</p>
        </div>
        <div class="p-4 border-t border-slate-800 flex justify-end">
            <button type="button" data-no-loader="true" onclick="closeKanbanGuide()" class="px-6 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-black uppercase cursor-pointer">Mengerti</button>
        </div>
    </div>
</div>

<script>
    let isModalOpen = false;
    let isTypingPart = false;
    let isInstantBusy = false;
    let activeOpenDrawerId = null;
    let activeFilterMode = 'all';
    let isPitSoundEnabled = localStorage.getItem('abg_pit_sound_muted') !== '1';

    let knownDecidedPartsMap = new Map();
    let unackAlertsMap = new Map();
    let kasirResponseLogs = [];
    const originalPageTitle = document.title;
    const ACK_STORAGE_KEY = 'abg_kasir_ack_part_ids_v1';

    function updateSoundButtonUI() {
        const btn = document.getElementById('btnPitSoundToggle');
        if (!btn) return;
        if (isPitSoundEnabled) {
            btn.textContent = '🔊 Suara';
            btn.className = 'px-3 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-slate-700 text-xs font-extrabold transition-all cursor-pointer';
        } else {
            btn.textContent = '🔇 Mute';
            btn.className = 'px-3 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-slate-500 border border-slate-800 text-xs font-extrabold transition-all cursor-pointer';
        }
    }

    function togglePitAlertSound() {
        isPitSoundEnabled = !isPitSoundEnabled;
        localStorage.setItem('abg_pit_sound_muted', isPitSoundEnabled ? '0' : '1');
        updateSoundButtonUI();
        if (isPitSoundEnabled) {
            playKasirPitAlertSound();
            showInstantToast('Suara Pit Alert diaktifkan.');
        } else {
            showInstantToast('Suara Pit Alert dibisukan.');
        }
    }

    function getAcknowledgedPartIds() {
        try {
            const raw = localStorage.getItem(ACK_STORAGE_KEY);
            const arr = raw ? JSON.parse(raw) : [];
            return new Set(Array.isArray(arr) ? arr.map(String) : []);
        } catch (e) {
            return new Set();
        }
    }

    function saveAcknowledgedPartIds(idSet) {
        try {
            const trimmed = Array.from(idSet).slice(-150);
            localStorage.setItem(ACK_STORAGE_KEY, JSON.stringify(trimmed));
        } catch (e) {}
    }

    function suppressGlobalPageLoader() {
        const selectors = [
            '#globalLoader', '#pageLoader', '#loadingScreen', '#page-loader',
            '.global-loader', '.page-loader', '.loading-overlay'
        ];
        selectors.forEach(sel => {
            document.querySelectorAll(sel).forEach(el => {
                el.classList.add('hidden');
                el.style.display = 'none';
                el.style.opacity = '0';
                el.style.pointerEvents = 'none';
            });
        });
    }

    function playKasirPitAlertSound() {
        if (!isPitSoundEnabled) return;
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            [0, 0.22].forEach((offset, idx) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(idx === 0 ? 784 : 1046.5, ctx.currentTime + offset);
                gain.gain.setValueAtTime(0.18, ctx.currentTime + offset);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + offset + 0.25);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(ctx.currentTime + offset);
                osc.stop(ctx.currentTime + offset + 0.26);
            });
        } catch (e) {}
    }

    function extractDecidedPartsFromDoc(doc) {
        const result = new Map();
        doc.querySelectorAll('[data-kanban-search]').forEach(card => {
            const plate = card.querySelector('.hud-plate')?.textContent?.trim() || 'UNIT';
            const carName = card.querySelector('h3')?.textContent?.trim() || '';
            card.querySelectorAll('p[data-decided-id]').forEach(p => {
                const txt = p.textContent.trim();
                const partId = String(p.getAttribute('data-decided-id') || '');
                const isFresh = p.getAttribute('data-decided-fresh') === '1';
                if (partId && (txt.startsWith('✓ ACC:') || txt.startsWith('⏳ Tunda:'))) {
                    result.set(partId, {
                        id: partId,
                        plate,
                        carName,
                        summary: txt,
                        isApproved: txt.startsWith('✓ ACC:'),
                        isFresh
                    });
                }
            });
        });
        return result;
    }

    function triggerAntiMelengPopup(newEntries) {
        if (!newEntries.length) return;
        playKasirPitAlertSound();

        const bodyEl = document.getElementById('kasirAntiMelengBody');
        const modalEl = document.getElementById('kasirAntiMelengModal');
        const logListEl = document.getElementById('kasirResponseLogList');
        const bellBadge = document.getElementById('kasirBellBadge');

        const nowTime = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

        newEntries.forEach(item => {
            if (!unackAlertsMap.has(item.id)) {
                unackAlertsMap.set(item.id, item);
                kasirResponseLogs.unshift({ ...item, time: nowTime });
            }
        });

        const totalUnack = unackAlertsMap.size;

        if (bellBadge) {
            bellBadge.textContent = totalUnack;
            bellBadge.classList.remove('hidden');
        }

        if (logListEl) {
            logListEl.innerHTML = kasirResponseLogs.map(l => `
                <div class="p-2.5 rounded-xl bg-slate-900 border ${l.isApproved ? 'border-emerald-500/40' : 'border-slate-700'}">
                    <div class="flex items-center justify-between text-[10px]">
                        <span class="font-mono font-black text-cyan-300">${l.plate}</span>
                        <span class="text-slate-500">${l.time} WIB</span>
                    </div>
                    <p class="font-bold text-white mt-0.5">${l.carName}</p>
                    <p class="font-extrabold mt-0.5 ${l.isApproved ? 'text-emerald-400' : 'text-amber-300'}">${l.summary}</p>
                </div>
            `).join('');
        }

        if (bodyEl && modalEl) {
            const allPendingAlerts = Array.from(unackAlertsMap.values());
            bodyEl.innerHTML = allPendingAlerts.map(item => `
                <div class="p-4 rounded-2xl bg-slate-900 border ${item.isApproved ? 'border-emerald-500/60' : 'border-amber-400/50'} space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="px-2.5 py-0.5 rounded bg-slate-950 font-mono text-xs font-black text-cyan-300">${item.plate}</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase ${item.isApproved ? 'bg-emerald-500 text-slate-950' : 'bg-amber-400 text-slate-950'}">
                            ${item.isApproved ? 'SETUJU DIPASANG' : 'PAKAI DULU (DITUNDA)'}
                        </span>
                    </div>
                    <p class="text-sm font-black text-white pt-1">${item.carName}</p>
                    <p class="text-xs font-extrabold ${item.isApproved ? 'text-emerald-400' : 'text-amber-300'}">${item.summary}</p>
                </div>
            `).join('');

            modalEl.classList.remove('hidden');
            modalEl.classList.add('flex');
            setTimeout(() => modalEl.firstElementChild?.classList.remove('animate-bounce'), 2500);
        }

        document.title = `🔔 (${totalUnack}) RESPON PART MASUK!`;
    }

    function acknowledgeAntiMelengAlert() {
        const ackSet = getAcknowledgedPartIds();
        unackAlertsMap.forEach((_, id) => ackSet.add(String(id)));
        saveAcknowledgedPartIds(ackSet);
        unackAlertsMap.clear();

        const modalEl = document.getElementById('kasirAntiMelengModal');
        if (modalEl) {
            modalEl.classList.add('hidden');
            modalEl.classList.remove('flex');
        }
        document.title = originalPageTitle;
        const bellBadge = document.getElementById('kasirBellBadge');
        if (bellBadge) bellBadge.classList.add('hidden');
    }

    function toggleKasirResponseLog() {
        const drawer = document.getElementById('kasirResponseLogDrawer');
        if (drawer) drawer.classList.toggle('hidden');
    }

    function copyOwnerPhone(phone) {
        if (!phone) return;
        navigator.clipboard?.writeText(phone);
        showInstantToast('Nomor WA disalin: ' + phone);
    }

    function recalcDrawerPartsTotal(form) {
        if (!form) return;
        let sum = 0;
        form.querySelectorAll('.js-part-price').forEach(inp => {
            const val = parseInt(String(inp.value || '0').replace(/[^0-9]/g, ''), 10);
            if (!isNaN(val)) sum += val;
        });
        const totalEl = form.querySelector('.js-drawer-parts-total');
        if (totalEl) {
            totalEl.textContent = 'Rp ' + sum.toLocaleString('id-ID');
        }
    }

    function reindexPartRows(form) {
        const rows = form.querySelectorAll('.js-part-row');
        rows.forEach((row, idx) => {
            const labelEl = row.querySelector('.js-row-label');
            if (labelEl) labelEl.textContent = 'Komponen #' + (idx + 1);

            const urgEmerg = row.querySelector('.js-urg-emergency');
            const urgOpt   = row.querySelector('.js-urg-optional');
            const nameInp  = row.querySelector('.js-part-name');
            const priceInp = row.querySelector('.js-part-price');
            const noteInp  = row.querySelector('.js-part-note');

            if (urgEmerg) urgEmerg.name = `parts[${idx}][urgency]`;
            if (urgOpt)   urgOpt.name   = `parts[${idx}][urgency]`;
            if (nameInp)  nameInp.name  = `parts[${idx}][part_name]`;
            if (priceInp) priceInp.name = `parts[${idx}][part_price]`;
            if (noteInp)  noteInp.name  = `parts[${idx}][mechanic_note]`;
        });
        recalcDrawerPartsTotal(form);
    }

    function addExtraPartRow(btn) {
        const form = btn.closest('form');
        if (!form) return;
        const container = form.querySelector('.js-parts-rows-container');
        if (!container) return;

        const nextIdx = container.querySelectorAll('.js-part-row').length;
        const rowHtml = `
            <div class="js-part-row p-2.5 rounded-xl bg-slate-900/70 border border-cyan-500/30 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="js-row-label text-[9px] font-black uppercase tracking-wider text-cyan-300">Komponen #${nextIdx + 1}</span>
                    <button type="button" data-no-loader="true" onclick="removeExtraPartRow(this)" class="text-[9px] font-black text-rose-400 hover:text-rose-300 cursor-pointer">✕ Hapus</button>
                </div>
                <div class="grid grid-cols-2 gap-1.5">
                    <label class="cursor-pointer">
                        <input type="radio" name="parts[${nextIdx}][urgency]" value="emergency" class="peer sr-only js-urg-emergency" checked>
                        <div class="py-1.5 px-2 rounded-xl bg-slate-900 border border-slate-700 peer-checked:border-rose-500 peer-checked:bg-rose-950/70 text-center text-[10px] font-black text-rose-300 transition-all">
                            🔴 DARURAT
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="parts[${nextIdx}][urgency]" value="optional" class="peer sr-only js-urg-optional">
                        <div class="py-1.5 px-2 rounded-xl bg-slate-900 border border-slate-700 peer-checked:border-amber-400 peer-checked:bg-amber-950/60 text-center text-[10px] font-black text-amber-300 transition-all">
                            🟡 TIDAK DARURAT
                        </div>
                    </label>
                </div>
                <input type="text" name="parts[${nextIdx}][part_name]" required placeholder="Ketik nama sparepart tambahan..."
                       class="js-part-name w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 focus:border-cyan-400 focus:outline-none text-xs font-bold text-white placeholder-slate-500">
                <input type="number" name="parts[${nextIdx}][part_price]" required min="0" step="1000" placeholder="Harga estimasi + pasang (Rp)"
                       class="js-part-price w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 focus:border-cyan-400 focus:outline-none font-mono text-xs font-black text-emerald-300 placeholder-slate-500">
                <input type="text" name="parts[${nextIdx}][mechanic_note]" placeholder="Catatan mekanik / kondisi kerusakan..."
                       class="js-part-note w-full px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-700 focus:border-cyan-400 focus:outline-none text-[11px] text-slate-200 placeholder-slate-500">
            </div>
        `;
        container.insertAdjacentHTML('beforeend', rowHtml);
        reindexPartRows(form);
        const lastInput = container.querySelector('.js-part-row:last-child .js-part-name');
        if (lastInput) lastInput.focus();
    }

    function removeExtraPartRow(btn) {
        const form = btn.closest('form');
        const row  = btn.closest('.js-part-row');
        if (row) row.remove();
        if (form) reindexPartRows(form);
    }

    function switchPartInputMode(btn, mode) {
        const form = btn.closest('form');
        if (!form) return;

        const tabPreset   = form.querySelector('.js-tab-preset');
        const tabManual   = form.querySelector('.js-tab-manual');
        const panelPreset = form.querySelector('.js-panel-preset');
        const panelManual = form.querySelector('.js-panel-manual');

        const rows = form.querySelectorAll('.js-part-row');
        const targetRow = Array.from(rows).find(r => !r.querySelector('.js-part-name')?.value?.trim()) || rows[rows.length - 1];
        const nameInput = targetRow?.querySelector('.js-part-name');

        if (mode === 'manual') {
            tabManual.className = 'js-tab-manual py-1.5 px-2 rounded-lg bg-cyan-400 text-slate-950 text-[10px] font-black uppercase tracking-wider transition-all cursor-pointer';
            tabPreset.className = 'js-tab-preset py-1.5 px-2 rounded-lg text-slate-400 hover:text-white text-[10px] font-black uppercase tracking-wider transition-all cursor-pointer';
            panelManual.classList.remove('hidden');
            panelPreset.classList.add('hidden');

            if (nameInput) {
                nameInput.placeholder = 'Ketik manual nama sparepart custom...';
                nameInput.focus();
            }
        } else {
            tabPreset.className = 'js-tab-preset py-1.5 px-2 rounded-lg bg-amber-400 text-slate-950 text-[10px] font-black uppercase tracking-wider transition-all cursor-pointer';
            tabManual.className = 'js-tab-manual py-1.5 px-2 rounded-lg text-slate-400 hover:text-white text-[10px] font-black uppercase tracking-wider transition-all cursor-pointer';
            panelPreset.classList.remove('hidden');
            panelManual.classList.add('hidden');
            if (nameInput) nameInput.placeholder = 'Ketik nama sparepart yang kendala...';
        }
    }

    function applyManualCategoryPrefix(selectEl) {
        const form = selectEl.closest('form');
        if (!form) return;
        const cat = selectEl.value;
        const rows = form.querySelectorAll('.js-part-row');
        const targetRow = Array.from(rows).find(r => !r.querySelector('.js-part-name')?.value?.trim()) || rows[rows.length - 1];
        const noteInput = targetRow?.querySelector('.js-part-note');
        const nameInput = targetRow?.querySelector('.js-part-name');
        if (cat && noteInput && !noteInput.value.trim()) {
            noteInput.value = 'Kategori ' + cat + ' - ';
        }
        if (nameInput) nameInput.focus();
    }

    function togglePartDrawer(bookingId) {
        const targetDrawer = document.getElementById('partDrawer-' + bookingId);
        const targetChevron = document.getElementById('toggleChevron-' + bookingId);
        if (!targetDrawer) return;

        const willOpen = targetDrawer.classList.contains('hidden');

        document.querySelectorAll('[id^="partDrawer-"]').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('[id^="toggleChevron-"]').forEach(el => el.textContent = '▼');

        if (willOpen) {
            targetDrawer.classList.remove('hidden');
            if (targetChevron) targetChevron.textContent = '▲';
            activeOpenDrawerId = bookingId;
            const firstInput = targetDrawer.querySelector('.js-part-name');
            if (firstInput) firstInput.focus();
        } else {
            activeOpenDrawerId = null;
            isTypingPart = false;
        }
    }

    function showInstantToast(message, isError = false) {
        const toast = document.getElementById('instantActionToast');
        const msgEl = document.getElementById('instantToastMsg');
        const titleEl = document.getElementById('instantToastTitle');
        const badgeEl = document.getElementById('instantToastBadge');
        if (!toast || !msgEl) return;

        msgEl.textContent = message;
        if (isError) {
            toast.classList.remove('border-cyan-400/50');
            toast.classList.add('border-rose-500/70');
            if (titleEl) {
                titleEl.textContent = 'VALIDASI / AKSI DITOLAK';
                titleEl.className = 'text-[10px] font-black uppercase tracking-widest text-rose-400';
            }
            if (badgeEl) {
                badgeEl.textContent = '!';
                badgeEl.className = 'w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center font-black text-xs shadow-lg';
            }
        } else {
            toast.classList.remove('border-rose-500/70');
            toast.classList.add('border-cyan-400/50');
            if (titleEl) {
                titleEl.textContent = 'TELEMETRY SYNCED';
                titleEl.className = 'text-[10px] font-black uppercase tracking-widest text-cyan-400';
            }
            if (badgeEl) {
                badgeEl.textContent = '⚡';
                badgeEl.className = 'w-8 h-8 rounded-xl bg-gradient-to-br from-cyan-400 to-emerald-400 text-slate-950 flex items-center justify-center font-black text-xs shadow-lg';
            }
        }

        toast.classList.remove('hidden');
        toast.classList.add('flex');
        clearTimeout(window.__instantToastTimer);
        window.__instantToastTimer = setTimeout(() => {
            toast.classList.add('hidden');
            toast.classList.remove('flex');
        }, isError ? 3800 : 2600);
    }

    function applyCardPartPreset(btn, name, price, urgency, note) {
        const form = btn.closest('form');
        if (!form) return;

        const rows = form.querySelectorAll('.js-part-row');
        const targetRow = Array.from(rows).find(r => !r.querySelector('.js-part-name')?.value?.trim()) || rows[rows.length - 1];
        if (!targetRow) return;

        targetRow.querySelector('.js-part-name').value = name;
        targetRow.querySelector('.js-part-price').value = price;
        targetRow.querySelector('.js-part-note').value = note;
        if (urgency === 'emergency') {
            targetRow.querySelector('.js-urg-emergency').checked = true;
        } else {
            targetRow.querySelector('.js-urg-optional').checked = true;
        }
        recalcDrawerPartsTotal(form);
        targetRow.querySelector('.js-part-price').focus();
    }

    function updateLivePitStopwatches() {
        const nowSec = Math.floor(Date.now() / 1000);
        document.querySelectorAll('[data-pit-since]').forEach(el => {
            const since = parseInt(el.getAttribute('data-pit-since') || '0', 10);
            if (!since) return;
            const mins = Math.max(0, Math.floor((nowSec - since) / 60));
            el.textContent = `⏱ ${mins}m`;
        });
    }

    function updateSyncTimestampBadge() {
        const syncEl = document.getElementById('hudLiveSyncIndicator');
        if (!syncEl) return;
        const nowTime = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        syncEl.textContent = `LIVE SYNC • ${nowTime} WIB`;
    }

    async function refreshKanbanColumnsSilently(toastMessage = null, reopenBookingId = null, checkExternalDecisions = false) {
        try {
            const res = await fetch(window.location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const html = await res.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const latestMap = extractDecidedPartsFromDoc(doc);
            const ackSet = getAcknowledgedPartIds();
            const brandNewDecisions = [];

            if (checkExternalDecisions) {
                latestMap.forEach((val, partId) => {
                    const isNewInSession = !knownDecidedPartsMap.has(partId);
                    const isUnackFresh   = val.isFresh && !ackSet.has(partId) && !unackAlertsMap.has(partId);
                    if (isNewInSession || isUnackFresh) {
                        brandNewDecisions.push(val);
                    }
                });
            }
            knownDecidedPartsMap = latestMap;

            const freshStrip = doc.getElementById('kanbanTelemetryStrip');
            const currentStrip = document.getElementById('kanbanTelemetryStrip');
            if (freshStrip && currentStrip) {
                currentStrip.innerHTML = freshStrip.innerHTML;
            }

            const freshGrid = doc.getElementById('kanbanColumnsGrid');
            const currentGrid = document.getElementById('kanbanColumnsGrid');
            if (freshGrid && currentGrid) {
                currentGrid.innerHTML = freshGrid.innerHTML;
                filterKanbanCards();
                updateLivePitStopwatches();

                const idToRestore = reopenBookingId || activeOpenDrawerId;
                if (idToRestore) {
                    const restoredDrawer = document.getElementById('partDrawer-' + idToRestore);
                    const restoredChevron = document.getElementById('toggleChevron-' + idToRestore);
                    if (restoredDrawer) {
                        restoredDrawer.classList.remove('hidden');
                        if (restoredChevron) restoredChevron.textContent = '▲';
                    }
                }
            }
            updateSyncTimestampBadge();
            suppressGlobalPageLoader();

            if (brandNewDecisions.length > 0) {
                triggerAntiMelengPopup(brandNewDecisions);
            } else if (toastMessage) {
                showInstantToast(toastMessage);
            }
        } catch (e) {}
    }

    document.addEventListener('submit', async function (e) {
        const form = e.target;
        if (!form || !form.matches('form[data-instant-kanban="true"]')) return;

        e.preventDefault();
        e.stopImmediatePropagation();
        suppressGlobalPageLoader();

        if (isInstantBusy) return;
        isInstantBusy = true;

        const btn = form.querySelector('button[type="submit"]');
        if (btn) btn.style.opacity = '0.7';

        try {
            const formData = new FormData(form);
            const statusVal = formData.get('status');

            const res = await fetch(form.action, {
                method: (form.method || 'POST').toUpperCase(),
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json, text/html'
                }
            });

            if (!res.ok) {
                let errMsg = 'Gagal memproses permintaan. Periksa kembali isian Anda.';
                try {
                    const errJson = await res.json();
                    if (errJson?.message) errMsg = errJson.message;
                } catch (_) {}
                if (btn) btn.style.opacity = '1';
                showInstantToast(errMsg, true);
                return;
            }

            isTypingPart = false;
            let feedback = 'Pit-Wall HUD diperbarui!';
            let keepOpenId = null;

            const partCount = form.querySelectorAll('.js-part-row').length;
            const firstPartName = formData.get('parts[0][part_name]') || formData.get('part_name');

            if (statusVal === 'waiting_approval' && firstPartName) {
                feedback = partCount > 1
                    ? partCount + ' komponen sparepart terkirim sekaligus ke Dashboard Pelanggan!'
                    : 'Sparepart "' + firstPartName + '" terkirim ke Dashboard Pelanggan!';
                activeOpenDrawerId = null;
                keepOpenId = null;
            } else if (statusVal === 'waiting_approval') {
                feedback = 'Unit digeser ke kolom Butuh Konfirmasi!';
                activeOpenDrawerId = null;
            } else if (statusVal === 'processing') {
                feedback = 'Unit aktif di Bay Pit (Sedang Dikerjakan)!';
                activeOpenDrawerId = null;
            } else if (formData.get('decision')) {
                feedback = formData.get('decision') === 'approved'
                    ? 'Part disetujui! Unit kembali ke Pit.'
                    : 'Part ditunda (Pakai Dulu)! Unit kembali ke Pit.';
                activeOpenDrawerId = null;
            }

            await refreshKanbanColumnsSilently(feedback, keepOpenId, false);
        } catch (err) {
            window.location.reload();
        } finally {
            isInstantBusy = false;
            suppressGlobalPageLoader();
        }
    }, true);

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-no-loader="true"]')) {
            setTimeout(suppressGlobalPageLoader, 0);
            setTimeout(suppressGlobalPageLoader, 30);
        }
    }, true);

    function openKanbanGuide() {
        isModalOpen = true;
        const modal = document.getElementById('kanbanGuideModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeKanbanGuide() {
        isModalOpen = false;
        const modal = document.getElementById('kanbanGuideModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function setKanbanFilterMode(mode, btn) {
        activeFilterMode = mode;
        document.querySelectorAll('.js-filter-chip').forEach(chip => {
            chip.className = 'js-filter-chip px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 text-[10px] font-black uppercase tracking-wider cursor-pointer transition-all';
        });
        if (btn) {
            btn.className = 'js-filter-chip px-3 py-1 rounded-lg bg-cyan-400 text-slate-950 text-[10px] font-black uppercase tracking-wider cursor-pointer transition-all';
        }
        filterKanbanCards();
    }

    function filterKanbanCards() {
        const input = document.getElementById('kanbanSearchInput');
        const q = (input ? input.value : '').toLowerCase().trim();
        const cards = document.querySelectorAll('[data-kanban-search]');
        let visibleCount = 0;

        cards.forEach(card => {
            const hay = (card.getAttribute('data-kanban-search') || '').toLowerCase();
            const src = card.getAttribute('data-card-source') || 'all';
            const urg = card.getAttribute('data-card-urgent') === '1';

            const matchesSearch = hay.includes(q);
            let matchesMode = true;
            if (activeFilterMode === 'walkin') matchesMode = (src === 'walkin');
            if (activeFilterMode === 'online') matchesMode = (src === 'online');
            if (activeFilterMode === 'urgent') matchesMode = urg;

            const isVisible = matchesSearch && matchesMode;
            card.style.display = isVisible ? '' : 'none';
            if (isVisible) visibleCount++;
        });

        const counterEl = document.getElementById('kanbanFilterCounter');
        if (counterEl) {
            counterEl.textContent = `Menampilkan ${visibleCount} dari ${cards.length} unit aktif`;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateSoundButtonUI();
        knownDecidedPartsMap = extractDecidedPartsFromDoc(document);
        const ackSet = getAcknowledgedPartIds();
        const initialUnackFresh = [];
        knownDecidedPartsMap.forEach((val, partId) => {
            if (val.isFresh && !ackSet.has(partId)) {
                initialUnackFresh.push(val);
            }
        });
        if (initialUnackFresh.length > 0) {
            triggerAntiMelengPopup(initialUnackFresh);
        }
    });

    setInterval(updateLivePitStopwatches, 30000);

    setInterval(() => {
        if (!isModalOpen && !isTypingPart && !isInstantBusy) {
            refreshKanbanColumnsSilently(null, null, true);
        }
    }, 5000);
</script>
@endsection
