@php
    $telemetry             = \App\Services\SuperAdmin\CommandCenterService::getSidebarTelemetry();
    $pendingSosSidebar     = $telemetry['pendingSos'];
    $pendingPaymentSidebar = $telemetry['pendingPayment'];
    $workshopStatusSidebar = $telemetry['workshopStatus'];

    $menus = [
        [
            'num'         => '01',
            'label'       => 'Dashboard',
            'sub'         => 'Ringkasan Eksekutif',
            'route'       => 'superadmin.dashboard',
            'match'       => 'superadmin.dashboard*',
            'badge'       => null,
            'badge_class' => '',
            'icon'        => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>',
        ],
        [
            'num'         => '02',
            'label'       => 'Monitoring Aktivitas',
            'sub'         => 'Pit, Wash & SPK Live',
            'route'       => 'superadmin.monitoring',
            'match'       => 'superadmin.monitoring*',
            'badge'       => $pendingSosSidebar > 0 ? $pendingSosSidebar . ' S.O.S' : null,
            'badge_class' => 'bg-rose-600 text-white animate-pulse',
            'icon'        => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>',
        ],
        [
            'num'         => '03',
            'label'       => 'Kuota Harian',
            'sub'         => 'Kapasitas Pit & Slot',
            'route'       => 'superadmin.kuota',
            'match'       => 'superadmin.kuota*',
            'badge'       => null,
            'badge_class' => '',
            'icon'        => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
        ],
        [
            'num'         => '04',
            'label'       => 'Data Pengguna',
            'sub'         => 'Admin, Kasir & Klien',
            'route'       => 'superadmin.pengguna',
            'match'       => 'superadmin.pengguna*',
            'badge'       => null,
            'badge_class' => '',
            'icon'        => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>',
        ],
        [
            'num'         => '05',
            'label'       => 'Data Kendaraan',
            'sub'         => 'Master Unit & Nopol',
            'route'       => 'superadmin.kendaraan',
            'match'       => 'superadmin.kendaraan*',
            'badge'       => null,
            'badge_class' => '',
            'icon'        => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/>',
        ],
        [
            'num'         => '06',
            'label'       => 'Manajemen Transaksi',
            'sub'         => 'Invoice & Audit Lock',
            'route'       => 'superadmin.transaksi',
            'match'       => 'superadmin.transaksi*',
            'badge'       => $pendingPaymentSidebar > 0 ? $pendingPaymentSidebar . ' VERIF' : null,
            'badge_class' => 'bg-amber-400 text-slate-950 animate-pulse',
            'icon'        => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
        ],
        [
            'num'         => '07',
            'label'       => 'Laporan & Audit',
            'sub'         => 'Omzet, Grafik & Log',
            'route'       => 'superadmin.laporan',
            'match'       => 'superadmin.laporan*',
            'badge'       => null,
            'badge_class' => '',
            'icon'        => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
        ],
    ];
@endphp

