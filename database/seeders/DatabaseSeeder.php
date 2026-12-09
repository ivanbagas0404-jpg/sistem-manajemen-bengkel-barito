<?php

namespace Database\Seeders;

use App\Models\KuotaHarian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Super Admin / Owner (Full Access)
        User::updateOrCreate(
            ['email' => 'superadmin@autobarito.com'],
            [
                'name'     => 'Super Admin Barito',
                'phone'    => '082110744982',
                'role'     => 'superadmin',
                'password' => Hash::make('password'),
            ]
        );

        // 2. Akun Kasir POS
        User::updateOrCreate(
            ['email' => 'kasir@autobarito.com'],
            [
                'name'     => 'Kasir Utama Barito',
                'phone'    => '082110744982',
                'role'     => 'kasir',
                'password' => Hash::make('password'),
            ]
        );

        // 3. Akun Customer / Pelanggan
        User::updateOrCreate(
            ['email' => 'customer@autobarito.com'],
            [
                'name'     => 'Customer Garage',
                'phone'    => '082110744982',
                'role'     => 'customer',
                'password' => Hash::make('password'),
            ]
        );

        // 4. Kuota Harian Default untuk Hari Ini (agar KPI Kuota Servis langsung terbaca)
        if (class_exists(KuotaHarian::class) && Schema::hasTable('kuota_harians')) {
            KuotaHarian::firstOrCreate(
                ['tanggal' => Carbon::today()->toDateString()],
                [
                    'kuota_servis'    => 10,
                    'terpakai_servis' => 0,
                    'kuota_cuci'      => 25,
                    'terpakai_cuci'   => 0,
                    'is_open'         => true,
                ]
            );
        }

        // Jalankan LayananSeeder jika tabel layanans masih kosong
        if (class_exists(LayananSeeder::class) && Schema::hasTable('layanans')) {
            $this->call(LayananSeeder::class);
        }
    }
}
