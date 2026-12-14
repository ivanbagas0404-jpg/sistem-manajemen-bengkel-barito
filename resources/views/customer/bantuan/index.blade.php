@extends('layouts.customer')
@section('title', 'Pusat Bantuan & Kontak Bengkel - Auto Barito Garage')

@section('content')
@php
    $workshopHours  = \App\Http\Controllers\SuperAdmin\MonitoringController::getWorkshopHours();
    $jamOperasional = ($workshopHours['jam_buka'] ?? '08:00') . ' – ' . ($workshopHours['jam_tutup'] ?? '17:00') . ' WIB';

    $waNumber       = '6282110744982';
    $currentUser    = $user ?? Auth::user();
    $customerName   = $currentUser->name ?? 'Pelanggan';
    $firstVehicle   = collect($vehicles ?? [])->first();
    $defaultPlate   = strtoupper($firstVehicle->plate_number ?? '-');
    $defaultCar     = $firstVehicle->vehicle_name ?? 'Kendaraan';
    $bookingInfo    = !empty($activeBooking) ? " (Kode Booking: {$activeBooking->booking_code})" : '';

    $waGeneral = rawurlencode(
        "Halo Admin Auto Barito Garage, saya {$customerName} (Unit: {$defaultCar} • {$defaultPlate}){$bookingInfo}. Saya butuh bantuan terkait layanan bengkel."
    );

    $waEmergency = rawurlencode(
        "DARURAT MOGOK / BANTUAN JALAN — AUTO BARITO GARAGE\n\n" .
        "• Nama: {$customerName}\n" .
        "• Unit: {$defaultCar} ({$defaultPlate})\n" .
        "• Kondisi Kendaraan: [Tuliskan kendala mogok/aki/rem]\n" .
        "• Lokasi Saat Ini (Yogyakarta/Bantul): [Kirim Share Location GPS]\n\n" .
        "Mohon bantuan tim teknis segera!"
    );

    $waReschedule = rawurlencode(
        "Halo Kasir Auto Barito Garage, saya {$customerName} (Unit: {$defaultPlate}){$bookingInfo} ingin mengajukan perubahan jadwal kedatangan servis."
    );

    $waConsult = rawurlencode(
        "Halo Mekanik / Admin Auto Barito Garage, saya {$customerName} (Unit: {$defaultCar} • {$defaultPlate}) ingin konsultasi keluhan mesin & estimasi biaya servis."
    );

    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode('Auto Barito Garage Jl. Imogiri Timur KM 7.5 Banguntapan Bantul');
@endphp

