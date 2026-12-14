<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Layanan extends Model
{
    use HasFactory;

    protected $table = 'layanans';

    protected $guarded = ['id'];

    protected $casts = [
        'tipe_kendaraan_id' => 'integer',
        'harga'             => 'decimal:2',
        'is_active'         => 'boolean',
    ];

    public function tipeKendaraan(): BelongsTo
    {
        return $this->belongsTo(TipeKendaraan::class, 'tipe_kendaraan_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'layanan_id');
    }

    public function getHargaIntAttribute(): int
    {
        return (int) round((float) ($this->harga ?? 0));
    }

    public function getFormattedHargaAttribute(): string
    {
        return 'Rp ' . number_format($this->harga_int, 0, ',', '.');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
