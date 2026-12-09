@php
    $wsHours    = $workshopHours ?? \App\Http\Controllers\SuperAdmin\MonitoringController::getWorkshopHours();
    $wsStatus   = $workshopStatus ?? \App\Http\Controllers\SuperAdmin\MonitoringController::evaluateOperatingStatus();
    $simSlots   = $previewSlots ?? \App\Http\Controllers\SuperAdmin\MonitoringController::generateDynamicTimeSlots(false, $wsHours, 90);
    $cutoffStr  = $wsStatus['last_entry_time'] ?? \App\Http\Controllers\SuperAdmin\MonitoringController::getLastEntryTime($wsHours);

    $jamBukaVal    = old('jam_buka', $wsHours['jam_buka'] ?? '08:00');
    $jamTutupVal   = old('jam_tutup', $wsHours['jam_tutup'] ?? '17:00');
    $intervalVal   = (int) old('interval_menit', $wsHours['interval_menit'] ?? 90);
    $bufferVal     = (int) old('buffer_tutup_menit', $wsHours['buffer_tutup_menit'] ?? 30);
    $breakOnVal    = (bool) old('istirahat_aktif', $wsHours['istirahat_aktif'] ?? false);
    $breakStartVal = old('istirahat_mulai', $wsHours['istirahat_mulai'] ?? '12:00');
    $breakEndVal   = old('istirahat_selesai', $wsHours['istirahat_selesai'] ?? '13:00');
    $modeVal       = old('mode_operasi', $wsHours['mode_operasi'] ?? 'auto');
    $hariBukaVal   = array_map('intval', (array) old('hari_buka', $wsHours['hari_buka'] ?? [1, 2, 3, 4, 5, 6, 7]));
    $pesanTutupVal = old('pesan_tutup', $wsHours['pesan_tutup'] ?? 'Bengkel sedang tutup di luar jam operasional. Layanan akan dibuka kembali sesuai jadwal.');

    $hasHoursErrors = $errors->hasAny(['jam_buka', 'jam_tutup', 'interval_menit', 'buffer_tutup_menit', 'istirahat_mulai', 'istirahat_selesai', 'mode_operasi', 'hari_buka', 'pesan_tutup']);

    $toMinutes = function (string $hhmm): int {
        [$h, $m] = array_pad(explode(':', $hhmm), 2, 0);
        return ((int) $h * 60) + (int) $m;
    };
    $openMin   = $toMinutes($jamBukaVal);
    $closeMin  = $toMinutes($jamTutupVal);
    $nowMin    = $toMinutes(now('Asia/Jakarta')->format('H:i'));
    $openPct   = round(($openMin / 1440) * 100, 2);
    $widthPct  = $closeMin > $openMin ? round((($closeMin - $openMin) / 1440) * 100, 2) : 35;
    $nowPct    = round(($nowMin / 1440) * 100, 2);

    $breakLeftPct  = round(($toMinutes($breakStartVal) / 1440) * 100, 2);
    $breakWidthPct = max(0, round((($toMinutes($breakEndVal) - $toMinutes($breakStartVal)) / 1440) * 100, 2));
@endphp

