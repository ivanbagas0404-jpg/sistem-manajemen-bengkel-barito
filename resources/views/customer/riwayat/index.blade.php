@extends('layouts.customer')

@section('title', 'Riwayat Perawatan & Struk Digital - Auto Barito Garage')

@push('styles')
<style>
    .hud-cut {
        clip-path: polygon(0 0, calc(100% - 18px) 0, 100% 18px, 100% 100%, 18px 100%, 0 calc(100% - 18px));
    }
    .hud-btn {
        clip-path: polygon(10px 0, 100% 0, 100% calc(100% - 10px), calc(100% - 10px) 100%, 0 100%, 0 10px);
    }
    .carbon-banner {
        background-color: #070b14;
        background-image:
            radial-gradient(circle at 88% 20%, rgba(6, 182, 212, 0.25), transparent 45%),
            radial-gradient(circle at 12% 85%, rgba(245, 158, 11, 0.16), transparent 45%),
            linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
        background-size: 100% 100%, 100% 100%, 22px 22px, 22px 22px;
    }
    .luxury-accent-bar {
        background: linear-gradient(90deg, #06b6d4 0%, #f59e0b 50%, #10b981 100%);
    }
</style>
@endpush

@section('content')
@php
    $canReview = isset($reviewsMap);
@endphp

<div class="max-w-6xl mx-auto space-y-6 pb-12">

    <div class="carbon-banner rounded-3xl text-white border border-slate-800 relative overflow-hidden shadow-xl">
        <div class="h-1 w-full luxury-accent-bar"></div>
        <div class="p-6 md:p-8 relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-cyan-500/15 border border-cyan-500/30 text-cyan-300 text-xs font-black uppercase tracking-wider mb-2.5">
                    <span class="w-2 h-2 rounded-full bg-cyan-400 animate-ping"></span>
                    Buku Servis Digital • Auto Barito Garage
                </span>
                <h1 class="text-2xl md:text-3xl font-black italic uppercase tracking-tight">
                    Riwayat Perawatan & <span class="text-cyan-400">Struk Digital</span>
                </h1>
                <p class="text-xs md:text-sm text-slate-200 mt-1 max-w-2xl leading-relaxed">
                    Arsip resmi seluruh kunjungan servis, penggantian sparepart, pencucian hidrolik, dan nota digital unit kendaraan Anda.
                </p>
            </div>

            <a href="{{ route('customer.layanan') }}" class="min-h-[44px] inline-flex items-center px-5 py-3.5 bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-slate-950 font-black text-xs sm:text-sm uppercase tracking-wider shadow-lg shadow-cyan-500/20 hud-btn self-start md:self-center transition-all">
                + Booking Servis Baru
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-16 h-16 bg-slate-100 rounded-bl-3xl -mr-2 -mt-2"></div>
            <span class="text-xs font-extrabold text-slate-500 uppercase tracking-wider block">
                Total Kunjungan Selesai
            </span>
            <p class="text-2xl font-black text-slate-900 mt-1.5">
                {{ $totalKunjungan }} <span class="text-xs font-bold text-slate-600">Transaksi</span>
            </p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-16 h-16 bg-cyan-50 rounded-bl-3xl -mr-2 -mt-2"></div>
            <span class="text-xs font-extrabold text-slate-500 uppercase tracking-wider block">
                Total Investasi Perawatan
            </span>
            <p class="text-2xl font-black text-cyan-700 mt-1.5 font-mono">
                Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}
            </p>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 w-16 h-16 bg-emerald-50 rounded-bl-3xl -mr-2 -mt-2"></div>
            <span class="text-xs font-extrabold text-slate-500 uppercase tracking-wider block">
                Perawatan Terakhir
            </span>
            @if($servisTerakhir)
                @php
                    $lastUnit = $servisTerakhir->kendaraan ?? $servisTerakhir->vehicle;
                    $lastDate = \Carbon\Carbon::parse($servisTerakhir->booking_date ?? $servisTerakhir->created_at);
                @endphp
                <p class="text-base font-black text-slate-900 mt-1.5">
                    {{ $lastDate->translatedFormat('d F Y') }}
                </p>
                <p class="text-xs font-semibold text-slate-600 truncate mt-0.5">
                    {{ strtoupper($lastUnit->plate_number ?? '-') }} • {{ ucfirst($servisTerakhir->booking_type ?? 'Servis') }}
                </p>
            @else
                <p class="text-xs sm:text-sm font-bold text-slate-500 mt-1.5">Belum ada riwayat selesai</p>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('customer.riwayat') }}" class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col lg:flex-row gap-3">
        <div class="lg:w-64">
            <select name="vehicle_id" onchange="this.form.submit()" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-cyan-500">
                <option value="">Semua Unit Kendaraan ({{ $vehicles->count() }})</option>
                @foreach($vehicles as $v)
                    <option value="{{ $v->id }}" {{ (string) $selectedVehicleId === (string) $v->id ? 'selected' : '' }}>
                        {{ strtoupper($v->plate_number) }} — {{ $v->vehicle_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="lg:w-48">
            <select name="status" onchange="this.form.submit()" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm font-bold text-slate-800 focus:outline-none focus:border-cyan-500">
                <option value="" {{ $selectedStatus === '' ? 'selected' : '' }}>Semua Status</option>
                <option value="completed" {{ $selectedStatus === 'completed' ? 'selected' : '' }}>Selesai & Lunas</option>
                <option value="cancelled" {{ $selectedStatus === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
            </select>
        </div>

        <div class="flex-1 flex gap-2">
            <input type="text"
                   name="q"
                   value="{{ $searchQuery }}"
                   placeholder="Cari kode booking (ABG-...), plat nomor, atau keluhan..."
                   class="flex-1 min-h-[44px] px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-cyan-500">
            <button type="submit" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold uppercase tracking-wider cursor-pointer transition-colors">
                Cari
            </button>
            @if($selectedVehicleId || $selectedStatus || $searchQuery)
                <a href="{{ route('customer.riwayat') }}" class="min-h-[44px] px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold flex items-center">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <div class="space-y-3.5">
        @forelse($riwayatList as $item)
            @php
                $unit         = $item->kendaraan ?? $item->vehicle;
                $tx           = $item->transaksi ?? $item->transaction;
                $isCancelled  = strtolower($item->status ?? '') === 'cancelled';
                $totalNominal = $tx->total_amount ?? $item->total_price ?? $item->estimated_cost ?? 0;
                $metodeBayar  = strtoupper(str_replace('_', ' ', $tx->payment_method ?? 'CASH / QRIS'));
                $tglKunjungan = \Carbon\Carbon::parse($item->booking_date ?? $item->created_at)->translatedFormat('l, d F Y');
                $approvedList = $item->relationLoaded('approvedItems') ? $item->approvedItems : collect();
                $reviewData   = $reviewsMap[$item->id] ?? null;

                $rawTags = $reviewData->tags ?? ($reviewData->service_tags ?? []);
                if (is_string($rawTags)) {
                    $decodedTags = json_decode($rawTags, true);
                    $reviewTags  = is_array($decodedTags) ? $decodedTags : [];
                } elseif (is_array($rawTags)) {
                    $reviewTags = $rawTags;
                } else {
                    $reviewTags = [];
                }

                $reviewCreatedAt = !empty($reviewData?->created_at)
                    ? \Carbon\Carbon::parse($reviewData->created_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i')
                    : null;
            @endphp

            <div id="booking-{{ $item->booking_code }}" class="scroll-mt-24 bg-white rounded-2xl p-5 border {{ !empty($reviewData?->kasir_reply) ? 'border-cyan-300 ring-1 ring-cyan-200/60' : 'border-slate-200' }} hover:border-cyan-400 shadow-sm transition-all flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-2.5 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-md bg-slate-900 text-white font-mono text-xs font-black tracking-wider">
                            {{ strtoupper($unit->plate_number ?? 'NON-PLAT') }}
                        </span>
                        <span class="font-mono text-xs font-extrabold text-cyan-700">
                            #{{ $item->booking_code }}
                        </span>
                        @if($isCancelled)
                            <span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-xs font-extrabold uppercase">
                                Dibatalkan
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-extrabold uppercase">
                                Selesai & Lunas ✓
                            </span>
                            @if($reviewData)
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-xs font-extrabold">
                                    ★ {{ $reviewData->rating }}/5 Terulas
                                </span>
                            @endif
                            @if(!empty($reviewData?->kasir_reply))
                                <span class="px-2.5 py-0.5 rounded-full bg-cyan-50 text-cyan-800 border border-cyan-300 text-xs font-extrabold">
                                    💬 Dibalas Bengkel
                                </span>
                            @endif
                        @endif
                    </div>

                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900">
                            {{ $unit->vehicle_name ?? 'Kendaraan Pelanggan' }} — <span class="text-cyan-700">{{ ucfirst($item->booking_type ?? 'Servis') }}</span>
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                            Tanggal: <strong>{{ $tglKunjungan }}</strong>
                            @if(!$isCancelled)
                                • Pembayaran: <strong>{{ $metodeBayar }}</strong>
                            @endif
                        </p>
                    </div>

                    @if($approvedList->isNotEmpty())
                        <div class="flex flex-wrap gap-1.5 pt-0.5">
                            @foreach($approvedList->take(4) as $part)
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold">
                                    {{ $part->item_name }}
                                </span>
                            @endforeach
                            @if($approvedList->count() > 4)
                                <span class="px-2.5 py-1 rounded-lg bg-cyan-50 text-cyan-700 text-xs font-bold">
                                    +{{ $approvedList->count() - 4 }} item lainnya
                                </span>
                            @endif
                        </div>
                    @endif

                    @if($item->complaint)
                        <p class="text-xs sm:text-sm text-slate-700 bg-slate-50 px-3.5 py-2.5 rounded-xl border border-slate-100">
                            <span class="font-bold text-slate-800">Catatan / Keluhan:</span> {{ $item->complaint }}
                        </p>
                    @endif

                    @if($reviewData)
                        <div class="bg-amber-50/70 border border-amber-200/80 rounded-xl px-4 py-3 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-amber-500 text-sm tracking-tight" aria-label="Rating {{ $reviewData->rating }} dari 5">
                                        @for($i = 1; $i <= 5; $i++)
                                            {{ $i <= (int) $reviewData->rating ? '★' : '☆' }}
                                        @endfor
                                    </span>
                                    <span class="text-xs font-black text-amber-900 uppercase tracking-wider">
                                        Ulasan Anda ({{ $reviewData->rating }}/5)
                                    </span>
                                </div>
                                @if($reviewCreatedAt)
                                    <span class="text-xs font-semibold text-amber-800/80">
                                        Dikirim {{ $reviewCreatedAt }} WIB
                                    </span>
                                @endif
                            </div>

                            @if(count($reviewTags) > 0)
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($reviewTags as $rTag)
                                        <span class="px-2.5 py-0.5 rounded-full bg-white text-amber-900 border border-amber-200 text-xs font-bold">
                                            ✓ {{ $rTag }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            @if(!empty($reviewData->comment))
                                <p class="text-xs sm:text-sm text-slate-800 italic leading-relaxed">
                                    "{{ $reviewData->comment }}"
                                </p>
                            @endif

                            @if(!empty($reviewData->kasir_reply))
                                <div class="mt-2 p-3 rounded-xl bg-slate-900 text-white text-xs sm:text-sm space-y-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-black text-cyan-300 uppercase tracking-wider text-xs">
                                            💬 Balasan Resmi Auto Barito Garage
                                        </span>
                                        @if(!empty($reviewData->replied_at))
                                            <span class="text-xs text-slate-400 font-mono">
                                                {{ \Carbon\Carbon::parse($reviewData->replied_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-slate-100 leading-relaxed">{{ $reviewData->kasir_reply }}</p>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="flex flex-row lg:flex-col items-center lg:items-end justify-between gap-3 pt-3 lg:pt-0 border-t lg:border-t-0 border-slate-100 shrink-0">
                    <div class="text-left lg:text-right">
                        <p class="text-xs font-bold text-slate-500 uppercase">Total Pembayaran</p>
                        <p class="text-lg font-black font-mono text-slate-900">
                            Rp {{ number_format($totalNominal, 0, ',', '.') }}
                        </p>
                    </div>

                    @if(!$isCancelled)
                        <div class="flex items-center gap-2">
                            @if(!$reviewData && $canReview)
                                <button type="button"
                                        onclick="openHistoryReviewModal('{{ route('customer.booking.review', ['kode' => $item->booking_code]) }}', '{{ strtoupper($unit->plate_number ?? '-') }} (#{{ $item->booking_code }})')"
                                        class="min-h-[42px] px-3.5 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-black uppercase tracking-wider transition-colors cursor-pointer shadow-sm">
                                    ★ Nilai
                                </button>
                            @endif
                            <a href="{{ route('customer.riwayat.struk', $item->booking_code) }}" class="min-h-[42px] px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-cyan-600 text-white text-xs font-extrabold uppercase tracking-wider transition-colors flex items-center gap-2 shadow-sm">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                Struk Digital
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-3xl p-12 border border-slate-200 text-center">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                </div>
                <h3 class="text-base font-extrabold text-slate-800">Belum Ada Riwayat Perawatan</h3>
                <p class="text-xs sm:text-sm text-slate-600 max-w-md mx-auto mt-1 leading-relaxed">
                    Riwayat servis, pencucian hidrolik, dan struk digital akan muncul secara otomatis setelah transaksi kendaraan Anda diselesaikan di kasir.
                </p>
            </div>
        @endforelse
    </div>

    @if($riwayatList->hasPages())
        <div class="pt-2">
            {{ $riwayatList->links() }}
        </div>
    @endif

</div>

@include('customer.riwayat.partials.review-modal')
@endsection
