<div class="relative bg-white rounded-3xl border-2 border-dashed border-slate-300 p-10 sm:p-14 text-center max-w-2xl mx-auto shadow-sm hud-cut">
    <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-md bg-slate-950 text-cyan-300 font-mono text-xs font-black uppercase tracking-wider mb-4">
        <span>GARASI PRIBADI • SLOT 01 KOSONG</span>
    </div>

    <div class="w-20 h-20 rounded-2xl bg-slate-950 text-amber-300 border border-amber-400/30 flex items-center justify-center mx-auto mb-5 shadow-lg">
        <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7h8l2 5h2v5h-2m-12 0H4v-5h2l2-5zm0 10a2 2 0 100-4 2 2 0 000 4zm8 0a2 2 0 100-4 2 2 0 000 4z"></path>
        </svg>
    </div>

    <h2 class="text-2xl font-black italic uppercase tracking-tight text-slate-950">
        Garasi Anda Masih Kosong
    </h2>
    <p class="text-xs sm:text-sm text-slate-600 mt-2 max-w-md mx-auto leading-relaxed">
        Belum ada unit yang terdaftar di garasi digital Anda. Daftarkan mobil atau motor pertama Anda untuk memulai pemesanan servis atau cuci.
    </p>

    <div class="mt-7">
        <a href="{{ route('customer.kendaraan.create') }}"
           class="min-h-[48px] inline-flex items-center justify-center gap-2.5 px-7 py-4 bg-gradient-to-r from-amber-400 via-amber-300 to-cyan-300 hover:brightness-110 text-slate-950 text-xs sm:text-sm font-black uppercase tracking-wider shadow-lg shadow-amber-500/20 hud-cut transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
            </svg>
            <span>Daftarkan Kendaraan Pertama</span>
        </a>
    </div>
</div>
