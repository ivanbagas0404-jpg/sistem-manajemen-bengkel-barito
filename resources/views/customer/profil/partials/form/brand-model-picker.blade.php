<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200">
        <div class="flex items-center gap-2.5">
            <span class="px-2 py-0.5 bg-slate-900 text-cyan-400 font-mono text-xs font-black">02</span>
            <h2 class="text-xs sm:text-sm font-black uppercase tracking-wider text-slate-900">
                Pilih Merek & Model Kendaraan <span class="text-red-500">*</span>
            </h2>
        </div>
        <span class="font-mono text-[10px] font-bold text-blue-600">GLOBAL_VEHICLE_DATABASE</span>
    </div>

    {{-- Search Bar & Filter Negara --}}
    <div class="p-4 bg-slate-50 border border-slate-200 space-y-3">
        <div class="flex flex-col sm:flex-row gap-2">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                <input type="text"
                       id="catalogSearchInput"
                       oninput="filterCatalog()"
                       placeholder="Cari merek atau model... (contoh: Fortuner, Brio, Innova, Civic, Scoopy, NMAX)"
                       class="w-full pl-10 pr-4 py-2.5 bg-white border-2 border-slate-200 focus:border-blue-600 outline-none text-xs font-bold text-slate-900">
            </div>
            <button type="button"
                    onclick="filterCatalog()"
                    class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 bg-slate-900 hover:bg-blue-600 text-white text-xs font-black uppercase tracking-wider hud-btn transition shrink-0">
                <i data-lucide="search" class="w-3.5 h-3.5"></i>
                <span>Cari</span>
            </button>
            <button type="button"
                    id="btnResetSearch"
                    onclick="resetCatalogSearch()"
                    class="hidden inline-flex items-center justify-center gap-1 px-3.5 py-2.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-bold transition shrink-0">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                <span>Reset</span>
            </button>
        </div>

        {{-- Filter Pabrikan Dunia (Prioritas Jepang) --}}
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="font-mono text-[10px] font-bold text-slate-400 mr-1">REGION:</span>
            @php
                $regions = [
                    ['id' => 'ALL', 'label' => 'Semua Pabrikan'],
                    ['id' => 'JPN', 'label' => 'Jepang (JDM)'],
                    ['id' => 'KOR_CHN', 'label' => 'Korea & China'],
                    ['id' => 'EUR_USA', 'label' => 'Eropa & Amerika'],
                ];
            @endphp
            @foreach($regions as $idx => $reg)
                <button type="button"
                        data-region="{{ $reg['id'] }}"
                        onclick="setCatalogRegion('{{ $reg['id'] }}', this)"
                        class="region-filter-btn px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider transition {{ $idx === 0 ? 'bg-slate-900 text-cyan-400' : 'bg-white border border-slate-200 text-slate-600 hover:border-slate-900' }}">
                    {{ $reg['label'] }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Step A: Grid Pilihan Merek / Pabrikan --}}
    <div>
        <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                A. Klik Merek / Pabrikan
            </span>
            <span id="brandCountLabel" class="font-mono text-[10px] font-bold text-slate-400"></span>
        </div>

        <div id="brandGridContainer" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 max-h-56 overflow-y-auto pr-1">
            {{-- Diisi otomatis oleh JavaScript --}}
        </div>
    </div>

    {{-- Step B: Grid Pilihan Model / Nama Kendaraan (Muncul setelah Merek diklik atau saat mengetik di Search) --}}
    <div id="modelPickerSection" class="hidden pt-2 space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span id="modelPickerTitle" class="text-[11px] font-extrabold uppercase tracking-wider text-blue-700">
                B. Pilih Model Kendaraan
            </span>
            <button type="button"
                    onclick="toggleManualModelInput()"
                    class="text-[11px] font-bold text-slate-500 hover:text-blue-600 underline">
                + Ketik Manual Model Lain
            </button>
        </div>

        <div id="modelGridContainer" class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-60 overflow-y-auto pr-1">
            {{-- Diisi otomatis oleh JavaScript --}}
        </div>
    </div>

    {{-- Kotak Input Manual Opsional (Tersembunyi kecuali user klik "+ Ketik Manual Model Lain") --}}
    <div id="manualModelWrapper" class="hidden p-4 bg-amber-50/70 border border-amber-200 space-y-3">
        <div class="flex items-center justify-between">
            <span class="text-[11px] font-black uppercase tracking-wider text-amber-900">Input Manual Merek / Model Khusus</span>
            <button type="button" onclick="toggleManualModelInput()" class="text-[11px] font-bold text-amber-700 hover:underline">Tutup</button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-700 mb-1">Nama Merek / Pabrikan</label>
                <input type="text" id="manualBrandInput" oninput="applyManualVehicle()" placeholder="Contoh: Toyota"
                       class="w-full px-3 py-2 bg-white border border-slate-300 text-xs font-bold text-slate-900 outline-none focus:border-blue-600">
            </div>
            <div>
                <label class="block text-[10px] font-extrabold uppercase text-slate-700 mb-1">Nama / Tipe Model Lengkap</label>
                <input type="text" id="manualNameInput" oninput="applyManualVehicle()" placeholder="Contoh: Kijang Kapsul LGX 2.0"
                       class="w-full px-3 py-2 bg-white border border-slate-300 text-xs font-bold text-slate-900 outline-none focus:border-blue-600">
            </div>
        </div>
    </div>

    {{-- Hidden Inputs Terkirim ke Controller --}}
    <input type="hidden" name="brand" id="brandInput" value="{{ old('brand') }}">
    <input type="hidden" name="vehicle_name" id="nameInput" value="{{ old('vehicle_name') }}" required>
</div>
