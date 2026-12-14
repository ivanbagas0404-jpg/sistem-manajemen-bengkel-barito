@extends('layouts.customer')

@section('title', 'Struk Digital #' . $booking->booking_code)

@push('styles')
<style>
    .hud-btn {
        clip-path: polygon(10px 0, 100% 0, 100% calc(100% - 10px), calc(100% - 10px) 100%, 0 100%, 0 10px);
    }
    .receipt-strip {
        background: linear-gradient(90deg, #06b6d4, #3b82f6, #10b981);
    }
    @media print {
        body * {
            visibility: hidden;
        }
        #digitalReceiptArea, #digitalReceiptArea * {
            visibility: visible;
        }
        #digitalReceiptArea {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            box-shadow: none !important;
            border: 1px solid #cbd5e1 !important;
        }
        .no-print {
            display: none !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $unit          = $booking->kendaraan ?? $booking->vehicle;
    $taxAmount     = (float) ($transaction->tax_amount ?? $booking->tax_amount ?? 0);
    $totalAmount   = (float) ($transaction->total_amount ?? $booking->total_price ?? $booking->estimated_cost ?? 0);
    $subtotalClean = (float) ($booking->subtotal_services ?: max(0, $totalAmount - $taxAmount));
    $paidAmount    = (float) ($transaction->paid_amount ?? $transaction->amount_received ?? $totalAmount);
    $changeAmount  = max(0, $paidAmount - $totalAmount);
    $paymentMethod = strtoupper(str_replace('_', ' ', $transaction->payment_method ?? 'CASH / QRIS'));
    $invoiceNumber = $transaction->invoice_number ?? ('INV-' . $booking->booking_code);
    $waktuBayar    = \Carbon\Carbon::parse($transaction->updated_at ?? $transaction->created_at ?? $booking->updated_at)
                        ->timezone('Asia/Jakarta')
                        ->translatedFormat('d F Y, H:i') . ' WIB';

    $existingReview = $existingReview ?? (
        \Illuminate\Support\Facades\Schema::hasTable('service_reviews')
            ? \Illuminate\Support\Facades\DB::table('service_reviews')->where('booking_id', $booking->id)->first()
            : null
    );

    $reviewSubmitUrl = route('customer.booking.review', ['kode' => $booking->booking_code]);
@endphp

<div class="max-w-3xl mx-auto space-y-5 pb-12">

    @if(session('success'))
        <div class="no-print bg-emerald-950 text-emerald-100 border border-emerald-500/40 px-5 py-3.5 rounded-2xl flex items-center justify-between shadow-lg text-xs sm:text-sm font-bold">
            <span>✓ {{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white cursor-pointer px-2">✕</button>
        </div>
    @endif

    <!-- ACTION BAR ATAS -->
    <div class="no-print flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('customer.riwayat') }}" class="min-h-[42px] px-4 py-2.5 bg-white hover:bg-slate-900 hover:text-white border border-slate-300 text-xs font-extrabold uppercase tracking-wider text-slate-800 flex items-center gap-2 hud-btn transition-all">
            ← Kembali ke Riwayat
        </a>

        <button type="button" onclick="window.print()" class="min-h-[42px] px-5 py-2.5 bg-slate-900 hover:bg-cyan-600 text-white text-xs font-extrabold uppercase tracking-wider shadow-sm flex items-center gap-2 hud-btn cursor-pointer transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
            </svg>
            Cetak / Simpan PDF Struk
        </button>
    </div>

    <!-- KARTU STRUK DIGITAL -->
    <div id="digitalReceiptArea" class="bg-white rounded-3xl border border-slate-200 shadow-xl overflow-hidden">
        <div class="h-1.5 w-full receipt-strip"></div>

        <!-- HEADER BENGKEL -->
        <div class="p-6 md:p-8 bg-[#0A0F1C] text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800">
            <div>
                <span class="text-xs font-black uppercase tracking-wider text-cyan-400">
                    Struk Pembayaran Resmi
                </span>
                <h1 class="text-2xl font-black italic tracking-tight mt-0.5">AUTO BARITO GARAGE</h1>
                <p class="text-xs text-slate-300 mt-1">Jl. Imogiri Timur KM 7.5, Banguntapan, Bantul, DIY</p>
                <p class="text-xs text-slate-300">WhatsApp Layanan & Kasir: 0821-1074-4982</p>
            </div>
            <div class="text-left sm:text-right">
                <span class="inline-block px-3 py-1 rounded-lg bg-emerald-500 text-slate-950 text-xs font-black uppercase tracking-wider">
                    LUNAS • PAID ✓
                </span>
                <p class="font-mono text-xs font-bold text-slate-200 mt-2">{{ $invoiceNumber }}</p>
                <p class="text-xs text-slate-300 mt-0.5">{{ $waktuBayar }}</p>
            </div>
        </div>

        <!-- IDENTITAS PELANGGAN & KENDARAAN -->
        <div class="p-6 md:p-8 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs sm:text-sm">
                <div class="space-y-1">
                    <p class="text-xs font-extrabold text-slate-500 uppercase tracking-wider">Data Pelanggan</p>
                    <p class="text-sm font-extrabold text-slate-900">{{ $booking->user->name ?? 'Pelanggan' }}</p>
                    <p class="text-slate-700">Kode Booking: <span class="font-mono font-bold text-slate-900">{{ $booking->booking_code }}</span></p>
                </div>
                <div class="space-y-1 sm:text-right">
                    <p class="text-xs font-extrabold text-slate-500 uppercase tracking-wider">Unit Kendaraan</p>
                    <p class="text-sm font-black font-mono text-cyan-700">{{ strtoupper($unit->plate_number ?? '-') }}</p>
                    <p class="font-bold text-slate-800">{{ $unit->vehicle_name ?? '-' }}</p>
                </div>
            </div>

            <!-- TABEL RINCIAN JASA & SPAREPART -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b-2 border-slate-200 text-xs font-extrabold text-slate-500 uppercase tracking-wider">
                            <th class="py-3">Deskripsi Jasa / Sparepart</th>
                            <th class="py-3 text-center">Qty</th>
                            <th class="py-3 text-right">Harga Satuan</th>
                            <th class="py-3 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                        @foreach($items as $row)
                            @php
                                $itemName = data_get($row, 'name', data_get($row, 'item_name', 'Item Servis'));
                                $qty      = (int) data_get($row, 'qty', 1);
                                $price    = (float) data_get($row, 'price', data_get($row, 'agreed_price', 0));
                                $sub      = (float) data_get($row, 'total', ($qty * $price));
                            @endphp
                            <tr>
                                <td class="py-3.5 font-bold text-slate-800">{{ $itemName }}</td>
                                <td class="py-3.5 text-center font-mono text-slate-700">{{ $qty }}</td>
                                <td class="py-3.5 text-right font-mono text-slate-700">Rp {{ number_format($price, 0, ',', '.') }}</td>
                                <td class="py-3.5 text-right font-mono font-extrabold text-slate-900">Rp {{ number_format($sub, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- RINGKASAN PEMBAYARAN -->
            <div class="border-t-2 border-dashed border-slate-200 pt-5 flex flex-col sm:flex-row justify-between gap-6">
                <div class="text-xs sm:text-sm text-slate-600 max-w-sm space-y-1.5">
                    <p class="font-extrabold text-slate-800 uppercase text-xs">Catatan Mekanik / SPK:</p>
                    <p class="text-slate-700">{{ $booking->complaint ?: 'Perawatan berkala sesuai standar operasional Auto Barito Garage.' }}</p>
                    <p class="pt-2 text-xs text-slate-500 leading-relaxed">
                        Garansi jasa servis berlaku 7 hari / 500 km sejak tanggal transaksi dengan menunjukkan struk digital ini.
                    </p>
                </div>

                <div class="sm:w-72 space-y-2 text-xs sm:text-sm">
                    <div class="flex justify-between text-slate-700">
                        <span>Metode Pembayaran</span>
                        <span class="font-mono font-extrabold text-slate-900">{{ $paymentMethod }}</span>
                    </div>
                    <div class="flex justify-between text-slate-700">
                        <span>Subtotal Layanan & Part</span>
                        <span class="font-mono font-bold">Rp {{ number_format($subtotalClean, 0, ',', '.') }}</span>
                    </div>
                    @if($taxAmount > 0)
                        <div class="flex justify-between text-slate-700">
                            <span>PPN (11%)</span>
                            <span class="font-mono font-bold">Rp {{ number_format($taxAmount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-slate-700">
                        <span>Jumlah Dibayar</span>
                        <span class="font-mono font-bold">Rp {{ number_format($paidAmount, 0, ',', '.') }}</span>
                    </div>
                    @if($changeAmount > 0)
                        <div class="flex justify-between text-slate-700">
                            <span>Kembalian</span>
                            <span class="font-mono font-bold">Rp {{ number_format($changeAmount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="pt-2.5 border-t border-slate-200 flex justify-between items-center">
                        <span class="text-sm font-black text-slate-900">TOTAL TAGIHAN</span>
                        <span class="text-lg font-black font-mono text-cyan-700">Rp {{ number_format($totalAmount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="h-1.5 w-full receipt-strip"></div>
    </div>

    <!-- PANEL PENILAIAN PELANGGAN PASCA-PEMBAYARAN (NO-PRINT) -->
    <div class="no-print bg-[#0A0F1C] rounded-3xl p-6 text-white border border-slate-800 shadow-xl space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <span class="text-xs font-black uppercase tracking-wider text-amber-400">Ulasan Layanan</span>
                <h3 class="text-base font-black text-white mt-0.5">
                    {{ $existingReview ? 'Penilaian Anda untuk Transaksi Ini' : 'Beri Rating & Komentar Pelayanan Bengkel' }}
                </h3>
            </div>
            @if($existingReview)
                <span class="px-3 py-1 rounded-xl bg-amber-400/20 border border-amber-400/40 text-amber-300 font-mono text-xs font-black">
                    {{ str_repeat('★', (int) $existingReview->rating) }}{{ str_repeat('☆', max(0, 5 - (int) $existingReview->rating)) }}
                </span>
            @endif
        </div>

        @if($existingReview)
            <div class="p-4 rounded-2xl bg-slate-900 border border-slate-800 space-y-2 text-xs sm:text-sm">
                @php
                    $savedTags = is_array($existingReview->tags)
                        ? $existingReview->tags
                        : (json_decode($existingReview->tags ?? '[]', true) ?: []);
                @endphp
                @if(!empty($savedTags))
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($savedTags as $stTag)
                            <span class="px-2.5 py-1 rounded-lg bg-cyan-500/15 text-cyan-300 border border-cyan-500/30 text-xs font-bold">
                                ✓ {{ $stTag }}
                            </span>
                        @endforeach
                    </div>
                @endif
                <p class="text-slate-200 italic">
                    "{{ $existingReview->comment ?: 'Pelanggan memberikan rating tanpa komentar tertulis.' }}"
                </p>
                @if(!empty($existingReview->kasir_reply))
                    <div class="mt-2 pt-2 border-t border-slate-800 text-xs text-emerald-300">
                        <strong>Balasan Kasir Auto Barito Garage:</strong> "{{ $existingReview->kasir_reply }}"
                    </div>
                @endif
            </div>
        @else
            <form action="{{ $reviewSubmitUrl }}" method="POST" class="space-y-3">
                @csrf
                <div class="flex flex-wrap items-center gap-2">
                    @for($s = 1; $s <= 5; $s++)
                        <label class="cursor-pointer">
                            <input type="radio" name="rating" value="{{ $s }}" {{ $s === 5 ? 'checked' : '' }} onchange="updateStrukStars({{ $s }})" class="sr-only">
                            <span data-s="{{ $s }}" class="struk-star w-10 h-10 rounded-xl bg-amber-400/20 border border-amber-400 text-amber-300 flex items-center justify-center text-lg font-black transition-all">
                                ★
                            </span>
                        </label>
                    @endfor
                </div>

                <div class="flex flex-wrap gap-1.5">
                    @foreach(['Pengerjaan Cepat', 'Mekanik Ramah', 'Harga Transparan', 'Hasil Bersih & Rapi'] as $tag)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="service_tags[]" value="{{ $tag }}" class="peer sr-only">
                            <span class="inline-block px-3 py-1.5 rounded-xl bg-slate-900 border border-slate-700 peer-checked:bg-cyan-500/20 peer-checked:border-cyan-400 peer-checked:text-cyan-300 text-xs font-bold text-slate-300">
                                + {{ $tag }}
                            </span>
                        </label>
                    @endforeach
                </div>

                <div class="flex flex-col sm:flex-row gap-2.5">
                    <input type="text" name="comment" placeholder="Tulis pengalaman servis atau cuci Anda di Auto Barito Garage..."
                           class="flex-1 min-h-[42px] px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 focus:border-amber-400 focus:outline-none text-xs sm:text-sm text-white">
                    <button type="submit" class="min-h-[42px] px-5 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-black uppercase tracking-wider cursor-pointer">
                        Kirim Ulasan ★
                    </button>
                </div>
            </form>
        @endif
    </div>

</div>
@endsection

@push('scripts')
<script>
    function updateStrukStars(val) {
        document.querySelectorAll('.struk-star').forEach(el => {
            const n = parseInt(el.getAttribute('data-s') || '0', 10);
            el.className = n <= val
                ? 'struk-star w-10 h-10 rounded-xl bg-amber-400/20 border border-amber-400 text-amber-300 flex items-center justify-center text-lg font-black transition-all'
                : 'struk-star w-10 h-10 rounded-xl bg-slate-900 border border-slate-700 text-slate-600 flex items-center justify-center text-lg font-black transition-all';
        });
    }
</script>
@endpush
