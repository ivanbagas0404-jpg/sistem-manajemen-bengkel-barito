<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak SPK Mekanik - {{ $booking->booking_code ?? ('SPK-' . str_pad((string) $booking->id, 4, '0', STR_PAD_LEFT)) }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            @page { size: A4 portrait; margin: 1cm; }
            body { background-color: white !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .print-border-black { border-color: #000 !important; }
            .print-text-black { color: #000 !important; }
            .print-bg-gray { background-color: #f3f4f6 !important; }
        }
    </style>
</head>
<body class="bg-slate-200 p-4 md:p-8 flex justify-center font-sans text-slate-800">

@php
    $tpl           = \App\Http\Controllers\SuperAdmin\MonitoringController::getSpkTemplate();
    $kodeSpk       = $booking->booking_code ?? ('SPK-' . str_pad((string) $booking->id, 4, '0', STR_PAD_LEFT));
    $catatanTeknis = $booking->mechanic_notes ?? $booking->notes ?? $booking->catatan_mekanik ?? null;
    $isSuperAdmin  = request()->routeIs('superadmin.*') || request('from') === 'superadmin';
    $autoDownload  = ($isAutoDownload ?? false) || request()->boolean('auto_download');
    $kendaraanObj  = $booking->vehicle ?? $booking->kendaraan;
    $kasirOperator = \Illuminate\Support\Facades\Auth::guard('kasir')->user()
        ?? \Illuminate\Support\Facades\Auth::guard('superadmin')->user()
        ?? \Illuminate\Support\Facades\Auth::user();
    $qrSpkUrl      = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&margin=4&data=' . urlencode($kodeSpk);
@endphp

<!-- KERTAS A4 -->
<div class="bg-white w-full max-w-[21cm] min-h-[29.7cm] shadow-xl p-8 md:p-10 relative print:shadow-none print:p-0 border border-slate-300 print:border-none flex flex-col justify-between">

    <div>
        <!-- TOMBOL AKSI -->
        <div class="no-print flex flex-wrap items-center justify-between gap-2.5 mb-5 pb-3 border-b border-slate-200">
            <div>
                @if ($autoDownload)
                    <span id="autoDownloadBanner" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-extrabold">
                        ✓ File SPK Otomatis Diunduh (SPK-{{ $kodeSpk }}.html)
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($isSuperAdmin)
                    <a href="{{ route('superadmin.monitoring') }}" class="bg-slate-900 hover:bg-slate-800 text-amber-300 px-4 py-2 rounded-lg font-bold text-xs transition-colors tracking-widest uppercase">
                        ← Kembali ke Monitoring
                    </a>
                @else
                    <a href="{{ url('/kasir/antrean') }}" class="bg-slate-200 hover:bg-slate-300 text-slate-700 px-4 py-2 rounded-lg font-bold text-xs transition-colors tracking-widest uppercase">
                        Ke Papan Kanban
                    </a>
                @endif

                <button type="button" onclick="downloadSpkFile()" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-lg font-black text-xs transition-colors tracking-widest uppercase cursor-pointer">
                    ↓ UNDUH FILE SPK
                </button>

                <button type="button" onclick="window.print()" class="bg-cyan-600 hover:bg-cyan-700 text-white px-5 py-2 rounded-lg font-black text-xs transition-colors tracking-widest uppercase flex items-center gap-2 shadow-md cursor-pointer">
                    CETAK KERTAS
                </button>
            </div>
        </div>

        <!-- KOP SURAT + QR SMART SCANNER -->
        <div class="flex justify-between items-start border-b-2 border-black pb-4 mb-5 gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('images/Logo Bengkel.png') }}" alt="Logo Bengkel" class="w-14 h-14 object-contain">
                <div>
                    <h1 class="text-2xl font-black uppercase tracking-tighter print-text-black">{{ $tpl['nama_bengkel'] }}</h1>
                    <p class="text-[10px] font-bold text-slate-600 print-text-black mt-0.5">{{ $tpl['alamat_bengkel'] }}</p>
                    @if (!empty($tpl['subjudul_kop']))
                        <p class="text-[9.5px] font-semibold text-slate-500 print-text-black">{{ $tpl['subjudul_kop'] }}</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="text-right">
                    <h2 class="text-base font-black bg-slate-900 text-white px-3 py-1 uppercase tracking-widest print-bg-gray print-text-black border-2 border-transparent print-border-black">
                        {{ $tpl['judul_dokumen'] }}
                    </h2>
                    <p class="text-[11px] font-black font-mono mt-1.5 print-text-black">ID: {{ $kodeSpk }}</p>
                    <p class="text-[10px] font-bold mt-0.5 print-text-black">{{ \Carbon\Carbon::now('Asia/Jakarta')->format('d M Y - H:i') }} WIB</p>
                </div>

                <!-- QR Code Auto-Detect untuk Kamera Kasir POS -->
                <div class="border-2 border-black p-1 bg-white text-center shrink-0">
                    <img src="{{ $qrSpkUrl }}" alt="QR {{ $kodeSpk }}" class="w-16 h-16 block">
                    <span class="text-[7px] font-mono font-black uppercase tracking-tighter block mt-0.5 text-black">SCAN POS</span>
                </div>
            </div>
        </div>

        <!-- DATA KENDARAAN & PELANGGAN -->
        <div class="grid grid-cols-2 gap-4 mb-5">
            <div class="border border-slate-400 print-border-black rounded-lg p-3">
                <p class="text-[9px] font-black uppercase tracking-widest text-slate-500 print-text-black mb-1">NOPOL & KENDARAAN</p>
                <p class="text-2xl font-black font-mono tracking-widest text-black">{{ $kendaraanObj->plate_number ?? '-' }}</p>
                <p class="text-sm font-bold text-black mt-0.5">
                    {{ $kendaraanObj->vehicle_name ?? '-' }}
                    <span class="text-[10px] font-mono uppercase px-1.5 py-0.5 border border-slate-400 print-border-black rounded ml-1">
                        {{ strtoupper((string) ($kendaraanObj->vehicle_type ?? 'R4')) }}
                    </span>
                </p>
            </div>
            <div class="border border-slate-400 print-border-black rounded-lg p-3">
                <p class="text-[9px] font-black uppercase tracking-widest text-slate-500 print-text-black mb-1">PELANGGAN & LAYANAN</p>
                <p class="text-sm font-black text-black">{{ $booking->user->name ?? 'Walk-in' }}</p>
                <p class="text-[11px] font-mono text-slate-700 print-text-black">{{ $booking->user->phone_number ?? $booking->user->phone ?? '-' }}</p>
                <p class="text-xs font-bold text-slate-700 mt-1.5 bg-slate-100 print-bg-gray inline-block px-2 py-0.5 rounded border border-slate-300 print-border-black">
                    {{ $booking->booking_type ?? 'Servis Umum' }}
                </p>
            </div>
        </div>

        <!-- KELUHAN AWAL KASIR -->
        <div class="border-l-4 border-black pl-3 py-1.5 bg-slate-50 print-bg-gray mb-5">
            <p class="text-[10px] font-black uppercase tracking-widest mb-1 print-text-black">Keluhan Awal / Catatan Kasir:</p>
            <p class="text-sm font-semibold italic text-black">"{{ $booking->complaint ?? '-' }}"</p>
            @if ($catatanTeknis)
                <p class="text-[11px] font-bold text-slate-800 print-text-black mt-1.5 pt-1.5 border-t border-slate-300 print-border-black">
                    Catatan Teknis: {{ $catatanTeknis }}
                </p>
            @endif
        </div>

        <!-- BAGIAN 1: CHECKLIST PEMERIKSAAN (DINAMIS DARI MASTER TEMPLATE) -->
        <div class="mb-5">
            <div class="bg-slate-900 text-white print-bg-gray print-text-black border border-black px-3 py-1 text-[10px] font-black uppercase tracking-widest">
                {{ $tpl['judul_bagian_1'] }}
            </div>
            <div class="grid grid-cols-2 border-x border-b border-black text-[11px]">
                @foreach ($tpl['checklist_items'] as $idx => $label)
                    <div class="px-3 py-1.5 flex items-center justify-between border-b border-slate-300 print-border-black {{ $idx % 2 === 0 ? 'border-r border-slate-300 print-border-black' : '' }}">
                        <span class="font-semibold text-black">{{ $idx + 1 }}. {{ $label }}</span>
                        <span class="font-mono text-[10px] font-bold text-black shrink-0 ml-2">
                            [ &nbsp; ] OK &nbsp; [ &nbsp; ] TDK
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- BAGIAN 2: TABEL RINCIAN PEKERJAAN & SPAREPART MEKANIK (OPTIMIZED UNTUK AI VISION OCR) -->
        <div class="mb-5">
            <div class="bg-slate-900 text-white print-bg-gray print-text-black border border-black px-3 py-1 flex items-center justify-between text-[10px] font-black uppercase tracking-widest">
                <span>{{ $tpl['judul_bagian_2'] }}</span>
                <span class="font-mono text-[8.5px] font-bold normal-case">Tulis jelas per baris (1 item = 1 baris) untuk Scan OCR Kasir</span>
            </div>
            <table class="w-full border-collapse border-x border-b border-black text-[11px]">
                <thead>
                    <tr class="bg-slate-100 print-bg-gray border-b border-black text-[9.5px] font-black uppercase text-black">
                        <th class="border-r border-black py-1.5 px-2 w-8 text-center">No</th>
                        <th class="border-r border-black py-1.5 px-2.5 text-left">Uraian Pekerjaan / Nama Sparepart (Tulisan Mekanik)</th>
                        <th class="border-r border-black py-1.5 px-2 w-12 text-center">Qty</th>
                        <th class="border-r border-black py-1.5 px-2 w-28 text-center">Harga / Catatan</th>
                        <th class="py-1.5 px-2 w-28 text-center">Kategori</th>
                    </tr>
                </thead>
                <tbody>
                    @for ($row = 1; $row <= 8; $row++)
                        <tr class="border-b border-black h-8">
                            <td class="border-r border-black text-center font-mono font-bold text-black">{{ $row }}</td>
                            <td class="border-r border-black px-2"></td>
                            <td class="border-r border-black px-2 text-center"></td>
                            <td class="border-r border-black px-2"></td>
                            <td class="px-2 text-[9px] font-mono text-black text-center">[ ] Jasa &nbsp;[ ] Part</td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>

        <!-- BAGIAN 3: CATATAN HASIL UJI COBA / SARAN MEKANIK -->
        <div class="border border-black rounded p-2.5 mb-6">
            <p class="text-[9.5px] font-black uppercase tracking-widest text-black mb-1.5">{{ $tpl['judul_bagian_3'] }}</p>
            <div class="border-b border-dashed border-slate-400 print-border-black h-5"></div>
            <div class="border-b border-dashed border-slate-400 print-border-black h-5"></div>
        </div>
    </div>

    <!-- BAGIAN 4: BLOK TANDA TANGAN 3 PIHAK -->
    <div class="pt-2">
        <div class="grid grid-cols-3 gap-6 text-center text-[11px] text-black">
            <div>
                <p class="font-bold uppercase text-[10px]">{{ $tpl['ttd_kiri'] }}</p>
                <div class="h-16"></div>
                <div class="border-t border-black pt-1 font-bold">
                    ( {{ $kasirOperator->name ?? 'Admin / Kasir' }} )
                </div>
            </div>
            <div>
                <p class="font-bold uppercase text-[10px]">{{ $tpl['ttd_tengah'] }}</p>
                <div class="h-16"></div>
                <div class="border-t border-black pt-1 font-bold">
                    ( ........................................ )
                </div>
            </div>
            <div>
                <p class="font-bold uppercase text-[10px]">{{ $tpl['ttd_kanan'] }}</p>
                <div class="h-16"></div>
                <div class="border-t border-black pt-1 font-bold">
                    ( {{ $booking->user->name ?? 'Pelanggan' }} )
                </div>
            </div>
        </div>
        @if (!empty($tpl['catatan_kaki']))
            <p class="text-[9px] text-center text-slate-500 print-text-black mt-4 font-mono">
                {{ $tpl['catatan_kaki'] }}
            </p>
        @endif
    </div>
</div>

<script>
    const SPK_FILENAME = @json('SPK-' . $kodeSpk . '.html');
    const IS_AUTO_DOWNLOAD = @json((bool) $autoDownload);

    function downloadSpkFile() {
        const clone = document.documentElement.cloneNode(true);
        clone.querySelectorAll('.no-print, script').forEach(el => el.remove());
        const htmlContent = '<!DOCTYPE html>\n' + clone.outerHTML;
        const blob = new Blob([htmlContent], { type: 'text/html;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = SPK_FILENAME;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1500);
    }

    window.onload = function() {
        if (IS_AUTO_DOWNLOAD) {
            downloadSpkFile();
        }
        if (!window.location.search.includes('preview=1')) {
            setTimeout(() => { window.print(); }, 500);
        }
    };
</script>
</body>
</html>
