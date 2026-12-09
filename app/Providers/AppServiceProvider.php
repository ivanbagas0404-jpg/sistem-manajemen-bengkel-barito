<?php

namespace App\Providers;

use App\Http\Controllers\SuperAdmin\MonitoringController;
use App\Services\DailyQuotaService;
use Carbon\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('*', function ($view): void {
            $view->with('workshopStatus', MonitoringController::evaluateOperatingStatus());
            $view->with('todayQuota', DailyQuotaService::getQuotaForDate(
                Carbon::now(DailyQuotaService::TZ)->toDateString()
            ));
        });
    }
}
