<?php

namespace Database\Seeders;

use App\Models\KuotaHarian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $isLocal = app()->environment('local', 'testing');

        $superAdminPass = env('SEED_SUPERADMIN_PASSWORD', $isLocal ? 'password' : null);
        $kasirPass      = env('SEED_KASIR_PASSWORD', $isLocal ? 'password' : null);
        $customerPass   = env('SEED_CUSTOMER_PASSWORD', $isLocal ? 'password' : null);

        if (!$superAdminPass || !$kasirPass || !$customerPass) {
            throw new RuntimeException('Set SEED_SUPERADMIN_PASSWORD, SEED_KASIR_PASSWORD, dan SEED_CUSTOMER_PASSWORD di .env sebelum seeding di non-local.');
        }

        User::updateOrCreate(
            ['email' => 'superadmin@autobarito.com'],
            [
                'name'     => 'Super Admin Barito',
                'phone'    => env('SEED_ADMIN_PHONE', '082110744982'),
                'role'     => 'superadmin',
                'password' => Hash::make($superAdminPass),
            ]
        );

        User::updateOrCreate(
            ['email' => 'kasir@autobarito.com'],
            [
                'name'     => 'Kasir Utama Barito',
                'phone'    => env('SEED_KASIR_PHONE', '082110744982'),
                'role'     => 'kasir',
                'password' => Hash::make($kasirPass),
            ]
        );

        User::updateOrCreate(
            ['email' => 'customer@autobarito.com'],
            [
                'name'     => 'Customer Garage',
                'phone'    => env('SEED_CUSTOMER_PHONE', '082110744982'),
                'role'     => 'customer',
                'password' => Hash::make($customerPass),
            ]
        );

        if (class_exists(KuotaHarian::class) && Schema::hasTable('kuota_harians')) {
            KuotaHarian::firstOrCreate(
                ['tanggal' => null],
                [
                    'kuota_servis'       => 10,
                    'terpakai_servis'    => 0,
                    'kuota_kombo'        => 5,
                    'terpakai_kombo'     => 0,
                    'kuota_cuci'         => 0,
                    'terpakai_cuci'      => 0,
                    'is_open'            => true,
                    'auto_lock_on_zero'  => true,
                    'status_operasional' => 'buka',
                ]
            );

            KuotaHarian::firstOrCreate(
                ['tanggal' => Carbon::today('Asia/Jakarta')->toDateString()],
                [
                    'kuota_servis'       => 10,
                    'terpakai_servis'    => 0,
                    'kuota_kombo'        => 5,
                    'terpakai_kombo'     => 0,
                    'kuota_cuci'         => 0,
                    'terpakai_cuci'      => 0,
                    'is_open'            => true,
                    'auto_lock_on_zero'  => true,
                    'status_operasional' => 'buka',
                ]
            );
        }

        if (class_exists(LayananSeeder::class) && Schema::hasTable('layanans')) {
            $this->call(LayananSeeder::class);
        }
    }
}
