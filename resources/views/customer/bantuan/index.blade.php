@extends('layouts.customer')
@section('title', 'Pusat Bantuan & Kontak Bengkel')

@section('content')
@php
    $waNumber = '6282110744982';
    $defaultPlate = $vehicles->first()->plate_number ?? '-';
    $bookingInfo = $activeBooking ? " (Kode Booking: {$activeBooking->booking_code})" : '';
    $waMessage = rawurlencode("Halo Admin Auto Barito Garage, saya {$user->name} (Unit: {$defaultPlate}){$bookingInfo}. Saya butuh bantuan terkait layanan bengkel.");
@endphp

<div class="max-w-5xl mx-auto space-y-6 pb-10">

    <!-- HERO PUSAT BANTUAN -->
    <div class="bg-gradient-to-br from-[#0A0F1C] via-[#111827] to-[#0E1726] rounded-3xl p-6 md:p-8 text-white border border-slate-800 relative overflow-hidden">
        <div class="absolute -right-20 -bottom-20 w-72 h-72 bg-emerald-500/15 blur-3xl rounded-full pointer-events-none"></div>
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2 max-w-xl">
                <span class="inline-block px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 font-mono text-[10px] font-black uppercase tracking-widest">
                    CUSTOMER SUPPORT & EMERGENCY PIT LINE
                </span>
                <h1 class="text-2xl md:text-3xl font-black tracking-tight">Pusat Bantuan Auto Barito Garage</h1>
                <p class="text-xs md:text-sm text-slate-300 leading-relaxed">
                    Butuh konsultasi keluhan mesin, perubahan jadwal booking, atau bantuan darurat di jalan area Yogyakarta & Bantul? Hubungi tim kami langsung.
                </p>
            </div>

            <a href="https://wa.me/{{ $waNumber }}?text={{ $waMessage }}"
               target="_blank"
               class="px-6 py-4 rounded-2xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs uppercase tracking-wider shadow-lg shadow-emerald-500/25 flex items-center justify-center gap-2.5 shrink-0 transition-transform active:scale-95">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824z"/></svg>
                Chat WhatsApp Kasir Sekarang
            </a>
        </div>
    </div>

    <!-- KARTU INFO LOKASI & JAM OPERASIONAL -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm space-y-1.5">
            <span class="text-[10px] font-extrabold text-cyan-700 uppercase tracking-wider">Alamat Bengkel Utama</span>
            <h3 class="text-sm font-extrabold text-slate-900">Auto Barito Garage Bantul</h3>
            <p class="text-xs text-slate-600 leading-relaxed">Jl. Imogiri Timur KM 7.5, Nglebeng, Tamanan, Banguntapan, Bantul, Yogyakarta.</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm space-y-1.5">
            <span class="text-[10px] font-extrabold text-cyan-700 uppercase tracking-wider">Jam Operasional Pit</span>
            <h3 class="text-sm font-extrabold text-slate-900">Senin – Minggu (08.00 – 17.00 WIB)</h3>
            <p class="text-xs text-slate-600 leading-relaxed">Check-in booking disarankan 15 menit sebelum jadwal pit agar antrean tetap terjaga.</p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm space-y-1.5">
            <span class="text-[10px] font-extrabold text-cyan-700 uppercase tracking-wider">Hotline & Konsultasi</span>
            <h3 class="text-sm font-extrabold text-slate-900 font-mono">0821-1074-4982</h3>
            <p class="text-xs text-slate-600 leading-relaxed">Layanan konsultasi estimasi sparepart, servis diesel/bensin, dan cuci hidrolik.</p>
        </div>
    </div>

    <!-- PERTANYAAN UMUM (FAQ) -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-slate-200 shadow-sm space-y-4">
        <h2 class="text-lg font-black text-slate-900">Pertanyaan yang Sering Diajukan (FAQ)</h2>

        <div class="divide-y divide-slate-100">
            <details class="py-4 group" open>
                <summary class="flex items-center justify-between cursor-pointer text-sm font-extrabold text-slate-800 list-none">
                    <span>1. Bagaimana cara check-in saat tiba di bengkel?</span>
                    <span class="text-cyan-600 font-black">+</span>
                </summary>
                <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                    Cukup tunjukkan <strong>QR Code E-Ticket</strong> (atau gambar E-Ticket yang sudah diunduh ke galeri HP Anda) ke meja kasir. Kasir akan memindai kode tersebut untuk langsung menerbitkan SPK ke mekanik.
                </p>
            </details>

            <details class="py-4 group">
                <summary class="flex items-center justify-between cursor-pointer text-sm font-extrabold text-slate-800 list-none">
                    <span>2. Apakah harga di E-Ticket sudah termasuk biaya penggantian sparepart?</span>
                    <span class="text-cyan-600 font-black">+</span>
                </summary>
                <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                    Nominal pada E-Ticket merupakan estimasi jasa paket dasar. Jika saat inspeksi mekanik ditemukan komponen yang perlu diganti (seperti oli, filter, atau kampas rem), kasir akan mengonfirmasi harga sebelum pemasangan dan mencatatnya di <strong>Struk Digital</strong>.
                </p>
            </details>

            <details class="py-4 group">
                <summary class="flex items-center justify-between cursor-pointer text-sm font-extrabold text-slate-800 list-none">
                    <span>3. Bagaimana jika saya ingin mengubah jam kedatangan booking?</span>
                    <span class="text-cyan-600 font-black">+</span>
                </summary>
                <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                    Klik tombol <strong>Chat WhatsApp Kasir Sekarang</strong> di bagian atas halaman ini dengan menyebutkan Kode Booking Anda minimal 1 jam sebelum jadwal kedatangan.
                </p>
            </details>

            <details class="py-4 group">
                <summary class="flex items-center justify-between cursor-pointer text-sm font-extrabold text-slate-800 list-none">
                    <span>4. Di mana saya bisa melihat nota dan garansi servis sebelumnya?</span>
                    <span class="text-cyan-600 font-black">+</span>
                </summary>
                <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                    Buka menu <strong>Riwayat Perawatan</strong> di sidebar portal pelanggan, lalu klik tombol <strong>Struk Digital</strong> pada transaksi terkait untuk melihat rincian nota atau mencetaknya ke PDF.
                </p>
            </details>
        </div>
    </div>
</div>
@endsection
