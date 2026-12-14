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
        if (Cache::add('bookings_expire_overdue_lock', 1, 60)) {
            Booking::expireOverdueBookings();
        }

        $workshopHours = MonitoringController::getWorkshopHours();
        $closeTimeStr  = (string) ($workshopHours['jam_tutup'] ?? Booking::WORKSHOP_CLOSE_TIME);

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
            $freshStatus = strtolower((string) (Booking::where('id', $dataAktif->id)->value('status') ?? $dataAktif->status));
            if (in_array($freshStatus, ['expired', 'hangus'], true)) {
                $dataAktif->status = $freshStatus;
                $expiredSearchedTicket = $dataAktif;
                $dataAktif = null;
            } else {
                $this->attachCheckinScheduleMeta($dataAktif, $closeTimeStr);
            }
        }

        $searchedTicketRecord = $expiredSearchedTicket;
        $cleanSearch          = trim((string) $searchedCode);

        if (!$searchedTicketRecord && $cleanSearch !== '' && !$dataAktif) {
            $searchedTicketRecord = Booking::with(['vehicle', 'user'])
                ->where('booking_code', $cleanSearch)
                ->first();

            if ($searchedTicketRecord) {
                $this->attachCheckinScheduleMeta($searchedTicketRecord, $closeTimeStr);
            }
        }

        $activeTypeRaw = $dataAktif ? strtolower((string) ($dataAktif->booking_type ?? '')) : '';
        $isActiveWash  = str_contains($activeTypeRaw, 'cuci') && !str_contains($activeTypeRaw, 'combo');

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

        $typeLow = strtolower((string) ($booking->booking_type ?? ''));
        $booking->setAttribute(
            'is_wash_fast_track',
            str_contains($typeLow, 'cuci') && !str_contains($typeLow, 'combo')
        );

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

        $closeTime = $closeTimeOverride ?: (string) (MonitoringController::getWorkshopHours()['jam_tutup'] ?? Booking::WORKSHOP_CLOSE_TIME);

        $grace        = $jadwalMulai->copy()->addMinutes(Booking::LATE_GRACE_MINUTES);
        $close        = Carbon::createFromFormat('Y-m-d H:i', $tglObj->toDateString() . ' ' . $closeTime, 'Asia/Jakarta');
        $batasCheckIn = $grace->lt($close) ? $grace : $close;

        $booking->setAttribute('jadwal_mulai_wib', $jadwalMulai);
        $booking->setAttribute('batas_checkin_wib', $batasCheckIn);
    }
}
