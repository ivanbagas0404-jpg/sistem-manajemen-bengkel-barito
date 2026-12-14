@extends('layouts.app')
@section('title', 'Konsol Pengerjaan & SPK - ' . $booking->booking_code)

@section('content')
@php
    $isWash    = $booking->isWashOnly();
    $isCombo   = $booking->isCombo();
    $kendaraan = $booking->vehicle ?? $booking->kendaraan;
    $pelanggan = $booking->user;

    $platNomor = strtoupper($kendaraan->plate_number ?? 'NON-PLAT');
    $namaUnit  = $kendaraan->vehicle_name ?? 'Kendaraan Terdaftar';
    $namaCust  = $pelanggan->name ?? 'Pelanggan Walk-In';
    $hpCust    = $pelanggan->phone_number ?? $pelanggan->phone ?? '';

    $rawPhone = preg_replace('/[^0-9]/', '', $hpCust);
    if (str_starts_with($rawPhone, '0')) {
        $rawPhone = '62' . substr($rawPhone, 1);
    } elseif (str_starts_with($rawPhone, '8')) {
        $rawPhone = '62' . $rawPhone;
    }

    $isLocked = (bool) ($booking->transaksi->is_locked ?? false)
        && (strtolower((string) ($booking->transaksi->payment_status ?? '')) === 'paid' || ($booking->transaksi->paid_at ?? null) !== null);

    $items         = $booking->items ?? collect();
    $approvedItems = $booking->approvedItems ?? collect();
    $pendingParts  = $booking->pendingPartItems ?? collect();
    $rejectedParts = $items->where('approval_status', 'rejected');

    $approvedJasaSum = $approvedItems->where('item_type', '!=', 'part')->sum('agreed_price');
    $approvedPartSum = $approvedItems->where('item_type', 'part')->sum('agreed_price');

    $subtotal   = (int) ($booking->subtotal_services ?: $approvedItems->sum('agreed_price'));
    $taxAmount  = (int) ($booking->tax_amount ?? 0);
    $grandTotal = (int) ($booking->total_price ?: ($subtotal + $taxAmount));

    $initialHash = md5($items->map(fn ($i) => $i->id . ':' . $i->approval_status . ':' . $i->agreed_price)->join('|'));
    $syncEndpointUrl = \Illuminate\Support\Facades\Route::has('kasir.transaksi.sync')
        ? route('kasir.transaksi.sync', $booking->booking_code)
        : url('/kasir/transaksi/detail/' . $booking->booking_code . '/sync');

    $presetJasaAwal = [
        ['label' => 'Tune Up & Bersih TB', 'price' => 175000, 'note' => 'Pembersihan throttle body, injector & kalibrasi RPM'],
        ['label' => 'Jasa Ganti Oli & Filter', 'price' => 85000, 'note' => 'Kuras oli mesin & penggantian filter oli'],
        ['label' => 'Servis Rem 4 Roda', 'price' => 150000, 'note' => 'Bongkar, bersihkan & stel rem depan-belakang'],
        ['label' => 'Kuras Air Radiator', 'price' => 95000, 'note' => 'Flushing sistem pendingin & bleeding udara'],
        ['label' => 'Scan OBD2 & Reset ECU', 'price' => 100000, 'note' => 'Diagnosa sensor & reset fault code'],
    ];

    $presetPartSpk = [
        ['label' => 'Oli Mesin Sintetik 4L', 'price' => 360000, 'note' => 'Penggantian sesuai lembar SPK'],
        ['label' => 'Filter Oli Mesin', 'price' => 65000, 'note' => 'Penggantian sesuai lembar SPK'],
        ['label' => 'Kampas Rem Depan (Set)', 'price' => 360000, 'note' => 'Penggantian sesuai lembar SPK'],
        ['label' => 'Busi Iridium (Set 4 Pcs)', 'price' => 340000, 'note' => 'Penggantian sesuai lembar SPK'],
        ['label' => 'Filter Udara Mesin', 'price' => 135000, 'note' => 'Penggantian sesuai lembar SPK'],
    ];

    $presetTemuanTambahan = [
        ['label' => 'Vanbelt / Fanbelt Retak', 'price' => 245000, 'urgency' => 'emergency', 'note' => 'Karet belt retak dalam, berisiko putus mendadak di jalan'],
        ['label' => 'Karet Boot Kaliper Rem Sobek', 'price' => 115000, 'urgency' => 'optional', 'note' => 'Boot karet getas, masih bisa dipakai sementara tapi disarankan ganti sekalian mumpung bongkar'],
        ['label' => 'Aki Drop (CCA Rendah)', 'price' => 890000, 'urgency' => 'emergency', 'note' => 'Daya starter melemah drastis, kendaraan berisiko mogok/tidak bisa distarter'],
        ['label' => 'Filter Kabin AC Kotor', 'price' => 95000, 'urgency' => 'optional', 'note' => 'Debu menumpuk, tidak darurat & masih aman dipakai sementara'],
    ];
