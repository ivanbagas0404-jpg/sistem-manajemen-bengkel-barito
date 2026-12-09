<?php

use Illuminate\Support\Facades\Route;

// MIDDLEWARE
use App\Http\Middleware\EnsureCustomerRole;
use App\Http\Middleware\EnsureKasirRole;

// CONTROLLER AUTH & PUBLIK
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Auth\RegisteredUserController;

// CONTROLLER KASIR
use App\Http\Controllers\Kasir;
use App\Http\Controllers\Kasir\WalkInController;
use App\Http\Controllers\Kasir\ValidasiTiketController;
use App\Http\Controllers\Kasir\StatusPengerjaanController;
use App\Http\Controllers\Kasir\TransaksiController;
use App\Http\Controllers\Kasir\ReviewController;
use App\Http\Controllers\Kasir\SosReportController;

// CONTROLLER CUSTOMER
use App\Http\Controllers\Customer;
use App\Http\Controllers\Customer\AccountProfileController;
use App\Http\Controllers\Customer\ProfilController;
use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Customer\RiwayatController;

// CONTROLLER SUPER ADMIN
use App\Http\Controllers\SuperAdmin\KuotaHarianController;

// ==========================================
// HALAMAN UTAMA & ENDPOINT STATUS LIVE
// ==========================================
Route::get('/', [AuthController::class, 'landing'])->name('home');

Route::get('/api/workshop-status', [AuthController::class, 'workshopStatus'])
    ->name('workshop.status.live');

Route::get('/api/quota/live-status', [KuotaHarianController::class, 'liveStatus'])
    ->name('quota.live_status');

// ==========================================
// LOGIN & LOGOUT MULTI-GUARD (3 ROLE AKTIF BERSAMAAN)
// ==========================================
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ==========================================
// RUTE REGISTRASI PELANGGAN BARU
// ==========================================
Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');

// ==========================================
// RUTE KASIR (GUARD KASIR + JEMBATAN SUPERVISI SUPERADMIN)
// ==========================================
Route::prefix('kasir')
    ->middleware([EnsureKasirRole::class])
    ->group(function () {
        Route::get('/dashboard', [Kasir\DashboardController::class, 'index'])->name('kasir.dashboard');
        Route::get('/walk-in', [WalkInController::class, 'walkIn'])->name('kasir.walk_in');
        Route::post('/booking/store', [WalkInController::class, 'storeBooking'])->name('cashier.booking.store');
        Route::get('/validasi', [ValidasiTiketController::class, 'validasi'])->name('kasir.validasi');
        Route::get('/antrean', [StatusPengerjaanController::class, 'antrean'])->name('kasir.antrean');
        Route::post('/status/update', [StatusPengerjaanController::class, 'updateStatus'])->name('cashier.update.status');

        // Konsol Billing, Rincian Kerusakan, AI Smart SPK Scanner & Live Sync
        Route::get('/transaksi/detail/{kode}', [TransaksiController::class, 'detail'])->name('kasir.detail');
        Route::post('/transaksi/scan-spk', [TransaksiController::class, 'scanSpkImage'])->name('kasir.transaksi.scan_spk');
        Route::post('/transaksi/detail/{kode}/batch-items', [TransaksiController::class, 'storeBatchItems'])->name('kasir.transaksi.batch_items');
        Route::post('/transaksi/detail/{kode}/item', [TransaksiController::class, 'storeItem'])->name('kasir.transaksi.item.store');
        Route::patch('/transaksi/item/{item}', [TransaksiController::class, 'updateItem'])->name('kasir.transaksi.item.update');
        Route::delete('/transaksi/item/{item}', [TransaksiController::class, 'destroyItem'])->name('kasir.transaksi.item.destroy');
        Route::post('/transaksi/item/{item}/decide', [TransaksiController::class, 'decideItemManual'])->name('kasir.transaksi.item.decide');
        Route::get('/transaksi/detail/{kode}/sync', [TransaksiController::class, 'syncDetail'])->name('kasir.transaksi.sync');

        // Pembayaran POS, SPK & Struk Nota Lunas
        Route::get('/pembayaran', [TransaksiController::class, 'pembayaran'])->name('kasir.pembayaran');
        Route::get('/pembayaran/sync', [TransaksiController::class, 'syncPembayaran'])->name('kasir.pembayaran.sync');
        Route::post('/pembayaran/{kode}/reject-proof', [TransaksiController::class, 'rejectOnlinePayment'])->name('kasir.pembayaran.reject_proof');
        Route::get('/transaksi/spk', [TransaksiController::class, 'cetakSpk'])->name('kasir.spk');
        Route::get('/transaksi/struk/{kode}', [TransaksiController::class, 'struk'])->name('kasir.struk');

        // Pusat Laporan S.O.S & Live Sync Eskalasi ke SuperAdmin
        Route::get('/sos-report', [SosReportController::class, 'index'])->name('kasir.sos.index');
        Route::post('/sos-report', [SosReportController::class, 'store'])->name('kasir.sos.store');
        Route::get('/sos-report/sync', [SosReportController::class, 'sync'])->name('kasir.sos.sync');

        // Monitor Ulasan & Rating Pelanggan
        Route::get('/reviews', [ReviewController::class, 'index'])->name('kasir.reviews.index');
        Route::post('/reviews/{id}/reply', [ReviewController::class, 'reply'])->name('kasir.reviews.reply');
        Route::post('/reviews/{id}/featured', [ReviewController::class, 'toggleFeatured'])->name('kasir.reviews.featured');

        // Rute Kompatibilitas Item Lama (Akan diaudit bersama TransaksiController & View Kasir)
        Route::post('/service/add', [TransaksiController::class, 'addService'])->name('cashier.add.service');
        Route::patch('/item/{itemId}/price', [TransaksiController::class, 'updateItemPrice'])->name('cashier.item.update_price');
        Route::post('/item/{itemId}/respond-manual', [TransaksiController::class, 'respondPartManual'])->name('cashier.item.respond_manual');
        Route::delete('/item/{itemId}', [TransaksiController::class, 'removeItem'])->name('cashier.item.remove');
    });

