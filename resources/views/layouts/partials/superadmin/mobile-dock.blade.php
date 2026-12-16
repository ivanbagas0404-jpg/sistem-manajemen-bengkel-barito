<nav aria-label="Navigasi Cepat Mobile SuperAdmin"
     class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-[#0B0D13]/95 backdrop-blur-lg border-t border-amber-500/35 px-2 py-1.5 flex items-center justify-around text-[10px] font-bold text-slate-300 shadow-2xl">
    <a href="{{ route('superadmin.dashboard') }}"
       class="min-w-[54px] min-h-[44px] flex flex-col items-center justify-center gap-0.5 px-2 py-1 rounded-xl {{ request()->routeIs('superadmin.dashboard*') ? 'text-amber-300 bg-amber-400/15 ring-1 ring-amber-400/40' : 'hover:text-white' }}">
        <span class="font-mono text-[10px] font-black">01</span>
        <span>Dashboard</span>
    </a>
    <a href="{{ route('superadmin.monitoring') }}"
       class="min-w-[54px] min-h-[44px] flex flex-col items-center justify-center gap-0.5 px-2 py-1 rounded-xl {{ request()->routeIs('superadmin.monitoring*') ? 'text-amber-300 bg-amber-400/15 ring-1 ring-amber-400/40' : 'hover:text-white' }}">
        <span class="font-mono text-[10px] font-black">02</span>
        <span>Monitor</span>
    </a>
    <a href="{{ route('superadmin.transaksi') }}"
       class="min-w-[54px] min-h-[44px] flex flex-col items-center justify-center gap-0.5 px-2 py-1 rounded-xl {{ request()->routeIs('superadmin.transaksi*') ? 'text-amber-300 bg-amber-400/15 ring-1 ring-amber-400/40' : 'hover:text-white' }}">
        <span class="font-mono text-[10px] font-black">06</span>
        <span>Transaksi</span>
    </a>
    <a href="{{ route('superadmin.laporan') }}"
       class="min-w-[54px] min-h-[44px] flex flex-col items-center justify-center gap-0.5 px-2 py-1 rounded-xl {{ request()->routeIs('superadmin.laporan*') ? 'text-amber-300 bg-amber-400/15 ring-1 ring-amber-400/40' : 'hover:text-white' }}">
        <span class="font-mono text-[10px] font-black">07</span>
        <span>Audit</span>
    </a>
    <button type="button" onclick="toggleSuperadminSidebar()" aria-label="Buka Semua Modul"
            class="min-w-[54px] min-h-[44px] flex flex-col items-center justify-center gap-0.5 px-2 py-1 rounded-xl text-amber-300 hover:bg-white/10 cursor-pointer">
        <span class="font-mono text-[11px] font-black">☰</span>
        <span>Semua</span>
    </button>
</nav>
