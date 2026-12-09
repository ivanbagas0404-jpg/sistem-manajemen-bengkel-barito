<?php

namespace App\Models;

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
}