<div class="max-w-5xl mx-auto space-y-6 pb-12">

    <div class="bg-gradient-to-br from-[#0A0F1C] via-[#111827] to-[#0E1726] rounded-3xl p-6 md:p-8 text-white border border-slate-800 relative overflow-hidden shadow-xl">
        <div class="absolute -right-20 -bottom-20 w-72 h-72 bg-emerald-500/15 blur-3xl rounded-full pointer-events-none"></div>
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2.5 max-w-xl">
                <span class="inline-block px-3.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 font-mono text-xs font-black uppercase tracking-wider">
                    LAYANAN PELANGGAN & BANTUAN DARURAT
                </span>
                <h1 class="text-2xl md:text-3xl font-black tracking-tight">Pusat Bantuan Auto Barito Garage</h1>
                <p class="text-xs md:text-sm text-slate-200 leading-relaxed">
                    Butuh konsultasi keluhan mesin, perubahan jadwal booking, atau bantuan darurat di jalan area Yogyakarta & Bantul? Pilih jalur bantuan cepat di bawah ini.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row lg:flex-col gap-3 shrink-0">
                <a href="https://wa.me/{{ $waNumber }}?text={{ $waGeneral }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="min-h-[48px] px-6 py-3.5 rounded-2xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs sm:text-sm uppercase tracking-wider shadow-lg shadow-emerald-500/25 flex items-center justify-center gap-2.5 transition-transform active:scale-95">
                    <i data-lucide="message-circle" class="w-5 h-5"></i>
                    <span>Chat WhatsApp Kasir</span>
                </a>

                <a href="https://wa.me/{{ $waNumber }}?text={{ $waEmergency }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="min-h-[46px] px-6 py-3 rounded-2xl bg-rose-600 hover:bg-rose-500 text-white font-black text-xs sm:text-sm uppercase tracking-wider shadow-lg shadow-rose-600/25 flex items-center justify-center gap-2 transition-transform active:scale-95">
                    <i data-lucide="siren" class="w-4 h-4"></i>
                    <span>Darurat Mogok di Jalan</span>
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex flex-col justify-between gap-3">
            <div class="space-y-1.5">
                <span class="text-xs font-extrabold text-cyan-700 uppercase tracking-wider">Alamat Bengkel Utama</span>
                <h2 class="text-base font-extrabold text-slate-900">Auto Barito Garage Bantul</h2>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Jl. Imogiri Timur KM 7.5, Nglebeng, Tamanan, Banguntapan, Bantul, DIY 55191.
                </p>
            </div>
            <a href="{{ $mapsUrl }}"
               target="_blank"
               rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 text-xs font-black text-blue-700 hover:text-slate-950 uppercase tracking-wider pt-1">
                <i data-lucide="map-pin" class="w-4 h-4"></i>
                <span>Buka Petunjuk Arah Google Maps →</span>
            </a>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm space-y-1.5">
            <span class="text-xs font-extrabold text-cyan-700 uppercase tracking-wider">Jam Operasional Pit</span>
            <h2 class="text-base font-extrabold text-slate-900">Senin – Minggu ({{ $jamOperasional }})</h2>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                Check-in booking servis disarankan 15 menit sebelum jadwal pit agar urutan pengerjaan tetap terjaga.
            </p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm space-y-1.5">
            <span class="text-xs font-extrabold text-cyan-700 uppercase tracking-wider">Hotline & Konsultasi</span>
            <h2 class="text-base font-extrabold text-slate-900 font-mono">0821-1074-4982</h2>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                Layanan konsultasi estimasi sparepart, servis mesin bensin/diesel, dan cuci hidrolik.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <a href="https://wa.me/{{ $waNumber }}?text={{ $waConsult }}"
           target="_blank"
           rel="noopener noreferrer"
           class="bg-white hover:border-slate-950 rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between gap-4 transition-all">
            <div class="space-y-1">
                <span class="font-mono text-xs font-bold text-amber-700 uppercase">KONSULTASI TEKNIS</span>
                <h3 class="text-sm sm:text-base font-black text-slate-900">Tanya Keluhan Mesin & Estimasi Part</h3>
                <p class="text-xs text-slate-600">Kirim gejala kendaraan Anda langsung ke admin teknis.</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-slate-950 text-amber-300 flex items-center justify-center shrink-0 font-black">→</span>
        </a>

        <a href="https://wa.me/{{ $waNumber }}?text={{ $waReschedule }}"
           target="_blank"
           rel="noopener noreferrer"
           class="bg-white hover:border-slate-950 rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between gap-4 transition-all">
            <div class="space-y-1">
                <span class="font-mono text-xs font-bold text-cyan-700 uppercase">PERUBAHAN JADWAL</span>
                <h3 class="text-sm sm:text-base font-black text-slate-900">Ajukan Ubah Jam / Tanggal Booking</h3>
                <p class="text-xs text-slate-600">Konfirmasi ulang slot pit atau sesi cuci Anda.</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-slate-950 text-cyan-300 flex items-center justify-center shrink-0 font-black">→</span>
        </a>
    </div>

    <div class="bg-white rounded-3xl p-6 md:p-8 border border-slate-200 shadow-sm space-y-4">
        <h2 class="text-lg sm:text-xl font-black text-slate-900">Pertanyaan yang Sering Diajukan (FAQ)</h2>

        <div class="divide-y divide-slate-200">
            <details class="py-4 group" open>
                <summary class="flex items-center justify-between gap-3 cursor-pointer text-sm sm:text-base font-extrabold text-slate-900 list-none">
                    <span>1. Bagaimana cara check-in saat tiba di bengkel?</span>
                    <span class="text-cyan-700 font-black text-lg">+</span>
                </summary>
                <p class="text-xs sm:text-sm text-slate-600 mt-2.5 leading-relaxed">
                    Cukup tunjukkan <strong>QR Code E-Ticket</strong> (atau gambar E-Ticket yang sudah diunduh ke galeri HP Anda) ke meja kasir. Kasir akan memindai kode tersebut untuk langsung menerbitkan Surat Perintah Kerja (SPK) ke mekanik.
                </p>
            </details>

            <details class="py-4 group">
                <summary class="flex items-center justify-between gap-3 cursor-pointer text-sm sm:text-base font-extrabold text-slate-900 list-none">
                    <span>2. Apakah harga di E-Ticket sudah termasuk biaya penggantian sparepart?</span>
                    <span class="text-cyan-700 font-black text-lg">+</span>
                </summary>
                <p class="text-xs sm:text-sm text-slate-600 mt-2.5 leading-relaxed">
                    Nominal pada E-Ticket merupakan estimasi jasa paket dasar. Jika saat inspeksi mekanik ditemukan komponen yang perlu diganti (seperti oli, filter, atau kampas rem), kasir akan mengonfirmasi harga sebelum pemasangan dan mencatatnya di <strong>Struk Digital</strong>.
                </p>
            </details>

            <details class="py-4 group">
                <summary class="flex items-center justify-between gap-3 cursor-pointer text-sm sm:text-base font-extrabold text-slate-900 list-none">
                    <span>3. Bagaimana jika saya ingin mengubah jam kedatangan booking?</span>
                    <span class="text-cyan-700 font-black text-lg">+</span>
                </summary>
                <p class="text-xs sm:text-sm text-slate-600 mt-2.5 leading-relaxed">
                    Klik kartu <strong>Ajukan Ubah Jam / Tanggal Booking</strong> di atas minimal 1 jam sebelum jadwal kedatangan agar slot pit Anda dapat disesuaikan tanpa hangus.
                </p>
            </details>

            <details class="py-4 group">
                <summary class="flex items-center justify-between gap-3 cursor-pointer text-sm sm:text-base font-extrabold text-slate-900 list-none">
                    <span>4. Di mana saya bisa melihat nota dan riwayat servis sebelumnya?</span>
                    <span class="text-cyan-700 font-black text-lg">+</span>
                </summary>
                <p class="text-xs sm:text-sm text-slate-600 mt-2.5 leading-relaxed">
                    Buka menu <strong>Riwayat Perawatan</strong> di navigasi portal pelanggan, lalu klik tombol <strong>Struk Digital</strong> pada transaksi terkait untuk melihat rincian nota atau mencetaknya ke PDF.
                </p>
            </details>
        </div>
    </div>
</div>
@endsection
