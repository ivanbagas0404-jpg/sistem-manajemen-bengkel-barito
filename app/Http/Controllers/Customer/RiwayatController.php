<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Kendaraan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RiwayatController extends Controller
{
    private function currentCustomer()
    {
        return Auth::guard('customer')->user() ?? Auth::user();
    }

    /**
     * Halaman Daftar Riwayat Perawatan & Arsip Struk Digital Customer
     */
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

        $relations = array_values(array_filter(
            ['kendaraan', 'vehicle', 'transaction', 'transaksi', 'approvedItems'],
            fn (string $rel) => method_exists(Booking::class, $rel)
        ));

        $bookingColumns = Schema::getColumnListing('bookings');
        $fkColumn = in_array('kendaraan_id', $bookingColumns, true) ? 'kendaraan_id' : 'vehicle_id';

        $bookingsQuery = Booking::with($relations)
            ->where('user_id', $user->id)
            ->whereIn('status', ['completed', 'paid', 'finished', 'cancelled'])
            ->orderByDesc('booking_date')
            ->orderByDesc('updated_at');

        if ($selectedVehicleId) {
            $bookingsQuery->where($fkColumn, $selectedVehicleId);
        }

        if ($selectedStatus === 'completed') {
            $bookingsQuery->whereIn('status', ['completed', 'paid', 'finished']);
        } elseif ($selectedStatus === 'cancelled') {
            $bookingsQuery->where('status', 'cancelled');
        }

        if ($searchQuery !== '') {
            $bookingsQuery->where(function ($q) use ($searchQuery, $bookingColumns) {
                $q->where('booking_code', 'like', "%{$searchQuery}%");

                if (in_array('booking_type', $bookingColumns, true)) {
                    $q->orWhere('booking_type', 'like', "%{$searchQuery}%");
                }
                if (in_array('complaint', $bookingColumns, true)) {
                    $q->orWhere('complaint', 'like', "%{$searchQuery}%");
                }
                if (in_array('keluhan', $bookingColumns, true)) {
                    $q->orWhere('keluhan', 'like', "%{$searchQuery}%");
                }

                $q->orWhereHas('kendaraan', function ($vq) use ($searchQuery) {
                    $vq->where('plate_number', 'like', "%{$searchQuery}%")
                       ->orWhere('vehicle_name', 'like', "%{$searchQuery}%");
                });
            });
        }

        $riwayatList = $bookingsQuery->paginate(10)->withQueryString();

        // Peta Rating Ulasan per Booking ID (jika tabel service_reviews tersedia)
        $reviewsMap = [];
        if (Schema::hasTable('service_reviews') && $riwayatList->isNotEmpty()) {
            $reviewsMap = DB::table('service_reviews')
                ->where('user_id', $user->id)
                ->whereIn('booking_id', $riwayatList->pluck('id')->toArray())
                ->get()
                ->keyBy('booking_id')
                ->toArray();
        }

        // Ringkasan Statistik Perawatan Pelanggan
        $completedBookings = Booking::with($relations)
            ->where('user_id', $user->id)
            ->whereIn('status', ['completed', 'paid', 'finished'])
            ->get();

        $totalKunjungan = $completedBookings->count();
        $totalPengeluaran = $completedBookings->sum(function ($b) {
            $tx = $b->transaksi ?? $b->transaction;
            if ($tx && isset($tx->total_amount)) {
                return (float) $tx->total_amount;
            }
            return (float) ($b->total_price ?? $b->estimated_cost ?? 0);
        });
        $servisTerakhir = $completedBookings->sortByDesc('booking_date')->first();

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

    /**
     * Detail Struk Digital / Digital Invoice per Booking
     */
    public function struk(string $kodeBooking)
    {
        $user = $this->currentCustomer();

        $relations = array_values(array_filter(
            ['kendaraan', 'vehicle', 'user', 'transaction', 'transaksi', 'approvedItems', 'items'],
            fn (string $rel) => method_exists(Booking::class, $rel)
        ));

        $booking = Booking::with($relations)
            ->where('user_id', $user->id)
            ->where('booking_code', $kodeBooking)
            ->firstOrFail();

        $transaction = $booking->transaksi ?? $booking->transaction ?? null;
        $items = [];

        // 1. Prioritaskan rincian jasa & sparepart resmi yang disetujui di booking_items
        if ($booking->relationLoaded('approvedItems') && $booking->approvedItems->isNotEmpty()) {
            foreach ($booking->approvedItems as $bi) {
                $qty   = max(1, (int) ($bi->qty ?? $bi->quantity ?? 1));
                $price = (float) ($bi->agreed_price ?? $bi->price ?? 0);
                $items[] = [
                    'name'  => $bi->item_name ?? 'Item Layanan / Sparepart',
                    'qty'   => $qty,
                    'price' => $price,
                    'total' => $price * $qty,
                ];
            }
        }

        // 2. Fallback ke JSON items/details jika ada di tabel transaksi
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

        // 3. Fallback standar jika transaksi belum menyimpan rincian item detail
        if (empty($items)) {
            $basePrice = $transaction->total_amount ?? $booking->total_price ?? $booking->estimated_cost ?? 0;
            $items[] = [
                'name'  => 'Paket Layanan ' . ucfirst($booking->booking_type ?? 'Servis Berkala'),
                'qty'   => 1,
                'price' => (float) $basePrice,
                'total' => (float) $basePrice,
            ];
        }

        return view('customer.riwayat.struk', compact('booking', 'transaction', 'items'));
    }

    /**
     * Halaman Pusat Bantuan & Kontak Darurat Auto Barito Garage
     */
    public function bantuan()
    {
        $user = $this->currentCustomer();

        $vehicles = Kendaraan::where('user_id', $user->id)->get();
        $activeBooking = Booking::with(['kendaraan', 'vehicle'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'confirmed', 'checked_in', 'processing', 'waiting_approval', 'waiting_payment'])
            ->latest()
            ->first();

        return view('customer.bantuan.index', compact('user', 'vehicles', 'activeBooking'));
    }
}
