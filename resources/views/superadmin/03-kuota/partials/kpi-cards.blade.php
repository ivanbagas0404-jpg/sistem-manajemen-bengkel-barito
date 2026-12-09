<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <!-- KPI 1: KUOTA SERVIS HARI INI -->
    <div class="lux-card rounded-2xl bg-white border border-slate-200/90 p-5 relative overflow-hidden">
        <div class="flex items-center justify-between mb-2">
            <span class="font-mono text-[10px] font-black uppercase tracking-wider text-slate-500">KUOTA SERVIS HARI INI</span>
            <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 font-mono text-[9px] font-black">PIT MEKANIK</span>
        </div>
        <div class="font-hud text-3xl font-black text-slate-900">
            <span id="kpiServisUsed">{{ $todayQuota['terpakai_servis'] }}</span>
            <span class="font-sans text-sm font-bold text-slate-400">/ <span id="kpiServisQuota">{{ $todayQuota['kuota_servis'] }}</span> Unit</span>
        </div>
        <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden mt-3">
            <div id="kpiServisBar" class="h-full bg-blue-600 transition-all duration-500" style="width: {{ $todayQuota['persen_servis'] }}%"></div>
        </div>
        <div class="mt-2 flex items-center justify-between text-[11px] font-bold">
            <span id="kpiServisSisa" class="{{ $todayQuota['sisa_servis'] > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                Sisa Real-Time: {{ $todayQuota['sisa_servis'] }} Slot
            </span>
            <span id="kpiServisPct" class="font-mono text-slate-400">{{ $todayQuota['persen_servis'] }}%</span>
        </div>
    </div>

    <!-- KPI 2: KUOTA KOMBO HARI INI -->
    <div class="lux-card rounded-2xl bg-white border border-slate-200/90 p-5 relative overflow-hidden">
        <div class="flex items-center justify-between mb-2">
            <span class="font-mono text-[10px] font-black uppercase tracking-wider text-slate-500">KUOTA KOMBO HARI INI</span>
            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 font-mono text-[9px] font-black">PIT + WASH</span>
        </div>
        <div class="font-hud text-3xl font-black text-indigo-700">
            <span id="kpiKomboUsed">{{ $todayQuota['terpakai_kombo'] }}</span>
            <span class="font-sans text-sm font-bold text-slate-400">/ <span id="kpiKomboQuota">{{ $todayQuota['kuota_kombo'] }}</span> Unit</span>
        </div>
        <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden mt-3">
            <div id="kpiKomboBar" class="h-full bg-indigo-600 transition-all duration-500" style="width: {{ $todayQuota['persen_kombo'] }}%"></div>
        </div>
        <div class="mt-2 flex items-center justify-between text-[11px] font-bold">
            <span id="kpiKomboSisa" class="{{ $todayQuota['sisa_kombo'] > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                Sisa Real-Time: {{ $todayQuota['sisa_kombo'] }} Slot
            </span>
            <span id="kpiKomboPct" class="font-mono text-slate-400">{{ $todayQuota['persen_kombo'] }}%</span>
        </div>
    </div>

    <!-- KPI 3: LAYANAN CUCI (UNLIMITED / BEBAS KUOTA) -->
    <div class="lux-card rounded-2xl bg-white border border-slate-200/90 p-5 relative overflow-hidden">
        <div class="flex items-center justify-between mb-2">
            <span class="font-mono text-[10px] font-black uppercase tracking-wider text-slate-500">CUCI KENDARAAN HARI INI</span>
            <span class="px-2 py-0.5 rounded bg-teal-50 text-teal-700 border border-teal-200 font-mono text-[9px] font-black">UNLIMITED ∞</span>
        </div>
        <div class="font-hud text-3xl font-black text-teal-700">
            <span id="kpiCuciUsed">{{ $todayQuota['terpakai_cuci'] }}</span>
            <span class="font-sans text-sm font-bold text-slate-500">Unit Masuk</span>
        </div>
        <div class="w-full h-1.5 rounded-full bg-teal-100 overflow-hidden mt-3">
            <div class="h-full bg-teal-500 w-full"></div>
        </div>
        <p class="mt-2 text-[11px] font-semibold text-slate-500">
            Tanpa batasan kuota (R4: <strong id="kpiCuciR4" class="text-slate-800">{{ $todayQuota['cuci_roda_4'] ?? 0 }}</strong> • R2: <strong id="kpiCuciR2" class="text-slate-800">{{ $todayQuota['cuci_roda_2'] ?? 0 }}</strong>)
        </p>
    </div>

    <!-- KPI 4: STATUS OPERASIONAL HARI INI -->
    <div class="lux-card rounded-2xl bg-white border border-slate-200/90 p-5 relative overflow-hidden">
        <div class="flex items-center justify-between mb-2">
            <span class="font-mono text-[10px] font-black uppercase tracking-wider text-slate-500">STATUS BENGKEL HARI INI</span>
            <span id="kpiWorkshopStatusBadge"
                  class="px-2 py-0.5 rounded font-mono text-[9px] font-black {{ $todayQuota['is_open'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                {{ $todayQuota['is_open'] ? 'BUKA' : 'LIBUR' }}
            </span>
        </div>
        <div id="kpiWorkshopStatusText"
             class="font-hud text-2xl font-black {{ $todayQuota['is_open'] ? 'text-emerald-700' : 'text-rose-600' }}">
            {{ $todayQuota['is_open'] ? 'OPERASIONAL AKTIF' : 'BENGKEL LIBUR' }}
        </div>
        <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
            <p id="kpiWorkshopStatusNote" class="text-[11px] font-semibold text-slate-500 truncate">
                {{ $todayQuota['catatan'] ?: 'Aturan: ' . ($todayQuota['rule_source'] ?? 'STANDAR GLOBAL') }}
            </p>
            <button type="button" onclick="fetchAndOpenHistoryDate('{{ $todayQuota['tanggal'] }}')"
                    class="shrink-0 font-mono text-[10px] font-extrabold text-violet-700 hover:underline cursor-pointer">
                Detail ↗
            </button>
        </div>
    </div>
</div>
