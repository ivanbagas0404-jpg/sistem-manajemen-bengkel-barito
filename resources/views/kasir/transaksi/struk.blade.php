@extends('layouts.app')
@section('title', 'Struk Nota Pembayaran - ' . $booking->booking_code)

@section('content')
@php
    $approvedItems = $booking->approvedItems ?? collect();
    $rejectedParts = ($booking->items ?? collect())->where('approval_status', 'rejected');

    $subtotal   = (int) ($booking->subtotal_services ?: $approvedItems->sum('agreed_price'));
    $taxAmount  = (int) ($booking->tax_amount ?? 0);
    $grandTotal = ($totalAmount ?? 0) > 0 ? (int) $totalAmount : ($subtotal + $taxAmount);

    $txObj     = $booking->transaksi;
    $invoiceNo = $txObj->invoice_number ?? ('INV-' . date('Ymd') . '-' . str_pad((string) $booking->id, 4, '0', STR_PAD_LEFT));
    $paidAt    = optional($txObj->paid_at ?? $booking->updated_at)->timezone('Asia/Jakarta')->format('d M Y, H:i');

    $kasirUser = \Illuminate\Support\Facades\Auth::guard('kasir')->user()
        ?? \Illuminate\Support\Facades\Auth::guard('superadmin')->user()
        ?? \Illuminate\Support\Facades\Auth::user();
    $kasirName = $kasirUser->name ?? 'Kasir Utama Barito';

    $kendaraanObj = $booking->vehicle ?? $booking->kendaraan;
    $plateNumber  = strtoupper($kendaraanObj->plate_number ?? '-');
    $vehicleName  = $kendaraanObj->vehicle_name ?? 'Kendaraan Umum';
    $vehicleType  = strtoupper((string) ($kendaraanObj->vehicle_type ?? 'R4'));
    $customerName = $booking->user->name ?? 'Pelanggan Walk-In';

    $normalizedMethod = strtolower(trim((string) ($paymentMethod ?? $txObj->payment_method ?? 'cash')));
    $paymentMethodLabel = match($normalizedMethod) {
        'qris_bri'  => 'QRIS BRI DIGITAL',
        'shopeepay' => 'SHOPEEPAY QRIS',
        'qris'      => 'QRIS DIGITAL',
        'transfer'  => 'TRANSFER BANK',
        default     => 'TUNAI (CASH)',
    };
    $isDigitalPay = in_array($normalizedMethod, ['qris', 'qris_bri', 'shopeepay', 'transfer'], true);

    $finalReceived = (int) ($amountReceived ?? ($isDigitalPay ? $grandTotal : $grandTotal));
    $finalChange   = (int) ($changeAmount ?? max(0, $finalReceived - $grandTotal));

    // QR Verifikasi Keaslian Invoice & Klaim Garansi
    $qrPayload = "AUTO BARITO GARAGE | {$invoiceNo} | TIKET: {$booking->booking_code} | PLAT: {$plateNumber} | TOTAL: Rp " . number_format($grandTotal, 0, ',', '.') . " | LUNAS";
    $qrVerifyUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=140x140&margin=4&data=' . urlencode($qrPayload);

    // Format nomor WhatsApp pelanggan
    $customerPhone = $booking->user->phone_number ?? $booking->user->phone ?? '';
    $rawPhone = preg_replace('/[^0-9]/', '', $customerPhone);
    if (str_starts_with($rawPhone, '0')) {
        $rawPhone = '62' . substr($rawPhone, 1);
    }

    $waItemLines = $approvedItems->map(function ($it) {
        $n = $it->item_name ?? 'Layanan Bengkel';
        $p = number_format((int) ($it->agreed_price ?? 0), 0, ',', '.');
        return "• {$n}: Rp {$p}";
    })->join("\n");

    $waReceiptMsg = "*NOTA PEMBAYARAN RESMI - AUTO BARITO GARAGE*\n"
        . "No. Invoice: *{$invoiceNo}*\n"
        . "Kode Tiket: *{$booking->booking_code}*\n"
        . "Waktu Lunas: {$paidAt} WIB\n"
        . "Kendaraan: *{$vehicleName} ({$plateNumber})*\n"
        . "Pelanggan: {$customerName}\n\n"
        . "*Rincian Pengerjaan & Sparepart:*\n"
        . ($waItemLines !== '' ? $waItemLines : "• Layanan Bengkel: Rp " . number_format($subtotal, 0, ',', '.')) . "\n"
        . ($taxAmount > 0 ? "PPN (11%): Rp " . number_format($taxAmount, 0, ',', '.') . "\n" : "")
        . "*Grand Total: Rp " . number_format($grandTotal, 0, ',', '.') . "*\n"
        . "Metode Bayar: *{$paymentMethodLabel} (LUNAS)*\n\n"
        . "Simpan pesan ini sebagai bukti pembayaran sah & klaim garansi pengerjaan bengkel. Terima kasih!";

    $waText = urlencode($waReceiptMsg);
