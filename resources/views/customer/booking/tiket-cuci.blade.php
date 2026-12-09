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
    $kodeBooking   = $booking->booking_code ?? $booking->kode_booking ?? 'ABG-WASH';
    $nomorAntrean  = $booking->queue_number ?? $booking->nomor_antrean ?? 'WSH-01';
    $rawTanggal    = $booking->booking_date ?? $booking->tanggal_booking ?? now()->toDateString();
    $jamBooking    = $booking->booking_time ?? $booking->jam_booking ?? '08:30';
    $catatanCuci   = $booking->complaint ?? $booking->keluhan ?? $booking->notes ?? null;
    $tarifCuci     = $booking->total_price ?? $booking->estimated_price ?? ($booking->layanan->harga ?? 0);

    $carbonTgl = \Carbon\Carbon::parse($rawTanggal);
    $hariIndo  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][$carbonTgl->dayOfWeek];
    $bulanIndo = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ][$carbonTgl->month];
    $tanggalFormatted = "{$hariIndo}, {$carbonTgl->day} {$bulanIndo} {$carbonTgl->year}";

    $namaKendaraan  = $booking->kendaraan->vehicle_name ?? 'Unit Kendaraan';
    $platNomor      = $booking->kendaraan->plate_number ?? '-';
    $namaLayanan    = $booking->layanan->nama_layanan ?? 'Cuci Kendaraan';
    $namaPemilik    = $booking->user->name ?? Auth::user()->name ?? 'Pelanggan';
    $hargaFormatted = 'Rp ' . number_format($tarifCuci, 0, ',', '.');

    $waText = urlencode(
        "Halo Kasir Auto Barito Garage, saya sudah memesan Tiket Cuci Digital:\n\n" .
        "• Kode Booking: *{$kodeBooking}*\n" .
        "• No. Antrean Cuci: *{$nomorAntrean}*\n" .
        "• Pelanggan: {$namaPemilik}\n" .
        "• Kendaraan: {$namaKendaraan} ({$platNomor})\n" .
        "• Paket: {$namaLayanan}\n" .
        "• Jadwal: {$tanggalFormatted}, Pukul {$jamBooking} WIB\n" .
        "\nTerima kasih!"
    );
@endphp

