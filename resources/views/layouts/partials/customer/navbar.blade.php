@php
    $authUser = \Illuminate\Support\Facades\Auth::guard('customer')->user() ?? \Illuminate\Support\Facades\Auth::user();
    $displayName = $authUser?->name ?? 'Pelanggan';
    $initials = $authUser?->initials ?? strtoupper(mb_substr($displayName, 0, 2));
    $roleLabel = $authUser?->role_badge_label ?? 'Pelanggan Terdaftar';
    $memberCode = $authUser?->member_code ?? ('#ABG-' . str_pad((string) ($authUser?->id ?? 0), 4, '0', STR_PAD_LEFT));
    $phoneDisplay = $authUser?->phone_number ?? $authUser?->phone ?? null;

    $menus = [
        ['label' => 'Dashboard', 'route' => 'customer.dashboard', 'active' => ['customer.dashboard']],
        ['label' => 'Garasi Profil', 'route' => 'customer.garasi', 'active' => ['customer.garasi*', 'customer.kendaraan*']],
        ['label' => 'Layanan', 'route' => 'customer.layanan', 'active' => ['customer.layanan*', 'customer.booking*']],
        ['label' => 'Riwayat', 'route' => 'customer.riwayat', 'active' => ['customer.riwayat*']],
        ['label' => 'Pusat Bantuan', 'route' => 'customer.bantuan', 'active' => ['customer.bantuan*']],
    ];
@endphp

