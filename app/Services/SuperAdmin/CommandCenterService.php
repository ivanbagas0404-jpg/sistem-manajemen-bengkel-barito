<?php

namespace App\Services\SuperAdmin;

use App\Http\Controllers\SuperAdmin\MonitoringController;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\SosReport;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Support\Str;

class CommandCenterService
{
    private static ?array $cachedSidebarTelemetry = null;

    /**
     * Telemetri ringan untuk sidebar SuperAdmin (tanpa query Schema/PRAGMA berulang).
     */
    public static function getSidebarTelemetry(): array
    {
        if (self::$cachedSidebarTelemetry !== null) {
            return self::$cachedSidebarTelemetry;
        }

        $pendingSos = 0;
        try {
            $pendingSos = SosReport::whereIn('status_resolusi', [
                'menunggu', 'pending', 'open', 'baru',
                'MENUNGGU', 'PENDING', 'OPEN', 'BARU',
            ])->count();
        } catch (\Throwable $e) {
            $pendingSos = 0;
        }

        $pendingPayment = 0;
        try {
            $pendingPayment = Transaksi::whereIn('payment_status', [
                'pending_verification', 'menunggu_verifikasi',
                'PENDING_VERIFICATION', 'MENUNGGU_VERIFIKASI',
            ])->count();
        } catch (\Throwable $e) {
            $pendingPayment = 0;
        }

        $workshopStatus = [
            'is_open'      => true,
            'status_label' => 'BENGKEL BUKA',
            'jadwal_text'  => '08:00 – 17:00 WIB',
        ];
        try {
            if (class_exists(MonitoringController::class)) {
                $workshopStatus = MonitoringController::evaluateOperatingStatus();
            }
        } catch (\Throwable $e) {
            // Fallback aman
        }

        self::$cachedSidebarTelemetry = [
            'pendingSos'     => $pendingSos,
            'pendingPayment' => $pendingPayment,
            'workshopStatus' => $workshopStatus,
        ];

        return self::$cachedSidebarTelemetry;
    }

    /**
     * Pencarian Global Real-Time (Ctrl+K) lintas Transaksi, Booking/Plat, Pengguna, dan Audit Log.
     */
    public function globalSearch(string $rawQuery): array
    {
        $q = trim($rawQuery);
        if (mb_strlen($q) < 2) {
            return [];
        }

        $term = '%' . $q . '%';
        $results = [];

        // 1. Transaksi & Invoice -> Langsung buka modal Inspeksi Forensik di Modul 06
        $transaksis = Transaksi::with(['booking.vehicle', 'booking.user'])
            ->where(function ($sub) use ($term) {
                $sub->where('invoice_number', 'like', $term)
                    ->orWhere('sender_name', 'like', $term)
                    ->orWhereHas('booking', function ($b) use ($term) {
                        $b->where('booking_code', 'like', $term)
                            ->orWhereHas('vehicle', fn ($v) => $v->where('plate_number', 'like', $term));
                    });
            })
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        foreach ($transaksis as $trx) {
            $plate = strtoupper((string) ($trx->booking?->vehicle?->plate_number ?? '-'));
            $cust  = $trx->booking?->user?->name ?? 'Walk-In';
            $nom   = 'Rp ' . number_format((int) ($trx->effective_total ?? 0), 0, ',', '.');
            $stat  = strtoupper((string) ($trx->effective_payment_status ?? 'UNPAID'));

            $results[] = [
                'category' => 'TRANSAKSI & INVOICE',
                'code'     => $trx->invoice_number ?? ('TRX #' . $trx->id),
                'title'    => "{$cust} ({$plate}) • {$nom}",
                'badge'    => $stat,
                'url'      => route('superadmin.transaksi', ['inspect' => $trx->id]),
            ];
        }

        // 2. Booking Aktif / Riwayat, Plat Nomor & Nama Pelanggan -> Modul 02 / 05
        $bookings = Booking::with(['vehicle', 'user'])
            ->where(function ($sub) use ($term) {
                $sub->where('booking_code', 'like', $term)
                    ->orWhereHas('vehicle', fn ($v) => $v->where('plate_number', 'like', $term)->orWhere('vehicle_name', 'like', $term))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
            })
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        foreach ($bookings as $bk) {
            $plate = strtoupper((string) ($bk->vehicle?->plate_number ?? '-'));
            $vName = $bk->vehicle?->vehicle_name ?? 'Kendaraan';
            $owner = $bk->user?->name ?? 'Pelanggan';

            $results[] = [
                'category' => 'TIKET BOOKING & ARMADA',
                'code'     => $bk->booking_code ?? ('BK #' . $bk->id),
                'title'    => "{$plate} — {$vName} ({$owner})",
                'badge'    => strtoupper((string) ($bk->status ?? 'PENDING')),
                'url'      => route('superadmin.monitoring', ['q' => $bk->booking_code]),
            ];
        }

        // 3. Pengguna (SuperAdmin, Kasir, Pelanggan) -> Modul 04
        $users = User::where(function ($sub) use ($term) {
                $sub->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term);
            })
            ->orderBy('name')
            ->limit(3)
            ->get();

        foreach ($users as $usr) {
            $results[] = [
                'category' => 'PENGGUNA & OPERATOR',
                'code'     => strtoupper((string) ($usr->role ?? 'CUSTOMER')),
                'title'    => "{$usr->name} ({$usr->email})",
                'badge'    => ($usr->is_active ?? true) ? 'AKTIF' : 'NONAKTIF',
                'url'      => route('superadmin.pengguna', ['search' => $usr->email]),
            ];
        }

        // 4. Jejak Audit Forensik -> Modul 07
        $logs = AuditLog::where(function ($sub) use ($term) {
                $sub->where('reference_code', 'like', $term)
                    ->orWhere('action', 'like', $term)
                    ->orWhere('reason', 'like', $term);
            })
            ->orderByDesc('created_at')
            ->limit(3)
            ->get();

        foreach ($logs as $log) {
            $results[] = [
                'category' => 'FORENSIC AUDIT LOG',
                'code'     => $log->action ?? 'SYSTEM_LOG',
                'title'    => ($log->reference_code ?? '-') . ' — ' . Str::limit((string) ($log->reason ?? ''), 48),
                'badge'    => strtoupper((string) ($log->risk_level ?? 'INFO')),
                'url'      => route('superadmin.laporan', ['search' => $log->reference_code ?: $log->action]),
            ];
        }

        return $results;
    }
}
