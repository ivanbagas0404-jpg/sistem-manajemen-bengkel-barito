<?php

namespace App\Services;

use App\Models\Kendaraan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class AutomotiveAiSpecService
{
    public function decode(string $query): array
    {
        $q = trim($query);
        if ($q === '') {
            return [
                'source'   => 'ABG_AUTOMOTIVE_AI_ENGINE',
                'query'    => '',
                'summary'  => 'Masukkan nama mobil/motor, kode sasis (GK5, GE8, AN140, GUN156), atau kode mesin (2KD, 2GD, 1GD, 4N15, K20).',
                'variants' => [],
            ];
        }

        $localMatches = $this->searchLocalKnowledgeBase($q);

        $apiKey = (string) (config('services.gemini.key') ?: env('GEMINI_API_KEY', ''));
        if (empty($localMatches) && $apiKey !== '') {
            $cacheKey = 'abg_ai_spec_cloud_' . md5(strtolower($q));
            $cloudResult = Cache::remember($cacheKey, now()->addDays(30), function () use ($q, $apiKey) {
                return $this->queryGeminiApi($q, $apiKey);
            });
            if (!empty($cloudResult['variants'])) {
                return $cloudResult;
            }
        }

        if (!empty($localMatches)) {
            return [
                'source'   => 'ABG_WORKSHOP_AI_MASTER_DB',
                'query'    => $q,
                'summary'  => 'Ditemukan ' . count($localMatches) . ' generasi & panduan teknis bengkel untuk "' . $q . '".',
                'variants' => $localMatches,
            ];
        }

        $isMoto = $this->detectMotorcycleKeyword($q);

        return [
            'source'   => 'ABG_HEURISTIC_DECODER',
            'query'    => $q,
            'summary'  => 'Profil kustom ' . ($isMoto ? 'Roda 2' : 'Roda 4') . ' siap digunakan untuk "' . $q . '".',
            'variants' => [
                [
                    'brand'            => strtoupper(strtok($q, ' ') ?: 'CUSTOM'),
                    'model'            => ucwords($q),
                    'generation'       => $isMoto ? '2-Wheel Custom Spec' : 'Global / Custom Spec',
                    'chassis_code'     => strtoupper(preg_replace('/[^A-Z0-9-]/i', '', $q)),
                    'years'            => '2010–2026',
                    'engine_code'      => $isMoto ? 'Single/Twin Cylinder 4-Stroke' : 'OEM Standard Engine',
                    'engine_layout'    => $isMoto ? 'MOTO_SINGLE' : 'INLINE_4_NA',
                    'displacement'     => $isMoto ? '110–250 cc' : '1.500–2.000 cc',
                    'fuel_type'        => 'Bensin',
                    'transmission'     => $isMoto ? 'CVT / Manual (MT)' : 'Automatic (AT)',
                    'drivetrain'       => $isMoto ? 'Belt / Chain Drive' : '2WD',
                    'body_type'        => $isMoto ? 'Matic' : 'Sedan',
                    'roda'             => $isMoto ? 2 : 4,
                    'oil_spec'         => $isMoto ? '10W-30 / 10W-40 JASO MB/MA2 (0.8–1.2 Liter)' : '5W-30 / 10W-40 API SP (4.0 Liter)',
                    'service_interval' => $isMoto ? 'Ganti oli mesin tiap 2.500–3.000 km' : 'Ganti oli mesin tiap 10.000 km / 6 bulan',
                    'common_issues'    => $isMoto ? 'Cek komponen CVT/rantai, busi, dan tekanan ban.' : 'Cek rutin filter udara, busi, dan kondisi aki.',
                    'notes'            => 'Profil kendaraan kustom hasil deteksi AI Spec Decoder.',
                ],
            ],
        ];
    }

    private function detectMotorcycleKeyword(string $query): bool
    {
        $low = strtolower($query);
        $motoKeywords = [
            'motor', 'matic', 'skutik', 'vespa', 'piaggio', 'beat', 'vario', 'scoopy', 'genio',
            'pcx', 'adv', 'stylo', 'cbr', 'crf', 'cb150', 'supra', 'revo', 'sonic', 'nmax', 'aerox',
            'xmax', 'lexi', 'fazzio', 'filano', 'r15', 'r25', 'mt15', 'mt25', 'vixion', 'mx king',
            'mio', 'ninja', 'zx25', 'zx-25', 'zx6', 'klx', 'w175', 'satria', 'gsx', 'nex', 'address',
        ];
        foreach ($motoKeywords as $kw) {
            if (str_contains($low, $kw)) {
                return true;
            }
        }
        return false;
    }

    public function enrichExistingVehicle(Kendaraan $vehicle, $allTipes = null): array
    {
        $query = trim($vehicle->brand . ' ' . $vehicle->vehicle_name);
        $matches = $this->searchLocalKnowledgeBase($query);
        if (empty($matches)) {
            $matches = $this->searchLocalKnowledgeBase((string) $vehicle->vehicle_name);
        }

        if (empty($matches)) {
            return ['updated' => false, 'reason' => 'Model belum dikenali'];
        }

        $best = $matches[0];
        $yearInt = (int) preg_replace('/[^0-9]/', '', (string) $vehicle->year);
        if ($yearInt >= 1990 && $yearInt <= 2030) {
            foreach ($matches as $candidate) {
                if (preg_match('/(19\d{2}|20\d{2})\D+(19\d{2}|20\d{2}|Sekarang)/i', $candidate['years'], $m)) {
                    $startY = (int) $m[1];
                    $endY = strtolower($m[2]) === 'sekarang' ? 2030 : (int) $m[2];
                    if ($yearInt >= $startY && $yearInt <= $endY) {
                        $best = $candidate;
                        break;
                    }
                }
            }
        }

        $updates = [];
        if (empty($vehicle->vehicle_type)) {
            $updates['vehicle_type'] = $best['body_type'];
        }
        if (empty($vehicle->fuel_type)) {
            $updates['fuel_type'] = $best['fuel_type'];
        }
        if (empty($vehicle->transmission)) {
            $trans = strtolower($best['transmission']);
            if (str_contains($trans, 'cvt')) {
                $updates['transmission'] = 'CVT';
            } elseif (str_contains($trans, 'manual') || str_contains($trans, 'mt')) {
                $updates['transmission'] = 'Manual (MT)';
            } else {
                $updates['transmission'] = 'Automatic (AT)';
            }
        }

        if (empty($vehicle->tipe_kendaraan_id) && !empty($allTipes)) {
            $tipesCollection = collect($allTipes);
            $roda = (int) ($vehicle->jumlah_roda ?? $best['roda'] ?? 4);
            $bodyLow = strtolower($best['body_type']);
            $matchedTipe = $tipesCollection->where('jumlah_roda', $roda)->first(function ($tk) use ($bodyLow) {
                $tLow = strtolower((string) ($tk->nama_tipe ?? ''));
                return $tLow !== '' && (str_contains($tLow, $bodyLow) || str_contains($bodyLow, $tLow));
            });
            if ($matchedTipe) {
                $updates['tipe_kendaraan_id'] = $matchedTipe->id;
            }
        }

        $aiTag = "[AI SPEC • Chassis: {$best['chassis_code']} | Engine: {$best['engine_code']} | Oli: {$best['oil_spec']}]";
        $currentNotes = trim((string) $vehicle->notes);
        if (!str_contains($currentNotes, '[AI SPEC')) {
            $updates['notes'] = trim($aiTag . ($currentNotes !== '' ? ' — ' . $currentNotes : ''));
        }

        if (!empty($updates)) {
            $vehicle->update($updates);
            return ['updated' => true, 'spec' => $best];
        }

        return ['updated' => false, 'reason' => 'Sudah lengkap'];
    }

    public function resolveShowroomTelemetry(string $brand, string $model, int $roda = 4, ?string $year = null): array
    {
        $matches = $this->searchLocalKnowledgeBase(trim($brand . ' ' . $model));
        if (empty($matches)) {
            $matches = $this->searchLocalKnowledgeBase($model);
        }

        if (!empty($matches)) {
            $best = $matches[0];
            $yearInt = (int) preg_replace('/[^0-9]/', '', (string) $year);
            if ($yearInt >= 1990 && $yearInt <= 2030) {
                foreach ($matches as $candidate) {
                    if (preg_match('/(19\d{2}|20\d{2})\D+(19\d{2}|20\d{2}|Sekarang)/i', $candidate['years'], $m)) {
                        $startY = (int) $m[1];
                        $endY = strtolower($m[2]) === 'sekarang' ? 2030 : (int) $m[2];
                        if ($yearInt >= $startY && $yearInt <= $endY) {
                            $best = $candidate;
                            break;
                        }
                    }
                }
            }
            return $best;
        }

        return [
            'chassis_code'     => $roda === 2 ? 'R2-FRAME' : 'OEM-CHASSIS',
            'engine_code'      => $roda === 2 ? 'Single Cylinder 4-Stroke' : '4-Cylinder DOHC OEM',
            'engine_layout'    => $roda === 2 ? 'MOTO_SINGLE' : 'INLINE_4_NA',
            'displacement'     => $roda === 2 ? '125–160 cc' : '1.500–2.000 cc',
            'body_type'        => $roda === 2 ? 'Matic' : 'SUV',
            'oil_spec'         => $roda === 2 ? '10W-30 / 10W-40 (0.8–1.0 L)' : '5W-30 / 0W-20 (4.0 L)',
            'service_interval' => 'Servis berkala tiap 5.000–10.000 km',
            'common_issues'    => 'Periksa kondisi oli, filter udara, dan sistem pengereman.',
        ];
    }

    private function searchLocalKnowledgeBase(string $query): array
    {
        $needle = strtolower(trim($query));
        $tokens = array_values(array_filter(preg_split('/[\s\-\/\(\),]+/', $needle)));

        $scored = [];
        foreach ($this->getKnowledgeBase() as $item) {
            $haystack = strtolower(implode(' ', [
                $item['brand'],
                $item['model'],
                $item['generation'],
                $item['chassis_code'],
                $item['engine_code'],
                $item['years'],
                $item['body_type'],
                implode(' ', $item['aliases'] ?? []),
            ]));

            $score = 0;
            if (str_contains($haystack, $needle)) {
                $score += 12;
            }
            foreach ($tokens as $tok) {
                if (strlen($tok) >= 2 && str_contains($haystack, $tok)) {
                    $score += 4;
                }
            }

            if ($score > 0) {
                unset($item['aliases']);
                $scored[] = ['score' => $score, 'data' => $item];
            }
        }

        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice(array_column($scored, 'data'), 0, 15);
    }

    private function queryGeminiApi(string $query, string $apiKey): array
    {
        try {
            $prompt = "Berikan data teknis bengkel otomotif dalam format JSON murni untuk kendaraan/mesin: '{$query}'. "
                . "Struktur JSON wajib: {\"summary\":\"...\",\"variants\":[{\"brand\":\"TOYOTA\",\"model\":\"...\",\"generation\":\"...\",\"chassis_code\":\"...\",\"years\":\"2015-2023\",\"engine_code\":\"...\",\"engine_layout\":\"INLINE_4_TURBO_DIESEL|INLINE_4_NA|INLINE_4_TURBO_GAS|V6_ENGINE|HYBRID_EV|MOTO_SINGLE|MOTO_TWIN|MOTO_INLINE4\",\"displacement\":\"...\",\"fuel_type\":\"Bensin|Diesel / Solar|Hybrid (HEV)|Listrik (EV)\",\"transmission\":\"Automatic (AT)|Manual (MT)|CVT\",\"drivetrain\":\"FWD|RWD|AWD|4WD\",\"body_type\":\"SUV|MPV|Hatchback|Sedan|Pick Up|Sport|Matic\",\"roda\":4,\"oil_spec\":\"...\",\"service_interval\":\"...\",\"common_issues\":\"...\",\"notes\":\"...\"}]}. Maksimal 6 varian utama.";

            $response = Http::timeout(8)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key={$apiKey}",
                [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]
            );

            if ($response->successful()) {
                $rawText = data_get($response->json(), 'candidates.0.content.parts.0.text', '{}');
                $decoded = json_decode($rawText, true);
                if (is_array($decoded) && !empty($decoded['variants'])) {
                    return [
                        'source'   => 'GEMINI_GLOBAL_AUTOMOTIVE_AI',
                        'query'    => $query,
                        'summary'  => $decoded['summary'] ?? "Hasil analisis Gemini AI untuk {$query}",
                        'variants' => $decoded['variants'],
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        return ['variants' => []];
    }

    private function getKnowledgeBase(): array
    {
        return [
            [
                'brand' => 'TOYOTA', 'model' => 'Kijang Innova 2.5 Diesel (Gen 1 / Barong / Grand)', 'generation' => 'Generasi 1 (KUN40 / AN40)',
                'chassis_code' => 'KUN40 / AN40', 'years' => '2004–2015', 'engine_code' => '2KD-FTV 2.5L D-4D Turbo Diesel',
                'engine_layout' => 'INLINE_4_TURBO_DIESEL', 'displacement' => '2.494 cc (102–144 HP / 260 Nm)',
                'fuel_type' => 'Diesel / Solar', 'transmission' => 'Manual (MT) 5-Speed / Automatic (AT) 4-Speed',
                'drivetrain' => 'RWD (Penggerak Belakang)', 'body_type' => 'MPV', 'roda' => 4,
                'oil_spec' => '10W-30 / 15W-40 API CI-4/CJ-4 (6.9 Liter + Filter)',
                'service_interval' => 'Oli & Filter Solar tiap 5.000–7.500 km • Timing Belt wajib ganti tiap 100.000 km',
                'common_issues' => 'Perhatikan indikator T-BELT di 100rb km, kalibrasi injektor D-4D, dan kebersihan EGR.',
                'aliases' => ['inova', 'innova', '2kd', 'kd', 'barong', 'grand new innova', 'kun40'],
                'notes' => 'Mesin legendaris 2KD-FTV Commonrail Diesel, sangat tangguh & favorit untuk modifikasi turbo/intercooler.',
            ],
            [
                'brand' => 'TOYOTA', 'model' => 'Kijang Innova 2.0 Bensin (Gen 1)', 'generation' => 'Generasi 1 (TGN40)',
                'chassis_code' => 'TGN40 / AN40', 'years' => '2004–2015', 'engine_code' => '1TR-FE 2.0L VVT-i',
                'engine_layout' => 'INLINE_4_NA', 'displacement' => '1.998 cc (136 HP / 182 Nm)',
                'fuel_type' => 'Bensin', 'transmission' => 'Manual (MT) 5-Speed / Automatic (AT) 4-Speed',
                'drivetrain' => 'RWD', 'body_type' => 'MPV', 'roda' => 4,
                'oil_spec' => '5W-30 / 10W-40 API SN/SP (5.6 Liter + Filter)',
                'service_interval' => 'Oli mesin tiap 10.000 km • Kuras oli matic 4-AT tiap 40.000 km',
                'common_issues' => 'Karet seal cover klep rembes di usia tua, sensor O2, dan selang radiator.',
                'aliases' => ['inova', 'innova', '1tr', 'innova bensin', 'tgn40'],
                'notes' => 'Varian bensin 1TR-FE VVT-i generasi pertama (E, G, V Luxury) menggunakan rantai keteng (timing chain).',
            ],
            [
                'brand' => 'TOYOTA', 'model' => 'Kijang Innova Reborn 2.4 Diesel (G / V / Venturer)', 'generation' => 'Generasi 2 (GUN142 / AN140 Reborn)',
                'chassis_code' => 'GUN142 / AN140', 'years' => '2015–2023', 'engine_code' => '2GD-FTV 2.4L VNT Intercooler Diesel',
                'engine_layout' => 'INLINE_4_TURBO_DIESEL', 'displacement' => '2.393 cc (149 HP / 360 Nm)',
                'fuel_type' => 'Diesel / Solar', 'transmission' => 'Automatic (AT) 6-Speed / Manual (MT) 5-Speed',
                'drivetrain' => 'RWD', 'body_type' => 'MPV', 'roda' => 4,
                'oil_spec' => '5W-30 / 0W-30 ACEA C3 / API CF-4 (7.5 Liter + Filter)',
                'service_interval' => 'Oli tiap 10.000 km • Ganti Filter Solar tiap 20.000 km • Diesel Purge tiap 25.000 km',
                'common_issues' => 'Penumpukan kerak karbon pada katup EGR & intake manifold, SCV valve jika sering pakai solar sulfur tinggi.',
                'aliases' => ['inova', 'innova', 'reborn', 'venturer', '2gd', 'gd', 'an140', 'gun142'],
                'notes' => 'Generasi ke-2 Innova Reborn bermesin 2GD-FTV VNT Turbo dengan transmisi otomatis 6-Speed Sequential.',
            ],
            [
                'brand' => 'TOYOTA', 'model' => 'Kijang Innova Reborn 2.0 Bensin (G / V)', 'generation' => 'Generasi 2 (TGN140)',
                'chassis_code' => 'TGN140 / AN140', 'years' => '2015–Sekarang', 'engine_code' => '1TR-FE 2.0L Dual VVT-i',
                'engine_layout' => 'INLINE_4_NA', 'displacement' => '1.998 cc (139 HP / 183 Nm)',
                'fuel_type' => 'Bensin', 'transmission' => 'Automatic (AT) 6-Speed / Manual (MT) 5-Speed',
                'drivetrain' => 'RWD', 'body_type' => 'MPV', 'roda' => 4,
                'oil_spec' => '0W-20 / 5W-30 API SP (5.6 Liter + Filter)',
                'service_interval' => 'Oli mesin tiap 10.000 km • Tune up & bersihkan throttle body tiap 20.000 km',
                'common_issues' => 'Throttle body kotor menyebabkan RPM idling bergetar jika jarang dibersihkan.',
                'aliases' => ['inova', 'innova', 'reborn bensin', 'tgn140'],
                'notes' => 'Innova Reborn bermesin 1TR-FE Dual VVT-i dengan transmisi otomatis 6-percepatan halus.',
            ],
            [
                'brand' => 'TOYOTA', 'model' => 'Kijang Innova Zenix Hybrid (G / V / Q Modellista)', 'generation' => 'Generasi 3 (MAGH10 / AG10 TNGA-C)',
                'chassis_code' => 'MAGH10 / AG10', 'years' => '2022–Sekarang', 'engine_code' => 'M20A-FXS 2.0L 5th Gen Hybrid',
                'engine_layout' => 'HYBRID_EV', 'displacement' => '1.987 cc (186 PS Combined)',
                'fuel_type' => 'Hybrid (HEV)', 'transmission' => 'CVT (e-CVT)',
                'drivetrain' => 'FWD (Penggerak Depan)', 'body_type' => 'MPV', 'roda' => 4,
                'oil_spec' => '0W-16 / 0W-20 API SP Full Synthetic (4.3 Liter + Filter)',
                'service_interval' => 'Oli 0W-16 tiap 10.000 km • Bersihkan filter kipas pendingin baterai Hybrid tiap 20.000 km',
                'common_issues' => 'Filter udara pendingin baterai di bawah jok depan wajib bersih agar sistem Hybrid tidak overheat.',
                'aliases' => ['inova', 'innova', 'zenix', 'hybrid', 'ag10', 'm20a', 'magh10'],
                'notes' => 'Platform monokok TNGA-C penggerak depan dengan sistem Hybrid Generasi ke-5 & baterai Ni-MH.',
            ],
            [
                'brand' => 'TOYOTA', 'model' => 'Fortuner 2.5 VNT TRD Sportivo (Gen 1)', 'generation' => 'Generasi 1 (KUN50 / KUN60)',
                'chassis_code' => 'KUN50 / KUN60', 'years' => '2005–2015', 'engine_code' => '2KD-FTV 2.5L VNT Turbo Diesel',
                'engine_layout' => 'INLINE_4_TURBO_DIESEL', 'displacement' => '2.494 cc (144 HP / 343 Nm)',
                'fuel_type' => 'Diesel / Solar', 'transmission' => 'Automatic (AT) 4-Speed / Manual (MT) 5-Speed',
                'drivetrain' => 'RWD (4x2) / 4WD (4x4)', 'body_type' => 'SUV', 'roda' => 4,
                'oil_spec' => '10W-30 / 15W-40 API CI-4 (6.9 Liter + Filter)',
                'service_interval' => 'Oli tiap 7.500 km • Timing Belt tiap 100.000 km • Oli Gardan & Transfercase tiap 40.000 km',
                'common_issues' => 'Bushing arm depan, rack steer pada ban ukuran besar, dan timing belt 100rb km.',
                'aliases' => ['fortuner', 'vnt', 'trd', '2kd', 'kun50', 'kun60'],
                'notes' => 'Fortuner generasi pertama sasis ladder-frame IMV dengan VNT Intercooler.',
            ],
            [
                'brand' => 'TOYOTA', 'model' => 'Fortuner 2.4 VRZ / 2.8 GR Sport', 'generation' => 'Generasi 2 (GUN156 / GUN165)',
                'chassis_code' => 'GUN155 / GUN156 / GUN165', 'years' => '2016–Sekarang', 'engine_code' => '1GD-FTV 2.8L (204 HP) / 2GD-FTV 2.4L (149 HP)',
                'engine_layout' => 'INLINE_4_TURBO_DIESEL', 'displacement' => '2.755 cc (500 Nm) / 2.393 cc (400 Nm)',
                'fuel_type' => 'Diesel / Solar', 'transmission' => 'Automatic (AT) 6-Speed Sequential',
                'drivetrain' => 'RWD (4x2) / 4WD (4x4)', 'body_type' => 'SUV', 'roda' => 4,
                'oil_spec' => '5W-30 ACEA C3 / API CF-4 (7.5–8.0 Liter + Filter)',
                'service_interval' => 'Oli tiap 10.000 km • Filter Solar tiap 20.000 km • Kuras ATF 6-Speed tiap 40.000 km',
                'common_issues' => 'Soot EGR pada pemakaian dalam kota, filter solar mampet jika memakai Bio Solar tanpa aditif.',
                'aliases' => ['fortuner', 'vrz', 'gr sport', '1gd', '2gd', 'gun156', 'gun165'],
                'notes' => 'Big SUV ladder-frame andalan dengan torsi raksasa 500 Nm pada varian 2.8 1GD-FTV.',
            ],
            [
                'brand' => 'HONDA', 'model' => 'Jazz / Fit Gen 1 (i-DSI / VTEC)', 'generation' => 'Generasi 1 (GD3)',
                'chassis_code' => 'GD3', 'years' => '2001–2007', 'engine_code' => 'L15A1 i-DSI (8 Busi) / L15A4 VTEC (4 Busi)',
                'engine_layout' => 'INLINE_4_NA', 'displacement' => '1.497 cc (88–110 HP)',
                'fuel_type' => 'Bensin', 'transmission' => 'CVT 7-Speed Mode / Manual (MT) 5-Speed',
                'drivetrain' => 'FWD', 'body_type' => 'Hatchback', 'roda' => 4,
                'oil_spec' => '5W-30 / 10W-40 API SN (3.6 Liter + Filter)',
                'service_interval' => 'Oli CVT wajib Honda HMMF/CVTF tiap 20.000 km (JANGAN pakai ATF biasa!)',
                'common_issues' => 'Body valve / start clutch CVT bergetar saat akselerasi awal & koil busi belakang pada versi i-DSI.',
                'aliases' => ['jazz', 'fit', 'gd3', 'l15a', 'idsi'],
                'notes' => 'Generasi pertama Honda Jazz/Fit dengan kabin lega Ultra Seat.',
            ],
            [
                'brand' => 'HONDA', 'model' => 'Jazz / Fit Gen 2 (S / RS)', 'generation' => 'Generasi 2 (GE8)',
                'chassis_code' => 'GE8', 'years' => '2008–2013', 'engine_code' => 'L15A7 1.5L SOHC 16-Valve i-VTEC',
                'engine_layout' => 'INLINE_4_NA', 'displacement' => '1.497 cc (120 PS / 145 Nm)',
                'fuel_type' => 'Bensin', 'transmission' => 'Automatic (AT) 5-Speed Konvensional / Manual (MT) 5-Speed',
                'drivetrain' => 'FWD', 'body_type' => 'Hatchback', 'roda' => 4,
                'oil_spec' => '0W-20 / 5W-30 API SP (3.6 Liter + Filter) • Oli Matic Honda ATF DW-1 (2.8–3.2 L)',
                'service_interval' => 'Oli mesin tiap 10.000 km • Setel celah klep mekanis tiap 40.000 km',
                'common_issues' => 'Engine mounting kanan (hidrolis) pecah memicu getaran kabin, serta rack steer EPS.',
                'aliases' => ['jazz', 'fit', 'ge8', 'l15a7', 'jazz rs'],
                'notes' => 'Transmisi otomatis 5-Speed Torque Converter konvensional yang terkenal responsif & awet.',
            ],
            [
                'brand' => 'HONDA', 'model' => 'Jazz / Fit Gen 3 (S / RS)', 'generation' => 'Generasi 3 (GK5)',
                'chassis_code' => 'GK5', 'years' => '2014–2021', 'engine_code' => 'L15Z1 1.5L SOHC i-VTEC Earth Dreams',
                'engine_layout' => 'INLINE_4_NA', 'displacement' => '1.497 cc (120 PS / 145 Nm)',
                'fuel_type' => 'Bensin', 'transmission' => 'CVT Earth Dreams / Manual (MT) 5-Speed',
                'drivetrain' => 'FWD', 'body_type' => 'Hatchback', 'roda' => 4,
                'oil_spec' => '0W-20 API SP Full Synthetic (3.6 Liter) • Oli Transmisi Honda HCF-2 (3.5 Liter)',
                'service_interval' => 'Ganti Honda HCF-2 tiap 30.000–40.000 km • Busi Iridium NGK DILZKAR7C11S tiap 80.000 km',
                'common_issues' => 'Sabuk baja CVT sensitif jika telat ganti HCF-2, serta motor ekstra fan radiator di atas 80rb km.',
                'aliases' => ['jazz', 'fit', 'gk5', 'l15z1', 'jazz gk5'],
                'notes' => 'Generasi ke-3 Honda Jazz dengan desain agresif & transmisi CVT Earth Dreams.',
            ],
            [
                'brand' => 'HONDA', 'model' => 'Civic FD1 (1.8) / FD2 (2.0 & Type R)', 'generation' => 'Generasi 8 (FD1 / FD2)',
                'chassis_code' => 'FD1 / FD2', 'years' => '2006–2011', 'engine_code' => 'R18A1 1.8L i-VTEC / K20Z2 / K20A Type R',
                'engine_layout' => 'INLINE_4_NA', 'displacement' => '1.799 cc (140 PS) / 1.998 cc (155–225 PS)',
                'fuel_type' => 'Bensin', 'transmission' => 'Automatic (AT) 5-Speed / Manual (MT) 5 & 6-Speed',
                'drivetrain' => 'FWD', 'body_type' => 'Sedan', 'roda' => 4,
                'oil_spec' => '5W-30 API SP (3.8 L untuk R18A / 4.2 L untuk K20)',
                'service_interval' => 'Oli mesin tiap 10.000 km • Kuras ATF DW-1 tiap 40.000 km',
                'common_issues' => 'Engine mounting kanan R18A, selang high-pressure power steering hidrolis, dan motor fan.',
                'aliases' => ['civic', 'fd', 'fd1', 'fd2', 'r18a', 'k20a', 'k20'],
                'notes' => 'Sedan sport ikonik dengan kokpit multiplex digital.',
            ],
            [
                'brand' => 'HONDA', 'model' => 'Civic Turbo Sedan / Hatchback (FC1 / FK4 / FK8 Type R)', 'generation' => 'Generasi 10 (FC / FK)',
                'chassis_code' => 'FC1 / FK4 / FK8', 'years' => '2016–2021', 'engine_code' => 'L15B7 1.5L VTEC Turbo / K20C1 2.0L Turbo',
                'engine_layout' => 'INLINE_4_TURBO_GAS', 'displacement' => '1.498 cc (173 PS) / 1.996 cc (310 PS)',
                'fuel_type' => 'Bensin', 'transmission' => 'CVT / Manual (MT) 6-Speed',
                'drivetrain' => 'FWD', 'body_type' => 'Sedan', 'roda' => 4,
                'oil_spec' => '0W-20 / 5W-30 API SP ILSAC GF-6A (3.7 Liter + Filter)',
                'service_interval' => 'Oli mesin wajib tiap 7.500–10.000 km (hindari oil dilution) • HCF-2 tiap 30.000 km',
                'common_issues' => 'Wajib BBM RON 92/95/98 untuk mencegah knocking turbo & fuel dilution pada oli.',
                'aliases' => ['civic', 'civic turbo', 'fc1', 'fk4', 'fk8', 'l15b7', 'k20c1'],
                'notes' => 'Mesin VTEC Turbo direct-injection dengan potensi remap ECU tinggi.',
            ],
            [
                'brand' => 'HONDA', 'model' => 'CR-V 1.5 VTEC Turbo Prestige (Gen 5 RW1)', 'generation' => 'Generasi 5 (RW1)',
                'chassis_code' => 'RW1', 'years' => '2017–2023', 'engine_code' => 'L15B7 1.5L DOHC VTEC Turbo',
                'engine_layout' => 'INLINE_4_TURBO_GAS', 'displacement' => '1.498 cc (190 PS / 240 Nm)',
                'fuel_type' => 'Bensin', 'transmission' => 'CVT Earth Dreams',
                'drivetrain' => 'FWD', 'body_type' => 'SUV', 'roda' => 4,
                'oil_spec' => '0W-20 / 5W-30 API SP Full Synthetic (3.7 Liter + Filter)',
                'service_interval' => 'Oli mesin tiap 7.500–10.000 km • Oli CVT HCF-2 tiap 30.000 km',
                'common_issues' => 'Wajib BBM oktan minimal RON 92 dan bersihkan intercooler serta throttle body berkala.',
                'aliases' => ['crv', 'cr-v', 'crv turbo', 'rw1'],
                'notes' => 'Medium SUV 7-seater bertenaga 190 PS dengan kenyamanan suspensi premium.',
            ],
            [
                'brand' => 'HONDA', 'model' => 'Brio Satya / Brio RS', 'generation' => 'Gen 1 & Gen 2 (DD1 / DD2)',
                'chassis_code' => 'DD1 / DD2', 'years' => '2012–Sekarang', 'engine_code' => 'L12B3 1.2L 4-Silinder i-VTEC',
                'engine_layout' => 'INLINE_4_NA', 'displacement' => '1.199 cc (90 PS / 110 Nm)',
                'fuel_type' => 'Bensin', 'transmission' => 'CVT / Automatic (AT) 5-Speed (2013–2015) / Manual (MT) 5-Speed',
                'drivetrain' => 'FWD', 'body_type' => 'Hatchback', 'roda' => 4,
                'oil_spec' => '0W-20 API SP (3.3 Liter + Filter) • Oli CVT HCF-2 (3.2 Liter)',
                'service_interval' => 'Oli mesin tiap 10.000 km • Oli CVT HCF-2 tiap 40.000 km',
                'common_issues' => 'Kampas kopling pada tipe Manual jika sering setengah kopling, serta kaki-kaki depan.',
                'aliases' => ['brio', 'satya', 'brio rs', 'dd1', 'dd2', 'l12b3'],
                'notes' => 'City car 4-silinder halus dan irit BBM dengan biaya perawatan ekonomis.',
            ],
            [
                'brand' => 'MITSUBISHI', 'model' => 'Pajero Sport Dakar 2.4 MIVEC', 'generation' => 'Generasi 3 (KR1W / KS1W)',
                'chassis_code' => 'KR1W / KS1W', 'years' => '2016–Sekarang', 'engine_code' => '4N15 2.4L MIVEC VGT-Intercooler',
                'engine_layout' => 'INLINE_4_TURBO_DIESEL', 'displacement' => '2.442 cc (181 PS / 430 Nm)',
                'fuel_type' => 'Diesel / Solar', 'transmission' => 'Automatic (AT) 8-Speed',
                'drivetrain' => 'RWD (4x2) / 4WD Super Select II', 'body_type' => 'SUV', 'roda' => 4,
                'oil_spec' => '5W-30 / 0W-30 ACEA C3 / API CJ-4 (8.3 Liter + Filter)',
                'service_interval' => 'Oli tiap 10.000 km • Filter Solar tiap 20.000 km • Oli ATF PA8 tiap 40.000 km',
                'common_issues' => 'Selang intercooler bawah retak/mengembang akibat tekanan boost VGT & kerak EGR.',
                'aliases' => ['pajero', 'dakar', '4n15', 'ks1w', 'kr1w'],
                'notes' => 'SUV Diesel blok aluminium 4N15 MIVEC bertenaga 181 PS dengan transmisi otomatis 8-percepatan.',
            ],
            [
                'brand' => 'MITSUBISHI', 'model' => 'Pajero Sport Exceed / Dakar 2.5 (Gen 2)', 'generation' => 'Generasi 2 (KH4W)',
                'chassis_code' => 'KH4W', 'years' => '2009–2015', 'engine_code' => '4D56 2.5L DI-D Commonrail VGT',
                'engine_layout' => 'INLINE_4_TURBO_DIESEL', 'displacement' => '2.477 cc (136–178 HP)',
                'fuel_type' => 'Diesel / Solar', 'transmission' => 'Automatic (AT) 5-Speed INVECS-II / Manual (MT) 5-Speed',
                'drivetrain' => 'RWD / 4WD', 'body_type' => 'SUV', 'roda' => 4,
                'oil_spec' => '10W-30 / 15W-40 API CI-4 (6.4 Liter + Filter)',
                'service_interval' => 'Oli tiap 7.500 km • Timing Belt & Balancer Belt wajib ganti tiap 80.000–100.000 km',
                'common_issues' => 'Timing belt balancer wajib terawat, SCV valve, dan seal injector.',
                'aliases' => ['pajero', '4d56', 'kh4w', 'exceed'],
                'notes' => 'Generasi ke-2 Pajero Sport dengan mesin legendaris 4D56 DI-D.',
            ],
            [
                'brand' => 'MITSUBISHI', 'model' => 'Xpander / Xpander Cross', 'generation' => 'Generasi 1 (NC1W)',
                'chassis_code' => 'NC1W', 'years' => '2017–Sekarang', 'engine_code' => '4A91 1.5L DOHC 16-Valve MIVEC',
                'engine_layout' => 'INLINE_4_NA', 'displacement' => '1.499 cc (105 PS / 141 Nm)',
                'fuel_type' => 'Bensin', 'transmission' => 'CVT / Automatic (AT) 4-Speed / Manual (MT) 5-Speed',
                'drivetrain' => 'FWD', 'body_type' => 'MPV', 'roda' => 4,
                'oil_spec' => '0W-20 / 5W-30 API SP (4.0 Liter + Filter)',
                'service_interval' => 'Oli tiap 10.000 km • Kuras oli transmisi tiap 40.000 km',
                'common_issues' => 'Seal shockbreaker depan dan link stabil pada jalan bergelombang.',
                'aliases' => ['xpander', 'xpander cross', '4a91', 'nc1w'],
                'notes' => 'Low MPV dengan bantingan suspensi paling nyaman di kelasnya.',
            ],
            [
                'brand' => 'TOYOTA', 'model' => 'Avanza / Veloz (Gen 2 RWD & Gen 3 FWD)', 'generation' => 'F651/F653 (2011–2021) & W100/W101 (2021–Sekarang)',
                'chassis_code' => 'F653 / W100 / W101', 'years' => '2011–Sekarang', 'engine_code' => '1NR-VE 1.3L / 2NR-VE 1.5L Dual VVT-i',
                'engine_layout' => 'INLINE_4_NA', 'displacement' => '1.329 cc (98 PS) / 1.496 cc (106 PS)',
                'fuel_type' => 'Bensin', 'transmission' => 'CVT (D-CVT) / Automatic (AT) 4-Speed / Manual (MT) 5-Speed',
                'drivetrain' => 'RWD (F65x) / FWD (W10x)', 'body_type' => 'MPV', 'roda' => 4,
                'oil_spec' => '0W-20 / 5W-30 API SP (3.5 Liter + Filter)',
                'service_interval' => 'Oli mesin tiap 10.000 km • Oli D-CVT Toyota CVTF FE tiap 40.000 km',
                'common_issues' => 'Water pump & thermostat di atas 90rb km, serta kaki-kaki depan.',
                'aliases' => ['avanza', 'veloz', '2nr', '1nr', 'w100', 'w101', 'f653'],
                'notes' => 'MPV sejuta umat dengan efisiensi tinggi dan ketersediaan suku cadang melimpah.',
            ],
            [
                'brand' => 'TOYOTA', 'model' => 'Calya / Daihatsu Sigra 1.2', 'generation' => 'B401',
                'chassis_code' => 'B401', 'years' => '2016–Sekarang', 'engine_code' => '3NR-VE 1.2L Dual VVT-i',
                'engine_layout' => 'INLINE_4_NA', 'displacement' => '1.197 cc (88 PS / 108 Nm)',
                'fuel_type' => 'Bensin', 'transmission' => 'Automatic (AT) 4-Speed / Manual (MT) 5-Speed',
                'drivetrain' => 'FWD', 'body_type' => 'MPV', 'roda' => 4,
                'oil_spec' => '0W-20 / 5W-30 API SP (3.5 Liter + Filter)',
                'service_interval' => 'Oli mesin tiap 10.000 km • Kuras oli transmisi AT tiap 40.000 km',
                'common_issues' => 'Per belakang amblas jika sering muatan penuh dan kampas kopling pada varian MT.',
                'aliases' => ['calya', 'sigra', '3nr', 'b401'],
                'notes' => 'LCGC 7-seater 4-silinder ekonomis untuk mobilitas keluarga & harian.',
            ],
            [
                'brand' => 'TOYOTA', 'model' => 'Rush / Daihatsu Terios (All New)', 'generation' => 'F800',
                'chassis_code' => 'F800', 'years' => '2018–Sekarang', 'engine_code' => '2NR-VE 1.5L Dual VVT-i',
                'engine_layout' => 'INLINE_4_NA', 'displacement' => '1.496 cc (104 PS / 136 Nm)',
                'fuel_type' => 'Bensin', 'transmission' => 'Automatic (AT) 4-Speed / Manual (MT) 5-Speed',
                'drivetrain' => 'RWD (Penggerak Belakang)', 'body_type' => 'SUV', 'roda' => 4,
                'oil_spec' => '0W-20 / 5W-30 API SP (3.5 Liter + Filter)',
                'service_interval' => 'Oli mesin tiap 10.000 km • Oli gardan belakang tiap 40.000 km',
                'common_issues' => 'Bushing trailing arm belakang dan shockbreaker belakang.',
                'aliases' => ['rush', 'terios', 'f800', '2nr-ve'],
                'notes' => 'LSUV 7-seater penggerak roda belakang dengan ground clearance 220 mm.',
            ],
            [
                'brand' => 'TOYOTA', 'model' => 'Yaris (Bakpao NCP91 / Lele-Joker NCP150)', 'generation' => 'NCP91 / NCP150',
                'chassis_code' => 'NCP91 / NCP150', 'years' => '2006–Sekarang', 'engine_code' => '1NZ-FE 1.5L VVT-i / 2NR-FE 1.5L Dual VVT-i',
                'engine_layout' => 'INLINE_4_NA', 'displacement' => '1.497 cc / 1.496 cc (107–109 PS)',
                'fuel_type' => 'Bensin', 'transmission' => 'CVT / Automatic (AT) 4-Speed / Manual (MT) 5-Speed',
                'drivetrain' => 'FWD', 'body_type' => 'Hatchback', 'roda' => 4,
                'oil_spec' => '5W-30 / 0W-20 API SP (3.7 Liter + Filter)',
                'service_interval' => 'Oli mesin tiap 10.000 km • Kuras oli transmisi tiap 40.000 km',
                'common_issues' => 'Engine mounting kanan & bushing arm depan.',
                'aliases' => ['yaris', 'bakpao', 'trd sportivo', '1nz', 'ncp91', 'ncp150'],
                'notes' => 'Hatchback tangguh dengan durabilitas mesin 1NZ-FE / 2NR-FE terbukti.',
            ],
            [
                'brand' => 'SUZUKI', 'model' => 'All New Ertiga / XL7 (Hybrid & Non-Hybrid)', 'generation' => 'NC / JC',
                'chassis_code' => 'NC22S / JC22S', 'years' => '2018–Sekarang', 'engine_code' => 'K15B 1.5L DOHC VVT (SHVS Smart Hybrid)',
                'engine_layout' => 'INLINE_4_NA', 'displacement' => '1.462 cc (104.7 PS / 138 Nm)',
                'fuel_type' => 'Bensin / Hybrid (HEV)', 'transmission' => 'Automatic (AT) 4-Speed / Manual (MT) 5-Speed',
                'drivetrain' => 'FWD', 'body_type' => 'MPV', 'roda' => 4,
                'oil_spec' => '0W-20 / 5W-30 API SP (3.7 Liter + Filter)',
                'service_interval' => 'Oli tiap 10.000 km • Cek belt ISG (Integrated Starter Generator) pada varian Hybrid',
                'common_issues' => 'Belt ISG pada varian Smart Hybrid dan kampas rem depan.',
                'aliases' => ['ertiga', 'xl7', 'k15b', 'suzuki hybrid'],
                'notes' => 'Platform ringan HEARTECT dengan mesin K15B bertorsi bawah responsif.',
            ],
            [
                'brand' => 'HYUNDAI', 'model' => 'Ioniq 5 Prime / Signature (Standard & Long Range)', 'generation' => 'NE (E-GMP Platform)',
                'chassis_code' => 'NE1', 'years' => '2022–Sekarang', 'engine_code' => 'Permanent Magnet Synchronous Motor (217 PS / 350 Nm)',
                'engine_layout' => 'HYBRID_EV', 'displacement' => '58 kWh / 72.6 kWh Battery Pack',
                'fuel_type' => 'Listrik (EV)', 'transmission' => 'Single-Speed Reduction Gear',
                'drivetrain' => 'RWD', 'body_type' => 'SUV', 'roda' => 4,
                'oil_spec' => 'Oli Reduction Gear EV (3.2 L) + Low-Conductivity Battery Coolant',
                'service_interval' => 'Inspeksi sistem tegangan tinggi & filter kabin tiap 15.000 km • Ganti coolant baterai tiap 60.000 km',
                'common_issues' => 'Cek kondisi aki 12V auxiliary dan pembaruan firmware ICCU.',
                'aliases' => ['ioniq', 'ioniq 5', 'hyundai ev', 'mobil listrik'],
                'notes' => 'Crossover listrik 800V ultra-fast charging dengan fitur Vehicle-to-Load (V2L).',
            ],
            [
                'brand' => 'HONDA', 'model' => 'Vario 125 / 150 / 160 eSP+', 'generation' => 'K60 / K59 / K2S',
                'chassis_code' => 'K60R / K59J / K2S', 'years' => '2015–Sekarang', 'engine_code' => 'eSP / eSP+ 4-Katup Liquid Cooled',
                'engine_layout' => 'MOTO_SINGLE', 'displacement' => '125 cc / 150 cc / 156,9 cc (15.4 PS)',
                'fuel_type' => 'Bensin', 'transmission' => 'CVT',
                'drivetrain' => 'V-Matic Belt', 'body_type' => 'Matic', 'roda' => 2,
                'oil_spec' => '10W-30 JASO MB (0.8 Liter) + Oli Gardan 120 ml',
                'service_interval' => 'Oli mesin tiap 2.500–3.000 km • Servis CVT & roller tiap 8.000 km • V-Belt tiap 24.000 km',
                'common_issues' => 'Gredek mangkok kampas ganda CVT & air radiator berkurang jika tutup radiator lemah.',
                'aliases' => ['vario', 'vario 125', 'vario 150', 'vario 160', 'k2s', 'k59', 'k60'],
                'notes' => 'Skutik liquid-cooled Honda dengan mesin 4-katup eSP+ pada varian 160.',
            ],
            [
                'brand' => 'HONDA', 'model' => 'PCX 160 / ADV 160 eSP+ 4-Valve', 'generation' => 'K1Z / K0W',
                'chassis_code' => 'K1Z / K0W', 'years' => '2021–Sekarang', 'engine_code' => '156,9cc eSP+ 4-Katup Liquid Cooled PGM-FI',
                'engine_layout' => 'MOTO_SINGLE', 'displacement' => '156,9 cc (16 PS / 14,7 Nm)',
                'fuel_type' => 'Bensin', 'transmission' => 'CVT',
                'drivetrain' => 'V-Matic Belt', 'body_type' => 'Matic', 'roda' => 2,
                'oil_spec' => '10W-30 JASO MB (0.8 Liter) + Oli Gardan 120 ml',
                'service_interval' => 'Oli mesin tiap 3.000 km • Servis CVT & cek V-Belt tiap 8.000–12.000 km',
                'common_issues' => 'Gredek CVT awal tarikan & sensor CKP pada pemakaian ekstrem.',
                'aliases' => ['pcx', 'pcx 160', 'adv', 'adv 160', 'k1z', 'k0w'],
                'notes' => 'Big scooter Honda dengan mesin eSP+ 4-katup bertenaga & nyaman untuk touring.',
            ],
            [
                'brand' => 'HONDA', 'model' => 'Scoopy / BeAT / Genio eSP', 'generation' => 'K2F / K1A / K0J',
                'chassis_code' => 'K2F / K1A', 'years' => '2020–Sekarang', 'engine_code' => '110cc SOHC eSP Air-Cooled PGM-FI',
                'engine_layout' => 'MOTO_SINGLE', 'displacement' => '109,5 cc (9.0 PS / 9.3 Nm)',
                'fuel_type' => 'Bensin', 'transmission' => 'CVT',
                'drivetrain' => 'V-Matic Belt', 'body_type' => 'Matic', 'roda' => 2,
                'oil_spec' => '10W-30 JASO MB (0.65 Liter) + Oli Gardan 120 ml',
                'service_interval' => 'Oli mesin tiap 2.500–3.000 km • Bersihkan CVT tiap 8.000 km',
                'common_issues' => 'Kampas ganda CVT kotor dan tekanan ban donat pada Scoopy.',
                'aliases' => ['scoopy', 'beat', 'genio', 'k2f', 'k1a'],
                'notes' => 'Skutik komuter irit BBM (hingga 59 km/liter) dengan rangka eSAF.',
            ],
            [
                'brand' => 'YAMAHA', 'model' => 'NMAX 155 / Aerox 155 Connected VVA', 'generation' => '2DP / B65 / B6H',
                'chassis_code' => '2DP / B65 / B6H', 'years' => '2015–Sekarang', 'engine_code' => '155cc LC4V Blue Core VVA',
                'engine_layout' => 'MOTO_SINGLE', 'displacement' => '155,09 cc (15,4 PS / 13,9 Nm)',
                'fuel_type' => 'Bensin', 'transmission' => 'CVT',
                'drivetrain' => 'V-Belt Automatic', 'body_type' => 'Matic', 'roda' => 2,
                'oil_spec' => '10W-40 JASO MB Full Synthetic (0.9–1.0 Liter) + Oli Gear 150 ml',
                'service_interval' => 'Oli mesin tiap 3.000 km • Cek tensioner keteng & rumah roller tiap 10.000 km',
                'common_issues' => 'Tensioner rantai keteng lemah, pulley depan aus di 20rb km, dan aki drop jika Y-Connect aktif terus.',
                'aliases' => ['nmax', 'aerox', 'vva', 'b65', 'b6h', '2dp'],
                'notes' => 'Maxi Scooter Yamaha dengan teknologi katup variabel VVA di atas 6.000 RPM.',
            ],
            [
                'brand' => 'HONDA', 'model' => 'CBR250RR SP Quick Shifter', 'generation' => 'MC51 (K64J)',
                'chassis_code' => 'MC51 / K64J', 'years' => '2016–Sekarang', 'engine_code' => '250cc Parallel-Twin DOHC 8-Valve Liquid Cooled',
                'engine_layout' => 'MOTO_TWIN', 'displacement' => '249,7 cc (42 PS / 25 Nm)',
                'fuel_type' => 'Bensin', 'transmission' => 'Manual (MT) 6-Speed + Assist/Slipper Clutch',
                'drivetrain' => 'Chain Drive', 'body_type' => 'Sport', 'roda' => 2,
                'oil_spec' => '10W-30 / 10W-40 JASO MA2 Full Synthetic (1.9 Liter + Filter)',
                'service_interval' => 'Oli mesin tiap 3.000–4.000 km • Pelumasan rantai tiap 500 km',
                'common_issues' => 'Seal water pump & aki wajib prima untuk sistem Throttle-by-Wire.',
                'aliases' => ['cbr250rr', 'mc51', 'k64', 'cbr 250'],
                'notes' => 'Supersport 250cc 2-silinder dengan 3 Riding Modes (Comfort, Sport, Sport+).',
            ],
            [
                'brand' => 'KAWASAKI', 'model' => 'Ninja ZX-25R / ZX-25RR 4-Silinder', 'generation' => 'ZX250E',
                'chassis_code' => 'ZX250E', 'years' => '2020–Sekarang', 'engine_code' => '249,8cc Inline-4 DOHC 16-Valve (Redline 17.000 RPM)',
                'engine_layout' => 'MOTO_INLINE4', 'displacement' => '249,8 cc (51 PS Ram Air)',
                'fuel_type' => 'Bensin', 'transmission' => 'Manual (MT) 6-Speed + Quick Shifter',
                'drivetrain' => 'Chain Drive', 'body_type' => 'Sport', 'roda' => 2,
                'oil_spec' => '10W-40 / 10W-50 JASO MA2 Ester Full Synthetic (2.4 Liter + Filter)',
                'service_interval' => 'Oli mesin wajib Ester setiap 3.000 km • Cek rantai & kampas rem sinter',
                'common_issues' => 'Suhu mesin tinggi di kemacetan karena konfigurasi 4-silinder, wajib radiator coolant berkualitas.',
                'aliases' => ['zx25r', 'zx-25r', 'ninja 4 silinder', 'zx250e'],
                'notes' => 'Supersport 250cc 4-silinder segaris dengan lengkingan mesin hingga 17.000 RPM.',
            ],
        ];
    }
}
