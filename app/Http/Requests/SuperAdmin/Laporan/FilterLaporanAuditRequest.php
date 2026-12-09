<?php

namespace App\Http\Requests\SuperAdmin\Laporan;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class FilterLaporanAuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::guard('superadmin')->check() || Auth::check();
    }

    public function rules(): array
    {
        return [
            'period'      => ['nullable', 'string', 'in:today,7d,month,last_month,all,custom'],
            'date_from'   => ['nullable', 'date'],
            'date_to'     => ['nullable', 'date'],
            'search'      => ['nullable', 'string', 'max:120'],
            'action'      => ['nullable', 'string', 'max:80'],
            'target_type' => ['nullable', 'string', 'max:80'],
            'risk_level'  => ['nullable', 'string', 'in:critical,warning,normal'],
            'user_id'     => ['nullable', 'integer'],
        ];
    }

    /**
     * Normalisasi rentang tanggal berdasarkan preset periode atau input manual.
     */
    public function resolvedFilters(): array
    {
        $tz = 'Asia/Jakarta';
        $now = Carbon::now($tz);
        $period = (string) ($this->input('period') ?: '');
        $dateFrom = $this->input('date_from');
        $dateTo = $this->input('date_to');

        if ($period === 'today') {
            $dateFrom = $now->toDateString();
            $dateTo = $now->toDateString();
        } elseif ($period === '7d') {
            $dateFrom = $now->copy()->subDays(6)->toDateString();
            $dateTo = $now->toDateString();
        } elseif ($period === 'month') {
            $dateFrom = $now->copy()->startOfMonth()->toDateString();
            $dateTo = $now->toDateString();
        } elseif ($period === 'last_month') {
            $last = $now->copy()->subMonthNoOverflow();
            $dateFrom = $last->copy()->startOfMonth()->toDateString();
            $dateTo = $last->copy()->endOfMonth()->toDateString();
        } elseif ($period === 'all') {
            $dateFrom = null;
            $dateTo = null;
        } elseif (empty($dateFrom) && empty($dateTo)) {
            $period = 'month';
            $dateFrom = $now->copy()->startOfMonth()->toDateString();
            $dateTo = $now->toDateString();
        } else {
            $period = 'custom';
        }

        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return [
            'period'      => $period ?: 'custom',
            'date_from'   => $dateFrom,
            'date_to'     => $dateTo,
            'search'      => trim((string) $this->input('search', '')),
            'action'      => trim((string) $this->input('action', '')),
            'target_type' => trim((string) $this->input('target_type', '')),
            'risk_level'  => trim((string) $this->input('risk_level', '')),
            'user_id'     => $this->filled('user_id') ? (int) $this->input('user_id') : null,
        ];
    }
}
