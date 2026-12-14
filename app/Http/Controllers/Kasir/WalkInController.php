<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\MonitoringController;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Kendaraan;
use App\Models\Layanan;
use App\Models\TipeKendaraan;
use App\Models\User;
use App\Services\DailyQuotaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class WalkInController extends Controller
{
    private function tableColumns(string $table): array
    {
        return Cache::rememberForever("schema_cols_v2_{$table}", function () use ($table) {
            return Schema::hasTable($table) ? Schema::getColumnListing($table) : [];
        });
    }

    public function walkIn()
    {
        $tipeCols = $this->tableColumns('tipe_kendaraans');
        $tipeKendaraans = class_exists(TipeKendaraan::class) && !empty($tipeCols)
            ? TipeKendaraan::orderByDesc('jumlah_roda')->orderBy('nama_tipe')->get()
            : collect();

        $layananCols = $this->tableColumns('layanans');
        $layanans = class_exists(Layanan::class) && !empty($layananCols)
            ? Layanan::orderBy('id')->get()
            : collect();

        $kendaraanCols = $this->tableColumns('kendaraans');
        $userCols      = $this->tableColumns('users');

        $registeredUnits = collect();
        if (!empty($kendaraanCols)) {
            $desiredKendaraanCols = [
                'id',
                'user_id',
                'plate_number',
                'jumlah_roda',
                'wheel_type',
                'brand',
                'vehicle_name',
                'vehicle_type',
                'fuel_type',
                'transmission',
                'year',
                'color',
            ];
            $kendaraanSelect = array_values(array_intersect($desiredKendaraanCols, $kendaraanCols));
            if (empty($kendaraanSelect)) {
                $kendaraanSelect = ['*'];
            }

            $userSelect = ['id', 'name'];
            if (in_array('phone_number', $userCols, true)) {
                $userSelect[] = 'phone_number';
            }
            if (in_array('phone', $userCols, true)) {
                $userSelect[] = 'phone';
            }

            $registeredUnits = Kendaraan::select($kendaraanSelect)
                ->with('user:' . implode(',', $userSelect))
                ->latest('id')
                ->take(200)
                ->get()
                ->map(function ($k) {
                    return [
                        'plate'        => strtoupper(trim((string) $k->plate_number)),
                        'wheel_type'   => ((int) ($k->jumlah_roda ?? 4) === 2 || ($k->wheel_type ?? '') === 'Roda 2') ? 'Roda 2' : 'Roda 4',
                        'brand'        => strtoupper((string) ($k->brand ?? '')),
                        'vehicle_name' => (string) ($k->vehicle_name ?? ''),
                        'vehicle_type' => (string) ($k->vehicle_type ?? ''),
                        'fuel_type'    => (string) ($k->fuel_type ?? 'Bensin'),
                        'transmission' => (string) ($k->transmission ?? ''),
                        'year'         => (string) ($k->year ?? ''),
                        'color'        => (string) ($k->color ?? 'Putih (Super White)'),
                        'owner_name'   => (string) ($k->user->name ?? ''),
                        'owner_phone'  => (string) ($k->user->phone ?? $k->user->phone_number ?? ''),
                    ];
                })
                ->values();
        }

        $todayQuota = DailyQuotaService::getQuotaForDate(
            now(DailyQuotaService::TZ)->toDateString()
        );
        $workshopHours  = MonitoringController::getWorkshopHours();
        $workshopStatus = MonitoringController::evaluateOperatingStatus();

        return view('kasir.transaksi.walk_in', compact(
            'tipeKendaraans',
            'layanans',
            'registeredUnits',
            'todayQuota',
            'workshopHours',
            'workshopStatus'
        ));
    }

    public function storeBooking(Request $request)
    {
        $validated = $request->validate([
            'plate_number'   => 'required|string|max:20',
            'wheel_type'     => 'required|in:Roda 4,Roda 2',
            'brand'          => 'required|string|max:100',
            'vehicle_name'   => 'required|string|max:150',
            'vehicle_type'   => 'nullable|string|max:100',
            'fuel_type'      => 'nullable|string|max:60',
            'transmission'   => 'nullable|string|max:60',
            'year'           => 'required|string|max:10',
            'color'          => 'nullable|string|max:100',
            'notes'          => 'nullable|string|max:500',
            'customer_name'  => 'nullable|string|max:120',
            'customer_phone' => 'nullable|string|max:30',
            'booking_type'   => 'required|in:Cuci,Servis,Kombo,Combo',
            'layanan_id'     => 'nullable|integer',
            'complaint'      => 'nullable|string|max:1000',
        ], [
            'plate_number.required' => 'Nomor polisi / plat kendaraan wajib diisi.',
            'wheel_type.required'   => 'Kategori Roda 4 atau Roda 2 wajib dipilih.',
            'brand.required'        => 'Merek kendaraan wajib dipilih atau diisi.',
            'vehicle_name.required' => 'Model / nama kendaraan wajib dipilih atau diisi.',
            'year.required'         => 'Tahun perakitan kendaraan wajib dipilih.',
            'booking_type.required' => 'Silakan pilih jenis layanan yang diinginkan pelanggan.',
        ]);

        // Standarkan ejaan 'Combo' agar seragam antara Online & Walk-In; Roda 2 wajib 'Cuci'
        $wheelType      = $validated['wheel_type'];
        $jumlahRoda     = $wheelType === 'Roda 2' ? 2 : 4;
        $rawType        = $validated['booking_type'] === 'Kombo' ? 'Combo' : $validated['booking_type'];
        $bookingType    = $wheelType === 'Roda 2' ? 'Cuci' : $rawType;

        $todayWib       = now(DailyQuotaService::TZ)->toDateString();
        $plateFormatted = strtoupper(preg_replace('/\s+/', ' ', trim($validated['plate_number'])));
        $plateCompact   = str_replace(' ', '', $plateFormatted);
        $plateVariants  = $this->buildPlateVariants($plateFormatted, $plateCompact);
        $brandUpper     = strtoupper(trim($validated['brand']));
        $modelName      = trim($validated['vehicle_name']);
        $customerName   = trim((string) ($validated['customer_name'] ?? ''));
        $rawPhoneDigits = preg_replace('/[^0-9]/', '', (string) ($validated['customer_phone'] ?? ''));
        $customerPhone  = $this->normalizeWhatsappPhone($rawPhoneDigits);
        $complaintText  = trim((string) ($validated['complaint'] ?? ''));
        $techNotes      = trim((string) ($validated['notes'] ?? ''));

        $userCols        = $this->tableColumns('users');
        $kendaraanCols   = $this->tableColumns('kendaraans');
        $bookingCols     = $this->tableColumns('bookings');
        $hasLayananTable = !empty($this->tableColumns('layanans'));
        $hasItemTable    = !empty($this->tableColumns('booking_items'));

        $operatorId = Auth::guard('kasir')->id()
            ?? Auth::guard('superadmin')->id()
            ?? Auth::id();

        $lock = Cache::lock('walkin_booking_store_' . $todayWib, 10);

        try {
            $booking = $lock->block(5, function () use (
                $validated,
                $wheelType,
                $jumlahRoda,
                $bookingType,
                $todayWib,
                $plateFormatted,
                $plateCompact,
                $plateVariants,
                $brandUpper,
                $modelName,
                $customerName,
                $customerPhone,
                $rawPhoneDigits,
                $complaintText,
                $techNotes,
                $userCols,
                $kendaraanCols,
                $bookingCols,
                $hasLayananTable,
                $hasItemTable,
                $operatorId
            ) {
                return DB::transaction(function () use (
                    $validated,
                    $wheelType,
                    $jumlahRoda,
                    $bookingType,
                    $todayWib,
                    $plateFormatted,
                    $plateCompact,
                    $plateVariants,
                    $brandUpper,
                    $modelName,
                    $customerName,
                    $customerPhone,
                    $rawPhoneDigits,
                    $complaintText,
                    $techNotes,
                    $userCols,
                    $kendaraanCols,
                    $bookingCols,
                    $hasLayananTable,
                    $hasItemTable,
                    $operatorId
                ) {
                    $availability = DailyQuotaService::validateBookingAvailability($todayWib, $bookingType, true);
                    if (!$availability['allowed']) {
                        throw new RuntimeException($availability['message']);
                    }

                    $existingVehicle = Kendaraan::whereIn('plate_number', $plateVariants)
                        ->lockForUpdate()
                        ->first();

                    if (!$existingVehicle) {
                        $fallbackId = Kendaraan::whereRaw("REPLACE(UPPER(plate_number), ' ', '') = ?", [$plateCompact])
                            ->value('id');

                        if ($fallbackId) {
                            $existingVehicle = Kendaraan::where('id', $fallbackId)->lockForUpdate()->first();
                        }
                    }

                    $customer = null;
                    if ($existingVehicle && $existingVehicle->user_id) {
                        $customer = User::lockForUpdate()->find($existingVehicle->user_id);
                    }

                    if (!$customer && $rawPhoneDigits !== '') {
                        $localPhone = str_starts_with($rawPhoneDigits, '62') ? '0' . substr($rawPhoneDigits, 2) : $rawPhoneDigits;
                        $phoneSet   = array_values(array_unique([$rawPhoneDigits, $customerPhone, $localPhone]));

                        if (in_array('phone', $userCols, true)) {
                            $customer = User::whereIn('phone', $phoneSet)->lockForUpdate()->first();
                        }
                        if (!$customer && in_array('phone_number', $userCols, true)) {
                            $customer = User::whereIn('phone_number', $phoneSet)->lockForUpdate()->first();
                        }
                    }

                    if ($customer) {
                        $dirtyUser     = false;
                        $isWalkInDummy = str_ends_with((string) ($customer->email ?? ''), '@autobarito.local')
                            || str_starts_with((string) $customer->name, 'Pelanggan Walk-In');

                        if ($customerName !== '' && $isWalkInDummy && $customer->name !== $customerName) {
                            $customer->name = $customerName;
                            $dirtyUser      = true;
                        }
                        if ($customerPhone !== '') {
                            if (in_array('phone', $userCols, true) && empty($customer->phone)) {
                                $customer->phone = $customerPhone;
                                $dirtyUser       = true;
                            }
                            if (in_array('phone_number', $userCols, true) && empty($customer->phone_number)) {
                                $customer->phone_number = $customerPhone;
                                $dirtyUser              = true;
                            }
                        }
                        if ($dirtyUser) {
                            $customer->save();
                        }
                    } else {
                        $displayName = $customerName !== ''
                            ? $customerName
                            : 'Pelanggan Walk-In (' . $plateFormatted . ')';

                        $uniqueSlug  = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $plateCompact)) . '.' . now(DailyQuotaService::TZ)->format('His') . random_int(10, 99);
                        $userPayload = [
                            'name'     => $displayName,
                            'email'    => 'walkin.' . $uniqueSlug . '@autobarito.local',
                            'password' => Str::random(24),
                        ];

                        if (in_array('role', $userCols, true)) {
                            $userPayload['role'] = 'customer';
                        }
                        if ($customerPhone !== '' && in_array('phone', $userCols, true)) {
                            $userPayload['phone'] = $customerPhone;
                        }
                        if ($customerPhone !== '' && in_array('phone_number', $userCols, true)) {
                            $userPayload['phone_number'] = $customerPhone;
                        }

                        $customer = User::create($userPayload);
                    }

                    $vehicle               = $existingVehicle ?: new Kendaraan();
                    $vehicle->user_id      = $customer->id;
                    $vehicle->plate_number = $plateFormatted;
                    $vehicle->brand        = $brandUpper;
                    $vehicle->vehicle_name = $modelName;

                    if (in_array('jumlah_roda', $kendaraanCols, true)) {
                        $vehicle->jumlah_roda = $jumlahRoda;
                    }
                    if (in_array('wheel_type', $kendaraanCols, true)) {
                        $vehicle->wheel_type = $wheelType;
                    }
                    if (in_array('vehicle_type', $kendaraanCols, true)) {
                        $vehicle->vehicle_type = $validated['vehicle_type'] ?: ($jumlahRoda === 2 ? 'Matic / Skutik' : 'MPV');
                    }
                    if (in_array('fuel_type', $kendaraanCols, true)) {
                        $vehicle->fuel_type = $validated['fuel_type'] ?: 'Bensin';
                    }
                    if (in_array('transmission', $kendaraanCols, true)) {
                        $vehicle->transmission = $validated['transmission'] ?: ($jumlahRoda === 2 ? 'Matic (CVT)' : 'Automatic (AT / CVT)');
                    }
                    if (in_array('year', $kendaraanCols, true)) {
                        $vehicle->year = trim($validated['year']);
                    }
                    if (in_array('color', $kendaraanCols, true)) {
                        $vehicle->color = !empty($validated['color']) ? trim($validated['color']) : 'Putih (Super White)';
                    }
                    if (in_array('notes', $kendaraanCols, true) && $techNotes !== '') {
                        $vehicle->notes = $techNotes;
                    }
                    if (in_array('is_primary', $kendaraanCols, true) && !$existingVehicle) {
                        $vehicle->is_primary = !Kendaraan::where('user_id', $customer->id)->exists();
                    }

                    $vehicle->save();

                    $selectedLayanan = null;
                    if (!empty($validated['layanan_id']) && class_exists(Layanan::class) && $hasLayananTable) {
                        $selectedLayanan = Layanan::find((int) $validated['layanan_id']);
                    }

                    $initialPrice = 0;
                    if ($selectedLayanan) {
                        $initialPrice = (int) ($selectedLayanan->harga ?? $selectedLayanan->price ?? 0);
                    } elseif ($bookingType === 'Cuci') {
                        $initialPrice = $jumlahRoda === 2 ? 15000 : 45000;
                    }

                    $nowWib = now(DailyQuotaService::TZ);
                    do {
                        $bookingCode = 'WLK-' . $nowWib->format('ymd') . '-' . strtoupper(Str::random(4));
                    } while (in_array('booking_code', $bookingCols, true) && Booking::where('booking_code', $bookingCode)->exists());

                    $queueNumber = $this->generateWalkInQueueNumber($todayWib, $bookingType, $bookingCols);
                    $kuotaRow    = DB::table('kuota_harians')->where('tanggal', $todayWib)->first();

                    $combinedComplaint = collect([$complaintText, $techNotes !== '' ? 'Catatan Unit: ' . $techNotes : ''])
                        ->filter()
                        ->join(' | ');

                    $newBooking = new Booking();
                    if (in_array('kuota_harian_id', $bookingCols, true) && $kuotaRow) {
                        $newBooking->kuota_harian_id = $kuotaRow->id;
                    }
                    if (in_array('booking_code', $bookingCols, true)) {
                        $newBooking->booking_code = $bookingCode;
                    }
                    if (in_array('queue_number', $bookingCols, true)) {
                        $newBooking->queue_number = $queueNumber;
                    }
                    if (in_array('nomor_antrean', $bookingCols, true)) {
                        $newBooking->nomor_antrean = $queueNumber;
                    }
                    if (in_array('booking_source', $bookingCols, true)) {
                        $newBooking->booking_source = 'Walk-in (Kasir)';
                    }
                    if (in_array('user_id', $bookingCols, true)) {
                        $newBooking->user_id = $customer->id;
                    }
                    if (in_array('vehicle_id', $bookingCols, true)) {
                        $newBooking->vehicle_id = $vehicle->id;
                    }
                    if (in_array('kendaraan_id', $bookingCols, true)) {
                        $newBooking->kendaraan_id = $vehicle->id;
                    }
                    if (in_array('layanan_id', $bookingCols, true) && $selectedLayanan) {
                        $newBooking->layanan_id = $selectedLayanan->id;
                    }
                    if (in_array('booking_type', $bookingCols, true)) {
                        $newBooking->booking_type = $bookingType;
                    }
                    if (in_array('booking_date', $bookingCols, true)) {
                        $newBooking->booking_date = $todayWib;
                    }
                    if (in_array('booking_time', $bookingCols, true)) {
                        $newBooking->booking_time = $nowWib->format('H:i');
                    }
                    if (in_array('complaint', $bookingCols, true)) {
                        $newBooking->complaint = $combinedComplaint !== '' ? $combinedComplaint : 'Registrasi Walk-In via Kasir';
                    }
                    if (in_array('keluhan', $bookingCols, true)) {
                        $newBooking->keluhan = $combinedComplaint !== '' ? $combinedComplaint : 'Registrasi Walk-In via Kasir';
                    }
                    if (in_array('notes', $bookingCols, true) && $combinedComplaint !== '') {
                        $newBooking->notes = $combinedComplaint;
                    }
                    if (in_array('status', $bookingCols, true)) {
                        $newBooking->status = 'confirmed';
                    }
                    if (in_array('subtotal_services', $bookingCols, true)) {
                        $newBooking->subtotal_services = $initialPrice;
                    }
                    if (in_array('total_price', $bookingCols, true)) {
                        $newBooking->total_price = $initialPrice;
                    }

                    $newBooking->save();

                    if ($selectedLayanan && $hasItemTable) {
                        $layananTitle = $selectedLayanan->nama_layanan ?? $selectedLayanan->name ?? ('Paket ' . $bookingType);
                        BookingItem::create([
                            'booking_id'      => $newBooking->id,
                            'layanan_id'      => $selectedLayanan->id,
                            'item_name'       => $layananTitle,
                            'item_type'       => $bookingType === 'Cuci' ? 'wash' : 'service',
                            'agreed_price'    => $initialPrice,
                            'mechanic_note'   => '[SPK_AWAL] Dipilih saat registrasi Walk-In Kasir',
                            'approval_status' => 'approved',
                            'responded_at'    => now(),
                        ]);

                        if (method_exists($newBooking, 'recalculateTotals')) {
                            $newBooking->recalculateTotals();
                        }
                    } elseif (method_exists($newBooking, 'ensureDefaultItems')) {
                        $newBooking->ensureDefaultItems();
                    }

                    DailyQuotaService::recordUsage($todayWib, $bookingType);

                    AuditLog::record(
                        'KASIR_WALKIN_BOOKING',
                        'Booking',
                        $newBooking->id,
                        $newBooking->booking_code,
                        null,
                        [
                            'plate_number' => $plateFormatted,
                            'queue_number' => $queueNumber,
                            'booking_type' => $bookingType,
                            'total_price'  => (int) $newBooking->total_price,
                        ],
                        "Kasir mendaftarkan Walk-In {$plateFormatted} ({$brandUpper} {$modelName} - {$bookingType} • Antrean {$queueNumber})",
                        $operatorId
                    );

                    return $newBooking;
                });
            });
        } catch (RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        } finally {
            optional($lock)->release();
        }

        return redirect()
            ->route('kasir.antrean')
            ->with('success', 'Tiket Walk-In ' . $booking->booking_code . ' (' . $plateFormatted . ' • ' . $brandUpper . ' ' . $modelName . ' — ' . $bookingType . ') berhasil didaftarkan ke antrean bengkel!');
    }

    private function generateWalkInQueueNumber(string $date, string $bookingType, array $bookingCols): string
    {
        $prefix = match ($bookingType) {
            'Combo', 'Kombo' => 'CMB',
            'Cuci'           => 'WSH',
            default          => 'SRV',
        };

        $dateCol = in_array('booking_date', $bookingCols, true) ? 'booking_date' : 'tanggal_booking';
        $typeCol = in_array('booking_type', $bookingCols, true) ? 'booking_type' : 'jenis_booking';

        $types = in_array($bookingType, ['Combo', 'Kombo'], true) ? ['Combo', 'Kombo'] : [$bookingType];

        $countToday = Booking::where($dateCol, $date)
            ->whereIn($typeCol, $types)
            ->lockForUpdate()
            ->count();

        return $prefix . '-' . str_pad((string) ($countToday + 1), 2, '0', STR_PAD_LEFT);
    }

    private function buildPlateVariants(string $plateFormatted, string $plateCompact): array
    {
        $variants = [$plateFormatted, $plateCompact];

        if (preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{0,3})$/', $plateCompact, $matches)) {
            $standard   = trim($matches[1] . ' ' . $matches[2] . ' ' . $matches[3]);
            $variants[] = $standard;
        }

        return array_values(array_unique(array_filter($variants)));
    }

    private function normalizeWhatsappPhone(string $digits): string
    {
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }
}
