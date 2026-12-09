<div id="vehicleFormDrawer" class="fixed inset-0 z-50 hidden bg-slate-950/65 backdrop-blur-xs flex justify-end"
     onclick="if (event.target === this) closeVehicleDrawer()">
    <div class="bg-white w-full max-w-xl h-full shadow-2xl border-l border-amber-300 flex flex-col overflow-y-auto">
        <div class="px-5 py-4 bg-slate-950 text-white flex items-center justify-between border-b border-amber-500/30 sticky top-0 z-10">
            <div>
                <span id="vehicleDrawerTag" class="text-[10px] font-mono font-extrabold text-amber-300 uppercase tracking-widest">NEW FLEET REGISTRATION</span>
                <h3 id="vehicleDrawerTitle" class="font-hud text-lg font-bold text-white">Registrasi Unit Kendaraan</h3>
            </div>
            <button type="button" onclick="closeVehicleDrawer()" class="text-slate-400 hover:text-white font-mono text-sm font-bold cursor-pointer">✕</button>
        </div>

        <form id="vehicleForm" method="POST" action="{{ route('superadmin.kendaraan.store') }}" class="p-5 space-y-4 text-xs flex-1">
            @csrf
            <input id="vehicleMethodSpoof" type="hidden" name="_method" value="POST" disabled>
            <input id="vehVehicleType" type="hidden" name="vehicle_type" value="">

            {{-- AI Quick Assist Banner inside Drawer --}}
            <div class="p-3 rounded-2xl bg-gradient-to-r from-slate-900 to-slate-800 text-white flex items-center justify-between gap-3 border border-cyan-400/40">
                <div>
                    <div class="text-[10px] font-mono font-extrabold text-cyan-300">🤖 AI CHASSIS & ENGINE AUTO-FILL</div>
                    <div class="text-[11px] text-slate-200">Bingung kode mesin (2KD/2GD/GK5/GE8) & transmisinya?</div>
                </div>
                <button type="button" onclick="openAiSpecModal()"
                        class="px-3 py-1.5 rounded-xl bg-cyan-400 hover:bg-cyan-300 text-slate-950 font-black text-[11px] shrink-0 cursor-pointer">
                    Cari via AI
                </button>
            </div>

            {{-- Pemilik Kendaraan --}}
            <div>
                <label class="block font-extrabold text-slate-800 mb-1">Pemilik Kendaraan *</label>
                <select id="vehUserId" name="user_id" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-bold text-slate-900 bg-slate-50 focus:outline-none focus:border-amber-500">
                    <option value="">-- Pilih Pemilik Kendaraan --</option>
                    <optgroup label="Pelanggan Terdaftar">
                        @foreach ($owners->filter(fn($o) => $o->isCustomer()) as $owner)
                            <option value="{{ $owner->id }}">
                                {{ $owner->member_code }} — {{ $owner->name }} ({{ $owner->phone ?: $owner->email }})
                            </option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Akun Internal Bengkel (Kasir / Admin)">
                        @foreach ($owners->filter(fn($o) => !$o->isCustomer()) as $staff)
                            <option value="{{ $staff->id }}">
                                {{ $staff->member_code }} — {{ $staff->name }} [{{ strtoupper($staff->role) }}]
                            </option>
                        @endforeach
                    </optgroup>
                </select>
            </div>

            {{-- Nomor Polisi & Kategori Roda --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block font-extrabold text-slate-800 mb-1">Nomor Polisi (TNKB) *</label>
                    <input id="vehPlate" type="text" name="plate_number" required placeholder="AB 1234 XY"
                           oninput="this.value = this.value.toUpperCase()"
                           class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-800 bg-slate-950 text-white font-mono font-black tracking-wider uppercase focus:outline-none focus:border-amber-400">
                </div>
                <div>
                    <label class="block font-extrabold text-slate-800 mb-1">Kategori Jumlah Roda *</label>
                    <select id="vehRoda" name="jumlah_roda" required onchange="onWheelCountChange()"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-extrabold text-slate-900 bg-slate-50 focus:outline-none focus:border-amber-500">
                        <option value="4">Mobil (4 Roda — R4)</option>
                        <option value="2">Motor (2 Roda — R2)</option>
                    </select>
                </div>
            </div>

            {{-- Live Indicator Wilayah Samsat --}}
            <div class="px-3.5 py-2 rounded-xl bg-blue-50/80 border border-blue-200 flex items-center justify-between gap-2">
                <span class="text-[10px] font-mono font-extrabold text-blue-800 uppercase">DETEKSI SAMSAT:</span>
                <span id="vehPlateRegionLive" class="text-[11px] font-mono font-extrabold text-blue-950 text-right">
                    Ketik plat nomor untuk deteksi wilayah otomatis
                </span>
            </div>

            {{-- Katalog Pabrikan & Model --}}
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-mono font-extrabold text-slate-600 uppercase tracking-wider">KATALOG PABRIKAN & MODEL</span>
                    <button type="button" id="toggleManualCatalogBtn" onclick="toggleVehicleCatalogMode()"
                            class="text-[11px] font-extrabold text-amber-700 hover:text-amber-900 underline cursor-pointer">
                        Input Merek/Model Manual
                    </button>
                </div>

                <div id="catalogSelectMode" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-extrabold text-slate-800 mb-1">Pabrikan / Merek *</label>
                        <select id="vehBrandSelect" onchange="onCatalogBrandChange()"
                                class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white font-bold text-slate-900 focus:outline-none focus:border-amber-500">
                            <option value="">-- Pilih Pabrikan --</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-extrabold text-slate-800 mb-1">Model & Varian *</label>
                        <select id="vehModelSelect" onchange="onCatalogModelChange()"
                                class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white font-bold text-slate-900 focus:outline-none focus:border-amber-500">
                            <option value="">-- Pilih Model --</option>
                        </select>
                    </div>
                </div>

                <div id="catalogManualMode" class="hidden grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-extrabold text-slate-800 mb-1">Merek Pabrikan *</label>
                        <input id="vehBrand" type="text" name="brand" required placeholder="TOYOTA / HONDA"
                               oninput="this.value = this.value.toUpperCase()"
                               class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white font-bold text-slate-900 uppercase focus:outline-none focus:border-amber-500">
                    </div>
                    <div>
                        <label class="block font-extrabold text-slate-800 mb-1">Nama Model / Varian *</label>
                        <input id="vehName" type="text" name="vehicle_name" required placeholder="Contoh: Innova Reborn 2.4 V"
                               class="w-full px-3 py-2.5 rounded-xl border border-slate-300 bg-white font-bold text-slate-900 focus:outline-none focus:border-amber-500">
                    </div>
                </div>
            </div>

            {{-- Klasifikasi Tipe Body --}}
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="font-extrabold text-slate-800">Klasifikasi Tipe Body (Terhubung Tarif POS)</label>
                    <span id="vehBodyDetectedHint" class="text-[10px] font-mono font-bold text-emerald-700"></span>
                </div>
                <select id="vehTipeId" name="tipe_kendaraan_id"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-bold text-slate-900 bg-slate-50 focus:outline-none focus:border-amber-500">
                    <option value="">-- Otomatis / Pilih Tipe Kendaraan --</option>
                    @foreach ($tipeKendaraans as $tk)
                        <option value="{{ $tk->id }}" data-roda="{{ $tk->jumlah_roda }}" data-nama="{{ $tk->nama_tipe }}">
                            [{{ $tk->wheel_code ?? ('R' . $tk->jumlah_roda) }}] {{ $tk->nama_tipe }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Tahun, Bahan Bakar & Transmisi --}}
            <div class="grid grid-cols-3 gap-2.5">
                <div>
                    <label class="block font-extrabold text-slate-800 mb-1">Tahun</label>
                    <input id="vehYear" type="text" name="year" placeholder="2024"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono font-bold text-slate-900">
                </div>
                <div>
                    <label class="block font-extrabold text-slate-800 mb-1">Bahan Bakar</label>
                    <select id="vehFuelType" name="fuel_type"
                            class="w-full px-2.5 py-2 rounded-xl border border-slate-300 font-bold text-slate-900 bg-slate-50">
                        <option value="">- Opsional -</option>
                        <option value="Bensin">Bensin</option>
                        <option value="Diesel / Solar">Diesel / Solar</option>
                        <option value="Hybrid (HEV)">Hybrid (HEV)</option>
                        <option value="Listrik (EV)">Listrik (EV)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-extrabold text-slate-800 mb-1">Transmisi</label>
                    <select id="vehTransmission" name="transmission"
                            class="w-full px-2.5 py-2 rounded-xl border border-slate-300 font-bold text-slate-900 bg-slate-50">
                        <option value="">- Opsional -</option>
                        <option value="Automatic (AT)">Automatic (AT)</option>
                        <option value="Manual (MT)">Manual (MT)</option>
                        <option value="CVT">CVT</option>
                        <option value="DCT">DCT</option>
                    </select>
                </div>
            </div>

            {{-- Warna Cat Kendaraan --}}
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
                <div class="flex items-center justify-between">
                    <label class="font-extrabold text-slate-800">Warna Cat Kendaraan</label>
                    <span class="text-[10px] font-mono text-slate-500">Klik palet atau ketik manual</span>
                </div>
                <div class="flex items-center gap-2">
                    <span id="vehColorPreviewDot" class="w-7 h-7 rounded-lg border-2 border-slate-400 shrink-0 shadow-2xs" style="background: #F8FAFC;"></span>
                    <input id="vehColor" type="text" name="color" placeholder="Pilih swatch atau ketik warna..."
                           oninput="syncColorDotFromInput(this.value)"
                           class="flex-1 px-3 py-2 rounded-xl border border-slate-300 bg-white font-bold text-slate-900 focus:outline-none focus:border-amber-500">
                </div>
                <div id="vehPaintSwatchGrid" class="flex flex-wrap gap-1.5 pt-1 max-h-28 overflow-y-auto"></div>
            </div>

            <div>
                <label class="block font-extrabold text-slate-800 mb-1">Catatan Teknis / Kode Mesin & Sasis</label>
                <textarea id="vehNotes" name="notes" rows="2" placeholder="Contoh: [Chassis: GUN142 | Engine: 2GD-FTV 2.4L VNT Diesel]"
                          class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:border-amber-500"></textarea>
            </div>

            <label class="flex items-center gap-2.5 p-3 rounded-xl bg-amber-50 border border-amber-200 cursor-pointer">
                <input id="vehPrimary" type="checkbox" name="is_primary" value="1" class="w-4 h-4 accent-amber-600">
                <span class="font-bold text-amber-950">Jadikan Kendaraan Utama (Primary Unit) di Garasi Pemilik</span>
            </label>

            <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-200">
                <button type="button" onclick="closeVehicleDrawer()"
                        class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-extrabold cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-400 to-yellow-500 text-slate-950 font-extrabold shadow-md cursor-pointer">
                    Simpan Data Unit
                </button>
            </div>
        </form>
    </div>
</div>