{{-- ======================================================================= --}}
{{-- VIBRANT OPERATIONAL STATUS STRIP (ABOVE THE FOLD)                       --}}
{{-- ======================================================================= --}}
<div class="lux-card rounded-2xl bg-gradient-to-r from-white via-white to-indigo-50/50 border border-slate-200/90 shadow-xs mb-5 relative overflow-hidden">
    <div id="wsAccentBar" class="absolute left-0 top-0 bottom-0 w-1.5 {{ $wsStatus['is_open'] ? 'bg-gradient-to-b from-emerald-400 to-teal-600' : 'bg-gradient-to-b from-rose-500 to-red-700' }}"></div>

    <div class="px-5 py-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div id="wsStatusIconBox" class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 border {{ $wsStatus['is_open'] ? 'bg-emerald-50 border-emerald-300 text-emerald-600' : 'bg-rose-50 border-rose-300 text-rose-600' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>

            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span id="wsStatusBadge" class="px-2.5 py-0.5 rounded-full font-mono text-[10px] font-black uppercase tracking-wider border {{ $wsStatus['is_open'] ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-rose-100 text-rose-800 border-rose-300' }}">
                        ● {{ $wsStatus['status_label'] }}
                    </span>
                    <span class="font-hud text-sm sm:text-base font-extrabold text-slate-900">
                        Jadwal: <span id="wsHeaderHoursText" class="text-indigo-700">{{ $jamBukaVal }} – {{ $jamTutupVal }} WIB</span>
                    </span>
                    <span class="px-2 py-0.5 rounded bg-cyan-50 text-cyan-800 border border-cyan-200 font-mono text-[10px] font-extrabold">
                        LAST ENTRY {{ $cutoffStr }} WIB • {{ count($simSlots) }} SESI
                    </span>
                </div>
                <p id="wsStatusDesc" class="text-[11px] font-semibold mt-0.5 truncate {{ $wsStatus['is_open'] ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ $wsStatus['pesan'] }}
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <span class="px-2.5 py-1.5 rounded-lg bg-indigo-50 text-indigo-800 border border-indigo-200 font-mono text-[10px] font-black uppercase">
                MODE: {{ strtoupper($modeVal) }}
            </span>
            <button type="button" onclick="openOperatingHoursDrawer()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-gradient-to-r from-slate-900 to-indigo-950 hover:from-indigo-700 hover:to-blue-700 text-amber-300 hover:text-white font-mono text-[11px] font-black uppercase tracking-wider shadow-xs transition cursor-pointer">
                <span>⚙ Atur Jam, ISHOMA & Sesi →</span>
            </button>
        </div>
    </div>
</div>

{{-- ======================================================================= --}}
{{-- SLIDE-OVER COMMAND DRAWER: PENGATURAN JAM BUKA/TUTUP & SIMULATOR SESI   --}}
{{-- ======================================================================= --}}
<div id="operatingHoursDrawerBackdrop"
     onclick="closeOperatingHoursDrawer()"
     class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm {{ $hasHoursErrors ? '' : 'hidden' }} transition-opacity"></div>

