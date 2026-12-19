<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\Transaksi\RejectPaymentRequest;
use App\Http\Requests\SuperAdmin\Transaksi\ToggleLockTransaksiRequest;
use App\Http\Requests\SuperAdmin\Transaksi\UpdateNominalTransaksiRequest;
use App\Http\Requests\SuperAdmin\Transaksi\VerifyPaymentRequest;
use App\Models\AuditLog;
use App\Models\Transaksi;
use App\Services\SuperAdmin\TransaksiCommandService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class TransaksiController extends Controller
{
    public function __construct(
        private readonly TransaksiCommandService $service
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only([
            'q',
            'payment_status',
            'payment_method',
            'lock_state',
            'date_from',
            'date_to',
        ]);

        if ($request->wantsJson() || $request->boolean('live')) {
            return response()->json($this->service->buildLiveTelemetry($filters));
        }

        $payload              = $this->service->getPagePayload($filters);
        $payload['inspectId'] = $request->integer('inspect') ?: null;

        return view('superadmin.06-transaksi.index', $payload);
    }

    public function detail(Request $request, Transaksi $transaksi)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'   => true,
                'data' => $this->service->buildForensicDetail($transaksi),
            ]);
        }

        return redirect()->route('superadmin.transaksi', ['inspect' => $transaksi->id]);
    }

    public function verifyPayment(VerifyPaymentRequest $request, Transaksi $transaksi)
    {
        try {
            $this->service->verifyPayment($transaksi, $request->validated('verification_note'));

            return redirect()
                ->back()
                ->with('success', "Pembayaran invoice {$transaksi->invoice_number} sah diverifikasi, lunas, dan terkunci dalam brankas audit.");
        } catch (RuntimeException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    public function rejectPayment(RejectPaymentRequest $request, Transaksi $transaksi)
    {
        try {
            $this->service->rejectPayment($transaksi, $request->validated('rejection_reason'));

            return redirect()
                ->back()
                ->with('success', "Bukti pembayaran invoice {$transaksi->invoice_number} ditolak. Status dikembalikan agar pelanggan mengunggah ulang bukti valid.");
        } catch (RuntimeException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    public function unlock(ToggleLockTransaksiRequest $request, Transaksi $transaksi)
    {
        try {
            $this->service->unlock($transaksi, $request->validated('reason'));

            return redirect()
                ->back()
                ->with('success', "Kunci audit invoice {$transaksi->invoice_number} dibuka sementara. Anda kini dapat melakukan koreksi nominal.");
        } catch (RuntimeException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    public function lock(ToggleLockTransaksiRequest $request, Transaksi $transaksi)
    {
        try {
            $this->service->lock($transaksi, $request->validated('reason'));

            return redirect()
                ->back()
                ->with('success', "Invoice {$transaksi->invoice_number} telah dikunci kembali (LOCKED) dan tercatat di Audit Log.");
        } catch (RuntimeException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    public function updateNominal(UpdateNominalTransaksiRequest $request, Transaksi $transaksi)
    {
        try {
            $updated = $this->service->updateNominal($transaksi, $request->validated());

            return redirect()
                ->back()
                ->with('success', "Nominal invoice {$updated->invoice_number} berhasil dikoreksi ke Rp " . number_format($updated->total_amount, 0, ',', '.') . " dan tersinkron ke tiket pelanggan.");
        } catch (RuntimeException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    public function export(Request $request)
    {
        $filters = $request->only([
            'q',
            'payment_status',
            'payment_method',
            'lock_state',
            'date_from',
            'date_to',
        ]);

        $totalRows = Transaksi::filter($filters)->count();
        $actorId   = Auth::guard('superadmin')->id() ?? Auth::id();

        AuditLog::record(
            'EXPORT_LEDGER_TRANSAKSI',
            'Transaksi',
            null,
            'CSV-LEDGER',
            null,
            ['total_rows' => $totalRows, 'filters' => array_filter($filters)],
            'SuperAdmin mengekspor CSV ledger transaksi (' . $totalRows . ' baris)',
            $actorId
        );

        $exportQuery = Transaksi::with([
                'booking:id,booking_code,user_id,kendaraan_id,total_price',
                'booking.vehicle:id,plate_number,vehicle_name',
                'booking.user:id,name',
                'verifier:id,name',
            ])
            ->filter($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $filename = 'ledger-transaksi-autobarito-' . now(TransaksiCommandService::TZ)->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($exportQuery) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'No Invoice',
                'Kode Booking',
                'Waktu Transaksi (WIB)',
                'Pelanggan',
                'Plat Nomor',
                'Unit Kendaraan',
                'Metode Bayar',
                'Status Bayar',
                'Subtotal (Rp)',
                'Pajak (Rp)',
                'Total Akhir (Rp)',
                'Diterima (Rp)',
                'Kembalian (Rp)',
                'Status Kunci Audit',
                'Diverifikasi Oleh',
            ]);

            $exportQuery->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $trx) {
                    $lockLabel = $trx->is_locked === null
                        ? ($trx->effective_payment_status === 'paid' ? 'LOCKED' : 'OPEN')
                        : ($trx->is_locked ? 'LOCKED' : 'UNLOCKED');

                    fputcsv($out, [
                        $this->sanitizeCsvCell($trx->invoice_number ?? '-'),
                        $this->sanitizeCsvCell($trx->booking?->booking_code ?? '-'),
                        optional($trx->created_at)->timezone(TransaksiCommandService::TZ)->format('Y-m-d H:i:s') ?? '-',
                        $this->sanitizeCsvCell($trx->booking?->user?->name ?? 'Pelanggan'),
                        $this->sanitizeCsvCell($trx->booking?->vehicle?->plate_number ?? '-'),
                        $this->sanitizeCsvCell($trx->booking?->vehicle?->vehicle_name ?? '-'),
                        strtoupper((string) ($trx->payment_method ?? 'cash')),
                        strtoupper($trx->effective_payment_status),
                        (int) $trx->subtotal,
                        (int) $trx->tax_amount,
                        $trx->effective_total,
                        (int) $trx->amount_received,
                        (int) $trx->change_amount,
                        $lockLabel,
                        $this->sanitizeCsvCell($trx->verifier?->name ?? '-'),
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) $value;
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }
}