<div class="max-w-4xl mx-auto space-y-6">

    {{-- Top Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3 no-print">
        <a href="{{ route('customer.dashboard') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 hover:border-slate-900 hover:bg-slate-900 hover:text-white text-xs font-extrabold uppercase tracking-wider text-slate-800 shadow-sm hud-btn transition-all">
            <i data-lucide="chevron-left" class="w-4 h-4"></i>
            <span>Kembali ke Dashboard</span>
        </a>

        <div class="flex items-center gap-2 text-[11px] font-mono font-bold text-cyan-600">
            <span class="w-2 h-2 rounded-full bg-cyan-500 animate-ping"></span>
            <span>WASH_PASS_ACTIVE // CASHIER_SYNCED</span>
        </div>
    </div>

    {{-- KARTU E-TICKET CUCI DIGITAL --}}
    <div id="washTicketPrintable" class="bg-white border border-slate-300 shadow-2xl overflow-hidden rounded-sm">
        <div class="h-2 w-full wash-strip"></div>

        <div class="carbon-bg text-white p-6 sm:p-8 border-b border-slate-800">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                <div class="space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-cyan-500/20 border border-cyan-400/40 text-cyan-300 font-mono text-[10px] font-black uppercase tracking-widest">
                        <i data-lucide="droplets" class="w-3.5 h-3.5"></i>
                        OFFICIAL WASH BAY PASS • DIGITAL TICKET
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-black italic uppercase tracking-tight leading-none">
                        TIKET CUCI <span class="text-cyan-400">TERDAFTAR</span>
                    </h1>
                    <p class="text-xs text-slate-300 max-w-lg leading-relaxed">
                        Download e-ticket ini ke galeri HP agar tetap bisa ditunjukkan ke Kasir saat tiba di bengkel meskipun tanpa koneksi internet.
                    </p>
                </div>

                <div class="px-5 py-4 bg-slate-950/90 border-2 border-cyan-400 text-center shrink-0">
                    <span class="block font-mono text-[9px] font-bold uppercase tracking-widest text-slate-400">
                        WASH QUEUE
                    </span>
                    <span class="block font-mono text-3xl sm:text-4xl font-black text-cyan-400 tracking-wider mt-0.5">
                        {{ $nomorAntrean }}
                    </span>
                    <span class="block font-mono text-[9px] font-bold text-emerald-400 mt-1">
                        READY TO WASH
                    </span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 bg-white">
            <div class="lg:col-span-7 p-6 sm:p-8 space-y-5 border-b lg:border-b-0 lg:border-r-2 lg:border-dashed border-slate-300">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 bg-slate-50 border border-slate-200">
                        <span class="font-mono text-[9px] font-bold uppercase text-slate-400 block">UNIT KENDARAAN</span>
                        <p class="font-mono text-sm font-black text-blue-600 mt-1">{{ $platNomor }}</p>
                        <p class="text-sm font-extrabold text-slate-900 mt-0.5">{{ $namaKendaraan }}</p>
                        <span class="text-[11px] text-slate-500 block mt-0.5">Pemilik: {{ $namaPemilik }}</span>
                    </div>

                    <div class="p-4 bg-slate-50 border border-slate-200">
                        <span class="font-mono text-[9px] font-bold uppercase text-slate-400 block">JADWAL KEDATANGAN</span>
                        <p class="text-sm font-extrabold text-slate-900 mt-1">{{ $tanggalFormatted }}</p>
                        <p class="font-mono text-sm font-black text-cyan-700 mt-0.5">Pukul {{ $jamBooking }} WIB</p>
                        <span class="text-[10px] text-slate-500 block mt-0.5">Operasional: 08.00 – 17.00 WIB</span>
                    </div>
                </div>

                <div class="p-4 bg-sky-50 border border-sky-200 flex items-center justify-between gap-3">
                    <div>
                        <span class="font-mono text-[9px] font-bold uppercase text-sky-800 block">PAKET CUCI</span>
                        <p class="text-sm font-black text-slate-900 mt-0.5">{{ $namaLayanan }}</p>
                    </div>
                    <div class="text-right">
                        <span class="font-mono text-[9px] font-bold uppercase text-sky-800 block">TARIF TETAP</span>
                        <span class="font-mono text-lg font-black text-blue-700">
                            {{ $hargaFormatted }}
                        </span>
                    </div>
                </div>

                @if($catatanCuci)
                    <div class="p-3.5 bg-slate-900 text-slate-200 border-l-4 border-cyan-400 text-xs">
                        <span class="font-mono text-[9px] font-bold text-cyan-400 block mb-0.5">CATATAN KHUSUS PENCUCIAN</span>
                        {{ $catatanCuci }}
                    </div>
                @endif

                <div class="pt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                    <span><strong class="text-slate-800">AUTO BARITO GARAGE</strong> • Jl. Imogiri Timur KM 7.5, Bantul</span>
                    <span class="font-mono font-bold text-slate-700">WA: 0821-1074-4982</span>
                </div>
            </div>

            <div class="lg:col-span-5 p-6 sm:p-8 bg-slate-50 flex flex-col items-center justify-between text-center space-y-4">
                <span class="px-2.5 py-0.5 bg-slate-900 text-cyan-400 font-mono text-[9px] font-black uppercase tracking-widest">
                    SCAN AT CASHIER DESK
                </span>

                <div class="p-4 bg-white border-2 border-slate-900 shadow-md">
                    <div id="qrcodeWashBox" class="w-[176px] h-[176px] flex items-center justify-center"></div>
                </div>

                <div class="w-full p-3 bg-white border border-slate-300">
                    <span class="block font-mono text-[9px] font-bold uppercase text-slate-400">UNIQUE BOOKING ID</span>
                    <span class="block font-mono text-lg sm:text-xl font-black tracking-widest text-slate-900 mt-0.5 select-all">
                        {{ $kodeBooking }}
                    </span>
                </div>
            </div>
        </div>

        <div class="h-1.5 w-full wash-strip"></div>
    </div>

    {{-- TOMBOL AKSI DOWNLOAD & WHATSAPP --}}
    <div class="bg-white border border-slate-200 p-5 shadow-md flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 no-print hud-btn">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            <button type="button"
                    id="btnDownloadWashTicket"
                    onclick="downloadWashTicketPng()"
                    class="inline-flex items-center justify-center gap-2.5 px-6 py-3.5 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-slate-900 hover:to-slate-900 text-white text-xs font-black uppercase tracking-wider shadow-lg hud-btn transition-all cursor-pointer">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span id="btnDownloadWashText">Download E-Ticket (Simpan ke Galeri)</span>
            </button>

            <button type="button"
                    onclick="window.print()"
                    class="inline-flex items-center justify-center gap-2 px-5 py-3.5 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-900 text-xs font-black uppercase tracking-wider hud-btn transition-all cursor-pointer">
                <i data-lucide="printer" class="w-4 h-4"></i>
                <span>Cetak / PDF</span>
            </button>
        </div>

        <a href="https://wa.me/6282110744982?text={{ $waText }}"
           target="_blank"
           rel="noopener noreferrer"
           class="inline-flex items-center justify-center gap-2 px-5 py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black uppercase tracking-wider shadow-md hud-btn transition-all">
            <i data-lucide="message-circle" class="w-4 h-4"></i>
            <span>Kirim Info ke WhatsApp Kasir</span>
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<script>
    const WASH_TICKET_DATA = {
        kodeBooking:      @json($kodeBooking),
        nomorAntrean:     @json($nomorAntrean),
        platNomor:        @json($platNomor),
        namaKendaraan:    @json($namaKendaraan),
        namaPemilik:      @json($namaPemilik),
        tanggalFormatted: @json($tanggalFormatted),
        jamBooking:       @json($jamBooking . ' WIB'),
        namaLayanan:      @json($namaLayanan),
        hargaFormatted:   @json($hargaFormatted),
        catatanCuci:      @json($catatanCuci ?: 'Pencucian standar operasional Auto Barito Garage.')
    };

    document.addEventListener('DOMContentLoaded', function () {
        const qrContainer = document.getElementById('qrcodeWashBox');
        if (qrContainer && typeof QRCode !== 'undefined') {
            qrContainer.innerHTML = '';
            new QRCode(qrContainer, {
                text: WASH_TICKET_DATA.kodeBooking,
                width: 172,
                height: 172,
                colorDark: '#0f172a',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.H
            });
        }
    });

    function drawWrappedLinesWash(ctx, text, x, y, maxWidth, lineHeight, maxLines) {
        const words = String(text).split(' ');
        let line = '';
        let lineCount = 0;

        for (let i = 0; i < words.length; i++) {
            const testLine = line ? line + ' ' + words[i] : words[i];
            if (ctx.measureText(testLine).width > maxWidth && line) {
                lineCount++;
                if (lineCount >= maxLines) {
                    ctx.fillText(line + '...', x, y);
                    return;
                }
                ctx.fillText(line, x, y);
                line = words[i];
                y += lineHeight;
            } else {
                line = testLine;
            }
        }
        if (line) {
            ctx.fillText(line, x, y);
        }
    }

    function downloadWashTicketPng() {
        const btn     = document.getElementById('btnDownloadWashTicket');
        const btnText = document.getElementById('btnDownloadWashText');

        btn.disabled = true;
        btnText.textContent = 'MENYIMPAN E-TICKET...';

        try {
            const canvas = document.createElement('canvas');
            canvas.width  = 1280;
            canvas.height = 760;
            const ctx = canvas.getContext('2d');

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            const washGrad = ctx.createLinearGradient(0, 0, canvas.width, 0);
            washGrad.addColorStop(0, '#0ea5e9');
            washGrad.addColorStop(0.5, '#06b6d4');
            washGrad.addColorStop(1, '#10b981');
            ctx.fillStyle = washGrad;
            ctx.fillRect(0, 0, canvas.width, 14);
            ctx.fillRect(0, canvas.height - 14, canvas.width, 14);

            ctx.fillStyle = '#070b14';
            ctx.fillRect(0, 14, canvas.width, 210);

            ctx.fillStyle = 'rgba(6, 182, 212, 0.18)';
            ctx.fillRect(48, 42, 390, 32);
            ctx.strokeStyle = 'rgba(34, 211, 238, 0.5)';
            ctx.strokeRect(48, 42, 390, 32);
            ctx.fillStyle = '#67e8f9';
            ctx.font = 'bold 14px monospace';
            ctx.fillText('OFFICIAL WASH BAY PASS • DIGITAL TICKET', 64, 63);

            ctx.fillStyle = '#ffffff';
            ctx.font = 'italic 900 40px sans-serif';
            const washTitlePart1 = 'TIKET CUCI ';
            ctx.fillStyle = '#ffffff';
            ctx.fillText(washTitlePart1, 48, 125);
            const washTitlePart1Width = ctx.measureText(washTitlePart1).width;
            ctx.fillStyle = '#22d3ee';
            ctx.fillText('TERDAFTAR', 48 + washTitlePart1Width, 125);

            ctx.fillStyle = '#cbd5e1';
            ctx.font = '16px sans-serif';
            ctx.fillText('Auto Barito Garage • Tunjukkan QR Code di kanan kepada Kasir saat tiba di bengkel.', 48, 162);
            ctx.fillStyle = '#94a3b8';
            ctx.font = '14px sans-serif';
            ctx.fillText('Jl. Imogiri Timur KM 7.5, Banguntapan, Bantul • WhatsApp Kasir: 0821-1074-4982', 48, 190);

            ctx.fillStyle = '#020617';
            ctx.fillRect(1010, 42, 220, 152);
            ctx.strokeStyle = '#22d3ee';
            ctx.lineWidth = 3;
            ctx.strokeRect(1010, 42, 220, 152);

            ctx.fillStyle = '#94a3b8';
            ctx.font = 'bold 13px monospace';
            ctx.textAlign = 'center';
            ctx.fillText('WASH QUEUE', 1120, 72);

            ctx.fillStyle = '#22d3ee';
            ctx.font = '900 48px monospace';
            ctx.fillText(WASH_TICKET_DATA.nomorAntrean, 1120, 132);

            ctx.fillStyle = '#34d399';
            ctx.font = 'bold 13px monospace';
            ctx.fillText('READY TO WASH', 1120, 172);
            ctx.textAlign = 'left';

            ctx.fillStyle = '#f8fafc';
            ctx.fillRect(835, 224, 445, 522);

            ctx.save();
            ctx.setLineDash([10, 8]);
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 3;
            ctx.beginPath();
            ctx.moveTo(835, 234);
            ctx.lineTo(835, 736);
            ctx.stroke();
            ctx.restore();

            ctx.fillStyle = '#f8fafc';
            ctx.fillRect(48, 254, 365, 155);
            ctx.strokeStyle = '#e2e8f0';
            ctx.lineWidth = 2;
            ctx.strokeRect(48, 254, 365, 155);

            ctx.fillStyle = '#94a3b8';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('UNIT KENDARAAN', 68, 282);

            ctx.fillStyle = '#2563eb';
            ctx.font = '900 20px monospace';
            ctx.fillText(WASH_TICKET_DATA.platNomor, 68, 312);

            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 18px sans-serif';
            drawWrappedLinesWash(ctx, WASH_TICKET_DATA.namaKendaraan, 68, 342, 325, 24, 2);

            ctx.fillStyle = '#64748b';
            ctx.font = '14px sans-serif';
            ctx.fillText(`Pemilik: ${WASH_TICKET_DATA.namaPemilik}`, 68, 392);

            ctx.fillStyle = '#f8fafc';
            ctx.fillRect(435, 254, 365, 155);
            ctx.strokeStyle = '#e2e8f0';
            ctx.strokeRect(435, 254, 365, 155);

            ctx.fillStyle = '#94a3b8';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('JADWAL KEDATANGAN', 455, 282);

            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 19px sans-serif';
            ctx.fillText(WASH_TICKET_DATA.tanggalFormatted, 455, 314);

            ctx.fillStyle = '#0e7490';
            ctx.font = '900 22px monospace';
            ctx.fillText(`Pukul ${WASH_TICKET_DATA.jamBooking}`, 455, 348);

            ctx.fillStyle = '#64748b';
            ctx.font = '14px sans-serif';
            ctx.fillText('Operasional Bengkel: 08.00 – 17.00 WIB', 455, 392);

            ctx.fillStyle = '#f0f9ff';
            ctx.fillRect(48, 430, 752, 112);
            ctx.strokeStyle = '#bae6fd';
            ctx.strokeRect(48, 430, 752, 112);

            ctx.fillStyle = '#075985';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('PAKET CUCI', 68, 458);

            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 19px sans-serif';
            drawWrappedLinesWash(ctx, WASH_TICKET_DATA.namaLayanan, 68, 488, 460, 24, 2);

            ctx.textAlign = 'right';
            ctx.fillStyle = '#075985';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('TARIF TETAP', 780, 458);

            ctx.fillStyle = '#1d4ed8';
            ctx.font = '900 24px monospace';
            ctx.fillText(WASH_TICKET_DATA.hargaFormatted, 780, 492);
            ctx.textAlign = 'left';

            ctx.fillStyle = '#0f172a';
            ctx.fillRect(48, 562, 752, 130);
            ctx.fillStyle = '#22d3ee';
            ctx.fillRect(48, 562, 8, 130);

            ctx.fillStyle = '#22d3ee';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('CATATAN KHUSUS PENCUCIAN', 74, 590);

            ctx.fillStyle = '#e2e8f0';
            ctx.font = '15px sans-serif';
            drawWrappedLinesWash(ctx, WASH_TICKET_DATA.catatanCuci, 74, 620, 705, 22, 3);

            ctx.textAlign = 'center';
            ctx.fillStyle = '#0f172a';
            ctx.fillRect(945, 254, 225, 32);
            ctx.fillStyle = '#22d3ee';
            ctx.font = 'bold 13px monospace';
            ctx.fillText('SCAN AT CASHIER DESK', 1057, 275);

            ctx.fillStyle = '#1e293b';
            ctx.font = 'bold 15px sans-serif';
            ctx.fillText('QR CODE VALIDASI CHECK-IN', 1057, 314);

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(932, 332, 250, 250);
            ctx.strokeStyle = '#0f172a';
            ctx.lineWidth = 4;
            ctx.strokeRect(932, 332, 250, 250);

            const qrCanvas = document.querySelector('#qrcodeWashBox canvas');
            const qrImg    = document.querySelector('#qrcodeWashBox img');
            if (qrCanvas) {
                ctx.drawImage(qrCanvas, 952, 352, 210, 210);
            } else if (qrImg) {
                ctx.drawImage(qrImg, 952, 352, 210, 210);
            }

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(882, 602, 350, 88);
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 2;
            ctx.strokeRect(882, 602, 350, 88);

            ctx.fillStyle = '#94a3b8';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('UNIQUE BOOKING ID', 1057, 628);

            ctx.fillStyle = '#0f172a';
            ctx.font = '900 28px monospace';
            ctx.fillText(WASH_TICKET_DATA.kodeBooking, 1057, 668);

            ctx.fillStyle = '#64748b';
            ctx.font = '13px sans-serif';
            ctx.fillText(`Unik untuk unit ${WASH_TICKET_DATA.platNomor}`, 1057, 718);
            ctx.textAlign = 'left';

            const triggerDownload = (url) => {
                const link = document.createElement('a');
                link.download = `E-Ticket-${WASH_TICKET_DATA.kodeBooking}.png`;
                link.href = url;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);

                btnText.textContent = 'BERHASIL TERSIMPAN! DOWNLOAD LAGI';
                btn.disabled = false;
            };

            if (canvas.toBlob) {
                canvas.toBlob((blob) => {
                    const blobUrl = URL.createObjectURL(blob);
                    triggerDownload(blobUrl);
                    setTimeout(() => URL.revokeObjectURL(blobUrl), 5000);
                }, 'image/png');
            } else {
                triggerDownload(canvas.toDataURL('image/png'));
            }
        } catch (err) {
            console.error(err);
            btnText.textContent = 'DOWNLOAD E-TICKET (SIMPAN KE GALERI)';
            btn.disabled = false;
            window.print();
        }
    }
</script>
@endpush
