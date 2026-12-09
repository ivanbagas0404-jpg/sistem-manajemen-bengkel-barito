<div class="rounded-3xl bg-gradient-to-br from-[#14100A] via-[#0B0F19] to-[#111827] border border-amber-500/35 p-6 lg:p-7 text-white shadow-[0_20px_50px_-15px_rgba(15,23,42,0.45)] relative overflow-hidden">
    <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-amber-500 via-yellow-300 to-amber-500"></div>
    <div class="absolute -right-14 -top-14 w-64 h-64 rounded-full bg-amber-400/15 blur-3xl pointer-events-none"></div>
    <div class="absolute -left-14 -bottom-14 w-56 h-56 rounded-full bg-blue-500/10 blur-3xl pointer-events-none"></div>

    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 relative z-10">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-400/15 border border-amber-400/40 text-amber-300 font-mono text-[10px] font-extrabold tracking-widest uppercase">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                <span>MODUL 04 • IDENTITY & ACCESS GOVERNANCE</span>
            </div>
            <h1 class="font-hud text-2xl sm:text-3xl font-bold tracking-wide text-white mt-2.5">
                Manajemen Otoritas & Data Pengguna
            </h1>
            <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl leading-relaxed">
                Pusat kendali hak akses <span class="text-amber-300 font-bold">Super Admin</span>, <span class="text-blue-300 font-bold">Kasir POS</span>, dan <span class="text-emerald-300 font-bold">Pelanggan VIP</span>. Setiap perubahan peran, reset sandi, maupun suspensi langsung tercatat ke <span class="font-mono text-amber-200">Forensic Audit Log</span>.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('superadmin.pengguna.export') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-amber-200 border border-amber-400/40 font-extrabold text-xs transition">
                <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                <span>Export CSV</span>
            </a>
            <button type="button" onclick="openCreateUserModal()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-400 via-amber-500 to-yellow-500 hover:from-amber-300 hover:to-yellow-400 text-slate-950 font-black text-xs shadow-[0_8px_25px_-5px_rgba(245,158,11,0.55)] transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Pengguna Baru</span>
            </button>
        </div>
    </div>
</div>

{{-- 5 Interactive KPI Cards (Klik untuk Filter Cepat) --}}
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5 mt-5">
    <a href="{{ route('superadmin.pengguna', ['role' => 'all', 'status' => 'all']) }}"
       class="lux-card rounded-2xl p-4 border transition hover:-translate-y-0.5 {{ $roleFilter === 'all' && $statusFilter === 'all' ? 'border-slate-900 ring-2 ring-slate-900/10' : 'border-slate-200/80' }}">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold text-slate-500 uppercase tracking-wider">TOTAL AKUN</span>
            <span class="w-2 h-2 rounded-full bg-slate-800"></span>
        </div>
        <div class="text-2xl font-hud font-bold text-slate-900 mt-1">{{ number_format($stats['total']) }}</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Seluruh entitas terdaftar</div>
    </a>

    <a href="{{ route('superadmin.pengguna', ['role' => 'superadmin']) }}"
       class="lux-card rounded-2xl p-4 border transition hover:-translate-y-0.5 bg-amber-50/35 {{ $roleFilter === 'superadmin' ? 'border-amber-500 ring-2 ring-amber-400/30' : 'border-amber-200' }}">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold text-amber-800 uppercase tracking-wider">SUPER ADMIN</span>
            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
        </div>
        <div class="text-2xl font-hud font-bold text-amber-950 mt-1">{{ number_format($stats['superadmin']) }}</div>
        <div class="text-[11px] text-amber-800 mt-0.5">Otoritas penuh pusat</div>
    </a>

    <a href="{{ route('superadmin.pengguna', ['role' => 'kasir']) }}"
       class="lux-card rounded-2xl p-4 border transition hover:-translate-y-0.5 bg-blue-50/35 {{ $roleFilter === 'kasir' ? 'border-blue-500 ring-2 ring-blue-400/30' : 'border-blue-200' }}">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold text-blue-800 uppercase tracking-wider">KASIR & FRONTDESK</span>
            <span class="w-2 h-2 rounded-full bg-blue-600"></span>
        </div>
        <div class="text-2xl font-hud font-bold text-blue-950 mt-1">{{ number_format($stats['kasir']) }}</div>
        <div class="text-[11px] text-blue-800 mt-0.5">Operator POS & SPK</div>
    </a>

    <a href="{{ route('superadmin.pengguna', ['role' => 'customer']) }}"
       class="lux-card rounded-2xl p-4 border transition hover:-translate-y-0.5 bg-emerald-50/35 {{ $roleFilter === 'customer' ? 'border-emerald-500 ring-2 ring-emerald-400/30' : 'border-emerald-200' }}">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold text-emerald-800 uppercase tracking-wider">PELANGGAN VIP</span>
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
        </div>
        <div class="text-2xl font-hud font-bold text-emerald-950 mt-1">{{ number_format($stats['customer']) }}</div>
        <div class="text-[11px] text-emerald-800 mt-0.5">Akun portal & walk-in</div>
    </a>

    <a href="{{ route('superadmin.pengguna', ['status' => 'suspended']) }}"
       class="lux-card rounded-2xl p-4 border transition hover:-translate-y-0.5 bg-rose-50/35 col-span-2 sm:col-span-1 {{ $statusFilter === 'suspended' ? 'border-rose-500 ring-2 ring-rose-400/30' : 'border-rose-200' }}">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold text-rose-800 uppercase tracking-wider">SUSPENDED</span>
            <span class="w-2 h-2 rounded-full bg-rose-600"></span>
        </div>
        <div class="text-2xl font-hud font-bold text-rose-950 mt-1">{{ number_format($stats['suspended']) }}</div>
        <div class="text-[11px] text-rose-800 mt-0.5">Akses diblokir sementara</div>
    </a>
</div>
