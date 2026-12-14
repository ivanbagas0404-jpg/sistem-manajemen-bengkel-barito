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
        $disableSubmit  = !$isDateOpen || ($quotaInfo['sisa'] <= 0 && !$isWashOnly);
    @endphp

    <div class="max-w-6xl mx-auto space-y-6 pb-16">

        {{-- Top Bar: Navigasi Kembali & Indikator Tahap --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('customer.layanan', ['kendaraan_id' => $kendaraan->id]) }}"
               class="inline-flex items-center gap-2 min-h-[42px] px-4 py-2 bg-white border border-slate-300 hover:border-slate-900 hover:bg-slate-900 hover:text-white text-xs md:text-sm font-extrabold uppercase tracking-wider text-slate-800 shadow-sm hud-btn transition-all">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
                <span>Kembali ke Pilih Layanan</span>
            </a>

            <div class="flex items-center gap-2 text-xs font-bold text-slate-600">
                <span class="w-2.5 h-2.5 rounded-full {{ $isWashOnly ? 'bg-emerald-500' : 'bg-cyan-500' }} animate-pulse"></span>
                <span>Langkah 2 dari 2:</span>
                <span class="text-slate-950 font-extrabold">
                    {{ $isWashOnly ? 'Jadwal Cuci Cepat (Tanpa SPK)' : 'Jadwal Servis Pit & Lembar SPK' }}
                </span>
            </div>
        </div>

        {{-- Hero Banner Adaptif (Sinkron Jam SuperAdmin & Ramah Semua Usia) --}}
        <div class="carbon-bg text-white border border-slate-800 shadow-xl overflow-hidden hud-cut">
            <div class="h-1.5 w-full {{ $isWashOnly ? 'bg-gradient-to-r from-emerald-400 via-cyan-400 to-blue-500' : 'bg-gradient-to-r from-cyan-400 via-blue-600 to-orange-500' }}"></div>
            <div class="p-6 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-1 bg-cyan-500/15 border border-cyan-400/30 text-cyan-300 text-xs font-extrabold uppercase tracking-wider">
                            {{ $isWashOnly ? 'Jalur Cepat Cuci Kendaraan' : 'Reservasi Pit & SPK Mekanik' }}
                        </span>

                        @if($isGarageOpenNow)
                            <span class="px-2.5 py-1 bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-xs font-extrabold uppercase flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                                Bengkel Buka • {{ $nowWibTime }} WIB
                            </span>
                        @else
                            <span class="px-2.5 py-1 bg-amber-500/20 border border-amber-400/30 text-amber-300 text-xs font-extrabold uppercase flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                                Bengkel Tutup ({{ $nowWibTime }} WIB) • Operasional {{ $dynOpenTime }}–{{ $dynCloseTime }} WIB
                            </span>
                        @endif
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-black italic uppercase tracking-tight">
                        {{ $isWashOnly ? 'Booking Cuci Cepat' : 'Atur Jadwal Servis Pit & SPK' }}
                    </h1>

                    @if($isWashOnly)
                        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed">
                            Cukup pilih <strong class="text-cyan-300">tanggal & jam kedatangan</strong> ({{ $dynOpenTime }} – {{ $dynLastEntry }} WIB). Tanpa form keluhan mekanik, tiket cuci langsung terbit.
                        </p>
                    @else
                        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed">
                            Jam operasional: <strong class="text-cyan-300">{{ $dynOpenTime }} – {{ $dynCloseTime }} WIB</strong> (kedatangan terakhir <strong class="font-mono text-cyan-200">{{ $dynLastEntry }} WIB</strong>). Lengkapi keluhan kendaraan untuk <strong class="text-amber-300">Lembar SPK Mekanik</strong>.
                        </p>
                    @endif
                </div>

                {{-- Status Kuota Kanan --}}
                <div class="px-4 py-3.5 bg-white/5 border border-white/10 shrink-0 rounded-lg">
                    @if($isWashOnly)
                        <span class="text-xs text-slate-300 font-bold uppercase block">Jalur Pelayanan</span>
                        <div class="flex items-center gap-2 mt-1.5">
                            <span class="px-3 py-1 bg-emerald-500 text-slate-950 font-mono text-xs font-black">
                                JALUR CUCI • TERSEDIA
                            </span>
                        </div>
                    @else
                        <span class="text-xs text-slate-300 font-bold uppercase block">Status Kuota {{ strtoupper($resolvedType) }}</span>
                        <div class="flex items-center gap-2.5 mt-1.5">
                            @if(!$isDateOpen)
                                <span class="px-3 py-1 bg-red-600 text-white font-mono text-xs font-black">BENGKEL LIBUR</span>
                            @elseif($quotaInfo['sisa'] <= 0)
                                <span class="px-3 py-1 bg-red-600 text-white font-mono text-xs font-black">PENUH (0 / {{ $quotaInfo['maksimal'] }})</span>
                            @elseif($quotaInfo['sisa'] <= 3)
                                <span class="px-3 py-1 bg-amber-400 text-slate-950 font-mono text-xs font-black">MENIPIS: {{ $quotaInfo['sisa'] }} / {{ $quotaInfo['maksimal'] }} SLOT</span>
                            @else
                                <span class="px-3 py-1 bg-emerald-500 text-slate-950 font-mono text-xs font-black">
                                    TERSEDIA: {{ $quotaInfo['sisa'] }} / {{ $quotaInfo['maksimal'] }} SLOT
                                </span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Banner Pengumuman Tutup / Otomatis Pindah Besok --}}
        @if($dynForceClosed)
            <div class="bg-rose-950 border-l-4 border-rose-500 text-white px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 shadow-md">
                <div class="flex items-center gap-3 text-xs sm:text-sm">
                    <i data-lucide="shield-alert" class="w-5 h-5 text-rose-400 shrink-0"></i>
                    <p>
                        <strong class="text-rose-300 uppercase">Pengumuman Bengkel:</strong> {{ $dynCloseMsg }}
                    </p>
                </div>
                <span class="text-xs font-black text-rose-300 shrink-0">BENGKEL TUTUP SEMENTARA</span>
            </div>
        @elseif($autoShiftedToTomorrow)
            <div class="bg-slate-900 border-l-4 border-amber-400 text-white px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 shadow-md">
                <div class="flex items-center gap-3 text-xs sm:text-sm">
                    <i data-lucide="clock-alert" class="w-5 h-5 text-amber-400 shrink-0"></i>
                    <p>
                        Waktu saat ini <strong class="font-mono text-amber-300">{{ $nowWibTime }} WIB</strong> telah melewati batas sesi terakhir hari ini (<strong class="font-mono">{{ $dynLastEntry }} WIB</strong>). Jadwal otomatis diarahkan ke <strong class="text-cyan-300">{{ $selectedDateFormatted }}</strong>.
                    </p>
                </div>
                <span class="text-xs font-black text-amber-400 shrink-0">JADWAL HARI BERIKUTNYA</span>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- KOLOM KIRI (8 KOLOM): FORM PEMESANAN MODULAR --}}
            <div class="lg:col-span-8 bg-white border border-slate-200 shadow-md overflow-hidden hud-cut">
                <div class="p-6 sm:p-8">

                    @if(session('error'))
                        <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-600 text-xs sm:text-sm text-red-800 font-bold">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-600 text-xs sm:text-sm text-red-800 space-y-1">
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

                        {{-- 01. Kalender Tanggal Kedatangan --}}
                        @include('customer.booking.partials.quota-calendar')

                        {{-- 02. Estimasi Jam Kedatangan --}}
                        @include('customer.booking.partials.arrival-time-picker')

                        {{-- 03. Fast-Track Cuci vs Lembar SPK Mekanik --}}
                        @include('customer.booking.partials.spk-diagnostic-form')

                        {{-- Tombol Konfirmasi Final --}}
                        <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                            <p class="text-xs text-slate-600 leading-relaxed">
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
                                    class="w-full sm:w-auto min-h-[48px] inline-flex items-center justify-center gap-2.5 px-8 py-4 {{ $disableSubmit ? 'bg-slate-300 text-slate-500 cursor-not-allowed' : ($isWashOnly ? 'bg-gradient-to-r from-emerald-500 to-cyan-500 hover:from-cyan-500 hover:to-blue-600 text-slate-950 hover:text-white shadow-lg shadow-emerald-500/25' : 'bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-orange-500 hover:to-red-600 text-white shadow-lg shadow-blue-600/25') }} text-xs sm:text-sm font-black uppercase tracking-wider hud-btn transition-all cursor-pointer">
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
    @include('customer.booking.partials.jadwal-scripts')
@endpush
