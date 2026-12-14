<?php

namespace App\Support;

class WorkshopPresenter
{
    public static function isWalkIn(object $booking): bool
    {
        $code   = (string) ($booking->booking_code ?? '');
        $source = strtolower((string) ($booking->booking_source ?? ''));
        $email  = strtolower((string) ($booking->user->email ?? ''));

        return str_starts_with($code, 'WLK-')
            || str_contains($source, 'walk')
            || str_ends_with($email, '@autobarito.local');
    }

    public static function formatWhatsappNumber(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', trim((string) $phone));

        if ($digits === '' || $digits === null) {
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

    public static function whatsappUrl(?string $rawPhone, ?string $message = null): string
    {
        $digits = self::formatWhatsappNumber($rawPhone);
        if (strlen($digits) < 9) {
            return '';
        }

        $url = 'https://wa.me/' . $digits;
        if ($message !== null && trim($message) !== '') {
            $url .= '?text=' . rawurlencode(trim($message));
        }

        return $url;
    }

    public static function quickPartPresets(): array
    {
        return config('workshop.quick_part_presets', [
            ['label' => 'Vanbelt / Fanbelt', 'name' => 'Vanbelt / Fanbelt Retak', 'price' => 245000, 'urg' => 'emergency', 'note' => 'Karet belt retak dalam, berisiko putus di jalan'],
            ['label' => 'Kampas Rem Depan', 'name' => 'Kampas Rem Depan (Set)', 'price' => 360000, 'urg' => 'emergency', 'note' => 'Kampas rem tipis mendekati batas besi'],
            ['label' => 'Aki / Battery', 'name' => 'Aki / Battery Drop', 'price' => 890000, 'urg' => 'emergency', 'note' => 'Tegangan starter drop, berisiko mogok'],
            ['label' => 'Link Stabilizer', 'name' => 'Link Stabilizer / Tie Rod', 'price' => 320000, 'urg' => 'emergency', 'note' => 'Karet boot sobek & oblak di jalan bergelombang'],
            ['label' => 'Busi Iridium (Set)', 'name' => 'Busi Iridium (1 Set)', 'price' => 420000, 'urg' => 'emergency', 'note' => 'Pengapian pincang & elektroda aus'],
            ['label' => 'Filter Kabin AC', 'name' => 'Filter Kabin AC Kotor', 'price' => 95000, 'urg' => 'optional', 'note' => 'Masih bisa dipakai sementara, opsional ganti sekalian'],
            ['label' => 'Karet Wiper', 'name' => 'Karet Wiper Depan (Pair)', 'price' => 110000, 'urg' => 'optional', 'note' => 'Sapuan air mulai bergaris, opsional penggantian'],
            ['label' => 'Minyak Rem DOT 4', 'name' => 'Kuras Minyak Rem DOT 4', 'price' => 135000, 'urg' => 'optional', 'note' => 'Kadar air minyak rem tinggi, disarankan kuras'],
        ]);
    }

    public static function extractVisualSpecs(?string $rawNotes, string $defaultEngine = 'INLINE_4_NA'): array
    {
        $text         = (string) ($rawNotes ?? '');
        $velgStyle    = 'OEM_TWO_TONE';
        $engineLayout = $defaultEngine;

        if (preg_match('/\[VELG:([A-Z0-9_]+)\]/', $text, $mVelg)) {
            $velgStyle = $mVelg[1];
        }

        if (preg_match('/\[ENGINE:([A-Z0-9_]+)\]/', $text, $mEng)) {
            $engineLayout = $mEng[1];
        }

        $cleanNotes = trim((string) preg_replace('/\[(VELG|ENGINE):[A-Z0-9_]+\]/', '', $text));

        return [
            'velg_style'    => $velgStyle,
            'engine_layout' => $engineLayout,
            'clean_notes'   => $cleanNotes,
        ];
    }

    public static function composeNotesWithVisualSpecs(?string $existingNotes, ?string $velgStyle, ?string $engineLayout): ?string
    {
        $baseNotes = trim((string) preg_replace('/\[(VELG|ENGINE):[A-Z0-9_]+\]/', '', (string) ($existingNotes ?? '')));
        $tags      = [];

        if (!empty($velgStyle)) {
            $cleanVelg = strtoupper((string) preg_replace('/[^A-Z0-9_]/i', '', $velgStyle));
            if ($cleanVelg !== '') {
                $tags[] = "[VELG:{$cleanVelg}]";
            }
        }

        if (!empty($engineLayout)) {
            $cleanEngine = strtoupper((string) preg_replace('/[^A-Z0-9_]/i', '', $engineLayout));
            if ($cleanEngine !== '') {
                $tags[] = "[ENGINE:{$cleanEngine}]";
            }
        }

        $merged = trim($baseNotes . ' ' . implode(' ', $tags));

        return $merged !== '' ? $merged : null;
    }
}
