<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingItem extends Model
{
    protected $table = 'booking_items';

    protected $guarded = ['id'];

    protected $casts = [
        'agreed_price' => 'integer',
        'responded_at' => 'datetime',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function layanan()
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
}
