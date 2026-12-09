<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
    {{-- KPI 1: Omzet Hari Ini --}}
    <div class="lux-card rounded-2xl p-4 bg-gradient-to-br from-amber-50/80 via-white to-white border-t-4 border-t-amber-500 border border-amber-200">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-amber-800">Omzet Sah Hari Ini</span>
            <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-mono font-black text-xs">Rp</span>
        </div>
        <div id="kpiTrxOmzet" class="mt-2.5 font-hud text-2xl font-bold text-slate-900 tracking-tight">
            Rp {{ number_format($omzetHariIni, 0, ',', '.') }}
        </div>
        <div id="kpiTrxLunasCount" class="mt-1.5 text-[11px] font-bold text-amber-800">
            {{ $jumlahLunasHariIni }} Invoice Lunas Hari Ini
        </div>
    </div>

    {{-- KPI 2: Cash vs Non-Cash Hari Ini --}}
    <div class="lux-card rounded-2xl p-4 bg-white border-t-4 border-t-emerald-500 border border-emerald-100">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-emerald-700">Komposisi Kas Hari Ini</span>
            <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-mono text-[9.5px] font-extrabold">SPLIT</span>
        </div>
        <div class="mt-2.5 space-y-1 text-xs">
            <div class="flex items-center justify-between">
                <span class="text-slate-500 font-semibold">Tunai (Cash):</span>
                <span id="kpiTrxCash" class="font-mono font-black text-emerald-700">Rp {{ number_format($omzetCashHariIni, 0, ',', '.') }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-500 font-semibold">QRIS / Transfer:</span>
                <span id="kpiTrxNonCash" class="font-mono font-black text-indigo-700">Rp {{ number_format($omzetNonCashHariIni, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    {{-- KPI 3: Menunggu Verifikasi --}}
    <div class="lux-card rounded-2xl p-4 bg-white border-t-4 border-t-sky-500 border border-sky-100">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-sky-700">Perlu Verifikasi</span>
            <span class="w-8 h-8 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
        <div class="mt-2.5 flex items-baseline gap-2">
            <span id="kpiTrxPending" class="font-hud text-4xl font-bold text-sky-700">{{ $pendingCount }}</span>
            <span class="text-[11px] font-bold text-sky-600">Bukti Bayar</span>
        </div>
        <div class="mt-1.5 text-[11px] text-slate-500 font-medium">Transfer / QRIS Klien</div>
    </div>

    {{-- KPI 4: Terkunci Audit (LOCKED) --}}
    <div class="lux-card rounded-2xl p-4 bg-white border-t-4 border-t-indigo-600 border border-indigo-100">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-indigo-700">Brankas Terkunci</span>
            <span class="w-8 h-8 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            </span>
        </div>
        <div class="mt-2.5 flex items-baseline gap-2">
            <span id="kpiTrxLocked" class="font-hud text-4xl font-bold text-slate-900">{{ $countLocked }}</span>
            <span class="text-[11px] font-bold text-indigo-600">LOCKED</span>
        </div>
        <div class="mt-1.5 text-[11px] text-slate-500 font-medium">Kebal Ubah dari Sisi Kasir</div>
    </div>

    {{-- KPI 5: Kunci Terbuka (UNLOCKED) --}}
    <div class="lux-card rounded-2xl p-4 bg-white border-t-4 border-t-orange-500 border border-orange-100">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-orange-700">Mode Koreksi Aktif</span>
            <span class="w-8 h-8 rounded-xl bg-orange-100 text-orange-700 flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
            </span>
        </div>
        <div class="mt-2.5 flex items-baseline gap-2">
            <span id="kpiTrxUnlocked" class="font-hud text-4xl font-bold text-orange-600">{{ $countUnlocked }}</span>
            <span class="text-[11px] font-bold text-orange-600">UNLOCKED</span>
        </div>
        <div class="mt-1.5 text-[11px] text-slate-500 font-medium">Siap Override / Belum Final</div>
    </div>

    {{-- KPI 6: Akumulasi Terfilter / Ditolak --}}
    <div class="lux-card rounded-2xl p-4 bg-white border-t-4 border-t-violet-600 border border-violet-100">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-violet-700">Omzet Filter Aktif</span>
            <span id="kpiTrxRejectedBadge" class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 font-mono text-[9.5px] font-extrabold">
                {{ $countRejected }} Ditolak
            </span>
        </div>
        <div class="mt-2.5 font-hud text-2xl font-bold text-slate-900 tracking-tight">
            Rp {{ number_format($totalOmzetTerfilter, 0, ',', '.') }}
        </div>
        <div class="mt-1.5 text-[11px] text-slate-500 font-medium">Sesuai rentang tanggal & filter</div>
    </div>
</div>
