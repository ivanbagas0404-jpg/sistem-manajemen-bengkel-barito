<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan & Audit — Auto Barito Garage</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 p-6 sm:p-10 font-sans">
    <div class="max-w-5xl mx-auto bg-white p-8 rounded-2xl shadow-sm border border-slate-200">
        <div class="no-print mb-6 flex justify-between items-center pb-4 border-b border-slate-200">
            <span class="text-xs font-mono text-slate-500">Pratinjau Laporan Eksekutif Siap Cetak / Save PDF</span>
            <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-slate-900 text-amber-300 text-xs font-extrabold cursor-pointer">
                🖨 Cetak / Simpan sebagai PDF
            </button>
        </div>

        {{-- Kop Surat Resmi --}}
        <div class="flex items-center justify-between border-b-2 border-slate-900 pb-5 mb-6">
            <div>
                <h1 class="text-2xl font-black tracking-tight uppercase">Auto Barito Garage</h1>
                <p class="text-xs text-slate-600 mt-0.5">Jl. Imogiri Timur, Nglebeng, Tamanan, Banguntapan, Bantul, DIY</p>
            </div>
            <div class="text-right">
                <div class="text-xs font-mono font-bold uppercase text-amber-700">LAPORAN KEUANGAN & AUDIT</div>
                <div class="text-sm font-black mt-0.5">{{ $periodLabel }}</div>
                <div class="text-[11px] font-mono text-slate-500">Dicetak: {{ now('Asia/Jakarta')->format('d M Y H:i') }} WIB</div>
            </div>
        </div>

        {{-- Ringkasan Angka --}}
        <div class="grid grid-cols-4 gap-4 mb-6 text-xs">
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-slate-500 font-bold">Total Omzet Sah</div>
                <div class="text-lg font-black mt-1">Rp {{ number_format($grossRevenue, 0, ',', '.') }}</div>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-slate-500 font-bold">Tunai (Cash)</div>
                <div class="text-lg font-black mt-1">Rp {{ number_format($cashRevenue, 0, ',', '.') }}</div>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-slate-500 font-bold">Non-Tunai (QRIS/Trf)</div>
                <div class="text-lg font-black mt-1">Rp {{ number_format($qrisRevenue + $transferRevenue, 0, ',', '.') }}</div>
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-slate-500 font-bold">Total Invoice Lunas</div>
                <div class="text-lg font-black mt-1">{{ $totalPaidCount }} Transaksi</div>
            </div>
        </div>

        {{-- Tabel Rincian Transaksi Lunas --}}
        <h2 class="text-sm font-black uppercase tracking-wider mb-3">Rincian Transaksi Sah Periode Ini</h2>
        <table class="w-full text-left border-collapse text-xs mb-8">
            <thead>
                <tr class="bg-slate-900 text-white text-[10px] font-mono uppercase">
                    <th class="py-2.5 px-3">Invoice</th>
                    <th class="py-2.5 px-3">Waktu</th>
                    <th class="py-2.5 px-3">Pelanggan & Unit</th>
                    <th class="py-2.5 px-3">Metode</th>
                    <th class="py-2.5 px-3 text-right">Total (Rp)</th>
                    <th class="py-2.5 px-3 text-center">Audit</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($paidTransactions as $trx)
                    <tr>
                        <td class="py-2 px-3 font-mono font-bold">{{ $trx->invoice_number }}</td>
                        <td class="py-2 px-3 font-mono">{{ optional($trx->created_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                        <td class="py-2 px-3">{{ $trx->booking->user->name ?? 'Pelanggan' }} ({{ $trx->booking->vehicle->plate_number ?? '-' }})</td>
                        <td class="py-2 px-3 font-mono uppercase">{{ $trx->payment_method ?? 'CASH' }}</td>
                        <td class="py-2 px-3 text-right font-mono font-bold">Rp {{ number_format($trx->effective_total, 0, ',', '.') }}</td>
                        <td class="py-2 px-3 text-center font-mono">{{ ($trx->is_locked ?? true) ? 'LOCKED' : 'UNLOCKED' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-6 text-center text-slate-500">Tidak ada transaksi lunas pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