@endphp

<style>
    .receipt-serrated {
        background-image: linear-gradient(135deg, #ffffff 50%, transparent 50%),
                          linear-gradient(225deg, #ffffff 50%, transparent 50%);
        background-position: top left, top left;
        background-size: 16px 16px;
        background-repeat: repeat-x;
    }

    @media print {
        @page {
            size: auto;
            margin: 0mm;
        }
        html, body {
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body * {
            visibility: hidden;
        }
        #printableReceipt, #printableReceipt * {
            visibility: visible;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        #printableReceipt {
            position: absolute;
            left: 50%;
            top: 6mm;
            transform: translateX(-50%);
            width: var(--print-width, 400px) !important;
            max-width: var(--print-width, 400px) !important;
            margin: 0 !important;
            box-shadow: none !important;
            border: 1.5px solid #cbd5e1 !important;
            border-radius: 16px !important;
        }
        .no-print {
            display: none !important;
        }
    }
</style>

<div class="max-w-3xl mx-auto space-y-5 pb-14" style="--print-width: 400px;" id="receiptPageWrapper">

    @if(session('success'))
        <div class="no-print bg-emerald-50 border border-emerald-200 text-emerald-800 px-5 py-4 rounded-2xl flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-black">✓</span>
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-wider text-emerald-700">Pembayaran Terverifikasi Lunas</p>
                    <p class="text-sm font-bold">{{ session('success') }}</p>
                </div>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold text-sm cursor-pointer">✕</button>
        </div>
    @endif

    <!-- TOOLBAR AKSI ATAS -->
    <div class="no-print bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('kasir.pembayaran') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-extrabold uppercase tracking-wider transition-all">
            ← Terminal POS
        </a>

        <!-- Switcher Mode Ukuran Struk -->
        <div class="flex items-center gap-1.5 bg-slate-100 p-1 rounded-xl border border-slate-200">
            <button type="button" id="btnModeStandard" onclick="setReceiptSize('standard')" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-extrabold transition-all cursor-pointer">
                Nota A5 / PDF
            </button>
            <button type="button" id="btnModeThermal" onclick="setReceiptSize('thermal')" class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 text-[11px] font-bold transition-all cursor-pointer">
                Thermal 80mm
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(!empty($rawPhone))
                <a href="https://wa.me/{{ $rawPhone }}?text={{ $waText }}" target="_blank" class="px-3.5 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-extrabold transition-all flex items-center gap-1.5">
                    <span>📲</span> Kirim WA
                </a>
            @endif

            <button type="button" onclick="downloadDigitalReceipt()" class="px-3.5 py-2.5 rounded-xl bg-cyan-50 hover:bg-cyan-100 text-cyan-800 border border-cyan-200 text-xs font-extrabold transition-all cursor-pointer">
                ↓ Unduh Nota
            </button>

            <button type="button" onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black uppercase tracking-wider shadow-md shadow-emerald-600/20 transition-all cursor-pointer flex items-center gap-2 active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                Cetak Struk
            </button>
        </div>
    </div>

    <!-- LEMBAR STRUK NOTA PEMBAYARAN -->
    <div id="printableReceipt" class="bg-white rounded-3xl border border-slate-200 shadow-xl overflow-hidden max-w-[420px] mx-auto transition-all duration-200 relative">

        <!-- Watermark Stempel LUNAS -->
        <div class="pointer-events-none select-none absolute right-5 top-48 -rotate-12 border-2 border-emerald-500/25 text-emerald-600/20 font-black text-2xl px-3 py-1 rounded-lg tracking-widest uppercase">
            LUNAS • PAID
        </div>

        <!-- HEADER BENGKEL -->
        <div class="p-6 bg-[#0A0F1C] text-white text-center border-b-4 border-emerald-500 relative">
            <div class="w-12 h-12 rounded-2xl bg-white/10 border border-white/15 flex items-center justify-center mx-auto mb-2.5 p-1.5">
                <img src="{{ asset('images/Logo Bengkel.png') }}" alt="Logo Auto Barito Garage" class="w-full h-full object-contain">
            </div>
            <span class="inline-block px-3 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 text-[9px] font-black uppercase tracking-widest mb-1.5">
                NOTA PEMBAYARAN RESMI • LUNAS
            </span>
            <h1 class="text-lg font-black tracking-wider uppercase text-white">AUTO BARITO GARAGE</h1>
            <p class="text-[11px] text-slate-300 mt-0.5">Spesialis Servis & Cuci Kendaraan Jepang & Diesel</p>
            <p class="text-[10px] text-slate-400">Jl. Imogiri Timur, Banguntapan, Bantul, DIY • Telp: 0821-1074-4982</p>
        </div>

        <!-- BADGE IDENTITAS UNIT -->
        <div class="px-6 pt-5 pb-4 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between gap-3">
            <div>
                <span class="text-[9px] font-extrabold text-slate-400 uppercase tracking-widest block">Kendaraan & Pemilik</span>
                <p class="text-xs font-extrabold text-slate-800 mt-0.5 leading-snug">
                    {{ $vehicleName }}
                    <span class="text-[10px] font-mono text-slate-500">({{ $vehicleType }})</span>
                </p>
                <p class="text-[11px] font-semibold text-slate-500">{{ $customerName }}</p>
            </div>
            <div class="text-right shrink-0">
                <span class="inline-block px-3 py-1 rounded-lg bg-slate-900 text-white font-mono text-xs font-black tracking-widest">
                    {{ $plateNumber }}
                </span>
                <span class="block mt-1 text-[10px] font-black uppercase text-emerald-700">
                    {{ $booking->booking_type ?? 'SERVIS' }}
                </span>
            </div>
        </div>

        <!-- BODY NOTA -->
        <div class="p-6 space-y-4 text-xs">
            <!-- Metadata Transaksi -->
            <div class="grid grid-cols-2 gap-y-1.5 pb-4 border-b border-dashed border-slate-300 text-[11px]">
                <span class="text-slate-400 font-semibold">No. Invoice</span>
                <span class="text-right font-mono font-extrabold text-slate-800">{{ $invoiceNo }}</span>

                <span class="text-slate-400 font-semibold">Kode Tiket</span>
                <span class="text-right font-mono font-bold text-slate-700">{{ $booking->booking_code }}</span>

                <span class="text-slate-400 font-semibold">Waktu Lunas</span>
                <span class="text-right font-semibold text-slate-700">{{ $paidAt }} WIB</span>

                <span class="text-slate-400 font-semibold">Kasir Bertugas</span>
                <span class="text-right font-bold text-slate-700">{{ $kasirName }}</span>
            </div>

            <!-- Rincian Layanan & Sparepart -->
            <div class="space-y-2.5 pb-4 border-b border-dashed border-slate-300">
                <div class="flex items-center justify-between text-[10px] font-black text-slate-400 uppercase tracking-widest">
                    <span>Rincian Pengerjaan</span>
                    <span>Biaya</span>
                </div>

                @forelse($approvedItems as $item)
                    @php
                        $badgeLabel = match($item->item_type ?? 'service') {
                            'wash'   => 'Cuci Pasti',
                            'part'   => 'Sparepart',
                            'repair' => 'Jasa SPK',
                            default  => 'Servis',
                        };
                        $cleanNote = trim(preg_replace('/^\[(DARURAT|OPSIONAL|SPK_AWAL|DIAGNOSA_AWAL|SPK_SCAN)\]\s*/', '', (string) ($item->mechanic_note ?? '')));
                    @endphp
                    <div class="flex items-start justify-between gap-3 py-1">
                        <div class="pr-2">
                            <p class="font-extrabold text-slate-800 leading-snug">
                                {{ $item->item_name }}
                                <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[9px] font-bold uppercase">{{ $badgeLabel }}</span>
                            </p>
                            @if($cleanNote !== '')
                                <p class="text-[10px] text-slate-400 mt-0.5">{{ $cleanNote }}</p>
                            @endif
                        </div>
                        <span class="font-mono font-extrabold text-slate-900 shrink-0">
                            Rp {{ number_format($item->agreed_price, 0, ',', '.') }}
                        </span>
                    </div>
                @empty
                    <div class="flex justify-between py-1">
                        <span class="font-bold text-slate-800">Layanan Bengkel</span>
                        <span class="font-mono font-bold text-slate-900">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                @endforelse

                @if($rejectedParts->isNotEmpty())
                    <div class="pt-2 px-2.5 py-2 rounded-lg bg-slate-50 border border-slate-200/70 text-[10px] text-slate-500">
                        <span class="font-bold text-slate-600">Tidak Diganti (Ditunda Pelanggan):</span>
                        {{ $rejectedParts->pluck('item_name')->join(', ') }} (Rp 0)
                    </div>
                @endif
            </div>

            <!-- Ringkasan Nominal -->
            <div class="space-y-1.5 pb-4 border-b border-dashed border-slate-300">
                <div class="flex justify-between text-slate-600 font-semibold">
                    <span>Subtotal</span>
                    <span class="font-mono">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>

                @if($taxAmount > 0)
                    <div class="flex justify-between text-slate-600 font-semibold">
                        <span>PPN (11%)</span>
                        <span class="font-mono">Rp {{ number_format($taxAmount, 0, ',', '.') }}</span>
                    </div>
                @endif

                <div class="flex justify-between items-center pt-2 mt-1 border-t border-slate-200">
                    <span class="text-xs font-black text-slate-900 uppercase tracking-wide">Grand Total</span>
                    <span class="font-mono text-xl font-black text-emerald-600">Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Kotak Pembayaran & Kembalian -->
            <div class="space-y-1.5 bg-slate-900 text-white p-4 rounded-2xl">
                <div class="flex justify-between items-center text-[11px]">
                    <span class="text-slate-400 font-semibold">Metode Pembayaran</span>
                    <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-black uppercase text-[10px]">
                        {{ $paymentMethodLabel }}
                    </span>
                </div>
                <div class="flex justify-between text-xs pt-1">
                    <span class="text-slate-300 font-medium">Uang Diterima</span>
                    <span class="font-mono font-bold text-white">Rp {{ number_format($finalReceived, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-xs pt-1.5 border-t border-slate-800">
                    <span class="text-emerald-400 font-extrabold">Kembalian</span>
                    <span class="font-mono font-black text-emerald-400">Rp {{ number_format($finalChange, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- QR Verifikasi Nota & Garansi Pengerjaan -->
            <div class="pt-3 flex items-center gap-3.5 p-3 rounded-2xl bg-slate-50 border border-slate-200/80">
                <img src="{{ $qrVerifyUrl }}" alt="QR Verifikasi Nota {{ $invoiceNo }}" class="w-16 h-16 rounded-lg border border-slate-200 bg-white p-1 shrink-0">
                <div class="space-y-1 text-left">
                    <span class="text-[9px] font-black uppercase tracking-widest text-emerald-700 block">QR VERIFIKASI & GARANSI BENGKEL</span>
                    <p class="text-[10px] font-semibold text-slate-600 leading-snug">
                        Garansi pengerjaan jasa <strong>7 hari / 500 km</strong> sejak tanggal nota diterbitkan dengan menunjukkan QR ini.
                    </p>
                    <span class="font-mono text-[9.5px] font-bold text-slate-400 block">{{ $invoiceNo }}</span>
                </div>
            </div>

            <!-- Footer -->
            <div class="text-center pt-1">
                <p class="text-[11px] font-extrabold text-slate-800">Terima kasih atas kepercayaan Anda!</p>
                <p class="text-[10px] text-slate-400 leading-relaxed">
                    Auto Barito Garage — Kepuasan & Keselamatan Berkendara Anda Prioritas Kami.
                </p>
            </div>
        </div>

        <!-- Gerigi Bawah Kertas Struk -->
        <div class="h-3 bg-slate-100 receipt-serrated"></div>
    </div>
</div>

<script>
    const RECEIPT_FILENAME = @json('Nota-' . $invoiceNo . '.html');

    function setReceiptSize(mode) {
        const card = document.getElementById('printableReceipt');
        const wrapper = document.getElementById('receiptPageWrapper');
        const btnStd = document.getElementById('btnModeStandard');
        const btnThm = document.getElementById('btnModeThermal');

        if (mode === 'thermal') {
            card.style.maxWidth = '310px';
            wrapper.style.setProperty('--print-width', '300px');
            btnThm.className = 'px-3 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-extrabold transition-all cursor-pointer';
            btnStd.className = 'px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 text-[11px] font-bold transition-all cursor-pointer';
        } else {
            card.style.maxWidth = '420px';
            wrapper.style.setProperty('--print-width', '400px');
            btnStd.className = 'px-3 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-extrabold transition-all cursor-pointer';
            btnThm.className = 'px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 text-[11px] font-bold transition-all cursor-pointer';
        }
    }

    function downloadDigitalReceipt() {
        const receiptNode = document.getElementById('printableReceipt');
        if (!receiptNode) return;

        const docHtml = `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>${RECEIPT_FILENAME}</title>
    <script src="https://cdn.tailwindcss.com"><\/script>
</head>
<body class="bg-slate-100 p-6 flex justify-center font-sans">
    ${receiptNode.outerHTML}
</body>
</html>`;

        const blob = new Blob([docHtml], { type: 'text/html;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = RECEIPT_FILENAME;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1500);
    }

    window.addEventListener('DOMContentLoaded', () => {
        if (window.location.search.includes('auto_print=1')) {
            setTimeout(() => window.print(), 450);
        }
    });
</script>
@endsection
