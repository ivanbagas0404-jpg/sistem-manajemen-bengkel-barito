@extends('layouts.superadmin')

@section('title', '07. Laporan Keuangan & Forensic Audit Trail')

@section('tutorial_title', '07. Laporan Keuangan & Forensic Audit Trail')
@section('tutorial_body')
    <p><strong>Halaman 07. Laporan & Audit</strong> adalah pusat pembukuan eksekutif dan pengawasan forensik seluruh aktivitas sensitif sistem.</p>
    <ul class="list-disc pl-4 space-y-1.5 text-slate-700">
        <li><strong class="text-slate-900">Analitik Pendapatan & Grafik Tren:</strong> Memecah omzet berdasarkan metode bayar, kategori layanan, jenis roda, serta Jasa vs Sparepart.</li>
        <li><strong class="text-slate-900">Radar Rekonsiliasi Otomatis:</strong> Mendeteksi invoice lunas yang masih <code>UNLOCKED</code> atau selisih nominal antara tiket booking dan brankas transaksi.</li>
        <li><strong class="text-slate-900">Forensic Audit Trail (Immutable):</strong> Setiap pembukaan kunci, perubahan nominal, penolakan bukti, hingga ekspor laporan terekam permanen lengkap dengan perbandingan <em>Before vs After</em>.</li>
    </ul>
@endsection

@section('content')
    {{-- HERO COMMAND HEADER --}}
    <div class="lux-card rounded-2xl p-5 sm:p-6 mb-6 bg-white border border-slate-200/90 relative overflow-hidden">
        <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-gradient-to-b from-emerald-500 via-amber-500 to-rose-600"></div>

        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 relative z-10">
            <div class="flex items-center gap-4">
                <div class="hidden sm:flex w-16 h-16 rounded-2xl bg-gradient-to-br from-slate-900 to-slate-800 text-amber-400 items-center justify-center shadow-md ring-2 ring-amber-400/80 shrink-0">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>

                <div>
                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-mono font-extrabold uppercase tracking-widest">
                        <span class="px-2.5 py-0.5 rounded-md bg-emerald-600 text-white font-black shadow-2xs">MODULE 07</span>
                        <span class="text-slate-300">•</span>
                        <span class="text-amber-700">EXECUTIVE FINANCIAL ANALYTICS & FORENSIC AUDIT TRAIL</span>
                    </div>
                    <h1 class="font-hud text-2xl sm:text-4xl font-bold text-slate-900 tracking-wide mt-1 uppercase">
                        Laporan & Jejak Audit
                    </h1>
                    <p class="text-xs text-slate-600 mt-0.5 font-medium">
                        Periode Aktif: <strong class="text-slate-900 font-mono">{{ $periodLabel }}</strong> • Log Audit bersifat <span class="text-emerald-700 font-bold">Immutable (Anti-Hapus)</span>.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('superadmin.laporan.export', array_merge(request()->query(), ['mode' => 'print'])) }}"
                   target="_blank"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-amber-300 text-xs font-extrabold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Cetak Laporan / PDF
                </a>

                <a href="{{ route('superadmin.laporan.export', array_merge(request()->query(), ['mode' => 'financial_csv'])) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm transition">
                    CSV Keuangan
                </a>

                <a href="{{ route('superadmin.laporan.export', array_merge(request()->query(), ['mode' => 'audit_csv'])) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white text-xs font-extrabold shadow-sm transition">
                    CSV Audit Log
                </a>
            </div>
        </div>
    </div>

    {{-- 1. TOOLBAR FILTER PERIODE & AUDIT --}}
    @include('superadmin.07-laporan.partials._filter-toolbar')

    {{-- 2. RADAR ANOMALI REKONSILIASI --}}
    @include('superadmin.07-laporan.partials._reconciliation-alerts')

    {{-- 3. 6 KARTU KPI KEUANGAN & RISIKO AUDIT --}}
    @include('superadmin.07-laporan.partials._financial-kpi')

    {{-- 4. GRAFIK TREN HARIAN & KOMPOSISI PENDAPATAN --}}
    @include('superadmin.07-laporan.partials._revenue-analytics')

    {{-- 5. TABEL FORENSIC AUDIT TRAIL --}}
    @include('superadmin.07-laporan.partials._audit-trail-table')

    {{-- 6. MODAL INSPEKSI JSON DIFF (BEFORE VS AFTER) --}}
    @include('superadmin.07-laporan.partials._audit-diff-modal')
@endsection

@push('scripts')
    @include('superadmin.07-laporan.partials._scripts')
@endpush
