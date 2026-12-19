<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use LogicException;

class AuditLog extends Model
{
    public const CRITICAL_KEYWORDS = ['UNLOCK', 'DELETE', 'REJECT', 'CANCEL'];
    public const WARNING_KEYWORDS = ['EDIT', 'OVERRIDE', 'UPDATE', 'RESET'];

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
        if (Cache::get('schema_has_audit_logs_v1') !== true) {
            if (!Schema::hasTable('audit_logs')) {
                return null;
            }
            Cache::forever('schema_has_audit_logs_v1', true);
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

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $appTz = config('app.timezone', 'UTC');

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
                        foreach (self::CRITICAL_KEYWORDS as $kw) {
                            $sub->orWhere('action', 'like', "%{$kw}%");
                        }
                    });
                } elseif ($risk === 'warning') {
                    $q->where(function (Builder $sub) {
                        foreach (self::WARNING_KEYWORDS as $kw) {
                            $sub->orWhere('action', 'like', "%{$kw}%");
                        }
                    });
                } elseif ($risk === 'normal') {
                    foreach (array_merge(self::CRITICAL_KEYWORDS, self::WARNING_KEYWORDS) as $kw) {
                        $q->where('action', 'not like', "%{$kw}%");
                    }
                }
            })
            ->when(!empty($filters['date_from']), function (Builder $q) use ($filters, $appTz) {
                try {
                    $from = Carbon::parse((string) $filters['date_from'], 'Asia/Jakarta')->startOfDay()->setTimezone($appTz);
                    $q->where('created_at', '>=', $from);
                } catch (\Throwable $e) {
                }
            })
            ->when(!empty($filters['date_to']), function (Builder $q) use ($filters, $appTz) {
                try {
                    $to = Carbon::parse((string) $filters['date_to'], 'Asia/Jakarta')->endOfDay()->setTimezone($appTz);
                    $q->where('created_at', '<=', $to);
                } catch (\Throwable $e) {
                }
            });
    }

    public function getRiskLevelAttribute(): string
    {
        $act = strtoupper((string) $this->action);

        foreach (self::CRITICAL_KEYWORDS as $kw) {
            if (str_contains($act, $kw)) {
                return 'CRITICAL';
            }
        }

        foreach (self::WARNING_KEYWORDS as $kw) {
            if (str_contains($act, $kw)) {
                return 'WARNING';
            }
        }

        return 'NORMAL';
    }

    public function getActionBadgeClassAttribute(): string
    {
        return match ($this->risk_level) {
            'CRITICAL' => 'bg-rose-100 text-rose-800 border-rose-300',
            'WARNING'  => 'bg-amber-100 text-amber-900 border-amber-300',
            default    => 'bg-emerald-100 text-emerald-800 border-emerald-300',
        };
    }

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
                'old'     => $this->formatDiffValue($oldVal, $hasOld, (string) $key),
                'new'     => $this->formatDiffValue($newVal, $hasNew, (string) $key),
                'changed' => $oldVal !== $newVal,
            ];
        }

        return $rows;
    }

    private function formatDiffValue(mixed $val, bool $exists, string $field = ''): string
    {
        if (!$exists) {
            return '— (Tidak ada)';
        }
        if ($val === null) {
            return 'NULL';
        }
        if (is_bool($val)) {
            if ($field === 'is_locked') {
                return $val ? 'TRUE (Terkunci)' : 'FALSE (Terbuka)';
            }
            return $val ? 'TRUE (Ya / Aktif)' : 'FALSE (Tidak / Nonaktif)';
        }
        if (is_array($val)) {
            return json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        }
        return (string) $val;
    }
}
