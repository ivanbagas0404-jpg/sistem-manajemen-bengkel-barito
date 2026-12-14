@if($isWashOnly)
    <div class="p-4 bg-emerald-50/80 border-l-4 border-emerald-500 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                <i data-lucide="sparkles" class="w-5 h-5"></i>
            </div>
            <div>
                <span class="text-xs font-black uppercase tracking-wider text-emerald-900 block">
                    Jalur Cepat Cuci Kendaraan • Tanpa Lembar SPK Mekanik
                </span>
                <p class="text-xs sm:text-sm text-slate-700 mt-1 leading-relaxed">
                    Layanan cuci tidak memerlukan pengisian odometer maupun keluhan mekanik. Tunjukkan <strong>Tiket Cuci Digital</strong> saat tiba di area cuci Auto Barito Garage.
                </p>
            </div>
        </div>
        <span class="px-3 py-1 bg-emerald-600 text-white text-xs font-black uppercase shrink-0 self-start sm:self-center">
            SIAP TERBIT
        </span>
    </div>
@else
    <input type="hidden" name="urgency_level" id="urgencyLevelInput" value="{{ old('urgency_level', 'Rutin / Berkala') }}">

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200">
            <div class="flex items-center gap-2.5">
                <span class="px-2.5 py-0.5 bg-slate-900 text-cyan-400 font-mono text-xs font-black">03</span>
                <h2 class="text-xs sm:text-sm font-black uppercase tracking-wider text-slate-900">
                    Detail Diagnostik & Keluhan (Lembar SPK Mekanik) <span class="text-red-500">*</span>
                </h2>
            </div>
            <span class="text-xs font-bold px-2.5 py-0.5 bg-amber-100 text-amber-900 border border-amber-300">
                Wajib untuk {{ ucfirst($resolvedType) }}
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 bg-slate-50 p-4 border border-slate-200">
            <div class="md:col-span-8 space-y-2">
                <label class="block text-xs font-black uppercase tracking-wider text-slate-700">
                    Tingkat Prioritas / Kondisi Kendaraan
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <button type="button" onclick="selectUrgency('Rutin / Berkala', this)"
                            class="urgency-btn min-h-[42px] px-3 py-2 border-2 border-cyan-500 bg-slate-900 text-cyan-400 text-xs font-black uppercase text-center transition cursor-pointer">
                        Rutin / Berkala
                    </button>
                    <button type="button" onclick="selectUrgency('Gejala Ringan', this)"
                            class="urgency-btn min-h-[42px] px-3 py-2 border border-slate-300 bg-white hover:border-slate-900 text-slate-800 text-xs font-black uppercase text-center transition cursor-pointer">
                        Gejala Ringan
                    </button>
                    <button type="button" onclick="selectUrgency('Prioritas / Urgent', this)"
                            class="urgency-btn min-h-[42px] px-3 py-2 border border-slate-300 bg-white hover:border-red-600 text-slate-800 text-xs font-black uppercase text-center transition cursor-pointer">
                        Prioritas / Urgent
                    </button>
                </div>
            </div>

            <div class="md:col-span-4 space-y-2">
                <label for="odometerInput" class="block text-xs font-black uppercase tracking-wider text-slate-700">
                    Estimasi Odometer (KM)
                </label>
                <div class="relative">
                    <input type="text" id="odometerInput" name="odometer_km"
                           value="{{ old('odometer_km') }}"
                           oninput="syncSpkPreview()"
                           placeholder="Misal: 85.400"
                           class="w-full min-h-[42px] px-3 py-2 bg-white border border-slate-300 focus:border-blue-600 font-mono text-xs sm:text-sm font-black text-slate-900 outline-none">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 font-mono text-xs font-bold text-slate-500">KM</span>
                </div>
            </div>
        </div>

        <div class="border border-slate-200 bg-white p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-black uppercase tracking-wider text-slate-700">
                    Pilih Gejala Kendaraan untuk Ditambahkan ke Catatan SPK Mekanik:
                </span>
                <button type="button" onclick="clearAllSymptoms()"
                        class="text-xs font-bold text-red-600 hover:underline cursor-pointer">
                    Reset Pilihan
                </button>
            </div>

            <div class="flex flex-wrap gap-1.5 pb-2 border-b border-slate-100">
                <button type="button" onclick="switchDiagnosticTab('engine', this)"
                        class="diag-tab-btn min-h-[38px] px-3 py-1.5 bg-slate-900 text-cyan-400 text-xs font-black uppercase cursor-pointer">
                    Mesin & Performa
                </button>
                <button type="button" onclick="switchDiagnosticTab('chassis', this)"
                        class="diag-tab-btn min-h-[38px] px-3 py-1.5 bg-slate-100 text-slate-800 hover:bg-slate-200 text-xs font-black uppercase cursor-pointer">
                    Kaki-Kaki & Rem
                </button>
                <button type="button" onclick="switchDiagnosticTab('electric', this)"
                        class="diag-tab-btn min-h-[38px] px-3 py-1.5 bg-slate-100 text-slate-800 hover:bg-slate-200 text-xs font-black uppercase cursor-pointer">
                    Kelistrikan & AC
                </button>
                <button type="button" onclick="switchDiagnosticTab('drivetrain', this)"
                        class="diag-tab-btn min-h-[38px] px-3 py-1.5 bg-slate-100 text-slate-800 hover:bg-slate-200 text-xs font-black uppercase cursor-pointer">
                    Transmisi & Kopling
                </button>
            </div>

            <div id="diagPanel_engine" class="diag-panel flex flex-wrap gap-2">
                @foreach(['Ganti oli mesin & filter oli', 'Tune up & bersihkan throttle body / EGR', 'Tarikan terasa berat / brebet', 'Mesin bergetar kasar saat idle', 'Purging / kalibrasi injektor diesel', 'Cek kebocoran oli / cairan radiator'] as $sym)
                    <button type="button" onclick="toggleSymptomChip('{{ $sym }}', this)"
                            class="symptom-chip min-h-[38px] px-3 py-1.5 bg-slate-50 hover:border-slate-900 border border-slate-300 text-xs font-bold text-slate-800 transition flex items-center gap-1.5 cursor-pointer">
                        <span class="chip-plus font-mono text-blue-600 font-black">+</span>
                        <span>{{ $sym }}</span>
                    </button>
                @endforeach
            </div>

            <div id="diagPanel_chassis" class="diag-panel hidden flex flex-wrap gap-2">
                @foreach(['Bunyi gluduk di kaki-kaki depan saat jalan rusak', 'Cek ketebalan kampas & minyak rem', 'Setir bergetar saat kecepatan tinggi', 'Rem berdecit / kurang pakem', 'Cek kondisi shockbreaker, ball joint & tie rod'] as $sym)
                    <button type="button" onclick="toggleSymptomChip('{{ $sym }}', this)"
                            class="symptom-chip min-h-[38px] px-3 py-1.5 bg-slate-50 hover:border-slate-900 border border-slate-300 text-xs font-bold text-slate-800 transition flex items-center gap-1.5 cursor-pointer">
                        <span class="chip-plus font-mono text-blue-600 font-black">+</span>
                        <span>{{ $sym }}</span>
                    </button>
                @endforeach
            </div>

            <div id="diagPanel_electric" class="diag-panel hidden flex flex-wrap gap-2">
                @foreach(['Scan OBD2 / indikator Check Engine menyala', 'AC kurang dingin / bau apek', 'Cek kesehatan aki & sistem pengisian alternator', 'Starter terasa berat di pagi hari', 'Cek lampu utama, sein & kelistrikan bodi'] as $sym)
                    <button type="button" onclick="toggleSymptomChip('{{ $sym }}', this)"
                            class="symptom-chip min-h-[38px] px-3 py-1.5 bg-slate-50 hover:border-slate-900 border border-slate-300 text-xs font-bold text-slate-800 transition flex items-center gap-1.5 cursor-pointer">
                        <span class="chip-plus font-mono text-blue-600 font-black">+</span>
                        <span>{{ $sym }}</span>
                    </button>
                @endforeach
            </div>

            <div id="diagPanel_drivetrain" class="diag-panel hidden flex flex-wrap gap-2">
                @foreach(['Kuras / ganti oli transmisi & gardan', 'Perpindahan gigi terasa keras / nyangkut', 'Transmisi matic terasa jedug / telat respons', 'Kopling terasa selip / pedal keras', 'Bunyi dengung dari area gardan / as roda'] as $sym)
                    <button type="button" onclick="toggleSymptomChip('{{ $sym }}', this)"
                            class="symptom-chip min-h-[38px] px-3 py-1.5 bg-slate-50 hover:border-slate-900 border border-slate-300 text-xs font-bold text-slate-800 transition flex items-center gap-1.5 cursor-pointer">
                        <span class="chip-plus font-mono text-blue-600 font-black">+</span>
                        <span>{{ $sym }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="space-y-2">
            <div class="flex items-center justify-between">
                <label for="complaintInput" class="text-xs font-extrabold uppercase tracking-wider text-slate-800">
                    Catatan Detail Keluhan / Permintaan Sparepart
                </label>
                <span id="complaintCharCount" class="font-mono text-xs font-bold text-slate-500">0 / 500</span>
            </div>

            <textarea id="complaintInput"
                      name="complaint"
                      rows="3"
                      maxlength="500"
                      oninput="syncSpkPreview()"
                      placeholder="Klik gejala di atas atau jelaskan detail bunyi, kondisi mesin, maupun sparepart yang ingin dicek mekanik..."
                      class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 focus:bg-white focus:border-blue-600 outline-none text-xs sm:text-sm text-slate-900 transition">{{ old('complaint') }}</textarea>

            <div class="p-3.5 bg-slate-900 text-slate-100 border-l-4 border-cyan-400 text-xs space-y-1">
                <div class="flex items-center justify-between text-[11px] text-cyan-300 font-bold">
                    <span>Pratinjau Catatan SPK Mekanik</span>
                    <span>Otomatis Tercetak di Kasir</span>
                </div>
                <p id="spkLivePreview" class="text-slate-200 leading-relaxed font-mono">
                    [PRIORITAS: RUTIN / BERKALA] Belum ada keluhan spesifik ditambahkan.
                </p>
            </div>
        </div>
    </div>
@endif
