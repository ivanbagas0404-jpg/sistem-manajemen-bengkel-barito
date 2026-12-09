<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kendaraan extends Model
{
    use HasFactory;

    protected $table = 'kendaraans';

    protected $guarded = ['id'];

    protected $casts = [
        'tipe_kendaraan_id' => 'integer',
        'jumlah_roda'       => 'integer',
        'is_primary'        => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tipeKendaraan(): BelongsTo
    {
        return $this->belongsTo(TipeKendaraan::class, 'tipe_kendaraan_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'kendaraan_id');
    }

    /**
     * Format standar nomor polisi Indonesia: "AB 1234 XY"
     */
    public static function formatPlate(?string $raw): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) $raw));
        if ($clean === '') {
            return '';
        }

        if (preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{0,3})$/', $clean, $m)) {
            return trim($m[1] . ' ' . $m[2] . ($m[3] !== '' ? ' ' . $m[3] : ''));
        }

        return strtoupper(preg_replace('/\s+/', ' ', trim((string) $raw)));
    }

    /**
     * Gabungan Brand + Model bebas duplikasi prefix (Contoh: "TOYOTA Fortuner 2.8 VRZ / GR Sport")
     */
    public function getDisplayTitleAttribute(): string
    {
        $brand = strtoupper(trim((string) $this->brand));
        $name  = trim((string) $this->vehicle_name);

        if ($brand !== '' && stripos($name, $brand . ' ') === 0) {
            $name = trim(substr($name, strlen($brand)));
        }

        return trim($brand . ' ' . $name);
    }

    public function scopePrimary(Builder $query): Builder
    {
        return $query->where('is_primary', true);
    }

    public function scopeByWheelCount(Builder $query, int $wheels): Builder
    {
        return $query->where('jumlah_roda', $wheels);
    }
}
