@extends('layouts.customer')

@section('title', 'E-Ticket Wash Bay - Auto Barito Garage')

@push('styles')
<style>
    .hud-btn {
        clip-path: polygon(10px 0, 100% 0, 100% calc(100% - 10px), calc(100% - 10px) 100%, 0 100%, 0 10px);
    }
    .carbon-bg {
        background-color: #070b14;
        background-image:
            radial-gradient(circle at 86% 18%, rgba(14, 165, 233, 0.30), transparent 46%),
            radial-gradient(circle at 12% 88%, rgba(16, 185, 129, 0.22), transparent 44%),
            linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
        background-size: 100% 100%, 100% 100%, 20px 20px, 20px 20px;
    }
    .wash-strip {
        background: linear-gradient(90deg, #0ea5e9, #06b6d4, #10b981, #38bdf8);
    }
    #qrcodeWashBox img,
    #qrcodeWashBox canvas {
        margin: 0 auto;
        display: block;
    }
    @media print {
        body * {
            visibility: hidden;
        }
        #washTicketPrintable, #washTicketPrintable * {
            visibility: visible;
        }
        #washTicketPrintable {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            box-shadow: none !important;
        }
        .no-print {
            display: none !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $workshopHours   = \App\Http\Controllers\SuperAdmin\MonitoringController::getWorkshopHours();
    $jamOperasional  = ($workshopHours['jam_buka'] ?? '08:00') . ' – ' . ($workshopHours['jam_tutup'] ?? '17:00') . ' WIB';

    $kodeBooking     = $booking->booking_code ?? $booking->kode_booking ?? 'ABG-WASH';
    $nomorAntrean    = $booking->queue_number ?? $booking->nomor_antrean ?? 'WSH-01';
    $rawTanggal      = $booking->booking_date ?? $booking->tanggal_booking ?? now()->toDateString();
    $jamBooking      = $booking->booking_time ?? $booking->jam_booking ?? '08:30';
    $catatanCuci     = $booking->complaint ?? $booking->keluhan ?? $booking->notes ?? null;
    $tarifCuci       = $booking->total_price ?? $booking->estimated_price ?? ($booking->layanan->harga ?? 0);
    $statusBooking   = strtoupper($booking->status ?? 'PENDING');
    $isRoda2         = (int) ($booking->kendaraan->jumlah_roda ?? 4) === 2;

    $carbonTgl = \Carbon\Carbon::parse($rawTanggal);
    $hariIndo  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][$carbonTgl->dayOfWeek];
    $bulanIndo = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ][$carbonTgl->month];
    $tanggalFormatted = "{$hariIndo}, {$carbonTgl->day} {$bulanIndo} {$carbonTgl->year}";
    $waktuTampil      = $isRoda2 ? "Jalur Express ({$jamOperasional})" : "Pukul {$jamBooking} WIB";

    $namaKendaraan   = $booking->kendaraan->vehicle_name ?? 'Unit Kendaraan';
    $platNomor       = strtoupper($booking->kendaraan->plate_number ?? '-');
    $namaLayanan     = $booking->layanan->nama_layanan ?? 'Cuci Kendaraan';
    $namaPemilik     = $booking->user->name ?? Auth::user()->name ?? 'Pelanggan';
    $hargaFormatted  = 'Rp ' . number_format($tarifCuci, 0, ',', '.');

    $waText = rawurlencode(
        "Halo Kasir Auto Barito Garage, saya sudah memesan Tiket Cuci Digital:\n\n" .
        "• Kode Booking: *{$kodeBooking}*\n" .
        "• No. Antrean Cuci: *{$nomorAntrean}*\n" .
        "• Pelanggan: {$namaPemilik}\n" .
        "• Kendaraan: {$namaKendaraan} ({$platNomor})\n" .
        "• Paket: {$namaLayanan}\n" .
        "• Jadwal: {$tanggalFormatted} ({$waktuTampil})\n" .
        "\nTerima kasih!"
    );
@endphp

