@extends('layouts.customer')

@section('title', $isWashOnly ? 'Jadwal Cuci Cepat' : 'Jadwal & SPK Servis Pit')

@push('styles')
<style>
    .hud-cut {
        clip-path: polygon(0 0, calc(100% - 20px) 0, 100% 20px, 100% 100%, 20px 100%, 0 calc(100% - 20px));
    }
    .hud-btn {
        clip-path: polygon(10px 0, 100% 0, 100% calc(100% - 10px), calc(100% - 10px) 100%, 0 100%, 0 10px);
    }
    .carbon-bg {
        background-color: #070b14;
        background-image:
            radial-gradient(circle at 86% 16%, rgba(6, 182, 212, 0.25), transparent 45%),
            radial-gradient(circle at 12% 90%, rgba(249, 115, 22, 0.18), transparent 42%),
            linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
        background-size: 100% 100%, 100% 100%, 22px 22px, 22px 22px;
    }
    .stripe-full {
        background-image: repeating-linear-gradient(
            -45deg,
            rgba(220, 38, 38, 0.95),
            rgba(220, 38, 38, 0.95) 8px,
            rgba(185, 28, 28, 0.95) 8px,
            rgba(185, 28, 28, 0.95) 16px
        );
    }
</style>
@endpush

@section('content')
    @php
        $resolvedType   = $bookingType ?? ($isWashOnly ? 'Cuci' : 'Servis');
        $dynOpenTime    = $openTime ?? ($workshopHours['jam_buka'] ?? '08:00');
        $dynCloseTime   = $closeTime ?? ($workshopHours['jam_tutup'] ?? '17:00');
        $dynLastEntry   = $lastEntryTime ?? \App\Http\Controllers\SuperAdmin\MonitoringController::getLastEntryTime($workshopHours ?? null);
        $dynForceClosed = $isForceClosed ?? (($workshopHours['mode_operasi'] ?? 'auto') === 'force_closed');
        $dynCloseMsg    = $closureMessage ?? ($workshopHours['pesan_tutup'] ?? 'Bengkel sedang tutup di luar jam operasional.');
        $isDateOpen     = (bool) ($quotaInfo['is_open'] ?? true);
    @endphp

    <div class="max-w-6xl mx-auto space-y-6 pb-16">

        {{-- Top Bar: Navigasi Kembali & Indikator Mode Pintar --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('customer.layanan', ['kendaraan_id' => $kendaraan->id]) }}"
               class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 hover:border-slate-900 hover:bg-slate-900 hover:text-white text-xs font-extrabold uppercase tracking-wider text-slate-800 shadow-sm hud-btn transition-all">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
                <span>Kembali ke Pilih Layanan</span>
            </a>

            <div class="flex items-center gap-2 text-[11px] font-mono font-bold text-slate-500">
                <span class="w-2 h-2 rounded-full {{ $isWashOnly ? 'bg-emerald-500' : 'bg-cyan-500' }} animate-pulse"></span>
                <span>STAGE_02 //</span>
                <span class="text-slate-900">
                    {{ $isWashOnly ? 'FAST_TRACK_WASH (TANPA SPK)' : 'PIT_&_SPK_DETAIL_BOOKING' }}
                </span>
            </div>
        </div>

        {{-- Hero HUD Banner Adaptif (Sinkron Jam SuperAdmin) --}}
        <div class="carbon-bg text-white border border-slate-800 shadow-xl overflow-hidden hud-cut">
            <div class="h-1.5 w-full {{ $isWashOnly ? 'bg-gradient-to-r from-emerald-400 via-cyan-400 to-blue-500' : 'bg-gradient-to-r from-cyan-400 via-blue-600 to-orange-500' }}"></div>
            <div class="p-6 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 bg-cyan-500/15 border border-cyan-400/30 text-cyan-300 font-mono text-[10px] font-bold uppercase tracking-widest">
                            {{ $isWashOnly ? 'FAST-TRACK MODE // SIMPEL' : 'DETAIL MODE // SPK MEKANIK' }}
                        </span>

                        @if($isGarageOpenNow)
                            <span class="px-2.5 py-0.5 bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 font-mono text-[10px] font-bold uppercase flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                                BENGKEL BUKA • {{ $nowWibTime }} WIB
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 bg-amber-500/20 border border-amber-400/30 text-amber-300 font-mono text-[10px] font-bold uppercase flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                BENGKEL TUTUP ({{ $nowWibTime }} WIB) • OPERASIONAL {{ $dynOpenTime }}–{{ $dynCloseTime }} WIB
                            </span>
                        @endif
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-black italic uppercase tracking-tight">
                        {{ $isWashOnly ? 'Booking Cuci Cepat' : 'Atur Jadwal Servis Pit & SPK' }}
                    </h1>

                    @if($isWashOnly)
                        <p class="text-xs sm:text-sm text-slate-300">
                            Cukup pilih <strong class="text-cyan-300">tanggal & jam kedatangan</strong> ({{ $dynOpenTime }} – {{ $dynLastEntry }} WIB). Tanpa form keluhan mekanik, tiket cuci langsung terbit.
                        </p>
                    @else
                        <p class="text-xs sm:text-sm text-slate-300">
                            Jam operasional: <strong class="text-cyan-300">{{ $dynOpenTime }} – {{ $dynCloseTime }} WIB</strong> (last entry <strong class="font-mono text-cyan-200">{{ $dynLastEntry }} WIB</strong>). Lengkapi detail keluhan untuk <strong class="text-amber-300">Lembar SPK Mekanik</strong>.
                        </p>
                    @endif
                </div>

                {{-- Status Kanan Hero: Beda antara Cuci vs Servis/Combo --}}
                <div class="px-4 py-3 bg-white/5 border border-white/10 shrink-0">
                    @if($isWashOnly)
                        <span class="font-mono text-[10px] text-slate-400 uppercase block">JALUR PELAYANAN</span>
                        <div class="flex items-center gap-2 mt-1">
                            <span class="px-2.5 py-1 bg-emerald-500 text-slate-950 font-mono text-xs font-black">
                                WASH BAY • UNLIMITED
                            </span>
                        </div>
                    @else
                        <span class="font-mono text-[10px] text-slate-400 uppercase block">STATUS KUOTA {{ strtoupper($resolvedType) }}</span>
                        <div class="flex items-center gap-2.5 mt-1">
                            @if(!$isDateOpen)
                                <span class="px-2.5 py-1 bg-red-600 text-white font-mono text-xs font-black">BENGKEL LIBUR</span>
                            @elseif($quotaInfo['sisa'] <= 0)
                                <span class="px-2.5 py-1 bg-red-600 text-white font-mono text-xs font-black">FULL (0 / {{ $quotaInfo['maksimal'] }})</span>
                            @elseif($quotaInfo['sisa'] <= 3)
                                <span class="px-2.5 py-1 bg-amber-400 text-slate-950 font-mono text-xs font-black">MENIPIS: {{ $quotaInfo['sisa'] }} / {{ $quotaInfo['maksimal'] }} SLOT</span>
                            @else
                                <span class="px-2.5 py-1 bg-emerald-500 text-slate-950 font-mono text-xs font-black">
                                    TERSEDIA: {{ $quotaInfo['sisa'] }} / {{ $quotaInfo['maksimal'] }} SLOT
                                </span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Banner Jika SuperAdmin Mengaktifkan Emergency Lock / Tutup Sementara --}}
        @if($dynForceClosed)
            <div class="bg-rose-950 border-l-4 border-rose-500 text-white px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 shadow-md">
                <div class="flex items-center gap-3 text-xs">
                    <i data-lucide="shield-alert" class="w-5 h-5 text-rose-400 shrink-0"></i>
                    <p>
                        <strong class="text-rose-300 uppercase">Pengumuman Bengkel:</strong> {{ $dynCloseMsg }}
                    </p>
                </div>
                <span class="font-mono text-[10px] font-black text-rose-300 shrink-0">WORKSHOP_LOCKED</span>
            </div>
        @elseif($autoShiftedToTomorrow)
            {{-- Notifikasi Otomatis Jika Jam Operasional Hari Ini Sudah Berakhir --}}
            <div class="bg-slate-900 border-l-4 border-amber-400 text-white px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 shadow-md">
                <div class="flex items-center gap-3 text-xs">
                    <i data-lucide="clock-alert" class="w-5 h-5 text-amber-400 shrink-0"></i>
                    <p>
                        Waktu saat ini <strong class="font-mono text-amber-300">{{ $nowWibTime }} WIB</strong> telah melewati batas sesi terakhir hari ini (<strong class="font-mono">{{ $dynLastEntry }} WIB</strong>). Sistem otomatis mengarahkan jadwal ke <strong class="text-cyan-300">{{ $selectedDateFormatted }}</strong>.
                    </p>
                </div>
                <span class="font-mono text-[10px] font-black text-amber-400 shrink-0">AUTO_NEXT_DAY</span>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- KOLOM KIRI (8 KOLOM) --}}
            <div class="lg:col-span-8 bg-white border border-slate-200 shadow-md overflow-hidden hud-cut">
                <div class="p-6 sm:p-8">

                    @if(session('error'))
                        <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-600 text-xs text-red-800 font-bold">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-600 text-xs text-red-800 space-y-1">
                            @foreach($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif

                    <form action="{{ route('customer.booking.store') }}" method="POST" class="space-y-8">
                        @csrf
                        <input type="hidden" name="kendaraan_id" value="{{ $kendaraan->id }}">
                        <input type="hidden" name="layanan_id" value="{{ $layanan->id }}">
                        <input type="hidden" name="booking_date" id="bookingDateInput" value="{{ $selectedDate }}" required>
                        <input type="hidden" name="booking_time" id="bookingTimeInput" value="{{ $defaultActiveTime }}" required>

                        {{-- ============================================================ --}}
                        {{-- 01. KALENDER TANGGAL KEDATANGAN (SINKRON KUOTA & HARI LIBUR) --}}
                        {{-- ============================================================ --}}
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200">
                                <div class="flex items-center gap-2.5">
                                    <span class="px-2.5 py-0.5 bg-slate-900 text-cyan-400 font-mono text-xs font-black">01</span>
                                    <h2 class="text-xs sm:text-sm font-black uppercase tracking-wider text-slate-900">
                                        {{ $isWashOnly ? 'Pilih Tanggal Kedatangan Cuci' : 'Pilih Tanggal Kedatangan (Kalender Kuota Dinamis)' }} <span class="text-red-500">*</span>
                                    </h2>
                                </div>
                                <span class="font-mono text-[11px] font-bold text-blue-600">
                                    {{ $selectedDateFormatted }}
                                </span>
                            </div>

                            <div class="border border-slate-300 bg-slate-50/70 overflow-hidden">
                                <div class="carbon-bg text-white px-4 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-center gap-2">
                                        @if($calendarData['prevMonth'])
                                            <a href="{{ route('customer.booking.jadwal', ['kendaraan_id' => $kendaraan->id, 'layanan_id' => $layanan->id, 'tanggal' => $selectedDate, 'bulan' => $calendarData['prevMonth']]) }}"
                                               class="w-8 h-8 bg-white/10 hover:bg-cyan-500 hover:text-slate-950 flex items-center justify-center transition">
                                                <i data-lucide="chevron-left" class="w-4 h-4"></i>
                                            </a>
                                        @else
                                            <span class="w-8 h-8 bg-white/5 text-slate-600 flex items-center justify-center cursor-not-allowed">
                                                <i data-lucide="chevron-left" class="w-4 h-4"></i>
                                            </span>
                                        @endif

                                        <span class="font-mono text-sm font-black tracking-wider px-2">
                                            {{ $calendarData['monthLabel'] }}
                                        </span>

                                        <a href="{{ route('customer.booking.jadwal', ['kendaraan_id' => $kendaraan->id, 'layanan_id' => $layanan->id, 'tanggal' => $selectedDate, 'bulan' => $calendarData['nextMonth']]) }}"
                                           class="w-8 h-8 bg-white/10 hover:bg-cyan-500 hover:text-slate-950 flex items-center justify-center transition">
                                            <i data-lucide="chevron-right" class="w-4 h-4"></i>
                                        </a>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-3 font-mono text-[10px] font-bold">
                                        <span class="flex items-center gap-1.5 text-emerald-300">
                                            <span class="w-2.5 h-2.5 bg-emerald-500 inline-block"></span> TERSEDIA
                                        </span>
                                        @if(!$isWashOnly)
                                            <span class="flex items-center gap-1.5 text-amber-300">
                                                <span class="w-2.5 h-2.5 bg-amber-400 inline-block"></span> MENIPIS
                                            </span>
                                            <span class="flex items-center gap-1.5 text-red-400">
                                                <span class="w-2.5 h-2.5 bg-red-600 inline-block"></span> FULL / LIBUR
                                            </span>
                                        @else
                                            <span class="flex items-center gap-1.5 text-red-400">
                                                <span class="w-2.5 h-2.5 bg-red-600 inline-block"></span> LIBUR
                                            </span>
                                        @endif
                                        <span class="flex items-center gap-1.5 text-cyan-300">
                                            <span class="w-2.5 h-2.5 bg-cyan-400 inline-block"></span> DIPILIH
                                        </span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-7 bg-slate-900 text-slate-300 border-t border-slate-800 text-center font-mono text-[10px] font-black uppercase py-2">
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
                                            <div class="{{ $cellHeight }} p-1.5 bg-slate-200/60 border border-slate-200 text-slate-400 flex flex-col justify-between opacity-55 cursor-not-allowed select-none">
                                                <span class="font-mono text-xs font-bold">{{ $day['dayNumber'] }}</span>
                                                <span class="font-mono text-[8px] uppercase tracking-wider">LEWAT</span>
                                            </div>
                                        @elseif($isHoliday)
                                            <div title="{{ $day['holidayNote'] ?? 'Bengkel Libur / Tutup Operasional' }}"
                                                 class="{{ $cellHeight }} p-1.5 stripe-full border-2 border-red-800 text-white flex flex-col justify-between shadow-inner cursor-not-allowed select-none">
                                                <div class="flex items-center justify-between">
                                                    <span class="font-mono text-xs sm:text-sm font-black">{{ $day['dayNumber'] }}</span>
                                                    <span class="px-1 py-0.2 bg-black/60 text-amber-300 font-mono text-[8px] font-black">LIBUR</span>
                                                </div>
                                                <span class="block font-mono text-[8px] font-black uppercase tracking-tight truncate">
                                                    TUTUP
                                                </span>
                                            </div>
                                        @elseif($day['status'] === 'closed_today')
                                            <div title="Jam operasional hari ini ({{ $nowWibTime }} WIB) telah berakhir"
                                                 class="{{ $cellHeight }} p-1.5 bg-slate-800 border border-slate-700 text-slate-400 flex flex-col justify-between cursor-not-allowed select-none">
                                                <div class="flex items-center justify-between">
                                                    <span class="font-mono text-xs font-black text-slate-300">{{ $day['dayNumber'] }}</span>
                                                    <span class="px-1 py-0.2 bg-amber-500/20 text-amber-300 font-mono text-[8px] font-black">TUTUP</span>
                                                </div>
                                                <span class="font-mono text-[8px] uppercase tracking-tight text-slate-400">JAM TUTUP</span>
                                            </div>
                                        @elseif($isLockedFull)
                                            <div title="Kuota Penuh ({{ $day['terpakai'] }}/{{ $day['maksimal'] }})"
                                                 class="{{ $cellHeight }} p-1.5 stripe-full border-2 border-red-800 text-white flex flex-col justify-between shadow-inner cursor-not-allowed select-none">
                                                <div class="flex items-center justify-between">
                                                    <span class="font-mono text-xs sm:text-sm font-black">{{ $day['dayNumber'] }}</span>
                                                    <span class="px-1 py-0.2 bg-black/50 text-red-200 font-mono text-[8px] font-black">FULL</span>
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
                                                    $badgeClass = 'bg-emerald-500/15 text-emerald-700';
                                                    $badgeText  = 'READY';
                                                    $barColor   = 'bg-emerald-500';
                                                }
                                            @endphp

                                            <a href="{{ $targetUrl }}"
                                               class="{{ $cellHeight }} p-1.5 transition-all flex flex-col justify-between {{ $cellClass }}">
                                                <div class="flex items-center justify-between gap-1">
                                                    <span class="font-mono text-xs sm:text-sm font-black">{{ $day['dayNumber'] }}</span>
                                                    <span class="hidden sm:inline-block px-1 py-0.2 font-mono text-[8px] font-black uppercase {{ $badgeClass }}">
                                                        {{ $day['isToday'] && !$day['isSelected'] ? 'HARI INI' : $badgeText }}
                                                    </span>
                                                </div>

                                                @if($isWashOnly)
                                                    <span class="block font-mono text-[9px] font-black uppercase tracking-tight {{ $day['isSelected'] ? 'text-cyan-300' : 'text-emerald-700' }}">
                                                        CUCI READY
                                                    </span>
                                                @else
                                                    <div>
                                                        <span class="block font-mono text-[9px] font-bold {{ $day['isSelected'] ? 'text-cyan-300' : 'text-slate-600' }}">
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

                                <div class="px-4 py-2.5 bg-white border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="text-slate-600">
                                        Jadwal dipilih: <strong class="text-slate-900">{{ $selectedDateFormatted }}</strong>
                                    </span>
                                    <span class="font-mono text-[11px] font-bold {{ $isDateOpen ? 'text-emerald-700' : 'text-rose-600' }}">
                                        @if(!$isDateOpen)
                                            Tanggal Libur ({{ $quotaInfo['catatan'] ?? 'Tutup Operasional' }})
                                        @elseif($isWashOnly)
                                            Jalur Cuci Siap Melayani (Unlimited / Tanpa Batas Kuota)
                                        @else
                                            Sisa {{ $quotaInfo['sisa'] }} dari {{ $quotaInfo['maksimal'] }} Slot {{ $resolvedType }} Tersedia
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- ============================================================ --}}
                        {{-- 02. ESTIMASI JAM KEDATANGAN DINAMIS (SINKRON SUPERADMIN)     --}}
                        {{-- ============================================================ --}}
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200">
                                <div class="flex items-center gap-2.5">
                                    <span class="px-2.5 py-0.5 bg-slate-900 text-cyan-400 font-mono text-xs font-black">02</span>
                                    <h2 class="text-xs sm:text-sm font-black uppercase tracking-wider text-slate-900">
                                        Pilih Jam Kedatangan (WIB) <span class="text-red-500">*</span>
                                    </h2>
                                </div>
                                <span class="font-mono text-[10px] font-bold px-2.5 py-0.5 bg-blue-50 text-blue-700 border border-blue-200">
                                    BUKA {{ $dynOpenTime }}–{{ $dynCloseTime }} WIB • DURASI ±{{ $estimasiDurasi }} MNT
                                </span>
                            </div>

                            {{-- Telemetry Bar Prediksi Waktu --}}
                            <div class="carbon-bg text-white p-4 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-cyan-500/15 border border-cyan-400/30 text-cyan-300 flex items-center justify-center shrink-0 hud-btn">
                                        <i data-lucide="timer" class="w-5 h-5"></i>
                                    </div>
                                    <div>
                                        <span class="font-mono text-[9px] text-slate-400 uppercase block">
                                            {{ $isWashOnly ? 'ESTIMASI WAKTU CUCI' : 'TIMELINE ESTIMASI PIT' }} ({{ strtoupper($selectedDateFormatted) }})
                                        </span>
                                        <p class="text-xs sm:text-sm font-black">
                                            Jam Datang: <span id="telemetryArriveText" class="font-mono text-cyan-400">{{ $defaultActiveTime }} WIB</span>
                                            <span class="mx-1.5 text-slate-500">→</span>
                                            Estimasi Selesai: <span id="telemetryFinishText" class="font-mono text-emerald-400">± {{ $defaultFinishTime }} WIB</span>
                                        </p>
                                    </div>
                                </div>
                                <span id="telemetryDensityBadge" class="px-2.5 py-1 bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 font-mono text-[10px] font-black uppercase self-start sm:self-center">
                                    OPTIMAL FLOW
                                </span>
                            </div>

                            {{-- Grid Sesi Operasional (Digenerate Otomatis dari Jam SuperAdmin) --}}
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
                                            $densityBadge = 'bg-blue-100 text-blue-800';
                                            $barFill      = 'bg-blue-500';
                                        } else {
                                            $densityText  = 'LENGANG';
                                            $densityBadge = 'bg-emerald-100 text-emerald-800';
                                            $barFill      = 'bg-emerald-500';
                                        }
                                    @endphp

                                    @if($isPassed)
                                        <div class="p-4 border border-slate-200 bg-slate-100 text-slate-400 opacity-60 cursor-not-allowed select-none flex flex-col justify-between gap-2 hud-btn">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-mono text-base font-black line-through">{{ $slot['jam'] }} WIB</span>
                                                <span class="px-2 py-0.5 bg-slate-200 text-slate-500 font-mono text-[9px] font-black">SESI LEWAT</span>
                                            </div>
                                            <div class="text-[11px]">
                                                <span class="block font-bold">{{ $slot['label'] }}</span>
                                                <span class="font-mono text-[10px]">Waktu sesi hari ini telah berlalu</span>
                                            </div>
                                        </div>
                                    @else
                                        <button type="button"
                                                data-jam="{{ $slot['jam'] }}"
                                                data-finish="{{ $slot['finish_at'] }}"
                                                data-antre="{{ $antreCount }}"
                                                data-cap="{{ $cap }}"
                                                onclick="selectTimeSlot('{{ $slot['jam'] }}', '{{ $slot['finish_at'] }}', {{ $antreCount }}, {{ $cap }}, this)"
                                                class="time-slot-btn text-left p-4 border-2 transition-all flex flex-col justify-between gap-2.5 hud-btn {{ $isActive ? 'border-cyan-500 bg-slate-900 text-white shadow-lg' : 'border-slate-200 bg-slate-50 hover:border-slate-900 hover:bg-white text-slate-900' }}">
                                            <div class="flex items-center justify-between gap-2">
                                                <div>
                                                    <span class="slot-code font-mono text-[9px] font-bold block {{ $isActive ? 'text-cyan-400' : 'text-slate-400' }}">
                                                        {{ $slot['label'] }}
                                                    </span>
                                                    <span class="font-mono text-lg font-black tracking-wider">{{ $slot['jam'] }} WIB</span>
                                                </div>
                                                <span class="slot-badge font-mono text-[9px] font-black px-2 py-0.5 {{ $isActive ? 'bg-cyan-400 text-slate-950' : $densityBadge }}">
                                                    {{ $densityText }}
                                                </span>
                                            </div>

                                            <div class="space-y-1.5">
                                                <div class="flex items-center justify-between text-[10px]">
                                                    <span class="slot-sub {{ $isActive ? 'text-slate-300' : 'text-slate-500' }}">
                                                        Selesai ± <strong class="font-mono">{{ $slot['finish_at'] }} WIB</strong>
                                                    </span>
                                                    <span class="slot-state font-mono text-[9px] font-black {{ $isActive ? 'text-cyan-400' : 'text-slate-400' }}">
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
                            <div class="p-3.5 bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <label class="inline-flex items-center gap-2.5 cursor-pointer select-none text-xs font-bold text-slate-800">
                                    <input type="checkbox" id="customTimeToggle" onchange="toggleCustomTime(this)"
                                           class="w-4 h-4 text-blue-600 border-slate-300 focus:ring-blue-500">
                                    <span>Atur Jam Kedatangan Spesifik ({{ $dynOpenTime }} – {{ $dynLastEntry }} WIB)</span>
                                </label>

                                <div id="customTimeWrapper" class="hidden flex items-center gap-2">
                                    <input type="time" id="customTimeInput"
                                           min="{{ $isSelectedToday && $nowWibTime > $dynOpenTime ? $nowWibTime : $dynOpenTime }}"
                                           max="{{ $dynLastEntry }}"
                                           value="{{ $defaultActiveTime }}"
                                           onchange="applyCustomTime(this.value)"
                                           class="px-3 py-1.5 bg-white border-2 border-blue-600 font-mono text-xs font-black text-slate-900 outline-none">
                                    <span class="font-mono text-[10px] font-bold text-slate-500">WIB</span>
                                </div>
                            </div>
                        </div>

                        {{-- ============================================================ --}}
                        {{-- 03. PERBEDAAN PINTAR: CUCI (SIMPEL) VS SERVIS & COMBO (DETAIL SPK) --}}
                        {{-- ============================================================ --}}
                        @if($isWashOnly)
                            <div class="p-4 bg-emerald-50/80 border-l-4 border-emerald-500 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-start gap-3">
                                    <div class="w-9 h-9 bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                                        <i data-lucide="sparkles" class="w-4 h-4"></i>
                                    </div>
                                    <div>
                                        <span class="font-mono text-[10px] font-black uppercase tracking-wider text-emerald-800 block">
                                            FAST-TRACK WASH BAY • TANPA LEMBAR SPK MEKANIK
                                        </span>
                                        <p class="text-xs text-slate-700 mt-0.5 leading-relaxed">
                                            Layanan cuci tidak memerlukan pengisian odometer maupun keluhan mekanik. Tunjukkan <strong>Tiket Cuci Digital</strong> saat tiba di area cuci Auto Barito Garage.
                                        </p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 bg-emerald-600 text-white font-mono text-[10px] font-black uppercase shrink-0 self-start sm:self-center">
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
                                    <span class="font-mono text-[10px] font-bold px-2 py-0.5 bg-amber-100 text-amber-800 border border-amber-300">
                                        WAJIB UNTUK {{ strtoupper($resolvedType) }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 bg-slate-50 p-4 border border-slate-200">
                                    <div class="md:col-span-8 space-y-2">
                                        <label class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-600">
                                            TINGKAT PRIORITAS / KONDISI UNIT
                                        </label>
                                        <div class="grid grid-cols-3 gap-2">
                                            <button type="button" onclick="selectUrgency('Rutin / Berkala', this)"
                                                    class="urgency-btn px-3 py-2 border-2 border-cyan-500 bg-slate-900 text-cyan-400 font-mono text-[10px] font-black uppercase text-center transition">
                                                RUTIN / BERKALA
                                            </button>
                                            <button type="button" onclick="selectUrgency('Gejala Ringan', this)"
                                                    class="urgency-btn px-3 py-2 border border-slate-300 bg-white hover:border-slate-900 text-slate-700 font-mono text-[10px] font-black uppercase text-center transition">
                                                GEJALA RINGAN
                                            </button>
                                            <button type="button" onclick="selectUrgency('Prioritas / Urgent', this)"
                                                    class="urgency-btn px-3 py-2 border border-slate-300 bg-white hover:border-red-600 text-slate-700 font-mono text-[10px] font-black uppercase text-center transition">
                                                PRIORITAS / URGENT
                                            </button>
                                        </div>
                                    </div>

                                    <div class="md:col-span-4 space-y-2">
                                        <label for="odometerInput" class="block font-mono text-[10px] font-black uppercase tracking-wider text-slate-600">
                                            ESTIMASI ODOMETER (KM)
                                        </label>
                                        <div class="relative">
                                            <input type="text" id="odometerInput" name="odometer_km"
                                                   value="{{ old('odometer_km') }}"
                                                   oninput="syncSpkPreview()"
                                                   placeholder="Misal: 85.400"
                                                   class="w-full px-3 py-2 bg-white border border-slate-300 focus:border-blue-600 font-mono text-xs font-black text-slate-900 outline-none">
                                            <span class="absolute right-3 top-1/2 -translate-y-1/2 font-mono text-[10px] font-bold text-slate-400">KM</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="border border-slate-200 bg-white p-4 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-mono text-[10px] font-black uppercase tracking-wider text-slate-500">
                                            KLIK ZONA & GEJALA UNTUK MENAMBAHKAN KE CATATAN SPK MEKANIK:
                                        </span>
                                        <button type="button" onclick="clearAllSymptoms()"
                                                class="font-mono text-[10px] font-bold text-red-600 hover:underline">
                                            Reset Pilihan
                                        </button>
                                    </div>

                                    <div class="flex flex-wrap gap-1.5 pb-2 border-b border-slate-100">
                                        <button type="button" onclick="switchDiagnosticTab('engine', this)"
                                                class="diag-tab-btn px-3 py-1.5 bg-slate-900 text-cyan-400 font-mono text-[10px] font-black uppercase">
                                            MESIN & PERFORMA
                                        </button>
                                        <button type="button" onclick="switchDiagnosticTab('chassis', this)"
                                                class="diag-tab-btn px-3 py-1.5 bg-slate-100 text-slate-700 hover:bg-slate-200 font-mono text-[10px] font-black uppercase">
                                            KAKI-KAKI & REM
                                        </button>
                                        <button type="button" onclick="switchDiagnosticTab('electric', this)"
                                                class="diag-tab-btn px-3 py-1.5 bg-slate-100 text-slate-700 hover:bg-slate-200 font-mono text-[10px] font-black uppercase">
                                            KELISTRIKAN & AC
                                        </button>
                                        <button type="button" onclick="switchDiagnosticTab('drivetrain', this)"
                                                class="diag-tab-btn px-3 py-1.5 bg-slate-100 text-slate-700 hover:bg-slate-200 font-mono text-[10px] font-black uppercase">
                                            TRANSMISI & KOPLING
                                        </button>
                                    </div>

                                    <div id="diagPanel_engine" class="diag-panel flex flex-wrap gap-2">
                                        @foreach(['Ganti oli mesin & filter oli', 'Tune up & bersihkan throttle body / EGR', 'Tarikan terasa berat / brebet', 'Mesin bergetar kasar saat idle', 'Purging / kalibrasi injektor diesel', 'Cek kebocoran oli / cairan radiator'] as $sym)
                                            <button type="button" onclick="toggleSymptomChip('{{ $sym }}', this)"
                                                    class="symptom-chip px-3 py-1.5 bg-slate-50 hover:border-slate-900 border border-slate-300 text-xs font-bold text-slate-800 transition flex items-center gap-1.5">
                                                <span class="chip-plus font-mono text-blue-600 font-black">+</span>
                                                <span>{{ $sym }}</span>
                                            </button>
                                        @endforeach
                                    </div>

                                    <div id="diagPanel_chassis" class="diag-panel hidden flex flex-wrap gap-2">
                                        @foreach(['Bunyi gluduk di kaki-kaki depan saat jalan rusak', 'Cek ketebalan kampas & minyak rem', 'Setir bergetar saat kecepatan tinggi', 'Rem berdecit / kurang pakem', 'Cek kondisi shockbreaker, ball joint & tie rod'] as $sym)
                                            <button type="button" onclick="toggleSymptomChip('{{ $sym }}', this)"
                                                    class="symptom-chip px-3 py-1.5 bg-slate-50 hover:border-slate-900 border border-slate-300 text-xs font-bold text-slate-800 transition flex items-center gap-1.5">
                                                <span class="chip-plus font-mono text-blue-600 font-black">+</span>
                                                <span>{{ $sym }}</span>
                                            </button>
                                        @endforeach
                                    </div>

                                    <div id="diagPanel_electric" class="diag-panel hidden flex flex-wrap gap-2">
                                        @foreach(['Scan OBD2 / indikator Check Engine menyala', 'AC kurang dingin / bau apek', 'Cek kesehatan aki & sistem pengisian alternator', 'Starter terasa berat di pagi hari', 'Cek lampu utama, sein & kelistrikan bodi'] as $sym)
                                            <button type="button" onclick="toggleSymptomChip('{{ $sym }}', this)"
                                                    class="symptom-chip px-3 py-1.5 bg-slate-50 hover:border-slate-900 border border-slate-300 text-xs font-bold text-slate-800 transition flex items-center gap-1.5">
                                                <span class="chip-plus font-mono text-blue-600 font-black">+</span>
                                                <span>{{ $sym }}</span>
                                            </button>
                                        @endforeach
                                    </div>

                                    <div id="diagPanel_drivetrain" class="diag-panel hidden flex flex-wrap gap-2">
                                        @foreach(['Kuras / ganti oli transmisi & gardan', 'Perpindahan gigi terasa keras / nyangkut', 'Transmisi matic terasa jedug / telat respons', 'Kopling terasa selip / pedal keras', 'Bunyi dengung dari area gardan / as roda'] as $sym)
                                            <button type="button" onclick="toggleSymptomChip('{{ $sym }}', this)"
                                                    class="symptom-chip px-3 py-1.5 bg-slate-50 hover:border-slate-900 border border-slate-300 text-xs font-bold text-slate-800 transition flex items-center gap-1.5">
                                                <span class="chip-plus font-mono text-blue-600 font-black">+</span>
                                                <span>{{ $sym }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <div class="flex items-center justify-between">
                                        <label for="complaintInput" class="text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                                            Catatan Detail Keluhan / Permintaan Sparepart
                                        </label>
                                        <span id="complaintCharCount" class="font-mono text-[10px] font-bold text-slate-400">0 / 500</span>
                                    </div>

                                    <textarea id="complaintInput"
                                              name="complaint"
                                              rows="3"
                                              maxlength="500"
                                              oninput="syncSpkPreview()"
                                              placeholder="Klik gejala di atas atau jelaskan detail bunyi, kondisi mesin, maupun sparepart yang ingin dicek mekanik..."
                                              class="w-full px-4 py-3 bg-slate-50 border-2 border-slate-200 focus:bg-white focus:border-blue-600 outline-none text-xs sm:text-sm text-slate-900 transition">{{ old('complaint') }}</textarea>

                                    <div class="p-3.5 bg-slate-900 text-slate-200 border-l-4 border-cyan-400 font-mono text-[11px] space-y-1">
                                        <div class="flex items-center justify-between text-[9px] text-cyan-400 font-bold">
                                            <span>LIVE_SPK_MECHANIC_PREVIEW</span>
                                            <span>AUTO_PRINT_AT_CASHIER</span>
                                        </div>
                                        <p id="spkLivePreview" class="text-slate-300 leading-relaxed">
                                            [PRIORITAS: RUTIN / BERKALA] Belum ada keluhan spesifik ditambahkan.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Tombol Konfirmasi Final --}}
                        @php
                            $disableSubmit = !$isDateOpen || ($quotaInfo['sisa'] <= 0 && !$isWashOnly);
                        @endphp
                        <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                            <p class="text-[11px] text-slate-500">
                                @if(!$isDateOpen)
                                    Tanggal yang dipilih merupakan hari libur bengkel. Silakan pilih tanggal operasional lainnya.
                                @elseif($isWashOnly)
                                    Tiket cuci digital langsung terdaftar di antrean pencucian Auto Barito Garage.
                                @else
                                    Kode antrean & lembar SPK mekanik langsung dikirim ke konsol validasi Kasir.
                                @endif
                            </p>

                            <button type="submit"
                                    @if($disableSubmit) disabled @endif
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-8 py-4 {{ $disableSubmit ? 'bg-slate-300 text-slate-500 cursor-not-allowed' : ($isWashOnly ? 'bg-gradient-to-r from-emerald-500 to-cyan-500 hover:from-cyan-500 hover:to-blue-600 text-slate-950 hover:text-white shadow-lg shadow-emerald-500/25' : 'bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-orange-500 hover:to-red-600 text-white shadow-lg shadow-blue-600/25') }} text-xs font-black uppercase tracking-widest hud-btn transition-all cursor-pointer">
                                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                <span>{{ !$isDateOpen ? 'Bengkel Libur pada Tanggal Ini' : ($isWashOnly ? 'Terbitkan Tiket Cuci Digital' : 'Konfirmasi & Kunci Jadwal Pit') }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- KOLOM KANAN (4 KOLOM): STICKY RINGKASAN TIKET --}}
            <div class="lg:col-span-4 lg:sticky lg:top-24">
                @include('customer.booking.partials.ticket-summary')
            </div>

        </div>
    </div>
