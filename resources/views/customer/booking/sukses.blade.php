@extends('layouts.customer')

@section('title', 'E-Ticket Pit Pass - Auto Barito Garage')

@push('styles')
<style>
    .hud-btn {
        clip-path: polygon(10px 0, 100% 0, 100% calc(100% - 10px), calc(100% - 10px) 100%, 0 100%, 0 10px);
    }
    .carbon-bg {
        background-color: #070b14;
        background-image:
            radial-gradient(circle at 86% 18%, rgba(6, 182, 212, 0.28), transparent 46%),
            radial-gradient(circle at 12% 88%, rgba(249, 115, 22, 0.20), transparent 44%),
            linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
        background-size: 100% 100%, 100% 100%, 20px 20px, 20px 20px;
    }
    .hologram-strip {
        background: linear-gradient(90deg, #06b6d4, #3b82f6, #f59e0b, #10b981, #06b6d4);
    }
    #qrcodeBox img,
    #qrcodeBox canvas {
        margin: 0 auto;
        display: block;
    }
    @media print {
        body * {
            visibility: hidden;
        }
        #eTicketPrintable, #eTicketPrintable * {
            visibility: visible;
        }
        #eTicketPrintable {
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

    $kodeBooking     = $booking->booking_code ?? $booking->kode_booking ?? 'ABG-TICKET';
    $nomorAntrean    = $booking->queue_number ?? $booking->nomor_antrean ?? 'SRV-01';
    $jenisBooking    = $booking->booking_type ?? $booking->jenis_booking ?? 'Servis';
    $rawTanggal      = $booking->booking_date ?? $booking->tanggal_booking ?? now()->toDateString();
    $jamBooking      = $booking->booking_time ?? $booking->jam_booking ?? '08:30';
    $keluhanSpk      = $booking->complaint ?? $booking->keluhan ?? $booking->notes ?? null;
    $statusBooking   = strtoupper($booking->status ?? 'PENDING');
    $estimasiHarga   = $booking->total_price ?? $booking->estimated_price ?? ($booking->layanan->harga ?? 0);

    $carbonTgl = \Carbon\Carbon::parse($rawTanggal);
    $hariIndo  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][$carbonTgl->dayOfWeek];
    $bulanIndo = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ][$carbonTgl->month];
    $tanggalFormatted = "{$hariIndo}, {$carbonTgl->day} {$bulanIndo} {$carbonTgl->year}";

    $namaKendaraan  = $booking->kendaraan->vehicle_name ?? 'Unit Kendaraan';
    $platNomor      = strtoupper($booking->kendaraan->plate_number ?? '-');
    $namaLayanan    = $booking->layanan->nama_layanan ?? 'Paket Servis Bengkel';
    $namaPemilik    = $booking->user->name ?? Auth::user()->name ?? 'Pelanggan';
    $hargaFormatted = 'Rp ' . number_format($estimasiHarga, 0, ',', '.');

    $waText = rawurlencode(
        "Halo Kasir Auto Barito Garage, saya sudah melakukan booking online:\n\n" .
        "• Kode Booking: *{$kodeBooking}*\n" .
        "• No. Antrean: *{$nomorAntrean}*\n" .
        "• Pelanggan: {$namaPemilik}\n" .
        "• Kendaraan: {$namaKendaraan} ({$platNomor})\n" .
        "• Layanan: {$namaLayanan}\n" .
        "• Jadwal: {$tanggalFormatted}, Pukul {$jamBooking} WIB\n" .
        ($keluhanSpk ? "• Catatan SPK: {$keluhanSpk}\n" : "") .
        "\nMohon konfirmasi antrean. Terima kasih!"
    );
@endphp

