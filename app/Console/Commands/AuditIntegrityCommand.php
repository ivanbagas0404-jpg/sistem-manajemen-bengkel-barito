<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Transaksi;
use Illuminate\Console\Command;

class AuditIntegrityCommand extends Command
{
    protected $signature = 'barito:audit-integrity {--fix : Perbaiki otomatis anomali data yang ditemukan}';

    protected $description = 'Memindai dan membersihkan anomali integritas transaksi, verifikator, dan status booking';

    public function handle(): int
    {
        $fix = (bool) $this->option('fix');
        $issuesFound = 0;

        // 1. Cek Transaksi berstatus PAID namun nominal <= 0
        $zeroPaid = Transaksi::with('booking')
            ->where(function ($q) {
                $q->where('payment_status', 'paid')->orWhereNotNull('paid_at');
            })
            ->where('total_amount', '<=', 0)
            ->where('subtotal', '<=', 0)
            ->get();

        if ($zeroPaid->isNotEmpty()) {
            $issuesFound += $zeroPaid->count();
            $this->warn("Ditemukan {$zeroPaid->count()} transaksi berstatus PAID dengan nominal Rp 0:");
            foreach ($zeroPaid as $trx) {
                $this->line(" - {$trx->invoice_number} (Booking: " . ($trx->booking->booking_code ?? '-') . ")");
                if ($fix) {
                    $old = [
                        'payment_status' => $trx->payment_status,
                        'total_amount'   => $trx->total_amount,
                        'verified_by'    => $trx->verified_by,
                    ];
                    $trx->payment_status = 'unpaid';
                    $trx->paid_at        = null;
                    $trx->verified_by    = null;
                    $trx->verified_at    = null;
                    $trx->is_locked      = false;
                    $trx->saveQuietly();

                    AuditLog::record(
                        'REPAIR_ANOMALY_ZERO_PAID',
                        'Transaksi',
                        $trx->id,
                        $trx->invoice_number,
                        $old,
                        ['payment_status' => 'unpaid', 'is_locked' => false],
                        'Pembersihan otomatis transaksi Rp 0 berstatus paid via barito:audit-integrity'
                    );
                }
            }
        }

        // 2. Cek Transaksi dengan verified_by milik akun ber-role 'customer'
        $invalidVerifiers = Transaksi::with('verifier')
            ->whereNotNull('verified_by')
            ->get()
            ->filter(fn (Transaksi $t) => $t->verifier && strtolower(trim((string) $t->verifier->role)) === 'customer');

        if ($invalidVerifiers->isNotEmpty()) {
            $issuesFound += $invalidVerifiers->count();
            $this->warn("Ditemukan {$invalidVerifiers->count()} transaksi dengan verified_by milik akun Customer:");
            foreach ($invalidVerifiers as $trx) {
                $this->line(" - {$trx->invoice_number} (verified_by: {$trx->verifier->name})");
                if ($fix) {
                    $oldVerifier = $trx->verifier->name;
                    $trx->verified_by = null;
                    $trx->verified_at = null;
                    $trx->saveQuietly();

                    AuditLog::record(
                        'REPAIR_INVALID_VERIFIER',
                        'Transaksi',
                        $trx->id,
                        $trx->invoice_number,
                        ['verified_by' => $oldVerifier],
                        ['verified_by' => null],
                        'Penghapusan atribusi verifikator customer via barito:audit-integrity'
                    );
                }
            }
        }

        // 3. Cek Booking macet di waiting_approval padahal tidak ada item pending
        $stuckBookings = Booking::where('status', 'waiting_approval')
            ->whereDoesntHave('pendingPartItems')
            ->get();

        if ($stuckBookings->isNotEmpty()) {
            $issuesFound += $stuckBookings->count();
            $this->warn("Ditemukan {$stuckBookings->count()} booking macet di waiting_approval tanpa part pending.");
            if ($fix) {
                foreach ($stuckBookings as $bk) {
                    $bk->status = 'processing';
                    $bk->save();
                }
            }
        }

        if ($issuesFound === 0) {
            $this->info('OK: Tidak ditemukan anomali integritas data di seluruh sistem.');
        } elseif (!$fix) {
            $this->comment('Jalankan perintah dengan opsi --fix untuk memperbaiki seluruh anomali di atas secara otomatis.');
        } else {
            $this->info("SELESAI: {$issuesFound} anomali berhasil diperbaiki dan dicatat ke Forensic Audit Trail.");
        }

        return self::SUCCESS;
    }
}
