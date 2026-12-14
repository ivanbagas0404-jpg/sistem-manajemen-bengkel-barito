<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\MonitoringController;
use App\Models\Booking;
use App\Models\SosReport;
use App\Services\DailyQuotaService;
use App\Services\WorkshopTelemetryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        if (Cache::add('bookings_expire_overdue_lock', 1, 60)) {
            Booking::expireOverdueBookings();
        }

        $tz       = defined(DailyQuotaService::class . '::TZ') ? DailyQuotaService::TZ : 'Asia/Jakarta';
        $appTz    = config('app.timezone', 'UTC');
        $nowWib   = Carbon::now($tz);
        $todayStr = $nowWib->toDateString();

        $startOfTodayApp = $nowWib->copy()->startOfDay()->setTimezone($appTz);
        $endOfTodayApp   = $nowWib->copy()->endOfDay()->setTimezone($appTz);

        $isJsonFeed = $request->boolean('market_feed') || $request->wantsJson();

        $ongoingStatuses = [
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

        $baseQuery = Booking::where(function ($q) use ($startOfTodayApp, $endOfTodayApp, $todayStr, $ongoingStatuses) {
            $q->whereBetween('created_at', [$startOfTodayApp, $endOfTodayApp])
                ->orWhere('booking_date', $todayStr)
                ->orWhereIn('status', $ongoingStatuses);
        });

        $tiketHariIni = $isJsonFeed
            ? (clone $baseQuery)->select(['id', 'status'])->get()
            : (clone $baseQuery)
                ->with([
                    'vehicle:id,plate_number,vehicle_name,brand,jumlah_roda,color',
                    'user:id,name,phone,phone_number,email',
                    'layanan:id,nama_layanan,kategori,harga',
                ])
                ->orderByDesc('created_at')
                ->limit(150)
                ->get();

        $countInProgress = $tiketHariIni->whereIn('status', ['processing', 'in_progress', 'working'])->count();
        $countHoldQueue  = $tiketHariIni->whereIn('status', ['pending', 'checking', 'confirmed', 'checked_in', 'waiting_approval'])->count();
        $countReadyToPay = $tiketHariIni->whereIn('status', ['waiting_payment', 'ready'])->count();
        $countCompleted  = $tiketHariIni->whereIn('status', ['completed', 'paid', 'finished'])->count();
        $countReadyTotal = $countReadyToPay + $countCompleted;
        $countCancelled  = $tiketHariIni->whereIn('status', ['cancelled', 'batal', 'dibatalkan'])->count();

        $hasSosTable = Cache::rememberForever('schema_has_sos_reports_v1', function () {
            return Schema::hasTable('sos_reports');
        });
        $openSosReports = $hasSosTable
            ? SosReport::whereIn('status', ['open', 'investigating', 'pending'])->count()
            : 0;
        $countSos = $openSosReports > 0 ? $openSosReports : $countCancelled;

        $quotaSummary    = WorkshopTelemetryService::getLiveQuotaSummary($todayStr);
        $workshopHours   = MonitoringController::getWorkshopHours();
        $workshopStatus  = MonitoringController::evaluateOperatingStatus();
        $reviewSummary   = WorkshopTelemetryService::getReviewSummary();
        $marketAnalytics = WorkshopTelemetryService::getMarketAnalytics(30, $tz);

        if ($isJsonFeed) {
            $quest = [
                'semua'            => $tiketHariIni->count(),
                'in_progress'      => $countInProgress,
                'hold_queue'       => $countHoldQueue,
                'ready_to_pay'     => $countReadyTotal,
                'ready_only'       => $countReadyToPay,
                'completed'        => $countCompleted,
                'sos'              => $countSos,
                'sos_open_reports' => $openSosReports,
                'sos_cancelled'    => $countCancelled,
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
                'workshop_hours'  => $workshopHours,
                'workshop_status' => $workshopStatus,
                'review_summary'  => $reviewSummary,
                'quest'           => $quest,
                'market'          => $marketAnalytics,
            ])->header('ETag', $etag);
        }

        foreach ($tiketHariIni as $t) {
            $t->setRelation('kendaraan', $t->vehicle);
        }

        return view('kasir.dashboard.index', compact(
            'tiketHariIni',
            'countInProgress',
            'countHoldQueue',
            'countReadyToPay',
            'countCompleted',
            'countReadyTotal',
            'countSos',
            'openSosReports',
            'quotaSummary',
            'workshopHours',
            'workshopStatus',
            'reviewSummary',
            'marketAnalytics'
        ));
    }
}
