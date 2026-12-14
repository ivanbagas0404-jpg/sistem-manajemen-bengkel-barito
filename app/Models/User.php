<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'role', 'password', 'is_active', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at'     => 'datetime',
            'is_active'         => 'boolean',
            'password'          => 'hashed',
        ];
    }

    public function kendaraans(): HasMany
    {
        return $this->hasMany(Kendaraan::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function transaksis(): HasMany
    {
        return $this->hasMany(Transaksi::class);
    }

    public function serviceReviews(): HasMany
    {
        return $this->hasMany(ServiceReview::class, 'user_id');
    }

    public function sosReports(): HasMany
    {
        return $this->hasMany(SosReport::class, 'user_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }

    public function getPhoneNumberAttribute(): ?string
    {
        return $this->attributes['phone'] ?? null;
    }

    public function setPhoneNumberAttribute(?string $value): void
    {
        $this->attributes['phone'] = $value;
    }

    public function getInitialsAttribute(): string
    {
        $words    = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $initials = '';

        foreach (array_slice($words, 0, 2) as $word) {
            if ($word !== '') {
                $initials .= mb_strtoupper(mb_substr($word, 0, 1));
            }
        }

        return $initials !== '' ? $initials : 'PL';
    }

    public function getMemberCodeAttribute(): string
    {
        return '#ABG-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function getRoleBadgeLabelAttribute(): string
    {
        return match (strtolower(trim((string) $this->role))) {
            'superadmin', 'super_admin', 'owner' => 'Super Admin Bengkel',
            'kasir'                              => 'Kasir & Frontdesk',
            default                              => 'Pelanggan Terdaftar',
        };
    }

    public function isSuperAdmin(): bool
    {
        return in_array(strtolower(trim((string) $this->role)), ['superadmin', 'super_admin', 'owner'], true);
    }

    public function isKasir(): bool
    {
        return strtolower(trim((string) $this->role)) === 'kasir';
    }

    public function isCustomer(): bool
    {
        return !$this->isSuperAdmin() && !$this->isKasir();
    }

    public function scopeRoleGroup(Builder $query, string $group): Builder
    {
        return match (strtolower(trim($group))) {
            'superadmin' => $query->whereIn('role', ['superadmin', 'super_admin', 'owner']),
            'kasir'      => $query->where('role', 'kasir'),
            'customer'   => $query->whereNotIn('role', ['superadmin', 'super_admin', 'owner', 'kasir']),
            default      => $query,
        };
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
