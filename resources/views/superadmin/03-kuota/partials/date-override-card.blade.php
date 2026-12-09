<div id="dateOverrideCard" class="lux-card rounded-2xl bg-white border border-slate-200/90 p-5 sm:p-6 space-y-5">
    <div>
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="font-mono text-[10px] font-black uppercase tracking-widest text-rose-700">
                KONTROL HARI LIBUR & OVERRIDE TANGGAL
            </span>
            <button type="button" onclick="fillTodayToOverrideForm()" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-mono text-[10px] font-extrabold uppercase cursor-pointer">
                Isi Tanggal Hari Ini
            </button>
        </div>

        <h2 class="text-base font-extrabold text-slate-900">Atur Hari Libur Bengkel & Custom Kuota</h2>
        <p class="text-xs text-slate-500 mt-1">
            Tanggal yang ditetapkan <strong>Libur / Tutup</strong> otomatis mengunci kalender booking pelanggan dan walk-in kasir.
        </p>
    </div>

    <!-- FORM CEPAT TETAPKAN HARI LIBUR BENGKEL (1 TANGGAL ATAU RENTANG) -->
    <form method="POST" action="{{ route('superadmin.kuota.holiday') }}" class="p-4 rounded-xl bg-rose-50/70 border border-rose-200 space-y-3">
        @csrf
        <div class="flex items-center justify-between">
            <span class="font-mono text-[10px] font-black uppercase text-rose-800">
                🗓️ TETAPKAN TANGGAL LIBUR BENGKEL (BLOKIR BOOKING)
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block font-mono text-[10px] font-extrabold text-rose-900 mb-1">Tanggal Mulai Libur *</label>
                <input type="date"
                       name="tanggal_mulai"
                       min="{{ now('Asia/Jakarta')->toDateString() }}"
                       required
                       class="w-full px-3 py-2 rounded-xl bg-white border border-rose-200 focus:border-rose-500 focus:outline-none font-mono text-xs font-bold text-slate-900">
            </div>
            <div>
                <label class="block font-mono text-[10px] font-extrabold text-rose-900 mb-1">Sampai Tanggal (Opsional)</label>
                <input type="date"
                       name="tanggal_selesai"
                       min="{{ now('Asia/Jakarta')->toDateString() }}"
                       class="w-full px-3 py-2 rounded-xl bg-white border border-rose-200 focus:border-rose-500 focus:outline-none font-mono text-xs font-bold text-slate-900">
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-2">
            <input type="text"
                   name="catatan"
                   placeholder="Keterangan libur (Contoh: Libur Hari Raya / Cuti Bersama Mekanik)"
                   class="flex-1 px-3 py-2 rounded-xl bg-white border border-rose-200 focus:border-rose-500 focus:outline-none text-xs font-semibold text-slate-900">
            <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-mono text-[11px] font-black uppercase tracking-wider shadow-xs cursor-pointer shrink-0">
                🔒 Kunci Tanggal Libur
            </button>
        </div>

        @if(!empty($holidays))
            <div class="pt-2 border-t border-rose-200/70 space-y-1.5">
                <span class="block font-mono text-[9px] font-black uppercase text-rose-800">Jadwal Libur Khusus Aktif (Klik ✕ untuk batalkan libur):</span>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($holidays as $hol)
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-rose-200 text-[10px] font-bold text-rose-900">
                            <span>{{ $hol['hari_label'] }} ({{ $hol['catatan'] }})</span>
                            @if(!empty($hol['id']))
                                <form method="POST" action="{{ route('superadmin.kuota.destroy', $hol['id']) }}" class="inline" onsubmit="return confirm('Batalkan hari libur tanggal {{ $hol['tanggal'] }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Batalkan hari libur ini"
                                            class="ml-1 w-4 h-4 rounded bg-rose-100 hover:bg-rose-600 text-rose-700 hover:text-white font-black inline-flex items-center justify-center transition cursor-pointer">
                                        ✕
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </form>

    <!-- FORM OVERRIDE KUOTA TANGGAL TERTENTU -->
    <form method="POST" action="{{ route('superadmin.kuota.date') }}" class="space-y-3 pt-1">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block font-mono text-[10px] font-extrabold uppercase text-slate-600 mb-1">Tanggal Operasional *</label>
                <input type="date"
                       id="overrideTanggalInput"
                       name="tanggal"
                       value="{{ old('tanggal', $todayQuota['tanggal']) }}"
                       required
                       class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 focus:border-slate-900 focus:bg-white focus:outline-none font-mono text-xs font-bold text-slate-900">
            </div>

            <div>
                <label class="block font-mono text-[10px] font-extrabold uppercase text-slate-600 mb-1">Kapasitas Servis *</label>
                <input type="number"
                       id="overrideServisInput"
                       name="kuota_servis"
                       min="0"
                       max="500"
                       value="{{ old('kuota_servis', $todayQuota['kuota_servis']) }}"
                       required
                       class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 focus:border-slate-900 focus:bg-white focus:outline-none font-mono text-xs font-black text-slate-900">
            </div>

            <div>
                <label class="block font-mono text-[10px] font-extrabold uppercase text-slate-600 mb-1">Kapasitas Kombo *</label>
                <input type="number"
                       id="overrideKomboInput"
                       name="kuota_kombo"
                       min="0"
                       max="500"
                       value="{{ old('kuota_kombo', $todayQuota['kuota_kombo']) }}"
                       required
                       class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 focus:border-slate-900 focus:bg-white focus:outline-none font-mono text-xs font-black text-indigo-700">
            </div>
        </div>

        <div class="grid grid-cols-2 gap-2.5">
            <label class="p-2.5 rounded-xl border border-slate-200 bg-slate-50 flex items-center gap-2 cursor-pointer">
                <input type="radio" id="overrideOpenYes" name="is_open" value="1" checked class="accent-emerald-600">
                <span class="text-xs font-extrabold text-slate-800">Buka Penerimaan</span>
            </label>
            <label class="p-2.5 rounded-xl border border-rose-200 bg-rose-50/50 flex items-center gap-2 cursor-pointer">
                <input type="radio" id="overrideOpenNo" name="is_open" value="0" class="accent-rose-600">
                <span class="text-xs font-extrabold text-rose-700">Tutup / Libur Tanggal Ini</span>
            </label>
        </div>

        <input type="text"
               id="overrideCatatanInput"
               name="catatan"
               placeholder="Catatan khusus tanggal ini (opsional)..."
               class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 focus:border-slate-900 focus:bg-white focus:outline-none text-xs font-semibold text-slate-800">

        <button type="submit" class="w-full py-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-amber-300 font-mono text-xs font-black uppercase tracking-wider shadow-xs transition cursor-pointer">
            SIMPAN PENGATURAN TANGGAL INI →
        </button>
    </form>
</div>