<aside id="operatingHoursDrawer"
       class="fixed inset-y-0 right-0 z-50 w-full max-w-4xl bg-white shadow-2xl border-l-2 border-amber-400 transform {{ $hasHoursErrors ? 'translate-x-0' : 'translate-x-full' }} transition-transform duration-300 flex flex-col">

    <div class="px-5 py-4 bg-gradient-to-r from-slate-950 via-indigo-950 to-blue-950 text-white flex items-center justify-between shrink-0">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded bg-amber-400 text-slate-950 font-mono text-[9px] font-black uppercase">OPERATIONAL COMMAND DECK</span>
                <span class="font-mono text-[10px] text-cyan-300">SYNC PELANGGAN & KASIR</span>
            </div>
            <h2 class="font-hud text-lg sm:text-xl font-bold tracking-wide mt-0.5">
                Pengaturan Jam Operasional, ISHOMA & Smart Slot Generator
            </h2>
        </div>
        <button type="button" onclick="closeOperatingHoursDrawer()"
                class="w-9 h-9 rounded-xl bg-white/15 hover:bg-white/25 text-white font-bold flex items-center justify-center cursor-pointer">
            ✕
        </button>
    </div>

    <div class="p-5 sm:p-6 overflow-y-auto flex-1 space-y-5">
        {{-- TOMBOL PRESET SHIFT CEPAT --}}
        <div class="flex flex-wrap items-center justify-between gap-2 p-3 rounded-xl bg-indigo-50/70 border border-indigo-200">
            <span class="font-mono text-[10px] font-black uppercase text-indigo-900">⚡ Preset Shift Cepat (1-Klik):</span>
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" onclick="applyShiftPreset('08:00', '17:00', 90, 30)"
                        class="px-3 py-1.5 rounded-lg bg-white hover:bg-indigo-600 text-slate-800 hover:text-white border border-indigo-200 font-mono text-[10px] font-extrabold transition cursor-pointer">
                    Reguler 08:00–17:00
                </button>
                <button type="button" onclick="applyShiftPreset('08:00', '18:00', 90, 30)"
                        class="px-3 py-1.5 rounded-lg bg-white hover:bg-indigo-600 text-slate-800 hover:text-white border border-indigo-200 font-mono text-[10px] font-extrabold transition cursor-pointer">
                    Extended 08:00–18:00
                </button>
                <button type="button" onclick="applyShiftPreset('08:00', '15:00', 60, 30)"
                        class="px-3 py-1.5 rounded-lg bg-white hover:bg-indigo-600 text-slate-800 hover:text-white border border-indigo-200 font-mono text-[10px] font-extrabold transition cursor-pointer">
                    Weekend 08:00–15:00
                </button>
            </div>
        </div>

        {{-- 24-HOUR VISUAL TELEMETRY TIMELINE BAR --}}
        <div class="p-3.5 rounded-xl bg-slate-950 text-white border border-slate-800 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2 font-mono text-[10px]">
                <span class="text-cyan-400 font-black uppercase tracking-wider">24-HOUR LIVE OPERATIONAL SPECTRUM (WIB)</span>
                <div class="flex flex-wrap items-center gap-3 text-[9px] font-bold">
                    <span class="flex items-center gap-1.5 text-emerald-300"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500 inline-block"></span> JAM BUKA</span>
                    <span class="flex items-center gap-1.5 text-amber-300"><span class="w-2.5 h-2.5 rounded-sm bg-amber-400 inline-block"></span> ISHOMA</span>
                    <span class="flex items-center gap-1.5 text-rose-300"><span class="w-2.5 h-2.5 rounded-sm bg-rose-500 inline-block"></span> WAKTU SEKARANG</span>
                </div>
            </div>

            <div class="relative h-5 w-full rounded-lg bg-slate-800/90 overflow-hidden border border-slate-700">
                <div id="timelineOpenBar"
                     class="absolute top-0 bottom-0 bg-gradient-to-r from-emerald-500 via-teal-400 to-cyan-500 transition-all duration-300"
                     style="left: {{ $openPct }}%; width: {{ $widthPct }}%;"></div>

                <div id="timelineBreakBar"
                     class="{{ $breakOnVal ? '' : 'hidden' }} absolute top-0 bottom-0 bg-amber-400/95 border-x border-slate-950 transition-all duration-300"
                     style="left: {{ $breakLeftPct }}%; width: {{ $breakWidthPct }}%;"></div>

                <div id="timelineNowNeedle"
                     class="absolute top-0 bottom-0 w-0.5 bg-rose-500 shadow-[0_0_8px_#f43f5e] z-10"
                     style="left: {{ $nowPct }}%;"></div>
            </div>

            <div class="flex justify-between font-mono text-[9px] text-slate-400">
                <span>00:00</span><span>04:00</span><span>08:00</span><span>12:00</span><span>16:00</span><span>20:00</span><span>23:59</span>
            </div>
        </div>

        {{-- FORM PENGATURAN --}}
        <form method="POST" action="{{ route('superadmin.monitoring.hours.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <div class="lg:col-span-7 p-4 rounded-xl bg-slate-50 border border-slate-200/90 space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-[10px] font-black uppercase tracking-wider text-indigo-900">
                            1. KONFIGURASI JAM & SMART SLOT GENERATOR
                        </span>
                        <span class="font-mono text-[10px] font-bold text-indigo-600">Sync Pelanggan</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-mono text-[10px] font-black uppercase text-slate-600 mb-1">Jam Buka (WIB)</label>
                            <input type="time" id="wsJamBukaInput" name="jam_buka" value="{{ $jamBukaVal }}" required oninput="recalculateLivePreview()"
                                   class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 focus:border-indigo-600 focus:outline-none font-mono text-xs font-black text-slate-900">
                        </div>
                        <div>
                            <label class="block font-mono text-[10px] font-black uppercase text-slate-600 mb-1">Jam Tutup (WIB)</label>
                            <input type="time" id="wsJamTutupInput" name="jam_tutup" value="{{ $jamTutupVal }}" required oninput="recalculateLivePreview()"
                                   class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 focus:border-indigo-600 focus:outline-none font-mono text-xs font-black text-slate-900">
                        </div>
                        <div>
                            <label class="block font-mono text-[10px] font-black uppercase text-slate-600 mb-1">Interval Sesi</label>
                            <select id="wsIntervalInput" name="interval_menit" onchange="recalculateLivePreview()"
                                    class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 focus:border-indigo-600 focus:outline-none font-mono text-xs font-black text-slate-900">
                                <option value="60" {{ $intervalVal === 60 ? 'selected' : '' }}>Per 60 Menit</option>
                                <option value="90" {{ $intervalVal === 90 ? 'selected' : '' }}>Per 90 Menit</option>
                                <option value="120" {{ $intervalVal === 120 ? 'selected' : '' }}>Per 120 Menit</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-mono text-[10px] font-black uppercase text-slate-600 mb-1">Batas Masuk Akhir</label>
                            <select id="wsBufferInput" name="buffer_tutup_menit" onchange="recalculateLivePreview()"
                                    class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 focus:border-indigo-600 focus:outline-none font-mono text-xs font-black text-slate-900">
                                <option value="0" {{ $bufferVal === 0 ? 'selected' : '' }}>Tepat Jam Tutup</option>
                                <option value="30" {{ $bufferVal === 30 ? 'selected' : '' }}>30 Mnt Sblm Tutup</option>
                                <option value="45" {{ $bufferVal === 45 ? 'selected' : '' }}>45 Mnt Sblm Tutup</option>
                                <option value="60" {{ $bufferVal === 60 ? 'selected' : '' }}>60 Mnt Sblm Tutup</option>
                            </select>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-slate-200 space-y-2">
                        <label class="inline-flex items-center gap-2 text-xs font-extrabold text-slate-800 cursor-pointer select-none">
                            <input type="checkbox" id="wsBreakActiveInput" name="istirahat_aktif" value="1" {{ $breakOnVal ? 'checked' : '' }} onchange="toggleBreakInputs()" class="w-4 h-4 accent-amber-500 rounded">
                            <span>Aktifkan Jeda Istirahat (ISHOMA)</span>
                        </label>
                        <div id="wsBreakTimeGroup" class="{{ $breakOnVal ? 'flex' : 'hidden' }} items-center gap-2 font-mono text-xs pt-1">
                            <input type="time" id="wsBreakStartInput" name="istirahat_mulai" value="{{ $breakStartVal }}" oninput="recalculateLivePreview()" class="px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-300 font-bold text-slate-900">
                            <span class="font-bold text-slate-400">s/d</span>
                            <input type="time" id="wsBreakEndInput" name="istirahat_selesai" value="{{ $breakEndVal }}" oninput="recalculateLivePreview()" class="px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-300 font-bold text-slate-900">
                            <span class="text-[10px] font-bold text-slate-500">WIB</span>
                        </div>
                    </div>

                    <div class="space-y-1.5 pt-1">
                        <span class="block font-mono text-[10px] font-black uppercase text-slate-500">Hari Operasional Aktif:</span>
                        @php $daysMap = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min']; @endphp
                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach($daysMap as $dNum => $dLbl)
                                <label class="cursor-pointer select-none">
                                    <input type="checkbox" name="hari_buka[]" value="{{ $dNum }}" {{ in_array($dNum, $hariBukaVal, true) ? 'checked' : '' }} class="peer sr-only">
                                    <span class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg font-mono text-[11px] font-black border transition bg-white text-slate-400 border-slate-200 peer-checked:bg-indigo-600 peer-checked:text-white peer-checked:border-indigo-600">
                                        {{ $dLbl }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5 p-4 rounded-xl bg-slate-50 border border-slate-200/90 flex flex-col justify-between space-y-3">
                    <div class="space-y-2.5">
                        <span class="block font-mono text-[10px] font-black uppercase tracking-wider text-indigo-900">
                            2. MODE KENDALI SISTEM & OVERRIDE
                        </span>

                        <div class="grid grid-cols-1 gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="mode_operasi" value="auto" {{ $modeVal === 'auto' ? 'checked' : '' }} class="peer sr-only">
                                <div class="p-2.5 rounded-xl bg-white border border-slate-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50/70 flex items-center justify-between transition">
                                    <div>
                                        <span class="block text-xs font-extrabold text-slate-900">Auto-Pilot Sesuai Jadwal</span>
                                        <span class="block text-[10px] text-slate-500">Buka & tutup otomatis sesuai WIB</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-mono text-[9px] font-black">AUTO</span>
                                </div>
                            </label>

                            <label class="cursor-pointer">
                                <input type="radio" name="mode_operasi" value="force_open" {{ $modeVal === 'force_open' ? 'checked' : '' }} class="peer sr-only">
                                <div class="p-2.5 rounded-xl bg-white border border-slate-200 peer-checked:border-amber-500 peer-checked:bg-amber-50/70 flex items-center justify-between transition">
                                    <div>
                                        <span class="block text-xs font-extrabold text-slate-900">Buka Lembur (Force Open)</span>
                                        <span class="block text-[10px] text-slate-500">Buka manual di luar jam reguler</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-mono text-[9px] font-black">OVERTIME</span>
                                </div>
                            </label>

                            <label class="cursor-pointer">
                                <input type="radio" name="mode_operasi" value="force_closed" {{ $modeVal === 'force_closed' ? 'checked' : '' }} class="peer sr-only">
                                <div class="p-2.5 rounded-xl bg-white border border-slate-200 peer-checked:border-rose-600 peer-checked:bg-rose-50/70 flex items-center justify-between transition">
                                    <div>
                                        <span class="block text-xs font-extrabold text-slate-900">Kunci Tutup (Emergency Lock)</span>
                                        <span class="block text-[10px] text-slate-500">Tutup booking & tampilkan pesan</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-mono text-[9px] font-black">LOCKED</span>
                                </div>
                            </label>
                        </div>

                        <div>
                            <label class="block font-mono text-[10px] font-black uppercase text-slate-600 mb-1">Pesan Pengumuman Tutup:</label>
                            <input type="text" name="pesan_tutup" value="{{ $pesanTutupVal }}" maxlength="250"
                                   class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 focus:border-indigo-600 focus:outline-none text-xs font-semibold text-slate-800">
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white font-mono text-xs font-black uppercase tracking-wider shadow-md transition cursor-pointer">
                        SIMPAN & TERAPKAN KE PELANGGAN →
                    </button>
                </div>
            </div>
        </form>

        {{-- LIVE SIMULATOR PRATINJAU SESI DI PORTAL PELANGGAN --}}
        <div class="p-4 rounded-xl bg-indigo-50/70 border border-indigo-200 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded bg-indigo-600 text-white font-mono text-[9px] font-black uppercase">LIVE SIMULATOR</span>
                    <span class="text-xs font-extrabold text-slate-900">Pratinjau Kartu Sesi di Halaman Booking Pelanggan:</span>
                </div>
                <span id="simSummaryBadge" class="font-mono text-[10px] font-black text-indigo-800">
                    {{ count($simSlots) }} Sesi • Last Entry {{ $cutoffStr }} WIB
                </span>
            </div>

            <div id="liveCustomerSlotsPreview" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2">
                @foreach($simSlots as $sl)
                    <div class="p-2.5 rounded-xl bg-white border border-indigo-200 shadow-xs">
                        <span class="block font-mono text-[9px] font-bold text-indigo-600">{{ $sl['label'] }}</span>
                        <span class="block font-mono text-sm font-black text-slate-900 mt-0.5">{{ $sl['jam'] }} WIB</span>
                        <span class="block font-mono text-[9px] text-slate-400 mt-0.5">Selesai ± {{ $sl['finish_at'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</aside>

<script>
    window.openOperatingHoursDrawer = function () {
        document.getElementById('operatingHoursDrawerBackdrop')?.classList.remove('hidden');
        document.getElementById('operatingHoursDrawer')?.classList.remove('translate-x-full');
    };

    window.closeOperatingHoursDrawer = function () {
        document.getElementById('operatingHoursDrawerBackdrop')?.classList.add('hidden');
        document.getElementById('operatingHoursDrawer')?.classList.add('translate-x-full');
    };

    function timeStrToMins(str) {
        if (!str || !str.includes(':')) return 0;
        const [h, m] = str.split(':').map(Number);
        return (h * 60) + m;
    }

    function minsToTimeStr(totalMins) {
        const normalized = ((totalMins % 1440) + 1440) % 1440;
        const h = String(Math.floor(normalized / 60)).padStart(2, '0');
        const m = String(normalized % 60).padStart(2, '0');
        return `${h}:${m}`;
    }

    window.toggleBreakInputs = function () {
        const cb = document.getElementById('wsBreakActiveInput');
        const grp = document.getElementById('wsBreakTimeGroup');
        if (cb && grp) {
            grp.classList.toggle('hidden', !cb.checked);
            grp.classList.toggle('flex', cb.checked);
        }
        window.recalculateLivePreview();
    };

    window.applyShiftPreset = function (openTime, closeTime, intervalMin, bufferMin) {
        document.getElementById('wsJamBukaInput').value  = openTime;
        document.getElementById('wsJamTutupInput').value = closeTime;
        document.getElementById('wsIntervalInput').value = String(intervalMin);
        document.getElementById('wsBufferInput').value   = String(bufferMin);
        window.recalculateLivePreview();
    };

    window.recalculateLivePreview = function () {
        const openStr    = document.getElementById('wsJamBukaInput')?.value || '08:00';
        const closeStr   = document.getElementById('wsJamTutupInput')?.value || '17:00';
        const interval   = parseInt(document.getElementById('wsIntervalInput')?.value || '90', 10);
        const buffer     = parseInt(document.getElementById('wsBufferInput')?.value || '30', 10);
        const breakOn    = document.getElementById('wsBreakActiveInput')?.checked || false;
        const breakStart = document.getElementById('wsBreakStartInput')?.value || '12:00';
        const breakEnd   = document.getElementById('wsBreakEndInput')?.value || '13:00';

        const headerText = document.getElementById('wsHeaderHoursText');
        if (headerText) headerText.textContent = `${openStr} – ${closeStr} WIB`;

        let openMin  = timeStrToMins(openStr);
        let closeMin = timeStrToMins(closeStr);
        if (closeMin <= openMin) closeMin += 1440;

        const openBar = document.getElementById('timelineOpenBar');
        if (openBar) {
            const leftPct  = Math.min(100, (openMin / 1440) * 100);
            const widthPct = Math.min(100 - leftPct, ((closeMin - openMin) / 1440) * 100);
            openBar.style.left  = `${leftPct.toFixed(2)}%`;
            openBar.style.width = `${widthPct.toFixed(2)}%`;
        }

        const breakBar = document.getElementById('timelineBreakBar');
        const bStartMin = timeStrToMins(breakStart);
        const bEndMin   = timeStrToMins(breakEnd);
        if (breakBar) {
            if (breakOn && bEndMin > bStartMin) {
                breakBar.classList.remove('hidden');
                breakBar.style.left  = `${((bStartMin / 1440) * 100).toFixed(2)}%`;
                breakBar.style.width = `${(((bEndMin - bStartMin) / 1440) * 100).toFixed(2)}%`;
            } else {
                breakBar.classList.add('hidden');
            }
        }

        const cutoffMin = Math.max(openMin, closeMin - buffer);
        const slots = [];
        let cursor = openMin;
        let idx = 1;

        while (cursor <= cutoffMin && idx <= 24) {
            if (breakOn && bEndMin > bStartMin && cursor >= bStartMin && cursor < bEndMin) {
                cursor = bEndMin;
                if (cursor > cutoffMin) break;
            }
            const jamLbl = minsToTimeStr(cursor);
            const finLbl = minsToTimeStr(cursor + 90);
            const hr = Math.floor((cursor % 1440) / 60);
            const period = hr < 11 ? 'Sesi Pagi' : (hr < 15 ? 'Sesi Siang' : (hr < 18 ? 'Sesi Sore' : 'Sesi Malam'));

            slots.push({ label: `${period} ${idx}`, jam: jamLbl, finish: finLbl });
            cursor += Math.max(30, interval);
            idx++;
        }

        const simBadge = document.getElementById('simSummaryBadge');
        if (simBadge) simBadge.textContent = `${slots.length} Sesi • Last Entry ${minsToTimeStr(cutoffMin)} WIB`;

        const grid = document.getElementById('liveCustomerSlotsPreview');
        if (grid) {
            grid.innerHTML = slots.map(s => `
                <div class="p-2.5 rounded-xl bg-white border border-indigo-200 shadow-xs">
                    <span class="block font-mono text-[9px] font-bold text-indigo-600">${s.label}</span>
                    <span class="block font-mono text-sm font-black text-slate-900 mt-0.5">${s.jam} WIB</span>
                    <span class="block font-mono text-[9px] text-slate-400 mt-0.5">Selesai ± ${s.finish}</span>
                </div>
            `).join('');
        }
    };
</script>
