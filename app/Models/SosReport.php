<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    /**
     * Kasir yang mengirimkan laporan S.O.S.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Alias relasi untuk pemanggilan dari sisi SuperAdmin.
     */
    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Alias relasi pelapor untuk kompatibilitas dengan controller & view SuperAdmin.
     */
    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Transaksi terkait (nullable jika insiden terjadi sebelum pembayaran POS).
     */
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
        return $query->where('status_resolusi', self::STATUS_MENUNGGU);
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

        return $query->where('status_resolusi', $clean);
    }
}
