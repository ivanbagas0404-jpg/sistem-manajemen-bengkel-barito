<?php

namespace Database\Seeders;

use App\Models\Layanan;
use App\Models\TipeKendaraan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LayananSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pastikan referensi Tipe Kendaraan Roda 4 & Roda 2 tersedia
        $tipe4 = TipeKendaraan::where('jumlah_roda', 4)->first();
        if (!$tipe4) {
            $tipe4 = new TipeKendaraan();
            $tipe4->forceFill($this->filterColumns('tipe_kendaraans', [
                'nama_tipe'   => 'MPV / Mobil Umum',
                'jumlah_roda' => 4,
                'deskripsi'   => 'Kategori kendaraan roda empat',
            ]));
            $tipe4->save();
        }

        $tipe2 = TipeKendaraan::where('jumlah_roda', 2)->first();
        if (!$tipe2) {
            $tipe2 = new TipeKendaraan();
            $tipe2->forceFill($this->filterColumns('tipe_kendaraans', [
                'nama_tipe'   => 'Matic / Motor Umum',
                'jumlah_roda' => 2,
                'deskripsi'   => 'Kategori kendaraan roda dua',
            ]));
            $tipe2->save();
        }

        // 2. Master Data Tarif Layanan Resmi Auto Barito Garage
        $masterLayanan = [
            [
                'kode_layanan'      => 'SRV-4W-01',
                'tipe_kendaraan_id' => $tipe4->id,
                'nama_layanan'      => 'Servis Berkala & Tune Up',
                'kategori'          => 'Servis',
                'jumlah_roda'       => 4,
                'harga'             => 350000,
                'estimasi_menit'    => 90,
                'durasi_menit'      => 90,
                'is_active'         => true,
                'deskripsi'         => 'Pengecekan menyeluruh mesin, rem, kaki-kaki, filter udara, scan ECU, serta penyetelan performa.',
            ],
            [
                'kode_layanan'      => 'WSH-4W-01',
                'tipe_kendaraan_id' => $tipe4->id,
                'nama_layanan'      => 'Cuci Mobil Hidrolik & Vakum',
                'kategori'          => 'Cuci',
                'jumlah_roda'       => 4,
                'harga'             => 45000,
                'estimasi_menit'    => 45,
                'durasi_menit'      => 45,
                'is_active'         => true,
                'deskripsi'         => 'Cuci kolong hidrolik, snow wash pH netral, pembersihan interior vakum, dan semir ban.',
            ],
            [
                'kode_layanan'      => 'CMB-4W-01',
                'tipe_kendaraan_id' => $tipe4->id,
                'nama_layanan'      => 'Paket Combo (Servis Berkala + Cuci Hidrolik)',
                'kategori'          => 'Combo',
                'jumlah_roda'       => 4,
                'harga'             => 380000,
                'estimasi_menit'    => 120,
                'durasi_menit'      => 120,
                'is_active'         => true,
                'deskripsi'         => 'Perawatan lengkap mesin dan kaki-kaki sekaligus cuci bersih kolong & bodi dalam satu kunjungan.',
            ],
            [
                'kode_layanan'      => 'WSH-2W-01',
                'tipe_kendaraan_id' => $tipe2->id,
                'nama_layanan'      => 'Cuci Motor Cepat & Semir Ban',
                'kategori'          => 'Cuci',
                'jumlah_roda'       => 2,
                'harga'             => 15000,
                'estimasi_menit'    => 25,
                'durasi_menit'      => 25,
                'is_active'         => true,
                'deskripsi'         => 'Cuci bersih seluruh bodi motor, area rantai/CVT luar, pengeringan microfiber, dan semir ban.',
            ],
        ];

        $cols = Schema::getColumnListing('layanans');

        foreach ($masterLayanan as $item) {
            $query = Layanan::where('nama_layanan', $item['nama_layanan']);
            if (in_array('kode_layanan', $cols)) {
                $query->orWhere('kode_layanan', $item['kode_layanan']);
            }

            if (!$query->first()) {
                $layanan = new Layanan();
                $layanan->forceFill($this->filterColumns('layanans', $item));
                $layanan->save();
            }
        }
    }

    private function filterColumns(string $table, array $data): array
    {
        $cols = Schema::getColumnListing($table);
        return array_intersect_key($data, array_flip($cols));
    }
}
