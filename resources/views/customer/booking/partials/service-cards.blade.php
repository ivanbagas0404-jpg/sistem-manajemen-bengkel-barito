@push('styles')
<style>
    .hud-cut-card {
        clip-path: polygon(12px 0, 100% 0, 100% calc(100% - 12px), calc(100% - 12px) 100%, 0 100%, 0 12px);
    }
    .hud-btn-cut {
        clip-path: polygon(8px 0, 100% 0, 100% calc(100% - 8px), calc(100% - 8px) 100%, 0 100%, 0 8px);
    }
    .luxury-gold-bar {
        background: linear-gradient(90deg, #92400e 0%, #d97706 25%, #fef08a 50%, #d97706 75%, #0891b2 100%);
    }
    .luxury-gold-text {
        background: linear-gradient(135deg, #fde68a 0%, #f59e0b 50%, #fef3c7 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .obsidian-stage {
        background:
            radial-gradient(circle at 88% 15%, rgba(245, 158, 11, 0.16), transparent 45%),
            radial-gradient(circle at 12% 85%, rgba(6, 182, 212, 0.14), transparent 45%),
            linear-gradient(135deg, #060912 0%, #0f172a 55%, #080c16 100%);
    }
    .service-card-shadow {
        box-shadow:
            0 20px 40px -15px rgba(15, 23, 42, 0.08),
            0 4px 14px -4px rgba(15, 23, 42, 0.04);
    }
</style>
@endpush

@php
    $rodaKendaraan = (int) ($selectedKendaraan->jumlah_roda ?? 4);
    $isRoda2       = $rodaKendaraan === 2;
    $namaUnit      = $selectedKendaraan->vehicle_name ?? 'Kendaraan Anda';
    $platUnit      = strtoupper($selectedKendaraan->plate_number ?? '-');

    $filteredLayanans = $layanans->filter(function ($item) use ($isRoda2) {
        $nama     = (string) ($item->nama_layanan ?? '');
        $kategori = (string) ($item->kategori ?? '');
        $target   = isset($item->target_roda) ? (int) $item->target_roda : (isset($item->jumlah_roda) ? (int) $item->jumlah_roda : null);

        if ($target !== null && $target > 0) {
            return $target === ($isRoda2 ? 2 : 4);
        }

        $isComboItem = stripos($nama, 'Combo') !== false || stripos($nama, 'Kombo') !== false || in_array(strtolower($kategori), ['combo', 'kombo'], true);
        $isCuciItem  = stripos($nama, 'Cuci') !== false || strtolower($kategori) === 'cuci';
        $isMotorOnly = stripos($nama, 'Motor') !== false || stripos($nama, 'Roda 2') !== false;
        $isMobilOnly = stripos($nama, 'Mobil') !== false || stripos($nama, 'Hidrolik') !== false || stripos($nama, 'Roda 4') !== false;

        if ($isRoda2) {
            return $isCuciItem && !$isComboItem && !$isMobilOnly;
        }

        return !$isMotorOnly;
    })->values();

    $buildPackageSpec = static function ($layanan) use ($isRoda2, $namaUnit, $platUnit): array {
        $isCombo       = stripos($layanan->nama_layanan, 'Combo') !== false || stripos($layanan->nama_layanan, 'Kombo') !== false || in_array(strtolower((string) ($layanan->kategori ?? '')), ['combo', 'kombo'], true);
        $isCuci        = (stripos($layanan->nama_layanan, 'Cuci') !== false || strtolower((string) ($layanan->kategori ?? '')) === 'cuci') && !$isCombo;
        $isVariableFee = !$isCuci;

        if ($isCombo) {
            return [
                'isCombo'       => true,
                'isCuci'        => false,
                'isVariableFee' => true,
                'badgeLabel'    => 'PAKET HEMAT COMBO',
                'topBarGrad'    => 'from-amber-400 via-orange-500 to-red-500',
                'estimasiLabel' => 'Mulai dari 1,5 jam',
                'ctaText'       => 'Pilih Jadwal Combo',
                'benefits'      => [
                    'Lebih hemat biaya dibanding mengambil paket servis & cuci secara terpisah',
                    'Prioritas pengerjaan terpadu: Pit Servis langsung masuk Wash Bay dalam 1 kunjungan',
                    'Gratis General Check-Up 25 titik, Scan ECU OBD2 & cek kondisi aki/rem ' . $namaUnit,
                    'Transparansi penuh: konfirmasi rincian harga sparepart via Kasir sebelum dipasang',
                    'Kendaraan pulang dengan performa mesin prima sekaligus bodi & kolong bersih kilap',
                ],
                'steps'         => [
                    ['01', 'Pilih Jadwal Pit', 'Tentukan tanggal & sesi kedatangan sesuai kuota pit servis.'],
                    ['02', 'Inspeksi & Pengerjaan Servis', 'Mekanik memeriksa mesin, kaki-kaki, scan ECU & tune-up unit Anda.'],
                    ['03', 'Konfirmasi Part & QC Mesin', 'Jika ada penggantian sparepart, dikonfirmasi dahulu sebelum lanjut.'],
                    ['04', 'Cuci Hidrolik & Vakum', 'Unit langsung masuk Wash Bay untuk cuci kolong, snow wash & vakum.'],
                    ['05', 'Pembayaran 1 Nota & Selesai', 'Pelunasan satu struk terpadu di kasir dan unit siap dibawa pulang.'],
                ],
            ];
        }

        if ($isCuci) {
            if ($isRoda2) {
                return [
                    'isCombo'       => false,
                    'isCuci'        => true,
                    'isVariableFee' => false,
                    'badgeLabel'    => 'CUCI MOTOR EXPRESS',
                    'topBarGrad'    => 'from-sky-400 via-cyan-400 to-emerald-400',
                    'estimasiLabel' => 'Mulai dari 15 menit',
                    'ctaText'       => 'Pesan Tiket Cuci Motor',
                    'benefits'      => [
                        'Shampoo Snow Wash pH netral — aman untuk cat glossy, doff/matte, maupun stiker ' . $namaUnit,
                        'Pembersihan detail area kolong mesin, sela velg, rantai & spakbor dari lumpur',
                        'Pengeringan menggunakan lap microfiber halus untuk mencegah baret halus (swirl)',
                        'Gratis semir ban kilap tahan lama agar tampilan motor kembali segar',
                        'Tanpa antre jadwal jam — cukup ambil tiket cuci dan langsung masuk jalur Wash Bay',
                    ],
                    'steps'         => [
                        ['01', 'Pesan Tiket Cuci Motor', 'Klik tombol pesan untuk menerbitkan kode tiket antrean Wash Bay.'],
                        ['02', 'Check-In di Wash Bay', 'Tunjukkan tiket ke petugas saat tiba di Auto Barito Garage.'],
                        ['03', 'Snow Wash & Detail Kolong', 'Pencucian menyeluruh bodi, velg, kolong mesin & bilas tekanan terukur.'],
                        ['04', 'Pengeringan & Pembayaran', 'Lap microfiber, semir ban, lalu bayar tarif tetap Rp ' . number_format($layanan->harga ?? 15000, 0, ',', '.') . ' di kasir.'],
                    ],
                ];
            }

            return [
                'isCombo'       => false,
                'isCuci'        => true,
                'isVariableFee' => false,
                'badgeLabel'    => 'CUCI HIDROLIK',
                'topBarGrad'    => 'from-sky-400 via-cyan-400 to-emerald-400',
                'estimasiLabel' => 'Mulai dari 30 menit',
                'ctaText'       => 'Pesan Tiket Cuci Mobil',
                'benefits'      => [
                    'Pencucian kolong maksimal menggunakan hidrolik H-Track untuk rontokkan lumpur & karat',
                    'Shampoo Snow Wash pH netral — aman untuk cat standar, nano coating, maupun PPF ' . $namaUnit,
                    'Vakum menyeluruh karpet, jok & bagasi serta pembersihan dashboard interior',
                    'Pengeringan kain microfiber lembut bebas baret + semir ban kilap',
                    'Tarif tetap all-in transparan tanpa biaya tambahan tersembunyi',
                ],
                'steps'         => [
                    ['01', 'Pesan Tiket Cuci Mobil', 'Ambil tiket antrean cuci untuk unit ' . $platUnit . '.'],
                    ['02', 'Naik Hidrolik & Kolong', 'Pembersihan kolong sasis & ruang roda dengan semprotan bertekanan.'],
                    ['03', 'Snow Wash & Vakum Interior', 'Cuci busa salju eksterior sekaligus penyedotan debu kabin.'],
                    ['04', 'QC Finishing & Pembayaran', 'Pengeringan microfiber, semir ban, dan pelunasan di kasir.'],
                ],
            ];
        }

        return [
            'isCombo'       => false,
            'isCuci'        => false,
            'isVariableFee' => true,
            'badgeLabel'    => 'SERVIS BERKALA',
            'topBarGrad'    => 'from-cyan-400 via-blue-500 to-indigo-500',
            'estimasiLabel' => 'Mulai dari 1 jam',
            'ctaText'       => 'Pilih Jadwal Servis',
            'benefits'      => [
                'Gratis General Check-Up menyeluruh (mesin, sistem rem, kaki-kaki & kelistrikan ' . $namaUnit . ')',
                'Gratis diagnosa komputerisasi menggunakan Scanner ECU OBD2',
                'Transparansi penuh: konfirmasi persetujuan biaya sparepart sebelum pemasangan',
                'Riwayat servis & penggantian suku cadang tercatat rapi di Portal Garasi Anda',
                'Area ruang tunggu nyaman dengan Wi-Fi untuk memantau progres pit secara real-time',
            ],
            'steps'         => [
                ['01', 'Pilih Jadwal Servis', 'Booking tanggal & jam kedatangan pit servis secara online.'],
                ['02', 'Check-In & SPK Mekanik', 'Validasi tiket di kasir dan penerbitan Surat Perintah Kerja (SPK).'],
                ['03', 'Inspeksi & Konfirmasi Part', 'Mekanik mengecek unit; jika ada temuan part rusak, Anda konfirmasi dahulu.'],
                ['04', 'Tune-Up & Uji Kualitas (QC)', 'Penyetelan performa mesin, pengereman & pengecekan akhir kepala mekanik.'],
                ['05', 'Pembayaran & Garansi Servis', 'Pelunasan nota resmi (Tunai / QRIS) dan kendaraan siap jalan.'],
            ],
        ];
    };
@endphp

<div class="space-y-6">

    <!-- OBSIDIAN CONTEXT HEADER -->
    <div class="obsidian-stage rounded-3xl border border-slate-800 text-white shadow-xl overflow-hidden">
        <div class="h-1.5 w-full luxury-gold-bar"></div>

        <div class="p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2 font-mono text-xs font-black uppercase tracking-wider">
                    <span class="px-3 py-1 rounded bg-amber-400 text-slate-950">
                        {{ $isRoda2 ? 'KELAS RODA 2 • KHUSUS CUCI MOTOR' : 'KELAS RODA 4 • SERVIS & CUCI MOBIL' }}
                    </span>
                    <span class="px-3 py-1 rounded bg-white/10 border border-white/15 text-cyan-300">
                        UNIT AKTIF: {{ $platUnit }}
                    </span>
                </div>

                <h2 class="text-lg sm:text-2xl font-black italic uppercase tracking-tight">
                    PILIH PAKET LAYANAN UNTUK <span class="luxury-gold-text">{{ $namaUnit }}</span>
                </h2>

                <p class="text-xs sm:text-sm text-slate-200 leading-relaxed max-w-2xl">
                    @if($isRoda2)
                        Kendaraan terdeteksi sebagai <strong>Motor (Roda 2)</strong> — layanan difokuskan khusus pada <strong>Cuci Motor Express</strong> dengan proses cepat tanpa perlu reservasi jam kedatangan.
                    @else
                        Kendaraan terdeteksi sebagai <strong>Mobil (Roda 4)</strong> — tersedia layanan <strong>Servis Berkala</strong>, <strong>Cuci Hidrolik</strong>, dan <strong>Paket Combo</strong> lengkap dengan transparansi biaya.
                    @endif
                </p>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 font-mono">
                <div class="px-4 py-3 rounded-2xl bg-black/50 border border-white/10 text-left lg:text-right">
                    <span class="block text-xs text-slate-300 uppercase tracking-wider">PAKET TERSEDIA</span>
                    <span class="block text-sm sm:text-base font-black text-amber-300 mt-0.5">
                        {{ $filteredLayanans->count() }} PAKET LAYANAN
                    </span>
                </div>
            </div>
        </div>
    </div>

    @if($filteredLayanans->isEmpty())
        <div class="bg-white rounded-3xl border-2 border-dashed border-slate-300 p-8 sm:p-10 text-center space-y-2.5">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-950 text-amber-300 flex items-center justify-center font-black text-lg">
                !
            </div>
            <span class="font-mono text-xs font-bold uppercase tracking-wider text-slate-500 block">DATA LAYANAN KOSONG</span>
            <h3 class="text-base sm:text-lg font-black uppercase text-slate-900">
                Belum Ada Paket Layanan untuk Kelas Roda {{ $rodaKendaraan }}
            </h3>
            <p class="text-xs sm:text-sm text-slate-600 max-w-md mx-auto leading-relaxed">
                Pastikan master data layanan bengkel sudah diisi sesuai kategori kendaraan Roda {{ $rodaKendaraan }}.
            </p>
        </div>
    @else
        <!-- GRID KARTU LAYANAN -->
        <div class="grid grid-cols-1 {{ $filteredLayanans->count() === 1 ? 'max-w-4xl mx-auto' : 'lg:grid-cols-3' }} gap-6 items-stretch">
            @foreach($filteredLayanans as $layanan)
                @php
                    $spec          = $buildPackageSpec($layanan);
                    $isCombo       = $spec['isCombo'];
                    $isCuci        = $spec['isCuci'];
                    $isVariableFee = $spec['isVariableFee'];
                    $badgeLabel    = $spec['badgeLabel'];
                    $topBarGrad    = $spec['topBarGrad'];
                    $estimasiLabel = $spec['estimasiLabel'];
                    $ctaText       = $spec['ctaText'];
                    $benefits      = $spec['benefits'];
                    $steps         = $spec['steps'];
                @endphp

                <div class="bg-white rounded-3xl border {{ $isCombo ? 'border-amber-500 ring-2 ring-amber-400/25' : 'border-slate-200/90 hover:border-slate-950' }} service-card-shadow flex flex-col justify-between transition-all duration-200 overflow-hidden">

                    <div class="flex-1 flex flex-col">
                        <!-- TOP GRADIENT BAR -->
                        <div class="h-1.5 w-full bg-gradient-to-r {{ $topBarGrad }}"></div>

                        <!-- HEADER GELAP KARTU -->
                        <div class="obsidian-stage p-5 text-white border-b border-slate-800 flex flex-col justify-between min-h-[164px]">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono text-xs font-black uppercase tracking-wider px-2.5 py-1 rounded {{ $isCombo ? 'bg-amber-400 text-slate-950' : ($isCuci ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-cyan-500/20 text-cyan-300 border border-cyan-400/30') }}">
                                    {{ $badgeLabel }}
                                </span>

                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/10 border border-white/15 font-mono text-xs font-black text-amber-300">
                                    <svg class="w-3.5 h-3.5 text-cyan-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span>{{ $estimasiLabel }}</span>
                                </span>
                            </div>

                            <div class="flex items-start gap-3.5 mt-4">
                                <div class="w-11 h-11 rounded-2xl {{ $isCombo ? 'bg-amber-400/15 border-amber-400/30 text-amber-300' : 'bg-white/10 border-white/15 text-cyan-300' }} border flex items-center justify-center shrink-0">
                                    @if($isCombo)
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path>
                                        </svg>
                                    @elseif($isCuci)
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3.25c-3.5 4.2-6 7.45-6 10.75a6 6 0 0012 0c0-3.3-2.5-6.55-6-10.75z"></path>
                                        </svg>
                                    @else
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"></path>
                                        </svg>
                                    @endif
                                </div>

                                <div class="min-w-0">
                                    <h3 class="text-base sm:text-lg font-black italic uppercase tracking-tight leading-snug">
                                        {{ $layanan->nama_layanan }}
                                    </h3>
                                    <span class="font-mono text-xs text-slate-300 block mt-0.5">
                                        Kode: {{ $layanan->kode_layanan ?? '-' }} • Roda {{ $rodaKendaraan }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- BLOK HARGA -->
                        <div class="px-5 py-4 {{ $isVariableFee ? 'bg-amber-50/80 border-b border-amber-200/80' : 'bg-sky-50/70 border-b border-sky-200/80' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-black uppercase tracking-wider {{ $isVariableFee ? 'text-amber-900' : 'text-sky-900' }}">
                                    {{ $isVariableFee ? 'ESTIMASI JASA • MULAI DARI' : 'TARIF TETAP • ALL-IN' }}
                                </span>
                                @if($isCombo)
                                    <span class="px-2.5 py-0.5 rounded bg-amber-400 text-slate-950 font-mono text-xs font-black uppercase">
                                        HEMAT PAKET
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-baseline gap-1.5 mt-1">
                                @if($isVariableFee)
                                    <span class="text-xs font-extrabold uppercase text-slate-700">Mulai dari</span>
                                @endif
                                <span class="font-mono text-2xl font-black tracking-tight {{ $isVariableFee ? 'text-slate-950' : 'text-blue-700' }}">
                                    Rp {{ number_format($layanan->harga ?? 0, 0, ',', '.') }}
                                </span>
                            </div>

                            <p class="text-xs {{ $isVariableFee ? 'text-amber-950/90' : 'text-sky-950/90' }} mt-1 leading-relaxed">
                                @if($isVariableFee)
                                    *Tarif jasa dasar inspeksi &amp; tune-up. Total akhir menyesuaikan kondisi komponen &amp; penggantian sparepart.
                                @else
                                    *Harga bersih sudah termasuk seluruh proses pencucian &amp; pengeringan standar bengkel.
                                @endif
                            </p>
                        </div>

                        <!-- KONTEN UTAMA -->
                        <div class="p-5 flex-1 flex flex-col justify-between space-y-5">
                            <div class="space-y-5">
                                <div>
                                    <span class="font-mono text-xs font-black uppercase tracking-wider text-slate-500 block mb-1">
                                        CAKUPAN PEKERJAAN
                                    </span>
                                    <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                                        {{ $layanan->deskripsi ?? 'Pengerjaan standar operasional bengkel resmi Auto Barito Garage.' }}
                                    </p>
                                </div>

                                <div class="rounded-2xl p-4 {{ $isCombo ? 'bg-amber-50/60 border border-amber-200/80' : ($isCuci ? 'bg-cyan-50/50 border border-cyan-200/80' : 'bg-slate-50 border border-slate-200/90') }} space-y-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono text-xs font-black uppercase tracking-wider {{ $isCombo ? 'text-amber-900' : ($isCuci ? 'text-cyan-900' : 'text-slate-900') }}">
                                            ★ BENEFIT PELANGGAN
                                        </span>
                                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-700">
                                            {{ count($benefits) }} Keunggulan
                                        </span>
                                    </div>

                                    <ul class="space-y-2">
                                        @foreach($benefits as $benefit)
                                            <li class="flex items-start gap-2.5 text-xs sm:text-[13px] text-slate-800 leading-relaxed">
                                                <span class="w-4 h-4 rounded-full {{ $isCombo ? 'bg-amber-400 text-slate-950' : 'bg-emerald-600 text-white' }} font-black text-[10px] flex items-center justify-center shrink-0 mt-0.5">
                                                    ✓
                                                </span>
                                                <span>{{ $benefit }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                <!-- TIMELINE PROSEDUR 2-KOLOM TERISOLASI (ANTI-TUMPUK 100%) -->
                                <div class="space-y-3 pt-1">
                                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                        <span class="font-mono text-xs font-black uppercase tracking-wider text-slate-900">
                                            ALUR LAYANAN ({{ count($steps) }} TAHAP)
                                        </span>
                                        <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-600">
                                            PROSEDUR
                                        </span>
                                    </div>

                                    <ol class="space-y-0">
                                        @foreach($steps as [$stepNo, $stepTitle, $stepDesc])
                                            <li class="flex items-stretch gap-3">
                                                <!-- Kolom Kiri: Badge Nomor & Garis Penghubung -->
                                                <div class="w-6 shrink-0 flex flex-col items-center">
                                                    <span class="w-6 h-6 rounded-full {{ $isCombo ? 'bg-amber-500 text-slate-950' : 'bg-slate-950 text-amber-300' }} font-mono text-[11px] font-black flex items-center justify-center shadow-sm shrink-0">
                                                        {{ $stepNo }}
                                                    </span>
                                                    @if(!$loop->last)
                                                        <span class="w-0.5 flex-1 {{ $isCombo ? 'bg-amber-200' : 'bg-slate-200' }} my-1"></span>
                                                    @endif
                                                </div>

                                                <!-- Kolom Kanan: Judul & Deskripsi Tahap -->
                                                <div class="flex-1 min-w-0 {{ !$loop->last ? 'pb-3.5' : 'pb-0.5' }}">
                                                    <span class="block text-xs sm:text-[13px] font-extrabold text-slate-900 leading-snug">
                                                        {{ $stepTitle }}
                                                    </span>
                                                    <span class="block text-xs text-slate-600 leading-relaxed mt-0.5">
                                                        {{ $stepDesc }}
                                                    </span>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- FOOTER TOMBOL AKSI -->
                    <div class="px-5 py-4 bg-slate-50 border-t border-slate-200/90 space-y-2">
                        <a href="{{ route('customer.booking.jadwal', ['kendaraan_id' => $selectedKendaraan->id, 'layanan_id' => $layanan->id]) }}"
                           class="w-full min-h-[46px] inline-flex items-center justify-center gap-2 px-5 py-3.5 {{ $isCombo ? 'bg-gradient-to-r from-amber-500 to-orange-600 hover:from-slate-950 hover:to-slate-950 text-white shadow-lg shadow-orange-500/20' : 'bg-slate-950 hover:bg-amber-400 text-amber-300 hover:text-slate-950' }} text-xs sm:text-sm font-black uppercase tracking-wider hud-btn-cut transition-all">
                            <span>{{ $ctaText }}</span>
                            <span>→</span>
                        </a>
                        <span class="block text-center font-mono text-xs text-slate-600">
                            Estimasi Waktu: <strong class="text-slate-900">{{ $estimasiLabel }}</strong>
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- BANNER KEBIJAKAN OPERASIONAL -->
        <div class="bg-white rounded-2xl border-l-4 {{ $isRoda2 ? 'border-l-cyan-500' : 'border-l-amber-500' }} border border-slate-200 p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center gap-3.5 shadow-sm">
            <div class="w-10 h-10 rounded-xl {{ $isRoda2 ? 'bg-cyan-100 text-cyan-800' : 'bg-amber-100 text-amber-800' }} font-black flex items-center justify-center shrink-0">
                ✓
            </div>
            <div class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                @if($isRoda2)
                    <p class="font-black uppercase tracking-wider text-slate-950">
                        Ketentuan Layanan Cuci Roda 2 (Jalur Cuci Cepat)
                    </p>
                    <p class="mt-0.5">
                        Khusus kendaraan <strong>Motor (Roda 2)</strong>, bengkel melayani <strong>Cuci Motor Express</strong> dengan tarif tetap all-in. Anda cukup menerbitkan tiket cuci online dan langsung menuju jalur <em>Wash Bay</em> saat tiba di bengkel.
                    </p>
                @else
                    <p class="font-black uppercase tracking-wider text-slate-950">
                        Jaminan Transparansi Biaya Auto Barito Garage
                    </p>
                    <p class="mt-0.5">
                        Untuk layanan <strong>Servis</strong> dan <strong>Paket Combo</strong>, harga yang tertera adalah <strong>tarif mulai dari (jasa dasar)</strong>. Apabila mekanik menemukan komponen rusak atau sparepart yang perlu diganti saat pengecekan di pit, Kasir akan mengonfirmasi rincian biayanya kepada Anda terlebih dahulu sebelum pengerjaan dilanjutkan.
                    </p>
                @endif
            </div>
        </div>
    @endif
</div>
