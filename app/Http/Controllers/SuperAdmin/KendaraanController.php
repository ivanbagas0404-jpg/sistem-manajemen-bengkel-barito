<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreKendaraanRequest;
use App\Http\Requests\SuperAdmin\UpdateKendaraanRequest;
use App\Models\AuditLog;
use App\Models\Kendaraan;
use App\Models\TipeKendaraan;
use App\Models\User;
use App\Services\AutomotiveAiSpecService;
use App\Support\WorkshopPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KendaraanController extends Controller
{
    public function index(Request $request, AutomotiveAiSpecService $aiService)
    {
        $wheelFilter = (string) $request->query('roda', 'all');
        $tipeFilter = (string) $request->query('tipe_id', 'all');
        $search = trim((string) $request->query('search', ''));

        $query = Kendaraan::query()
            ->with(['user', 'tipeKendaraan'])
            ->withCount('bookings');

        if (in_array($wheelFilter, ['2', '4'], true)) {
            $query->where('jumlah_roda', (int) $wheelFilter);
        }

        if ($tipeFilter === 'unmapped') {
            $query->whereNull('tipe_kendaraan_id');
        } elseif ($tipeFilter !== 'all' && is_numeric($tipeFilter)) {
            $query->where('tipe_kendaraan_id', (int) $tipeFilter);
        }

        if ($search !== '') {
            $compactPlate = str_replace(' ', '', $search);
            $query->where(function ($q) use ($search, $compactPlate) {
                $term = '%' . $search . '%';
                $q->where('plate_number', 'like', $term)
                    ->orWhereRaw("REPLACE(plate_number, ' ', '') LIKE ?", ['%' . $compactPlate . '%'])
                    ->orWhere('brand', 'like', $term)
                    ->orWhere('vehicle_name', 'like', $term)
                    ->orWhere('color', 'like', $term)
                    ->orWhereHas('user', function ($uq) use ($term) {
                        $uq->where('name', 'like', $term)
                            ->orWhere('phone', 'like', $term)
                            ->orWhere('email', 'like', $term);
                    });
            });
        }

        $kendaraans = $query->latest('id')->paginate(15)->withQueryString();

        $tipeWithCounts = ['kendaraans'];
        if (method_exists(TipeKendaraan::class, 'layanans')) {
            $tipeWithCounts[] = 'layanans';
        } elseif (method_exists(TipeKendaraan::class, 'layananTipeKendaraans')) {
            $tipeWithCounts[] = 'layananTipeKendaraans';
        }

        $tipeKendaraans = TipeKendaraan::query()
            ->withCount($tipeWithCounts)
            ->orderByDesc('jumlah_roda')
            ->orderBy('nama_tipe')
            ->get();

        $owners = User::query()
            ->orderByRaw("CASE WHEN LOWER(role) = 'customer' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone', 'role']);

        $stats = [
            'total' => Kendaraan::count(),
            'roda4' => Kendaraan::where('jumlah_roda', 4)->count(),
            'roda2' => Kendaraan::where('jumlah_roda', 2)->count(),
            'unmapped' => Kendaraan::whereNull('tipe_kendaraan_id')->count(),
            'tipes' => $tipeKendaraans->count(),
        ];

        $telemetryCache = [];
        $resolveTelemetry = function (Kendaraan $vehicle) use ($aiService, &$telemetryCache): array {
            if (!isset($telemetryCache[$vehicle->id])) {
                $telemetryCache[$vehicle->id] = $aiService->resolveShowroomTelemetry(
                    (string) $vehicle->brand,
                    (string) $vehicle->vehicle_name,
                    (int) ($vehicle->jumlah_roda ?? 4),
                    $vehicle->year
                );
            }
            return $telemetryCache[$vehicle->id];
        };

        $enrichedTelemetry = [];
        foreach ($kendaraans as $v) {
            $enrichedTelemetry[$v->id] = $resolveTelemetry($v);
        }

        $showroomFleet = Kendaraan::with(['user', 'tipeKendaraan'])
            ->withCount('bookings')
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(function (Kendaraan $v) use ($resolveTelemetry) {
                $aiSpec = $resolveTelemetry($v);
                $slug = $this->resolveModelSlug((string) $v->brand, (string) $v->vehicle_name);
                $modelUrl = $this->resolve3dAssetUrl($slug);

                $defaultEngine = $aiSpec['engine_layout'] ?? (($v->jumlah_roda ?? 4) == 2 ? 'MOTO_SINGLE' : 'INLINE_4_NA');
                $visualSpecs = WorkshopPresenter::extractVisualSpecs($v->notes, $defaultEngine);

                return [
                    'id' => $v->id,
                    'plate_number' => $v->plate_number,
                    'title' => $v->display_title,
                    'brand' => strtoupper((string) $v->brand),
                    'model' => (string) $v->vehicle_name,
                    'model_slug' => $slug,
                    'has_real_3d' => $modelUrl !== null,
                    'model_3d_url' => $modelUrl,
                    'roda' => (int) ($v->jumlah_roda ?? 4),
                    'body_type' => $aiSpec['body_type'] ?? ($v->tipeKendaraan?->nama_tipe ?: 'SUV'),
                    'pos_tipe' => $v->tipeKendaraan?->nama_tipe ?? 'Belum Dipetakan',
                    'chassis_code' => $aiSpec['chassis_code'] ?? 'OEM',
                    'engine_code' => $aiSpec['engine_code'] ?? 'OEM Engine',
                    'engine_layout' => $visualSpecs['engine_layout'],
                    'velg_style' => $visualSpecs['velg_style'],
                    'displacement' => $aiSpec['displacement'] ?? '-',
                    'oil_spec' => $aiSpec['oil_spec'] ?? '5W-30 API SP',
                    'service_interval' => $aiSpec['service_interval'] ?? 'Servis berkala 10.000 km',
                    'common_issues' => $aiSpec['common_issues'] ?? '-',
                    'year' => $v->year ?: '2024',
                    'fuel_type' => $v->fuel_type ?: ($aiSpec['fuel_type'] ?? 'Bensin / Diesel'),
                    'transmission' => $v->transmission ?: ($aiSpec['transmission'] ?? 'Automatic'),
                    'color' => $v->color ?: 'Putih Solid (Super White)',
                    'notes' => $visualSpecs['clean_notes'] !== '' ? $visualSpecs['clean_notes'] : 'Standar Pabrikan OEM',
                    'owner_name' => $v->user?->name ?? 'Tanpa Pemilik',
                    'owner_code' => $v->user?->member_code ?? '#ABG-0000',
                    'spk_count' => (int) $v->bookings_count,
                    'is_primary' => (bool) $v->is_primary,
                ];
            })->values();

        return view('superadmin.05-kendaraan.index', compact(
            'kendaraans',
            'tipeKendaraans',
            'owners',
            'stats',
            'wheelFilter',
            'tipeFilter',
            'search',
            'showroomFleet',
            'enrichedTelemetry'
        ));
    }

    public function aiDecode(Request $request, AutomotiveAiSpecService $aiService)
    {
        $query = trim((string) $request->input('query', ''));
        $result = $aiService->decode($query);

        $tipes = TipeKendaraan::all();
        foreach ($result['variants'] as &$variant) {
            $roda = (int) ($variant['roda'] ?? 4);
            $bodyLower = strtolower((string) ($variant['body_type'] ?? ''));
            $matched = $tipes->where('jumlah_roda', $roda)->first(function ($tk) use ($bodyLower) {
                $tLower = strtolower($tk->nama_tipe);
                return $bodyLower !== '' && (str_contains($tLower, $bodyLower) || str_contains($bodyLower, $tLower));
            });
            $variant['mapped_tipe_id'] = $matched?->id;
            $variant['mapped_tipe_name'] = $matched?->nama_tipe;
        }

        return response()->json($result);
    }

    public function aiEnrichFleet(AutomotiveAiSpecService $aiService)
    {
        $vehicles = Kendaraan::all();
        $tipes = TipeKendaraan::all();
        $updatedCount = 0;

        DB::transaction(function () use ($vehicles, $tipes, $aiService, &$updatedCount) {
            foreach ($vehicles as $v) {
                $res = $aiService->enrichExistingVehicle($v, $tipes);
                if (!empty($res['updated'])) {
                    $updatedCount++;
                }
            }

            if ($updatedCount > 0) {
                AuditLog::record(
                    'AI_ENRICH_FLEET',
                    'Kendaraan',
                    null,
                    "AI-ENRICH ({$updatedCount} UNIT)",
                    null,
                    ['enriched_count' => $updatedCount],
                    'Sinkronisasi massal kode mesin, sasis, oli & tipe body oleh ABG Automotive AI'
                );
            }
        });

        if ($updatedCount === 0) {
            return back()->with('success', 'Seluruh unit armada sudah memiliki spesifikasi teknis AI lengkap.');
        }

        return back()->with('success', "AI berhasil melengkapi kode mesin, kode sasis, BBM, transmisi & rekomendasi oli pada {$updatedCount} unit kendaraan!");
    }

    public function upload3dModel(Request $request)
    {
        $request->validate([
            'model_slug' => ['required', 'string', 'max:120'],
            'vehicle_label' => ['nullable', 'string', 'max:150'],
            'glb_file' => ['required', 'file', 'max:40960'],
        ]);

        $file = $request->file('glb_file');
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if ($ext !== 'glb') {
            return back()->with('error', 'Format file 3D wajib biner .glb (Binary glTF 2.0) untuk keamanan dan dukungan tekstur real-time.');
        }

        $handle = fopen($file->getRealPath(), 'rb');
        $magic = $handle ? fread($handle, 4) : '';
        if ($handle) {
            fclose($handle);
        }

        if ($magic !== 'glTF') {
            return back()->with('error', 'File ditolak karena header biner bukan standar glTF 2.0 (.glb) yang valid.');
        }

        $slug = preg_replace('/[^a-z0-9\-]+/', '-', strtolower(trim((string) $request->input('model_slug'))));
        $slug = trim((string) $slug, '-') ?: 'custom-vehicle';

        $dir = public_path('models/vehicles');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = "{$slug}.glb";
        $file->move($dir, $filename);

        $label = $request->input('vehicle_label') ?: strtoupper($slug);
        AuditLog::record(
            'UPLOAD_3D_MODEL',
            'Kendaraan',
            null,
            $filename,
            null,
            ['slug' => $slug, 'file' => "models/vehicles/{$filename}"],
            "Upload aset 3D Real-Life (.glb) untuk model {$label}"
        );

        return back()->with('success', "Model 3D Real-Life ({$filename}) berhasil dipasang untuk {$label}! Buka 3D Garage Showroom untuk melihat hasilnya.");
    }

    public function store(StoreKendaraanRequest $request)
    {
        $data = $request->validated();
        $columns = Schema::getColumnListing('kendaraans');

        $veh = DB::transaction(function () use ($data, $columns) {
            $ownerHasVehicles = Kendaraan::where('user_id', $data['user_id'])->exists();
            $isPrimary = !$ownerHasVehicles ? true : (bool) ($data['is_primary'] ?? false);

            if ($isPrimary) {
                Kendaraan::where('user_id', $data['user_id'])->update(['is_primary' => false]);
            }

            $payload = array_intersect_key([
                'user_id' => $data['user_id'],
                'plate_number' => $data['plate_number'],
                'jumlah_roda' => $data['jumlah_roda'],
                'tipe_kendaraan_id' => $data['tipe_kendaraan_id'] ?: null,
                'brand' => $data['brand'],
                'vehicle_name' => $data['vehicle_name'],
                'vehicle_type' => $data['vehicle_type'] ?: null,
                'fuel_type' => $data['fuel_type'] ?: null,
                'transmission' => $data['transmission'] ?: null,
                'year' => $data['year'] ?: null,
                'color' => $data['color'] ?: null,
                'notes' => $data['notes'] ?: null,
                'is_primary' => $isPrimary,
            ], array_flip($columns));

            $created = Kendaraan::create($payload);

            AuditLog::record(
                'CREATE_VEHICLE',
                'Kendaraan',
                $created->id,
                $created->plate_number,
                null,
                $payload,
                'Registrasi unit kendaraan baru oleh Super Admin'
            );

            return $created;
        });

        return redirect()->route('superadmin.kendaraan')
            ->with('success', "Unit {$veh->plate_number} ({$veh->display_title}) berhasil didaftarkan ke garasi pemilik.");
    }

    public function update(UpdateKendaraanRequest $request, Kendaraan $kendaraan)
    {
        $data = $request->validated();
        $columns = Schema::getColumnListing('kendaraans');

        DB::transaction(function () use ($kendaraan, $data, $columns) {
            $oldSnapshot = $kendaraan->only([
                'user_id', 'plate_number', 'jumlah_roda', 'tipe_kendaraan_id',
                'brand', 'vehicle_name', 'fuel_type', 'transmission', 'year', 'color', 'is_primary',
            ]);

            $isPrimary = (bool) ($data['is_primary'] ?? false);
            if ($isPrimary) {
                Kendaraan::where('user_id', $data['user_id'])
                    ->where('id', '!=', $kendaraan->id)
                    ->update(['is_primary' => false]);
            }

            $payload = array_intersect_key([
                'user_id' => $data['user_id'],
                'plate_number' => $data['plate_number'],
                'jumlah_roda' => $data['jumlah_roda'],
                'tipe_kendaraan_id' => $data['tipe_kendaraan_id'] ?: null,
                'brand' => $data['brand'],
                'vehicle_name' => $data['vehicle_name'],
                'vehicle_type' => $data['vehicle_type'] ?: null,
                'fuel_type' => $data['fuel_type'] ?: null,
                'transmission' => $data['transmission'] ?: null,
                'year' => $data['year'] ?: null,
                'color' => $data['color'] ?: null,
                'notes' => $data['notes'] ?: null,
                'is_primary' => $isPrimary,
            ], array_flip($columns));

            $kendaraan->update($payload);

            AuditLog::record(
                'UPDATE_VEHICLE',
                'Kendaraan',
                $kendaraan->id,
                $kendaraan->plate_number,
                $oldSnapshot,
                $payload,
                'Pembaruan spesifikasi unit kendaraan oleh Super Admin'
            );
        });

        return redirect()->route('superadmin.kendaraan')
            ->with('success', "Spesifikasi unit {$kendaraan->plate_number} berhasil diperbarui.");
    }

    public function destroy(Kendaraan $kendaraan)
    {
        if ($kendaraan->bookings()->exists()) {
            return back()->with('error', "Unit {$kendaraan->plate_number} memiliki riwayat servis/SPK sehingga tidak dapat dihapus.");
        }

        DB::transaction(function () use ($kendaraan) {
            $plate = $kendaraan->plate_number;
            $id = $kendaraan->id;
            $snap = $kendaraan->toArray();

            $kendaraan->delete();

            AuditLog::record(
                'DELETE_VEHICLE',
                'Kendaraan',
                $id,
                $plate,
                $snap,
                null,
                'Penghapusan unit kendaraan tanpa riwayat transaksi'
            );
        });

        return redirect()->route('superadmin.kendaraan')
            ->with('success', 'Unit kendaraan berhasil dihapus secara permanen.');
    }

    public function history(Kendaraan $kendaraan)
    {
        $kendaraan->load(['user', 'tipeKendaraan']);

        $bookings = $kendaraan->bookings()
            ->with('transaksi')
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(function ($b) {
                $trx = $b->transaksi;
                $nominal = data_get($trx, 'total_bayar')
                    ?? data_get($trx, 'total_amount')
                    ?? data_get($trx, 'grand_total')
                    ?? data_get($b, 'total_price')
                    ?? data_get($b, 'total_harga')
                    ?? 0;

                return [
                    'kode' => data_get($b, 'booking_code') ?? data_get($b, 'kode_booking') ?? ('#BK-' . str_pad((string) $b->id, 4, '0', STR_PAD_LEFT)),
                    'tanggal' => data_get($b, 'booking_date') ?? data_get($b, 'tanggal_booking') ?? optional($b->created_at)->format('d M Y'),
                    'jam' => data_get($b, 'booking_time') ?? data_get($b, 'jam_booking') ?? '-',
                    'keluhan' => data_get($b, 'complaint') ?? data_get($b, 'keluhan') ?? data_get($b, 'catatan') ?? 'Servis / Perawatan Rutin',
                    'status' => strtoupper((string) ($b->status ?? 'TERDAFTAR')),
                    'nominal_fmt' => 'Rp ' . number_format((float) $nominal, 0, ',', '.'),
                    'pay_status' => strtoupper((string) (data_get($trx, 'payment_status') ?? data_get($trx, 'status') ?? 'PENDING')),
                    'invoice' => data_get($trx, 'invoice_number') ?? data_get($trx, 'kode_transaksi') ?? '-',
                ];
            });

        $specs = array_filter([
            $kendaraan->year ? 'Tahun ' . $kendaraan->year : null,
            $kendaraan->fuel_type ?: null,
            $kendaraan->transmission ?: null,
            $kendaraan->color ?: null,
        ]);

        return response()->json([
            'vehicle' => [
                'plate_number' => $kendaraan->plate_number,
                'title' => $kendaraan->display_title,
                'roda' => 'Roda ' . ($kendaraan->jumlah_roda ?? 4),
                'owner' => $kendaraan->user?->name ?? 'Tanpa Pemilik',
                'owner_code' => $kendaraan->user?->member_code ?? '',
                'tipe' => $kendaraan->tipeKendaraan?->nama_tipe ?? 'Belum Dipetakan',
                'year_color' => !empty($specs) ? implode(' • ', $specs) : 'Spesifikasi Standar',
            ],
            'bookings' => $bookings,
        ]);
    }

    public function export()
    {
        $vehicles = Kendaraan::with(['user', 'tipeKendaraan'])->withCount('bookings')->orderBy('id')->get();
        $filename = 'Armada_Kendaraan_ABG_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($vehicles) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, ['Nomor Polisi', 'Roda', 'Merek', 'Model / Varian', 'Tipe Body (POS)', 'Tahun', 'Bahan Bakar', 'Transmisi', 'Warna', 'Pemilik', 'Member ID', 'Total SPK']);
            foreach ($vehicles as $v) {
                fputcsv($out, [
                    $v->plate_number,
                    'R' . ($v->jumlah_roda ?? 4),
                    $v->brand,
                    $v->vehicle_name,
                    $v->tipeKendaraan?->nama_tipe ?? 'Belum Dipetakan',
                    $v->year ?? '-',
                    $v->fuel_type ?? '-',
                    $v->transmission ?? '-',
                    $v->color ?? '-',
                    $v->user?->name ?? '-',
                    $v->user?->member_code ?? '-',
                    $v->bookings_count,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function autoMap()
    {
        $tipes = TipeKendaraan::all();
        if ($tipes->isEmpty()) {
            return back()->with('error', 'Master Tipe Kendaraan masih kosong. Klik "+ Generate Preset Standar" terlebih dahulu.');
        }

        $unmapped = Kendaraan::whereNull('tipe_kendaraan_id')->get();
        if ($unmapped->isEmpty()) {
            return back()->with('success', 'Seluruh unit kendaraan sudah terpetakan ke Master Tipe Kendaraan.');
        }

        $keywordsMap = [
            'suv' => ['fortuner', 'pajero', 'cr-v', 'hr-v', 'br-v', 'rush', 'terios', 'raize', 'rocky', 'xl7', 'x-trail', 'cx-5', 'palisade', 'santa fe', 'creta', 'almaz', 'wrangler', 'jimny', 'land cruiser'],
            'mpv' => ['innova', 'avanza', 'veloz', 'xenia', 'xpander', 'ertiga', 'mobilio', 'alphard', 'vellfire', 'voxy', 'freed', 'livina', 'serena', 'panther', 'stargazer', 'confero', 'cortez', 'calya', 'sigra'],
            'hatchback' => ['brio', 'jazz', 'yaris', 'agya', 'ayla', 'swift', 'baleno', 'mazda 2', 'mazda 3', 'city hatchback', 'march', 'mirage', 'golf', 'cooper'],
            'lcgc' => ['brio satya', 'agya', 'ayla', 'calya', 'sigra', 'karimun', 'datsun go', 's-presso'],
            'sedan' => ['civic', 'accord', 'camry', 'corolla', 'vios', 'city sedan', 'altis', '320i', '330i', 'c200', 'c300', 'e200', 'lancer', 'galant'],
            'pick up' => ['hilux', 'triton', 'l300', 'gran max', 'carry', 'traga', 'navara', 'ranger'],
            'matic' => ['scoopy', 'vario', 'beat', 'pcx', 'adv', 'stylo', 'nmax', 'aerox', 'fazzio', 'filano', 'mio', 'lexi', 'vespa', 'burgman'],
            'sport' => ['cbr', 'r15', 'r25', 'mt-15', 'mt-25', 'ninja', 'zx-25r', 'gsx', 'vixion', 'tiger', 'rx-king', 'duke'],
            'bebek' => ['supra', 'revo', 'astrea', 'mx king', 'jupiter', 'satria', 'shogun', 'smash'],
        ];

        $mappedCount = 0;

        DB::transaction(function () use ($unmapped, $tipes, $keywordsMap, &$mappedCount) {
            foreach ($unmapped as $v) {
                $roda = (int) ($v->jumlah_roda ?? 4);
                $haystack = strtolower(trim(($v->vehicle_type ?? '') . ' ' . $v->brand . ' ' . $v->vehicle_name));
                $matchedTipe = null;

                foreach ($tipes->where('jumlah_roda', $roda) as $tk) {
                    $tName = strtolower($tk->nama_tipe);
                    if (str_contains($haystack, $tName) || (!empty($v->vehicle_type) && str_contains(strtolower($v->vehicle_type), $tName))) {
                        $matchedTipe = $tk;
                        break;
                    }
                }

                if (!$matchedTipe) {
                    foreach ($keywordsMap as $category => $models) {
                        foreach ($models as $kw) {
                            if (str_contains($haystack, $kw)) {
                                $matchedTipe = $tipes->where('jumlah_roda', $roda)
                                    ->first(fn ($tk) => str_contains(strtolower($tk->nama_tipe), $category));
                                if ($matchedTipe) {
                                    break 2;
                                }
                            }
                        }
                    }
                }

                if ($matchedTipe) {
                    $v->update(['tipe_kendaraan_id' => $matchedTipe->id]);
                    $mappedCount++;
                }
            }

            if ($mappedCount > 0) {
                AuditLog::record(
                    'AUTO_MAP_VEHICLES',
                    'Kendaraan',
                    null,
                    "AUTO-MAP ({$mappedCount} UNIT)",
                    null,
                    ['mapped_count' => $mappedCount],
                    'Pemetaan otomatis tipe body kendaraan ke Master Tarif POS'
                );
            }
        });

        if ($mappedCount === 0) {
            return back()->with('error', 'Belum ada unit yang cocok dengan Master Tipe saat ini. Klik "+ Generate Preset Standar" terlebih dahulu.');
        }

        return back()->with('success', "Berhasil memetakan {$mappedCount} unit kendaraan secara otomatis ke Master Tipe Kendaraan.");
    }

    public function storeTipe(Request $request)
    {
        return app(TipeKendaraanController::class)->store($request);
    }

    public function updateTipe(Request $request, TipeKendaraan $tipeKendaraan)
    {
        return app(TipeKendaraanController::class)->update($request, $tipeKendaraan);
    }

    public function destroyTipe(TipeKendaraan $tipeKendaraan)
    {
        return app(TipeKendaraanController::class)->destroy($tipeKendaraan);
    }

    public function seedStandardTipes()
    {
        return app(TipeKendaraanController::class)->seedStandards();
    }

    public function quickVisualSync(Request $request, Kendaraan $kendaraan)
    {
        $validated = $request->validate([
            'color' => ['nullable', 'string', 'max:80'],
            'velg_style' => ['nullable', 'string', 'max:50'],
            'engine_layout' => ['nullable', 'string', 'max:50'],
            'fuel_type' => ['nullable', 'string', 'max:50'],
            'transmission' => ['nullable', 'string', 'max:50'],
        ]);

        $columns = Schema::getColumnListing('kendaraans');
        $oldSnapshot = $kendaraan->only(['color', 'fuel_type', 'transmission', 'notes']);
        $mergedNotes = WorkshopPresenter::composeNotesWithVisualSpecs(
            $kendaraan->notes,
            $validated['velg_style'] ?? null,
            $validated['engine_layout'] ?? null
        );

        $payload = array_intersect_key([
            'color' => $validated['color'] ?: $kendaraan->color,
            'fuel_type' => $validated['fuel_type'] ?: $kendaraan->fuel_type,
            'transmission' => $validated['transmission'] ?: $kendaraan->transmission,
            'notes' => $mergedNotes,
        ], array_flip($columns));

        $kendaraan->update($payload);

        AuditLog::record(
            'SYNC_VEHICLE_VISUAL_SPEC',
            'Kendaraan',
            $kendaraan->id,
            $kendaraan->plate_number,
            $oldSnapshot,
            $payload,
            'Kalibrasi warna cat, velg & spesifikasi mesin unit pelanggan oleh Super Admin'
        );

        return response()->json([
            'ok' => true,
            'message' => "Warna, velg & mesin unit {$kendaraan->plate_number} berhasil diperbarui dan disinkronkan!",
            'color' => $kendaraan->color,
            'fuel_type' => $kendaraan->fuel_type,
            'transmission' => $kendaraan->transmission,
            'velg_style' => $validated['velg_style'] ?? 'OEM_TWO_TONE',
            'engine_layout' => $validated['engine_layout'] ?? 'INLINE_4_NA',
        ]);
    }

    private function resolveModelSlug(string $brand, string $model): string
    {
        $raw = strtolower(trim($brand . ' ' . $model));
        if (str_contains($raw, 'fortuner')) return 'fortuner';
        if (str_contains($raw, 'innova') && str_contains($raw, 'zenix')) return 'innova-zenix';
        if (str_contains($raw, 'innova')) return 'innova-reborn';
        if (str_contains($raw, 'pajero')) return 'pajero-sport';
        if (str_contains($raw, 'jazz') || str_contains($raw, 'gk5')) return 'jazz-gk5';
        if (str_contains($raw, 'civic')) return 'civic';
        if (str_contains($raw, 'brio')) return 'brio';
        if (str_contains($raw, 'avanza') || str_contains($raw, 'veloz')) return 'avanza';
        if (str_contains($raw, 'xpander')) return 'xpander';
        if (str_contains($raw, 'vario')) return 'vario';
        if (str_contains($raw, 'nmax')) return 'nmax';
        if (str_contains($raw, 'scoopy')) return 'scoopy';

        $slug = preg_replace('/[^a-z0-9]+/', '-', $raw);
        return trim((string) $slug, '-') ?: 'default';
    }

    private function resolve3dAssetUrl(string $slug): ?string
    {
        $relPath = "models/vehicles/{$slug}.glb";
        $fullPath = public_path($relPath);

        if (!is_file($fullPath)) {
            return null;
        }

        return asset($relPath) . '?v=' . filemtime($fullPath);
    }
}
