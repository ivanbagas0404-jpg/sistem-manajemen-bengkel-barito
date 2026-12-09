@php
    $isComboSummary = stripos($layanan->nama_layanan, 'Combo') !== false || ($layanan->kategori ?? '') === 'Combo';
    $isCuciSummary  = (stripos($layanan->nama_layanan, 'Cuci') !== false || ($layanan->kategori ?? '') === 'Cuci') && !$isComboSummary;
@endphp

<div class="carbon-bg text-white shadow-2xl border border-slate-800 overflow-hidden hud-cut">
    <div class="h-1.5 w-full bg-gradient-to-r from-cyan-400 via-blue-600 to-orange-500"></div>

    <div class="p-6 space-y-5">
        <div class="flex items-center justify-between border-b border-white/10 pb-3">
            <span class="font-mono text-[10px] font-bold uppercase tracking-widest text-cyan-400">BOOKING_SUMMARY</span>
            <span class="font-mono text-[10px] text-emerald-400 flex items-center gap-1.5">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                CASHIER_SYNC
            </span>
        </div>

        {{-- Info Unit --}}
        <div class="p-3.5 bg-white/5 border border-white/10 space-y-1">
            <span class="font-mono text-[10px] text-slate-400 uppercase block">UNIT KENDARAAN</span>
            <p class="font-mono text-sm font-black text-cyan-400">{{ $kendaraan->plate_number }}</p>
            <p class="text-sm font-extrabold text-white">{{ $kendaraan->vehicle_name }}</p>
            <p class="text-[11px] text-slate-400">Roda {{ $kendaraan->jumlah_roda }} • {{ $kendaraan->tipeKendaraan->nama_tipe ?? 'Umum' }}</p>
        </div>

        {{-- Info Jadwal & Prediksi Selesai --}}
        <div class="p-3.5 bg-white/5 border border-white/10 space-y-2.5">
            <div>
                <span class="font-mono text-[9px] text-slate-400 uppercase block">TANGGAL KEDATANGAN</span>
                <span class="text-xs font-extrabold text-white block mt-0.5">{{ $selectedDateFormatted ?? $selectedDate }}</span>
            </div>

            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-white/10">
                <div>
                    <span class="font-mono text-[9px] text-slate-400 uppercase block">JAM MASUK PIT</span>
                    <span id="summarySelectedTime" class="font-mono text-xs font-black text-cyan-400 block mt-0.5">
                        {{ $defaultActiveTime ?? '08:30' }} WIB
                    </span>
                </div>
                <div>
                    <span class="font-mono text-[9px] text-slate-400 uppercase block">PREDIKSI SELESAI</span>
                    <span id="summaryEstimatedFinish" class="font-mono text-xs font-black text-emerald-400 block mt-0.5">
                        ± {{ $defaultFinishTime ?? '10:00' }} WIB
                    </span>
                </div>
            </div>
        </div>

        {{-- Info Paket Layanan --}}
        <div class="p-3.5 bg-white/5 border border-white/10 space-y-1">
            <span class="font-mono text-[10px] text-slate-400 uppercase block">PAKET LAYANAN</span>
            <p class="text-sm font-extrabold text-white">{{ $layanan->nama_layanan }}</p>

            <div class="pt-1.5">
                @if(!$isCuciSummary)
                    <span class="block font-mono text-[10px] font-bold uppercase text-amber-300">Estimasi Jasa Dasar • Mulai dari</span>
                @else
                    <span class="block font-mono text-[10px] font-bold uppercase text-cyan-300">Tarif Tetap</span>
                @endif
                <p class="font-mono text-xl font-black text-amber-400">
                    {{ !$isCuciSummary ? 'Mulai dari ' : '' }}Rp {{ number_format($layanan->harga ?? 0, 0, ',', '.') }}
                </p>
            </div>

            <span class="block text-[10px] text-slate-300 pt-1 leading-relaxed">
                @if(!$isCuciSummary)
                    *Biaya akhir menyesuaikan hasil pemeriksaan kondisi kendaraan & penggantian sparepart di bengkel (pembayaran dilakukan di Kasir setelah selesai).
                @else
                    *Pembayaran dilakukan di Kasir setelah proses pencucian selesai.
                @endif
            </span>
        </div>

        {{-- Info Koneksi Kasir --}}
        <div class="p-3.5 bg-blue-600/15 border border-blue-400/30 text-[11px] text-slate-200 leading-relaxed">
            <strong class="text-cyan-300 block mb-0.5">Terhubung Langsung ke Kasir:</strong>
            Begitu Anda menekan konfirmasi, tiket beserta diagnosa keluhan SPK otomatis masuk ke antrean validasi Kasir Auto Barito Garage.
        </div>
    </div>
</div>