<header class="bg-white/95 backdrop-blur-md border-b border-slate-200 sticky top-0 z-40 shadow-2xs">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between min-h-[68px] py-1.5 gap-2 sm:gap-4">

            {{-- Brand Logo Resmi --}}
            <a href="{{ route('customer.dashboard') }}" class="flex items-center gap-2.5 sm:gap-3 shrink-0 group min-h-[44px]">
                <img src="{{ asset('images/Logo Bengkel.png') }}"
                     alt="Auto Barito Garage"
                     class="h-9 sm:h-10 w-auto object-contain group-hover:scale-105 transition-transform duration-300">
                <div class="hidden sm:block border-l border-slate-200 pl-3 leading-tight">
                    <span class="block text-xs sm:text-sm font-black tracking-tight text-slate-900">AUTO BARITO GARAGE</span>
                    <span class="block text-[11px] font-bold uppercase tracking-widest text-blue-600">Customer Portal</span>
                </div>
            </a>

            {{-- Menu Navigasi Desktop --}}
            <nav class="hidden md:flex items-center gap-1.5" aria-label="Navigasi Utama Pelanggan">
                @foreach($menus as $menu)
                    @php $isActive = request()->routeIs(...$menu['active']); @endphp
                    <a href="{{ route($menu['route']) }}"
                       @if($isActive) aria-current="page" @endif
                       class="min-h-[42px] px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold inline-flex items-center transition {{ $isActive ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-700 hover:text-slate-950 hover:bg-slate-100' }}">
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            </nav>

            {{-- Profil Akun Pelanggan + Tombol Keluar --}}
            <div class="flex items-center gap-2 sm:gap-3">
                <div class="relative pr-2 sm:pr-3 border-r border-slate-200" id="customerProfileDropdownWrapper">
                    <button
                        type="button"
                        id="customerProfileTrigger"
                        onclick="toggleCustomerProfileMenu()"
                        aria-haspopup="true"
                        aria-expanded="false"
                        aria-controls="customerProfileDropdown"
                        title="Klik untuk membuka Profil Akun & Data Registrasi Anda"
                        class="min-h-[46px] flex items-center gap-2.5 px-2.5 py-1.5 rounded-xl border border-transparent hover:border-slate-200 hover:bg-slate-100 transition text-right group cursor-pointer focus:outline-none focus:ring-2 focus:ring-blue-500/40 {{ request()->routeIs('customer.profil*') ? 'bg-blue-50/80 border-blue-200' : '' }}"
                    >
                        <div class="text-right">
                            <p class="flex items-center justify-end gap-1.5 text-xs sm:text-sm font-extrabold text-slate-900 group-hover:text-blue-700 leading-none transition">
                                <span class="max-w-[96px] sm:max-w-[165px] truncate">{{ $displayName }}</span>
                                <svg id="customerProfileChevron" class="w-4 h-4 text-slate-500 group-hover:text-blue-600 shrink-0 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </p>
                            <p class="hidden sm:block text-xs font-bold text-blue-600 mt-1">
                                Profil Akun • {{ $roleLabel }}
                            </p>
                        </div>

                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-slate-900 text-white flex items-center justify-center font-black text-xs sm:text-sm shadow-sm ring-2 ring-blue-500/30 group-hover:ring-blue-500 shrink-0 transition">
                            {{ $initials }}
                        </div>
                    </button>

                    <div
                        id="customerProfileDropdown"
                        role="menu"
                        aria-labelledby="customerProfileTrigger"
                        class="hidden absolute right-0 mt-2.5 w-[calc(100vw-2rem)] max-w-80 sm:w-80 bg-white rounded-2xl shadow-2xl shadow-slate-900/20 border border-slate-200 overflow-hidden z-50"
                    >
                        <div class="p-4 bg-gradient-to-br from-slate-900 via-slate-800 to-blue-950 text-white">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs font-mono uppercase tracking-widest text-cyan-300 font-bold">
                                    MEMBER {{ $memberCode }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span> Aktif
                                </span>
                            </div>
                            <p class="text-base font-black truncate">{{ $displayName }}</p>
                            <p class="text-xs sm:text-sm text-slate-200 truncate mt-0.5">{{ $authUser?->email }}</p>
                            @if (!empty($phoneDisplay))
                                <p class="text-xs font-mono text-cyan-200 mt-1">{{ $phoneDisplay }}</p>
                            @endif
                        </div>

                        <div class="p-2.5">
                            <a href="{{ route('customer.profil') }}"
                               role="menuitem"
                               class="min-h-[52px] flex items-center gap-3.5 px-3.5 py-3 rounded-xl text-sm font-bold text-slate-800 hover:bg-blue-50 hover:text-blue-700 transition {{ request()->routeIs('customer.profil*') ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-200' : '' }}">
                                <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                    </svg>
                                </div>
                                <div class="leading-snug">
                                    <span class="block font-black text-slate-900">Profil Pelanggan & Akun</span>
                                    <span class="block text-xs text-slate-600 font-medium mt-0.5">Lihat data registrasi, ubah nama & sandi</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Tombol Logout --}}
                <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                    @csrf
                    <input type="hidden" name="guard" value="customer">
                    <button type="submit"
                            class="min-h-[44px] inline-flex items-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-xl text-xs sm:text-sm font-extrabold text-slate-700 hover:text-red-600 hover:bg-red-50 border border-slate-200 transition cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Menu Navigasi Mobile & Tablet (< md) --}}
        <nav class="flex md:hidden items-center gap-2 overflow-x-auto pb-2.5 pt-2 border-t border-slate-100" aria-label="Navigasi Mobile Pelanggan">
            @foreach($menus as $menu)
                @php $isActive = request()->routeIs(...$menu['active']); @endphp
                <a href="{{ route($menu['route']) }}"
                   @if($isActive) aria-current="page" @endif
                   class="whitespace-nowrap min-h-[42px] px-3.5 py-2 rounded-xl text-xs font-extrabold inline-flex items-center transition {{ $isActive ? 'bg-slate-900 text-white shadow-2xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200/80' }}">
                    {{ $menu['label'] }}
                </a>
            @endforeach
        </nav>
    </div>
</header>

<script>
    function toggleCustomerProfileMenu(forceState = null) {
        const dropdown = document.getElementById('customerProfileDropdown');
        const trigger = document.getElementById('customerProfileTrigger');
        const chevron = document.getElementById('customerProfileChevron');
        if (!dropdown || !trigger) return;

        const shouldOpen = forceState !== null ? forceState : dropdown.classList.contains('hidden');
        dropdown.classList.toggle('hidden', !shouldOpen);
        trigger.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
        if (chevron) {
            chevron.classList.toggle('rotate-180', shouldOpen);
        }
    }

    document.addEventListener('click', function (event) {
        const wrapper = document.getElementById('customerProfileDropdownWrapper');
        if (!wrapper) return;
        if (!wrapper.contains(event.target)) {
            toggleCustomerProfileMenu(false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            toggleCustomerProfileMenu(false);
        }
    });
</script>
