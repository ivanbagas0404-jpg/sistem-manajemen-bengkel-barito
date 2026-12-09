<div class="lux-card rounded-2xl p-4 border border-slate-200/80 mt-5">
    <form method="GET" action="{{ route('superadmin.pengguna') }}" class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        {{-- Filter Tabs Role --}}
        <div class="flex flex-wrap items-center gap-1.5">
            @php
                $roleTabs = [
                    'all'        => ['label' => 'Semua Akun', 'count' => $stats['total']],
                    'superadmin' => ['label' => 'Super Admin', 'count' => $stats['superadmin']],
                    'kasir'      => ['label' => 'Kasir POS', 'count' => $stats['kasir']],
                    'customer'   => ['label' => 'Pelanggan', 'count' => $stats['customer']],
                ];
            @endphp
            @foreach ($roleTabs as $key => $tab)
                <a href="{{ route('superadmin.pengguna', array_merge(request()->except('page'), ['role' => $key])) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-extrabold transition inline-flex items-center gap-1.5 border
                   {{ $roleFilter === $key
                        ? 'bg-slate-950 text-amber-300 border-slate-900 shadow-xs'
                        : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                    <span>{{ $tab['label'] }}</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono {{ $roleFilter === $key ? 'bg-amber-400/20 text-amber-300' : 'bg-slate-200 text-slate-700' }}">
                        {{ $tab['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        {{-- Search, Status & Sort Controls --}}
        <div class="flex flex-wrap items-center gap-2">
            <select name="status" onchange="this.form.submit()"
                    class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs font-bold text-slate-800 focus:outline-none focus:border-amber-500">
                <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Status: Semua</option>
                <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Status: Aktif</option>
                <option value="suspended" {{ $statusFilter === 'suspended' ? 'selected' : '' }}>Status: Suspended</option>
            </select>

            <select name="sort" onchange="this.form.submit()"
                    class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs font-bold text-slate-800 focus:outline-none focus:border-amber-500">
                <option value="hierarchy" {{ $sortBy === 'hierarchy' ? 'selected' : '' }}>Urut: Hierarki Peran</option>
                <option value="newest" {{ $sortBy === 'newest' ? 'selected' : '' }}>Urut: Terbaru Mendaftar</option>
                <option value="most_spk" {{ $sortBy === 'most_spk' ? 'selected' : '' }}>Urut: SPK Terbanyak</option>
                <option value="most_units" {{ $sortBy === 'most_units' ? 'selected' : '' }}>Urut: Armada Terbanyak</option>
                <option value="name_asc" {{ $sortBy === 'name_asc' ? 'selected' : '' }}>Urut: Nama (A–Z)</option>
            </select>

            <div class="relative flex-1 sm:w-64">
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari nama, email, HP, #ABG..."
                       class="w-full pl-3.5 pr-8 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs font-bold text-slate-900 focus:outline-none focus:border-amber-500">
                @if ($search !== '')
                    <a href="{{ route('superadmin.pengguna', ['role' => $roleFilter, 'status' => $statusFilter]) }}"
                       class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-xs font-black">✕</a>
                @endif
            </div>

            <button type="submit"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold transition cursor-pointer">
                Terapkan
            </button>
        </div>
    </form>
</div>