@endphp

<style>
    .telemetry-grid {
        background-color: #070B14;
        background-image:
            radial-gradient(circle at 85% 15%, rgba(6, 182, 212, 0.22), transparent 45%),
            radial-gradient(circle at 12% 85%, rgba(16, 185, 129, 0.16), transparent 45%),
            linear-gradient(rgba(255, 255, 255, 0.025) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.025) 1px, transparent 1px);
        background-size: 100% 100%, 100% 100%, 22px 22px, 22px 22px;
    }
    .luxury-accent-bar {
        background: linear-gradient(90deg, #06b6d4 0%, #f59e0b 50%, #10b981 100%);
    }
    .glass-panel {
        background: rgba(255, 255, 255, 0.97);
        backdrop-filter: blur(12px);
    }
    @keyframes pulseGlow {
        0%, 100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.35); }
        50% { box-shadow: 0 0 0 8px rgba(245, 158, 11, 0); }
    }
    .pending-part-glow {
        animation: pulseGlow 2.2s infinite;
    }
</style>

<div class="max-w-[1650px] mx-auto space-y-6 pb-12">

    @if(session('success'))
        <div class="bg-emerald-950 text-emerald-100 border border-emerald-500/40 px-5 py-4 rounded-2xl flex items-center justify-between shadow-lg">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-500 text-slate-950 flex items-center justify-center font-black text-sm">✓</span>
                <div>
                    <p class="text-[11px] font-black uppercase tracking-widest text-emerald-400">TERCATAT & TERSINKRON</p>
                    <p class="text-xs font-bold">{{ session('success') }}</p>
                </div>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white font-bold text-sm cursor-pointer">✕</button>
        </div>
    @endif

    @if(session('info'))
        <div class="bg-amber-950 text-amber-100 border border-amber-500/40 px-5 py-4 rounded-2xl flex items-center justify-between shadow-lg">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-amber-400 text-slate-950 flex items-center justify-center font-black text-sm">i</span>
                <p class="text-xs font-bold">{{ session('info') }}</p>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-amber-300 hover:text-white font-bold text-sm cursor-pointer">✕</button>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-950 text-rose-100 border border-rose-500/40 px-5 py-4 rounded-2xl flex items-center justify-between shadow-lg">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center font-black text-sm">!</span>
                <p class="text-xs font-bold">{{ session('error') }}</p>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-400 hover:text-white font-bold text-sm cursor-pointer">✕</button>
        </div>
    @endif

    @if($isLocked)
        <div class="bg-slate-900 text-amber-200 border-2 border-amber-400/60 px-5 py-4 rounded-2xl flex flex-wrap items-center justify-between gap-3 shadow-lg">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-amber-400 text-slate-950 flex items-center justify-center font-black text-sm">🔒</span>
                <div>
                    <p class="text-xs font-black uppercase tracking-wider text-amber-300">TRANSAKSI LUNAS & DIKUNCI (LOCKED BY SUPERADMIN)</p>
                    <p class="text-xs text-slate-300">Rincian biaya dan tarif tidak dapat diubah. Gunakan tombol cetak nota untuk melihat struk resmi.</p>
                </div>
            </div>
            <a href="{{ route('kasir.struk', $booking->booking_code) }}" class="px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-black uppercase">
                Lihat Struk Lunas →
            </a>
        </div>
    @endif

    <div id="liveCustomerSyncToast" class="hidden bg-cyan-950 text-cyan-100 border-2 border-cyan-400 px-5 py-4 rounded-2xl items-center justify-between gap-3 shadow-2xl">
        <div class="flex items-center gap-3">
            <span class="w-3 h-3 rounded-full bg-cyan-400 animate-ping shrink-0"></span>
            <div>
                <p class="text-[11px] font-black uppercase tracking-widest text-cyan-300">KEPUTUSAN PELANGGAN DITERIMA</p>
                <p id="liveCustomerSyncMsg" class="text-xs font-bold">Pelanggan baru saja merespons konfirmasi sparepart dari HP! Memperbarui rincian tagihan...</p>
            </div>
        </div>
        <button type="button" onclick="window.location.reload()" class="px-4 py-2 rounded-xl bg-cyan-400 hover:bg-cyan-300 text-slate-950 text-xs font-black uppercase cursor-pointer shrink-0">
            Muat Ulang Rincian
        </button>
    </div>

    <div class="telemetry-grid rounded-3xl text-white border border-slate-800 shadow-2xl relative overflow-hidden">
        <div class="h-1 w-full luxury-accent-bar"></div>
        <div class="p-6 md:p-7 flex flex-col xl:flex-row xl:items-center justify-between gap-5 relative z-10">
            <div class="space-y-2.5">
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ url('/kasir/antrean') }}" class="px-3.5 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-slate-200 text-xs font-extrabold uppercase tracking-wider transition-all">
                        ← Monitor Kanban
                    </a>

                    <span class="px-3.5 py-1.5 rounded-xl bg-cyan-500/15 text-cyan-300 border border-cyan-500/30 text-[11px] font-black uppercase tracking-widest flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-cyan-400 animate-ping"></span>
                        LIVE SYNC PELANGGAN AKTIF
                    </span>

                    <button type="button" id="btnAudioToggle" onclick="toggleConsoleSound()" class="px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-[11px] font-extrabold uppercase tracking-wider cursor-pointer transition-all">
                        🔊 Efek Suara: ON
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <h1 class="text-2xl md:text-3xl font-black tracking-tight text-white">
                        KONSOL PENGERJAAN & SPK: <span class="font-mono text-cyan-400">{{ $booking->booking_code }}</span>
                    </h1>
                    <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-widest {{ $booking->status === 'waiting_approval' ? 'bg-amber-500/20 text-amber-300 border border-amber-400/50 animate-pulse' : 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/40' }}">
                        {{ strtoupper(str_replace('_', ' ', $booking->status)) }}
                    </span>
                </div>

                <p class="text-xs text-slate-300 max-w-3xl leading-relaxed">
                    <strong>Alur Pengerjaan:</strong> Scan foto <strong>kertas SPK tulisan tangan mekanik</strong> (atau input manual di Kotak 1) lalu klik <strong>Selesai Pengerjaan</strong>. Jika saat dikerjakan ditemukan komponen lain yang ikut bermasalah, kirimkan konfirmasi <strong>Darurat / Tidak Darurat</strong> di Kotak 2 ke HP pelanggan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                @if(!$isWash && !$isLocked)
                    <button type="button" onclick="openDetailSpkScanner()"
                            class="px-5 py-3 rounded-2xl bg-gradient-to-r from-cyan-500 to-indigo-500 hover:from-cyan-400 hover:to-indigo-400 text-slate-950 text-xs font-black uppercase tracking-wider shadow-lg shadow-cyan-500/25 transition-all flex items-center gap-2 cursor-pointer active:scale-95">
                        <span>📷</span> Scan Kertas SPK Mekanik
                    </button>
                @endif

                @if(!empty($rawPhone))
                    <a href="https://wa.me/{{ $rawPhone }}?text={{ urlencode('Halo ' . $namaCust . ', info pengerjaan kendaraan ' . $platNomor . ' (' . $booking->booking_code . ') sudah kami perbarui di Dashboard Pelanggan Auto Barito Garage. Silakan dicek ya!') }}"
                       target="_blank"
                       class="px-4 py-3 rounded-2xl bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-300 border border-emerald-500/40 text-xs font-extrabold uppercase tracking-wider transition-all flex items-center gap-2">
                        <span>💬</span> Chat WA Pelanggan
                    </a>
                @endif

                <a href="{{ route('kasir.spk', ['kode' => $booking->booking_code]) }}" target="_blank" class="px-5 py-3 rounded-2xl bg-white hover:bg-cyan-50 text-slate-950 text-xs font-black uppercase tracking-wider shadow-lg transition-all flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    Cetak Lembar S.P.K
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <div class="lg:col-span-3 space-y-5">
            <div class="bg-[#0B1120] rounded-3xl p-6 text-white border border-slate-800 shadow-xl space-y-5">
                <div class="flex items-center justify-between">
                    <span class="px-3 py-1 rounded-lg bg-cyan-500/20 text-cyan-300 border border-cyan-500/30 text-[11px] font-black uppercase tracking-widest">
                        TIPE: {{ strtoupper($booking->booking_type ?? 'SERVIS') }}
                    </span>
                    <span class="text-xs font-mono text-slate-300">
                        {{ optional($booking->booking_date)->format('d M Y') }}
                    </span>
                </div>

                <div>
                    <h2 class="text-lg font-black text-white leading-snug">{{ $namaUnit }}</h2>
                    <div class="mt-2.5 inline-block px-4 py-1.5 rounded-xl bg-slate-950 border-2 border-slate-700 font-mono text-base font-black tracking-[0.2em] text-cyan-400 shadow-inner">
                        {{ $platNomor }}
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-800 space-y-3 text-xs">
                    <div>
                        <span class="text-[11px] font-extrabold text-slate-400 uppercase tracking-widest block">Pelanggan</span>
                        <p class="font-extrabold text-white text-sm mt-0.5">{{ $namaCust }}</p>
                        <p class="text-slate-300 font-mono text-xs">{{ $hpCust !== '' ? $hpCust : 'Walk-In / Tanpa No. HP' }}</p>
                    </div>

                    <div>
                        <span class="text-[11px] font-extrabold text-slate-400 uppercase tracking-widest block mb-1.5">Keluhan / Diagnosa Awal</span>
                        <div class="p-3.5 rounded-2xl bg-slate-900/90 border border-slate-800 text-slate-200 italic leading-relaxed">
                            "{{ $booking->complaint ?: 'Tidak ada catatan keluhan khusus saat registrasi.' }}"
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-800 grid grid-cols-3 gap-2 text-center">
                    <div class="p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20">
                        <span class="text-base font-black text-emerald-400 block">{{ $approvedItems->count() }}</span>
                        <span class="text-[11px] font-bold text-slate-300 uppercase">Pasti / ACC</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-amber-500/10 border border-amber-500/20">
                        <span class="text-base font-black text-amber-400 block">{{ $pendingParts->count() }}</span>
                        <span class="text-[11px] font-bold text-slate-300 uppercase">Konfirmasi</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-800 border border-slate-700">
                        <span class="text-base font-black text-slate-200 block">{{ $rejectedParts->count() }}</span>
                        <span class="text-[11px] font-bold text-slate-300 uppercase">Pakai Dulu</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-5">
            <div class="glass-panel rounded-3xl p-6 border border-slate-200/90 shadow-lg space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <span class="text-[11px] font-black text-cyan-700 uppercase tracking-widest block">LIVE SPK & BILLING LEDGER</span>
                        <h3 class="text-base font-black text-slate-900">Rincian Biaya & Sparepart</h3>
                    </div>
                    <span class="px-3 py-1 rounded-xl bg-slate-900 text-white text-xs font-black">
                        {{ $items->count() }} ITEM
                    </span>
                </div>

                <div class="space-y-3">
                    @forelse($items as $item)
                        @php
                            $rawNote      = (string) ($item->mechanic_note ?? '');
                            $isEmergency  = str_starts_with($rawNote, '[DARURAT]');
                            $isOptional   = str_starts_with($rawNote, '[OPSIONAL]');
                            $isSpkAwal    = str_starts_with($rawNote, '[SPK_AWAL]');
                            $isDiagAwal   = str_starts_with($rawNote, '[DIAGNOSA_AWAL]');
                            $isSpkScan    = str_starts_with($rawNote, '[SPK_SCAN]');
                            $isAdditional = $isEmergency || $isOptional;

                            $cleanNote = trim(preg_replace('/^\[(DARURAT|OPSIONAL|SPK_AWAL|DIAGNOSA_AWAL|SPK_SCAN)\]\s*/', '', $rawNote));

                            $isPending  = $item->approval_status === 'pending';
                            $isRejected = $item->approval_status === 'rejected';

                            $cardBorder = match(true) {
                                $isPending  => 'border-amber-400 bg-amber-50/40 pending-part-glow',
                                $isRejected => 'border-slate-300 bg-slate-100/80 opacity-85',
                                default     => 'border-emerald-300/80 bg-white hover:border-cyan-400',
                            };

                            if ($isAdditional) {
                                $typeBadge = $isEmergency
                                    ? ['text' => 'TEMUAN SAAT PENGERJAAN • DARURAT', 'cls' => 'bg-rose-100 text-rose-800 border border-rose-200']
                                    : ['text' => 'TEMUAN SAAT PENGERJAAN • TIDAK DARURAT', 'cls' => 'bg-amber-100 text-amber-800 border border-amber-200'];
                            } elseif ($isSpkScan) {
                                $typeBadge = ['text' => '📷 HASIL SCAN KERTAS SPK', 'cls' => 'bg-cyan-100 text-cyan-800 border border-cyan-200'];
                            } elseif ($isSpkAwal) {
                                $typeBadge = ['text' => 'SPAREPART KERTAS SPK', 'cls' => 'bg-indigo-100 text-indigo-800'];
                            } elseif ($isDiagAwal || ($item->item_type === 'repair')) {
                                $typeBadge = ['text' => 'JASA KERUSAKAN SPK', 'cls' => 'bg-blue-100 text-blue-800'];
                            } elseif ($item->item_type === 'wash') {
                                $typeBadge = ['text' => 'CUCI PASTI', 'cls' => 'bg-emerald-100 text-emerald-800'];
                            } else {
                                $typeBadge = ['text' => 'PAKET SERVIS', 'cls' => 'bg-cyan-100 text-cyan-800'];
                            }
                        @endphp

                        <div class="rounded-2xl p-4 border-2 transition-all space-y-3 {{ $cardBorder }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2.5 py-0.5 rounded-md text-[11px] font-black uppercase tracking-wider {{ $typeBadge['cls'] }}">
                                            {{ $typeBadge['text'] }}
                                        </span>

                                        @if($isPending)
                                            <span class="px-2.5 py-0.5 rounded-md bg-amber-500 text-slate-950 text-[11px] font-black uppercase tracking-wider animate-pulse">
                                                ⏳ MENUNGGU KONFIRMASI PELANGGAN
                                            </span>
                                        @elseif($isRejected)
                                            <span class="px-2.5 py-0.5 rounded-md bg-slate-700 text-white text-[11px] font-black uppercase tracking-wider">
                                                ⏳ DITUNDA PELANGGAN (PAKAI DULU • Rp 0)
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-extrabold uppercase">
                                                {{ $isAdditional ? '✓ OKE, GANTI SEKALIAN' : '✓ SAH MASUK TAGIHAN' }}
                                            </span>
                                        @endif
                                    </div>

                                    <h4 class="text-sm font-black text-slate-900 {{ $isRejected ? 'line-through text-slate-500' : '' }}">
                                        {{ $item->item_name }}
                                    </h4>
                                </div>

                                @if(!$isLocked)
                                    <form action="{{ route('kasir.transaksi.item.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus rincian {{ $item->item_name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" onclick="playTactileClick()" title="Hapus item" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-rose-100 text-slate-500 hover:text-rose-600 flex items-center justify-center text-xs font-bold transition-all cursor-pointer">
                                            ✕
                                        </button>
                                    </form>
                                @endif
                            </div>

                            @if(!$isRejected)
                                @if(!$isLocked)
                                    <form action="{{ route('kasir.transaksi.item.update', $item->id) }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <div class="relative flex-1">
                                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-black text-slate-400">Rp</span>
                                            <input type="number" name="agreed_price" value="{{ (int) $item->agreed_price }}" min="0" step="1000"
                                                   class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-cyan-500 focus:outline-none font-mono text-xs font-black text-slate-900">
                                        </div>
                                        <button type="submit" onclick="playTactileClick()" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-cyan-600 text-white text-[11px] font-black uppercase tracking-wider transition-all cursor-pointer shrink-0">
                                            Update Tarif
                                        </button>
                                    </form>
                                @else
                                    <p class="font-mono text-sm font-black text-slate-900">
                                        Rp {{ number_format((int) $item->agreed_price, 0, ',', '.') }}
                                    </p>
                                @endif
                            @endif

                            @if($isPending && !$isLocked)
                                <div class="pt-2 border-t border-amber-200/80 flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-amber-900">Pelanggan konfirmasi langsung / telepon?</span>
                                    <div class="flex items-center gap-1.5">
                                        <form action="{{ route('kasir.transaksi.item.decide', $item->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="decision" value="approved">
                                            <button type="submit" onclick="playTactileClick()" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-black uppercase cursor-pointer">
                                                ✓ Ganti Sekalian
                                            </button>
                                        </form>
                                        <form action="{{ route('kasir.transaksi.item.decide', $item->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="decision" value="rejected">
                                            <button type="submit" onclick="playTactileClick()" class="px-3 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-800 text-[11px] font-black uppercase cursor-pointer">
                                                ⏳ Pakai Dulu Aja
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endif

                            @if($cleanNote !== '')
                                <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/70 text-xs text-slate-700">
                                    <span class="font-bold text-slate-800">Keterangan:</span> {{ $cleanNote }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="py-12 px-6 text-center rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/70 space-y-2.5">
                            <p class="text-xs font-black text-slate-600 uppercase tracking-wider">Belum Ada Rincian Biaya</p>
                            <p class="text-xs text-slate-500">Scan foto kertas SPK mekanik atau input rincian kertas SPK di Kotak 1.</p>
                            @if(!$isWash && !$isLocked)
                                <button type="button" onclick="openDetailSpkScanner()"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-black uppercase tracking-wider cursor-pointer">
                                    <span>📷</span> Scan Foto Kertas SPK
                                </button>
                            @endif
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="lg:col-span-4 space-y-5">

            @if(!$isWash && !$isLocked)
                <div class="bg-white rounded-3xl p-5 border-2 border-indigo-200 shadow-md space-y-3.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-start gap-2.5">
                            <span class="w-6 h-6 rounded-lg bg-indigo-600 text-white font-black text-xs flex items-center justify-center shrink-0 mt-0.5">1</span>
                            <div>
                                <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">Input Hasil Kertas SPK (Tanpa Konfirmasi)</h3>
                                <p class="text-xs font-semibold text-indigo-700 leading-relaxed mt-0.5">
                                    Scan foto kertas SPK mekanik sekaligus atau ketik satu per satu. Langsung masuk tagihan pasti.
                                </p>
                            </div>
                        </div>
                    </div>

                    <button type="button" onclick="openDetailSpkScanner()"
                            class="w-full py-2.5 px-3 rounded-xl bg-gradient-to-r from-cyan-600 to-indigo-600 hover:from-cyan-500 hover:to-indigo-500 text-white text-xs font-black uppercase tracking-wider shadow-sm flex items-center justify-center gap-2 cursor-pointer active:scale-95">
                        <span>📷</span> Scan Foto Tulisan Tangan SPK Mekanik
                    </button>

                    <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-slate-100 border border-slate-200">
                        <button type="button" id="tabBtnJasaAwal" onclick="switchInitialTab('repair')"
                                class="py-2 px-2.5 rounded-lg bg-indigo-600 text-white text-[11px] font-black uppercase tracking-wider transition-all cursor-pointer">
                            🔧 Jasa Perbaikan
                        </button>
                        <button type="button" id="tabBtnPartSpk" onclick="switchInitialTab('part')"
                                class="py-2 px-2.5 rounded-lg text-slate-700 hover:text-slate-900 text-[11px] font-black uppercase tracking-wider transition-all cursor-pointer">
                            📦 Sparepart SPK
                        </button>
                    </div>

                    <div id="presetGroupJasaAwal" class="flex flex-wrap gap-1.5">
                        @foreach($presetJasaAwal as $pj)
                            <button type="button"
                                    onclick="fillInitialPreset('repair', '{{ addslashes($pj['label']) }}', {{ $pj['price'] }}, '{{ addslashes($pj['note']) }}')"
                                    class="px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-600 text-indigo-800 hover:text-white border border-indigo-200 text-[11px] font-extrabold transition-all cursor-pointer">
                                + {{ $pj['label'] }}
                            </button>
                        @endforeach
                    </div>

                    <div id="presetGroupPartSpk" class="hidden flex-wrap gap-1.5">
                        @foreach($presetPartSpk as $ps)
                            <button type="button"
                                    onclick="fillInitialPreset('part', '{{ addslashes($ps['label']) }}', {{ $ps['price'] }}, '{{ addslashes($ps['note']) }}')"
                                    class="px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-600 text-blue-800 hover:text-white border border-blue-200 text-[11px] font-extrabold transition-all cursor-pointer">
                                + {{ $ps['label'] }}
                            </button>
                        @endforeach
                    </div>

                    @if(isset($semuaLayanan) && $semuaLayanan->isNotEmpty())
                        <div>
                            <select onchange="applyDbServicePreset(this)" class="w-full px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700 focus:outline-none focus:border-indigo-500">
                                <option value="">-- Pilih Cepat dari Katalog Layanan Bengkel --</option>
                                @foreach($semuaLayanan as $lay)
                                    @php
                                        $lName = $lay->nama_layanan ?? $lay->name ?? 'Layanan';
                                        $lPrice = (int) ($lay->harga ?? $lay->price ?? 0);
                                        $lKat = strtolower((string) ($lay->kategori ?? $lay->category ?? 'repair'));
                                        $lType = str_contains($lKat, 'cuci') || str_contains($lKat, 'wash') ? 'wash' : 'repair';
                                    @endphp
                                    <option value="{{ $lType }}|{{ e($lName) }}|{{ $lPrice }}">
                                        {{ $lName }} — Rp {{ number_format($lPrice, 0, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <form action="{{ route('kasir.transaksi.item.store', $booking->booking_code) }}" method="POST" class="space-y-2.5">
                        @csrf
                        <input type="hidden" name="item_source" value="initial">
                        <input type="hidden" id="initialItemType" name="item_type" value="repair">

                        <input type="text" id="inputInitialNama" name="item_name" required placeholder="Nama Jasa / Kerusakan di Kertas SPK"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-bold text-slate-800">

                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-black text-slate-400">Rp</span>
                            <input type="number" id="inputInitialHarga" name="agreed_price" required min="0" step="1000" placeholder="Nominal Harga Sesuai Kertas SPK"
                                   class="w-full pl-9 pr-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-indigo-500 focus:outline-none font-mono text-xs font-black text-slate-900">
                        </div>

                        <input type="text" id="inputInitialNote" name="mechanic_note" placeholder="Catatan mekanik di kertas SPK (opsional)"
                               class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-medium text-slate-600">

                        <button type="submit" id="btnSubmitInitial" onclick="playTactileClick()" class="w-full py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black uppercase tracking-wider shadow-md shadow-indigo-600/20 transition-all cursor-pointer active:scale-95">
                            + Masukkan ke Tagihan Pasti
                        </button>
                    </form>
                </div>

                <div class="bg-amber-50/90 rounded-3xl p-5 border-2 border-amber-300 shadow-md space-y-3.5">
                    <div class="flex items-start gap-2.5">
                        <span class="w-6 h-6 rounded-lg bg-amber-500 text-slate-950 font-black text-xs flex items-center justify-center shrink-0 mt-0.5">2</span>
                        <div>
                            <h3 class="text-xs font-black text-amber-950 uppercase tracking-wider">Temuan Part Lain (Butuh Konfirmasi Pelanggan)</h3>
                            <p class="text-xs font-semibold text-amber-900 leading-relaxed mt-0.5">
                                Khusus jika di tengah pengerjaan ditemukan <strong>masalah/part tambahan</strong> di luar SPK awal yang perlu persetujuan pelanggan.
                            </p>
                        </div>
                    </div>

                    <div class="p-3 rounded-2xl bg-white/95 border border-amber-200 space-y-1.5 text-xs leading-relaxed">
                        <p class="font-bold text-slate-800">
                            <span class="text-rose-600 font-black">🔴 DARURAT:</span> Komponen vital/keselamatan (rem, belt, aki, kebocoran). Berisiko mogok atau merusak part lain jika tidak diganti sekarang.
                        </p>
                        <p class="font-bold text-slate-800">
                            <span class="text-amber-700 font-black">🟡 TIDAK DARURAT:</span> Masih aman dipakai sementara. Pelanggan bisa pilih <em>"Ganti Sekalian"</em> atau <em>"Pakai Dulu Aja"</em>.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        @foreach($presetTemuanTambahan as $pt)
                            <button type="button"
                                    onclick="fillAdditionalPreset('{{ addslashes($pt['label']) }}', {{ $pt['price'] }}, '{{ $pt['urgency'] }}', '{{ addslashes($pt['note']) }}')"
                                    class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-amber-500 text-amber-950 hover:text-slate-950 border border-amber-300 text-[11px] font-extrabold transition-all cursor-pointer">
                                {{ $pt['urgency'] === 'emergency' ? '🔴' : '🟡' }} {{ $pt['label'] }}
                            </button>
                        @endforeach
                    </div>

                    <form action="{{ route('kasir.transaksi.item.store', $booking->booking_code) }}" method="POST" class="space-y-2.5">
                        @csrf
                        <input type="hidden" name="item_source" value="additional">
                        <input type="hidden" name="item_type" value="part">

                        <div class="grid grid-cols-2 gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" id="urgencyEmergency" name="urgency" value="emergency" class="peer sr-only" checked>
                                <div class="p-2.5 rounded-xl bg-white border-2 border-amber-200 peer-checked:border-rose-600 peer-checked:bg-rose-50 text-center transition-all">
                                    <span class="text-[11px] font-black text-rose-700 block">🔴 DARURAT</span>
                                    <span class="text-[11px] font-semibold text-slate-600 block">Bahaya jika dipaksa</span>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" id="urgencyOptional" name="urgency" value="optional" class="peer sr-only">
                                <div class="p-2.5 rounded-xl bg-white border-2 border-amber-200 peer-checked:border-amber-600 peer-checked:bg-amber-100/70 text-center transition-all">
                                    <span class="text-[11px] font-black text-amber-900 block">🟡 TIDAK DARURAT</span>
                                    <span class="text-[11px] font-semibold text-slate-600 block">Masih bisa dipakai dulu</span>
                                </div>
                            </label>
                        </div>

                        <input type="text" id="inputAddNama" name="item_name" required placeholder="Nama Part Tambahan yang Ikut Bermasalah"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-amber-300 focus:border-amber-500 focus:outline-none text-xs font-bold text-slate-900">

                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-black text-amber-600">Rp</span>
                            <input type="number" id="inputAddHarga" name="agreed_price" required min="0" step="1000" placeholder="Harga Part + Pemasangan"
                                   class="w-full pl-9 pr-3.5 py-2.5 rounded-xl bg-white border border-amber-300 focus:border-amber-500 focus:outline-none font-mono text-xs font-black text-slate-900">
                        </div>

                        <input type="text" id="inputAddNote" name="mechanic_note" placeholder="Alasan / kondisi kerusakan part agar pelanggan paham"
                               class="w-full px-3.5 py-2 rounded-xl bg-white border border-amber-300 focus:border-amber-500 focus:outline-none text-xs font-medium text-slate-700">

                        <input type="hidden" name="send_to_customer" value="1">

                        <button type="submit" onclick="playTactileClick()" class="w-full py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black uppercase tracking-wider shadow-md shadow-amber-500/25 transition-all cursor-pointer active:scale-95">
                            Kirim Konfirmasi ke HP Pelanggan →
                        </button>
                    </form>
                </div>
            @endif

            <div class="bg-[#080D19] rounded-3xl p-6 text-white border border-slate-800 shadow-2xl space-y-4">
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between text-slate-300 font-semibold">
                        <span>Jasa & Layanan Disetujui</span>
                        <span class="font-mono font-bold text-cyan-300">Rp {{ number_format($approvedJasaSum, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-300 font-semibold">
                        <span>Sparepart Disetujui</span>
                        <span class="font-mono font-bold text-emerald-300">Rp {{ number_format($approvedPartSum, 0, ',', '.') }}</span>
                    </div>
                    @if($pendingParts->isNotEmpty())
                        <div class="flex justify-between text-amber-400 font-bold text-xs">
                            <span>Menunggu Jawaban Pelanggan ({{ $pendingParts->count() }} part)</span>
                            <span class="font-mono">+ Rp {{ number_format($pendingParts->sum('agreed_price'), 0, ',', '.') }}</span>
                        </div>
                    @endif
                </div>

                <div class="pt-3 border-t border-slate-800 flex items-center justify-between">
                    <span class="text-xs font-black uppercase tracking-wider text-slate-200">Total Tagihan Sah</span>
                    <span class="font-mono text-2xl font-black text-amber-400">
                        Rp {{ number_format($grandTotal, 0, ',', '.') }}
                    </span>
                </div>

                @if(!$isLocked)
                    <form action="{{ route('cashier.update.status') }}" method="POST">
                        @csrf
                        <input type="hidden" name="booking_id" value="{{ $booking->id }}">
                        <input type="hidden" name="status" value="waiting_payment">
                        <input type="hidden" name="redirect_to_pos" value="1">
                        <input type="hidden" name="subtotal_services" value="{{ $subtotal }}">
                        <input type="hidden" name="total_price" value="{{ $grandTotal }}">

                        <button type="submit" onclick="playTactileClick()"
                                class="w-full py-3.5 rounded-2xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black uppercase tracking-widest shadow-lg shadow-emerald-500/20 flex items-center justify-center gap-2 transition-all cursor-pointer active:scale-95">
                            ✓ Selesai Pengerjaan & Siap Bayar →
                        </button>
                    </form>
                @endif

                <a href="{{ url('/kasir/pembayaran?q=' . $booking->booking_code) }}"
                   class="w-full py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-slate-200 border border-slate-700 text-xs font-bold uppercase tracking-wider flex items-center justify-center transition-all">
                    Buka Terminal Pembayaran POS
                </a>
            </div>

        </div>
    </div>
</div>

@include('kasir.transaksi.partials.detail-spk-scanner-modal')
@include('kasir.transaksi.partials.detail-scripts')
@endsection
