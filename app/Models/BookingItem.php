<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingItem extends Model
{
    protected $table = 'booking_items';

    protected $guarded = ['id'];

    protected $casts = [
        'booking_id'   => 'integer',
        'layanan_id'   => 'integer',
        'agreed_price' => 'integer',
        'responded_at' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    public function isApproved(): bool
    {
        return strtolower((string) $this->approval_status) === 'approved';
    }

    public function isPending(): bool
    {
        return strtolower((string) $this->approval_status) === 'pending';
    }

    public function isUrgent(): bool
    {
        return str_contains(strtoupper((string) ($this->mechanic_note ?? '')), '[DARURAT]');
    }

    public function getCleanNoteAttribute(): string
    {
        $raw = (string) ($this->mechanic_note ?? '');
        return trim((string) preg_replace('/^\[(DARURAT|OPSIONAL|SPK_AWAL|DIAGNOSA_AWAL|SPK_SCAN)\]\s*/i', '', $raw));
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('approval_status', 'approved');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('approval_status', 'pending');
    }
}
