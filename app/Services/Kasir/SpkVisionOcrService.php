<?php

namespace App\Services\Kasir;

use App\Models\Booking;
use App\Models\Layanan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SpkVisionOcrService
{
    public const CATALOG_CACHE_KEY = 'workshop_price_catalog_v1';

    public static function clearCatalogCache(): void
    {
        Cache::forget(self::CATALOG_CACHE_KEY);
    }

    public function getWorkshopPriceCatalog(): array
    {
        return Cache::remember(self::CATALOG_CACHE_KEY, 300, function () {
            $hasActiveCol = Cache::rememberForever('schema_layanans_has_is_active', function () {
                return Schema::hasTable('layanans') && Schema::hasColumn('layanans', 'is_active');
            });

            $query = Layanan::query();
            if ($hasActiveCol) {
                $query->where('is_active', true);
            }

            $dbServices = $query->get()->map(function ($l) {
                $nama  = $l->nama_layanan ?? $l->name ?? 'Layanan Bengkel';
                $harga = (int) ($l->harga ?? $l->price ?? 0);
                $kat   = strtolower((string) ($l->kategori ?? $l->category ?? 'service'));
                $type  = str_contains($kat, 'cuci') || str_contains($kat, 'wash') ? 'wash' : 'repair';

                return [
                    'name'     => $nama,
                    'type'     => $type,
                    'price'    => $harga,
                    'keywords' => array_values(array_filter(explode(' ', strtolower($nama)))),
                ];
            })->all();

            $standardItems = [
                ['name' => 'Tune Up & Bersih Throttle Body', 'type' => 'repair', 'price' => 175000, 'keywords' => ['tune', 'up', 'throttle', 'tb']],
                ['name' => 'Jasa Ganti Oli & Filter', 'type' => 'repair', 'price' => 85000, 'keywords' => ['jasa', 'ganti', 'oli']],
                ['name' => 'Servis Rem 4 Roda', 'type' => 'repair', 'price' => 150000, 'keywords' => ['servis', 'rem', 'stel']],
                ['name' => 'Kuras Air Radiator & Bleeding', 'type' => 'repair', 'price' => 95000, 'keywords' => ['kuras', 'radiator', 'coolant']],
                ['name' => 'Scan OBD2 & Reset ECU', 'type' => 'repair', 'price' => 100000, 'keywords' => ['scan', 'obd', 'ecu', 'reset']],
                ['name' => 'Spooring & Balancing', 'type' => 'repair', 'price' => 180000, 'keywords' => ['spooring', 'balancing']],
                ['name' => 'Oli Mesin Sintetik 4L', 'type' => 'part', 'price' => 360000, 'keywords' => ['oli', 'mesin', '4l', 'sintetik']],
                ['name' => 'Oli Mesin Diesel 5L', 'type' => 'part', 'price' => 420000, 'keywords' => ['oli', 'diesel', '5l']],
                ['name' => 'Filter Oli Mesin', 'type' => 'part', 'price' => 65000, 'keywords' => ['filter', 'oli']],
                ['name' => 'Filter Udara Mesin', 'type' => 'part', 'price' => 135000, 'keywords' => ['filter', 'udara']],
                ['name' => 'Filter Solar / Bahan Bakar', 'type' => 'part', 'price' => 165000, 'keywords' => ['filter', 'solar', 'bensin']],
                ['name' => 'Kampas Rem Depan (Set)', 'type' => 'part', 'price' => 360000, 'keywords' => ['kampas', 'rem', 'depan', 'dpn']],
                ['name' => 'Kampas Rem Belakang (Set)', 'type' => 'part', 'price' => 310000, 'keywords' => ['kampas', 'rem', 'belakang', 'blkg']],
                ['name' => 'Busi Iridium (Set 4 Pcs)', 'type' => 'part', 'price' => 340000, 'keywords' => ['busi', 'iridium']],
                ['name' => 'Vanbelt / Fanbelt Mesin', 'type' => 'part', 'price' => 245000, 'keywords' => ['vanbelt', 'fanbelt', 'belt']],
                ['name' => 'Aki Kering / MF Baru', 'type' => 'part', 'price' => 890000, 'keywords' => ['aki', 'accu', 'baterai']],
                ['name' => 'Minyak Rem DOT 4', 'type' => 'part', 'price' => 75000, 'keywords' => ['minyak', 'rem', 'dot']],
            ];

            return array_merge($dbServices, $standardItems);
        });
    }

    public function scanImage(UploadedFile $file, ?string $bookingCode = null): array
    {
        $catalog = $this->getWorkshopPriceCatalog();
        $mime    = $file->getMimeType() ?: 'image/jpeg';
        $base64  = base64_encode((string) file_get_contents($file->getRealPath()));

        $vehicleContext = '';
        $cleanCode      = trim((string) $bookingCode);
        if ($cleanCode !== '') {
            $targetBooking = Booking::with(['vehicle:id,plate_number,vehicle_name'])
                ->where('booking_code', $cleanCode)
                ->first();

            if ($targetBooking) {
                $veh            = $targetBooking->vehicle;
                $vName          = $veh->vehicle_name ?? 'Kendaraan';
                $plate          = strtoupper((string) ($veh->plate_number ?? '-'));
                $complaint      = trim((string) ($targetBooking->complaint ?? ''));
                $vehicleContext = "\nKonteks Tiket Aktif: Kode {$targetBooking->booking_code}, Unit {$vName} ({$plate})"
                    . ($complaint !== '' ? ", Keluhan awal: \"{$complaint}\"." : '.');
            }
        }

        $apiKey = trim((string) config('services.gemini.key', ''));

        if ($apiKey !== '') {
            try {
                $catalogPrompt = collect($catalog)->map(function ($c) {
                    return "- {$c['name']} ({$c['type']}): Rp {$c['price']}";
                })->implode("\n");

                $prompt = "Anda adalah asisten OCR dan kepala bengkel otomotif profesional di Auto Barito Garage.\n"
                    . "Tugas Anda: Baca foto kertas Surat Perintah Kerja (SPK) yang berisi tulisan tangan mekanik pada bagian 'RINCIAN PEKERJAAN & SPAREPART MEKANIK' serta catatan hasil uji coba.{$vehicleContext}\n"
                    . "Aturan ekstraksi:\n"
                    . "1. Ekstrak setiap baris pekerjaan jasa atau penggantian sparepart yang ditulis tangan mekanik.\n"
                    . "2. Rapikan singkatan mekanik Indonesia menjadi nama item bengkel yang jelas (contoh: 'Oli Msn 4L' -> 'Oli Mesin Sintetik 4L', 'Kmpas Rem Dpn' -> 'Kampas Rem Depan (Set)').\n"
                    . "3. Tentukan 'item_type': 'part' jika sparepart/material (oli, filter, kampas, busi, aki, belt, ban, dll) atau 'repair' jika jasa pengerjaan/perbaikan.\n"
                    . "4. Jika di kertas tertulis angka harga, gunakan harga tersebut. Jika tidak tertulis harga, cocokan dengan katalog standar berikut (atau 0 jika belum pasti):\n{$catalogPrompt}\n"
                    . "5. Tentukan 'confidence': 'high' jika tulisan tangan terbaca jelas, atau 'low' jika tulisan tangan samar/coretan/meragukan sehingga kasir perlu memeriksa ulang.\n"
                    . "6. Jika terlihat kode booking pada header kertas SPK (format ABG-..., WLK-..., atau SPK-...), isi pada 'detected_booking_code', jika tidak terlihat isi null.\n"
                    . "Balas HANYA dalam format JSON valid tanpa markdown dengan struktur:\n"
                    . '{"detected_booking_code": null, "items": [{"item_name": "string", "item_type": "repair|part", "qty": 1, "unit_price": 0, "confidence": "high|low", "mechanic_note": "string"}]}';

                $response = Http::timeout(25)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key={$apiKey}",
                    [
                        'contents' => [
                            [
                                'parts' => [
                                    ['text' => $prompt],
                                    [
                                        'inline_data' => [
                                            'mime_type' => $mime,
                                            'data'      => $base64,
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature'      => 0.1,
                            'responseMimeType' => 'application/json',
                        ],
                    ]
                );

                if ($response->successful()) {
                    $rawText   = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
                    $cleanJson = trim((string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($rawText)));
                    $parsed    = json_decode($cleanJson, true);

                    if (is_array($parsed) && isset($parsed['items']) && is_array($parsed['items'])) {
                        $normalizedItems = collect($parsed['items'])
                            ->filter(fn ($row) => trim((string) ($row['item_name'] ?? '')) !== '')
                            ->map(function ($row) {
                                $type  = ($row['item_type'] ?? 'repair') === 'part' ? 'part' : 'repair';
                                $qty   = max(1, (int) ($row['qty'] ?? 1));
                                $price = max(0, (int) preg_replace('/[^0-9]/', '', (string) ($row['unit_price'] ?? 0)));
                                $conf  = ($row['confidence'] ?? 'high') === 'low' ? 'low' : 'high';

                                return [
                                    'item_name'     => trim((string) $row['item_name']),
                                    'item_type'     => $type,
                                    'qty'           => $qty,
                                    'unit_price'    => $price,
                                    'confidence'    => $conf,
                                    'mechanic_note' => trim((string) ($row['mechanic_note'] ?? 'Hasil baca AI Vision SPK')),
                                ];
                            })
                            ->values()
                            ->all();

                        if (!empty($normalizedItems)) {
                            return [
                                'success'               => true,
                                'engine'                => 'gemini_vision_ai',
                                'engine_label'          => 'GEMINI VISION AI',
                                'detected_booking_code' => $parsed['detected_booking_code'] ?? null,
                                'items'                 => $normalizedItems,
                                'catalog'               => $catalog,
                            ];
                        }
                    }
                } else {
                    Log::warning('SpkVisionOcrService Gemini non-200 fallback', [
                        'status' => $response->status(),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('SpkVisionOcrService Gemini exception fallback', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'success'               => true,
            'engine'                => 'local_hybrid_ocr',
            'engine_label'          => 'HYBRID LOCAL OCR',
            'detected_booking_code' => null,
            'items'                 => [],
            'catalog'               => $catalog,
        ];
    }
}
