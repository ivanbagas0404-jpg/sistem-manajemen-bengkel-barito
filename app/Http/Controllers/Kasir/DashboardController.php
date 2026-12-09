<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\MonitoringController;
use App\Models\Booking;
use App\Services\DailyQuotaService;
use App\Services\WorkshopTelemetryService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $tz       = defined(DailyQuotaService::class . '::TZ') ? DailyQuotaService::TZ : 'Asia/Jakarta';
        $appTz    = config('app.timezone', 'UTC');
        $nowWib   = Carbon::now($tz);
        $todayStr = $nowWib->toDateString();

        $startOfTodayApp = $nowWib->copy()->startOfDay()->setTimezone($appTz);
        $endOfTodayApp   = $nowWib->copy()->endOfDay()->setTimezone($appTz);

        $isJsonFeed = $request->boolean('market_feed') || $request->wantsJson();

        $activeStatuses = [
            'pending',
            'checking',
            'confirmed',
            'checked_in',
            'processing',
            'in_progress',
            'working',
            'waiting_approval',
            'waiting_payment',
            'ready',
        ];

        $baseQuery = Booking::where(function ($q) use ($startOfTodayApp, $endOfTodayApp, $todayStr, $activeStatuses) {
            $q->whereBetween('created_at', [$startOfTodayApp, $endOfTodayApp])
                ->orWhere('booking_date', $todayStr)
                ->orWhereIn('status', $activeStatuses);
        });

        // Jalur Cepat JSON: Hindari eager-loading 5 relasi berat saat live auto-refresh
        $tiketHariIni = $isJsonFeed
            ? (clone $baseQuery)->select(['id', 'status'])->get()
            : (clone $baseQuery)
                ->with(['vehicle', 'user', 'layanan', 'items', 'transaksi'])
                ->orderByDesc('created_at')
                ->get();

        $countInProgress = $tiketHariIni->whereIn('status', ['processing', 'in_progress', 'working'])->count();
        $countHoldQueue  = $tiketHariIni->whereIn('status', ['pending', 'checking', 'confirmed', 'checked_in', 'waiting_approval'])->count();
        $countReadyToPay = $tiketHariIni->whereIn('status', ['waiting_payment', 'ready'])->count();
        $countCompleted  = $tiketHariIni->whereIn('status', ['completed', 'paid', 'finished'])->count();
        $countSos        = $tiketHariIni->whereIn('status', ['cancelled', 'batal'])->count();

        $quotaSummary    = WorkshopTelemetryService::getLiveQuotaSummary($todayStr);
        $workshopStatus  = MonitoringController::evaluateOperatingStatus();
        $reviewSummary   = WorkshopTelemetryService::getReviewSummary();
        $marketAnalytics = WorkshopTelemetryService::getMarketAnalytics(30, $tz);

        if ($isJsonFeed) {
            $quest = [
                'semua'        => $tiketHariIni->count(),
                'in_progress'  => $countInProgress,
                'hold_queue'   => $countHoldQueue,
                'ready_to_pay' => $countReadyToPay,
                'completed'    => $countCompleted,
                'sos'          => $countSos,
            ];

            $etag = '"' . md5(json_encode([
                $quotaSummary,
                $workshopStatus,
                $reviewSummary,
                $quest,
                $marketAnalytics,
            ])) . '"';

            if ($request->header('If-None-Match') === $etag) {
                return response('', 304)->header('ETag', $etag);
            }

            return response()->json([
                'status'          => 'ok',
                'updated_at'      => Carbon::now($tz)->format('H:i:s'),
                'quota'           => $quotaSummary,
                'workshop_status' => $workshopStatus,
                'review_summary'  => $reviewSummary,
                'quest'           => $quest,
                'market'          => $marketAnalytics,
            ])->header('ETag', $etag);
        }

        foreach ($tiketHariIni as $t) {
            $t->setRelation('kendaraan', $t->vehicle);
            $t->setRelation('transaction', $t->transaksi);
        }

        return view('kasir.dashboard.index', compact(
            'tiketHariIni',
            'countInProgress',
            'countHoldQueue',
            'countReadyToPay',
            'countCompleted',
            'countSos',
            'quotaSummary',
            'workshopStatus',
            'reviewSummary',
            'marketAnalytics'
        ));
    }
}
