<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceReview extends Model
{
    use HasFactory;

    protected $table = 'service_reviews';

    protected $fillable = [
        'booking_id',
        'user_id',
        'kendaraan_id',
        'reviewer_name',
        'service_category',
        'rating',
        'rating_mechanic',
        'rating_speed',
        'rating_service',
        'tags',
        'service_tags',
        'comment',
        'kasir_reply',
        'replied_by',
        'replied_at',
        'is_featured',
        'is_published',
    ];

    protected $casts = [
        'booking_id'      => 'integer',
        'user_id'         => 'integer',
        'kendaraan_id'    => 'integer',
        'rating'          => 'integer',
        'rating_mechanic' => 'integer',
        'rating_speed'    => 'integer',
        'rating_service'  => 'integer',
        'tags'            => 'array',
        'replied_by'      => 'integer',
        'replied_at'      => 'datetime',
        'is_featured'     => 'boolean',
        'is_published'    => 'boolean',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kendaraan(): BelongsTo
    {
        return $this->belongsTo(Kendaraan::class, 'kendaraan_id');
    }

    public function replier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    public function setServiceTagsAttribute(mixed $value): void
    {
        if (is_array($value)) {
            $this->attributes['tags'] = json_encode(array_values($value), JSON_UNESCAPED_UNICODE);
        } elseif ($value === null) {
            $this->attributes['tags'] = null;
        } else {
            $this->attributes['tags'] = (string) $value;
        }
    }

    public function getServiceTagsAttribute(): array
    {
        return $this->tags ?? [];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeUnreplied(Builder $query): Builder
    {
        return $query->whereNull('kasir_reply');
    }
}
