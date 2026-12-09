<?php

namespace App\Services\Kasir;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\SosReport;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SosReportService
{
    public function getRecentBookingsForSos(int $limit = 40): Collection
    {
        return Booking::with([
                'vehicle:id,plate_number,vehicle_name',
                'user:id,name',
                'transaksi:id,booking_id,invoice_number,payment_status',
            ])
            ->select(['id', 'user_id', 'kendaraan_id', 'booking_code', 'booking_type', 'status', 'created_at'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function getLatestReports(int $limit = 30): Collection
    {
        return SosReport::with([
                'user:id,name',
                'transaksi.booking.vehicle:id,plate_number,vehicle_name',
            ])
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function createReport(array $validated, User $kasirUser): SosReport
    {
        return DB::transaction(function () use ($validated, $kasirUser) {
            $transaksiId  = null;
            $ticketPrefix = '';
            $refCode      = null;

            if (!empty($validated['booking_id'])) {
                $booking = Booking::with(['vehicle:id,plate_number', 'transaksi:id,booking_id'])
                    ->select(['id', 'kendaraan_id', 'booking_code', 'booking_type'])
                    ->find((int) $validated['booking_id']);

                if ($booking) {
                    $transaksiId  = $booking->transaksi?->id;
                    $kode         = $booking->booking_code ?? ('TKT-' . $booking->id);
                    $plat         = strtoupper((string) ($booking->vehicle->plate_number ?? 'NON-PLAT'));
                    $jenis        = strtoupper((string) ($booking->booking_type ?? 'UMUM'));
                    $ticketPrefix = "[Tiket: {$kode} | Plat: {$plat} | Layanan: {$jenis}] ";
                    $refCode      = $kode;
                }
            }

            $finalKeterangan = $ticketPrefix . trim((string) $validated['keterangan_kasir']);

            $created = SosReport::create([
                'user_id'          => $kasirUser->id,
                'transaksi_id'     => $transaksiId,
                'jenis_error'      => $validated['jenis_error'],
                'keterangan_kasir' => $finalKeterangan,
                'status_resolusi'  => SosReport::STATUS_MENUNGGU,
                'tanggapan_owner'  => null,
            ]);

            $sosCode = $created->formatted_code;

            AuditLog::record(
                'KASIR_CREATE_SOS',
                'SosReport',
                $created->id,
                $refCode ?? $sosCode,
                null,
                [
                    'sos_code'    => $sosCode,
                    'jenis_error' => $validated['jenis_error'],
                    'status'      => SosReport::STATUS_MENUNGGU,
                ],
                "Kasir mengirim laporan darurat {$sosCode}: {$validated['jenis_error']}",
                $kasirUser->id
            );

            return $created;
        });
    }

    public function buildSyncPayload(?string $ifNoneMatch = null, int $limit = 30): array
    {
        // Query agregat ringan terlebih dahulu sebelum menghidrasi relasi Eloquent
        $summaryRows = SosReport::selectRaw('status_resolusi, COUNT(*) as agg, MAX(updated_at) as max_upd')
            ->groupBy('status_resolusi')
            ->get();

        $statusMap = $summaryRows->pluck('agg', 'status_resolusi');
        $menunggu  = (int) ($statusMap[SosReport::STATUS_MENUNGGU] ?? 0);
        $disetujui = (int) ($statusMap[SosReport::STATUS_DISETUJUI] ?? 0);
        $ditolak   = (int) ($statusMap[SosReport::STATUS_DITOLAK] ?? 0);

        $counts = [
            'menunggu'  => $menunggu,
            'disetujui' => $disetujui,
            'ditolak'   => $ditolak,
            'total'     => $menunggu + $disetujui + $ditolak,
        ];

        $latestUpd = (string) ($summaryRows->max('max_upd') ?? 'none');
        $etag      = '"' . md5(json_encode($counts) . '|' . $latestUpd) . '"';

        if ($ifNoneMatch !== null && trim($ifNoneMatch) === $etag) {
            return [
                'not_modified' => true,
                'etag'         => $etag,
            ];
        }

        $reports = SosReport::with(['user:id,name'])
            ->latest()
            ->limit($limit)
            ->get();

        $mapped = $reports->map(function (SosReport $rep) {
            return [
                'id'               => $rep->id,
                'code'             => $rep->formatted_code,
                'jenis_error'      => $rep->jenis_error,
                'keterangan_kasir' => $rep->keterangan_kasir,
                'status_resolusi'  => $rep->status_resolusi,
                'tanggapan_owner'  => $rep->tanggapan_owner,
                'pelapor'          => $rep->user->name ?? 'Kasir',
                'created_at_wib'   => $rep->created_at?->timezone('Asia/Jakarta')->format('d M Y • H:i') . ' WIB',
            ];
        })->values();

        return [
            'not_modified' => false,
            'etag'         => $etag,
            'data'         => [
                'counts'  => $counts,
                'reports' => $mapped,
            ],
        ];
    }
}
