<!-- MODAL 1: DETAIL & TELEMETRI KENDARAAN (READ) -->
<div id="detailVehicleModal" class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-sm items-center justify-center p-4">
    <div class="animate-modal bg-white rounded-3xl border border-slate-200 max-w-lg w-full overflow-hidden shadow-2xl">
        <div class="h-1.5 w-full luxury-gold-bar"></div>

        <div class="obsidian-hero p-6 text-white flex items-start justify-between gap-4">
            <div>
                <span id="detailBayBadge" class="font-mono text-xs font-black text-amber-300 uppercase tracking-wider">SLOT_01 // SPESIFIKASI</span>
                <h3 id="detailModelTitle" class="text-xl font-black italic uppercase tracking-tight mt-1">-</h3>
                <p id="detailBrandSub" class="text-xs text-slate-300 mt-0.5">-</p>
            </div>
            <button type="button" onclick="closeModal('detailVehicleModal')" class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold flex items-center justify-center cursor-pointer">✕</button>
        </div>

        <div class="p-6 space-y-4">
            <div class="plate-embossed rounded-2xl p-4 text-center text-white border border-slate-700">
                <span class="block text-xs font-bold tracking-wider text-slate-300 uppercase">Nomor Polisi</span>
                <span id="detailPlateText" class="block font-mono text-2xl font-black tracking-[0.22em] mt-1">-</span>
                <span id="detailPlateRegionBadge" class="hidden inline-block mt-1.5 px-2.5 py-0.5 rounded bg-amber-400/15 border border-amber-400/30 text-xs font-black text-amber-300 uppercase">-</span>
            </div>

            <div class="grid grid-cols-2 gap-3 text-xs sm:text-sm">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <span class="block text-xs text-slate-500 uppercase">Konfigurasi Roda</span>
                    <strong id="detailRodaText" class="text-slate-900 mt-0.5 block">-</strong>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <span class="block text-xs text-slate-500 uppercase">Tipe Kendaraan</span>
                    <strong id="detailTipeText" class="text-slate-900 mt-0.5 block">-</strong>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <span class="block text-xs text-slate-500 uppercase">Tahun Perakitan</span>
                    <strong id="detailYear" class="text-slate-900 mt-0.5 block">-</strong>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <span class="block text-xs text-slate-500 uppercase">Warna Cat</span>
                    <div class="flex items-center gap-2 mt-0.5">
                        <span id="detailColorDot" class="w-3.5 h-3.5 rounded-full border border-slate-400 shrink-0"></span>
                        <strong id="detailColor" class="text-slate-900 truncate">-</strong>
                    </div>
                </div>
            </div>

            <div id="detailKeteranganBox" class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200/80 text-xs sm:text-sm">
                <span class="block text-xs font-black text-amber-900 uppercase">Layanan Bengkel yang Didukung</span>
                <p id="detailKeteranganText" class="text-slate-700 mt-1">-</p>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeModal('detailVehicleModal')" class="min-h-[42px] px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-extrabold text-slate-700 hover:bg-slate-100 cursor-pointer">
                    Tutup
                </button>
                <a id="detailBookingLink" href="{{ $urlBooking }}" class="min-h-[42px] inline-flex items-center px-5 py-2.5 bg-slate-950 hover:bg-amber-400 text-amber-300 hover:text-slate-950 text-xs font-black uppercase hud-cut transition-colors">
                    Booking Layanan ›
                </a>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 2: EDIT KENDARAAN (UPDATE) -->
