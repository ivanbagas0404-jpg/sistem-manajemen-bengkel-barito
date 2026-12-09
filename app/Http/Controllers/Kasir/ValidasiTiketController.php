<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\DailyQuotaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ValidasiTiketController extends Controller
{
    public function validasi(Request $request)
    {
        if (Cache::add('bookings_expire_overdue_lock', 1, 60)) {
            Booking::expireOverdueBookings();
        }

        $tz              = defined(DailyQuotaService::class . '::TZ') ? DailyQuotaService::TZ : 'Asia/Jakarta';
        $appTz           = config('app.timezone', 'UTC');
        $nowWib          = Carbon::now($tz);
        $todayWib        = $nowWib->toDateString();
        $startOfTodayApp = $nowWib->copy()->startOfDay()->setTimezone($appTz);
        $endOfTodayApp   = $nowWib->copy()->endOfDay()->setTimezone($appTz);

        // Cocokkan baik jadwal hari ini (booking_date) maupun tiket yang dibuat hari ini (WIB)
        $semuaAntrean = Booking::with(['vehicle', 'user'])
            ->whereIn('status', ['pending', 'checking'])
            ->where(function ($q) use ($todayWib, $startOfTodayApp, $endOfTodayApp) {
                $q->where('booking_date', $todayWib)
                    ->orWhereBetween('created_at', [$startOfTodayApp, $endOfTodayApp]);
            })
            ->orderBy('created_at', 'asc')
            ->get();

        foreach ($semuaAntrean as $item) {
            $item->setRelation('kendaraan', $item->vehicle);
        }

        $selectedKode = $request->q ? strtoupper(trim((string) $request->q)) : null;
        $dataAktif    = $selectedKode
            ? $semuaAntrean->first(fn ($row) => strtoupper((string) $row->booking_code) === $selectedKode)
            : $semuaAntrean->first();

        $tiketHangus = null;
        if ($selectedKode && !$dataAktif) {
            $tiketHangus = Booking::with(['vehicle', 'user'])
                ->where('booking_code', $selectedKode)
                ->whereIn('status', ['expired', 'Expired', 'EXPIRED', 'hangus', 'Hangus', 'HANGUS'])
                ->first();

            if ($tiketHangus) {
                $tiketHangus->setRelation('kendaraan', $tiketHangus->vehicle);
            }
        }

        return view('kasir.transaksi.validasi', compact('semuaAntrean', 'dataAktif', 'tiketHangus'));
    }
}
