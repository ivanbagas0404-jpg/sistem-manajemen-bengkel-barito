<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Kendaraan;
use App\Models\TipeKendaraan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProfilController extends Controller
{
    private function currentCustomerId(): int
    {
        return (int) (Auth::guard('customer')->id() ?? Auth::id());
    }

    private function getKendaraanColumns(): array
    {
        return Cache::rememberForever('schema_cols_kendaraans_v1', function () {
            return Schema::hasTable('kendaraans') ? Schema::getColumnListing('kendaraans') : [];
        });
    }

    public function index()
    {
        $userId = $this->currentCustomerId();

        $vehicles = Kendaraan::with('tipeKendaraan')
            ->where('user_id', $userId)
            ->orderByDesc('is_primary')
            ->latest()
            ->get();

        $tipeKendaraans = TipeKendaraan::ordered()->get();

        return view('customer.profil.index', compact('vehicles', 'tipeKendaraans'));
    }

    public function create()
    {
        $tipeKendaraans = TipeKendaraan::ordered()->get();

        return view('customer.profil.create', compact('tipeKendaraans'));
    }

    public function store(Request $request)
    {
        $userId          = $this->currentCustomerId();
        $validated       = $this->validateVehicleRequest($request);
        $normalizedPlate = Kendaraan::formatPlate($validated['plate_number']);
        $compactPlate    = Kendaraan::compactPlate($normalizedPlate);

        $duplicateExists = Kendaraan::where('user_id', $userId)
            ->whereRaw('REPLACE(UPPER(plate_number), " ", "") = ?', [$compactPlate])
            ->exists();

        if ($duplicateExists) {
            return back()
                ->withInput()
                ->withErrors(['plate_number' => "Plat nomor {$normalizedPlate} sudah terdaftar di Garasi Anda."]);
        }

        DB::transaction(function () use ($request, $validated, $userId, $normalizedPlate) {
            $hasAnyVehicle = Kendaraan::where('user_id', $userId)->lockForUpdate()->exists();
            $isPrimary     = $request->boolean('is_primary') || !$hasAnyVehicle;

            if ($isPrimary) {
                Kendaraan::where('user_id', $userId)->update(['is_primary' => false]);
            }

            $payload = $this->buildVehiclePayload($validated, $userId, $normalizedPlate, $isPrimary);
            Kendaraan::create($payload);
        });

        return redirect()->route('customer.garasi')
            ->with('success', 'Unit kendaraan baru berhasil ditambahkan ke Garasi VIP Anda.');
    }

    public function update(Request $request, int|string $id)
    {
        $userId  = $this->currentCustomerId();
        $vehicle = Kendaraan::where('user_id', $userId)->findOrFail($id);

        $validated       = $this->validateVehicleRequest($request);
        $normalizedPlate = Kendaraan::formatPlate($validated['plate_number']);
        $compactPlate    = Kendaraan::compactPlate($normalizedPlate);

        $duplicateExists = Kendaraan::where('user_id', $userId)
            ->where('id', '!=', $vehicle->id)
            ->whereRaw('REPLACE(UPPER(plate_number), " ", "") = ?', [$compactPlate])
            ->exists();

        if ($duplicateExists) {
            return back()
                ->withInput()
                ->withErrors(['plate_number' => "Plat nomor {$normalizedPlate} sudah digunakan oleh unit lain di Garasi Anda."]);
        }

        $setPrimary = $request->boolean('is_primary');

        DB::transaction(function () use ($userId, $vehicle, $validated, $normalizedPlate, $setPrimary) {
            if ($setPrimary) {
                Kendaraan::where('user_id', $userId)
                    ->where('id', '!=', $vehicle->id)
                    ->update(['is_primary' => false]);
            }

            $payload = $this->buildVehiclePayload(
                $validated,
                $userId,
                $normalizedPlate,
                $setPrimary ? true : (bool) $vehicle->is_primary,
                $vehicle
            );

            $vehicle->update($payload);
        });

        return redirect()->route('customer.garasi')
            ->with('success', 'Data kendaraan ' . $vehicle->fresh()->plate_number . ' berhasil diperbarui.');
    }

    public function setPrimary(int|string $id)
    {
        $userId  = $this->currentCustomerId();
        $vehicle = Kendaraan::where('user_id', $userId)->findOrFail($id);

        DB::transaction(function () use ($userId, $vehicle) {
            Kendaraan::where('user_id', $userId)->update(['is_primary' => false]);
            $vehicle->update(['is_primary' => true]);
        });

        return redirect()->route('customer.garasi')
            ->with('success', $vehicle->plate_number . ' (' . $vehicle->vehicle_name . ') ditetapkan sebagai Primary Machine.');
    }

    public function destroy(int|string $id)
    {
        $userId  = $this->currentCustomerId();
        $vehicle = Kendaraan::where('user_id', $userId)->findOrFail($id);

        $hasActiveBooking = Booking::where('kendaraan_id', $vehicle->id)
            ->whereIn('status', [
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
            ])
            ->exists();

        if ($hasActiveBooking) {
            return back()->with('error', "Unit {$vehicle->plate_number} sedang dalam antrean atau proses pengerjaan aktif sehingga tidak dapat dihapus saat ini.");
        }

        $plate = $vehicle->plate_number;

        DB::transaction(function () use ($userId, $vehicle) {
            $wasPrimary = (bool) $vehicle->is_primary;
            $vehicle->delete();

            if ($wasPrimary) {
                $nextVehicle = Kendaraan::where('user_id', $userId)->latest('id')->first();
                if ($nextVehicle) {
                    $nextVehicle->update(['is_primary' => true]);
                }
            }
        });

        return redirect()->route('customer.garasi')
            ->with('success', 'Unit kendaraan ' . $plate . ' telah dihapus dari garasi.');
    }

    private function validateVehicleRequest(Request $request): array
    {
        $jumlahRoda = $request->input('jumlah_roda');
        if (empty($jumlahRoda) && $request->filled('wheel_type')) {
            $wt = strtolower(trim((string) $request->input('wheel_type')));
            if (str_contains($wt, '2')) {
                $jumlahRoda = 2;
            } elseif (str_contains($wt, '4')) {
                $jumlahRoda = 4;
            }
        }
        $request->merge(['jumlah_roda' => $jumlahRoda]);

        return $request->validate([
            'plate_number'      => 'required|string|max:20',
            'jumlah_roda'       => 'required|in:2,4',
            'tipe_kendaraan_id' => 'nullable|exists:tipe_kendaraans,id',
            'brand'             => 'required|string|max:100',
            'vehicle_name'      => 'required|string|max:150',
            'vehicle_type'      => 'nullable|string|max:100',
            'fuel_type'         => 'nullable|string|max:50',
            'transmission'      => 'nullable|string|max:50',
            'year'              => 'nullable|string|max:10',
            'color'             => 'nullable|string|max:100',
            'notes'             => 'nullable|string|max:500',
        ]);
    }

    private function buildVehiclePayload(
        array $validated,
        int $userId,
        string $normalizedPlate,
        bool $isPrimary,
        ?Kendaraan $existing = null
    ): array {
        $rodaInt = (int) $validated['jumlah_roda'];
        $tipeId  = $validated['tipe_kendaraan_id'] ?? $existing?->tipe_kendaraan_id;

        if (empty($tipeId) && !empty($validated['vehicle_type'])) {
            $matchedTipe = TipeKendaraan::where('jumlah_roda', $rodaInt)
                ->where('nama_tipe', 'like', '%' . trim((string) $validated['vehicle_type']) . '%')
                ->first();
            $tipeId = $matchedTipe?->id;
        }

        $cols    = $this->getKendaraanColumns();
        $payload = [
            'user_id'           => $userId,
            'tipe_kendaraan_id' => $tipeId,
            'plate_number'      => $normalizedPlate,
            'vehicle_name'      => trim((string) $validated['vehicle_name']),
            'brand'             => strtoupper(trim((string) $validated['brand'])),
            'jumlah_roda'       => $rodaInt,
            'year'              => !empty($validated['year']) ? trim((string) $validated['year']) : ($existing?->year ?? date('Y')),
            'color'             => !empty($validated['color']) ? trim((string) $validated['color']) : ($existing?->color ?? 'Putih (Super White)'),
            'is_primary'        => $isPrimary,
        ];

        foreach (['vehicle_type', 'fuel_type', 'transmission', 'notes'] as $optionalCol) {
            if (in_array($optionalCol, $cols, true) && array_key_exists($optionalCol, $validated)) {
                $payload[$optionalCol] = filled($validated[$optionalCol]) ? trim((string) $validated[$optionalCol]) : null;
            }
        }

        return $payload;
    }
}
