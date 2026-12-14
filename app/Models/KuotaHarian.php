<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KuotaHarian extends Model
{
    use HasFactory;

    protected $table = 'kuota_harians';

    protected $guarded = ['id'];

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
        if ((int) $this->kuota_cuci <= 0) {
            return 999;
        }
        return max(0, (int) $this->kuota_cuci - (int) $this->terpakai_cuci);
    }

    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('tanggal', $date);
    }

    public function scopeGlobalDefault(Builder $query): Builder
    {
        return $query->whereNull('tanggal');
    }
}
