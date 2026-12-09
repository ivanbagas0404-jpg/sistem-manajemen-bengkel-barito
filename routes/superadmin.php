<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureSuperAdminRole;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\GlobalSearchController;
use App\Http\Controllers\SuperAdmin\MonitoringController;
use App\Http\Controllers\SuperAdmin\KuotaHarianController;
use App\Http\Controllers\SuperAdmin\PenggunaController;
use App\Http\Controllers\SuperAdmin\KendaraanController;
use App\Http\Controllers\SuperAdmin\TransaksiController;
use App\Http\Controllers\SuperAdmin\LaporanAuditController;
use App\Http\Controllers\Kasir\TransaksiController as KasirTransaksiController;

Route::prefix('superadmin')
    ->middleware(['auth:superadmin', EnsureSuperAdminRole::class])
    ->name('superadmin.')
    ->group(function () {

        Route::redirect('/', '/superadmin/dashboard');
        Route::get('/global-search', GlobalSearchController::class)->name('global_search');

        // 01. Dashboard Eksekutif
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/export-harian', [DashboardController::class, 'exportHarian'])->name('dashboard.export');

        // 02. Monitoring Aktivitas (Pit, Wash Bay, SPK Live, S.O.S, Template SPK & Jam Operasional)
        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring');
        Route::post('/monitoring/sos/{sos}/resolve', [MonitoringController::class, 'resolveSos'])->name('monitoring.sos.resolve');
        Route::post('/monitoring/booking/{booking}/status', [MonitoringController::class, 'updateBookingStatus'])->name('monitoring.booking.status');
        Route::put('/monitoring/booking/{booking}/spk', [MonitoringController::class, 'updateSpk'])->name('monitoring.booking.spk_update');
        Route::get('/monitoring/booking/{booking}/spk-print', [MonitoringController::class, 'printSpk'])->name('monitoring.booking.spk_print');
        Route::put('/monitoring/spk-template', [MonitoringController::class, 'updateSpkTemplate'])->name('monitoring.spk_template.update');
        Route::put('/monitoring/operating-hours', [MonitoringController::class, 'updateOperatingHours'])->name('monitoring.hours.update');

        // 03. Kuota Harian Dinamis, Hari Libur, Analisa Evaluasi 1 Bulan & Cetak PDF
        Route::get('/kuota', [KuotaHarianController::class, 'index'])->name('kuota');
        Route::get('/kuota/live-status', [KuotaHarianController::class, 'liveStatus'])->name('kuota.live_status');
        Route::get('/kuota/impact-check', [KuotaHarianController::class, 'checkDateImpact'])->name('kuota.impact_check');
        Route::get('/kuota/history-detail', [KuotaHarianController::class, 'historyDetail'])->name('kuota.history_detail');
        Route::get('/kuota/export-pdf', [KuotaHarianController::class, 'exportMonthlyPdf'])->name('kuota.export_pdf');
        Route::post('/kuota/global', [KuotaHarianController::class, 'updateGlobal'])->name('kuota.global');
        Route::post('/kuota/date', [KuotaHarianController::class, 'updateDate'])->name('kuota.date');
        Route::post('/kuota/holiday', [KuotaHarianController::class, 'storeHoliday'])->name('kuota.holiday');
        // Alias kompatibilitas rute kuota lama
        Route::post('/kuota/store', [KuotaHarianController::class, 'updateDate'])->name('kuota.store');
        Route::put('/kuota/default', [KuotaHarianController::class, 'updateGlobal'])->name('kuota.default');
        Route::patch('/kuota/{kuota}/toggle', [KuotaHarianController::class, 'toggleOpen'])->name('kuota.toggle');
        Route::delete('/kuota/{kuota}', [KuotaHarianController::class, 'destroy'])->name('kuota.destroy');

        // 04. Data Pengguna (SuperAdmin, Kasir & Pelanggan)
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna');
        Route::get('/pengguna/export', [PenggunaController::class, 'export'])->name('pengguna.export');
        Route::get('/pengguna/{user}/dossier', [PenggunaController::class, 'dossier'])->name('pengguna.dossier');
        Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
        Route::put('/pengguna/{user}', [PenggunaController::class, 'update'])->name('pengguna.update');
        Route::patch('/pengguna/{user}/toggle-status', [PenggunaController::class, 'toggleStatus'])->name('pengguna.toggle_status');
        Route::patch('/pengguna/{user}/reset-password', [PenggunaController::class, 'resetPassword'])->name('pengguna.reset_password');
        Route::delete('/pengguna/{user}', [PenggunaController::class, 'destroy'])->name('pengguna.destroy');

        // 05. Data Kendaraan & Master Tipe Kendaraan
        Route::get('/kendaraan', [KendaraanController::class, 'index'])->name('kendaraan');
        Route::get('/kendaraan/export', [KendaraanController::class, 'export'])->name('kendaraan.export');
        Route::post('/kendaraan/auto-map', [KendaraanController::class, 'autoMap'])->name('kendaraan.auto_map');
        Route::post('/kendaraan/ai-decode', [KendaraanController::class, 'aiDecode'])->name('kendaraan.ai_decode');
        Route::post('/kendaraan/ai-enrich-fleet', [KendaraanController::class, 'aiEnrichFleet'])->name('kendaraan.ai_enrich_fleet');
        Route::post('/kendaraan/upload-3d-model', [KendaraanController::class, 'upload3dModel'])->name('kendaraan.upload_3d');
        Route::post('/kendaraan/{kendaraan}/quick-visual-sync', [KendaraanController::class, 'quickVisualSync'])->name('kendaraan.quick_visual_sync');
        Route::get('/kendaraan/{kendaraan}/history', [KendaraanController::class, 'history'])->name('kendaraan.history');
        Route::post('/kendaraan', [KendaraanController::class, 'store'])->name('kendaraan.store');
        Route::put('/kendaraan/{kendaraan}', [KendaraanController::class, 'update'])->name('kendaraan.update');
        Route::delete('/kendaraan/{kendaraan}', [KendaraanController::class, 'destroy'])->name('kendaraan.destroy');

        // Sub-manajemen Master Tipe Kendaraan (Tarif POS)
        Route::post('/kendaraan/tipe/seed-presets', [KendaraanController::class, 'seedStandardTipes'])->name('kendaraan.tipe.seed');
        Route::post('/kendaraan/tipe', [KendaraanController::class, 'storeTipe'])->name('kendaraan.tipe.store');
        Route::put('/kendaraan/tipe/{tipeKendaraan}', [KendaraanController::class, 'updateTipe'])->name('kendaraan.tipe.update');
        Route::delete('/kendaraan/tipe/{tipeKendaraan}', [KendaraanController::class, 'destroyTipe'])->name('kendaraan.tipe.destroy');

        // 06. Manajemen Transaksi, Verifikasi Pembayaran & Audit Lock Override
        Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi');
        Route::get('/transaksi/export', [TransaksiController::class, 'export'])->name('transaksi.export');
        Route::get('/transaksi/struk/{kode}', [KasirTransaksiController::class, 'struk'])->name('transaksi.struk');
        Route::get('/transaksi/{transaksi}/detail', [TransaksiController::class, 'detail'])->name('transaksi.detail');
        Route::post('/transaksi/{transaksi}/verify-payment', [TransaksiController::class, 'verifyPayment'])->name('transaksi.verify_payment');
        Route::post('/transaksi/{transaksi}/reject-payment', [TransaksiController::class, 'rejectPayment'])->name('transaksi.reject_payment');
        Route::post('/transaksi/{transaksi}/unlock', [TransaksiController::class, 'unlock'])->name('transaksi.unlock');
        Route::post('/transaksi/{transaksi}/lock', [TransaksiController::class, 'lock'])->name('transaksi.lock');
        Route::put('/transaksi/{transaksi}/update-nominal', [TransaksiController::class, 'updateNominal'])->name('transaksi.update_nominal');

        // 07. Laporan Pendapatan & Forensic Audit Trail
        Route::get('/laporan', [LaporanAuditController::class, 'index'])->name('laporan');
        Route::get('/laporan/audit/{auditLog}', [LaporanAuditController::class, 'auditDetail'])->name('laporan.audit_detail');
        Route::get('/laporan/export', [LaporanAuditController::class, 'export'])->name('laporan.export');
    });