<div class="max-w-4xl mx-auto space-y-6 pb-12">

    <div class="flex flex-wrap items-center justify-between gap-3 no-print">
        <a href="{{ route('customer.dashboard') }}"
           class="min-h-[42px] inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-300 hover:border-slate-900 hover:bg-slate-900 hover:text-white text-xs sm:text-sm font-extrabold uppercase tracking-wider text-slate-800 shadow-sm hud-btn transition-all">
            <i data-lucide="chevron-left" class="w-4 h-4"></i>
            <span>Kembali ke Dashboard</span>
        </a>

        <div class="flex items-center gap-2 text-xs font-mono font-bold text-cyan-700">
            <span class="w-2.5 h-2.5 rounded-full bg-cyan-500 animate-ping"></span>
            <span>TIKET CUCI AKTIF • TERHUBUNG KE KASIR</span>
        </div>
    </div>

    <div id="washTicketPrintable" class="bg-white border border-slate-300 shadow-2xl overflow-hidden rounded-sm">
        <div class="h-2 w-full wash-strip"></div>

        <div class="carbon-bg text-white p-6 sm:p-8 border-b border-slate-800">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                <div class="space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-cyan-500/20 border border-cyan-400/40 text-cyan-300 font-mono text-xs font-black uppercase tracking-wider">
                        <i data-lucide="droplets" class="w-3.5 h-3.5"></i>
                        TIKET RESMI WASH BAY • DIGITAL PASS
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-black italic uppercase tracking-tight leading-none">
                        TIKET CUCI <span class="text-cyan-400">TERDAFTAR</span>
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-200 max-w-lg leading-relaxed">
                        Simpan gambar e-ticket ini ke galeri HP Anda agar dapat langsung dipindai Kasir saat tiba di bengkel meskipun sinyal seluler lemah.
                    </p>
                </div>

                <div class="px-5 py-4 bg-slate-950/90 border-2 border-cyan-400 text-center shrink-0">
                    <span class="block font-mono text-xs font-bold uppercase tracking-wider text-slate-300">
                        ANTREAN CUCI
                    </span>
                    <span class="block font-mono text-3xl sm:text-4xl font-black text-cyan-400 tracking-wider mt-0.5">
                        {{ $nomorAntrean }}
                    </span>
                    <span class="block font-mono text-xs font-bold text-emerald-400 mt-1">
                        STATUS: {{ $statusBooking }}
                    </span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 bg-white">
            <div class="lg:col-span-7 p-6 sm:p-8 space-y-5 border-b lg:border-b-0 lg:border-r-2 lg:border-dashed border-slate-300">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 bg-slate-50 border border-slate-200">
                        <span class="font-mono text-xs font-bold uppercase text-slate-500 block">UNIT KENDARAAN</span>
                        <p class="font-mono text-base font-black text-blue-700 mt-1">{{ $platNomor }}</p>
                        <p class="text-sm font-extrabold text-slate-900 mt-0.5">{{ $namaKendaraan }}</p>
                        <span class="text-xs text-slate-600 block mt-0.5">Pemilik: {{ $namaPemilik }}</span>
                    </div>

                    <div class="p-4 bg-slate-50 border border-slate-200">
                        <span class="font-mono text-xs font-bold uppercase text-slate-500 block">JADWAL KEDATANGAN</span>
                        <p class="text-sm font-extrabold text-slate-900 mt-1">{{ $tanggalFormatted }}</p>
                        <p class="font-mono text-sm sm:text-base font-black text-cyan-700 mt-0.5">{{ $waktuTampil }}</p>
                        <span class="text-xs text-slate-600 block mt-0.5">Operasional: {{ $jamOperasional }}</span>
                    </div>
                </div>

                <div class="p-4 bg-sky-50 border border-sky-200 flex items-center justify-between gap-3">
                    <div>
                        <span class="font-mono text-xs font-bold uppercase text-sky-900 block">PAKET CUCI</span>
                        <p class="text-sm sm:text-base font-black text-slate-900 mt-0.5">{{ $namaLayanan }}</p>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="font-mono text-xs font-bold uppercase text-sky-900 block">TARIF TETAP</span>
                        <span class="font-mono text-lg sm:text-xl font-black text-blue-700">
                            {{ $hargaFormatted }}
                        </span>
                    </div>
                </div>

                @if($catatanCuci)
                    <div class="p-4 bg-slate-900 text-slate-200 border-l-4 border-cyan-400 text-xs sm:text-sm">
                        <span class="font-mono text-xs font-bold text-cyan-400 block mb-1">CATATAN KHUSUS PENCUCIAN</span>
                        {{ $catatanCuci }}
                    </div>
                @endif

                <div class="pt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                    <span><strong class="text-slate-900">AUTO BARITO GARAGE</strong> • Jl. Imogiri Timur KM 7.5, Bantul</span>
                    <span class="font-mono font-bold text-slate-800">WA: 0821-1074-4982</span>
                </div>
            </div>

            <div class="lg:col-span-5 p-6 sm:p-8 bg-slate-50 flex flex-col items-center justify-between text-center space-y-4">
                <span class="px-3 py-1 bg-slate-900 text-cyan-400 font-mono text-xs font-black uppercase tracking-wider">
                    SCAN DI MEJA KASIR
                </span>

                <div class="p-4 bg-white border-2 border-slate-900 shadow-md">
                    <div id="qrcodeWashBox" class="w-[176px] h-[176px] flex items-center justify-center"></div>
                </div>

                <div class="w-full p-3 bg-white border border-slate-300">
                    <span class="block font-mono text-xs font-bold uppercase text-slate-500">KODE BOOKING UNIK</span>
                    <span class="block font-mono text-lg sm:text-xl font-black tracking-widest text-slate-900 mt-0.5 select-all">
                        {{ $kodeBooking }}
                    </span>
                </div>
            </div>
        </div>

        <div class="h-1.5 w-full wash-strip"></div>
    </div>

    <div class="bg-white border border-slate-200 p-5 shadow-md flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 no-print hud-btn">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            <button type="button"
                    id="btnDownloadWashTicket"
                    onclick="downloadWashTicketPng()"
                    class="min-h-[46px] inline-flex items-center justify-center gap-2.5 px-6 py-3.5 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-slate-900 hover:to-slate-900 text-white text-xs sm:text-sm font-black uppercase tracking-wider shadow-lg hud-btn transition-all cursor-pointer">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span id="btnDownloadWashText">Download E-Ticket (Simpan ke Galeri)</span>
            </button>

            <button type="button"
                    onclick="window.print()"
                    class="min-h-[46px] inline-flex items-center justify-center gap-2 px-5 py-3.5 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-900 text-xs sm:text-sm font-black uppercase tracking-wider hud-btn transition-all cursor-pointer">
                <i data-lucide="printer" class="w-4 h-4"></i>
                <span>Cetak / PDF</span>
            </button>
        </div>

        <a href="https://wa.me/6282110744982?text={{ $waText }}"
           target="_blank"
           rel="noopener noreferrer"
           class="min-h-[46px] inline-flex items-center justify-center gap-2 px-5 py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-black uppercase tracking-wider shadow-md hud-btn transition-all">
            <i data-lucide="message-circle" class="w-4 h-4"></i>
            <span>Kirim Info ke WhatsApp Kasir</span>
        </a>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    @include('customer.booking.partials.wash-ticket-scripts')
@endpush
