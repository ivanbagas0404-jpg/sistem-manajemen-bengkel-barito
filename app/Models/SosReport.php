<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class SosReport extends Model
{
    protected $table = 'sos_reports';

    public const JENIS_ERROR_OPTIONS = [
        'Salah Harga',
        'Salah Tipe Kendaraan',
        'Batal Sepihak',
        'Sistem Error',
        'Lainnya',
    ];

    public const STATUS_MENUNGGU  = 'Menunggu';
    public const STATUS_DISETUJUI = 'Disetujui';
    public const STATUS_DITOLAK   = 'Ditolak';

    protected $fillable = [
        'user_id',
        'transaksi_id',
        'jenis_error',
        'keterangan_kasir',
        'status_resolusi',
        'tanggapan_owner',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    public function getFormattedCodeAttribute(): string
    {
        return '#SOS-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param Builder<SosReport> $query
     * @return Builder<SosReport>
     */
    public function scopeMenunggu(Builder $query): Builder
    {
        return $query->whereIn(DB::raw('LOWER(COALESCE(status_resolusi, "menunggu"))'), [
            'menunggu',
            'pending',
            'open',
            'baru',
        ]);
    }

    /**
     * @param Builder<SosReport> $query
     * @return Builder<SosReport>
     */
    public function scopeFilterStatus(Builder $query, ?string $status): Builder
    {
        $clean = trim((string) $status);
        if ($clean === '' || strcasecmp($clean, 'semua') === 0) {
            return $query;
        }

        if (strcasecmp($clean, 'menunggu') === 0) {
            return $this->scopeMenunggu($query);
        }

        return $query->where('status_resolusi', $clean);
    }
}
