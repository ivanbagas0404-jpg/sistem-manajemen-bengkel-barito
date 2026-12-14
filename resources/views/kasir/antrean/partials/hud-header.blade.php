<div class="rounded-3xl p-5 bg-slate-900/85 backdrop-blur-md border border-slate-800 shadow-xl space-y-4">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full bg-cyan-500/15 text-cyan-300 border border-cyan-400/30 text-xs font-black uppercase tracking-widest flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-cyan-400 animate-ping"></span>
                    AUTO BARITO • PIT-WALL HUD
                </span>
                <span id="hudLiveSyncIndicator" class="px-3 py-1 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-400/25 text-xs font-mono font-bold">
                    LIVE SYNC • {{ now('Asia/Jakarta')->format('H:i:s') }} WIB
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black tracking-tight text-white">Monitor Operasional (Kanban)</h1>
            <p class="text-sm text-slate-200">Kontrol pit-lane real-time multi-kendaraan, eskalasi temuan sparepart, dan koordinasi cepat ke mekanik maupun pelanggan.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="relative">
                <svg class="w-4 h-4 text-cyan-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input type="text" id="kanbanSearchInput" oninput="filterKanbanCards()" placeholder="Cari plat, mobil, pemilik..."
                       class="pl-10 pr-4 py-2.5 rounded-xl bg-slate-950/90 border border-slate-700 focus:outline-none focus:border-cyan-400 text-sm font-bold text-white placeholder-slate-400 w-56 sm:w-64">
            </div>

            <button type="button" id="btnPitSoundToggle" data-no-loader="true" onclick="togglePitAlertSound()"
                    title="Aktif/Nonaktifkan Suara Notifikasi"
                    class="px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-slate-700 text-xs font-extrabold transition-all cursor-pointer">
                🔊 Suara
            </button>

            <button type="button" data-no-loader="true" onclick="refreshKanbanColumnsSilently('Data Pit-Wall berhasil disinkronkan!', null, true)"
                    title="Sinkronkan Sekarang"
                    class="px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-100 border border-slate-700 text-xs font-extrabold transition-all cursor-pointer">
                ↻ Sync
            </button>

            <button type="button" data-no-loader="true" onclick="toggleKasirResponseLog()" class="relative px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-300 border border-amber-400/30 text-xs font-extrabold flex items-center gap-2 transition-all cursor-pointer">
                <span>🔔 Respon Pelanggan</span>
                <span id="kasirBellBadge" class="hidden px-2 py-0.5 rounded-full bg-rose-600 text-white text-xs font-black animate-bounce">0</span>
            </button>

            <button type="button" data-no-loader="true" onclick="openKanbanGuide()" class="px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-100 border border-slate-700 text-xs font-extrabold flex items-center gap-2 transition-all cursor-pointer">
                <span class="w-4 h-4 rounded-full bg-cyan-400 text-slate-950 font-black flex items-center justify-center text-xs">?</span>
                Panduan
            </button>

            <a href="{{ url('/kasir/walk-in') }}" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-cyan-400 to-emerald-400 hover:from-cyan-300 hover:to-emerald-300 text-slate-950 text-xs font-black transition-all shadow-[0_0_20px_rgba(6,182,212,0.3)]">
                + Input Walk-In Baru
            </a>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-800/80">
        <div class="flex flex-wrap items-center gap-1.5" id="kanbanQuickFilterBar">
            <span class="text-xs font-black uppercase tracking-widest text-slate-300 mr-1">Filter Cepat:</span>
            <button type="button" data-no-loader="true" data-filter-mode="all" onclick="setKanbanFilterMode('all', this)"
                    class="js-filter-chip px-3 py-1.5 rounded-lg bg-cyan-400 text-slate-950 text-xs font-black uppercase tracking-wider cursor-pointer transition-all">
                Semua Unit
            </button>
            <button type="button" data-no-loader="true" data-filter-mode="walkin" onclick="setKanbanFilterMode('walkin', this)"
                    class="js-filter-chip px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-300 border border-slate-700 text-xs font-black uppercase tracking-wider cursor-pointer transition-all">
                Walk-In
            </button>
            <button type="button" data-no-loader="true" data-filter-mode="online" onclick="setKanbanFilterMode('online', this)"
                    class="js-filter-chip px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-indigo-300 border border-slate-700 text-xs font-black uppercase tracking-wider cursor-pointer transition-all">
                Booking Online
            </button>
            <button type="button" data-no-loader="true" data-filter-mode="urgent" onclick="setKanbanFilterMode('urgent', this)"
                    class="js-filter-chip px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-rose-300 border border-slate-700 text-xs font-black uppercase tracking-wider cursor-pointer transition-all">
                ⚠️ Hold / Respon Baru
            </button>
        </div>
        <span id="kanbanFilterCounter" class="text-xs font-mono font-bold text-slate-200">
            Menampilkan {{ $totalUnitAktif }} dari {{ $totalUnitAktif }} unit aktif
        </span>
    </div>

    <div id="kanbanTelemetryStrip" class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="p-3.5 rounded-2xl bg-slate-950/85 border border-slate-800 flex items-center justify-between">
            <div>
                <p class="text-xs font-black uppercase tracking-widest text-slate-300">TOTAL UNIT DI ARENA</p>
                <p class="text-xl font-black text-white mt-0.5">{{ $totalUnitAktif }} <span class="text-xs font-semibold text-slate-300">Kendaraan</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-slate-800/90 border border-slate-700 text-cyan-400 flex items-center justify-center font-mono text-xs font-black">HUD</span>
        </div>

        <div class="p-3.5 rounded-2xl bg-cyan-950/40 border border-cyan-500/30 flex items-center justify-between">
            <div>
                <p class="text-xs font-black uppercase tracking-widest text-cyan-300">BAY PIT AKTIF</p>
                <p class="text-xl font-black text-white mt-0.5">{{ $listProses->count() }} <span class="text-xs font-semibold text-cyan-200">Dikerjakan</span></p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-cyan-500/20 border border-cyan-400/30 text-cyan-300 flex items-center justify-center text-base font-black">⚙️</span>
        </div>

        <div class="p-3.5 rounded-2xl {{ $overdueCount > 0 ? 'bg-rose-950/50 border-rose-500/50' : 'bg-amber-950/40 border-amber-500/30' }} border flex items-center justify-between">
            <div>
                <p class="text-xs font-black uppercase tracking-widest {{ $overdueCount > 0 ? 'text-rose-300' : 'text-amber-300' }}">BUTUH KONFIRMASI</p>
                <p class="text-xl font-black text-white mt-0.5">
                    {{ $listKonfirmasi->count() }}
                    @if($overdueCount > 0)
                        <span class="text-xs font-black px-2 py-0.5 rounded-full bg-rose-600 text-white ml-1 animate-pulse">{{ $overdueCount }} >3 Mnt</span>
                    @else
                        <span class="text-xs font-semibold text-amber-200">Hold Part</span>
                    @endif
                </p>
            </div>
            <span class="w-10 h-10 rounded-xl {{ $overdueCount > 0 ? 'bg-rose-500/20 text-rose-300' : 'bg-amber-500/20 text-amber-300' }} flex items-center justify-center text-base font-black">📲</span>
        </div>

        <div class="p-3.5 rounded-2xl bg-emerald-950/40 border border-emerald-500/30 flex items-center justify-between">
            <div>
                <p class="text-xs font-black uppercase tracking-widest text-emerald-300">SIAP KASIR (POS)</p>
                <p class="text-xl font-black text-white mt-0.5">Rp {{ number_format($siapBayarTotal, 0, ',', '.') }}</p>
            </div>
            <span class="px-3 py-1.5 rounded-xl bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 font-mono text-xs font-black">{{ $listSelesai->count() }} Unit</span>
        </div>
    </div>
</div>
