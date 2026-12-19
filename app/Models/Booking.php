<?php

namespace App\Models;

use App\Http\Controllers\SuperAdmin\MonitoringController;
use App\Services\DailyQuotaService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Booking extends Model
{
    public const TZ = 'Asia/Jakarta';
    public const WORKSHOP_CLOSE_TIME = '17:00';
    public const LATE_GRACE_MINUTES = 90;

    private static bool $hasCheckedExpiryThisRequest = false;

    protected $fillable = [
        'booking_code',
        'queue_number',
        'booking_type',
        'booking_source',
        'user_id',
        'kendaraan_id',
        'layanan_id',
        'kuota_harian_id',
        'booking_date',
        'booking_time',
        'complaint',
        'status',
        'subtotal_services',
        'tax_rate',
        'tax_amount',
        'total_price',
        'payment_method',
        'amount_received',
    ];

    protected $casts = [
        'booking_date'      => 'date',
        'kuota_harian_id'   => 'integer',
        'subtotal_services' => 'integer',
        'tax_rate'          => 'integer',
        'tax_amount'        => 'integer',
        'total_price'       => 'integer',
        'amount_received'   => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Kendaraan::class, 'kendaraan_id');
    }

    public function kendaraan()
    {
        return $this->belongsTo(Kendaraan::class, 'kendaraan_id');
    }

    public function layanan()
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    public function kuotaHarian(): BelongsTo
    {
        return $this->belongsTo(KuotaHarian::class, 'kuota_harian_id');
    }

    public function transaksi()
    {
        return $this->hasOne(Transaksi::class);
    }

    public function transaction()
    {
        return $this->hasOne(Transaksi::class);
    }

    public function review()
    {
        return $this->hasOne(ServiceReview::class, 'booking_id');
    }

    public function services()
    {
        return $this->belongsToMany(Layanan::class, 'booking_items', 'booking_id', 'layanan_id')
            ->withPivot(['id', 'item_name', 'item_type', 'agreed_price', 'mechanic_note', 'approval_status', 'responded_at'])
            ->withTimestamps();
    }

    public function items()
    {
        return $this->hasMany(BookingItem::class, 'booking_id')->orderBy('created_at', 'asc');
    }

    public function approvedItems()
    {
        return $this->hasMany(BookingItem::class, 'booking_id')->where('approval_status', 'approved');
    }

    public function pendingPartItems()
    {
        return $this->hasMany(BookingItem::class, 'booking_id')->where('approval_status', 'pending');
    }

    public function scopeActivePit(Builder $query): Builder
    {
        return $query->whereIn('status', [
            'pending',
            'checking',
            'confirmed',
            'checked_in',
            'processing',
            'in_progress',
            'working',
            'waiting_approval',
            'waiting_payment',
            'ready',
        ]);
    }

    public function isWashOnly(): bool
    {
        return in_array(strtolower((string) $this->booking_type), ['cuci', 'wash'], true);
    }

    public function isCombo(): bool
    {
        return in_array(strtolower((string) $this->booking_type), ['kombo', 'combo'], true);
    }

    public function isServiceOnly(): bool
    {
        return !$this->isWashOnly() && !$this->isCombo();
    }

    public function canBeReviewed(): bool
    {
        $hasReviewTable = Cache::remember('schema_has_service_reviews_v1', 3600, function () {
            return Schema::hasTable('service_reviews');
        });

        if (!$hasReviewTable) {
            return false;
        }

        $trx = $this->relationLoaded('transaksi')
            ? $this->transaksi
            : ($this->relationLoaded('transaction') ? $this->transaction : $this->transaksi);

        $isDone = in_array(strtolower((string) $this->status), ['completed', 'paid', 'finished'], true)
            || ($trx !== null && strtolower((string) ($trx->payment_status ?? 'unpaid')) === 'paid');

        if (!$isDone) {
            return false;
        }

        if ($this->relationLoaded('review')) {
            return $this->review === null;
        }

        return !$this->review()->exists();
    }

    public function getIsWalkInAttribute(): bool
    {
        if (
            str_starts_with((string) ($this->booking_code ?? ''), 'WLK-')
            || str_contains(strtolower((string) ($this->booking_source ?? '')), 'walk')
        ) {
            return true;
        }

        if ($this->relationLoaded('user') && $this->user) {
            return str_ends_with((string) ($this->user->email ?? ''), '@autobarito.local');
        }

        return false;
    }

    public function getFormattedPlateAttribute(): string
    {
        $veh = $this->resolveVehicleRelation();

        return strtoupper((string) ($veh->plate_number ?? 'NON-PLAT'));
    }

    public function getGrandTotalAttribute(): int
    {
        if ((int) ($this->total_price ?? 0) > 0) {
            return (int) $this->total_price;
        }

        if ($this->relationLoaded('approvedItems')) {
            $sub = (int) $this->approvedItems->sum('agreed_price');
        } elseif ($this->relationLoaded('items')) {
            $sub = (int) $this->items->where('approval_status', 'approved')->sum('agreed_price');
        } else {
            $sub = (int) $this->approvedItems()->sum('agreed_price');
        }

        $tax = (int) ($this->tax_amount ?? 0);
        return $sub + $tax;
    }

    public function getPitElapsedMinutesAttribute(): int
    {
        $ref = $this->updated_at ?? $this->created_at;
        if (!$ref) {
            return 0;
        }

        return max(0, (int) Carbon::parse($ref, self::TZ)->diffInMinutes(Carbon::now(self::TZ)));
    }

    public function getEticketUrlAttribute(): string
    {
        $code = trim((string) ($this->booking_code ?? ''));
        if ($code === '') {
            return url('/customer/dashboard');
        }

        if ($this->isWashOnly()) {
            return route('customer.booking.tiket_cuci', $code);
        }

        return route('customer.booking.sukses', $code);
    }

    public static function expireOverdueBookings(bool $force = false): int
    {
        if (self::$hasCheckedExpiryThisRequest && !$force) {
            return 0;
        }
        self::$hasCheckedExpiryThisRequest = true;

        $nowWib   = Carbon::now(self::TZ);
        $todayStr = $nowWib->toDateString();
        $nowTime  = $nowWib->format('H:i');

        $closeTime   = self::WORKSHOP_CLOSE_TIME;
        $isForceOpen = false;

        if (class_exists(MonitoringController::class) && method_exists(MonitoringController::class, 'getWorkshopHours')) {
            try {
                $wsCfg       = MonitoringController::getWorkshopHours();
                $closeTime   = (string) ($wsCfg['jam_tutup'] ?? self::WORKSHOP_CLOSE_TIME);
                $isForceOpen = (($wsCfg['mode_operasi'] ?? 'auto') === 'force_open');
            } catch (\Throwable $e) {
            }
        }

        $candidates = self::query()
            ->select(['id', 'booking_code', 'booking_source', 'booking_date', 'booking_time', 'booking_type', 'status'])
            ->whereIn('status', ['pending', 'confirmed', 'menunggu', 'menunggu_konfirmasi'])
            ->where('booking_date', '<=', $todayStr)
            ->get();

        if ($candidates->isEmpty()) {
            return 0;
        }

        $expiredIds    = [];
        $affectedDates = [];

        foreach ($candidates as $booking) {
            if (!$booking->booking_date) {
                continue;
            }

            $bookingDateStr = Carbon::parse($booking->booking_date, self::TZ)->toDateString();
            $statusLower    = strtolower((string) $booking->status);
            $isWalkInTicket = str_starts_with((string) ($booking->booking_code ?? ''), 'WLK-');
            $isOverdue      = false;

            if ($bookingDateStr < $todayStr) {
                $isOverdue = true;
            } elseif ($bookingDateStr === $todayStr && !$isWalkInTicket && $statusLower !== 'confirmed') {
                if (!$isForceOpen && $nowTime >= $closeTime) {
                    $isOverdue = true;
                } elseif (self::LATE_GRACE_MINUTES > 0 && !empty($booking->booking_time)) {
                    $rawTime = trim((string) $booking->booking_time);
                    try {
                        $slotTime = Carbon::parse($bookingDateStr . ' ' . $rawTime, self::TZ);
                        $deadline = $slotTime->copy()->addMinutes(self::LATE_GRACE_MINUTES);
                        if ($nowWib->gt($deadline)) {
                            $isOverdue = true;
                        }
                    } catch (\Throwable $e) {
                    }
                }
            }

            if ($isOverdue) {
                $expiredIds[]                   = $booking->id;
                $affectedDates[$bookingDateStr] = $bookingDateStr;
            }
        }

        if (empty($expiredIds)) {
            return 0;
        }

        $updated = self::whereIn('id', $expiredIds)->update([
            'status'     => 'expired',
            'updated_at' => now(),
        ]);

        if ($updated > 0 && class_exists(DailyQuotaService::class)) {
            foreach ($affectedDates as $dateStr) {
                Cache::forget("daily_quota_{$dateStr}");
                Cache::forget("quota_date_{$dateStr}");
                if (method_exists(DailyQuotaService::class, 'recalculateDate')) {
                    DailyQuotaService::recalculateDate($dateStr);
                } elseif (method_exists(DailyQuotaService::class, 'getQuotaForDate')) {
                    DailyQuotaService::getQuotaForDate($dateStr);
                }
            }
        }

        return $updated;
    }

    public function ensureDefaultItems(): void
    {
        $hasBaseItem = $this->relationLoaded('items')
            ? $this->items->whereIn('item_type', ['service', 'wash', 'repair'])->isNotEmpty()
            : $this->items()->whereIn('item_type', ['service', 'wash', 'repair'])->exists();

        if ($hasBaseItem) {
            return;
        }

        $layanan       = $this->layanan_id ? $this->layanan : null;
        $existingPrice = (int) ($this->subtotal_services ?: $this->total_price ?: 0);
        $veh           = $this->resolveVehicleRelation();
        $plateLabel    = strtoupper($veh->plate_number ?? 'Walk-In');

        if ($layanan) {
            $namaLayanan = $layanan->nama_layanan
                ?? ('Paket ' . ucfirst($this->booking_type ?? 'Layanan'));

            $hargaLayanan = (int) ($layanan->harga ?? $existingPrice);
            $itemType     = $this->isWashOnly() ? 'wash' : 'service';

            BookingItem::create([
                'booking_id'      => $this->id,
                'layanan_id'      => $layanan->id,
                'item_name'       => $namaLayanan,
                'item_type'       => $itemType,
                'agreed_price'    => $hargaLayanan,
                'mechanic_note'   => $this->isWashOnly() ? 'Tarif cuci pasti sesuai paket' : ($this->complaint ?: null),
                'approval_status' => 'approved',
                'responded_at'    => now(),
            ]);

            $this->recalculateTotals();
            return;
        }

        if ($this->isWashOnly()) {
            $defaultWashPrice = $existingPrice > 0 ? $existingPrice : 15000;

            BookingItem::create([
                'booking_id'      => $this->id,
                'layanan_id'      => null,
                'item_name'       => 'Cuci Kendaraan (' . $plateLabel . ')',
                'item_type'       => 'wash',
                'agreed_price'    => $defaultWashPrice,
                'mechanic_note'   => 'Tarif cuci pasti',
                'approval_status' => 'approved',
                'responded_at'    => now(),
            ]);

            $this->recalculateTotals();
            return;
        }

        if ($existingPrice > 0) {
            BookingItem::create([
                'booking_id'      => $this->id,
                'layanan_id'      => null,
                'item_name'       => ($this->isCombo() ? 'Paket Kombo Servis & Cuci' : 'Jasa Servis Kendaraan') . ' (' . $plateLabel . ')',
                'item_type'       => 'service',
                'agreed_price'    => $existingPrice,
                'mechanic_note'   => $this->complaint ?: 'Estimasi awal pengerjaan bengkel',
                'approval_status' => 'approved',
                'responded_at'    => now(),
            ]);

            $this->recalculateTotals();
        }
    }

    public function recalculateTotals(): void
    {
        $subtotal = (int) $this->approvedItems()->sum('agreed_price');
        $taxRate  = (float) ($this->tax_rate ?? 0);

        if ($taxRate > 0) {
            $taxAmount = (int) round($subtotal * ($taxRate / 100));
        } else {
            $taxAmount = $subtotal > 0 ? (int) ($this->tax_amount ?? 0) : 0;
        }

        $this->subtotal_services = $subtotal;
        $this->tax_amount        = $taxAmount;
        $this->total_price       = $subtotal + $taxAmount;
        $this->save();
    }

    private function resolveVehicleRelation(): ?Kendaraan
    {
        if ($this->relationLoaded('vehicle')) {
            return $this->vehicle;
        }

        if ($this->relationLoaded('kendaraan')) {
            return $this->kendaraan;
        }

        if (!$this->kendaraan_id) {
            return null;
        }

        $veh = $this->vehicle;
        $this->setRelation('kendaraan', $veh);

        return $veh;
    }
}
