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
    $kodeBooking    = $booking->booking_code ?? $booking->kode_booking ?? 'ABG-TICKET';
    $nomorAntrean   = $booking->queue_number ?? $booking->nomor_antrean ?? 'SRV-01';
    $jenisBooking   = $booking->booking_type ?? $booking->jenis_booking ?? 'Servis';
    $rawTanggal     = $booking->booking_date ?? $booking->tanggal_booking ?? now()->toDateString();
    $jamBooking     = $booking->booking_time ?? $booking->jam_booking ?? '08:30';
    $keluhanSpk     = $booking->complaint ?? $booking->keluhan ?? $booking->notes ?? null;
    $statusBooking  = strtoupper($booking->status ?? 'PENDING');
    $estimasiHarga  = $booking->total_price ?? $booking->estimated_price ?? ($booking->layanan->harga ?? 0);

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
    $namaLayanan    = $booking->layanan->nama_layanan ?? 'Paket Servis Bengkel';
    $namaPemilik    = $booking->user->name ?? Auth::user()->name ?? 'Pelanggan';
    $hargaFormatted = 'Rp ' . number_format($estimasiHarga, 0, ',', '.');

    $waText = urlencode(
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

<div class="max-w-4xl mx-auto space-y-6">

    {{-- Top Bar Navigasi --}}
    <div class="flex flex-wrap items-center justify-between gap-3 no-print">
        <a href="{{ route('customer.dashboard') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-300 hover:border-slate-900 hover:bg-slate-900 hover:text-white text-xs font-extrabold uppercase tracking-wider text-slate-800 shadow-sm hud-btn transition-all">
            <i data-lucide="chevron-left" class="w-4 h-4"></i>
            <span>Kembali ke Dashboard</span>
        </a>

        <div class="flex items-center gap-2 text-[11px] font-mono font-bold text-emerald-600">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
            <span>E-TICKET_READY // CASHIER_SYNCED</span>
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
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 font-mono text-[10px] font-black uppercase tracking-widest">
                            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                            OFFICIAL E-TICKET • {{ strtoupper($jenisBooking) }} PIT PASS
                        </span>
                        <span class="px-2.5 py-1 bg-white/10 text-slate-300 font-mono text-[10px] font-bold">
                            AUTO BARITO GARAGE
                        </span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-black italic uppercase tracking-tight leading-none">
                        JADWAL SERVIS <span class="text-cyan-400">TERDAFTAR</span>
                    </h1>

                    <p class="text-xs text-slate-300 max-w-lg leading-relaxed">
                        Simpan tiket elektronik ini ke galeri HP Anda. Saat tiba di bengkel, cukup tunjukkan <strong>QR Code</strong> di samping kepada Kasir untuk <em>fast check-in</em> tanpa membuka website.
                    </p>
                </div>

                <div class="px-5 py-4 bg-slate-950/90 border-2 border-cyan-400 text-center shrink-0 shadow-lg shadow-cyan-500/15">
                    <span class="block font-mono text-[9px] font-bold uppercase tracking-widest text-slate-400">
                        QUEUE NUMBER
                    </span>
                    <span class="block font-mono text-3xl sm:text-4xl font-black text-cyan-400 tracking-wider mt-0.5">
                        {{ $nomorAntrean }}
                    </span>
                    <span class="block font-mono text-[9px] font-bold text-emerald-400 mt-1">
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
                        <span class="font-mono text-[9px] font-bold uppercase tracking-wider text-slate-400 block">
                            UNIT KENDARAAN
                        </span>
                        <p class="font-mono text-sm font-black text-blue-600 mt-1">
                            {{ $platNomor }}
                        </p>
                        <p class="text-sm font-extrabold text-slate-900 leading-snug mt-0.5">
                            {{ $namaKendaraan }}
                        </p>
                        <span class="text-[11px] text-slate-500 block mt-0.5">
                            Pemilik: {{ $namaPemilik }}
                        </span>
                    </div>

                    <div class="p-4 bg-slate-50 border border-slate-200">
                        <span class="font-mono text-[9px] font-bold uppercase tracking-wider text-slate-400 block">
                            JADWAL KEDATANGAN
                        </span>
                        <p class="text-sm font-extrabold text-slate-900 mt-1">
                            {{ $tanggalFormatted }}
                        </p>
                        <p class="font-mono text-sm font-black text-cyan-700 mt-0.5">
                            Pukul {{ $jamBooking }} WIB
                        </p>
                        <span class="text-[10px] text-slate-500 block mt-0.5">
                            Jam Operasional: 08.00 – 17.00 WIB
                        </span>
                    </div>
                </div>

                <div class="p-4 bg-amber-50/70 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <span class="font-mono text-[9px] font-bold uppercase tracking-wider text-amber-800 block">
                            PAKET LAYANAN DIPILIH
                        </span>
                        <p class="text-sm font-black text-slate-900 mt-0.5">
                            {{ $namaLayanan }}
                        </p>
                    </div>
                    <div class="sm:text-right shrink-0">
                        <span class="font-mono text-[9px] font-bold uppercase text-amber-800 block">
                            ESTIMASI JASA MULAI DARI
                        </span>
                        <span class="font-mono text-base font-black text-slate-900">
                            {{ $hargaFormatted }}
                        </span>
                    </div>
                </div>

                <div class="p-4 bg-slate-900 text-slate-200 border-l-4 border-cyan-400">
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-mono text-[9px] font-bold uppercase tracking-widest text-cyan-400">
                            CATATAN KELUHAN / SPK MEKANIK
                        </span>
                        <span class="font-mono text-[9px] text-slate-400">AUTO_SPK</span>
                    </div>
                    <p class="text-xs leading-relaxed text-slate-200">
                        {{ $keluhanSpk ?: 'Perawatan berkala standar bengkel sesuai paket layanan.' }}
                    </p>
                </div>

                <div class="pt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                    <span><strong class="text-slate-800">AUTO BARITO GARAGE</strong> • Jl. Imogiri Timur KM 7.5, Bantul</span>
                    <span class="font-mono font-bold text-slate-700">WA: 0821-1074-4982</span>
                </div>
            </div>

            {{-- KOLOM KANAN: QR CODE UNIK KASIR --}}
            <div class="lg:col-span-5 p-6 sm:p-8 bg-slate-50 flex flex-col items-center justify-between text-center space-y-4">
                <div class="space-y-1">
                    <span class="px-2.5 py-0.5 bg-slate-900 text-cyan-400 font-mono text-[9px] font-black uppercase tracking-widest">
                        SCAN AT CASHIER DESK
                    </span>
                    <h2 class="text-xs font-black uppercase tracking-wider text-slate-800 pt-1">
                        QR CODE VALIDASI CHECK-IN
                    </h2>
                </div>

                <div class="p-4 bg-white border-2 border-slate-900 shadow-md">
                    <div id="qrcodeBox" class="w-[176px] h-[176px] flex items-center justify-center"></div>
                </div>

                <div class="w-full p-3 bg-white border border-slate-300">
                    <span class="block font-mono text-[9px] font-bold uppercase tracking-widest text-slate-400">
                        UNIQUE BOOKING ID
                    </span>
                    <span class="block font-mono text-lg sm:text-xl font-black tracking-widest text-slate-900 mt-0.5 select-all">
                        {{ $kodeBooking }}
                    </span>
                </div>

                <p class="text-[11px] text-slate-500 leading-snug">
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
                    class="inline-flex items-center justify-center gap-2.5 px-6 py-3.5 bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-slate-900 hover:to-slate-900 text-white text-xs font-black uppercase tracking-wider shadow-lg shadow-blue-600/20 hud-btn transition-all cursor-pointer">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span id="btnDownloadText">Download E-Ticket (Simpan ke Galeri)</span>
            </button>

            <button type="button"
                    onclick="window.print()"
                    class="inline-flex items-center justify-center gap-2 px-5 py-3.5 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-900 text-xs font-black uppercase tracking-wider hud-btn transition-all cursor-pointer">
                <i data-lucide="printer" class="w-4 h-4"></i>
                <span>Cetak / PDF</span>
            </button>
        </div>

        <a href="https://wa.me/6282110744982?s=t{{ $waText }}"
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
    const TICKET_DATA = {
        kodeBooking:      @json($kodeBooking),
        nomorAntrean:     @json($nomorAntrean),
        jenisBooking:     @json(strtoupper($jenisBooking)),
        statusBooking:    @json($statusBooking),
        platNomor:        @json($platNomor),
        namaKendaraan:    @json($namaKendaraan),
        namaPemilik:      @json($namaPemilik),
        tanggalFormatted: @json($tanggalFormatted),
        jamBooking:       @json($jamBooking . ' WIB'),
        namaLayanan:      @json($namaLayanan),
        hargaFormatted:   @json($hargaFormatted),
        keluhanSpk:       @json($keluhanSpk ?: 'Perawatan berkala standar bengkel sesuai paket layanan.')
    };

    document.addEventListener('DOMContentLoaded', function () {
        const qrContainer = document.getElementById('qrcodeBox');
        if (qrContainer && typeof QRCode !== 'undefined') {
            qrContainer.innerHTML = '';
            new QRCode(qrContainer, {
                text: TICKET_DATA.kodeBooking,
                width: 172,
                height: 172,
                colorDark: '#0f172a',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.H
            });
        }
    });

    function drawWrappedLines(ctx, text, x, y, maxWidth, lineHeight, maxLines) {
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

    function downloadETicketPng() {
        const btn     = document.getElementById('btnDownloadTicket');
        const btnText = document.getElementById('btnDownloadText');

        btn.disabled = true;
        btnText.textContent = 'MENYIMPAN E-TICKET...';

        try {
            const canvas = document.createElement('canvas');
            canvas.width  = 1280;
            canvas.height = 760;
            const ctx = canvas.getContext('2d');

            // 1. Background Dasar Putih
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            // 2. Hologram Strip Atas & Bawah
            const holoGrad = ctx.createLinearGradient(0, 0, canvas.width, 0);
            holoGrad.addColorStop(0, '#06b6d4');
            holoGrad.addColorStop(0.35, '#3b82f6');
            holoGrad.addColorStop(0.7, '#f59e0b');
            holoGrad.addColorStop(1, '#10b981');
            ctx.fillStyle = holoGrad;
            ctx.fillRect(0, 0, canvas.width, 14);
            ctx.fillRect(0, canvas.height - 14, canvas.width, 14);

            // 3. Header Dark Carbon
            ctx.fillStyle = '#070b14';
            ctx.fillRect(0, 14, canvas.width, 210);

            // Grid halus header
            ctx.strokeStyle = 'rgba(255,255,255,0.04)';
            ctx.lineWidth = 1;
            for (let gx = 0; gx < canvas.width; gx += 28) {
                ctx.beginPath(); ctx.moveTo(gx, 14); ctx.lineTo(gx, 224); ctx.stroke();
            }
            for (let gy = 14; gy < 224; gy += 28) {
                ctx.beginPath(); ctx.moveTo(0, gy); ctx.lineTo(canvas.width, gy); ctx.stroke();
            }

            // Badge Header
            ctx.fillStyle = 'rgba(16, 185, 129, 0.18)';
            ctx.fillRect(48, 42, 410, 32);
            ctx.strokeStyle = 'rgba(52, 211, 153, 0.5)';
            ctx.strokeRect(48, 42, 410, 32);
            ctx.fillStyle = '#6ee7b7';
            ctx.font = 'bold 14px monospace';
            ctx.fillText(`OFFICIAL E-TICKET • ${TICKET_DATA.jenisBooking} PIT PASS`, 64, 63);

            // Judul Utama (Posisi X Dinamis Anti-Tumpuk)
            ctx.font = 'italic 900 40px sans-serif';
            const titlePart1 = 'JADWAL SERVIS ';
            ctx.fillStyle = '#ffffff';
            ctx.fillText(titlePart1, 48, 125);

            const titlePart1Width = ctx.measureText(titlePart1).width;
            ctx.fillStyle = '#22d3ee';
            ctx.fillText('TERDAFTAR', 48 + titlePart1Width, 125);

            // Subjudul
            ctx.fillStyle = '#cbd5e1';
            ctx.font = '16px sans-serif';
            ctx.fillText('Auto Barito Garage • Tunjukkan QR Code di kanan kepada Kasir saat tiba di bengkel.', 48, 162);
            ctx.fillStyle = '#94a3b8';
            ctx.font = '14px sans-serif';
            ctx.fillText('Jl. Imogiri Timur KM 7.5, Banguntapan, Bantul • WhatsApp Kasir: 0821-1074-4982', 48, 190);

            // Kotak Queue Number Kanan Atas
            ctx.fillStyle = '#020617';
            ctx.fillRect(1010, 42, 220, 152);
            ctx.strokeStyle = '#22d3ee';
            ctx.lineWidth = 3;
            ctx.strokeRect(1010, 42, 220, 152);

            ctx.fillStyle = '#94a3b8';
            ctx.font = 'bold 13px monospace';
            ctx.textAlign = 'center';
            ctx.fillText('QUEUE NUMBER', 1120, 72);

            ctx.fillStyle = '#22d3ee';
            ctx.font = '900 48px monospace';
            ctx.fillText(TICKET_DATA.nomorAntrean, 1120, 132);

            ctx.fillStyle = '#34d399';
            ctx.font = 'bold 13px monospace';
            ctx.fillText(`STATUS: ${TICKET_DATA.statusBooking}`, 1120, 172);
            ctx.textAlign = 'left';

            // 4. Area Konten Kiri & Stub Kanan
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

            // Kotak 1: Unit Kendaraan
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
            ctx.fillText(TICKET_DATA.platNomor, 68, 312);

            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 18px sans-serif';
            drawWrappedLines(ctx, TICKET_DATA.namaKendaraan, 68, 342, 325, 24, 2);

            ctx.fillStyle = '#64748b';
            ctx.font = '14px sans-serif';
            ctx.fillText(`Pemilik: ${TICKET_DATA.namaPemilik}`, 68, 392);

            // Kotak 2: Jadwal Kedatangan
            ctx.fillStyle = '#f8fafc';
            ctx.fillRect(435, 254, 365, 155);
            ctx.strokeStyle = '#e2e8f0';
            ctx.strokeRect(435, 254, 365, 155);

            ctx.fillStyle = '#94a3b8';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('JADWAL KEDATANGAN', 455, 282);

            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 19px sans-serif';
            ctx.fillText(TICKET_DATA.tanggalFormatted, 455, 314);

            ctx.fillStyle = '#0e7490';
            ctx.font = '900 22px monospace';
            ctx.fillText(`Pukul ${TICKET_DATA.jamBooking}`, 455, 348);

            ctx.fillStyle = '#64748b';
            ctx.font = '14px sans-serif';
            ctx.fillText('Operasional Bengkel: 08.00 – 17.00 WIB', 455, 392);

            // Kotak 3: Paket Layanan & Estimasi Harga
            ctx.fillStyle = '#fffbeb';
            ctx.fillRect(48, 430, 752, 112);
            ctx.strokeStyle = '#fde68a';
            ctx.strokeRect(48, 430, 752, 112);

            ctx.fillStyle = '#92400e';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('PAKET LAYANAN DIPILIH', 68, 458);

            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 19px sans-serif';
            drawWrappedLines(ctx, TICKET_DATA.namaLayanan, 68, 488, 460, 24, 2);

            ctx.textAlign = 'right';
            ctx.fillStyle = '#92400e';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('ESTIMASI JASA MULAI DARI', 780, 458);

            ctx.fillStyle = '#0f172a';
            ctx.font = '900 24px monospace';
            ctx.fillText(TICKET_DATA.hargaFormatted, 780, 492);
            ctx.textAlign = 'left';

            // Kotak 4: Catatan SPK Mekanik
            ctx.fillStyle = '#0f172a';
            ctx.fillRect(48, 562, 752, 130);
            ctx.fillStyle = '#22d3ee';
            ctx.fillRect(48, 562, 8, 130);

            ctx.fillStyle = '#22d3ee';
            ctx.font = 'bold 12px monospace';
            ctx.fillText('CATATAN KELUHAN / SPK MEKANIK (AUTO_SPK)', 74, 590);

            ctx.fillStyle = '#e2e8f0';
            ctx.font = '15px sans-serif';
            drawWrappedLines(ctx, TICKET_DATA.keluhanSpk, 74, 620, 705, 22, 3);

            // 5. Kolom Kanan: QR Code Unik + Unique Booking ID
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

            const qrCanvas = document.querySelector('#qrcodeBox canvas');
            const qrImg    = document.querySelector('#qrcodeBox img');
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
            ctx.fillText(TICKET_DATA.kodeBooking, 1057, 668);

            ctx.fillStyle = '#64748b';
            ctx.font = '13px sans-serif';
            ctx.fillText(`Unik untuk unit ${TICKET_DATA.platNomor}`, 1057, 718);
            ctx.textAlign = 'left';

            // 6. Unduh Gambar PNG
            const triggerDownload = (url) => {
                const link = document.createElement('a');
                link.download = `E-Ticket-${TICKET_DATA.kodeBooking}.png`;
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
            console.error('Error render E-Ticket:', err);
            btnText.textContent = 'DOWNLOAD E-TICKET (SIMPAN KE GALERI)';
            btn.disabled = false;
            window.print();
        }
    }
</script>
@endpush
