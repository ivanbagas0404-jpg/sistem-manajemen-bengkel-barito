<div class="rounded-3xl bg-gradient-to-br from-[#14100A] via-[#0B0F19] to-[#111827] border border-amber-500/35 p-6 lg:p-7 text-white shadow-[0_20px_50px_-15px_rgba(15,23,42,0.45)] relative overflow-hidden">
    <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-amber-500 via-yellow-300 to-amber-500"></div>
    <div class="absolute -right-14 -top-14 w-64 h-64 rounded-full bg-amber-400/15 blur-3xl pointer-events-none"></div>

    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 relative z-10">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-400/15 border border-amber-400/40 text-amber-300 font-mono text-[10px] font-extrabold tracking-widest uppercase">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                <span>MODUL 05 • 3D FLEET SHOWROOM & AI SPEC DECODER</span>
            </div>
            <h1 class="font-hud text-2xl sm:text-3xl font-bold tracking-wide text-white mt-2.5">
                Master Data Kendaraan & Kategori Roda
            </h1>
            <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl leading-relaxed">
                Dilengkapi <span class="text-cyan-300 font-bold">Realistic 3D Garage Showroom + Buka Kap Mesin</span>, <span class="text-amber-300 font-bold">AI Workshop Spec & Oil Decoder</span>, serta sinkronisasi tarif <span class="font-mono text-emerald-300">Kasir POS</span>.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" onclick="openAiSpecModal()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500/25 to-blue-600/25 hover:from-cyan-500/35 hover:to-blue-600/35 text-cyan-200 border border-cyan-400/50 font-extrabold text-xs shadow-sm transition cursor-pointer">
                <span>🤖 AI Spec & Oil Decoder</span>
            </button>

            <form method="POST" action="{{ route('superadmin.kendaraan.ai_enrich_fleet') }}" class="inline">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-indigo-500/25 hover:bg-indigo-500/35 text-indigo-200 border border-indigo-400/50 font-extrabold text-xs transition cursor-pointer"
                        title="Otomatis lengkapi kode mesin, kode sasis, spesifikasi oli & tipe body seluruh unit terdaftar">
                    <span>✨ AI Lengkapi Semua Unit</span>
                </button>
            </form>

            <a href="{{ route('superadmin.kendaraan.export') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-amber-200 border border-amber-400/40 font-extrabold text-xs transition">
                <span>Export CSV</span>
            </a>

            @if (($stats['unmapped'] ?? 0) > 0)
                <form method="POST" action="{{ route('superadmin.kendaraan.auto_map') }}" class="inline">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 border border-emerald-400/40 font-extrabold text-xs transition cursor-pointer">
                        <span>⚡ Auto-Map ({{ $stats['unmapped'] }})</span>
                    </button>
                </form>
            @endif

            <button type="button" onclick="toggleTipeManager()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-slate-100 border border-white/20 font-extrabold text-xs transition cursor-pointer">
                <span>Master Tipe ({{ $stats['tipes'] }})</span>
            </button>

            <button type="button" onclick="openVehicleDrawer()"
                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-400 via-amber-500 to-yellow-500 hover:from-amber-300 hover:to-yellow-400 text-slate-950 font-black text-xs shadow-[0_8px_25px_-5px_rgba(245,158,11,0.55)] transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                <span>Registrasi Unit Baru</span>
            </button>
        </div>
    </div>

    {{-- View Mode Switcher Bar --}}
    <div class="mt-5 pt-4 border-t border-white/10 flex flex-wrap items-center justify-between gap-3 relative z-10">
        <div class="inline-flex items-center p-1 rounded-2xl bg-black/50 border border-white/15">
            <button type="button" id="btnModeTable" onclick="switchFleetViewMode('table')"
                    class="px-4 py-2 rounded-xl bg-amber-400 text-slate-950 font-extrabold text-xs transition cursor-pointer">
                📋 Daftar Tabel Armada
            </button>
            <button type="button" id="btnModeShowroom" onclick="switchFleetViewMode('showroom')"
                    class="px-4 py-2 rounded-xl text-slate-300 hover:text-white font-extrabold text-xs transition cursor-pointer flex items-center gap-1.5">
                <span>🎮 3D Garage Showroom (Realistic)</span>
                <span class="px-1.5 py-0.5 rounded bg-cyan-400/20 text-cyan-300 font-mono text-[9px] border border-cyan-400/40">360°</span>
            </button>
        </div>

        <div class="text-[11px] font-mono text-slate-400">
            Tips: Di mode 3D, klik <span class="text-emerald-300 font-bold">🔧 Buka Kap Mesin</span> untuk melihat mesin sesuai tipe unit pelanggan!
        </div>
    </div>
