<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class Transaksi extends Model
{
    use HasFactory;

    protected $table = 'transaksis';

    protected $fillable = [
        'invoice_number',
        'booking_id',
        'user_id',
        'items',
        'subtotal',
        'tax_amount',
        'total_amount',
        'payment_method',
        'payment_status',
        'payment_proof_path',
        'sender_name',
        'rejection_reason',
        'verified_by',
        'verified_at',
        'amount_received',
        'change_amount',
        'paid_at',
        'is_locked',
        'unlocked_by',
        'unlock_reason',
    ];

    protected $casts = [
        'items'           => 'array',
        'subtotal'        => 'integer',
        'tax_amount'      => 'integer',
        'total_amount'    => 'integer',
        'amount_received' => 'integer',
        'change_amount'   => 'integer',
        'paid_at'         => 'datetime',
        'verified_at'     => 'datetime',
        'is_locked'       => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Transaksi $trx) {
            if ($trx->exists) {
                $wasLocked   = (bool) $trx->getOriginal('is_locked');
                $wasPaid     = strtolower((string) $trx->getOriginal('payment_status')) === 'paid'
                    || $trx->getOriginal('paid_at') !== null;
                $stillLocked = array_key_exists('is_locked', $trx->attributes)
                    ? (bool) $trx->attributes['is_locked']
                    : $wasLocked;

                $protectedCols = [
                    'booking_id',
                    'subtotal',
                    'tax_amount',
                    'total_amount',
                    'payment_method',
                    'payment_status',
                    'paid_at',
                    'amount_received',
                    'change_amount',
                ];

                if ($wasLocked && $wasPaid && $stillLocked && $trx->isDirty($protectedCols)) {
                    throw new InvalidArgumentException('Transaksi sudah berstatus LUNAS dan terkunci audit. Buka kunci terlebih dahulu melalui SuperAdmin.');
                }
            }

            if ($trx->isDirty('payment_status') && strtolower((string) $trx->payment_status) === 'paid') {
                $nominal = (int) ($trx->total_amount ?: $trx->subtotal);
                if ($nominal <= 0) {
                    throw new InvalidArgumentException('Transaksi dengan nominal Rp 0 tidak dapat disahkan sebagai LUNAS (paid).');
                }

                if (!array_key_exists('is_locked', $trx->attributes) || $trx->attributes['is_locked'] === null) {
                    $trx->is_locked = true;
                }
            }

            if ($trx->isDirty('verified_by') && !empty($trx->verified_by)) {
                $verifierRole = DB::table('users')->where('id', $trx->verified_by)->value('role');
                if ($verifierRole !== null && !in_array(strtolower(trim((string) $verifierRole)), ['superadmin', 'super_admin', 'owner', 'kasir'], true)) {
                    throw new InvalidArgumentException('Hanya akun SuperAdmin atau Kasir yang berwenang memverifikasi pembayaran.');
                }
            }
        });
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function unlocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unlocked_by');
    }

    public function getEffectivePaymentStatusAttribute(): string
    {
        $raw = strtolower(trim((string) ($this->payment_status ?? '')));

        if (in_array($raw, ['paid', 'pending_verification', 'rejected'], true)) {
            return $raw;
        }

        if ($this->paid_at !== null) {
            return 'paid';
        }

        return $raw !== '' ? $raw : 'unpaid';
    }

    public function getEffectiveTotalAttribute(): int
    {
        $direct = (int) ($this->total_amount ?: $this->subtotal);

        if ($direct > 0) {
            return $direct;
        }

        if ($this->relationLoaded('booking') && $this->booking) {
            return (int) ($this->booking->total_price ?? 0);
        }

        return 0;
    }

    public function getPaymentProofUrlAttribute(): ?string
    {
        $path = trim((string) ($this->payment_proof_path ?? ''));
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, '/storage/') || str_starts_with($path, 'storage/')) {
            return asset(ltrim($path, '/'));
        }

        return asset('storage/' . ltrim($path, '/'));
    }

    public function isEnforcedLocked(): bool
    {
        $isLocked  = (bool) ($this->is_locked ?? true);
        $isSettled = $this->effective_payment_status === 'paid' || $this->paid_at !== null;

        return $isLocked && $isSettled;
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $appTz = config('app.timezone', 'UTC');

        return $query
            ->when(!empty($filters['q']), function (Builder $q) use ($filters) {
                $term = '%' . trim((string) $filters['q']) . '%';
                $q->where(function (Builder $sub) use ($term) {
                    $sub->where('invoice_number', 'like', $term)
                        ->orWhere('sender_name', 'like', $term)
                        ->orWhereHas('booking', function (Builder $b) use ($term) {
                            $b->where('booking_code', 'like', $term)
                                ->orWhereHas('vehicle', fn (Builder $v) => $v->where('plate_number', 'like', $term)->orWhere('vehicle_name', 'like', $term))
                                ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $term)->orWhere('phone', 'like', $term));
                        })
                        ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $term));
                });
            })
            ->when(!empty($filters['payment_status']), function (Builder $q) use ($filters) {
                $status = strtolower((string) $filters['payment_status']);
                if ($status === 'paid') {
                    $q->where(function (Builder $sub) {
                        $sub->where('payment_status', 'paid')
                            ->orWhere(function (Builder $legacy) {
                                $legacy->whereNotNull('paid_at')
                                    ->whereNotIn('payment_status', ['rejected', 'pending_verification']);
                            });
                    });
                } elseif ($status === 'unpaid') {
                    $q->where(function (Builder $sub) {
                        $sub->where('payment_status', 'unpaid')
                            ->orWhereNull('payment_status');
                    })->whereNull('paid_at');
                } else {
                    $q->where('payment_status', $status);
                }
            })
            ->when(!empty($filters['payment_method']), function (Builder $q) use ($filters) {
                $q->where('payment_method', 'like', '%' . trim((string) $filters['payment_method']) . '%');
            })
            ->when(isset($filters['lock_state']) && $filters['lock_state'] !== '', function (Builder $q) use ($filters) {
                if ($filters['lock_state'] === 'locked') {
                    $q->where(function (Builder $sub) {
                        $sub->where('is_locked', true)
                            ->orWhere(function (Builder $legacy) {
                                $legacy->whereNull('is_locked')
                                    ->where(function (Builder $paid) {
                                        $paid->where('payment_status', 'paid')
                                            ->orWhereNotNull('paid_at');
                                    });
                            });
                    });
                } elseif ($filters['lock_state'] === 'unlocked') {
                    $q->where('is_locked', false);
                }
            })
            ->when(!empty($filters['date_from']), function (Builder $q) use ($filters, $appTz) {
                try {
                    $startUtc = Carbon::parse((string) $filters['date_from'], 'Asia/Jakarta')->startOfDay()->setTimezone($appTz);
                    $q->where('created_at', '>=', $startUtc);
                } catch (\Throwable $e) {
                }
            })
            ->when(!empty($filters['date_to']), function (Builder $q) use ($filters, $appTz) {
                try {
                    $endUtc = Carbon::parse((string) $filters['date_to'], 'Asia/Jakarta')->endOfDay()->setTimezone($appTz);
                    $q->where('created_at', '<=', $endUtc);
                } catch (\Throwable $e) {
                }
            });
    }
}
