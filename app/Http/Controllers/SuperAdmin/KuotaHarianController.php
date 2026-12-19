<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\KuotaHarian;
use App\Services\DailyQuotaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class KuotaHarianController extends Controller
{
    public function index(Request $request)
    {
        $nowWib         = now(DailyQuotaService::TZ);
        $todayWib       = $nowWib->toDateString();
        $endWib         = $nowWib->copy()->addDays(13)->toDateString();
        $globalDefaults = DailyQuotaService::getGlobalDefaults();
        $defaults       = $globalDefaults;

        $rangeQuotas  = DailyQuotaService::getQuotasForDateRange($todayWib, $endWib);
        $scheduleList = array_values($rangeQuotas);
        $todayQuota   = $rangeQuotas[$todayWib];
        $today        = $todayQuota;

        $selectedMonth = $request->query('bulan', $nowWib->format('Y-m'));
        $monthlyReport = DailyQuotaService::getMonthlyEvaluationReport($selectedMonth);
        $holidays      = DailyQuotaService::getUpcomingHolidays(15);

        return view('superadmin.03-kuota.index', compact(
            'todayQuota',
            'today',
            'globalDefaults',
            'defaults',
            'scheduleList',
            'monthlyReport',
            'selectedMonth',
            'holidays'
        ));
    }

    public function updateGlobal(Request $request)
    {
        $validated = $request->validate([
            'kuota_servis'         => 'required|integer|min:0|max:500',
            'kuota_kombo'          => 'required|integer|min:0|max:500',
            'auto_lock_on_zero'    => 'nullable|boolean',
            'apply_today'          => 'nullable|boolean',
            'weekly_closed_days'   => 'nullable|array',
            'weekly_closed_days.*' => 'integer|min:0|max:6',
        ]);

        $oldDefaults      = DailyQuotaService::getGlobalDefaults();
        $kuotaServis      = (int) $validated['kuota_servis'];
        $kuotaKombo       = (int) $validated['kuota_kombo'];
        $weeklyClosedDays = $request->has('weekly_closed_days_submitted')
            ? ($validated['weekly_closed_days'] ?? [])
            : null;

        DailyQuotaService::saveGlobalDefaults(
            $kuotaServis,
            $kuotaKombo,
            $request->boolean('auto_lock_on_zero', true),
            $request->boolean('apply_today', true),
            0,
            $weeklyClosedDays
        );

        $this->flushQuotaCache();

        $this->recordAudit(
            'UPDATE_KUOTA_GLOBAL',
            "Mengubah aturan kuota global harian (Servis: {$kuotaServis}, Kombo: {$kuotaKombo}, Cuci: Unlimited).",
            'GLOBAL-QUOTA',
            [
                'kuota_servis' => $oldDefaults['kuota_servis'] ?? null,
                'kuota_kombo'  => $oldDefaults['kuota_kombo'] ?? null,
            ],
            [
                'kuota_servis' => $kuotaServis,
                'kuota_kombo'  => $kuotaKombo,
            ]
        );

        return redirect()
            ->back()
            ->with('success', 'Aturan Global diperbarui! Sistem otomatis berjalan setiap hari (Servis: ' . $kuotaServis . ' unit • Kombo: ' . $kuotaKombo . ' unit • Cuci: Unlimited).');
    }

    public function updateDate(Request $request)
    {
        $defaults = DailyQuotaService::getGlobalDefaults();

        $validated = $request->validate([
            'tanggal'      => 'required|date',
            'kuota_servis' => 'required|integer|min:0|max:500',
            'kuota_kombo'  => 'required|integer|min:0|max:500',
            'is_open'      => 'required|in:0,1',
            'catatan'      => 'nullable|string|max:255',
        ]);

        $isOpen      = (string) $validated['is_open'] === '1';
        $kuotaServis = (int) $validated['kuota_servis'];
        $kuotaKombo  = (int) ($validated['kuota_kombo'] ?? $defaults['kuota_kombo']);

        DailyQuotaService::setDateQuota(
            $validated['tanggal'],
            $kuotaServis,
            $kuotaKombo,
            $isOpen,
            $validated['catatan'] ?? null,
            0
        );

        $this->flushQuotaCache($validated['tanggal']);

        $statusLabel = $isOpen
            ? 'BUKA (Servis: ' . $kuotaServis . ' • Kombo: ' . $kuotaKombo . ' • Cuci: Unlimited)'
            : 'LIBUR / TUTUP OPERASIONAL';

        $this->recordAudit(
            'OVERRIDE_KUOTA_TANGGAL',
            "Mengatur tanggal {$validated['tanggal']} menjadi {$statusLabel}.",
            (string) $validated['tanggal'],
            null,
            [
                'is_open'      => $isOpen,
                'kuota_servis' => $kuotaServis,
                'kuota_kombo'  => $kuotaKombo,
            ]
        );

        $impactNotice = '';
        if (!$isOpen) {
            $impact        = DailyQuotaService::checkBookingImpact($validated['tanggal'], $validated['tanggal']);
            $affectedCount = (int) ($impact['active_count'] ?? 0);
            if ($affectedCount > 0) {
                $impactNotice = " Catatan: Terdapat {$affectedCount} booking aktif pada tanggal tersebut yang perlu dijadwalkan ulang oleh kasir.";
            }
        }

        return redirect()
            ->back()
            ->with('success', 'Pengaturan tanggal ' . $validated['tanggal'] . ' diperbarui menjadi ' . $statusLabel . '!' . $impactNotice);
    }

    public function storeHoliday(Request $request)
    {
        $validated = $request->validate([
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'catatan'         => 'nullable|string|max:255',
        ], [
            'tanggal_mulai.required'         => 'Tanggal mulai libur wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai libur tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $impact = DailyQuotaService::checkBookingImpact(
            $validated['tanggal_mulai'],
            $validated['tanggal_selesai'] ?? $validated['tanggal_mulai']
        );

        $daysCount = DailyQuotaService::setHolidayRange(
            $validated['tanggal_mulai'],
            $validated['tanggal_selesai'] ?? null,
            $validated['catatan'] ?? null
        );

        $this->flushQuotaCache($validated['tanggal_mulai'], $validated['tanggal_selesai'] ?? null);

        $rangeText = $validated['tanggal_mulai'] . (!empty($validated['tanggal_selesai']) ? ' s/d ' . $validated['tanggal_selesai'] : '');
        $this->recordAudit(
            'SET_HARI_LIBUR',
            "Menetapkan {$daysCount} hari libur bengkel ({$rangeText}).",
            $rangeText,
            null,
            ['days_count' => $daysCount, 'catatan' => $validated['catatan'] ?? null]
        );

        $affectedCount = (int) ($impact['active_count'] ?? 0);
        $impactNotice  = $affectedCount > 0
            ? " Perhatian: Ditemukan {$affectedCount} tiket booking aktif pada rentang tanggal ini untuk segera dikonfirmasi ulang."
            : '';

        return redirect()
            ->back()
            ->with('success', $daysCount . ' hari libur bengkel berhasil ditetapkan! Pelanggan otomatis tidak dapat melakukan booking pada tanggal tersebut.' . $impactNotice);
    }

    public function toggleOpen(int|string $kuota)
    {
        $row = KuotaHarian::find($kuota);
        if (!$row) {
            return redirect()->back()->with('error', 'Data kuota tanggal tidak ditemukan.');
        }

        if ($row->isGlobalDefault()) {
            return redirect()->back()->with('error', 'Baris konfigurasi Global Default tidak boleh ditutup melalui tombol ini.');
        }

        $defaults                = DailyQuotaService::getGlobalDefaults();
        $oldState                = (bool) $row->is_open;
        $newState                = !$oldState;
        $row->is_open            = $newState;
        $row->status_operasional = $newState ? 'buka' : 'tutup';

        if ($newState && (int) $row->kuota_servis === 0) {
            $row->kuota_servis = (int) ($defaults['kuota_servis'] ?? 10);
            $row->kuota_kombo  = (int) ($defaults['kuota_kombo'] ?? 5);
        }

        $row->save();

        $dateStr = $row->tanggal?->toDateString() ?? '';
        $this->flushQuotaCache($dateStr);

        $this->recordAudit(
            'TOGGLE_STATUS_TANGGAL',
            "Mengubah status operasional tanggal {$dateStr} menjadi " . ($newState ? 'BUKA' : 'TUTUP') . '.',
            $dateStr !== '' ? $dateStr : (string) $row->id,
            ['is_open' => $oldState],
            ['is_open' => $newState],
            (int) $row->id
        );

        return redirect()->back()->with('success', 'Status operasional tanggal berhasil diubah.');
    }

    public function destroy(int|string $kuota)
    {
        $row = KuotaHarian::find($kuota);
        if (!$row) {
            return redirect()->back()->with('error', 'Data override kuota tidak ditemukan.');
        }

        if ($row->isGlobalDefault()) {
            return redirect()->back()->with('error', 'Baris konfigurasi Global Default dilindungi dan tidak dapat dihapus.');
        }

        $activeBookings = $row->bookings()->activePit()->count();
        if ($activeBookings > 0) {
            return redirect()->back()->with('error', "Tidak dapat menghapus tanggal ini karena masih ada {$activeBookings} booking aktif yang terhubung. Gunakan ubah kuota atau jadwalkan ulang terlebih dahulu.");
        }

        $dateStr     = $row->tanggal?->toDateString() ?? '';
        $oldSnapshot = [
            'is_open'      => (bool) $row->is_open,
            'kuota_servis' => (int) $row->kuota_servis,
            'kuota_kombo'  => (int) $row->kuota_kombo,
        ];
        $targetId = (int) $row->id;

        $row->delete();
        $this->flushQuotaCache($dateStr);

        $this->recordAudit(
            'HAPUS_OVERRIDE_KUOTA',
            "Menghapus override/libur tanggal {$dateStr} (kembali mengikuti Aturan Global).",
            $dateStr !== '' ? $dateStr : (string) $targetId,
            $oldSnapshot,
            null,
            $targetId
        );

        return redirect()->back()->with('success', 'Override / hari libur dihapus dan kembali mengikuti Aturan Global.');
    }

    public function checkDateImpact(Request $request)
    {
        $start = $request->query('start');
        $end   = $request->query('end');

        if (!$start) {
            return response()->json(['ok' => false, 'has_impact' => false]);
        }

        $impact = DailyQuotaService::checkBookingImpact($start, $end);

        return response()->json(array_merge(['ok' => true], $impact));
    }

    public function historyDetail(Request $request)
    {
        $date   = $request->query('date', now(DailyQuotaService::TZ)->toDateString());
        $report = DailyQuotaService::getDateOperationalReport($date);

        return response()->json([
            'ok'     => true,
            'report' => $report,
        ]);
    }

    public function liveStatusPublic(Request $request)
    {
        $date  = (string) $request->query('date', now(DailyQuotaService::TZ)->toDateString());
        $quota = DailyQuotaService::getQuotaForDate($date);

        return response()->json([
            'ok'        => true,
            'quota'     => [
                'tanggal'        => $date,
                'is_open'        => (bool) ($quota['is_open'] ?? false),
                'sisa_servis'    => (int) ($quota['sisa_servis'] ?? 0),
                'kuota_servis'   => (int) ($quota['kuota_servis'] ?? 0),
                'sisa_kombo'     => (int) ($quota['sisa_kombo'] ?? 0),
                'kuota_kombo'    => (int) ($quota['kuota_kombo'] ?? 0),
                'cuci_unlimited' => true,
                'catatan'        => $quota['catatan'] ?? null,
            ],
            'synced_at' => now(DailyQuotaService::TZ)->format('H:i:s') . ' WIB',
        ]);
    }

    public function liveStatus(Request $request)
    {
        $date          = $request->query('date', now(DailyQuotaService::TZ)->toDateString());
        $selectedMonth = $request->query('bulan', now(DailyQuotaService::TZ)->format('Y-m'));
        $quota         = DailyQuotaService::getQuotaForDate($date);
        $monthlyReport = DailyQuotaService::getMonthlyEvaluationReport($selectedMonth);

        return response()->json([
            'ok'             => true,
            'quota'          => $quota,
            'monthly_report' => $monthlyReport,
            'synced_at'      => now(DailyQuotaService::TZ)->format('H:i:s') . ' WIB',
        ]);
    }

    public function exportMonthlyPdf(Request $request)
    {
        $selectedMonth  = $request->query('bulan', now(DailyQuotaService::TZ)->format('Y-m'));
        $monthlyReport  = DailyQuotaService::getMonthlyEvaluationReport($selectedMonth);
        $globalDefaults = DailyQuotaService::getGlobalDefaults();
        $printedAt      = now(DailyQuotaService::TZ)->translatedFormat('d F Y • H:i') . ' WIB';

        $actorId = Auth::guard('superadmin')->id() ?? Auth::id();
        AuditLog::record(
            'EXPORT_PDF_KUOTA',
            'KuotaHarian',
            null,
            $selectedMonth,
            null,
            ['bulan' => $selectedMonth],
            "SuperAdmin mencetak laporan analisa kuota bulan {$selectedMonth}",
            $actorId
        );

        $domPdfFacade = 'Barryvdh\\DomPDF\\Facade\\Pdf';
        if (class_exists($domPdfFacade)) {
            $pdf = $domPdfFacade::loadView('superadmin.03-kuota.pdf-monthly', [
                'monthlyReport'  => $monthlyReport,
                'globalDefaults' => $globalDefaults,
                'printedAt'      => $printedAt,
                'isDomPdf'       => true,
            ])->setPaper('a4', 'landscape');

            return $pdf->download('Laporan-Analisa-Kuota-' . $monthlyReport['month_key'] . '.pdf');
        }

        return view('superadmin.03-kuota.pdf-monthly', [
            'monthlyReport'  => $monthlyReport,
            'globalDefaults' => $globalDefaults,
            'printedAt'      => $printedAt,
            'isDomPdf'       => false,
        ]);
    }

    private function flushQuotaCache(?string $startDate = null, ?string $endDate = null): void
    {
        Cache::forget('daily_quota_global_defaults');
        Cache::forget('workshop_hours_config_v1');
        DailyQuotaService::flushRequestMemo();

        if ($startDate !== null && $startDate !== '') {
            try {
                $start = Carbon::parse($startDate, DailyQuotaService::TZ)->startOfDay();
                $end   = ($endDate !== null && $endDate !== '')
                    ? Carbon::parse($endDate, DailyQuotaService::TZ)->startOfDay()
                    : $start->copy();

                $cursor = $start->copy();
                while ($cursor->lte($end)) {
                    $dateKey = $cursor->toDateString();
                    Cache::forget("daily_quota_{$dateKey}");
                    Cache::forget("quota_date_{$dateKey}");
                    $cursor->addDay();
                }
            } catch (\Throwable $e) {
            }
        }
    }

    private function recordAudit(
        string $action,
        string $reason,
        ?string $referenceCode = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $targetId = null
    ): void {
        $actorId = Auth::guard('superadmin')->id() ?? Auth::id();

        AuditLog::record(
            $action,
            'KuotaHarian',
            $targetId,
            $referenceCode,
            $oldValues,
            $newValues,
            $reason,
            $actorId
        );
    }
}