<div id="editVehicleModal" class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-sm items-center justify-center p-4 overflow-y-auto">
    <div class="animate-modal bg-white rounded-3xl border border-slate-200 max-w-2xl w-full overflow-hidden shadow-2xl my-8">
        <div class="h-1.5 w-full luxury-gold-bar"></div>

        <div class="obsidian-hero px-6 py-5 text-white flex items-center justify-between gap-4">
            <div>
                <span class="text-xs font-black text-amber-300 uppercase tracking-wider">Perbarui Spesifikasi</span>
                <h3 class="text-lg font-black italic uppercase tracking-tight mt-0.5">Edit Data Kendaraan</h3>
            </div>
            <button type="button" onclick="closeModal('editVehicleModal')" class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold flex items-center justify-center cursor-pointer">✕</button>
        </div>

        <form id="editVehicleForm" method="POST" action="" class="p-6 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label class="block text-xs font-black uppercase text-slate-700">Nomor Polisi *</label>
                        <span id="editPlateRegionHint" class="text-[11px] font-black text-amber-700 uppercase truncate"></span>
                    </div>
                    <input type="text"
                           name="plate_number"
                           id="editPlateInput"
                           oninput="syncEditPlateRegion(this.value)"
                           required
                           class="w-full min-h-[42px] px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none font-mono text-sm font-black uppercase tracking-widest">
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Kategori Roda *</label>
                    <select name="jumlah_roda" id="editRodaSelect" onchange="filterEditTipeOptions()" required class="w-full min-h-[42px] px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs sm:text-sm font-extrabold">
                        <option value="4">Roda 4 (Mobil)</option>
                        <option value="2">Roda 2 (Motor)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Merek / Pabrikan *</label>
                    <input type="text" name="brand" id="editBrandInput" required class="w-full min-h-[42px] px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs sm:text-sm font-black uppercase">
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Nama Model *</label>
                    <input type="text" name="vehicle_name" id="editModelInput" required class="w-full min-h-[42px] px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs sm:text-sm font-extrabold">
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tipe Kendaraan</label>
                    <select name="tipe_kendaraan_id" id="editTipeSelect" class="w-full min-h-[42px] px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs sm:text-sm font-bold">
                        <option value="">-- Umum / Sesuai Kategori Roda --</option>
                        @foreach($tipeKendaraans as $tipe)
                            <option value="{{ $tipe->id }}" data-roda="{{ $tipe->jumlah_roda }}">
                                {{ $tipe->nama_tipe }} (Roda {{ $tipe->jumlah_roda }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tahun Perakitan</label>
                    <input type="text" name="year" id="editYearInput" maxlength="10" placeholder="2023" class="w-full min-h-[42px] px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none font-mono text-xs sm:text-sm font-black">
                </div>
            </div>

            <div>
                <label class="block text-xs font-black uppercase text-slate-700 mb-1">Warna Cat Kendaraan</label>
                <input type="text" name="color" id="editColorInput" placeholder="Putih (Super White)" class="w-full min-h-[42px] px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-slate-950 focus:outline-none text-xs sm:text-sm font-bold">
            </div>

            <label class="flex items-center gap-3 p-3.5 rounded-xl bg-amber-50 border border-amber-200 cursor-pointer">
                <input type="checkbox" name="is_primary" id="editPrimaryCheckbox" value="1" class="w-4 h-4 accent-amber-500 rounded">
                <span class="text-xs sm:text-sm font-extrabold text-amber-950">Tetapkan sebagai Unit Utama (Primary Machine)</span>
            </label>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                <button type="button" onclick="closeModal('editVehicleModal')" class="min-h-[42px] px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-extrabold text-slate-700 hover:bg-slate-100 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="min-h-[42px] px-6 py-2.5 bg-slate-950 hover:bg-amber-400 text-amber-300 hover:text-slate-950 text-xs font-black uppercase tracking-wider hud-cut transition-colors cursor-pointer">
                    ✓ Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 3: KONFIRMASI HAPUS KENDARAAN (DELETE) -->
<div id="deleteVehicleModal" class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-sm items-center justify-center p-4">
    <div class="animate-modal bg-white rounded-3xl border border-slate-200 max-w-md w-full overflow-hidden shadow-2xl">
        <div class="h-1.5 w-full bg-rose-600"></div>

        <div class="p-6 space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center font-black text-lg shrink-0">
                    !
                </div>
                <div>
                    <span class="text-xs font-black text-rose-600 uppercase tracking-wider">Konfirmasi Hapus</span>
                    <h3 class="text-base font-black uppercase text-slate-950">Hapus Unit dari Garasi?</h3>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-950 text-white border border-slate-800">
                <span id="deletePlateText" class="block font-mono text-lg font-black tracking-widest text-amber-300">-</span>
                <span id="deleteModelText" class="block text-xs sm:text-sm font-bold text-slate-200 mt-0.5">-</span>
            </div>

            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                Unit yang dihapus tidak akan muncul lagi pada pilihan kendaraan saat booking layanan. Tindakan ini tidak dapat dibatalkan.
            </p>

            <form id="deleteVehicleForm" method="POST" action="" class="pt-2 flex items-center justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button type="button" onclick="closeModal('deleteVehicleModal')" class="min-h-[42px] px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-extrabold text-slate-700 hover:bg-slate-100 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="min-h-[42px] px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black uppercase tracking-wider hud-cut transition-colors cursor-pointer">
                    Ya, Hapus Unit
                </button>
            </form>
        </div>
    </div>
</div>
