<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;

class KuotaHarian extends Model
{
    use HasFactory;

    public const UNLIMITED_CUCI = 9999;

    protected $table = 'kuota_harians';

    protected $fillable = [
        'tanggal',
        'kuota_servis',
        'terpakai_servis',
        'kuota_kombo',
        'terpakai_kombo',
        'kuota_cuci',
        'terpakai_cuci',
        'is_open',
        'auto_lock_on_zero',
        'status_operasional',
        'catatan',
        'weekly_closed_days',
    ];

    protected $casts = [
        'tanggal'           => 'date',
        'kuota_servis'      => 'integer',
        'terpakai_servis'   => 'integer',
        'kuota_kombo'       => 'integer',
        'terpakai_kombo'    => 'integer',
        'kuota_cuci'        => 'integer',
        'terpakai_cuci'     => 'integer',
        'is_open'           => 'boolean',
        'auto_lock_on_zero' => 'boolean',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'kuota_harian_id');
    }

    public function isGlobalDefault(): bool
    {
        return $this->tanggal === null;
    }

    public function isWashUnlimited(): bool
    {
        return (int) $this->kuota_cuci <= 0;
    }

    public function sisaServis(): int
    {
        return max(0, (int) $this->kuota_servis - (int) $this->terpakai_servis);
    }

    public function sisaKombo(): int
    {
        return max(0, (int) $this->kuota_kombo - (int) $this->terpakai_kombo);
    }

    public function sisaCuci(): int
    {
        if ($this->isWashUnlimited()) {
            return self::UNLIMITED_CUCI;
        }
        return max(0, (int) $this->kuota_cuci - (int) $this->terpakai_cuci);
    }

    public static function ensureRowForDate(string $date): self
    {
        $existing = static::query()
            ->where('tanggal', $date)
            ->lockForUpdate()
            ->first();

        if ($existing) {
            return $existing;
        }

        $global = static::query()
            ->whereNull('tanggal')
            ->first();

        try {
            return static::query()->create([
                'tanggal'            => $date,
                'kuota_servis'       => (int) ($global->kuota_servis ?? 10),
                'terpakai_servis'    => 0,
                'kuota_kombo'        => (int) ($global->kuota_kombo ?? 5),
                'terpakai_kombo'     => 0,
                'kuota_cuci'         => (int) ($global->kuota_cuci ?? 0),
                'terpakai_cuci'      => 0,
                'is_open'            => true,
                'auto_lock_on_zero'  => (bool) ($global->auto_lock_on_zero ?? true),
                'status_operasional' => 'buka',
                'catatan'            => null,
                'weekly_closed_days' => null,
            ]);
        } catch (QueryException $e) {
            $sqlState  = (string) ($e->errorInfo[0] ?? '');
            $errorCode = (int) ($e->errorInfo[1] ?? 0);
            if ($sqlState === '23000' || $errorCode === 1062) {
                return static::query()
                    ->where('tanggal', $date)
                    ->lockForUpdate()
                    ->firstOrFail();
            }
            throw $e;
        }
    }

    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->where('tanggal', $date);
    }

    public function scopeGlobalDefault(Builder $query): Builder
    {
        return $query->whereNull('tanggal');
    }
}
