@extends('layouts.app')
@section('title', 'Kasir & Pembayaran (POS)')

@section('content')
@php
    $daftarSiapBayar    = $siapBayar ?? collect();
    $shopeePayUrl       = 'https://app.u.shopeepay.co.id/u/upgiw35KwtYZDhvAiku4x';
    $qrisBriImageUrl    = asset('images/qris-bri.jpeg');
    $pendingVerifyTotal = $daftarSiapBayar->filter(fn ($u) => ($u->transaksi->payment_status ?? '') === 'pending_verification')->count();

    $activeUnitsJson = $daftarSiapBayar->map(function ($u) {
        $v = $u->vehicle ?? $u->kendaraan;
        return [
            'code'  => $u->booking_code,
            'plate' => strtoupper($v->plate_number ?? 'NON-PLAT'),
            'unit'  => $v->vehicle_name ?? 'Kendaraan Umum',
            'owner' => $u->user->name ?? 'Pelanggan Walk-In',
            'wash'  => $u->isWashOnly(),
        ];
    })->values();
@endphp

<style>
    .pos-telemetry-header {
        background-color: #070B14;
        background-image:
            radial-gradient(circle at 88% 15%, rgba(16, 185, 129, 0.22), transparent 44%),
            radial-gradient(circle at 12% 85%, rgba(6, 182, 212, 0.18), transparent 44%),
            linear-gradient(rgba(255, 255, 255, 0.025) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.025) 1px, transparent 1px);
        background-size: 100% 100%, 100% 100%, 22px 22px, 22px 22px;
    }
    .luxury-accent-bar {
        background: linear-gradient(90deg, #10b981 0%, #06b6d4 50%, #f59e0b 100%);
    }
</style>

<div class="max-w-[1650px] mx-auto space-y-6 pb-10">

    <!-- NON-BLOCKING HUD NOTIFICATION BANNER -->
    <div id="posHudAlertBanner" role="status" aria-live="polite"
         class="hidden fixed bottom-5 right-5 z-[60] max-w-md bg-[#0A0F1C] text-white border-2 border-cyan-400 px-5 py-4 rounded-2xl shadow-2xl items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span id="posHudAlertIcon" class="w-8 h-8 rounded-xl bg-cyan-500 text-slate-950 flex items-center justify-center font-black shrink-0">ℹ</span>
            <p id="posHudAlertText" class="text-xs md:text-sm font-bold leading-snug"></p>
        </div>
        <button type="button" onclick="hidePosHudAlert()" class="min-w-[36px] min-h-[36px] rounded-lg bg-slate-800 text-slate-200 hover:text-white font-black cursor-pointer">✕</button>
    </div>

    @if(session('success'))
        <div role="status" class="bg-emerald-950 text-emerald-100 border border-emerald-500/50 px-5 py-4 rounded-2xl flex items-center justify-between shadow-lg">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-emerald-400 text-slate-950 flex items-center justify-center font-black shrink-0">✓</span>
                <div>
                    <p class="text-xs font-black uppercase tracking-wider text-emerald-300">Status & Transaksi</p>
                    <p class="text-sm font-bold">{{ session('success') }}</p>
                </div>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="min-w-[40px] min-h-[40px] text-emerald-300 hover:text-white font-bold text-sm cursor-pointer">✕</button>
        </div>
    @endif

    @if(session('error'))
        <div role="alert" class="bg-rose-950 text-rose-100 border border-rose-500/50 px-5 py-4 rounded-2xl flex items-center justify-between shadow-lg">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-rose-500 text-white flex items-center justify-center font-black shrink-0">!</span>
                <p class="text-sm font-bold">{{ session('error') }}</p>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="min-w-[40px] min-h-[40px] text-rose-300 hover:text-white font-bold text-sm cursor-pointer">✕</button>
        </div>
    @endif

    <!-- LIVE RADAR NOTIFICATION TOAST -->
    <div id="posLiveUpdateToast" class="hidden bg-cyan-950 text-cyan-100 border-2 border-cyan-400 px-5 py-3.5 rounded-2xl items-center justify-between gap-3 shadow-xl">
        <div class="flex items-center gap-3">
            <span class="w-3 h-3 rounded-full bg-cyan-400 animate-ping shrink-0"></span>
            <p id="posLiveUpdateToastText" class="text-xs md:text-sm font-extrabold tracking-wide">Pembaruan antrean / bukti transfer QRIS baru diterima!</p>
        </div>
        <button type="button" onclick="window.location.reload()" class="min-h-[40px] px-4 py-2 rounded-xl bg-cyan-400 text-slate-950 text-xs font-black uppercase tracking-wider cursor-pointer shrink-0">
            Segarkan Layar
        </button>
    </div>

    <!-- HEADER TERMINAL POS -->
    <div class="pos-telemetry-header rounded-3xl border border-slate-800 shadow-2xl overflow-hidden text-white">
        <div class="h-1.5 w-full luxury-accent-bar"></div>
        <div class="p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="px-3 py-1 rounded-md bg-emerald-500/15 text-emerald-200 border border-emerald-500/40 text-xs font-extrabold uppercase tracking-wider">
                        STAGE 04 • CHECKOUT TERMINAL
                    </span>
                    <span class="px-3 py-1 rounded-md bg-cyan-500/15 text-cyan-200 border border-cyan-500/40 text-xs font-extrabold uppercase tracking-wider flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-cyan-400 animate-ping"></span>
                        Live Radar Bukti QRIS & Tunai
                    </span>
                    <span class="px-3 py-1 rounded-md bg-indigo-500/15 text-indigo-200 border border-indigo-500/40 text-xs font-extrabold uppercase tracking-wider">
                        📷 AI Smart SPK OCR Ready
                    </span>
                </div>
                <h1 class="text-2xl md:text-3xl font-black text-white tracking-tight">Point of Sales (POS Kasir)</h1>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="button" onclick="openSpkScannerModal()"
                        class="min-h-[46px] px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-400 to-indigo-400 hover:from-cyan-300 hover:to-indigo-300 text-slate-950 text-xs font-black tracking-wider uppercase shadow-lg shadow-cyan-500/20 transition-all flex items-center gap-2 cursor-pointer active:scale-95">
                    <span>📷</span> Scan Kertas SPK Mekanik (F4)
                </button>

                <form action="{{ route('kasir.pembayaran') }}" method="GET" class="flex items-center gap-2">
                    <div class="relative">
                        <svg class="w-4 h-4 text-slate-300 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        <input type="text" id="posTopSearchInput" name="q" value="{{ request('q') }}" placeholder="Kode Tiket / Plat AB... (F2)" class="min-h-[46px] pl-10 pr-4 py-2.5 rounded-xl bg-slate-900 border border-slate-600 focus:bg-slate-950 focus:outline-none focus:border-emerald-400 text-xs md:text-sm font-bold text-white placeholder-slate-400 w-48 sm:w-60">
                    </div>
                    <button type="submit" onclick="playPosSound()" class="min-h-[46px] px-5 py-2.5 rounded-xl bg-emerald-400 hover:bg-emerald-300 text-slate-950 text-xs font-black tracking-wider uppercase transition-all cursor-pointer active:scale-95">
                        Cari
                    </button>
                </form>

                <button type="button" onclick="openPosTutorial()" class="min-h-[46px] px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-slate-100 border border-white/20 text-xs font-extrabold transition-all flex items-center gap-2 cursor-pointer active:scale-95">
                    <span class="w-5 h-5 rounded-full bg-emerald-400 text-slate-950 font-black flex items-center justify-center text-xs">?</span>
                    Panduan POS
                </button>
            </div>
        </div>
    </div>

    <!-- MAIN 2-COLUMN CONSOLE -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- PANEL KIRI: RADAR UNIT SIAP BAYAR -->
        <div id="posLeftRadarPanel" class="lg:col-span-4 bg-white rounded-3xl border border-slate-200 shadow-lg overflow-hidden flex flex-col">
            <div class="p-5 bg-[#0A0F1C] text-white flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping"></span>
                    <h2 class="text-xs md:text-sm font-extrabold uppercase tracking-wider">Unit Siap Checkout</h2>
                </div>
                <div class="flex items-center gap-2">
                    @if($pendingVerifyTotal > 0)
                        <span class="px-3 py-1 rounded-full bg-cyan-400 text-slate-950 text-xs font-black animate-pulse">
                            📸 {{ $pendingVerifyTotal }} Bukti QRIS
                        </span>
                    @endif
                    <span class="px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-200 border border-emerald-500/40 text-xs font-extrabold">
                        {{ $daftarSiapBayar->count() }} Unit
                    </span>
                </div>
            </div>

            <div class="p-3.5 border-b border-slate-200 bg-slate-50">
                <input type="text" id="filterReadyUnit" onkeyup="filterPosQueue()" placeholder="Filter cepat plat nomor / nama pemilik..." class="min-h-[44px] w-full px-4 py-2.5 text-xs md:text-sm font-semibold bg-white border border-slate-300 rounded-xl focus:outline-none focus:border-emerald-600 text-slate-900">
            </div>

            <div class="p-3.5 space-y-3 max-h-[660px] overflow-y-auto">
                @forelse($daftarSiapBayar as $unit)
                    @php
                        $isSelected   = isset($booking) && $booking && $booking->id === $unit->id;
                        $vObj         = $unit->vehicle ?? $unit->kendaraan;
                        $plate        = $vObj->plate_number ?? 'NON-PLAT';
                        $vName        = $vObj->vehicle_name ?? 'Kendaraan Umum';
                        $uName        = $unit->user->name ?? 'Pelanggan Walk-In';
                        $isReady      = $unit->status === 'waiting_payment';
                        $isWaitingAcc = $unit->status === 'waiting_approval';
                        $onlineVerify = ($unit->transaksi->payment_status ?? '') === 'pending_verification';
                        $onlineReject = ($unit->transaksi->payment_status ?? '') === 'rejected';
                    @endphp
                    <a href="{{ url('/kasir/pembayaran?q=' . $unit->booking_code) }}"
                       onclick="playPosSound()"
                       data-search="{{ strtolower($unit->booking_code . ' ' . $plate . ' ' . $vName . ' ' . $uName) }}"
                       class="pos-queue-card block p-4 rounded-2xl border-2 transition-all duration-200 active:scale-[0.99] {{ $isSelected ? 'bg-emerald-50 border-emerald-500 ring-2 ring-emerald-500/20 shadow-sm' : ($onlineVerify ? 'bg-cyan-50/80 border-cyan-500 hover:bg-cyan-50' : 'bg-white border-slate-200 hover:border-emerald-400 hover:bg-slate-50') }}">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="px-3 py-1 rounded-lg bg-slate-900 text-white font-mono text-xs md:text-sm font-extrabold tracking-wider">
                                {{ strtoupper($plate) }}
                            </span>
                            <div class="flex items-center gap-1.5">
                                @if($onlineVerify)
                                    <span class="px-2.5 py-1 rounded-md bg-cyan-600 text-white text-xs font-black uppercase animate-pulse">📸 Bukti QRIS Masuk</span>
                                @elseif($onlineReject)
                                    <span class="px-2.5 py-1 rounded-md bg-rose-100 text-rose-800 text-xs font-black uppercase">Bukti Ditolak</span>
                                @elseif($isReady)
                                    <span class="px-2.5 py-1 rounded-md bg-emerald-100 text-emerald-800 text-xs font-extrabold uppercase">Siap Bayar</span>
                                @elseif($isWaitingAcc)
                                    <span class="px-2.5 py-1 rounded-md bg-amber-100 text-amber-900 text-xs font-extrabold uppercase">Tunggu ACC</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 text-xs font-extrabold uppercase">Dikerjakan</span>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm md:text-base font-extrabold text-slate-900 truncate">{{ $vName }}</p>
                            <span class="text-sm font-mono font-black text-emerald-700 shrink-0">
                                Rp {{ number_format((int) ($unit->total_price ?? 0), 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-200/80">
                            <span class="text-xs font-semibold text-slate-600 truncate">{{ $uName }}</span>
                            <span class="text-xs font-mono font-bold text-slate-500 shrink-0">{{ $unit->booking_code }}</span>
                        </div>
                    </a>
                @empty
                    <div class="py-16 px-4 text-center space-y-2">
                        <p class="text-base font-extrabold text-slate-800">Belum Ada Antrean Bayar</p>
                        <p class="text-xs md:text-sm text-slate-600">Gunakan kolom pencarian atau klik <strong>Scan Kertas SPK Mekanik</strong> di atas.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- PANEL KANAN: KONSOL PEMBAYARAN & VERIFIKASI BUKTI TRANSFER (8 Kolom) -->
        <div id="posRightConsolePanel" class="lg:col-span-8">
            @if(isset($booking) && $booking)
                @php
                    $isWash        = $booking->isWashOnly();
                    $isCombo       = $booking->isCombo();
                    $servicesList  = $booking->approvedItems ?? collect();
                    $pendingParts  = $booking->pendingPartItems ?? collect();
                    $rejectedParts = ($booking->items ?? collect())->where('approval_status', 'rejected');

                    $calculatedSubtotal = 0;
                    foreach ($servicesList as $srv) {
                        $calculatedSubtotal += ($srv->agreed_price ?? $srv->pivot->agreed_price ?? 0);
                    }
                    if ($calculatedSubtotal === 0 && ($booking->subtotal_services ?? 0) > 0) {
                        $calculatedSubtotal = $booking->subtotal_services;
                    }

                    $vActive      = $booking->vehicle ?? $booking->kendaraan;
                    $plateActive  = strtoupper($vActive->plate_number ?? 'NON-PLAT');
                    $unitActive   = $vActive->vehicle_name ?? 'Unit Kendaraan';
                    $ownerActive  = $booking->user->name ?? 'Pelanggan Walk-In';
                    $customerWa   = $booking->user->phone_number ?? $booking->user->phone ?? '';

                    $rawWa = preg_replace('/[^0-9]/', '', $customerWa);
                    if (str_starts_with($rawWa, '0')) {
                        $rawWa = '62' . substr($rawWa, 1);
                    }

                    $txRecord        = $booking->transaksi;
                    $isOnlinePending = ($txRecord->payment_status ?? '') === 'pending_verification';
                    $onlineChannel   = ($txRecord->payment_method ?? '') === 'shopeepay' ? 'ShopeePay QRIS' : 'QRIS BRI';
                    $proofUrl        = !empty($txRecord->payment_proof_path) ? asset('storage/' . $txRecord->payment_proof_path) : null;

                    $rincianBarisWa = $servicesList->map(function ($s) {
                        $n = $s->item_name ?? 'Item';
                        $p = number_format((int) ($s->agreed_price ?? 0), 0, ',', '.');
                        return "• {$n}: Rp {$p}";
                    })->join("\n");

                    $waMessage = "Halo *{$ownerActive}*,\n"
                        . "Pengerjaan kendaraan *{$unitActive} ({$plateActive})* dengan kode tiket *{$booking->booking_code}* di *Auto Barito Garage* telah *SELESAI*.\n\n"
                        . "*Rincian Tagihan:*\n"
                        . ($rincianBarisWa !== '' ? $rincianBarisWa : "• Paket Layanan Bengkel") . "\n"
                        . "*Total Bayar: Rp " . number_format($calculatedSubtotal, 0, ',', '.') . "*\n\n"
                        . "Silakan lakukan pembayaran:\n"
                        . "1. *Offline:* Langsung di meja Kasir Auto Barito Garage (Tunai / QRIS).\n"
                        . "2. *Online via ShopeePay:* {$shopeePayUrl}\n"
                        . "3. *Online via QRIS BRI & Upload Bukti:* " . url('/customer/dashboard') . "\n\n"
                        . "Terima kasih!";

                    $micText = "Panggilan kepada pemilik kendaraan {$unitActive} nomor polisi {$plateActive}, atas nama Bapak atau Ibu {$ownerActive}. Pengerjaan kendaraan Anda telah selesai. Silakan menuju meja kasir atau selesaikan pembayaran melalui dashboard pelanggan. Terima kasih.";
                @endphp

                <div class="bg-white rounded-3xl border border-slate-200 shadow-lg overflow-hidden">
                    <!-- Header Target Unit -->
                    <div class="p-6 md:p-7 bg-gradient-to-r from-[#0A0F1C] via-[#111827] to-[#131C31] text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-800">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <span class="text-xs font-extrabold text-emerald-300 uppercase tracking-wider">INVOICE TERMINAL AKTIF</span>
                                @if($isWash)
                                    <span class="px-3 py-0.5 rounded bg-emerald-500/20 text-emerald-200 border border-emerald-500/40 text-xs font-black uppercase">
                                        CUCI • HARGA PASTI
                                    </span>
                                @elseif($isCombo)
                                    <span class="px-3 py-0.5 rounded bg-indigo-500/20 text-indigo-200 border border-indigo-500/40 text-xs font-black uppercase">
                                        KOMBO • CUCI PASTI + SERVIS
                                    </span>
                                @else
                                    <span class="px-3 py-0.5 rounded bg-amber-500/20 text-amber-200 border border-amber-500/40 text-xs font-black uppercase">
                                        SERVIS • SESUAI SPK
                                    </span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="px-4 py-1.5 rounded-xl bg-white text-slate-950 font-mono text-lg font-black tracking-widest shadow">
                                    {{ $plateActive }}
                                </span>
                                <div>
                                    <h2 class="text-xl font-extrabold">{{ $unitActive }}</h2>
                                    <p class="text-xs md:text-sm text-slate-200 font-medium">
                                        {{ $ownerActive }} • <span class="text-cyan-300 font-mono">{{ $booking->booking_code }}</span>
                                        @if($customerWa)
                                            • <span class="text-white font-mono">{{ $customerWa }}</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            @if(!$isWash)
                                <button type="button" onclick="openSpkScannerModal('{{ $booking->booking_code }}')"
                                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-cyan-400 hover:bg-cyan-300 text-slate-950 text-xs font-black transition-all flex items-center gap-1.5 cursor-pointer shadow-md">
                                    <span>📷</span> Scan Kertas SPK
                                </button>
                                <a href="{{ url('/kasir/transaksi/detail/' . $booking->booking_code) }}"
                                   class="min-h-[44px] px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-black transition-all inline-flex items-center gap-1.5">
                                    + Input / Edit Manual
                                </a>
                            @endif
                            <a href="{{ route('kasir.struk', $booking->booking_code) }}" target="_blank"
                               class="min-h-[44px] px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs font-black transition-all inline-flex items-center cursor-pointer">
                                Preview Struk
                            </a>
                        </div>
                    </div>

                    <!-- PERINGATAN JIKA MASIH ADA PART MENUNGGU JAWABAN PELANGGAN -->
                    @if($pendingParts->isNotEmpty())
                        <div class="mx-6 mt-6 p-4 md:p-5 rounded-2xl bg-amber-50 border-2 border-amber-400 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-1">
                                <span class="px-3 py-1 rounded bg-amber-500 text-slate-950 text-xs font-black uppercase tracking-wider">
                                    ⏳ {{ $pendingParts->count() }} SPAREPART MENUNGGU KONFIRMASI PELANGGAN
                                </span>
                                <p class="text-xs md:text-sm font-bold text-amber-950 leading-relaxed">
                                    Item tertunda: <strong>{{ $pendingParts->pluck('item_name')->join(', ') }}</strong> (Rp {{ number_format($pendingParts->sum('agreed_price'), 0, ',', '.') }}) belum dihitung ke subtotal sebelum dijawab pelanggan.
                                </p>
                            </div>
                            <a href="{{ url('/kasir/transaksi/detail/' . $booking->booking_code) }}"
                               class="min-h-[44px] px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-black uppercase tracking-wider shrink-0 inline-flex items-center justify-center">
                                Kelola di Konsol SPK →
                            </a>
                        </div>
                    @endif

                    <!-- PANEL VERIFIKASI BUKTI TRANSFER ONLINE -->
                    @if($isOnlinePending)
                        <div class="mx-6 mt-6 p-5 rounded-2xl bg-cyan-50 border-2 border-cyan-500 space-y-4">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div class="space-y-1.5">
                                    <span class="px-3 py-1 rounded bg-cyan-600 text-white text-xs font-black uppercase tracking-wider">
                                        📸 VERIFIKASI BUKTI PEMBAYARAN ONLINE
                                    </span>
                                    <h3 class="text-sm md:text-base font-black text-slate-900 pt-1">
                                        Channel: {{ $onlineChannel }} • Pengirim: <span class="text-cyan-800">{{ $txRecord->sender_name ?? $ownerActive }}</span>
                                    </h3>
                                    <p class="text-xs md:text-sm text-slate-800 leading-relaxed">
                                        Periksa foto bukti transfer di samping dan pastikan mutasi <strong>Rp {{ number_format($calculatedSubtotal, 0, ',', '.') }}</strong> sudah masuk ke rekening Owner/SuperAdmin sebelum mengklik <strong>Validasi Mutasi & Cetak Nota</strong>.
                                    </p>
                                </div>

                                @if($proofUrl)
                                    <a href="{{ $proofUrl }}" target="_blank" class="shrink-0 group relative w-36 h-36 rounded-2xl overflow-hidden border-2 border-cyan-600 shadow-md bg-white">
                                        <img src="{{ $proofUrl }}" alt="Bukti Transfer Pelanggan" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                        <span class="absolute inset-x-0 bottom-0 bg-slate-950/90 text-white text-xs font-black text-center py-1.5">
                                            🔍 Klik Perbesar
                                        </span>
                                    </a>
                                @endif
                            </div>

                            <div class="pt-3 border-t border-cyan-200 flex flex-wrap items-center justify-between gap-3">
                                <button type="button" onclick="document.getElementById('rejectProofBox').classList.toggle('hidden')"
                                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-rose-100 hover:bg-rose-200 text-rose-900 text-xs font-black uppercase cursor-pointer">
                                    ✕ Tolak Bukti (Mutasi Belum Masuk)
                                </button>
                                <span class="text-xs font-extrabold text-cyan-950">
                                    Jika mutasi valid, klik tombol hijau <strong>"Validasi Mutasi & Cetak Nota ✓"</strong> di panel kanan bawah.
                                </span>
                            </div>

                            <form id="rejectProofBox" action="{{ route('kasir.pembayaran.reject_proof', $booking->booking_code) }}" method="POST"
                                  onsubmit="lockFormSubmitButton(this, 'Mengirim Penolakan...')"
                                  class="hidden pt-2 flex flex-col sm:flex-row gap-2.5">
                                @csrf
                                <input type="text" id="rejectReasonInput" name="rejection_reason" required placeholder="Tulis alasan penolakan (misal: Mutasi BRI belum masuk / nominal kurang)..."
                                       class="min-h-[44px] flex-1 px-4 py-2.5 rounded-xl bg-white border border-rose-400 text-xs md:text-sm font-bold text-slate-900 focus:outline-none focus:border-rose-600">
                                <button type="submit" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-black uppercase cursor-pointer">
                                    Kirim Penolakan
                                </button>
                            </form>
                        </div>
                    @endif

                    <!-- PANEL PANGGILAN PELANGGAN: SPEAKER PA RUANG TUNGGU & WHATSAPP TAGIHAN -->
                    <div class="mx-6 mt-6 p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 grid grid-cols-1 xl:grid-cols-12 gap-4 items-center">
                        <div class="xl:col-span-7 space-y-2">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="px-3 py-1 rounded bg-slate-900 text-white text-xs font-black uppercase tracking-wider">🎙️ PANGGILAN RUANG TUNGGU</span>
                                <button type="button" onclick="announceViaLoungeSpeaker()" class="min-h-[40px] px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black uppercase tracking-wider cursor-pointer transition-all">
                                    🔊 Panggil Via Speaker
                                </button>
                                <button type="button" onclick="copyMicScript()" class="min-h-[40px] px-2.5 text-xs font-extrabold text-cyan-800 hover:underline cursor-pointer">
                                    Salin Teks Mic
                                </button>
                            </div>
                            <p id="micAnnouncementText" class="text-xs md:text-sm font-semibold text-slate-800 italic leading-relaxed">
                                "{{ $micText }}"
                            </p>
                        </div>

                        <div class="xl:col-span-5 flex flex-wrap xl:justify-end gap-2">
                            @if(!empty($rawWa))
                                <a href="https://wa.me/{{ $rawWa }}?text={{ urlencode($waMessage) }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   onclick="playPosSound()"
                                   class="min-h-[46px] px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black uppercase tracking-wider shadow-sm transition-all inline-flex items-center gap-2">
                                    <span>📲</span> Kirim Tagihan & Link Bayar ke WA
                                </a>
                            @else
                                <span class="px-4 py-2.5 rounded-xl bg-slate-200 text-slate-700 text-xs font-bold">
                                    No. WhatsApp tidak terdaftar (Gunakan Speaker / Mic)
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Isi Konsol 2 Sisi: Kiri Rincian Jasa, Kanan Mesin Bayar -->
                    <div class="p-6 md:p-7 grid grid-cols-1 xl:grid-cols-12 gap-6">

                        <!-- RINCIAN ITEM & SPK (7 Kolom) -->
                        <div class="xl:col-span-7 space-y-5">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs md:text-sm font-extrabold text-slate-900 uppercase tracking-wider">
                                    {{ $isWash ? 'Rincian Paket Cuci (Harga Pasti)' : 'Rincian Kerusakan, Jasa & Sparepart (SPK)' }}
                                </h3>
                                <span class="text-xs font-bold text-slate-600">{{ $servicesList->count() }} Item</span>
                            </div>

                            <div class="rounded-2xl border border-slate-200 overflow-hidden divide-y divide-slate-200/80">
                                @forelse($servicesList as $srv)
                                    @php
                                        $srvName      = $srv->item_name ?? $srv->nama_layanan ?? $srv->name ?? 'Layanan Bengkel';
                                        $srvPrice     = $srv->agreed_price ?? $srv->pivot->agreed_price ?? 0;
                                        $rawSrvNote   = (string) ($srv->mechanic_note ?? '');
                                        $isFromScan   = str_starts_with($rawSrvNote, '[SPK_SCAN]');
                                        $cleanSrvNote = trim(preg_replace('/^\[(DARURAT|OPSIONAL|SPK_AWAL|DIAGNOSA_AWAL|SPK_SCAN)\]\s*/', '', $rawSrvNote));
                                        $typeTag      = match($srv->item_type ?? 'service') {
                                            'wash'   => ['label' => 'Cuci Pasti', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-300'],
                                            'part'   => ['label' => 'Sparepart', 'class' => 'bg-amber-50 text-amber-800 border-amber-300'],
                                            'repair' => ['label' => 'Jasa SPK', 'class' => 'bg-indigo-50 text-indigo-800 border-indigo-300'],
                                            default  => ['label' => 'Servis', 'class' => 'bg-cyan-50 text-cyan-800 border-cyan-300'],
                                        };
                                    @endphp
                                    <div class="p-4 flex items-center justify-between gap-3 bg-white hover:bg-slate-50 transition-colors">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="text-sm md:text-base font-extrabold text-slate-900">{{ $srvName }}</p>
                                                <span class="px-2.5 py-0.5 rounded border text-xs font-black uppercase {{ $typeTag['class'] }}">
                                                    {{ $typeTag['label'] }}
                                                </span>
                                                @if($isFromScan)
                                                    <span class="px-2.5 py-0.5 rounded bg-cyan-50 text-cyan-800 border border-cyan-300 text-xs font-black uppercase">
                                                        📷 Scan SPK
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-slate-600 font-medium mt-1">
                                                {{ $cleanSrvNote !== '' ? $cleanSrvNote : 'Terverifikasi pada lembar SPK' }}
                                            </p>
                                        </div>
                                        <span class="text-sm md:text-base font-extrabold text-slate-900 font-mono shrink-0">
                                            Rp {{ number_format($srvPrice, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @empty
                                    <div class="p-6 text-center bg-amber-50/80 space-y-3">
                                        <p class="text-sm font-extrabold text-amber-950">Rincian jasa/sparepart SPK belum diinput.</p>
                                        <p class="text-xs md:text-sm text-amber-900">Klik <strong>"📷 Scan Kertas SPK"</strong> untuk memindai tulisan tangan mekanik otomatis atau input manual.</p>
                                        @if(!$isWash)
                                            <button type="button" onclick="openSpkScannerModal('{{ $booking->booking_code }}')"
                                                    class="min-h-[44px] inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-black uppercase tracking-wider cursor-pointer">
                                                <span>📷</span> Scan Foto SPK Mekanik Sekarang
                                            </button>
                                        @endif
                                    </div>
                                @endforelse
                            </div>

                            @if($rejectedParts->isNotEmpty())
                                <div class="p-3.5 rounded-xl bg-slate-100 border border-slate-300 text-xs text-slate-800">
                                    <span class="font-extrabold text-slate-900">Part Ditunda Pelanggan (Dipakai Dulu):</span>
                                    {{ $rejectedParts->pluck('item_name')->join(', ') }} (Rp 0)
                                </div>
                            @endif

                            <!-- Kalkulasi Subtotal / PPN -->
                            <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <label for="subtotalInput" class="text-xs md:text-sm font-bold text-slate-800 block">
                                        {{ $isWash ? 'Subtotal Cuci (Harga Pasti)' : 'Subtotal Jasa & Sparepart (Rp)' }}
                                    </label>
                                    <input type="number"
                                           id="subtotalInput"
                                           value="{{ $calculatedSubtotal }}"
                                           {{ $isWash ? 'readonly' : '' }}
                                           oninput="recalculatePos()"
                                           class="min-h-[44px] w-44 px-3.5 py-2 rounded-xl border text-right font-mono text-base font-extrabold focus:outline-none {{ $isWash ? 'bg-slate-200/70 border-slate-300 text-slate-800 cursor-not-allowed' : 'bg-white border-slate-400 text-slate-900 focus:border-emerald-600' }}">
                                </div>

                                <div class="flex items-center justify-between pt-2.5 border-t border-slate-200">
                                    <label class="flex items-center gap-2.5 cursor-pointer select-none min-h-[36px]">
                                        <input type="checkbox" id="ppnToggle" onchange="recalculatePos()" class="w-5 h-5 accent-emerald-600 rounded">
                                        <span class="text-xs md:text-sm font-bold text-slate-800">Sertakan PPN (11%)</span>
                                    </label>
                                    <span id="taxDisplay" class="font-mono text-sm font-extrabold text-slate-800">Rp 0</span>
                                </div>

                                <div class="flex items-center justify-between pt-3 border-t border-slate-300">
                                    <span class="text-sm md:text-base font-extrabold text-slate-950 uppercase">Grand Total Tagihan</span>
                                    <span id="grandTotalDisplay" class="text-2xl md:text-3xl font-black text-emerald-700 font-mono">
                                        Rp {{ number_format($calculatedSubtotal, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- TERMINAL PEMBAYARAN (5 Kolom) -->
                        <form id="posCheckoutForm" action="{{ route('cashier.update.status') }}" method="POST" onsubmit="return validatePosCheckoutSubmit(event)" class="xl:col-span-5 bg-slate-900 text-white rounded-3xl p-5 md:p-6 flex flex-col justify-between space-y-5 shadow-xl border border-slate-800">
                            @csrf
                            <input type="hidden" name="booking_id" value="{{ $booking->id }}">
                            <input type="hidden" name="status" value="completed">
                            <input type="hidden" name="payment_method" id="paymentMethodInput" value="{{ $isOnlinePending ? ($txRecord->payment_method ?? 'qris_bri') : 'cash' }}">
                            <input type="hidden" name="subtotal_services" id="hiddenSubtotal" value="{{ $calculatedSubtotal }}">
                            <input type="hidden" name="tax_amount" id="hiddenTax" value="0">
                            <input type="hidden" name="total_price" id="hiddenTotal" value="{{ $calculatedSubtotal }}">

                            <div class="space-y-4">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-extrabold text-emerald-300 uppercase tracking-wider">METODE PEMBAYARAN</span>
                                </div>

                                <div class="grid grid-cols-2 gap-2 bg-slate-950 p-1.5 rounded-2xl border border-slate-800">
                                    <button type="button" id="tabCash" onclick="setPaymentMethod('cash')" class="min-h-[44px] py-2.5 rounded-xl bg-emerald-400 text-slate-950 text-xs font-black uppercase tracking-wider transition-all cursor-pointer">
                                        Tunai (Cash)
                                    </button>
                                    <button type="button" id="tabQris" onclick="setPaymentMethod('qris_bri')" class="min-h-[44px] py-2.5 rounded-xl text-slate-200 hover:text-white text-xs font-extrabold uppercase tracking-wider transition-all cursor-pointer">
                                        QRIS BRI / ShopeePay
                                    </button>
                                </div>

                                <!-- SECTION TUNAI -->
                                <div id="cashSection" class="space-y-4">
                                    <div>
                                        <label for="cashReceivedInput" class="block text-xs font-bold text-slate-200 uppercase tracking-wider mb-2">Uang Diterima dari Pelanggan (Rp)</label>
                                        <input type="number" name="amount_received" id="cashReceivedInput" oninput="recalculatePos()" placeholder="0" class="min-h-[52px] w-full px-4 py-3 rounded-2xl bg-slate-950 border border-slate-600 focus:border-emerald-400 focus:outline-none font-mono text-2xl font-black text-white text-right">
                                    </div>

                                    <!-- Smart Denomination Buttons -->
                                    <div id="smartCashDenomGrid" class="grid grid-cols-3 gap-2">
                                        <button type="button" onclick="setExactCash()" class="min-h-[44px] py-2.5 px-2 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-200 border border-emerald-500/40 text-xs font-extrabold cursor-pointer">
                                            Uang Pas (F8)
                                        </button>
                                        <button type="button" onclick="addCashDenom(50000)" class="min-h-[44px] py-2.5 px-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-100 text-xs font-bold font-mono cursor-pointer">
                                            +50rb
                                        </button>
                                        <button type="button" onclick="addCashDenom(100000)" class="min-h-[44px] py-2.5 px-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-100 text-xs font-bold font-mono cursor-pointer">
                                            +100rb
                                        </button>
                                        <button type="button" id="smartRound50Btn" onclick="setSmartRoundCash(50000)" class="min-h-[44px] py-2.5 px-2 rounded-xl bg-cyan-500/15 hover:bg-cyan-500/25 text-cyan-200 border border-cyan-500/40 text-xs font-bold font-mono cursor-pointer">
                                            Bulat 50rb
                                        </button>
                                        <button type="button" id="smartRound100Btn" onclick="setSmartRoundCash(100000)" class="min-h-[44px] py-2.5 px-2 rounded-xl bg-cyan-500/15 hover:bg-cyan-500/25 text-cyan-200 border border-cyan-500/40 text-xs font-bold font-mono cursor-pointer">
                                            Bulat 100rb
                                        </button>
                                        <button type="button" onclick="setCashDirect(0)" class="min-h-[44px] py-2.5 px-2 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 text-rose-300 text-xs font-bold cursor-pointer">
                                            Reset
                                        </button>
                                    </div>

                                    <div id="changeBox" class="p-4 rounded-2xl bg-slate-950 border border-slate-700 flex items-center justify-between">
                                        <span class="text-xs md:text-sm font-bold text-slate-200">Kembalian</span>
                                        <span id="changeAmountDisplay" class="text-xl font-black font-mono text-slate-200">Rp 0</span>
                                    </div>
                                </div>

                                <!-- SECTION QRIS BRI & SHOPEEPAY -->
                                <div id="qrisSection" class="hidden p-4 rounded-2xl bg-slate-950 border border-slate-700 text-center space-y-3">
                                    <div class="w-48 h-48 mx-auto rounded-2xl bg-white p-2.5 flex items-center justify-center overflow-hidden shadow-md">
                                        <img src="{{ $qrisBriImageUrl }}" alt="QRIS BRI Auto Barito Garage" class="w-full h-full object-contain rounded-xl">
                                    </div>

                                    <div>
                                        <p class="text-xs md:text-sm font-extrabold text-white">QRIS BRI • IVAN BAGASKARA</p>
                                        <p class="text-xs text-slate-300 mt-1">Scan langsung di meja kasir atau bayar via tautan ShopeePay di bawah:</p>
                                    </div>

                                    <a href="{{ $shopeePayUrl }}" target="_blank" rel="noopener noreferrer"
                                       class="min-h-[46px] w-full py-3 px-4 rounded-xl bg-orange-500 hover:bg-orange-400 text-white text-xs font-black uppercase tracking-wider flex items-center justify-center gap-2 transition-all">
                                        <span>🟠</span> Buka Link QRIS ShopeePay
                                    </a>
                                </div>
                            </div>

                            <button type="submit" id="submitCheckoutBtn" class="min-h-[52px] w-full py-4 rounded-2xl bg-gradient-to-r from-emerald-400 to-teal-400 hover:from-emerald-300 hover:to-teal-300 text-slate-950 font-black text-xs md:text-sm uppercase tracking-widest shadow-lg shadow-emerald-500/25 transition-all active:scale-95 cursor-pointer">
                                {{ $isOnlinePending ? 'Validasi Mutasi & Cetak Nota ✓' : 'Konfirmasi Lunas & Selesai ✓' }}
                            </button>
                        </form>

                    </div>
                </div>
            @else
                <!-- STANDBY SCREEN SAAT BELUM ADA TIKET DIPILIH -->
                <div class="bg-white rounded-3xl border border-slate-200 shadow-lg min-h-[540px] flex flex-col items-center justify-center p-8 text-center space-y-4">
                    <div class="w-20 h-20 rounded-3xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center shadow-inner">
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    </div>
                    <div>
                        <h3 class="text-lg md:text-xl font-extrabold text-slate-900">Pilih Unit di Radar atau Scan Kertas SPK Mekanik</h3>
                        <p class="text-xs md:text-sm text-slate-600 max-w-md mx-auto mt-2 leading-relaxed">
                            Saat mekanik menyerahkan kunci mobil & kertas SPK ke meja kasir, klik tombol di bawah untuk langsung memindai tulisan tangan mekanik & menghitung total biaya otomatis.
                        </p>
                    </div>
                    <button type="button" onclick="openSpkScannerModal()"
                            class="min-h-[48px] px-6 py-3.5 rounded-2xl bg-gradient-to-r from-cyan-600 to-indigo-600 hover:from-cyan-500 hover:to-indigo-500 text-white text-xs font-black uppercase tracking-widest shadow-lg shadow-cyan-600/20 flex items-center gap-2 cursor-pointer active:scale-95">
                        <span>📷</span> Scan Kertas SPK Mekanik Sekarang
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>

@includeIf('kasir.transaksi.partials.spk-scanner-modal')
@includeIf('kasir.transaksi.partials.pos-guide-modal')

<script>
    let activePayMethod       = @json(isset($isOnlinePending) && $isOnlinePending ? ($txRecord->payment_method ?? 'qris_bri') : 'cash');
    let lastPosRadarSig       = null;
    let isRefreshingPosRadar  = false;
    let spkWebcamStream       = null;
    let spkPreviewZoom        = 1;
    let spkPreviewRot         = 0;
    let scannedSpkRows        = [];
    let sharedPosAudioCtx     = null;
    let ocrLibsLoadPromise    = null;
    let posHudTimer           = null;

    const BATCH_SAVE_URL_TEMPLATE = @json(url('/kasir/transaksi/detail/__KODE__/batch-items'));
    const SCAN_SPK_ENDPOINT       = @json(route('kasir.transaksi.scan_spk'));
    const CSRF_TOKEN_VAL          = @json(csrf_token());

    function showPosHudAlert(message, type = 'info') {
        const banner = document.getElementById('posHudAlertBanner');
        const icon   = document.getElementById('posHudAlertIcon');
        const text   = document.getElementById('posHudAlertText');
        if (!banner || !icon || !text) return;

        text.textContent = message;
        if (type === 'error') {
            banner.className = 'fixed bottom-5 right-5 z-[60] max-w-md bg-rose-950 text-rose-100 border-2 border-rose-400 px-5 py-4 rounded-2xl shadow-2xl flex items-center justify-between gap-3';
            icon.className   = 'w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center font-black shrink-0';
            icon.textContent = '!';
        } else if (type === 'success') {
            banner.className = 'fixed bottom-5 right-5 z-[60] max-w-md bg-emerald-950 text-emerald-100 border-2 border-emerald-400 px-5 py-4 rounded-2xl shadow-2xl flex items-center justify-between gap-3';
            icon.className   = 'w-8 h-8 rounded-xl bg-emerald-400 text-slate-950 flex items-center justify-center font-black shrink-0';
            icon.textContent = '✓';
        } else {
            banner.className = 'fixed bottom-5 right-5 z-[60] max-w-md bg-[#0A0F1C] text-white border-2 border-cyan-400 px-5 py-4 rounded-2xl shadow-2xl flex items-center justify-between gap-3';
            icon.className   = 'w-8 h-8 rounded-xl bg-cyan-400 text-slate-950 flex items-center justify-center font-black shrink-0';
            icon.textContent = 'ℹ';
        }

        clearTimeout(posHudTimer);
        posHudTimer = setTimeout(hidePosHudAlert, 4500);
    }

    function hidePosHudAlert() {
        const banner = document.getElementById('posHudAlertBanner');
        if (banner) {
            banner.classList.add('hidden');
            banner.classList.remove('flex');
        }
    }

    function lockFormSubmitButton(formEl, loadingLabel = 'Memproses...') {
        if (!formEl) return;
        const btn = formEl.querySelector('button[type="submit"]');
        if (btn && !btn.disabled) {
            btn.disabled = true;
            btn.classList.add('opacity-70', 'cursor-not-allowed');
            btn.textContent = loadingLabel;
        }
    }

    // Lazy-load jsQR & Tesseract.js HANYA saat modal scanner SPK dibuka
    function ensureOcrLibrariesLoaded() {
        if (ocrLibsLoadPromise) return ocrLibsLoadPromise;

        const loadScript = (src) => new Promise((resolve) => {
            if (document.querySelector(`script[src="${src}"]`)) {
                resolve(true);
                return;
            }
            const s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.onload = () => resolve(true);
            s.onerror = () => resolve(false);
            document.head.appendChild(s);
        });

        ocrLibsLoadPromise = Promise.all([
            loadScript('https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js'),
            loadScript('https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js'),
        ]);

        return ocrLibsLoadPromise;
    }

    function getSharedPosAudioCtx() {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return null;
        if (!sharedPosAudioCtx) {
            sharedPosAudioCtx = new AudioCtx();
        }
        if (sharedPosAudioCtx.state === 'suspended') {
            sharedPosAudioCtx.resume().catch(() => {});
        }
        return sharedPosAudioCtx;
    }

    function playPosSound() {
        try {
            const ctx = getSharedPosAudioCtx();
            if (!ctx) return;
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(740, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(380, ctx.currentTime + 0.045);
            gain.gain.setValueAtTime(0.07, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.045);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.05);
        } catch (e) {}
    }

    function playLoungeChimeThen(callback) {
        try {
            const ctx = getSharedPosAudioCtx();
            if (!ctx) {
                if (typeof callback === 'function') callback();
                return;
            }
            const notes = [523.25, 659.25, 783.99, 1046.50];
            notes.forEach((freq, i) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, ctx.currentTime + i * 0.16);
                gain.gain.setValueAtTime(0.11, ctx.currentTime + i * 0.16);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + i * 0.16 + 0.45);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(ctx.currentTime + i * 0.16);
                osc.stop(ctx.currentTime + i * 0.16 + 0.46);
            });
            setTimeout(() => { if (typeof callback === 'function') callback(); }, 750);
        } catch (e) {
            if (typeof callback === 'function') callback();
        }
    }

    function announceViaLoungeSpeaker() {
        const el = document.getElementById('micAnnouncementText');
        if (!el) return;
        const text = el.innerText.replace(/^"|"$/g, '').trim();

        playLoungeChimeThen(() => {
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
                const utter = new SpeechSynthesisUtterance(text);
                utter.lang = 'id-ID';
                utter.rate = 0.94;
                utter.pitch = 1.02;
                const voices = window.speechSynthesis.getVoices();
                const idVoice = voices.find(v => v.lang && v.lang.toLowerCase().includes('id'));
                if (idVoice) utter.voice = idVoice;
                window.speechSynthesis.speak(utter);
            } else {
                copyMicScript();
            }
        });
    }

    function copyMicScript() {
        const el = document.getElementById('micAnnouncementText');
        if (!el) return;
        navigator.clipboard?.writeText(el.innerText.replace(/^"|"$/g, ''));
        playPosSound();
        showPosHudAlert('Teks panggilan mic ruang tunggu berhasil disalin ke clipboard.', 'success');
    }

    function formatRupiah(angka) {
        return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
    }

    function getCurrentGrandTotal() {
        const subEl = document.getElementById('subtotalInput');
        if (!subEl) return 0;
        const subtotal = Math.max(0, parseInt(subEl.value, 10) || 0);
        const usePpn = document.getElementById('ppnToggle')?.checked || false;
        const tax = usePpn ? Math.round(subtotal * 0.11) : 0;
        return subtotal + tax;
    }

    function updateSmartDenomLabels(grandTotal) {
        const b50 = document.getElementById('smartRound50Btn');
        const b100 = document.getElementById('smartRound100Btn');
        if (!b50 || !b100) return;
        const r50 = grandTotal > 0 ? Math.ceil(grandTotal / 50000) * 50000 : 50000;
        const r100 = grandTotal > 0 ? Math.ceil(grandTotal / 100000) * 100000 : 100000;
        b50.textContent = (r50 / 1000) + 'rb';
        b100.textContent = (r100 / 1000) + 'rb';
    }

    function setSmartRoundCash(step) {
        playPosSound();
        const gt = getCurrentGrandTotal();
        const val = gt > 0 ? Math.ceil(gt / step) * step : step;
        const cashInput = document.getElementById('cashReceivedInput');
        if (cashInput) cashInput.value = val;
        recalculatePos();
    }

    function recalculatePos() {
        const subEl = document.getElementById('subtotalInput');
        if (!subEl) return;

        const subtotal = Math.max(0, parseInt(subEl.value, 10) || 0);
        const usePpn = document.getElementById('ppnToggle')?.checked || false;
        const tax = usePpn ? Math.round(subtotal * 0.11) : 0;
        const grandTotal = subtotal + tax;

        document.getElementById('taxDisplay').innerText = formatRupiah(tax);
        document.getElementById('grandTotalDisplay').innerText = formatRupiah(grandTotal);

        document.getElementById('hiddenSubtotal').value = subtotal;
        document.getElementById('hiddenTax').value = tax;
        document.getElementById('hiddenTotal').value = grandTotal;

        updateSmartDenomLabels(grandTotal);

        const cashInput = document.getElementById('cashReceivedInput');
        if (!cashInput) return;

        if (activePayMethod === 'cash') {
            const received = parseInt(cashInput.value, 10) || 0;
            const diff = received - grandTotal;
            const changeEl = document.getElementById('changeAmountDisplay');

            if (received === 0) {
                changeEl.innerText = 'Rp 0';
                changeEl.className = 'text-xl font-black font-mono text-slate-300';
            } else if (diff >= 0) {
                changeEl.innerText = formatRupiah(diff);
                changeEl.className = 'text-xl font-black font-mono text-emerald-400';
            } else {
                changeEl.innerText = 'Kurang ' + formatRupiah(Math.abs(diff));
                changeEl.className = 'text-base font-black font-mono text-rose-400';
            }
        } else {
            cashInput.value = grandTotal;
        }
    }

    function validatePosCheckoutSubmit(event) {
        const formEl = document.getElementById('posCheckoutForm');
        const grandTotal = getCurrentGrandTotal();
        if (activePayMethod === 'cash') {
            const received = parseInt(document.getElementById('cashReceivedInput')?.value || '0', 10) || 0;
            if (grandTotal > 0 && received < grandTotal) {
                event.preventDefault();
                playPosSound();
                showPosHudAlert(
                    'Nominal tunai diterima (' + formatRupiah(received) + ') masih kurang dari Grand Total (' + formatRupiah(grandTotal) + '). Tekan "Uang Pas (F8)" atau lengkapi nominal.',
                    'error'
                );
                document.getElementById('cashReceivedInput')?.focus();
                return false;
            }
        }
        playPosSound();
        lockFormSubmitButton(formEl, 'Menyelesaikan Transaksi...');
        return true;
    }

    function setPaymentMethod(method) {
        playPosSound();
        activePayMethod = method;
        const pmInput = document.getElementById('paymentMethodInput');
        if (pmInput) pmInput.value = method;

        const tabCash = document.getElementById('tabCash');
        const tabQris = document.getElementById('tabQris');
        const cashSec = document.getElementById('cashSection');
        const qrisSec = document.getElementById('qrisSection');
        if (!tabCash || !tabQris || !cashSec || !qrisSec) return;

        if (method === 'cash') {
            tabCash.className = 'min-h-[44px] py-2.5 rounded-xl bg-emerald-400 text-slate-950 text-xs font-black uppercase tracking-wider transition-all cursor-pointer';
            tabQris.className = 'min-h-[44px] py-2.5 rounded-xl text-slate-200 hover:text-white text-xs font-extrabold uppercase tracking-wider transition-all cursor-pointer';
            cashSec.classList.remove('hidden');
            qrisSec.classList.add('hidden');
        } else {
            tabQris.className = 'min-h-[44px] py-2.5 rounded-xl bg-emerald-400 text-slate-950 text-xs font-black uppercase tracking-wider transition-all cursor-pointer';
            tabCash.className = 'min-h-[44px] py-2.5 rounded-xl text-slate-200 hover:text-white text-xs font-extrabold uppercase tracking-wider transition-all cursor-pointer';
            qrisSec.classList.remove('hidden');
            cashSec.classList.add('hidden');
            const cashInput = document.getElementById('cashReceivedInput');
            if (cashInput) cashInput.value = getCurrentGrandTotal();
        }
        recalculatePos();
    }

    function setExactCash() {
        playPosSound();
        const cashInput = document.getElementById('cashReceivedInput');
        if (cashInput) cashInput.value = getCurrentGrandTotal();
        recalculatePos();
    }

    function addCashDenom(amount) {
        playPosSound();
        const input = document.getElementById('cashReceivedInput');
        if (!input) return;
        const current = parseInt(input.value, 10) || 0;
        input.value = current + amount;
        recalculatePos();
    }

    function setCashDirect(amount) {
        playPosSound();
        const input = document.getElementById('cashReceivedInput');
        if (input) input.value = amount;
        recalculatePos();
    }

    function filterPosQueue() {
        const q = (document.getElementById('filterReadyUnit')?.value || '').toLowerCase();
        document.querySelectorAll('.pos-queue-card').forEach(card => {
            card.style.display = card.getAttribute('data-search').includes(q) ? 'block' : 'none';
        });
    }

    function openPosTutorial() {
        playPosSound();
        const modal = document.getElementById('posGuideModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closePosTutorial() {
        playPosSound();
        const modal = document.getElementById('posGuideModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    // =========================================================================
    // LOGIKA AI SMART SPK SCANNER & MEJA VERIFIKASI KASIR
    // =========================================================================
    function ensureBookingCodeOptionSelected(code) {
        const sel = document.getElementById('scannerTargetBookingSelect');
        if (!sel || !code) return false;
        const target = String(code).trim();
        for (let opt of sel.options) {
            if (opt.value.toLowerCase() === target.toLowerCase()) {
                sel.value = opt.value;
                onScannerTargetChanged();
                return true;
            }
        }
        const dynamicOpt = document.createElement('option');
        dynamicOpt.value = target;
        dynamicOpt.textContent = `${target} (Terdeteksi Otomatis dari SPK)`;
        dynamicOpt.className = 'bg-slate-900 text-emerald-300';
        sel.appendChild(dynamicOpt);
        sel.value = target;
        onScannerTargetChanged();
        return true;
    }

    function openSpkScannerModal(bookingCode = null) {
        playPosSound();
        ensureOcrLibrariesLoaded();
        const modal = document.getElementById('spkScannerModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');

        if (bookingCode) {
            ensureBookingCodeOptionSelected(bookingCode);
        }
    }

    function closeSpkScannerModal() {
        stopSpkWebcam();
        const modal = document.getElementById('spkScannerModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function onScannerTargetChanged() {
        const sel = document.getElementById('scannerTargetBookingSelect');
        const form = document.getElementById('batchSaveSpkForm');
        if (!sel || !form) return;
        const code = sel.value;
        form.action = code ? BATCH_SAVE_URL_TEMPLATE.replace('__KODE__', encodeURIComponent(code)) : '';
    }

    async function startSpkWebcam() {
        playPosSound();
        try {
            spkWebcamStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 960 } }
            });
            const video = document.getElementById('spkVideoFeed');
            video.srcObject = spkWebcamStream;
            document.getElementById('spkPlaceholderBox').classList.add('hidden');
            document.getElementById('spkPreviewWrapper').classList.add('hidden');
            document.getElementById('spkWebcamWrapper').classList.remove('hidden');
        } catch (err) {
            showPosHudAlert('Kamera tidak tersedia atau izin ditolak browser. Gunakan tombol "Upload Foto SPK".', 'error');
        }
    }

    function stopSpkWebcam() {
        if (spkWebcamStream) {
            spkWebcamStream.getTracks().forEach(t => t.stop());
            spkWebcamStream = null;
        }
        document.getElementById('spkWebcamWrapper')?.classList.add('hidden');
    }

    function captureSpkWebcam() {
        playPosSound();
        const video = document.getElementById('spkVideoFeed');
        if (!video || !video.videoWidth) return;

        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);

        stopSpkWebcam();
        canvas.toBlob((blob) => {
            if (!blob) return;
            const file = new File([blob], 'capture-spk.jpg', { type: 'image/jpeg' });
            processSpkImageFile(file);
        }, 'image/jpeg', 0.92);
    }

    function handleSpkFileUpload(event) {
        const file = event.target.files?.[0];
        if (!file) return;
        stopSpkWebcam();
        processSpkImageFile(file);
    }

    function adjustSpkPreview(zoomDelta, rotDelta) {
        spkPreviewZoom = Math.min(2.6, Math.max(0.6, spkPreviewZoom + zoomDelta));
        spkPreviewRot  = (spkPreviewRot + rotDelta) % 360;
        const img = document.getElementById('spkPreviewImg');
        if (img) {
            img.style.transform = `scale(${spkPreviewZoom}) rotate(${spkPreviewRot}deg)`;
        }
    }

    function resetSpkPreviewTransform() {
        spkPreviewZoom = 1;
        spkPreviewRot  = 0;
        const img = document.getElementById('spkPreviewImg');
        if (img) img.style.transform = 'scale(1) rotate(0deg)';
    }

    async function decodeQrFromImageElement(imgEl) {
        try {
            await ensureOcrLibrariesLoaded();
            if (typeof jsQR !== 'function') return null;
            const canvas = document.createElement('canvas');
            const maxDim = 1000;
            const scale = Math.min(1, maxDim / Math.max(imgEl.naturalWidth || 1, imgEl.naturalHeight || 1));
            canvas.width = Math.round((imgEl.naturalWidth || 600) * scale);
            canvas.height = Math.round((imgEl.naturalHeight || 800) * scale);
            const ctx = canvas.getContext('2d');
            ctx.drawImage(imgEl, 0, 0, canvas.width, canvas.height);
            const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const code = jsQR(imgData.data, imgData.width, imgData.height);
            return code ? code.data.trim() : null;
        } catch (e) {
            return null;
        }
    }

    async function runLocalHybridOcr(imgEl, catalog) {
        await ensureOcrLibrariesLoaded();
        if (typeof Tesseract === 'undefined') return [];
        try {
            const worker = await Tesseract.createWorker('ind+eng');
            const { data: { text } } = await worker.recognize(imgEl);
            await worker.terminate();

            const lines = (text || '').split('\n').map(l => l.trim()).filter(l => l.length >= 4);
            const results = [];

            lines.forEach(line => {
                const lower = line.toLowerCase();
                if (lower.includes('auto barito') || lower.includes('surat perintah') || lower.includes('uraian pekerjaan') || lower.includes('checklist')) {
                    return;
                }

                let bestMatch = null;
                let bestScore = 0;

                (catalog || []).forEach(cat => {
                    let score = 0;
                    (cat.keywords || []).forEach(kw => {
                        if (kw.length >= 3 && lower.includes(kw)) score++;
                    });
                    if (score > bestScore) {
                        bestScore = score;
                        bestMatch = cat;
                    }
                });

                const priceMatch = line.match(/(\d{2,3}[.,]\d{3}|\d{5,7})/);
                const parsedPrice = priceMatch ? parseInt(priceMatch[1].replace(/[^0-9]/g, ''), 10) : 0;

                if (bestMatch && bestScore >= 1) {
                    results.push({
                        item_name: bestMatch.name,
                        item_type: bestMatch.type === 'part' ? 'part' : 'repair',
                        qty: 1,
                        unit_price: parsedPrice > 0 ? parsedPrice : bestMatch.price,
                        confidence: bestScore >= 2 ? 'high' : 'low',
                        mechanic_note: 'Terdeteksi OCR dari: "' + line.substring(0, 60) + '"'
                    });
                } else if (parsedPrice >= 10000) {
                    const cleanTitle = line.replace(/(\d{2,3}[.,]\d{3}|\d{5,7})/g, '').replace(/[^a-zA-Z0-9\s/()-]/g, '').trim();
                    if (cleanTitle.length >= 3) {
                        results.push({
                            item_name: cleanTitle,
                            item_type: /(oli|filter|kampas|busi|aki|belt|ban|minyak)/i.test(cleanTitle) ? 'part' : 'repair',
                            qty: 1,
                            unit_price: parsedPrice,
                            confidence: 'low',
                            mechanic_note: 'Tulisan tangan perlu dicek kasir'
                        });
                    }
                }
            });

            return results;
        } catch (e) {
            return [];
        }
    }

    async function processSpkImageFile(file) {
        const previewImg     = document.getElementById('spkPreviewImg');
        const overlay        = document.getElementById('spkScanningOverlay');
        const qrStatusEl     = document.getElementById('qrDetectStatus');
        const ocrMsgEl       = document.getElementById('ocrStatusMessage');
        const engineBadgeEl  = document.getElementById('scanEngineBadge');

        document.getElementById('spkPlaceholderBox').classList.add('hidden');
        document.getElementById('spkPreviewWrapper').classList.remove('hidden');
        document.getElementById('spkImageTools').classList.remove('hidden');
        resetSpkPreviewTransform();

        overlay.classList.remove('hidden');
        document.getElementById('spkScanProgressTitle').textContent = 'Memindai QR Tiket & Tulisan Mekanik...';
        document.getElementById('spkScanProgressSub').textContent = 'Mengekstrak item jasa, sparepart & mencocokkan tarif standar bengkel';

        const objectUrl = URL.createObjectURL(file);
        previewImg.src = objectUrl;

        await new Promise((resolve) => {
            if (previewImg.complete) resolve();
            else previewImg.onload = resolve;
        });

        const qrCodeValue = await decodeQrFromImageElement(previewImg);
        if (qrCodeValue) {
            qrStatusEl.textContent = '✓ QR Terbaca: ' + qrCodeValue;
            qrStatusEl.className = 'text-xs font-mono font-black text-emerald-400';
            ensureBookingCodeOptionSelected(qrCodeValue);
        } else {
            qrStatusEl.textContent = 'QR tidak terlihat (Gunakan dropdown Unit Target di atas)';
            qrStatusEl.className = 'text-xs font-mono font-bold text-amber-300';
        }

        try {
            const formData = new FormData();
            formData.append('spk_image', file);
            const selCode = document.getElementById('scannerTargetBookingSelect')?.value || '';
            if (selCode) formData.append('booking_code', selCode);

            const res = await fetch(SCAN_SPK_ENDPOINT, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF_TOKEN_VAL,
                    'Accept': 'application/json'
                },
                body: formData
            });

            const data = await res.json();

            if (data.detected_booking_code && !qrCodeValue) {
                ensureBookingCodeOptionSelected(data.detected_booking_code);
                qrStatusEl.textContent = '✓ ID Terbaca AI: ' + data.detected_booking_code;
                qrStatusEl.className = 'text-xs font-mono font-black text-emerald-400';
            }

            let extractedItems = Array.isArray(data.items) ? data.items : [];

            if (data.engine === 'gemini_vision_ai') {
                engineBadgeEl.textContent = '⚡ GEMINI VISION AI';
                engineBadgeEl.classList.remove('hidden');
            } else {
                engineBadgeEl.textContent = '🔍 HYBRID LOCAL OCR';
                engineBadgeEl.classList.remove('hidden');
                document.getElementById('spkScanProgressTitle').textContent = 'Menjalankan OCR Tulisan Tangan Lokal...';
                extractedItems = await runLocalHybridOcr(previewImg, data.catalog || []);
            }

            if (extractedItems.length > 0) {
                extractedItems.forEach(item => addScannedRow(item));
                ocrMsgEl.innerHTML = `<span class="text-emerald-300 font-bold">✓ Berhasil membaca ${extractedItems.length} item dari kertas SPK!</span> Silakan periksa baris bertanda kuning atau klik <strong>"+ Tambah Item Manual"</strong> jika ada tulisan mekanik yang belum terbaca.`;
            } else {
                addScannedRow({ item_name: '', item_type: 'repair', qty: 1, unit_price: 0, confidence: 'manual', mechanic_note: 'Input manual dari SPK' });
                ocrMsgEl.innerHTML = `<span class="text-amber-300 font-bold">⚠️ Tulisan tangan pada foto kurang kontras untuk dibaca otomatis.</span> Silakan lihat foto SPK di atas (gunakan Zoom/Putar) lalu ketik itemnya pada tabel di samping.`;
            }
        } catch (err) {
            addScannedRow({ item_name: '', item_type: 'repair', qty: 1, unit_price: 0, confidence: 'manual', mechanic_note: 'Input manual dari SPK' });
            ocrMsgEl.innerHTML = `<span class="text-amber-300 font-bold">⚠️ Terjadi kendala pembacaan otomatis.</span> Anda tetap bisa mengetik rincian SPK langsung pada tabel di samping.`;
        } finally {
            URL.revokeObjectURL(objectUrl);
            overlay.classList.add('hidden');
            playPosSound();
        }
    }

    function addScannedRow(item) {
        scannedSpkRows.push({
            id: Date.now() + Math.random(),
            item_name: item.item_name || '',
            item_type: item.item_type === 'part' ? 'part' : 'repair',
            qty: Math.max(1, parseInt(item.qty, 10) || 1),
            unit_price: Math.max(0, parseInt(item.unit_price, 10) || 0),
            confidence: item.confidence || 'manual',
            mechanic_note: item.mechanic_note || 'Terverifikasi dari lembar SPK'
        });
        renderScannedRows();
    }

    function removeScannedRow(idx) {
        playPosSound();
        scannedSpkRows.splice(idx, 1);
        renderScannedRows();
    }

    function updateScannedRowField(idx, field, val) {
        if (!scannedSpkRows[idx]) return;
        if (field === 'qty') {
            scannedSpkRows[idx].qty = Math.max(1, parseInt(val, 10) || 1);
        } else if (field === 'unit_price') {
            scannedSpkRows[idx].unit_price = Math.max(0, parseInt(val, 10) || 0);
        } else {
            scannedSpkRows[idx][field] = val;
        }
        updateScannedTotalsOnly();
    }

    function updateScannedTotalsOnly() {
        let totalJasa = 0;
        let totalPart = 0;

        scannedSpkRows.forEach((row, idx) => {
            const sub = row.qty * row.unit_price;
            if (row.item_type === 'part') totalPart += sub;
            else totalJasa += sub;

            const subCell = document.getElementById(`scanRowSub_${idx}`);
            if (subCell) subCell.textContent = formatRupiah(sub);
        });

        document.getElementById('scanTotalRowCount').textContent = scannedSpkRows.length;
        document.getElementById('scanSubtotalJasa').textContent  = formatRupiah(totalJasa);
        document.getElementById('scanSubtotalPart').textContent  = formatRupiah(totalPart);
        document.getElementById('scanGrandTotalDisplay').textContent = formatRupiah(totalJasa + totalPart);
    }

    function renderScannedRows() {
        const tbody = document.getElementById('scannedItemsTbody');
        if (!tbody) return;

        if (scannedSpkRows.length === 0) {
            tbody.innerHTML = `
                <tr id="emptyScanTableRow">
                    <td colspan="7" class="py-12 px-4 text-center text-slate-300 text-xs md:text-sm">
                        Belum ada baris hasil scan. Unggah foto kertas SPK di sebelah kiri atau klik <strong>"+ Tambah Item Manual"</strong>.
                    </td>
                </tr>`;
            updateScannedTotalsOnly();
            return;
        }

        tbody.innerHTML = scannedSpkRows.map((row, idx) => {
            const isLowConf = row.confidence === 'low';
            const badgeHtml = row.confidence === 'high'
                ? `<span class="px-2.5 py-1 rounded bg-emerald-500/20 text-emerald-200 border border-emerald-500/40 text-xs font-black uppercase whitespace-nowrap">✓ Terbaca</span>`
                : (isLowConf
                    ? `<span class="px-2.5 py-1 rounded bg-amber-500/20 text-amber-200 border border-amber-500/40 text-xs font-black uppercase whitespace-nowrap animate-pulse">⚠️ Cek Kasir</span>`
                    : `<span class="px-2.5 py-1 rounded bg-cyan-500/20 text-cyan-200 border border-cyan-500/40 text-xs font-black uppercase whitespace-nowrap">✎ Manual</span>`);

            const rowHighlight = isLowConf ? 'bg-amber-500/5' : 'hover:bg-slate-900/60';
            const sub = row.qty * row.unit_price;

            return `
                <tr class="${rowHighlight} transition-colors">
                    <td class="py-2.5 px-3">${badgeHtml}</td>
                    <td class="py-2.5 px-3">
                        <input type="text" value="${escapeHtmlAttr(row.item_name)}"
                               oninput="updateScannedRowField(${idx}, 'item_name', this.value)"
                               placeholder="Ketik nama jasa / sparepart..."
                               class="min-h-[40px] w-full px-3 py-2 rounded-lg bg-slate-900 border ${isLowConf ? 'border-amber-400' : 'border-slate-600'} focus:border-cyan-400 focus:outline-none text-xs md:text-sm font-bold text-white">
                    </td>
                    <td class="py-2.5 px-2">
                        <select onchange="updateScannedRowField(${idx}, 'item_type', this.value)"
                                class="min-h-[40px] w-full px-2.5 py-2 rounded-lg bg-slate-900 border border-slate-600 text-xs font-bold text-slate-100 focus:outline-none">
                            <option value="repair" ${row.item_type === 'repair' ? 'selected' : ''}>🔧 Jasa</option>
                            <option value="part" ${row.item_type === 'part' ? 'selected' : ''}>📦 Part</option>
                        </select>
                    </td>
                    <td class="py-2.5 px-2">
                        <input type="number" min="1" max="99" value="${row.qty}"
                               oninput="updateScannedRowField(${idx}, 'qty', this.value)"
                               class="min-h-[40px] w-16 px-2 py-2 rounded-lg bg-slate-900 border border-slate-600 text-center font-mono text-xs md:text-sm font-black text-white focus:outline-none">
                    </td>
                    <td class="py-2.5 px-3">
                        <input type="number" min="0" step="1000" value="${row.unit_price}"
                               oninput="updateScannedRowField(${idx}, 'unit_price', this.value)"
                               class="min-h-[40px] w-32 px-3 py-2 rounded-lg bg-slate-900 border border-slate-600 text-right font-mono text-xs md:text-sm font-black text-emerald-300 focus:border-emerald-400 focus:outline-none">
                    </td>
                    <td id="scanRowSub_${idx}" class="py-2.5 px-3 text-right font-mono text-xs md:text-sm font-black text-white whitespace-nowrap">
                        ${formatRupiah(sub)}
                    </td>
                    <td class="py-2.5 px-2 text-center">
                        <button type="button" onclick="removeScannedRow(${idx})" aria-label="Hapus baris" class="w-9 h-9 rounded-lg bg-slate-800 hover:bg-rose-600 text-slate-200 hover:text-white font-bold text-xs cursor-pointer">✕</button>
                    </td>
                </tr>`;
        }).join('');

        updateScannedTotalsOnly();
    }

    function escapeHtmlAttr(str) {
        return String(str || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function prepareBatchSpkSubmit(event) {
        const sel = document.getElementById('scannerTargetBookingSelect');
        const targetCode = sel?.value || '';
        if (!targetCode) {
            event.preventDefault();
            showPosHudAlert('Pilih "Unit Target" di pojok kanan atas modal terlebih dahulu agar tagihan masuk ke kendaraan yang benar.', 'error');
            sel?.focus();
            return false;
        }

        const validRows = scannedSpkRows.filter(r => String(r.item_name || '').trim() !== '');
        if (validRows.length === 0) {
            event.preventDefault();
            showPosHudAlert('Belum ada item pekerjaan atau sparepart yang diisi. Scan kertas SPK atau tambah item manual terlebih dahulu.', 'error');
            return false;
        }

        const form = document.getElementById('batchSaveSpkForm');
        form.action = BATCH_SAVE_URL_TEMPLATE.replace('__KODE__', encodeURIComponent(targetCode));

        const container = document.getElementById('batchHiddenInputsContainer');
        container.innerHTML = validRows.map((r, i) => `
            <input type="hidden" name="items[${i}][item_name]" value="${escapeHtmlAttr(r.item_name)}">
            <input type="hidden" name="items[${i}][item_type]" value="${escapeHtmlAttr(r.item_type)}">
            <input type="hidden" name="items[${i}][qty]" value="${r.qty}">
            <input type="hidden" name="items[${i}][unit_price]" value="${r.unit_price}">
            <input type="hidden" name="items[${i}][mechanic_note]" value="${escapeHtmlAttr(r.mechanic_note)}">
        `).join('');

        playPosSound();
        lockFormSubmitButton(form, 'Menyimpan Rincian SPK...');
        return true;
    }

    async function refreshPosLeftRadarSilently() {
        if (isRefreshingPosRadar || document.hidden) return;
        isRefreshingPosRadar = true;
        try {
            const headers = { 'Accept': 'application/json' };
            if (lastPosRadarSig) {
                headers['If-None-Match'] = `"${lastPosRadarSig}"`;
            }

            const syncRes = await fetch(@json(route('kasir.pembayaran.sync')), { headers });
            if (syncRes.status === 304) return;
            if (!syncRes.ok) return;

            const syncData = await syncRes.json();

            if (lastPosRadarSig === null) {
                lastPosRadarSig = syncData.signature;
                return;
            }

            if (syncData.signature && syncData.signature !== lastPosRadarSig) {
                lastPosRadarSig = syncData.signature;
                playPosSound();

                const toastEl = document.getElementById('posLiveUpdateToast');
                const toastTxt = document.getElementById('posLiveUpdateToastText');
                if (toastEl && toastTxt) {
                    toastTxt.textContent = syncData.pending_verify_count > 0
                        ? `📸 Ada ${syncData.pending_verify_count} bukti pembayaran QRIS menunggu validasi kasir!`
                        : 'Status antrean / persetujuan part pelanggan baru saja diperbarui!';
                    toastEl.classList.remove('hidden');
                    toastEl.classList.add('flex');
                }

                const pageRes = await fetch(window.location.href, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!pageRes.ok) return;
                const html = await pageRes.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');

                const freshLeft = doc.getElementById('posLeftRadarPanel');
                const currentLeft = document.getElementById('posLeftRadarPanel');
                if (freshLeft && currentLeft) {
                    const currentFilter = document.getElementById('filterReadyUnit')?.value || '';
                    currentLeft.innerHTML = freshLeft.innerHTML;
                    const newFilterEl = document.getElementById('filterReadyUnit');
                    if (newFilterEl && currentFilter) {
                        newFilterEl.value = currentFilter;
                        filterPosQueue();
                    }
                }

                // Amankan state input kasir sebelum memperbarui panel kanan
                const activeTag = document.activeElement?.id || '';
                const rejectBox = document.getElementById('rejectProofBox');
                const isRejectBoxOpen = rejectBox && !rejectBox.classList.contains('hidden');
                const isCashierTyping = ['cashReceivedInput', 'subtotalInput', 'rejectReasonInput'].includes(activeTag) || isRejectBoxOpen;

                if (!isCashierTyping) {
                    const savedPpnChecked = document.getElementById('ppnToggle')?.checked || false;
                    const savedCashVal    = document.getElementById('cashReceivedInput')?.value || '';
                    const savedPayMethod  = activePayMethod;

                    const freshRight = doc.getElementById('posRightConsolePanel');
                    const currentRight = document.getElementById('posRightConsolePanel');
                    if (freshRight && currentRight) {
                        currentRight.innerHTML = freshRight.innerHTML;

                        const newPpnEl = document.getElementById('ppnToggle');
                        if (newPpnEl) newPpnEl.checked = savedPpnChecked;

                        const newCashEl = document.getElementById('cashReceivedInput');
                        if (newCashEl && savedCashVal !== '') newCashEl.value = savedCashVal;

                        if (savedPayMethod !== 'cash') {
                            setPaymentMethod(savedPayMethod);
                        } else {
                            recalculatePos();
                        }
                    }
                }
            }
        } catch (e) {
        } finally {
            isRefreshingPosRadar = false;
        }
    }

    // Pintasan keyboard POS (F2 Fokus Cari, F4 Buka Scanner SPK, F8 Uang Pas, Esc Tutup Modal)
    document.addEventListener('keydown', (e) => {
        if (e.key === 'F2') {
            e.preventDefault();
            document.getElementById('posTopSearchInput')?.focus();
        } else if (e.key === 'F4') {
            e.preventDefault();
            openSpkScannerModal(@json(isset($booking) && $booking ? $booking->booking_code : null));
        } else if (e.key === 'F8') {
            e.preventDefault();
            if (activePayMethod === 'cash') setExactCash();
        } else if (e.key === 'Escape') {
            closeSpkScannerModal();
            closePosTutorial();
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        onScannerTargetChanged();
        if (activePayMethod !== 'cash') {
            setPaymentMethod(activePayMethod);
        } else {
            recalculatePos();
        }
        refreshPosLeftRadarSilently();
        setInterval(refreshPosLeftRadarSilently, 4000);
    });
</script>
@endsection