<aside id="superadminSidebar"
       class="fixed inset-y-0 left-0 z-40 w-72 bg-gradient-to-b from-[#110F0B] via-[#090B10] to-[#06070B] text-slate-200 border-r border-amber-500/25 flex flex-col transition-transform duration-200 -translate-x-full lg:translate-x-0 shadow-[16px_0_45px_-12px_rgba(15,23,42,0.35)]">

    {{-- CREST SHOWCASE LOGO RESMI BENGKEL (OBSIDIAN DARK + ROYAL GOLD) --}}
    <div class="relative px-4 pt-5 pb-4 border-b border-amber-500/20 bg-gradient-to-b from-[#1B160D] via-[#100E0B] to-transparent overflow-hidden">
        <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-amber-600 via-yellow-300 to-amber-500"></div>
        <div class="absolute top-3 left-1/2 -translate-x-1/2 w-36 h-36 rounded-full bg-amber-400/20 blur-2xl pointer-events-none"></div>

        <button type="button" onclick="toggleSuperadminSidebar()"
                class="lg:hidden absolute top-3 right-3 text-amber-300 hover:text-white p-1.5 rounded-lg bg-white/5 border border-amber-400/20 z-20 cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>

        <a href="{{ route('superadmin.dashboard') }}" class="flex flex-col items-center text-center group relative z-10">
            <div class="w-24 h-24 rounded-2xl bg-white p-1.5 flex items-center justify-center shadow-[0_8px_30px_rgba(245,158,11,0.38)] ring-2 ring-amber-400 group-hover:ring-yellow-300 group-hover:scale-[1.03] transition duration-200 overflow-hidden">
                <img src="{{ asset('images/Logo Bengkel.png') }}"
                     alt="Logo Resmi Auto Barito Garage"
                     class="w-full h-full object-contain contrast-[1.05]">
            </div>

            <div class="mt-3">
                <div class="font-hud text-[16px] font-bold tracking-[0.08em] text-white leading-tight group-hover:text-amber-300 transition">
                    AUTO BARITO GARAGE
                </div>
                <div class="mt-1.5 inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-amber-400/15 border border-amber-400/40 text-[9.5px] font-mono font-extrabold tracking-[0.16em] text-amber-300 uppercase shadow-[0_0_15px_rgba(251,191,36,0.18)]">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                    CENTRAL COMMAND
                </div>
            </div>
        </a>
    </div>

    {{-- Section Header: System Modules --}}
    <div class="px-5 pt-4 pb-2 flex items-center justify-between">
        <span class="text-[10px] font-mono font-extrabold uppercase tracking-[0.18em] text-amber-200/55">SYSTEM MODULES</span>
        <span class="flex items-center gap-1.5 text-[9px] font-mono font-extrabold text-emerald-300 bg-emerald-500/15 px-2.5 py-0.5 rounded-full border border-emerald-400/35">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
            ONLINE
        </span>
    </div>

    {{-- Navigation 01 - 07 --}}
    <nav class="flex-1 px-3 py-1.5 space-y-1.5 overflow-y-auto">
        @foreach ($menus as $menu)
            @php
                $isActive = request()->routeIs($menu['match']);
                $href = Route::has($menu['route']) ? route($menu['route']) : '#';
            @endphp
            <a href="{{ $href }}"
               class="group relative flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 border overflow-hidden
               {{ $isActive
                    ? 'bg-gradient-to-r from-amber-400 via-amber-500 to-yellow-500 text-slate-950 border-yellow-300 shadow-[0_8px_24px_-6px_rgba(245,158,11,0.55)]'
                    : 'bg-white/[0.02] text-slate-300 hover:bg-amber-400/[0.08] hover:text-amber-200 border-white/[0.05] hover:border-amber-400/30' }}">

                @if ($isActive)
                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-slate-950"></span>
                @endif

                <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[11px] font-mono font-black tracking-tight shrink-0 transition-all border
                    {{ $isActive
                        ? 'bg-slate-950 text-amber-300 border-slate-900 shadow-2xs'
                        : 'bg-amber-400/10 text-amber-300 border-amber-400/25 group-hover:bg-amber-400/20 group-hover:border-amber-400/50' }}">
                    {{ $menu['num'] }}
                </span>

                <svg class="w-4 h-4 shrink-0 transition-colors {{ $isActive ? 'text-slate-950' : 'text-slate-400 group-hover:text-amber-300' }}"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    {!! $menu['icon'] !!}
                </svg>

                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-1.5">
                        <div class="text-xs font-extrabold truncate leading-tight {{ $isActive ? 'text-slate-950 font-black' : 'text-slate-200 group-hover:text-amber-200' }}">
                            {{ $menu['num'] }}. {{ $menu['label'] }}
                        </div>
                        @if (!empty($menu['badge']))
                            <span class="px-1.5 py-0.5 rounded font-mono text-[9px] font-black shrink-0 {{ $menu['badge_class'] }}">
                                {{ $menu['badge'] }}
                            </span>
                        @endif
                    </div>
                    <div class="text-[10px] truncate mt-0.5 {{ $isActive ? 'text-slate-900/85 font-semibold' : 'text-slate-500 group-hover:text-slate-400' }}">
                        {{ $menu['sub'] }}
                    </div>
                </div>
            </a>
        @endforeach
    </nav>

    {{-- Bottom Console Dock --}}
    <div class="p-3.5 border-t border-amber-500/20 space-y-2.5 bg-[#050609]">
        <div class="px-3 py-2 rounded-xl bg-amber-400/[0.05] border border-amber-400/25 flex items-center justify-between text-[10px]">
            <div>
                <div class="font-mono font-extrabold {{ $workshopStatusSidebar['is_open'] ? 'text-emerald-300' : 'text-rose-400' }} tracking-wider">
                    {{ $workshopStatusSidebar['status_label'] }}
                </div>
                <div class="text-slate-400 mt-0.5 font-mono text-[9.5px]">{{ $workshopStatusSidebar['jadwal_text'] }}</div>
            </div>
            <span class="w-2.5 h-2.5 rounded-full {{ $workshopStatusSidebar['is_open'] ? 'bg-emerald-400 shadow-[0_0_8px_#34d399]' : 'bg-rose-500 shadow-[0_0_8px_#f43f5e]' }}"></span>
        </div>

        <a href="{{ route('kasir.dashboard') }}" target="_blank" rel="noopener"
           title="Membuka Konsol Kasir POS dalam Mode Supervisi SuperAdmin"
           class="flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-amber-500/20 to-yellow-500/10 hover:from-amber-500/30 hover:to-yellow-500/20 border border-amber-400/45 text-xs font-extrabold text-amber-200 shadow-[0_0_20px_rgba(245,158,11,0.15)] transition group">
            <span class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                Konsol Kasir POS (Supervisi)
            </span>
            <svg class="w-4 h-4 text-amber-300 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
        </a>

        <div class="flex items-center justify-between text-[10px] text-slate-400 px-1 pt-0.5">
            <div>
                <div class="font-extrabold text-slate-300 tracking-wider">TELEMETRY NODE</div>
                <div class="font-mono text-amber-300/60">ABG-CORE-01 // LIVE</div>
            </div>
            <span class="px-2 py-0.5 rounded-md bg-amber-400/15 text-amber-300 font-mono font-extrabold border border-amber-400/35">
                OPTIMAL
            </span>
        </div>
    </div>
</aside>
