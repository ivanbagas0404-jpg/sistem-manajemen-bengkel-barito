<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200">
        <div class="flex items-center gap-2.5">
            <span class="px-2.5 py-0.5 bg-slate-900 text-cyan-400 font-mono text-xs font-black">02</span>
            <h2 class="text-xs sm:text-sm font-black uppercase tracking-wider text-slate-900">
                Pilih Jam Kedatangan (WIB) <span class="text-red-500">*</span>
            </h2>
        </div>
        <span class="text-xs font-bold px-2.5 py-0.5 bg-blue-50 text-blue-800 border border-blue-200">
            Buka {{ $dynOpenTime }}–{{ $dynCloseTime }} WIB • Durasi ±{{ $estimasiDurasi }} Menit
        </span>
    </div>

    {{-- Bar Ringkasan Estimasi Waktu --}}
    <div class="carbon-bg text-white p-4 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-cyan-500/15 border border-cyan-400/30 text-cyan-300 flex items-center justify-center shrink-0 hud-btn">
                <i data-lucide="timer" class="w-5 h-5"></i>
            </div>
            <div>
                <span class="text-xs text-slate-300 font-bold uppercase block">
                    {{ $isWashOnly ? 'Estimasi Waktu Cuci' : 'Estimasi Pengerjaan Pit' }} ({{ $selectedDateFormatted }})
                </span>
                <p class="text-xs sm:text-sm font-black mt-0.5">
                    Jam Datang: <span id="telemetryArriveText" class="font-mono text-cyan-400">{{ $defaultActiveTime }} WIB</span>
                    <span class="mx-1.5 text-slate-400">→</span>
                    Estimasi Selesai: <span id="telemetryFinishText" class="font-mono text-emerald-400">± {{ $defaultFinishTime }} WIB</span>
                </p>
            </div>
        </div>
        <span id="telemetryDensityBadge" class="px-2.5 py-1 bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-xs font-black uppercase self-start sm:self-center">
            JADWAL LANCAR
        </span>
    </div>

    {{-- Grid Sesi Operasional --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        @foreach($timeSlots as $slot)
            @php
                $antreCount = $slot['antre'];
                $cap        = $slot['capacity'];
                $loadPct    = min(100, (int) round(($antreCount / max(1, $cap)) * 100));
                $isPassed   = $slot['is_passed'];
                $isActive   = !$isPassed && ($defaultActiveTime === $slot['jam']);

                if ($antreCount >= $cap) {
                    $densityText  = 'PADAT';
                    $densityBadge = 'bg-amber-400 text-slate-950';
                    $barFill      = 'bg-amber-400';
                } elseif ($antreCount > 0) {
                    $densityText  = "{$antreCount} ANTRE";
                    $densityBadge = 'bg-blue-100 text-blue-900';
                    $barFill      = 'bg-blue-500';
                } else {
                    $densityText  = 'LENGANG';
                    $densityBadge = 'bg-emerald-100 text-emerald-900';
                    $barFill      = 'bg-emerald-500';
                }
            @endphp

            @if($isPassed)
                <div class="p-4 border border-slate-200 bg-slate-100 text-slate-500 opacity-65 cursor-not-allowed select-none flex flex-col justify-between gap-2 hud-btn">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-base font-black line-through">{{ $slot['jam'] }} WIB</span>
                        <span class="px-2 py-0.5 bg-slate-200 text-slate-600 text-[10px] font-black">SESI LEWAT</span>
                    </div>
                    <div class="text-xs">
                        <span class="block font-bold">{{ $slot['label'] }}</span>
                        <span class="text-[11px]">Waktu sesi hari ini telah berlalu</span>
                    </div>
                </div>
            @else
                <button type="button"
                        data-jam="{{ $slot['jam'] }}"
                        data-finish="{{ $slot['finish_at'] }}"
                        data-antre="{{ $antreCount }}"
                        data-cap="{{ $cap }}"
                        onclick="selectTimeSlot('{{ $slot['jam'] }}', '{{ $slot['finish_at'] }}', {{ $antreCount }}, {{ $cap }}, this)"
                        class="time-slot-btn min-h-[88px] text-left p-4 border-2 transition-all flex flex-col justify-between gap-2.5 hud-btn cursor-pointer {{ $isActive ? 'border-cyan-500 bg-slate-900 text-white shadow-lg' : 'border-slate-200 bg-slate-50 hover:border-slate-900 hover:bg-white text-slate-900' }}">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <span class="slot-code text-[11px] font-bold block {{ $isActive ? 'text-cyan-400' : 'text-slate-500' }}">
                                {{ $slot['label'] }}
                            </span>
                            <span class="font-mono text-lg font-black tracking-wider">{{ $slot['jam'] }} WIB</span>
                        </div>
                        <span class="slot-badge text-[10px] font-black px-2 py-0.5 {{ $isActive ? 'bg-cyan-400 text-slate-950' : $densityBadge }}">
                            {{ $densityText }}
                        </span>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="slot-sub {{ $isActive ? 'text-slate-200' : 'text-slate-600' }}">
                                Selesai ± <strong class="font-mono">{{ $slot['finish_at'] }} WIB</strong>
                            </span>
                            <span class="slot-state text-[10px] font-black {{ $isActive ? 'text-cyan-400' : 'text-slate-500' }}">
                                {{ $isActive ? 'TERPILIH' : 'PILIH' }}
                            </span>
                        </div>
                        <div class="w-full h-1 {{ $isActive ? 'bg-white/15' : 'bg-slate-200' }} overflow-hidden">
                            <div class="h-full {{ $isActive ? 'bg-cyan-400' : $barFill }}" style="width: {{ max(18, $loadPct) }}%"></div>
                        </div>
                    </div>
                </button>
            @endif
        @endforeach
    </div>

    {{-- Opsi Jam Kustom Dalam Jam Operasional Dinamis --}}
    <div class="p-3.5 bg-slate-50 border border-slate-200 space-y-2">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none text-xs sm:text-sm font-bold text-slate-800">
                <input type="checkbox" id="customTimeToggle" onchange="toggleCustomTime(this)"
                       class="w-4 h-4 text-blue-600 border-slate-300 focus:ring-blue-500">
                <span>Atur Jam Kedatangan Spesifik ({{ $dynOpenTime }} – {{ $dynLastEntry }} WIB)</span>
            </label>

            <div id="customTimeWrapper" class="hidden flex items-center gap-2">
                <input type="time" id="customTimeInput"
                       min="{{ $dynOpenTime }}"
                       max="{{ $dynLastEntry }}"
                       value="{{ $defaultActiveTime }}"
                       onchange="applyCustomTime(this.value)"
                       class="min-h-[40px] px-3 py-1.5 bg-white border-2 border-blue-600 font-mono text-xs sm:text-sm font-black text-slate-900 outline-none">
                <span class="text-xs font-bold text-slate-600">WIB</span>
            </div>
        </div>
        <p id="customTimeNotice" class="hidden text-xs font-bold text-amber-700"></p>
    </div>
</div>