// ==========================================
// RUTE PORTAL CUSTOMER (KHUSUS GUARD PELANGGAN)
// ==========================================
Route::prefix('customer')
    ->middleware(['auth:customer', EnsureCustomerRole::class])
    ->group(function () {
        // Dashboard, Live Sync & Pusat Bantuan
        Route::get('/dashboard', [Customer\DashboardController::class, 'index'])->name('customer.dashboard');
        Route::get('/dashboard/sync-active', [Customer\DashboardController::class, 'syncActiveBookings'])->name('customer.dashboard.sync');
        Route::get('/bantuan', [RiwayatController::class, 'bantuan'])->name('customer.bantuan');

        // Profil Akun Pelanggan (Data Registrasi & Edit Nama / Identitas)
        Route::get('/profil', [AccountProfileController::class, 'show'])->name('customer.profil');
        Route::put('/profil', [AccountProfileController::class, 'update'])->name('customer.profil.update');
        Route::put('/profil/password', [AccountProfileController::class, 'updatePassword'])->name('customer.profil.password');

        // Garasi Profil & Kendaraan (CRUD Penuh)
        Route::get('/garasi', [ProfilController::class, 'index'])->name('customer.garasi');
        Route::get('/garasi/tambah', [ProfilController::class, 'create'])->name('customer.kendaraan.create');
        Route::post('/garasi/simpan', [ProfilController::class, 'store'])->name('customer.kendaraan.store');
        Route::put('/garasi/{id}', [ProfilController::class, 'update'])->name('customer.kendaraan.update');
        Route::patch('/garasi/{id}/utama', [ProfilController::class, 'setPrimary'])->name('customer.kendaraan.primary');
        Route::delete('/garasi/{id}', [ProfilController::class, 'destroy'])->name('customer.kendaraan.destroy');

        // Pilih Layanan & Booking Jadwal (Direct A -> C tanpa HTTP 302 Redirect)
        Route::get('/layanan', [BookingController::class, 'layanan'])->name('customer.layanan');
        Route::get('/booking/layanan', [BookingController::class, 'layanan'])->name('customer.booking.layanan');
        Route::get('/booking/jadwal', [BookingController::class, 'jadwal'])->name('customer.booking.jadwal');
        Route::post('/booking/simpan', [BookingController::class, 'store'])->name('customer.booking.store');
        Route::get('/booking/sukses/{kode}', [BookingController::class, 'sukses'])->name('customer.booking.sukses');
        Route::get('/booking/tiket-cuci/{kode}', [BookingController::class, 'tiketCuci'])->name('customer.booking.tiket_cuci');

        // Riwayat Perawatan & Struk Digital
        Route::get('/riwayat', [RiwayatController::class, 'index'])->name('customer.riwayat');
        Route::get('/riwayat/struk/{kodeBooking}', [RiwayatController::class, 'struk'])->name('customer.riwayat.struk');

        // Keputusan Pelanggan atas Temuan Sparepart Mekanik
        Route::post('/booking/{kode}/part-decision', [Customer\DashboardController::class, 'respondPartDecision'])->name('customer.booking.part_decision');

        // Konfirmasi Pembayaran Online oleh Pelanggan (QRIS BRI / ShopeePay)
        Route::post('/booking/{kode}/confirm-online-payment', [Customer\DashboardController::class, 'confirmOnlinePayment'])->name('customer.booking.confirm_online_payment');

        // Kirim Penilaian & Ulasan Layanan ke Dashboard Kasir
        Route::post('/booking/{kode}/review', [Customer\DashboardController::class, 'storeReview'])->name('customer.booking.review');
    });

// ==========================================
// RUTE MODULAR SUPER ADMIN
// ==========================================
require __DIR__ . '/superadmin.php';