<div class="max-w-4xl mx-auto space-y-6 pb-12">

    {{-- Top Bar Navigasi --}}
    <div class="flex flex-wrap items-center justify-between gap-3 no-print">
        <a href="{{ route('customer.dashboard') }}"
           class="min-h-[42px] inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-300 hover:border-slate-900 hover:bg-slate-900 hover:text-white text-xs sm:text-sm font-extrabold uppercase tracking-wider text-slate-800 shadow-sm hud-btn transition-all">
            <i data-lucide="chevron-left" class="w-4 h-4"></i>
            <span>Kembali ke Dashboard</span>
        </a>

        <div class="flex items-center gap-2 text-xs font-mono font-bold text-emerald-700">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping"></span>
            <span>E-TICKET SIAP • TERHUBUNG KE KASIR</span>
        </div>
    </div>

    {{-- KARTU E-TICKET ELEKTRONIK VIP PIT PASS --}}
    <div id="eTicketPrintable" class="bg-white border border-slate-300 shadow-2xl overflow-hidden rounded-sm">
        <div class="h-2 w-full hologram-strip"></div>

        {{-- HEADER TIKET --}}
        <div class="carbon-bg text-white p-6 sm:p-8 border-b border-slate-800">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 font-mono text-xs font-black uppercase tracking-wider">
                            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                            TIKET RESMI • {{ strtoupper($jenisBooking) }} PIT PASS
                        </span>
                        <span class="px-2.5 py-1 bg-white/10 text-slate-200 font-mono text-xs font-bold">
                            AUTO BARITO GARAGE
                        </span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-black italic uppercase tracking-tight leading-none">
                        JADWAL SERVIS <span class="text-cyan-400">TERDAFTAR</span>
                    </h1>

                    <p class="text-xs sm:text-sm text-slate-200 max-w-lg leading-relaxed">
                        Simpan tiket elektronik ini ke galeri HP Anda. Saat tiba di bengkel, cukup tunjukkan <strong>QR Code</strong> di samping kepada Kasir untuk <em>check-in cepat</em> tanpa membuka website.
                    </p>
                </div>

                <div class="px-5 py-4 bg-slate-950/90 border-2 border-cyan-400 text-center shrink-0 shadow-lg shadow-cyan-500/15">
                    <span class="block font-mono text-xs font-bold uppercase tracking-wider text-slate-300">
                        NOMOR ANTREAN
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

        {{-- BODY TIKET --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 bg-white">
            <div class="lg:col-span-7 p-6 sm:p-8 space-y-5 border-b lg:border-b-0 lg:border-r-2 lg:border-dashed border-slate-300">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 bg-slate-50 border border-slate-200">
                        <span class="font-mono text-xs font-bold uppercase tracking-wider text-slate-500 block">
                            UNIT KENDARAAN
                        </span>
                        <p class="font-mono text-base font-black text-blue-700 mt-1">
                            {{ $platNomor }}
                        </p>
                        <p class="text-sm font-extrabold text-slate-900 leading-snug mt-0.5">
                            {{ $namaKendaraan }}
                        </p>
                        <span class="text-xs text-slate-600 block mt-0.5">
                            Pemilik: {{ $namaPemilik }}
                        </span>
                    </div>

                    <div class="p-4 bg-slate-50 border border-slate-200">
                        <span class="font-mono text-xs font-bold uppercase tracking-wider text-slate-500 block">
                            JADWAL KEDATANGAN
                        </span>
                        <p class="text-sm font-extrabold text-slate-900 mt-1">
                            {{ $tanggalFormatted }}
                        </p>
                        <p class="font-mono text-base font-black text-cyan-700 mt-0.5">
                            Pukul {{ $jamBooking }} WIB
                        </p>
                        <span class="text-xs text-slate-600 block mt-0.5">
                            Operasional: {{ $jamOperasional }}
                        </span>
                    </div>
                </div>

                <div class="p-4 bg-amber-50/70 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <span class="font-mono text-xs font-bold uppercase tracking-wider text-amber-900 block">
                            PAKET LAYANAN DIPILIH
                        </span>
                        <p class="text-sm sm:text-base font-black text-slate-900 mt-0.5">
                            {{ $namaLayanan }}
                        </p>
                    </div>
                    <div class="sm:text-right shrink-0">
                        <span class="font-mono text-xs font-bold uppercase text-amber-900 block">
                            ESTIMASI MULAI DARI
                        </span>
                        <span class="font-mono text-base sm:text-lg font-black text-slate-900">
                            {{ $hargaFormatted }}
                        </span>
                    </div>
                </div>

                <div class="p-4 bg-slate-900 text-slate-200 border-l-4 border-cyan-400">
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-mono text-xs font-bold uppercase tracking-wider text-cyan-400">
                            CATATAN KELUHAN / SPK MEKANIK
                        </span>
                        <span class="font-mono text-xs text-slate-400">SPK</span>
                    </div>
                    <p class="text-xs sm:text-sm leading-relaxed text-slate-100">
                        {{ $keluhanSpk ?: 'Perawatan berkala standar bengkel sesuai paket layanan.' }}
                    </p>
                </div>

                <div class="pt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                    <span><strong class="text-slate-900">AUTO BARITO GARAGE</strong> • Jl. Imogiri Timur KM 7.5, Bantul</span>
                    <span class="font-mono font-bold text-slate-800">WA: 0821-1074-4982</span>
                </div>
            </div>

            {{-- KOLOM KANAN: QR CODE UNIK KASIR --}}
            <div class="lg:col-span-5 p-6 sm:p-8 bg-slate-50 flex flex-col items-center justify-between text-center space-y-4">
                <div class="space-y-1">
                    <span class="px-3 py-1 bg-slate-900 text-cyan-400 font-mono text-xs font-black uppercase tracking-wider">
                        SCAN DI MEJA KASIR
                    </span>
                    <h2 class="text-xs sm:text-sm font-black uppercase tracking-wider text-slate-900 pt-1">
                        QR CODE VALIDASI CHECK-IN
                    </h2>
                </div>

                <div class="p-4 bg-white border-2 border-slate-900 shadow-md">
                    <div id="qrcodeBox" class="w-[176px] h-[176px] flex items-center justify-center"></div>
                </div>

                <div class="w-full p-3 bg-white border border-slate-300">
                    <span class="block font-mono text-xs font-bold uppercase tracking-wider text-slate-500">
                        KODE BOOKING UNIK
                    </span>
                    <span class="block font-mono text-lg sm:text-xl font-black tracking-widest text-slate-900 mt-0.5 select-all">
                        {{ $kodeBooking }}
                    </span>
                </div>

                <p class="text-xs text-slate-600 leading-relaxed">
                    Kode QR ini unik khusus untuk unit <strong>{{ $platNomor }}</strong> pada jadwal di atas.
                </p>
            </div>
        </div>

        <div class="h-1.5 w-full hologram-strip"></div>
    </div>

    {{-- PANEL TOMBOL AKSI --}}
    <div class="bg-white border border-slate-200 p-5 shadow-md flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 no-print hud-btn">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            <button type="button"
                    id="btnDownloadTicket"
                    onclick="downloadETicketPng()"
                    class="min-h-[46px] inline-flex items-center justify-center gap-2.5 px-6 py-3.5 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-slate-900 hover:to-slate-900 text-white text-xs sm:text-sm font-black uppercase tracking-wider shadow-lg shadow-blue-600/20 hud-btn transition-all cursor-pointer">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span id="btnDownloadText">Download E-Ticket (Simpan ke Galeri)</span>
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
    @include('customer.booking.partials.eticket-scripts')
@endpush
