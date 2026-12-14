<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200">
        <div class="flex items-center gap-2.5">
            <span class="px-2.5 py-0.5 bg-slate-900 text-cyan-400 font-mono text-xs font-black">01</span>
            <h2 class="text-xs sm:text-sm font-black uppercase tracking-wider text-slate-900">
                {{ $isWashOnly ? 'Pilih Tanggal Kedatangan Cuci' : 'Pilih Tanggal Kedatangan (Kalender Kuota)' }} <span class="text-red-500">*</span>
            </h2>
        </div>
        <span class="text-xs font-bold text-blue-700">
            {{ $selectedDateFormatted }}
        </span>
    </div>

    <div class="border border-slate-300 bg-slate-50/70 overflow-hidden">
        <div class="carbon-bg text-white px-4 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                @if($calendarData['prevMonth'])
                    <a href="{{ route('customer.booking.jadwal', ['kendaraan_id' => $kendaraan->id, 'layanan_id' => $layanan->id, 'tanggal' => $selectedDate, 'bulan' => $calendarData['prevMonth']]) }}"
                       aria-label="Bulan Sebelumnya"
                       class="w-9 h-9 bg-white/10 hover:bg-cyan-500 hover:text-slate-950 flex items-center justify-center transition">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    </a>
                @else
                    <span class="w-9 h-9 bg-white/5 text-slate-600 flex items-center justify-center cursor-not-allowed">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    </span>
                @endif

                <span class="font-mono text-sm font-black tracking-wider px-2">
                    {{ $calendarData['monthLabel'] }}
                </span>

                <a href="{{ route('customer.booking.jadwal', ['kendaraan_id' => $kendaraan->id, 'layanan_id' => $layanan->id, 'tanggal' => $selectedDate, 'bulan' => $calendarData['nextMonth']]) }}"
                   aria-label="Bulan Berikutnya"
                   class="w-9 h-9 bg-white/10 hover:bg-cyan-500 hover:text-slate-950 flex items-center justify-center transition">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-3 text-xs font-bold">
                <span class="flex items-center gap-1.5 text-emerald-300">
                    <span class="w-2.5 h-2.5 bg-emerald-500 inline-block"></span> Tersedia
                </span>
                @if(!$isWashOnly)
                    <span class="flex items-center gap-1.5 text-amber-300">
                        <span class="w-2.5 h-2.5 bg-amber-400 inline-block"></span> Menipis
                    </span>
                    <span class="flex items-center gap-1.5 text-red-400">
                        <span class="w-2.5 h-2.5 bg-red-600 inline-block"></span> Penuh / Libur
                    </span>
                @else
                    <span class="flex items-center gap-1.5 text-red-400">
                        <span class="w-2.5 h-2.5 bg-red-600 inline-block"></span> Libur
                    </span>
                @endif
                <span class="flex items-center gap-1.5 text-cyan-300">
                    <span class="w-2.5 h-2.5 bg-cyan-400 inline-block"></span> Dipilih
                </span>
            </div>
        </div>

        <div class="grid grid-cols-7 bg-slate-900 text-slate-200 border-t border-slate-800 text-center text-xs font-black uppercase py-2">
            <div>SEN</div>
            <div>SEL</div>
            <div>RAB</div>
            <div>KAM</div>
            <div>JUM</div>
            <div class="text-cyan-400">SAB</div>
            <div class="text-orange-400">MIN</div>
        </div>

        <div class="grid grid-cols-7 gap-1.5 p-2.5 bg-slate-100">
            @for($i = 0; $i < $calendarData['leadingEmptyDays']; $i++)
                <div class="{{ $isWashOnly ? 'h-14 sm:h-16' : 'h-16 sm:h-20' }} bg-slate-200/40 border border-slate-200/50"></div>
            @endfor

            @foreach($calendarData['days'] as $day)
                @php
                    $isHoliday    = ($day['status'] === 'holiday' || !($day['isOpen'] ?? true));
                    $isLockedFull = ($day['status'] === 'full' && !$isWashOnly);
                    $targetUrl = route('customer.booking.jadwal', [
                        'kendaraan_id' => $kendaraan->id,
                        'layanan_id'   => $layanan->id,
                        'tanggal'      => $day['date'],
                        'bulan'        => $calendarData['currentMonth'],
                    ]);
                    $cellHeight = $isWashOnly ? 'h-14 sm:h-16' : 'h-16 sm:h-20';
                @endphp

                @if($day['isPast'])
                    <div class="{{ $cellHeight }} p-1.5 bg-slate-200/60 border border-slate-200 text-slate-500 flex flex-col justify-between opacity-65 cursor-not-allowed select-none">
                        <span class="font-mono text-xs font-bold">{{ $day['dayNumber'] }}</span>
                        <span class="text-[10px] font-bold uppercase tracking-wider">Lewat</span>
                    </div>
                @elseif($isHoliday)
                    <div title="{{ $day['holidayNote'] ?? 'Bengkel Libur / Tutup Operasional' }}"
                         class="{{ $cellHeight }} p-1.5 stripe-full border-2 border-red-800 text-white flex flex-col justify-between shadow-inner cursor-not-allowed select-none">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-xs sm:text-sm font-black">{{ $day['dayNumber'] }}</span>
                            <span class="px-1 py-0.2 bg-black/60 text-amber-300 text-[9px] font-black">LIBUR</span>
                        </div>
                        <span class="block text-[9px] font-black uppercase tracking-tight truncate">
                            TUTUP
                        </span>
                    </div>
                @elseif($day['status'] === 'closed_today')
                    <div title="Jam operasional hari ini ({{ $nowWibTime }} WIB) telah berakhir"
                         class="{{ $cellHeight }} p-1.5 bg-slate-800 border border-slate-700 text-slate-300 flex flex-col justify-between cursor-not-allowed select-none">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-xs font-black text-slate-200">{{ $day['dayNumber'] }}</span>
                            <span class="px-1 py-0.2 bg-amber-500/20 text-amber-300 text-[9px] font-black">TUTUP</span>
                        </div>
                        <span class="text-[9px] uppercase tracking-tight text-slate-300">Jam Tutup</span>
                    </div>
                @elseif($isLockedFull)
                    <div title="Kuota Penuh ({{ $day['terpakai'] }}/{{ $day['maksimal'] }})"
                         class="{{ $cellHeight }} p-1.5 stripe-full border-2 border-red-800 text-white flex flex-col justify-between shadow-inner cursor-not-allowed select-none">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-xs sm:text-sm font-black">{{ $day['dayNumber'] }}</span>
                            <span class="px-1 py-0.2 bg-black/50 text-red-200 text-[9px] font-black">PENUH</span>
                        </div>
                        <div>
                            <span class="block font-mono text-[9px] font-black text-white">0 / {{ $day['maksimal'] }} SLOT</span>
                            <div class="w-full h-1 bg-black/40 mt-0.5">
                                <div class="h-full bg-white w-full"></div>
                            </div>
                        </div>
                    </div>
                @else
                    @php
                        if ($day['isSelected']) {
                            $cellClass  = 'bg-slate-900 border-2 border-cyan-400 text-white ring-2 ring-cyan-400/40 shadow-lg scale-[1.02] z-10';
                            $badgeClass = 'bg-cyan-400 text-slate-950';
                            $badgeText  = 'AKTIF';
                            $barColor   = 'bg-cyan-400';
                        } elseif (!$isWashOnly && $day['status'] === 'limited') {
                            $cellClass  = 'bg-amber-50 border-2 border-amber-400 hover:border-amber-600 text-slate-900 shadow-sm';
                            $badgeClass = 'bg-amber-400 text-slate-950';
                            $badgeText  = 'MENIPIS';
                            $barColor   = 'bg-amber-500';
                        } else {
                            $cellClass  = 'bg-white border border-emerald-300 hover:border-emerald-600 hover:bg-emerald-50/60 text-slate-900 shadow-sm';
                            $badgeClass = 'bg-emerald-500/15 text-emerald-800';
                            $badgeText  = 'TERSEDIA';
                            $barColor   = 'bg-emerald-500';
                        }
                    @endphp

                    <a href="{{ $targetUrl }}"
                       class="{{ $cellHeight }} p-1.5 transition-all flex flex-col justify-between {{ $cellClass }}">
                        <div class="flex items-center justify-between gap-1">
                            <span class="font-mono text-xs sm:text-sm font-black">{{ $day['dayNumber'] }}</span>
                            <span class="hidden sm:inline-block px-1 py-0.2 text-[8px] font-black uppercase {{ $badgeClass }}">
                                {{ $day['isToday'] && !$day['isSelected'] ? 'HARI INI' : $badgeText }}
                            </span>
                        </div>

                        @if($isWashOnly)
                            <span class="block text-[9px] font-black uppercase tracking-tight {{ $day['isSelected'] ? 'text-cyan-300' : 'text-emerald-700' }}">
                                SIAP CUCI
                            </span>
                        @else
                            <div>
                                <span class="block font-mono text-[9px] font-bold {{ $day['isSelected'] ? 'text-cyan-300' : 'text-slate-700' }}">
                                    {{ $day['sisa'] }}/{{ $day['maksimal'] }} SLOT
                                </span>
                                <div class="w-full h-1 {{ $day['isSelected'] ? 'bg-white/15' : 'bg-slate-200' }} mt-0.5 overflow-hidden">
                                    <div class="h-full {{ $barColor }}" style="width: {{ max(15, 100 - $day['percentage']) }}%"></div>
                                </div>
                            </div>
                        @endif
                    </a>
                @endif
            @endforeach
        </div>

        <div class="px-4 py-3 bg-white border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="text-slate-700">
                Jadwal dipilih: <strong class="text-slate-950">{{ $selectedDateFormatted }}</strong>
            </span>
            <span class="font-bold {{ $isDateOpen ? 'text-emerald-700' : 'text-rose-600' }}">
                @if(!$isDateOpen)
                    Tanggal Libur ({{ $quotaInfo['catatan'] ?? 'Tutup Operasional' }})
                @elseif($isWashOnly)
                    Jalur Cuci Siap Melayani (Tanpa Batas Kuota)
                @else
                    Sisa {{ $quotaInfo['sisa'] }} dari {{ $quotaInfo['maksimal'] }} Slot {{ $resolvedType }} Tersedia
                @endif
            </span>
        </div>
    </div>
</div>
