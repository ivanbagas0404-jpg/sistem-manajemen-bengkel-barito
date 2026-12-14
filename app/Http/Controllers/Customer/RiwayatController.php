<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Kendaraan;
use App\Models\ServiceReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RiwayatController extends Controller
{
    private function getBookingColumns(): array
    {
        return Cache::rememberForever('schema_cols_bookings_v1', function () {
            return Schema::hasTable('bookings') ? Schema::getColumnListing('bookings') : [];
        });
    }

    private function currentCustomer()
    {
        return Auth::guard('customer')->user() ?? Auth::user();
    }

    public function index(Request $request)
    {
        $user = $this->currentCustomer();

        $vehicles = Kendaraan::where('user_id', $user->id)
            ->orderByDesc('is_primary')
            ->orderByDesc('created_at')
            ->get();

        $selectedVehicleId = $request->query('vehicle_id');
        $selectedStatus    = trim((string) $request->query('status', ''));
        $searchQuery       = trim((string) $request->query('q', ''));

        $bookingColumns = $this->getBookingColumns();
        $fkColumn       = in_array('kendaraan_id', $bookingColumns, true) ? 'kendaraan_id' : 'vehicle_id';

        $bookingsQuery = Booking::with([
                'kendaraan:id,plate_number,vehicle_name,brand,jumlah_roda',
                'transaksi:id,booking_id,invoice_number,payment_status,payment_method,subtotal,total_amount,paid_at',
                'approvedItems:id,booking_id,item_name,item_type,agreed_price',
            ])
            ->where('user_id', $user->id)
            ->whereIn('status', ['completed', 'paid', 'finished', 'cancelled', 'expired'])
            ->orderByDesc('booking_date')
            ->orderByDesc('updated_at');

        if ($selectedVehicleId) {
            $bookingsQuery->where($fkColumn, $selectedVehicleId);
        }

        if ($selectedStatus === 'completed') {
            $bookingsQuery->whereIn('status', ['completed', 'paid', 'finished']);
        } elseif ($selectedStatus === 'cancelled') {
            $bookingsQuery->whereIn('status', ['cancelled', 'expired']);
        }

        if ($searchQuery !== '') {
            $escaped = addcslashes($searchQuery, '%_');
            $term    = "%{$escaped}%";

            $bookingsQuery->where(function ($q) use ($term, $bookingColumns) {
                $q->where('booking_code', 'like', $term);

                if (in_array('booking_type', $bookingColumns, true)) {
                    $q->orWhere('booking_type', 'like', $term);
                }
                if (in_array('complaint', $bookingColumns, true)) {
                    $q->orWhere('complaint', 'like', $term);
                }
                if (in_array('keluhan', $bookingColumns, true)) {
                    $q->orWhere('keluhan', 'like', $term);
                }

                $q->orWhereHas('kendaraan', function ($vq) use ($term) {
                    $vq->where('plate_number', 'like', $term)
                        ->orWhere('vehicle_name', 'like', $term);
                });
            });
        }

        $riwayatList = $bookingsQuery->paginate(10)->withQueryString();

        $reviewsMap = $riwayatList->isNotEmpty()
            ? ServiceReview::where('user_id', $user->id)
                ->whereIn('booking_id', $riwayatList->pluck('id')->all())
                ->get()
                ->keyBy('booking_id')
            : collect();

        $completedScope = Booking::where('user_id', $user->id)
            ->whereIn('status', ['completed', 'paid', 'finished']);

        $totalKunjungan = (clone $completedScope)->count();

        $priceFallbackCol = in_array('total_price', $bookingColumns, true)
            ? 'bookings.total_price'
            : (in_array('estimated_cost', $bookingColumns, true) ? 'bookings.estimated_cost' : '0');

        $totalPengeluaran = (float) DB::table('bookings')
            ->leftJoin('transaksis', 'transaksis.booking_id', '=', 'bookings.id')
            ->where('bookings.user_id', $user->id)
            ->whereIn('bookings.status', ['completed', 'paid', 'finished'])
            ->selectRaw("COALESCE(SUM(COALESCE(NULLIF(transaksis.total_amount, 0), NULLIF(transaksis.subtotal, 0), {$priceFallbackCol}, 0)), 0) as grand_total")
            ->value('grand_total');

        $servisTerakhir = (clone $completedScope)
            ->with(['kendaraan:id,plate_number,vehicle_name,brand,jumlah_roda'])
            ->orderByDesc('booking_date')
            ->orderByDesc('id')
            ->first();

        return view('customer.riwayat.index', compact(
            'vehicles',
            'riwayatList',
            'reviewsMap',
            'selectedVehicleId',
            'selectedStatus',
            'searchQuery',
            'totalKunjungan',
            'totalPengeluaran',
            'servisTerakhir'
        ));
    }

    public function struk(string $kodeBooking)
    {
        $user = $this->currentCustomer();

        $booking = Booking::with([
                'kendaraan',
                'user:id,name,email,phone',
                'transaksi',
                'approvedItems',
            ])
            ->where('user_id', $user->id)
            ->where('booking_code', $kodeBooking)
            ->firstOrFail();

        $booking->setRelation('vehicle', $booking->kendaraan);
        if ($booking->transaksi) {
            $booking->setRelation('transaction', $booking->transaksi);
        }

        $transaction = $booking->transaksi;
        $items       = [];

        if ($booking->approvedItems->isNotEmpty()) {
            foreach ($booking->approvedItems as $bi) {
                $qty     = max(1, (int) ($bi->qty ?? $bi->quantity ?? 1));
                $price   = (float) ($bi->agreed_price ?? $bi->price ?? 0);
                $items[] = [
                    'name'  => $bi->item_name ?? 'Item Layanan / Sparepart',
                    'qty'   => $qty,
                    'price' => $price,
                    'total' => $price * $qty,
                ];
            }
        }

        if (empty($items) && $transaction) {
            $rawItems = $transaction->items ?? $transaction->details ?? null;
            if (is_string($rawItems)) {
                $decoded = json_decode($rawItems, true);
                if (is_array($decoded)) {
                    $items = $decoded;
                }
            } elseif (is_array($rawItems)) {
                $items = $rawItems;
            }
        }

        if (empty($items)) {
            $basePrice = $transaction?->effective_total ?? $booking->total_price ?? $booking->estimated_cost ?? 0;
            $items[]   = [
                'name'  => 'Paket Layanan ' . ucfirst((string) ($booking->booking_type ?? 'Servis Berkala')),
                'qty'   => 1,
                'price' => (float) $basePrice,
                'total' => (float) $basePrice,
            ];
        }

        return view('customer.riwayat.struk', compact('booking', 'transaction', 'items'));
    }

    public function bantuan()
    {
        $user = $this->currentCustomer();

        $vehicles = Kendaraan::where('user_id', $user->id)
            ->orderByDesc('is_primary')
            ->get();

        $activeBooking = Booking::with(['kendaraan'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'checking', 'confirmed', 'checked_in', 'processing', 'in_progress', 'waiting_approval', 'waiting_payment', 'ready'])
            ->latest()
            ->first();

        if ($activeBooking) {
            $activeBooking->setRelation('vehicle', $activeBooking->kendaraan);
        }

        return view('customer.bantuan.index', compact('user', 'vehicles', 'activeBooking'));
    }
}
