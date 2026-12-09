<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use LogicException;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    protected $fillable = [
        'user_id',
        'action',
        'target_type',
        'target_id',
        'reference_code',
        'old_values',
        'new_values',
        'reason',
        'ip_address',
    ];

    protected $casts = [
        'target_id'  => 'integer',
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    /**
     * Proteksi Forensic Immutability:
     * Catatan audit tidak boleh diubah atau dihapus setelah tersimpan.
     */
    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Forensic Audit Log bersifat immutable dan tidak dapat dimodifikasi.');
        });

        static::deleting(function () {
            throw new LogicException('Forensic Audit Log bersifat immutable dan tidak dapat dihapus.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Catat aktivitas & perubahan data ke tabel audit_logs.
     */
    public static function record(
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $referenceCode = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $reason = null,
        ?int $actorId = null
    ): ?self {
        $hasAuditTable = Cache::rememberForever('schema_has_audit_logs_v1', function () {
            return Schema::hasTable('audit_logs');
        });

        if (!$hasAuditTable) {
            return null;
        }

        $resolvedUserId = $actorId
            ?? Auth::guard('superadmin')->id()
            ?? Auth::guard('kasir')->id()
            ?? Auth::id();

        return self::create([
            'user_id'        => $resolvedUserId,
            'action'         => strtoupper(trim($action)),
            'target_type'    => $targetType ? trim($targetType) : null,
            'target_id'      => $targetId,
            'reference_code' => $referenceCode ? trim($referenceCode) : null,
            'old_values'     => !empty($oldValues) ? $oldValues : null,
            'new_values'     => !empty($newValues) ? $newValues : null,
            'reason'         => $reason ? trim($reason) : null,
            'ip_address'     => request()?->ip(),
        ]);
    }

    /**
     * Scope pencarian & filter multiparameter untuk Modul 07.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(!empty($filters['search']), function (Builder $q) use ($filters) {
                $term = '%' . trim((string) $filters['search']) . '%';
                $q->where(function (Builder $sub) use ($term) {
                    $sub->where('reference_code', 'like', $term)
                        ->orWhere('action', 'like', $term)
                        ->orWhere('target_type', 'like', $term)
                        ->orWhere('reason', 'like', $term)
                        ->orWhere('ip_address', 'like', $term)
                        ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $term));
                });
            })
            ->when(!empty($filters['action']), fn (Builder $q) => $q->where('action', strtoupper(trim((string) $filters['action']))))
            ->when(!empty($filters['target_type']), fn (Builder $q) => $q->where('target_type', trim((string) $filters['target_type'])))
            ->when(!empty($filters['user_id']), fn (Builder $q) => $q->where('user_id', (int) $filters['user_id']))
            ->when(!empty($filters['risk_level']), function (Builder $q) use ($filters) {
                $risk = strtolower(trim((string) $filters['risk_level']));
                if ($risk === 'critical') {
                    $q->where(function (Builder $sub) {
                        $sub->where('action', 'like', '%UNLOCK%')
                            ->orWhere('action', 'like', '%DELETE%')
                            ->orWhere('action', 'like', '%REJECT%')
                            ->orWhere('action', 'like', '%CANCEL%');
                    });
                } elseif ($risk === 'warning') {
                    $q->where(function (Builder $sub) {
                        $sub->where('action', 'like', '%EDIT%')
                            ->orWhere('action', 'like', '%OVERRIDE%')
                            ->orWhere('action', 'like', '%UPDATE%')
                            ->orWhere('action', 'like', '%RESET%');
                    });
                } elseif ($risk === 'normal') {
                    $q->where('action', 'not like', '%UNLOCK%')
                        ->where('action', 'not like', '%DELETE%')
                        ->where('action', 'not like', '%REJECT%')
                        ->where('action', 'not like', '%CANCEL%')
                        ->where('action', 'not like', '%EDIT%')
                        ->where('action', 'not like', '%OVERRIDE%')
                        ->where('action', 'not like', '%UPDATE%')
                        ->where('action', 'not like', '%RESET%');
                }
            })
            ->when(!empty($filters['date_from']), fn (Builder $q) => $q->whereDate('created_at', '>=', (string) $filters['date_from']))
            ->when(!empty($filters['date_to']), fn (Builder $q) => $q->whereDate('created_at', '<=', (string) $filters['date_to']));
    }

    /**
     * Tingkat risiko aksi audit: CRITICAL, WARNING, atau NORMAL.
     */
    public function getRiskLevelAttribute(): string
    {
        $act = strtoupper((string) $this->action);

        if (
            str_contains($act, 'UNLOCK')
            || str_contains($act, 'DELETE')
            || str_contains($act, 'REJECT')
            || str_contains($act, 'CANCEL')
        ) {
            return 'CRITICAL';
        }

        if (
            str_contains($act, 'EDIT')
            || str_contains($act, 'OVERRIDE')
            || str_contains($act, 'UPDATE')
            || str_contains($act, 'RESET')
        ) {
            return 'WARNING';
        }

        return 'NORMAL';
    }

    /**
     * Warna badge status aksi untuk tampilan UI Audit Log.
     */
    public function getActionBadgeClassAttribute(): string
    {
        return match ($this->risk_level) {
            'CRITICAL' => 'bg-rose-100 text-rose-800 border-rose-300',
            'WARNING'  => 'bg-amber-100 text-amber-900 border-amber-300',
            default    => 'bg-emerald-100 text-emerald-800 border-emerald-300',
        };
    }

    /**
     * Membangun perbandingan side-by-side antara old_values dan new_values.
     */
    public function buildDiffRows(): array
    {
        $old  = is_array($this->old_values) ? $this->old_values : [];
        $new  = is_array($this->new_values) ? $this->new_values : [];
        $keys = array_values(array_unique(array_merge(array_keys($old), array_keys($new))));

        $rows = [];
        foreach ($keys as $key) {
            $hasOld = array_key_exists($key, $old);
            $hasNew = array_key_exists($key, $new);
            $oldVal = $hasOld ? $old[$key] : null;
            $newVal = $hasNew ? $new[$key] : null;

            $rows[] = [
                'field'   => (string) $key,
                'old'     => $this->formatDiffValue($oldVal, $hasOld),
                'new'     => $this->formatDiffValue($newVal, $hasNew),
                'changed' => $oldVal !== $newVal,
            ];
        }

        return $rows;
    }

    private function formatDiffValue(mixed $val, bool $exists): string
    {
        if (!$exists) {
            return '— (Tidak ada)';
        }
        if ($val === null) {
            return 'NULL';
        }
        if (is_bool($val)) {
            return $val ? 'TRUE (Ya / Terkunci)' : 'FALSE (Tidak / Terbuka)';
        }
        if (is_array($val)) {
            return json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        }
        return (string) $val;
    }
}
