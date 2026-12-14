<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\DailyQuotaService;
use App\Services\Kasir\KasirCheckinService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ValidasiTiketController extends Controller
{
    public function __construct(
        private readonly KasirCheckinService $checkinService
    ) {}

    public function validasi(Request $request)
    {
        $tz              = defined(DailyQuotaService::class . '::TZ') ? DailyQuotaService::TZ : 'Asia/Jakarta';
        $appTz           = config('app.timezone', 'UTC');
        $nowWib          = Carbon::now($tz);
        $todayWib        = $nowWib->toDateString();
        $startOfTodayApp = $nowWib->copy()->startOfDay()->setTimezone($appTz);
        $endOfTodayApp   = $nowWib->copy()->endOfDay()->setTimezone($appTz);

        $rawAntrean = Booking::with([
                'vehicle:id,plate_number,vehicle_name,brand,jumlah_roda,color',
                'user:id,name,phone,phone_number,email',
                'layanan:id,nama_layanan,kategori,harga',
            ])
            ->whereIn('status', ['pending', 'checking'])
            ->where(function ($q) use ($todayWib, $startOfTodayApp, $endOfTodayApp) {
                $q->where('booking_date', $todayWib)
                    ->orWhereBetween('created_at', [$startOfTodayApp, $endOfTodayApp]);
            })
            ->orderBy('booking_time', 'asc')
            ->orderBy('created_at', 'asc')
            ->get();

        $selectedKode = $request->q ? strtoupper(trim((string) $request->q)) : null;
        $initialAktif = $selectedKode
            ? $rawAntrean->first(fn ($row) => strtoupper((string) $row->booking_code) === $selectedKode)
            : $rawAntrean->first();

        $console = $this->checkinService->prepareCheckinConsole(
            $rawAntrean,
            $initialAktif,
            $selectedKode
        );

        $semuaAntrean = $console['antreanList'];
        $dataAktif    = $console['dataAktif'];
        $searchedRec  = $console['searchedTicketRecord'];

        $tiketHangus   = null;
        $tiketInfoLain = null;

        if ($searchedRec && !$dataAktif) {
            $stLower = strtolower((string) $searchedRec->status);
            if (in_array($stLower, ['expired', 'hangus'], true)) {
                $tiketHangus = $searchedRec;
            } else {
                $tiketInfoLain = $searchedRec;
            }
        }

        return view('kasir.transaksi.validasi', compact(
            'semuaAntrean',
            'dataAktif',
            'tiketHangus',
            'tiketInfoLain'
        ));
    }
}
