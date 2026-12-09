<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\Laporan\FilterLaporanAuditRequest;
use App\Models\AuditLog;
use App\Services\SuperAdmin\LaporanAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LaporanAuditController extends Controller
{
    public function __construct(
        private readonly LaporanAuditService $service
    ) {}

    public function index(FilterLaporanAuditRequest $request)
    {
        $filters = $request->resolvedFilters();
        $payload = $this->service->buildFullPayload($filters);

        return view('superadmin.07-laporan.index', $payload);
    }

    public function auditDetail(Request $request, AuditLog $auditLog)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok'   => true,
                'data' => $this->service->buildAuditDetailPayload($auditLog),
            ]);
        }

        return redirect()->route('superadmin.laporan', ['search' => $auditLog->reference_code]);
    }

    public function export(FilterLaporanAuditRequest $request)
    {
        $filters = $request->resolvedFilters();
        $mode    = strtolower((string) $request->input('mode', 'financial_csv'));
        $payload = $this->service->buildFullPayload($filters);
        $actorId = Auth::guard('superadmin')->id() ?? Auth::id();

        AuditLog::record(
            'EXPORT_LAPORAN',
            'LaporanAudit',
            null,
            strtoupper($mode),
            null,
            [
                'mode'      => $mode,
                'date_from' => $filters['date_from'],
                'date_to'   => $filters['date_to'],
            ],
            'Ekspor laporan keuangan / jejak audit oleh SuperAdmin',
            $actorId
        );

        // Mode 1: Tampilan Cetak Formal / Save PDF Eksekutif
        if ($mode === 'print') {
            $printView = view()->exists('superadmin.07-laporan.partials.print-report')
                ? 'superadmin.07-laporan.partials.print-report'
                : 'superadmin.07-laporan.print-report';

            return view($printView, $payload);
        }

        // Mode 2: CSV Forensic Audit Trail
        if ($mode === 'audit_csv') {
            $logs     = AuditLog::with('user:id,name')->filter($filters)->orderByDesc('created_at')->get();
            $filename = 'forensic-audit-trail-autobarito-' . now(LaporanAuditService::TZ)->format('Y-m-d-His') . '.csv';

            return response()->streamDownload(function () use ($logs) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, [
                    'ID Log',
                    'Waktu (WIB)',
                    'Tingkat Risiko',
                    'Aksi',
                    'Aktor Pelaksana',
                    'Target Modul',
                    'Kode Referensi',
                    'Alasan / Keterangan',
                    'Nilai Sebelum (JSON)',
                    'Nilai Sesudah (JSON)',
                    'IP Address',
                ]);

                foreach ($logs as $log) {
                    fputcsv($out, [
                        $log->id,
                        optional($log->created_at)->timezone(LaporanAuditService::TZ)->format('Y-m-d H:i:s'),
                        $log->risk_level,
                        $log->action,
                        $log->user->name ?? 'System',
                        ($log->target_type ?? '-') . ($log->target_id ? " #{$log->target_id}" : ''),
                        $log->reference_code ?? '-',
                        $log->reason ?? '-',
                        $log->old_values ? json_encode($log->old_values, JSON_UNESCAPED_UNICODE) : '-',
                        $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : '-',
                        $log->ip_address ?? '-',
                    ]);
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        // Mode 3 (Default): CSV Rekapitulasi Keuangan Sah
        $rows     = $payload['paidTransactions'];
        $filename = 'laporan-keuangan-autobarito-' . now(LaporanAuditService::TZ)->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'No Invoice',
                'Kode Booking',
                'Tanggal & Jam (WIB)',
                'Pelanggan',
                'Plat Nomor',
                'Jenis Layanan',
                'Metode Bayar',
                'Subtotal (Rp)',
                'Pajak (Rp)',
                'Total Sah (Rp)',
                'Status Kunci Audit',
                'Diverifikasi Oleh',
            ]);

            foreach ($rows as $trx) {
                fputcsv($out, [
                    $trx->invoice_number ?? '-',
                    $trx->booking->booking_code ?? '-',
                    optional($trx->created_at)->timezone(LaporanAuditService::TZ)->format('Y-m-d H:i:s'),
                    $trx->booking->user->name ?? 'Pelanggan',
                    $trx->booking->vehicle->plate_number ?? '-',
                    $trx->booking->booking_type ?? '-',
                    strtoupper((string) ($trx->payment_method ?? 'CASH')),
                    (int) $trx->subtotal,
                    (int) $trx->tax_amount,
                    $trx->effective_total,
                    ($trx->is_locked ?? true) ? 'LOCKED' : 'UNLOCKED',
                    $trx->verifier->name ?? '-',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
