<div class="lux-card rounded-2xl bg-white border border-slate-200/90 p-5 sm:p-6 flex flex-col justify-between">
    <div>
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="font-mono text-[10px] font-black uppercase tracking-widest text-violet-700">
                ATURAN GLOBAL OTOMATIS (SET ONCE)
            </span>
            <span class="px-2.5 py-0.5 rounded-full bg-violet-50 text-violet-700 border border-violet-200 font-mono text-[10px] font-black">
                AUTO-RUN SETIAP HARI
            </span>
        </div>

        <h2 class="text-base font-extrabold text-slate-900">Kuota Standar Harian & Libur Rutin</h2>
        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
            Cukup atur <strong>sekali saja</strong>. Sistem otomatis menerapkan kuota ini setiap hari ke Portal Pelanggan & Kasir. Layanan <strong>Cuci</strong> bebas kuota (Unlimited).
        </p>

        {{-- PRESET KAPASITAS 1-KLIK --}}
        <div class="mt-4 p-3 rounded-xl bg-violet-50/70 border border-violet-200/80">
            <span class="block font-mono text-[9px] font-black uppercase tracking-wider text-violet-800 mb-2">
                ⚡ Preset Kapasitas Cepat (1-Klik):
            </span>
            <div class="flex flex-wrap gap-1.5">
                <button type="button" onclick="applyGlobalQuotaPreset(15, 8)"
                        class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-violet-600 text-slate-800 hover:text-white border border-violet-200 font-mono text-[10px] font-extrabold transition cursor-pointer">
                    Normal (15 / 8)
                </button>
                <button type="button" onclick="applyGlobalQuotaPreset(22, 12)"
                        class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-violet-600 text-slate-800 hover:text-white border border-violet-200 font-mono text-[10px] font-extrabold transition cursor-pointer">
                    Akhir Pekan / Ramai (22 / 12)
                </button>
                <button type="button" onclick="applyGlobalQuotaPreset(8, 4)"
                        class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-violet-600 text-slate-800 hover:text-white border border-violet-200 font-mono text-[10px] font-extrabold transition cursor-pointer">
                    Mekanik Terbatas (8 / 4)
                </button>
            </div>
        </div>

        <form method="POST" action="{{ route('superadmin.kuota.global') }}" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" name="weekly_closed_days_submitted" value="1">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="globalKuotaServisInput" class="block font-mono text-[10px] font-extrabold uppercase text-slate-600 mb-1.5">
                        Kuota Servis / Hari *
                    </label>
                    <input type="number"
                           id="globalKuotaServisInput"
                           name="kuota_servis"
                           min="0"
                           max="500"
                           required
                           value="{{ old('kuota_servis', $globalDefaults['kuota_servis']) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:border-violet-600 focus:bg-white focus:outline-none font-mono text-sm font-black text-slate-900">
                </div>

                <div>
                    <label for="globalKuotaKomboInput" class="block font-mono text-[10px] font-extrabold uppercase text-slate-600 mb-1.5">
                        Kuota Kombo / Hari *
                    </label>
                    <input type="number"
                           id="globalKuotaKomboInput"
                           name="kuota_kombo"
                           min="0"
                           max="500"
                           required
                           value="{{ old('kuota_kombo', $globalDefaults['kuota_kombo']) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:border-violet-600 focus:bg-white focus:outline-none font-mono text-sm font-black text-indigo-700">
                </div>

                <div>
                    <label class="block font-mono text-[10px] font-extrabold uppercase text-slate-600 mb-1.5">
                        Layanan Cuci / Hari
                    </label>
                    <div class="w-full px-3.5 py-2.5 rounded-xl bg-teal-50 border border-teal-200 font-mono text-xs font-black text-teal-800 flex items-center justify-between">
                        <span>UNLIMITED</span>
                        <span>∞</span>
                    </div>
                </div>
            </div>

            <!-- Libur Rutin Mingguan (Otomatis tiap minggu) -->
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                <span class="block font-mono text-[10px] font-extrabold uppercase text-slate-600">
                    Libur Rutin Mingguan (Opsional — Otomatis Tutup Tiap Minggu):
                </span>
                @php
                    $dayOptions = [
                        0 => 'Minggu',
                        1 => 'Senin',
                        2 => 'Selasa',
                        3 => 'Rabu',
                        4 => 'Kamis',
                        5 => 'Jumat',
                        6 => 'Sabtu',
                    ];
                    $savedWeeklyClosed = $globalDefaults['weekly_closed_days'] ?? [];
                @endphp
                <div class="flex flex-wrap gap-2">
                    @foreach($dayOptions as $dayIdx => $dayLabel)
                        <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 hover:border-rose-300 text-xs font-bold text-slate-700 cursor-pointer select-none">
                            <input type="checkbox"
                                   name="weekly_closed_days[]"
                                   value="{{ $dayIdx }}"
                                   {{ in_array($dayIdx, $savedWeeklyClosed, true) ? 'checked' : '' }}
                                   class="accent-rose-600 rounded">
                            <span>{{ $dayLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="space-y-2 pt-1">
                <label class="flex items-center gap-2.5 text-xs font-bold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="auto_lock_on_zero" value="1" {{ ($globalDefaults['auto_lock_on_zero'] ?? true) ? 'checked' : '' }} class="w-4 h-4 accent-violet-600 rounded">
                    <span>Kunci otomatis booking pelanggan jika sisa kuota habis (0)</span>
                </label>

                <label class="flex items-center gap-2.5 text-xs font-bold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="apply_today" value="1" checked class="w-4 h-4 accent-violet-600 rounded">
                    <span>Terapkan langsung ke jadwal hari ini ({{ now('Asia/Jakarta')->translatedFormat('d M Y') }})</span>
                </label>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-violet-600 hover:bg-violet-500 text-white font-mono text-xs font-black uppercase tracking-wider shadow-md shadow-violet-600/20 transition cursor-pointer">
                SIMPAN ATURAN GLOBAL OTOMATIS →
            </button>
        </form>
    </div>
</div>