@endsection

@push('scripts')
<script>
    const ESTIMASI_DURASI_MENIT = {{ (int) $estimasiDurasi }};
    const IS_SELECTED_TODAY     = @json($isSelectedToday);
    const NOW_WIB_TIME          = @json($nowWibTime);
    const IS_WASH_ONLY          = @json((bool) $isWashOnly);
    const DYN_OPEN_TIME         = @json($dynOpenTime);
    const DYN_LAST_ENTRY_TIME   = @json($dynLastEntry);
    let selectedUrgencyLabel    = @json(old('urgency_level', 'Rutin / Berkala'));

    function addMinutesToTime(timeStr, minsToAdd) {
        if (!timeStr || !timeStr.includes(':')) return '--:--';
        const [h, m] = timeStr.split(':').map(Number);
        const total  = (h * 60) + m + minsToAdd;
        const endH   = String(Math.floor(total / 60) % 24).padStart(2, '0');
        const endM   = String(total % 60).padStart(2, '0');
        return `${endH}:${endM}`;
    }

    function updateArrivalDisplays(jam, finishAt, densityLabel = null, isBusy = false) {
        document.getElementById('bookingTimeInput').value = jam;

        const tArrive = document.getElementById('telemetryArriveText');
        const tFinish = document.getElementById('telemetryFinishText');
        const tBadge  = document.getElementById('telemetryDensityBadge');
        const sArrive = document.getElementById('summarySelectedTime');
        const sFinish = document.getElementById('summaryEstimatedFinish');

        if (tArrive) tArrive.textContent = `${jam} WIB`;
        if (tFinish) tFinish.textContent = `± ${finishAt} WIB`;
        if (sArrive) sArrive.textContent = `${jam} WIB`;
        if (sFinish) sFinish.textContent = `± ${finishAt} WIB`;

        if (tBadge && densityLabel) {
            tBadge.textContent = densityLabel;
            tBadge.className = isBusy
                ? 'px-2.5 py-1 bg-amber-500/20 border border-amber-400/30 text-amber-300 font-mono text-[10px] font-black uppercase self-start sm:self-center'
                : 'px-2.5 py-1 bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 font-mono text-[10px] font-black uppercase self-start sm:self-center';
        }
    }

    function selectTimeSlot(jam, finishAt, antreCount, cap, btnEl) {
        const customToggle = document.getElementById('customTimeToggle');
        const customWrap   = document.getElementById('customTimeWrapper');
        if (customToggle && customToggle.checked) {
            customToggle.checked = false;
            customWrap.classList.add('hidden');
        }

        const isBusy = antreCount >= cap;
        const label  = isBusy ? 'HIGH TRAFFIC SLOT' : (antreCount > 0 ? `${antreCount} ANTRE TERJADWAL` : 'OPTIMAL FLOW');
        updateArrivalDisplays(jam, finishAt, label, isBusy);

        document.querySelectorAll('.time-slot-btn').forEach(btn => {
            btn.className = 'time-slot-btn text-left p-4 border-2 border-slate-200 bg-slate-50 hover:border-slate-900 hover:bg-white text-slate-900 transition-all flex flex-col justify-between gap-2.5 hud-btn';
            const code  = btn.querySelector('.slot-code');
            const sub   = btn.querySelector('.slot-sub');
            const state = btn.querySelector('.slot-state');
            if (code)  code.className  = 'slot-code font-mono text-[9px] font-bold block text-slate-400';
            if (sub)   sub.className   = 'slot-sub text-[11px] text-slate-500';
            if (state) {
                state.className   = 'slot-state font-mono text-[9px] font-black text-slate-400';
                state.textContent = 'PILIH';
            }
        });

        btnEl.className = 'time-slot-btn text-left p-4 border-2 border-cyan-500 bg-slate-900 text-white shadow-lg transition-all flex flex-col justify-between gap-2.5 hud-btn';
        const activeCode  = btnEl.querySelector('.slot-code');
        const activeSub   = btnEl.querySelector('.slot-sub');
        const activeState = btnEl.querySelector('.slot-state');
        if (activeCode)  activeCode.className  = 'slot-code font-mono text-[9px] font-bold block text-cyan-400';
        if (activeSub)   activeSub.className   = 'slot-sub text-[11px] text-slate-300';
        if (activeState) {
            activeState.className   = 'slot-state font-mono text-[9px] font-black text-cyan-400';
            activeState.textContent = 'TERPILIH';
        }
    }

    function toggleCustomTime(checkboxEl) {
        const wrapper = document.getElementById('customTimeWrapper');
        const input   = document.getElementById('customTimeInput');
        if (checkboxEl.checked) {
            wrapper.classList.remove('hidden');
            applyCustomTime(input.value || DYN_OPEN_TIME);
        } else {
            wrapper.classList.add('hidden');
            const firstBtn = document.querySelector('.time-slot-btn');
            if (firstBtn) firstBtn.click();
        }
    }

    function applyCustomTime(val) {
        if (!val) return;
        let normalized = val;
        if (normalized < DYN_OPEN_TIME) normalized = DYN_OPEN_TIME;
        if (normalized > DYN_LAST_ENTRY_TIME) normalized = DYN_LAST_ENTRY_TIME;
        if (IS_SELECTED_TODAY && normalized <= NOW_WIB_TIME) {
            normalized = NOW_WIB_TIME;
        }
        document.getElementById('customTimeInput').value = normalized;
        const finishAt = addMinutesToTime(normalized, ESTIMASI_DURASI_MENIT);
        updateArrivalDisplays(normalized, finishAt, 'CUSTOM ARRIVAL (WIB)', false);
    }

    function switchDiagnosticTab(panelKey, tabBtn) {
        document.querySelectorAll('.diag-tab-btn').forEach(b => {
            b.className = 'diag-tab-btn px-3 py-1.5 bg-slate-100 text-slate-700 hover:bg-slate-200 font-mono text-[10px] font-black uppercase';
        });
        tabBtn.className = 'diag-tab-btn px-3 py-1.5 bg-slate-900 text-cyan-400 font-mono text-[10px] font-black uppercase';

        document.querySelectorAll('.diag-panel').forEach(p => p.classList.add('hidden'));
        const target = document.getElementById(`diagPanel_${panelKey}`);
        if (target) target.classList.remove('hidden');
    }

    function toggleSymptomChip(symptomText, chipBtn) {
        const textarea = document.getElementById('complaintInput');
        if (!textarea) return;

        let items = textarea.value
            .split(',')
            .map(s => s.trim())
            .filter(Boolean);

        const idx = items.findIndex(i => i.toLowerCase() === symptomText.toLowerCase());
        const plusEl = chipBtn.querySelector('.chip-plus');

        if (idx > -1) {
            items.splice(idx, 1);
            chipBtn.className = 'symptom-chip px-3 py-1.5 bg-slate-50 hover:border-slate-900 border border-slate-300 text-xs font-bold text-slate-800 transition flex items-center gap-1.5';
            if (plusEl) {
                plusEl.textContent = '+';
                plusEl.className = 'chip-plus font-mono text-blue-600 font-black';
            }
        } else {
            items.push(symptomText);
            chipBtn.className = 'symptom-chip px-3 py-1.5 bg-slate-900 border-2 border-cyan-500 text-xs font-bold text-white transition flex items-center gap-1.5 shadow-sm';
            if (plusEl) {
                plusEl.textContent = '✓';
                plusEl.className = 'chip-plus font-mono text-cyan-400 font-black';
            }
        }

        textarea.value = items.join(', ');
        syncSpkPreview();
    }

    function clearAllSymptoms() {
        const textarea = document.getElementById('complaintInput');
        if (textarea) textarea.value = '';

        document.querySelectorAll('.symptom-chip').forEach(chipBtn => {
            chipBtn.className = 'symptom-chip px-3 py-1.5 bg-slate-50 hover:border-slate-900 border border-slate-300 text-xs font-bold text-slate-800 transition flex items-center gap-1.5';
            const plusEl = chipBtn.querySelector('.chip-plus');
            if (plusEl) {
                plusEl.textContent = '+';
                plusEl.className = 'chip-plus font-mono text-blue-600 font-black';
            }
        });
        syncSpkPreview();
    }

    function selectUrgency(level, btnEl) {
        selectedUrgencyLabel = level;
        const urgencyInput = document.getElementById('urgencyLevelInput');
        if (urgencyInput) urgencyInput.value = level;

        document.querySelectorAll('.urgency-btn').forEach(b => {
            b.className = 'urgency-btn px-3 py-2 border border-slate-300 bg-white hover:border-slate-900 text-slate-700 font-mono text-[10px] font-black uppercase text-center transition';
        });

        if (level.toLowerCase().includes('urgent')) {
            btnEl.className = 'urgency-btn px-3 py-2 border-2 border-red-500 bg-red-600 text-white font-mono text-[10px] font-black uppercase text-center transition';
        } else if (level.toLowerCase().includes('ringan')) {
            btnEl.className = 'urgency-btn px-3 py-2 border-2 border-amber-500 bg-amber-400 text-slate-950 font-mono text-[10px] font-black uppercase text-center transition';
        } else {
            btnEl.className = 'urgency-btn px-3 py-2 border-2 border-cyan-500 bg-slate-900 text-cyan-400 font-mono text-[10px] font-black uppercase text-center transition';
        }

        syncSpkPreview();
    }

    function syncSpkPreview() {
        if (IS_WASH_ONLY) return;

        const textarea = document.getElementById('complaintInput');
        const odoInput = document.getElementById('odometerInput');
        const counter  = document.getElementById('complaintCharCount');
        const preview  = document.getElementById('spkLivePreview');

        if (!textarea || !preview) return;

        const text   = textarea.value.trim();
        const odoVal = odoInput ? odoInput.value.trim() : '';
        if (counter) counter.textContent = `${textarea.value.length} / 500`;

        const tags = [`[PRIORITAS: ${selectedUrgencyLabel.toUpperCase()}]`];
        if (odoVal) tags.push(`[ODO: ${odoVal} KM]`);

        preview.textContent = text
            ? `${tags.join(' ')} ${text}`
            : `${tags.join(' ')} Belum ada keluhan spesifik ditambahkan.`;
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!IS_WASH_ONLY) {
            syncSpkPreview();
        }
    });
</script>
@endpush
