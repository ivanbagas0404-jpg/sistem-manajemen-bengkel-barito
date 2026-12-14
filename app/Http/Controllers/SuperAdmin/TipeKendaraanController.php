<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\TipeKendaraan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TipeKendaraanController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_tipe' => ['required', 'string', 'max:100'],
            'jumlah_roda' => ['required', 'in:2,4'],
        ]);

        $exists = TipeKendaraan::where('jumlah_roda', (int) $validated['jumlah_roda'])
            ->whereRaw('LOWER(nama_tipe) = ?', [strtolower(trim($validated['nama_tipe']))])
            ->exists();

        if ($exists) {
            return back()->with('error', "Tipe '{$validated['nama_tipe']}' untuk Roda {$validated['jumlah_roda']} sudah terdaftar.");
        }

        DB::transaction(function () use ($validated) {
            $tipe = TipeKendaraan::create([
                'nama_tipe' => trim($validated['nama_tipe']),
                'jumlah_roda' => (int) $validated['jumlah_roda'],
            ]);

            AuditLog::record(
                'CREATE_VEHICLE_TYPE',
                'TipeKendaraan',
                $tipe->id,
                $tipe->nama_tipe,
                null,
                $tipe->toArray(),
                'Penambahan Master Tipe Kendaraan oleh Super Admin'
            );
        });

        return back()->with('success', "Master Tipe '{$validated['nama_tipe']}' berhasil ditambahkan.");
    }

    public function update(Request $request, TipeKendaraan $tipeKendaraan): RedirectResponse
    {
        $validated = $request->validate([
            'nama_tipe' => ['required', 'string', 'max:100'],
            'jumlah_roda' => ['required', 'in:2,4'],
        ]);

        DB::transaction(function () use ($tipeKendaraan, $validated) {
            $old = $tipeKendaraan->only(['nama_tipe', 'jumlah_roda']);
            $tipeKendaraan->update([
                'nama_tipe' => trim($validated['nama_tipe']),
                'jumlah_roda' => (int) $validated['jumlah_roda'],
            ]);

            AuditLog::record(
                'UPDATE_VEHICLE_TYPE',
                'TipeKendaraan',
                $tipeKendaraan->id,
                $tipeKendaraan->nama_tipe,
                $old,
                $tipeKendaraan->only(['nama_tipe', 'jumlah_roda']),
                'Pembaruan Master Tipe Kendaraan'
            );
        });

        return back()->with('success', "Master Tipe '{$tipeKendaraan->nama_tipe}' berhasil diperbarui.");
    }

    public function destroy(TipeKendaraan $tipeKendaraan): RedirectResponse
    {
        if ($tipeKendaraan->kendaraans()->exists()) {
            return back()->with('error', "Tipe '{$tipeKendaraan->nama_tipe}' masih digunakan oleh unit kendaraan aktif.");
        }

        if (method_exists($tipeKendaraan, 'layanans') && $tipeKendaraan->layanans()->exists()) {
            return back()->with('error', "Tipe '{$tipeKendaraan->nama_tipe}' masih terikat dengan matriks tarif layanan.");
        }

        DB::transaction(function () use ($tipeKendaraan) {
            $name = $tipeKendaraan->nama_tipe;
            $id = $tipeKendaraan->id;
            $tipeKendaraan->delete();

            AuditLog::record(
                'DELETE_VEHICLE_TYPE',
                'TipeKendaraan',
                $id,
                $name,
                ['nama_tipe' => $name],
                null,
                'Penghapusan Master Tipe Kendaraan yang tidak terpakai'
            );
        });

        return back()->with('success', 'Master Tipe Kendaraan berhasil dihapus.');
    }

    public function seedStandards(): RedirectResponse
    {
        $presets = [
            ['nama_tipe' => 'SUV', 'jumlah_roda' => 4],
            ['nama_tipe' => 'MPV', 'jumlah_roda' => 4],
            ['nama_tipe' => 'Hatchback / LCGC', 'jumlah_roda' => 4],
            ['nama_tipe' => 'Sedan / Coupe', 'jumlah_roda' => 4],
            ['nama_tipe' => 'Pick Up / Double Cabin', 'jumlah_roda' => 4],
            ['nama_tipe' => 'Matic / Motor Umum', 'jumlah_roda' => 2],
            ['nama_tipe' => 'Sport / Naked / Trail', 'jumlah_roda' => 2],
            ['nama_tipe' => 'Bebek / Cub', 'jumlah_roda' => 2],
            ['nama_tipe' => 'Big Bike / Moge (>250cc)', 'jumlah_roda' => 2],
        ];

        $added = 0;
        DB::transaction(function () use ($presets, &$added) {
            foreach ($presets as $p) {
                $exists = TipeKendaraan::where('jumlah_roda', $p['jumlah_roda'])
                    ->whereRaw('LOWER(nama_tipe) = ?', [strtolower($p['nama_tipe'])])
                    ->exists();

                if (!$exists) {
                    TipeKendaraan::create($p);
                    $added++;
                }
            }
        });

        if ($added === 0) {
            return back()->with('success', 'Seluruh preset standar Master Tipe R4 & R2 sudah tersedia lengkap.');
        }

        return back()->with('success', "Berhasil menambahkan {$added} Master Tipe standar R4 & R2. Klik tombol Auto-Map untuk memetakan unit secara otomatis.");
    }
}