</div>

{{-- 5 Interactive KPI Cards --}}
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5 mt-5">
    <a href="{{ route('superadmin.kendaraan', ['roda' => 'all', 'tipe_id' => 'all']) }}"
       class="lux-card rounded-2xl p-4 border transition hover:-translate-y-0.5 {{ $wheelFilter === 'all' && $tipeFilter === 'all' ? 'border-slate-900 ring-2 ring-slate-900/10' : 'border-slate-200/80' }}">
        <div class="text-[10px] font-mono font-extrabold text-slate-500 uppercase tracking-wider">TOTAL UNIT TERDAFTAR</div>
        <div class="text-2xl font-hud font-bold text-slate-900 mt-1">{{ number_format($stats['total']) }}</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Seluruh armada aktif</div>
    </a>

    <a href="{{ route('superadmin.kendaraan', ['roda' => '4']) }}"
       class="lux-card rounded-2xl p-4 border transition hover:-translate-y-0.5 bg-blue-50/35 {{ $wheelFilter === '4' ? 'border-blue-500 ring-2 ring-blue-400/30' : 'border-blue-200' }}">
        <div class="text-[10px] font-mono font-extrabold text-blue-800 uppercase tracking-wider">MOBIL (RODA 4)</div>
        <div class="text-2xl font-hud font-bold text-blue-950 mt-1">{{ number_format($stats['roda4']) }}</div>
        <div class="text-[11px] text-blue-800 mt-0.5">Cuci, Servis & Kombo</div>
    </a>

    <a href="{{ route('superadmin.kendaraan', ['roda' => '2']) }}"
       class="lux-card rounded-2xl p-4 border transition hover:-translate-y-0.5 bg-amber-50/35 {{ $wheelFilter === '2' ? 'border-amber-500 ring-2 ring-amber-400/30' : 'border-amber-200' }}">
        <div class="text-[10px] font-mono font-extrabold text-amber-800 uppercase tracking-wider">MOTOR (RODA 2)</div>
        <div class="text-2xl font-hud font-bold text-amber-950 mt-1">{{ number_format($stats['roda2']) }}</div>
        <div class="text-[11px] text-amber-800 mt-0.5">Cuci Express R2</div>
    </a>

    <a href="{{ route('superadmin.kendaraan', ['tipe_id' => 'unmapped']) }}"
       class="lux-card rounded-2xl p-4 border transition hover:-translate-y-0.5 {{ ($stats['unmapped'] ?? 0) > 0 ? 'bg-rose-50/40 border-rose-200' : 'bg-emerald-50/35 border-emerald-200' }} {{ $tipeFilter === 'unmapped' ? 'ring-2 ring-rose-400/40 border-rose-500' : '' }}">
        <div class="text-[10px] font-mono font-extrabold {{ ($stats['unmapped'] ?? 0) > 0 ? 'text-rose-800' : 'text-emerald-800' }} uppercase tracking-wider">BELUM DIPETAKAN</div>
        <div class="text-2xl font-hud font-bold {{ ($stats['unmapped'] ?? 0) > 0 ? 'text-rose-950' : 'text-emerald-950' }} mt-1">{{ number_format($stats['unmapped'] ?? 0) }}</div>
        <div class="text-[11px] {{ ($stats['unmapped'] ?? 0) > 0 ? 'text-rose-700' : 'text-emerald-700' }} mt-0.5">
            {{ ($stats['unmapped'] ?? 0) > 0 ? 'Klik untuk filter & petakan' : '100% terhubung tarif' }}
        </div>
    </a>

    <button type="button" onclick="toggleTipeManager()"
            class="text-left lux-card rounded-2xl p-4 border border-slate-200/80 transition hover:-translate-y-0.5 col-span-2 sm:col-span-1 cursor-pointer">
        <div class="text-[10px] font-mono font-extrabold text-slate-500 uppercase tracking-wider">MASTER TIPE BODY</div>
        <div class="text-2xl font-hud font-bold text-slate-900 mt-1">{{ number_format($stats['tipes']) }}</div>
        <div class="text-[11px] text-emerald-700 font-bold mt-0.5">Terhubung ke tarif layanan</div>
    </button>
</div>
