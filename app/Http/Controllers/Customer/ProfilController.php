<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Kendaraan;
use App\Models\TipeKendaraan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class ProfilController extends Controller
{
    public function index()
    {
        $vehicles = Kendaraan::with('tipeKendaraan')
            ->where('user_id', Auth::id())
            ->orderByDesc('is_primary')
            ->latest()
            ->get();

        $tipeKendaraans = TipeKendaraan::orderByDesc('jumlah_roda')
            ->orderBy('nama_tipe')
            ->get();

        return view('customer.profil.index', compact('vehicles', 'tipeKendaraans'));
    }

    public function create()
    {
        $tipeKendaraans = TipeKendaraan::orderByDesc('jumlah_roda')
            ->orderBy('nama_tipe')
            ->get();

        return view('customer.profil.create', compact('tipeKendaraans'));
    }

    public function store(Request $request)
    {
        // Konversi otomatis wheel_type ("Roda 4" / "Roda 2") menjadi jumlah_roda (4 / 2)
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

        $validated = $request->validate([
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

        $userId = Auth::id();
        $rodaInt = (int) $validated['jumlah_roda'];

        // Cocokkan tipe_kendaraan_id otomatis dari vehicle_type jika belum dikirim langsung
        $tipeId = $validated['tipe_kendaraan_id'] ?? null;
        if (empty($tipeId) && !empty($validated['vehicle_type'])) {
            $matchedTipe = TipeKendaraan::where('jumlah_roda', $rodaInt)
                ->where('nama_tipe', 'like', '%' . trim($validated['vehicle_type']) . '%')
                ->first();
            $tipeId = $matchedTipe?->id;
        }

        $hasAnyVehicle = Kendaraan::where('user_id', $userId)->exists();
        $isPrimary = $request->boolean('is_primary') || !$hasAnyVehicle;

        if ($isPrimary) {
            Kendaraan::where('user_id', $userId)->update(['is_primary' => false]);
        }

        $payload = [
            'user_id'           => $userId,
            'tipe_kendaraan_id' => $tipeId,
            'plate_number'      => strtoupper(trim($validated['plate_number'])),
            'vehicle_name'      => trim($validated['vehicle_name']),
            'brand'             => strtoupper(trim($validated['brand'])),
            'jumlah_roda'       => $rodaInt,
            'year'              => !empty($validated['year']) ? trim($validated['year']) : date('Y'),
            'color'             => !empty($validated['color']) ? trim($validated['color']) : 'Putih (Super White)',
            'is_primary'        => $isPrimary,
        ];

        if (Schema::hasColumn('kendaraans', 'vehicle_type') && !empty($validated['vehicle_type'])) {
            $payload['vehicle_type'] = trim($validated['vehicle_type']);
        }
        if (Schema::hasColumn('kendaraans', 'fuel_type') && !empty($validated['fuel_type'])) {
            $payload['fuel_type'] = trim($validated['fuel_type']);
        }
        if (Schema::hasColumn('kendaraans', 'transmission') && !empty($validated['transmission'])) {
            $payload['transmission'] = trim($validated['transmission']);
        }
        if (Schema::hasColumn('kendaraans', 'notes') && !empty($validated['notes'])) {
            $payload['notes'] = trim($validated['notes']);
        }

        Kendaraan::create($payload);

        return redirect()->route('customer.garasi')
            ->with('success', 'Unit kendaraan baru berhasil ditambahkan ke Garasi VIP Anda.');
    }

    public function update(Request $request, int|string $id)
    {
        $vehicle = Kendaraan::where('user_id', Auth::id())->findOrFail($id);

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

        $validated = $request->validate([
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

        $rodaInt = (int) $validated['jumlah_roda'];
        $tipeId = $validated['tipe_kendaraan_id'] ?? $vehicle->tipe_kendaraan_id;
        if (empty($tipeId) && !empty($validated['vehicle_type'])) {
            $matchedTipe = TipeKendaraan::where('jumlah_roda', $rodaInt)
                ->where('nama_tipe', 'like', '%' . trim($validated['vehicle_type']) . '%')
                ->first();
            $tipeId = $matchedTipe?->id;
        }

        $setPrimary = $request->boolean('is_primary');
        if ($setPrimary) {
            Kendaraan::where('user_id', Auth::id())
                ->where('id', '!=', $vehicle->id)
                ->update(['is_primary' => false]);
        }

        $payload = [
            'tipe_kendaraan_id' => $tipeId,
            'plate_number'      => strtoupper(trim($validated['plate_number'])),
            'vehicle_name'      => trim($validated['vehicle_name']),
            'brand'             => strtoupper(trim($validated['brand'])),
            'jumlah_roda'       => $rodaInt,
            'year'              => !empty($validated['year']) ? trim($validated['year']) : $vehicle->year,
            'color'             => !empty($validated['color']) ? trim($validated['color']) : $vehicle->color,
            'is_primary'        => $setPrimary ? true : $vehicle->is_primary,
        ];

        if (Schema::hasColumn('kendaraans', 'vehicle_type') && array_key_exists('vehicle_type', $validated)) {
            $payload['vehicle_type'] = $validated['vehicle_type'] ? trim($validated['vehicle_type']) : null;
        }
        if (Schema::hasColumn('kendaraans', 'fuel_type') && array_key_exists('fuel_type', $validated)) {
            $payload['fuel_type'] = $validated['fuel_type'] ? trim($validated['fuel_type']) : null;
        }
        if (Schema::hasColumn('kendaraans', 'transmission') && array_key_exists('transmission', $validated)) {
            $payload['transmission'] = $validated['transmission'] ? trim($validated['transmission']) : null;
        }
        if (Schema::hasColumn('kendaraans', 'notes') && array_key_exists('notes', $validated)) {
            $payload['notes'] = $validated['notes'] ? trim($validated['notes']) : null;
        }

        $vehicle->update($payload);

        return redirect()->route('customer.garasi')
            ->with('success', 'Data kendaraan ' . $vehicle->plate_number . ' berhasil diperbarui.');
    }

    public function setPrimary(int|string $id)
    {
        $userId = Auth::id();
        $vehicle = Kendaraan::where('user_id', $userId)->findOrFail($id);

        Kendaraan::where('user_id', $userId)->update(['is_primary' => false]);
        $vehicle->update(['is_primary' => true]);

        return redirect()->route('customer.garasi')
            ->with('success', $vehicle->plate_number . ' (' . $vehicle->vehicle_name . ') ditetapkan sebagai Primary Machine.');
    }

    public function destroy(int|string $id)
    {
        $userId = Auth::id();
        $vehicle = Kendaraan::where('user_id', $userId)->findOrFail($id);
        $wasPrimary = $vehicle->is_primary;
        $plate = $vehicle->plate_number;

        $vehicle->delete();

        if ($wasPrimary) {
            $nextVehicle = Kendaraan::where('user_id', $userId)->latest()->first();
            if ($nextVehicle) {
                $nextVehicle->update(['is_primary' => true]);
            }
        }

        return redirect()->route('customer.garasi')
            ->with('success', 'Unit kendaraan ' . $plate . ' telah dihapus dari garasi.');
    }
}
