<div class="space-y-5">
    <div class="flex items-center justify-between pb-2 border-b border-slate-200">
        <div class="flex items-center gap-2.5">
            <span class="px-2 py-0.5 bg-slate-900 text-cyan-400 font-mono text-xs font-black">04</span>
            <h2 class="text-xs sm:text-sm font-black uppercase tracking-wider text-slate-900">
                Tahun Perakitan & Warna Cat Unit
            </h2>
        </div>
        <span class="font-mono text-[10px] text-slate-400">EXTERIOR_SPEC</span>
    </div>

    {{-- Pemilih Tahun Perakitan --}}
    <div class="space-y-2">
        <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
            Tahun Perakitan (Klik Tahun Populer atau Pilih Daftar Lengkap)
        </label>

        <div class="flex flex-wrap items-center gap-1.5">
            @foreach(['2026', '2025', '2024', '2023', '2022', '2021', '2020', '2019', '2018', '2015'] as $yr)
                <button type="button"
                        data-year="{{ $yr }}"
                        onclick="selectYear('{{ $yr }}')"
                        class="year-pill px-3 py-1.5 font-mono text-xs font-extrabold border border-slate-200 bg-slate-50 hover:border-slate-900 text-slate-800 transition">
                    {{ $yr }}
                </button>
            @endforeach

            <select id="yearSelect"
                    onchange="selectYear(this.value)"
                    class="px-3 py-1.5 bg-white border-2 border-slate-200 focus:border-blue-600 outline-none font-mono text-xs font-bold text-slate-900">
                <option value="">Tahun Lainnya...</option>
                @for($y = 2026; $y >= 1985; $y--)
                    <option value="{{ $y }}" {{ old('year') == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </div>

        <input type="hidden" name="year" id="yearInput" value="{{ old('year') }}">
    </div>

    {{-- Palet Warna Cat Otomotif (Automotive Paint Swatches) --}}
    <div class="space-y-2.5">
        <div class="flex items-center justify-between">
            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                Pilih Warna Cat Kendaraan
            </label>
            <span id="selectedColorLabel" class="font-mono text-[11px] font-bold text-blue-600">
                {{ old('color') ?: 'Belum dipilih' }}
            </span>
        </div>

        <div id="colorSwatchContainer" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2">
            {{-- Diisi otomatis dari PAINT_SWATCHES --}}
        </div>

        {{-- Input Warna Kustom (Opsional) --}}
        <div class="pt-1 flex items-center gap-2">
            <input type="text"
                   id="customColorInput"
                   value="{{ old('color') }}"
                   oninput="selectCustomColor(this.value)"
                   placeholder="Atau ketik warna khusus (misal: Nardo Grey / Bunglon / Matte Black)..."
                   class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:border-blue-600 outline-none text-xs font-bold text-slate-800">
        </div>

        <input type="hidden" name="color" id="colorInput" value="{{ old('color') }}">
    </div>
</div>
