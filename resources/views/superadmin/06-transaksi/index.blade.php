@extends('layouts.superadmin')

@section('title', '06. Manajemen Transaksi & Audit Lock')

@section('tutorial_title', '06. Manajemen Transaksi — Brankas Kasir & Audit Lock')
@section('tutorial_body')
    <p><strong>Halaman 06. Manajemen Transaksi</strong> adalah pusat kendali keuangan tertinggi yang menghubungkan POS Kasir, bukti pembayaran Portal Pelanggan, dan rekam jejak forensik Audit Log.</p>
    <ul class="list-disc pl-4 space-y-1.5 text-slate-700">
        <li><strong class="text-slate-900">Antrean Verifikasi Transfer/QRIS:</strong> Bukti mutasi yang diunggah pelanggan muncul otomatis di bagian atas untuk disahkan atau ditolak disertai alasan.</li>
        <li><strong class="text-slate-900">Sistem Penguncian Audit (Lock/Unlock):</strong> Transaksi lunas otomatis terkunci (<code>LOCKED</code>) agar tidak bisa dimanipulasi dari sisi kasir.</li>
        <li><strong class="text-slate-900">Koreksi Nominal Terkendali:</strong> Hanya aktif setelah transaksi di-<code>UNLOCK</code>, mewajibkan alasan audit, dan menyinkronkan nominal ke tiket pelanggan secara bersamaan.</li>
    </ul>
@endsection

@section('content')
    {{-- HERO COMMAND HEADER --}}
    <div class="lux-card rounded-2xl p-5 sm:p-6 mb-6 bg-white border border-slate-200/90 relative overflow-hidden">
        <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-gradient-to-b from-amber-500 via-emerald-500 to-indigo-600"></div>

        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 relative z-10">
            <div class="flex items-center gap-4">
                <div class="hidden sm:flex w-16 h-16 rounded-2xl bg-gradient-to-br from-slate-900 to-slate-800 text-amber-400 items-center justify-center shadow-md ring-2 ring-amber-400/80 shrink-0">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>

                <div>
                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-mono font-extrabold uppercase tracking-widest">
                        <span class="px-2.5 py-0.5 rounded-md bg-amber-500 text-slate-950 font-black shadow-2xs">MODULE 06</span>
                        <span class="text-slate-300">•</span>
                        <span class="text-amber-700">TREASURY VAULT, PAYMENT VERIFICATION & AUDIT LOCK</span>
                    </div>
                    <h1 class="font-hud text-2xl sm:text-4xl font-bold text-slate-900 tracking-wide mt-1 uppercase">
                        Manajemen Transaksi
                    </h1>
                    <p class="text-xs text-slate-600 mt-0.5 font-medium">
                        Verifikasi bukti pembayaran klien, inspeksi forensik rincian SPK/POS, kontrol kunci audit, dan koreksi nominal tersinkronisasi.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                {{-- Live Sync Status --}}
                <div class="inline-flex items-center gap-2.5 px-4 py-2.5 rounded-xl bg-emerald-50 border border-emerald-300 text-xs font-extrabold">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-500 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-600"></span>
                    </span>
                    <span class="font-mono text-emerald-700 tracking-wider">VAULT SYNC</span>
                    <span class="text-emerald-200">|</span>
                    <span id="trxLiveSyncTime" class="font-mono text-[11px] text-slate-900">{{ now('Asia/Jakarta')->format('H:i:s') }} WIB</span>
                </div>

                {{-- Export CSV --}}
                <a href="{{ route('superadmin.transaksi.export', request()->query()) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-amber-300 text-xs font-extrabold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Export Ledger CSV
                </a>

                {{-- Link Modul 07 --}}
                <a href="{{ route('superadmin.laporan') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white text-xs font-extrabold shadow-md shadow-amber-500/20 transition">
                    Jejak Audit (07) →
                </a>
            </div>
        </div>
    </div>

    {{-- 1. 6 KARTU KPI KEUANGAN & STATUS AUDIT --}}
    @include('superadmin.06-transaksi.partials._kpi-strip')

    {{-- 2. ANTREAN PRIORITAS VERIFIKASI BUKTI PEMBAYARAN ONLINE --}}
    @include('superadmin.06-transaksi.partials._verification-queue')

    {{-- 3. FILTER & PENCARIAN MULTIPARAMETER --}}
    @include('superadmin.06-transaksi.partials._filter-bar')

    {{-- 4. TABEL LEDGER TRANSAKSI FORENSIK --}}
    @include('superadmin.06-transaksi.partials._ledger-table')

    {{-- 5. MODAL INSPEKSI FORENSIK, REJECT, LOCK/UNLOCK & KOREKSI NOMINAL --}}
    @include('superadmin.06-transaksi.partials._modals')
@endsection

@push('scripts')
    @include('superadmin.06-transaksi.partials._scripts')
@endpush
