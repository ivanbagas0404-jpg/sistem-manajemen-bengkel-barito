<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\SosReport;
use App\Services\Kasir\SosReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SosReportController extends Controller
{
    public function __construct(
        private readonly SosReportService $sosService
    ) {}

    public function index(Request $request): View
    {
        $kasirUser = Auth::guard('kasir')->user()
            ?? Auth::guard('superadmin')->user()
            ?? Auth::user();
        $selectedKode   = trim((string) $request->query('kode', ''));
        $recentBookings = $this->sosService->getRecentBookingsForSos(40);
        $reports        = $this->sosService->getLatestReports(30);

        return view('kasir.transaksi.sos_report', compact(
            'kasirUser',
            'recentBookings',
            'reports',
            'selectedKode'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_id'       => ['nullable', 'integer', Rule::exists('bookings', 'id')],
            'jenis_error'      => ['required', 'string', Rule::in(SosReport::JENIS_ERROR_OPTIONS)],
            'keterangan_kasir' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'booking_id.exists'         => 'Tiket kendaraan yang dipilih tidak ditemukan.',
            'jenis_error.required'      => 'Kategori insiden wajib dipilih.',
            'jenis_error.in'            => 'Kategori insiden tidak valid.',
            'keterangan_kasir.required' => 'Kronologi & detail permasalahan wajib diisi.',
            'keterangan_kasir.min'      => 'Jelaskan kronologi minimal 10 karakter agar mudah diverifikasi Owner.',
        ]);

        $kasirUser = Auth::guard('kasir')->user()
            ?? Auth::guard('superadmin')->user()
            ?? Auth::user();
        if (!$kasirUser) {
            return redirect()->route('login')->with('error', 'Sesi kasir berakhir. Silakan login kembali.');
        }

        $dedupKey = 'sos_submit_' . $kasirUser->id . '_' . md5(($validated['booking_id'] ?? '0') . '|' . $validated['jenis_error'] . '|' . trim($validated['keterangan_kasir']));
        if (!Cache::add($dedupKey, 1, 5)) {
            return redirect()
                ->route('kasir.sos.index')
                ->with('success', 'Laporan S.O.S Anda sudah tercatat dan sedang diproses.');
        }

        $report = $this->sosService->createReport($validated, $kasirUser);

        return redirect()
            ->route('kasir.sos.index')
            ->with('success', 'Laporan S.O.S ' . $report->formatted_code . ' berhasil dikirim ke Pusat Kendali SuperAdmin.');
    }

    public function sync(Request $request): JsonResponse|Response
    {
        $syncResult = $this->sosService->buildSyncPayload($request->header('If-None-Match'), 30);

        if (!empty($syncResult['not_modified'])) {
            return response('', 304)->header('ETag', $syncResult['etag']);
        }

        return response()
            ->json($syncResult['data'])
            ->header('ETag', $syncResult['etag']);
    }
}
