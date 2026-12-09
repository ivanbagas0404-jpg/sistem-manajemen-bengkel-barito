@php
    $authUser = \Illuminate\Support\Facades\Auth::guard('customer')->user() ?? \Illuminate\Support\Facades\Auth::user();
    $displayName = $authUser?->name ?? 'Pelanggan';
    $initials = $authUser?->initials ?? strtoupper(substr($displayName, 0, 2));
    $roleLabel = $authUser?->role_badge_label ?? 'Pelanggan Terdaftar';
    $memberCode = $authUser?->member_code ?? '#ABG-0000';

    $menus = [
        ['label' => 'Dashboard', 'route' => 'customer.dashboard', 'active' => ['customer.dashboard']],
        ['label' => 'Garasi Profil', 'route' => 'customer.garasi', 'active' => ['customer.garasi*', 'customer.kendaraan*']],
        ['label' => 'Layanan', 'route' => 'customer.layanan', 'active' => ['customer.layanan*', 'customer.booking*']],
        ['label' => 'Riwayat', 'route' => 'customer.riwayat', 'active' => ['customer.riwayat*']],
        ['label' => 'Pusat Bantuan', 'route' => 'customer.bantuan', 'active' => ['customer.bantuan*']],
    ];
@endphp

<header class="bg-white/95 backdrop-blur-md border-b border-slate-200 sticky top-0 z-40">
    {{-- Garis Aksen Kecepatan Atas --}}
    <div class="h-1 w-full bg-gradient-to-r from-slate-900 via-blue-600 to-orange-500"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 gap-2 sm:gap-4">

            {{-- Brand Logo Resmi --}}
            <a href="{{ route('customer.dashboard') }}" class="flex items-center gap-2.5 sm:gap-3 shrink-0 group">
                <img src="{{ asset('images/Logo Bengkel.png') }}"
                     alt="Auto Barito Garage"
                     class="h-9 sm:h-10 w-auto object-contain group-hover:scale-105 transition-transform duration-300">
                <div class="hidden sm:block border-l border-slate-200 pl-3 leading-tight">
                    <span class="block text-xs font-extrabold tracking-tight text-slate-900">AUTO BARITO GARAGE</span>
                    <span class="block text-[10px] font-bold uppercase tracking-widest text-blue-600">Customer Portal</span>
                </div>
            </a>

            {{-- Menu Navigasi Desktop --}}
            <nav class="hidden md:flex items-center gap-1">
                @foreach($menus as $menu)
                    @php $isActive = request()->routeIs(...$menu['active']); @endphp
                    <a href="{{ route($menu['route']) }}"
                       class="px-3.5 py-2 rounded-lg text-xs font-bold transition {{ $isActive ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            </nav>

            {{-- Profil User (Klik-able Mobile & Desktop) + Tombol Logout --}}
            <div class="flex items-center gap-2 sm:gap-3">
                <div class="relative pr-2 sm:pr-3 border-r border-slate-200" id="customerProfileDropdownWrapper">
                    <button
                        type="button"
                        id="customerProfileTrigger"
                        onclick="toggleCustomerProfileMenu()"
                        aria-expanded="false"
                        title="Klik untuk melihat & mengubah profil akun Anda"
                        class="flex items-center gap-2 sm:gap-2.5 px-1.5 sm:px-2 py-1 rounded-xl hover:bg-slate-100 transition text-right group cursor-pointer focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                    >
                        <div class="text-right">
                            <p class="flex items-center justify-end gap-1 text-xs font-bold text-slate-900 group-hover:text-blue-600 leading-none transition">
                                <span class="max-w-[92px] sm:max-w-[160px] truncate">{{ $displayName }}</span>
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 group-hover:text-blue-600 shrink-0 transition"></i>
                            </p>
                            <p class="hidden sm:block text-[11px] font-semibold text-emerald-600 mt-1">
                                {{ $roleLabel }}
                            </p>
                        </div>

                        <div class="w-8 h-8 rounded-full bg-slate-900 text-white flex items-center justify-center font-bold text-xs shadow-sm ring-2 ring-transparent group-hover:ring-blue-500/40 shrink-0 transition">
                            {{ $initials }}
                        </div>
                    </button>

                    {{-- Dropdown Menu Profil Pelanggan (Responsif di Semua Layar) --}}
                    <div
                        id="customerProfileDropdown"
                        class="hidden absolute right-0 mt-2.5 w-[calc(100vw-2rem)] max-w-72 sm:w-72 bg-white rounded-2xl shadow-xl shadow-slate-900/15 border border-slate-200/90 overflow-hidden z-50"
                    >
                        {{-- Ringkasan Identitas Akun --}}
                        <div class="p-4 bg-gradient-to-br from-slate-900 via-slate-800 to-blue-950 text-white">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[10px] font-mono uppercase tracking-widest text-blue-300 font-semibold">
                                    MEMBER {{ $memberCode }}
                                </span>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Aktif
                                </span>
                            </div>
                            <p class="text-sm font-extrabold truncate">{{ $displayName }}</p>
                            <p class="text-xs text-slate-300 truncate mt-0.5">{{ $authUser?->email }}</p>
                            @if (!empty($authUser?->phone))
                                <p class="text-[11px] font-mono text-slate-300 mt-1">{{ $authUser->phone }}</p>
                            @endif
                        </div>

                        {{-- Pilihan Menu Profil --}}
                        <div class="p-2 space-y-1">
                            <a href="{{ route('customer.profil') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition {{ request()->routeIs('customer.profil*') ? 'bg-blue-50 text-blue-700' : '' }}">
                                <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                                    <i data-lucide="user-cog" class="w-4 h-4"></i>
                                </div>
                                <div class="leading-tight">
                                    <span class="block font-bold text-slate-900">Profil & Data Registrasi</span>
                                    <span class="block text-[11px] text-slate-500 font-normal mt-0.5">Cek data daftar & ubah nama</span>
                                </div>
                            </a>

                            <a href="{{ route('customer.garasi') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-700 hover:bg-slate-100 transition {{ request()->routeIs('customer.garasi*') ? 'bg-slate-100' : '' }}">
                                <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                                    <i data-lucide="car" class="w-4 h-4"></i>
                                </div>
                                <div class="leading-tight">
                                    <span class="block font-bold text-slate-900">Garasi Kendaraan</span>
                                    <span class="block text-[11px] text-slate-500 font-normal mt-0.5">Kelola plat & unit kendaraan</span>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Tombol Logout (Khusus Guard Customer) --}}
                <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                    @csrf
                    <input type="hidden" name="guard" value="customer">
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg text-xs font-bold text-slate-600 hover:text-red-600 hover:bg-red-50 border border-slate-200 transition cursor-pointer">
                        <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Menu Navigasi Mobile & Tablet (< md) --}}
        <nav class="flex md:hidden items-center gap-1.5 overflow-x-auto pb-2.5 pt-1.5 border-t border-slate-100">
            @foreach($menus as $menu)
                @php $isActive = request()->routeIs(...$menu['active']); @endphp
                <a href="{{ route($menu['route']) }}"
                   class="whitespace-nowrap px-3 py-1.5 rounded-md text-xs font-semibold transition {{ $isActive ? 'bg-slate-900 text-white shadow-2xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70' }}">
                    {{ $menu['label'] }}
                </a>
            @endforeach
        </nav>
    </div>
</header>

<script>
    function toggleCustomerProfileMenu() {
        const dropdown = document.getElementById('customerProfileDropdown');
        const trigger = document.getElementById('customerProfileTrigger');
        if (!dropdown || !trigger) return;

        const isHidden = dropdown.classList.contains('hidden');
        dropdown.classList.toggle('hidden');
        trigger.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
    }

    document.addEventListener('click', function (event) {
        const wrapper = document.getElementById('customerProfileDropdownWrapper');
        const dropdown = document.getElementById('customerProfileDropdown');
        const trigger = document.getElementById('customerProfileTrigger');
        if (!wrapper || !dropdown || !trigger) return;

        if (!wrapper.contains(event.target)) {
            dropdown.classList.add('hidden');
            trigger.setAttribute('aria-expanded', 'false');
        }
    });
</script>
