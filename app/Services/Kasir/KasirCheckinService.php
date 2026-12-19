<?php

namespace App\Services\Kasir;

use App\Http\Controllers\SuperAdmin\MonitoringController;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class KasirCheckinService
{
    public function prepareCheckinConsole(?Collection $semuaAntrean, ?Booking $dataAktif, ?string $searchedCode): array
    {
        $expiredUpdated = 0;
        if (Cache::add('bookings_expire_overdue_lock', 1, 60)) {
            $expiredUpdated = Booking::expireOverdueBookings();
        }

        $workshopHours = MonitoringController::getWorkshopHours();
        $closeTimeStr  = substr((string) ($workshopHours['jam_tutup'] ?? Booking::WORKSHOP_CLOSE_TIME), 0, 5);

        $antreanList = ($semuaAntrean ?? collect())
            ->filter(function ($row) {
                $st = strtolower((string) ($row->status ?? ''));
                return !in_array($st, ['expired', 'hangus', 'cancelled', 'batal', 'dibatalkan'], true);
            })
            ->map(function (Booking $item) use ($closeTimeStr) {
                $this->attachCheckinScheduleMeta($item, $closeTimeStr);
                return $item;
            })
            ->values();

        $expiredSearchedTicket = null;
        if ($dataAktif) {
            $freshStatus = $expiredUpdated > 0
                ? strtolower((string) (Booking::where('id', $dataAktif->id)->value('status') ?? $dataAktif->status))
                : strtolower((string) $dataAktif->status);

            if (in_array($freshStatus, ['expired', 'hangus'], true)) {
                $dataAktif->status     = $freshStatus;
                $expiredSearchedTicket = $dataAktif;
                $dataAktif             = null;
            } else {
                $this->attachCheckinScheduleMeta($dataAktif, $closeTimeStr);
            }
        }

        $searchedTicketRecord = $expiredSearchedTicket;
        $cleanSearch          = strtoupper(trim((string) $searchedCode));

        if (!$searchedTicketRecord && $cleanSearch !== '' && !$dataAktif) {
            $searchedTicketRecord = Booking::with(['vehicle', 'user'])
                ->where('booking_code', $cleanSearch)
                ->first();

            if ($searchedTicketRecord) {
                $this->attachCheckinScheduleMeta($searchedTicketRecord, $closeTimeStr);
            }
        }

        $isActiveWash = $dataAktif ? $dataAktif->isWashOnly() : false;

        return [
            'antreanList'          => $antreanList,
            'dataAktif'            => $dataAktif,
            'searchedTicketRecord' => $searchedTicketRecord,
            'isActiveWash'         => $isActiveWash,
            'activeCode'           => $dataAktif ? strtoupper((string) $dataAktif->booking_code) : '',
        ];
    }

    public function attachCheckinScheduleMeta(Booking $booking, ?string $closeTimeOverride = null): void
    {
        $booking->setRelation('kendaraan', $booking->vehicle);
        $booking->setAttribute('is_wash_fast_track', $booking->isWashOnly());

        $tglObj = $booking->booking_date
            ? Carbon::parse(Carbon::parse($booking->booking_date)->format('Y-m-d'), 'Asia/Jakarta')
            : Carbon::now('Asia/Jakarta');

        $jamRaw = !empty($booking->booking_time)
            ? substr(trim((string) $booking->booking_time), 0, 5)
            : Carbon::parse($booking->created_at)->timezone('Asia/Jakarta')->format('H:i');

        try {
            $jadwalMulai = Carbon::createFromFormat('Y-m-d H:i', $tglObj->toDateString() . ' ' . $jamRaw, 'Asia/Jakarta');
        } catch (\Throwable $e) {
            $jadwalMulai = $tglObj->copy()->setTime(8, 30);
        }

        $closeTime = substr(
            $closeTimeOverride ?: (string) (MonitoringController::getWorkshopHours()['jam_tutup'] ?? Booking::WORKSHOP_CLOSE_TIME),
            0,
            5
        );

        try {
            $close = Carbon::createFromFormat('Y-m-d H:i', $tglObj->toDateString() . ' ' . $closeTime, 'Asia/Jakarta');
        } catch (\Throwable $e) {
            $close = $tglObj->copy()->setTime(17, 0);
        }

        $grace        = $jadwalMulai->copy()->addMinutes(Booking::LATE_GRACE_MINUTES);
        $batasCheckIn = $grace->lt($close) ? $grace : $close;

        $booking->setAttribute('jadwal_mulai_wib', $jadwalMulai);
        $booking->setAttribute('batas_checkin_wib', $batasCheckIn);
    }
}
