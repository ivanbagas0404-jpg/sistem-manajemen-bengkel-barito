<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
    {{-- KPI 1: Total Omzet Sah --}}
    <div class="lux-card rounded-2xl p-4 bg-gradient-to-br from-amber-50/80 via-white to-white border-t-4 border-t-amber-500 border border-amber-200">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-amber-800">Total Omzet Sah</span>
            <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-mono font-black text-xs">Rp</span>
        </div>
        <div class="mt-2.5 font-hud text-2xl font-bold text-slate-900 tracking-tight">
            Rp {{ number_format($grossRevenue, 0, ',', '.') }}
        </div>
        <div class="mt-1.5 text-[11px] font-bold text-amber-800">
            {{ $totalPaidCount }} Invoice Lunas
        </div>
    </div>

    {{-- KPI 2: Subtotal Bersih & Pajak --}}
    <div class="lux-card rounded-2xl p-4 bg-white border-t-4 border-t-indigo-600 border border-indigo-100">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-indigo-700">DPP & Pajak Terkumpul</span>
            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-mono text-[9.5px] font-extrabold">NET/TAX</span>
        </div>
        <div class="mt-2.5 space-y-1 text-xs">
            <div class="flex justify-between">
                <span class="text-slate-500 font-semibold">Subtotal:</span>
                <span class="font-mono font-black text-slate-900">Rp {{ number_format($totalSubtotal, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500 font-semibold">Pajak:</span>
                <span class="font-mono font-black text-indigo-700">Rp {{ number_format($totalTax, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    {{-- KPI 3: Average Order Value --}}
    <div class="lux-card rounded-2xl p-4 bg-white border-t-4 border-t-emerald-500 border border-emerald-100">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-emerald-700">Rata-Rata Tiket</span>
            <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-mono text-[9.5px] font-extrabold">AOV</span>
        </div>
        <div class="mt-2.5 font-hud text-2xl font-bold text-emerald-700 tracking-tight">
            Rp {{ number_format($averageTicketSize, 0, ',', '.') }}
        </div>
        <div class="mt-1.5 text-[11px] text-slate-500 font-medium">Per kendaraan lunas</div>
    </div>

    {{-- KPI 4: Komposisi Pembayaran --}}
    <div class="lux-card rounded-2xl p-4 bg-white border-t-4 border-t-sky-500 border border-sky-100">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-sky-700">Metode Pembayaran</span>
            <span class="px-2 py-0.5 rounded bg-sky-50 text-sky-700 font-mono text-[9.5px] font-extrabold">CHANNEL</span>
        </div>
        <div class="mt-2.5 space-y-1 text-xs">
            <div class="flex justify-between">
                <span class="text-slate-500 font-semibold">Cash:</span>
                <span class="font-mono font-black text-emerald-700">Rp {{ number_format($cashRevenue, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500 font-semibold">QRIS/Trf:</span>
                <span class="font-mono font-black text-sky-700">Rp {{ number_format($qrisRevenue + $transferRevenue, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    {{-- KPI 5: Total Jejak Audit --}}
    <div class="lux-card rounded-2xl p-4 bg-white border-t-4 border-t-violet-600 border border-violet-100">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-violet-700">Total Jejak Audit</span>
            <span class="px-2 py-0.5 rounded bg-violet-50 text-violet-700 font-mono text-[9.5px] font-extrabold">LOGS</span>
        </div>
        <div class="mt-2.5 flex items-baseline gap-2">
            <span class="font-hud text-4xl font-bold text-slate-900">{{ $auditSummary['total'] }}</span>
            <span class="text-[11px] font-bold text-violet-600">Rekam Aksi</span>
        </div>
        <div class="mt-1.5 text-[11px] text-slate-500 font-medium">
            {{ $auditSummary['warning'] }} Warning • {{ $auditSummary['normal'] }} Normal
        </div>
    </div>

    {{-- KPI 6: Aksi Kritis Forensik --}}
    <div class="lux-card rounded-2xl p-4 bg-white border-t-4 border-t-rose-600 border border-rose-100">
        <div class="flex items-center justify-between">
            <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-rose-700">Aksi Risiko Tinggi</span>
            <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-mono text-[9.5px] font-black">CRITICAL</span>
        </div>
        <div class="mt-2.5 flex items-baseline gap-2">
            <span class="font-hud text-4xl font-bold text-rose-600">{{ $auditSummary['critical'] }}</span>
            <span class="text-[11px] font-bold text-rose-600">Insiden</span>
        </div>
        <div class="mt-1.5 text-[11px] text-slate-500 font-medium">Unlock / Reject / Delete</div>
    </div>
</div>
