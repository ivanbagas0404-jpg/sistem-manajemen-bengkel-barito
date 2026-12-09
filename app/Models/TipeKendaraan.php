<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipeKendaraan extends Model
{
    use HasFactory;

    protected $table = 'tipe_kendaraans';

    protected $guarded = ['id'];

    protected $casts = [
        'jumlah_roda' => 'integer',
    ];

    public function kendaraans(): HasMany
    {
        return $this->hasMany(Kendaraan::class, 'tipe_kendaraan_id');
    }

    public function layanans(): HasMany
    {
        return $this->hasMany(Layanan::class, 'tipe_kendaraan_id');
    }

    /**
     * Kode ringkas jumlah roda (contoh: R2, R4, R6).
     */
    public function getWheelCodeAttribute(): string
    {
        return 'R' . max(2, (int) $this->jumlah_roda);
    }

    /**
     * Label informatif jumlah roda untuk tampilan UI SuperAdmin, Kasir & Pelanggan.
     */
    public function getWheelLabelAttribute(): string
    {
        return match ((int) $this->jumlah_roda) {
            2       => 'Motor (2 Roda)',
            3       => 'Roda Tiga (3 Roda)',
            4       => 'Mobil (4 Roda)',
            default => "Kendaraan ({$this->jumlah_roda} Roda)",
        };
    }

    public function scopeByRoda(Builder $query, int $jumlahRoda): Builder
    {
        return $query->where('jumlah_roda', $jumlahRoda);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('jumlah_roda')->orderBy('nama_tipe');
    }
}
