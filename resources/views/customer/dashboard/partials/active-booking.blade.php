@php
    $user            = Auth::guard('customer')->user() ?? Auth::user();
    $shopeePayUrl    = 'https://app.u.shopeepay.co.id/u/upgiw35KwtYZDhvAiku4x';
    $qrisBriImageUrl = asset('images/qris-bri.jpeg');

    if (isset($activeBookings)) {
        $daftarAktif = $activeBookings;
    } else {
        $daftarAktif = \App\Models\Booking::with([
                'vehicle', 'layanan', 'items', 'transaksi'
            ])
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'confirmed', 'checked_in', 'processing', 'waiting_approval', 'waiting_payment'])
            ->orderByDesc('created_at')
            ->get();

        foreach ($daftarAktif as $itemBooking) {
            if ($itemBooking->items->isEmpty()) {
                $itemBooking->ensureDefaultItems();
                $itemBooking->load('items');
            }
            $itemBooking->setRelation('kendaraan', $itemBooking->vehicle);
            $itemBooking->setRelation('approvedItems', $itemBooking->items->where('approval_status', 'approved')->values());
            $itemBooking->setRelation('pendingPartItems', $itemBooking->items->where('approval_status', 'pending')->values());
        }
    }
@endphp

@if($errors->any())
    <div role="alert" class="bg-rose-50 border-2 border-rose-300 text-rose-900 px-5 py-4 rounded-2xl mb-4 text-sm font-bold space-y-1">
        @foreach($errors->all() as $err)
            <p>⚠️ {{ $err }}</p>
        @endforeach
    </div>
@endif

@if(isset($unratedBooking) && $unratedBooking)
    @php
        $unratedVeh      = $unratedBooking->vehicle ?? $unratedBooking->kendaraan;
        $unratedPlate    = strtoupper($unratedVeh->plate_number ?? '-');
        $unratedUnit     = $unratedVeh->vehicle_name ?? 'Kendaraan Anda';
        $reviewActionUrl = route('customer.booking.review', ['kode' => $unratedBooking->booking_code]);
        $unratedStrukUrl = route('customer.riwayat.struk', ['kodeBooking' => $unratedBooking->booking_code]);
    @endphp
    <div id="vipReviewCard-{{ $unratedBooking->booking_code }}" class="bg-white rounded-3xl border-2 border-amber-400 shadow-lg overflow-hidden mb-5 transition-all duration-300">
        <div class="h-1.5 w-full bg-gradient-to-r from-amber-400 via-cyan-500 to-emerald-500"></div>
        <div class="p-6 md:p-7 space-y-5">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-lg bg-emerald-600 text-white text-xs font-black uppercase tracking-wider">
                            ✓ Pembayaran Lunas
                        </span>
                        <span class="px-3 py-1 rounded-lg bg-slate-900 text-cyan-300 font-mono text-xs font-black tracking-wider">
                            #{{ $unratedBooking->booking_code }}
                        </span>
                        <span class="px-3 py-1 rounded-lg bg-amber-100 text-amber-900 border border-amber-300 text-xs font-black uppercase tracking-wider">
                            ★ Penilaian Kunjungan Terbaru
                        </span>
                    </div>
                    <h3 class="text-lg md:text-xl font-black text-slate-900">
                        Bagaimana Pengalaman Servis {{ $unratedUnit }} ({{ $unratedPlate }})?
                    </h3>
                    <p class="text-xs md:text-sm text-slate-600">
                        Masukan Anda langsung terbaca oleh tim Kasir & Manajemen Auto Barito Garage dan tersimpan di arsip riwayat Anda.
                    </p>
                </div>
                <a href="{{ $unratedStrukUrl }}"
                   class="min-h-[44px] px-5 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-900 border border-slate-300 text-xs font-black uppercase tracking-wider shrink-0 inline-flex items-center justify-center transition-colors">
                    🧾 Lihat Nota Digital
                </a>
            </div>

            <form action="{{ $reviewActionUrl }}" method="POST" onsubmit="submitDashboardReviewAjax(event, this, 'vipReviewCard-{{ $unratedBooking->booking_code }}')" class="space-y-4">
                @csrf
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <span class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">Pilih Rating Kepuasan (1–5 Bintang)</span>
                        <div class="flex items-center gap-2" id="dashStarGroup">
                            @for($st = 1; $st <= 5; $st++)
                                <label class="cursor-pointer">
                                    <input type="radio" name="rating" value="{{ $st }}" {{ $st === 5 ? 'checked' : '' }} onchange="highlightDashStars({{ $st }})" class="sr-only">
                                    <span data-star="{{ $st }}" class="dash-star-btn w-11 h-11 rounded-xl bg-amber-100 border-2 border-amber-400 text-amber-600 flex items-center justify-center text-2xl font-black transition-all hover:scale-105">
                                        ★
                                    </span>
                                </label>
                            @endfor
                        </div>
                    </div>

                    <div class="flex-1 min-w-[260px]">
                        <span class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">Apresiasi Cepat (Opsional)</span>
                        <div class="flex flex-wrap gap-2">
                            @foreach(['Pengerjaan Cepat', 'Mekanik Ramah & Jelas', 'Harga Transparan', 'Hasil Bersih & Rapi', 'Ruang Tunggu Nyaman'] as $tagOpt)
                                <label class="cursor-pointer">
                                    <input type="checkbox" name="service_tags[]" value="{{ $tagOpt }}" class="peer sr-only">
                                    <span class="inline-flex items-center min-h-[40px] px-3.5 py-2 rounded-xl bg-slate-100 border border-slate-300 peer-checked:bg-slate-900 peer-checked:border-slate-900 peer-checked:text-cyan-300 text-xs font-bold text-slate-800 transition-all">
                                        + {{ $tagOpt }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-3">
                    <input type="text" name="comment" placeholder="Tulis komentar atau saran Anda untuk bengkel & mekanik kami (opsional)..."
                           class="flex-1 min-h-[46px] px-4 py-3 rounded-2xl bg-slate-50 border border-slate-300 focus:border-cyan-600 focus:bg-white focus:outline-none text-sm font-medium text-slate-900 placeholder-slate-400">
                    <button type="submit" class="min-h-[46px] px-6 py-3 rounded-2xl bg-slate-900 hover:bg-emerald-600 text-white text-xs font-black uppercase tracking-widest shadow-md cursor-pointer active:scale-95 shrink-0 transition-colors">
                        Kirim Penilaian ★
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

@if($daftarAktif->isNotEmpty())
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2 px-1">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-cyan-500 animate-ping"></span>
                <h2 class="text-sm md:text-base font-black text-slate-900 uppercase tracking-wider">
                    Monitor Pengerjaan & Pembayaran Aktif ({{ $daftarAktif->count() }} Unit)
                </h2>
            </div>
            <span class="px-3.5 py-1.5 rounded-full bg-cyan-50 text-cyan-800 border border-cyan-300 text-xs font-extrabold uppercase tracking-wider">
                ● Live Sync Konsol Kasir
            </span>
        </div>

        @foreach($daftarAktif as $tiketAktif)
            @php
                $isWash    = $tiketAktif->isWashOnly();
                $isCombo   = $tiketAktif->isCombo();
                $kendaraan = $tiketAktif->vehicle ?? $tiketAktif->kendaraan;
                $platNomor = strtoupper($kendaraan->plate_number ?? '-');
                $namaMobil = $kendaraan->vehicle_name ?? 'Kendaraan Terdaftar';

                $approvedItems = $tiketAktif->approvedItems ?? collect();
                $pendingParts  = $isWash ? collect() : ($tiketAktif->pendingPartItems ?? collect());
                $rejectedParts = ($tiketAktif->items ?? collect())->where('approval_status', 'rejected');

                $jasaSubtotal    = (int) $approvedItems->where('item_type', '!=', 'part')->sum('agreed_price');
                $partSubtotal    = (int) $approvedItems->where('item_type', 'part')->sum('agreed_price');
                $taxPpnAmount    = (int) ($tiketAktif->tax_amount ?? 0);
                $estimasiTotal   = (int) ($tiketAktif->total_price ?: ($approvedItems->sum('agreed_price') + $taxPpnAmount));
                $totalPendingSum = (int) $pendingParts->sum('agreed_price');

                $txAktif               = $tiketAktif->transaksi;
                $txPayStatus           = $txAktif->payment_status ?? 'unpaid';
                $sudahKonfirmasiOnline = $txPayStatus === 'pending_verification';
                $buktiDitolak          = $txPayStatus === 'rejected';
                $proofImageUrl         = !empty($txAktif->payment_proof_path) ? asset('storage/' . $txAktif->payment_proof_path) : null;

                $effectiveStatus = ($isWash && $tiketAktif->status === 'waiting_approval')
                    ? 'processing'
                    : $tiketAktif->status;

                $eticketUrl = $tiketAktif->eticket_url;

                $tglBookingObj = $tiketAktif->booking_date
                    ? \Carbon\Carbon::parse($tiketAktif->booking_date->format('Y-m-d'), 'Asia/Jakarta')
                    : \Carbon\Carbon::now('Asia/Jakarta');
                $jamRaw = !empty($tiketAktif->booking_time)
                    ? substr(trim((string) $tiketAktif->booking_time), 0, 5)
                    : '08:30';
                try {
                    $jadwalMulaiWib = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $tglBookingObj->toDateString() . ' ' . $jamRaw, 'Asia/Jakarta');
                } catch (\Throwable $e) {
                    $jadwalMulaiWib = $tglBookingObj->copy()->setTime(8, 30);
                }

                $durasiMenit   = (int) ($tiketAktif->layanan->estimasi_menit ?? $tiketAktif->layanan->durasi_menit ?? ($isWash ? 30 : 90));
                $jadwalSelesai = $jadwalMulaiWib->copy()->addMinutes(max(15, $durasiMenit));

                $graceDeadline = $jadwalMulaiWib->copy()->addMinutes(\App\Models\Booking::LATE_GRACE_MINUTES);
                $closeDeadline = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $tglBookingObj->toDateString() . ' ' . \App\Models\Booking::WORKSHOP_CLOSE_TIME, 'Asia/Jakarta');
                $batasCheckIn  = $graceDeadline->lt($closeDeadline) ? $graceDeadline : $closeDeadline;

                $calStartUtc = $jadwalMulaiWib->copy()->timezone('UTC')->format('Ymd\THis\Z');
                $calEndUtc   = $jadwalSelesai->copy()->timezone('UTC')->format('Ymd\THis\Z');
                $calTitle    = rawurlencode('Auto Barito Garage (' . $platNomor . ') - ' . ($tiketAktif->booking_type ?? 'Layanan'));
                $calDetails  = rawurlencode('Kode Tiket: ' . $tiketAktif->booking_code . ' | Kendaraan: ' . $namaMobil . ' (' . $platNomor . ') | Batas check-in: ' . $batasCheckIn->format('H:i') . ' WIB');
                $calLocation = rawurlencode('Auto Barito Garage');
                $gcalUrl     = "https://calendar.google.com/calendar/render?action=TEMPLATE&text={$calTitle}&dates={$calStartUtc}/{$calEndUtc}&details={$calDetails}&location={$calLocation}";

                $statusConfig = match($effectiveStatus) {
                    'checked_in' => [
                        'badge' => 'SUDAH CHECK-IN • ANTREAN PIT',
                        'color' => 'bg-sky-500/20 text-sky-200 border-sky-400/50',
                        'desc'  => 'Unit sudah tervalidasi kasir dan menunggu giliran masuk pit mekanik.',
                        'step'  => 1,
                    ],
                    'processing' => [
                        'badge' => 'SEDANG DIKERJAKAN MEKANIK',
                        'color' => 'bg-cyan-500/20 text-cyan-200 border-cyan-400/50',
                        'desc'  => $isWash
                            ? 'Kendaraan Anda sedang dalam proses pencucian oleh tim Auto Barito Garage.'
                            : 'Mekanik sedang mengerjakan kendaraan Anda. Jika ada temuan komponen lain yang ikut bermasalah, konfirmasi akan muncul di sini.',
                        'step'  => 2,
                    ],
                    'waiting_approval' => [
                        'badge' => $pendingParts->isNotEmpty() ? 'KONFIRMASI TEMUAN PART TAMBAHAN' : 'PENGECEKAN ESTIMASI PART',
                        'color' => 'bg-amber-500/25 text-amber-200 border-amber-400/60 animate-pulse',
                        'desc'  => $pendingParts->isNotEmpty()
                            ? 'Saat pengerjaan ditemukan masalah/part tambahan di luar SPK awal. Silakan cek keterangan Darurat / Tidak Darurat di bawah dan pilih keputusan Anda.'
                            : 'Mekanik sedang menyiapkan rincian estimasi sparepart untuk konfirmasi Anda.',
                        'step'  => 2,
                    ],
                    'waiting_payment' => [
                        'badge' => 'SELESAI • SIAP PEMBAYARAN',
                        'color' => 'bg-emerald-500/25 text-emerald-200 border-emerald-400/60',
                        'desc'  => 'Pengerjaan selesai! Anda dapat membayar langsung di meja Kasir POS (Offline) atau membayar Online via QRIS BRI / ShopeePay dengan melampirkan bukti transfer.',
                        'step'  => 3,
                    ],
                    default => [
                        'badge' => 'MENUNGGU CHECK-IN DI KASIR',
                        'color' => 'bg-slate-700 text-slate-100 border-slate-500',
                        'desc'  => 'Tunjukkan QR E-Ticket ini ke petugas kasir saat tiba di Auto Barito Garage.',
                        'step'  => 0,
                    ],
                };
            @endphp

            <div class="bg-white rounded-3xl border {{ $pendingParts->isNotEmpty() ? 'border-amber-400 shadow-[0_10px_35px_rgba(245,158,11,0.14)]' : ($effectiveStatus === 'waiting_payment' ? 'border-emerald-400 shadow-[0_10px_35px_rgba(16,185,129,0.14)]' : 'border-slate-200 shadow-md') }} overflow-hidden">

                <div class="bg-gradient-to-r from-[#0A0F1C] via-[#111827] to-[#0F172A] p-6 md:p-7 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-2.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3.5 py-1.5 rounded-full border text-xs font-black uppercase tracking-wider {{ $statusConfig['color'] }}">
                                {{ $statusConfig['badge'] }}
                            </span>

                            @if($isWash)
                                <span class="px-3 py-1 rounded-full bg-emerald-500/15 text-emerald-200 border border-emerald-500/40 text-xs font-extrabold uppercase">
                                    CUCI • HARGA PASTI
                                </span>
                            @elseif($isCombo)
                                <span class="px-3 py-1 rounded-full bg-indigo-500/15 text-indigo-200 border border-indigo-500/40 text-xs font-extrabold uppercase">
                                    KOMBO • CUCI + SERVIS
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full bg-amber-500/15 text-amber-200 border border-amber-500/40 text-xs font-extrabold uppercase">
                                    SERVIS BENGKEL
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <span class="px-3.5 py-1.5 rounded-xl bg-white text-slate-950 font-mono text-base font-black tracking-widest">
                                {{ $platNomor }}
                            </span>
                            <div>
                                <h3 class="text-lg md:text-xl font-extrabold text-white">{{ $namaMobil }}</h3>
                                <p class="text-xs md:text-sm text-slate-300">
                                    Kode Tiket: <span class="font-mono font-bold text-cyan-300">{{ $tiketAktif->booking_code }}</span>
                                    • Jadwal: <strong class="text-white">{{ $jadwalMulaiWib->format('d M Y • H:i') }} WIB</strong>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row lg:flex-col items-stretch sm:items-center lg:items-end gap-3 shrink-0">
                        <div class="bg-slate-900/95 border border-slate-700 rounded-2xl px-5 py-3.5 text-left lg:text-right">
                            <span class="text-xs font-extrabold text-slate-300 uppercase tracking-wider block">
                                {{ $effectiveStatus === 'waiting_payment' ? 'Total Tagihan Akhir' : ($isWash ? 'Tarif Pasti Cuci' : 'Total Biaya Sementara') }}
                            </span>
                            @if(!$isWash && $estimasiTotal === 0)
                                <span class="text-base font-black text-amber-300 block mt-0.5">Sedang Dikerjakan</span>
                                <span class="text-xs text-slate-300">Rincian SPK diinput setelah pengecekan</span>
                            @else
                                <span class="text-2xl font-black font-mono text-emerald-300 block mt-0.5">
                                    Rp {{ number_format($estimasiTotal, 0, ',', '.') }}
                                </span>
                                <span class="text-xs text-slate-300">
                                    @if($isWash)
                                        Harga tetap sesuai paket
                                    @else
                                        Jasa Rp {{ number_format($jasaSubtotal, 0, ',', '.') }} • Part Rp {{ number_format($partSubtotal, 0, ',', '.') }}@if($taxPpnAmount > 0) • PPN Rp {{ number_format($taxPpnAmount, 0, ',', '.') }}@endif
                                    @endif
                                </span>
                            @endif
                        </div>

                        <a href="{{ $eticketUrl }}"
                           class="min-h-[46px] px-5 py-3 rounded-xl bg-cyan-400 hover:bg-cyan-300 text-slate-950 text-xs font-black uppercase tracking-wider inline-flex items-center justify-center gap-2 shadow-lg shadow-cyan-500/20 transition-all active:scale-95">
                            <span>🎟️ Buka / Download E-Ticket</span>
                        </a>
                    </div>
                </div>

                <div class="p-6 md:p-7 space-y-5">
                    @if($effectiveStatus === 'pending' || $effectiveStatus === 'confirmed')
                        <div class="bg-slate-50 border border-cyan-200 rounded-2xl p-4 md:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded bg-cyan-100 text-cyan-900 font-mono text-xs font-black uppercase">
                                        Pengingat Jadwal
                                    </span>
                                    <span class="booking-countdown font-mono text-xs md:text-sm font-extrabold text-amber-700"
                                          data-target-iso="{{ $jadwalMulaiWib->toIso8601String() }}">
                                        Jadwal {{ $jadwalMulaiWib->format('d M Y • H:i') }} WIB
                                    </span>
                                </div>
                                <p class="text-xs md:text-sm text-slate-700 leading-relaxed">
                                    Batas check-in maksimal: <strong class="text-rose-700">{{ $batasCheckIn->format('H:i') }} WIB</strong> (atau sebelum bengkel tutup <strong class="text-slate-900">{{ \App\Models\Booking::WORKSHOP_CLOSE_TIME }} WIB</strong>). Jika terlewat, tiket hangus otomatis & kuota dilepas.
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                                <a href="{{ $gcalUrl }}" target="_blank" rel="noopener noreferrer"
                                   class="min-h-[44px] px-4 py-2.5 rounded-xl bg-white hover:bg-slate-100 text-slate-900 border border-slate-300 text-xs font-extrabold inline-flex items-center justify-center transition-all">
                                    📅 Google Calendar
                                </a>
                                <button type="button"
                                        onclick='downloadBookingIcs(@json($tiketAktif->booking_code), @json($platNomor), @json($namaMobil), @json($tiketAktif->booking_type ?? "Layanan"), @json($jadwalMulaiWib->copy()->utc()->format("Ymd\THis\Z")), @json($jadwalSelesai->copy()->utc()->format("Ymd\THis\Z")))'
                                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-emerald-700 text-white text-xs font-extrabold inline-flex items-center justify-center transition-all cursor-pointer">
                                    ⏰ File Alarm (.ics)
                                </button>
                            </div>
                        </div>
                    @endif

                    <div role="region" aria-label="Tahapan Pengerjaan Kendaraan" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-center text-xs font-extrabold uppercase tracking-wider">
                        <div class="py-3 px-2 rounded-xl {{ $statusConfig['step'] >= 0 ? 'bg-emerald-50 text-emerald-800 border border-emerald-300' : 'bg-slate-100 text-slate-500' }}">
                            1. Booking
                        </div>
                        <div class="py-3 px-2 rounded-xl {{ $statusConfig['step'] >= 1 ? 'bg-emerald-50 text-emerald-800 border border-emerald-300' : 'bg-slate-100 text-slate-500' }}">
                            2. Check-In
                        </div>
                        <div class="py-3 px-2 rounded-xl {{ $statusConfig['step'] >= 2 ? 'bg-cyan-50 text-cyan-900 border border-cyan-300' : 'bg-slate-100 text-slate-500' }}">
                            3. Pengerjaan
                        </div>
                        <div class="py-3 px-2 rounded-xl {{ $statusConfig['step'] >= 3 ? 'bg-emerald-600 text-white font-black' : 'bg-slate-100 text-slate-500' }}">
                            4. Pembayaran
                        </div>
                    </div>

                    <p class="text-xs md:text-sm text-slate-700 leading-relaxed bg-slate-50 border border-slate-200 px-4 py-3.5 rounded-2xl">
                        {{ $statusConfig['desc'] }}
                    </p>

                    @if($pendingParts->isNotEmpty())
                        <div class="bg-amber-50 border-2 border-amber-400 rounded-2xl p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-3 h-3 rounded-full bg-amber-500 animate-ping"></span>
                                    <h4 class="text-xs md:text-sm font-black text-amber-950 uppercase tracking-wider">
                                        Konfirmasi Mekanik: Ditemukan Part Lain Bermasalah ({{ $pendingParts->count() }} Item)
                                    </h4>
                                </div>

                                @if($pendingParts->count() > 1)
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <span class="text-xs text-slate-800">
                                            Total {{ $pendingParts->count() }} item: <strong class="font-mono text-emerald-800">+ Rp {{ number_format($totalPendingSum, 0, ',', '.') }}</strong>
                                        </span>
                                        <button type="button"
                                                onclick="submitCustomerPartDecision('{{ route('customer.booking.part_decision', $tiketAktif->booking_code) }}', 'all', 'approve', this)"
                                                class="min-h-[44px] px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black uppercase tracking-wider shadow transition-all cursor-pointer active:scale-95">
                                            ✓ Setujui Semua ({{ $pendingParts->count() }})
                                        </button>
                                    </div>
                                @endif
                            </div>

                            <div class="p-4 rounded-xl bg-white border border-amber-300 text-xs md:text-sm text-slate-700 space-y-1.5 leading-relaxed">
                                <p><strong class="text-rose-700">🔴 DARURAT:</strong> Komponen penting untuk keselamatan/fungsi mesin; sangat disarankan langsung diganti agar tidak mogok atau merembet ke komponen lain.</p>
                                <p><strong class="text-amber-800">🟡 TIDAK DARURAT:</strong> Masih aman dipakai sementara. Anda bisa memilih <strong>"Oke, Ganti Sekalian"</strong> mumpung sedang dibongkar, atau <strong>"Pakai Dulu Aja"</strong>.</p>
                            </div>

                            <div class="space-y-3">
                                @foreach($pendingParts as $part)
                                    @php
                                        $rawPartNote   = (string) ($part->mechanic_note ?? '');
                                        $isPartUrgent  = str_starts_with($rawPartNote, '[DARURAT]');
                                        $cleanPartNote = trim(preg_replace('/^\[(DARURAT|OPSIONAL|SPK_AWAL|DIAGNOSA_AWAL|SPK_SCAN)\]\s*/', '', $rawPartNote));
                                        $simulasiTotal = $estimasiTotal + (int) $part->agreed_price;
                                    @endphp
                                    <div class="bg-white border {{ $isPartUrgent ? 'border-rose-400' : 'border-amber-300' }} rounded-2xl p-4 md:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shadow-xs">
                                        <div class="space-y-2">
                                            <div class="flex flex-wrap items-center gap-2">
                                                @if($isPartUrgent)
                                                    <span class="px-3 py-1 rounded-md bg-rose-600 text-white text-xs font-black uppercase tracking-wider">
                                                        🔴 DARURAT • WAJIB / BERISIKO JIKA DIPAKSA JALAN
                                                    </span>
                                                @else
                                                    <span class="px-3 py-1 rounded-md bg-amber-400 text-slate-950 text-xs font-black uppercase tracking-wider">
                                                        🟡 TIDAK DARURAT • MASIH BISA DIPAKAI DULU
                                                    </span>
                                                @endif
                                            </div>

                                            <p class="text-base md:text-lg font-black text-slate-900">{{ $part->item_name }}</p>

                                            @if($cleanPartNote !== '')
                                                <p class="text-xs md:text-sm text-slate-700 italic">
                                                    Info Mekanik: "{{ $cleanPartNote }}"
                                                </p>
                                            @endif

                                            <div class="flex flex-wrap items-center gap-3 pt-1">
                                                <span class="text-base font-black font-mono text-amber-800">
                                                    + Rp {{ number_format($part->agreed_price, 0, ',', '.') }}
                                                </span>
                                                <span class="text-xs text-slate-600">
                                                    (Estimasi total jika diganti sekalian: <strong class="text-emerald-700 font-mono">Rp {{ number_format($simulasiTotal, 0, ',', '.') }}</strong>)
                                                </span>
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-3 shrink-0">
                                            <button type="button"
                                                    onclick="submitCustomerPartDecision('{{ route('customer.booking.part_decision', $tiketAktif->booking_code) }}', {{ $part->id }}, 'approve', this)"
                                                    class="min-h-[46px] px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black uppercase tracking-wider shadow transition-all cursor-pointer active:scale-95">
                                                ✓ Oke, Ganti Sekalian
                                            </button>

                                            <button type="button"
                                                    onclick="submitCustomerPartDecision('{{ route('customer.booking.part_decision', $tiketAktif->booking_code) }}', {{ $part->id }}, 'reject', this)"
                                                    class="min-h-[46px] px-5 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-900 border border-slate-300 text-xs font-extrabold uppercase tracking-wider transition-all cursor-pointer active:scale-95">
                                                ⏳ Pakai Dulu Aja (Rp 0)
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($effectiveStatus === 'waiting_payment')
                        <div class="bg-emerald-50 border-2 border-emerald-400 rounded-2xl p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <span class="px-3 py-1 rounded bg-emerald-600 text-white text-xs font-black uppercase tracking-wider">
                                        Pembayaran Tagihan • Offline atau Online
                                    </span>
                                    <div class="flex flex-wrap items-center gap-3 mt-2">
                                        <h4 class="text-base md:text-lg font-black text-slate-900">
                                            Total Tagihan: <span class="font-mono text-emerald-700">Rp {{ number_format($estimasiTotal, 0, ',', '.') }}</span>
                                        </h4>
                                        <button type="button"
                                                onclick="copyCustomerBillAmount({{ $estimasiTotal }}, this)"
                                                class="min-h-[40px] px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-900 border border-slate-300 text-xs font-black uppercase tracking-wider transition-all cursor-pointer">
                                            ⧉ Salin Nominal
                                        </button>
                                    </div>
                                </div>

                                @if($sudahKonfirmasiOnline)
                                    <span class="px-3.5 py-2 rounded-xl bg-cyan-600 text-white text-xs font-black uppercase tracking-wider animate-pulse">
                                        ⏳ Bukti Terkirim • Menunggu Kasir Cek Mutasi
                                    </span>
                                @endif
                            </div>

                            @if($buktiDitolak)
                                <div role="alert" class="p-4 rounded-xl bg-rose-50 border border-rose-400 text-xs md:text-sm text-rose-900 space-y-1">
                                    <p class="font-black uppercase text-rose-700">❌ Bukti Pembayaran Sebelumnya Ditolak Kasir</p>
                                    <p>Alasan: <strong>{{ $txAktif->rejection_reason ?? 'Mutasi belum masuk / bukti tidak terbaca' }}</strong>. Silakan unggah ulang bukti transfer yang valid di bawah ini.</p>
                                </div>
                            @endif

                            @if($sudahKonfirmasiOnline)
                                <div class="p-4 md:p-5 rounded-2xl bg-white border border-cyan-300 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="space-y-1.5">
                                        <p class="text-xs md:text-sm font-black text-cyan-800 uppercase">
                                            Bukti Transfer {{ ($txAktif->payment_method ?? '') === 'shopeepay' ? 'ShopeePay' : 'QRIS BRI' }} Sedang Diverifikasi
                                        </p>
                                        <p class="text-xs md:text-sm text-slate-700">
                                            Nama Pengirim: <strong class="text-slate-900">{{ $txAktif->sender_name ?? $user->name }}</strong>
                                        </p>
                                        <p class="text-xs text-slate-600 leading-relaxed">
                                            Kasir sedang mencocokkan bukti Anda dengan mutasi rekening masuk. Halaman ini akan otomatis diperbarui setelah lunas.
                                        </p>
                                    </div>
                                    @if($proofImageUrl)
                                        <a href="{{ $proofImageUrl }}" target="_blank" class="shrink-0 group relative w-28 h-28 rounded-xl overflow-hidden border-2 border-cyan-400">
                                            <img src="{{ $proofImageUrl }}" alt="Bukti Transfer" class="w-full h-full object-cover">
                                            <span class="absolute inset-x-0 bottom-0 bg-slate-900/85 text-xs text-center py-1 text-cyan-200 font-bold">Lihat Bukti</span>
                                        </a>
                                    @endif
                                </div>
                            @else
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start bg-white p-4 md:p-5 rounded-2xl border border-emerald-200">
                                    <div class="flex flex-col items-center text-center space-y-2.5">
                                        <div class="w-48 h-48 rounded-2xl bg-slate-50 border border-slate-200 p-2.5 flex items-center justify-center overflow-hidden shadow-sm">
                                            <img src="{{ $qrisBriImageUrl }}" alt="QRIS BRI Auto Barito Garage" class="w-full h-full object-contain rounded-xl">
                                        </div>
                                        <span class="text-xs font-black text-emerald-800 uppercase">Scan QRIS BRI • IVAN BAGASKARA</span>
                                        <div class="flex items-center gap-4">
                                            <a href="{{ $qrisBriImageUrl }}" target="_blank" class="min-h-[38px] inline-flex items-center text-xs font-bold text-cyan-700 hover:underline">
                                                🔍 Perbesar
                                            </a>
                                            <span class="text-slate-400">•</span>
                                            <a href="{{ $qrisBriImageUrl }}" download="QRIS-Auto-Barito-Garage.jpeg" class="min-h-[38px] inline-flex items-center text-xs font-bold text-emerald-700 hover:underline">
                                                ⬇️ Simpan QRIS
                                            </a>
                                        </div>
                                    </div>

                                    <div class="space-y-3">
                                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
                                            <p class="text-xs md:text-sm font-extrabold text-slate-900">1. Lakukan Pembayaran via QRIS BRI / ShopeePay:</p>
                                            <a href="{{ $shopeePayUrl }}" target="_blank" rel="noopener noreferrer"
                                               class="min-h-[46px] w-full py-3 px-4 rounded-xl bg-orange-600 hover:bg-orange-500 text-white text-xs font-black uppercase tracking-wider flex items-center justify-center gap-2 shadow-sm transition-all">
                                                <span>🟠</span> Buka Link Pembayaran ShopeePay
                                            </a>
                                        </div>

                                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                                            <p class="text-xs md:text-sm font-bold text-slate-800">2. Sudah transfer? Kirim bukti struk agar kasir memvalidasi:</p>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                <button type="button" onclick="openProofUploadDrawer({{ $tiketAktif->id }}, 'qris_bri')"
                                                        class="min-h-[46px] py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black uppercase cursor-pointer">
                                                    📸 Bukti QRIS BRI
                                                </button>
                                                <button type="button" onclick="openProofUploadDrawer({{ $tiketAktif->id }}, 'shopeepay')"
                                                        class="min-h-[46px] py-2.5 px-3 rounded-xl bg-orange-600 hover:bg-orange-500 text-white text-xs font-black uppercase cursor-pointer">
                                                    📸 Bukti ShopeePay
                                                </button>
                                            </div>

                                            <form id="proofUploadForm-{{ $tiketAktif->id }}"
                                                  action="{{ route('customer.booking.confirm_online_payment', $tiketAktif->booking_code) }}"
                                                  method="POST"
                                                  enctype="multipart/form-data"
                                                  class="hidden pt-3 mt-2 border-t border-slate-200 space-y-3">
                                                @csrf
                                                <input type="hidden" name="channel" id="proofChannelInput-{{ $tiketAktif->id }}" value="qris_bri">

                                                <div class="flex items-center justify-between">
                                                    <span id="proofChannelLabel-{{ $tiketAktif->id }}" class="text-xs font-black uppercase text-cyan-800">
                                                        UPLOAD BUKTI QRIS BRI
                                                    </span>
                                                    <button type="button" onclick="closeProofUploadDrawer({{ $tiketAktif->id }})" class="min-h-[36px] px-2.5 text-xs text-slate-600 hover:text-slate-900 font-bold cursor-pointer">
                                                        Tutup ✕
                                                    </button>
                                                </div>

                                                <div>
                                                    <label class="block text-xs font-bold text-slate-800 mb-1.5">Nama Pengirim di Rekening / E-Wallet</label>
                                                    <input type="text" name="sender_name" required value="{{ $user->name }}"
                                                           class="min-h-[44px] w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 focus:border-emerald-600 focus:outline-none text-sm font-bold text-slate-900">
                                                </div>

                                                <div>
                                                    <label class="block text-xs font-bold text-slate-800 mb-1.5">Foto / Screenshot Bukti Transfer (Wajib, Maks 4MB)</label>
                                                    <input type="file" name="payment_proof" accept="image/*" required
                                                           onchange="previewCustomerPaymentProof(this, {{ $tiketAktif->id }})"
                                                           class="w-full text-xs text-slate-700 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-slate-900 file:text-white hover:file:bg-cyan-700 cursor-pointer">
                                                    <div id="proofPreviewWrap-{{ $tiketAktif->id }}" class="hidden mt-2.5 p-2.5 rounded-xl bg-white border border-slate-200 flex items-center gap-3">
                                                        <img id="proofPreviewImg-{{ $tiketAktif->id }}" src="" alt="Preview Bukti" class="w-14 h-14 rounded-lg object-cover border border-cyan-500 shrink-0">
                                                        <div class="min-w-0">
                                                            <p id="proofPreviewName-{{ $tiketAktif->id }}" class="text-xs font-bold text-slate-900 truncate"></p>
                                                            <p class="text-xs text-emerald-700 font-semibold">✓ Siap dikirim ke Kasir</p>
                                                        </div>
                                                    </div>
                                                </div>

                                                <button type="submit" class="min-h-[46px] w-full py-3 rounded-xl bg-slate-900 hover:bg-emerald-600 text-white text-xs font-black uppercase tracking-wider shadow cursor-pointer transition-colors">
                                                    Kirim Bukti Pembayaran ke Kasir →
                                                </button>
                                            </form>
                                        </div>

                                        <p class="text-xs text-slate-600 leading-relaxed">
                                            *Ingin bayar tunai / langsung? Silakan langsung menuju meja Kasir Auto Barito Garage.
                                        </p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($approvedItems->isNotEmpty() || $rejectedParts->isNotEmpty())
                        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 md:p-5 space-y-3">
                            <div class="flex items-center justify-between text-xs font-black text-slate-600 uppercase tracking-wider">
                                <span>Rincian Jasa SPK & Sparepart</span>
                                <span>Biaya</span>
                            </div>

                            <div class="divide-y divide-slate-200">
                                @foreach($approvedItems as $item)
                                    @php
                                        $rawNote    = (string) ($item->mechanic_note ?? '');
                                        $isSpkAwal  = str_starts_with($rawNote, '[SPK_AWAL]');
                                        $isDiag     = str_starts_with($rawNote, '[DIAGNOSA_AWAL]');
                                        $isSpkScan  = str_starts_with($rawNote, '[SPK_SCAN]');
                                        $isTambahan = str_starts_with($rawNote, '[DARURAT]') || str_starts_with($rawNote, '[OPSIONAL]');
                                        $cleanNote  = trim(preg_replace('/^\[(DARURAT|OPSIONAL|SPK_AWAL|DIAGNOSA_AWAL|SPK_SCAN)\]\s*/', '', $rawNote));

                                        if ($isTambahan) {
                                            $badgeJenis = ['label' => 'Part Tambahan (Ganti Sekalian)', 'cls' => 'bg-cyan-100 text-cyan-900'];
                                        } elseif ($isSpkScan) {
                                            $badgeJenis = ['label' => 'Terverifikasi SPK', 'cls' => 'bg-cyan-100 text-cyan-900'];
                                        } elseif ($isSpkAwal) {
                                            $badgeJenis = ['label' => 'Sparepart SPK', 'cls' => 'bg-indigo-100 text-indigo-900'];
                                        } elseif ($isDiag || ($item->item_type === 'repair')) {
                                            $badgeJenis = ['label' => 'Jasa SPK', 'cls' => 'bg-blue-100 text-blue-900'];
                                        } elseif ($item->item_type === 'wash') {
                                            $badgeJenis = ['label' => 'Cuci Pasti', 'cls' => 'bg-emerald-100 text-emerald-900'];
                                        } else {
                                            $badgeJenis = ['label' => 'Paket Servis', 'cls' => 'bg-slate-200 text-slate-800'];
                                        }
                                    @endphp
                                    <div class="py-3 flex items-start justify-between gap-3 text-xs md:text-sm">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-extrabold text-slate-900">{{ $item->item_name }}</span>
                                                <span class="px-2.5 py-0.5 rounded text-xs font-black uppercase {{ $badgeJenis['cls'] }}">
                                                    {{ $badgeJenis['label'] }}
                                                </span>
                                            </div>
                                            @if($cleanNote !== '')
                                                <p class="text-xs text-slate-600 mt-1">{{ $cleanNote }}</p>
                                            @endif
                                        </div>
                                        <span class="font-mono font-black text-slate-900 shrink-0">
                                            Rp {{ number_format($item->agreed_price, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            @if($rejectedParts->isNotEmpty())
                                <div class="pt-3 border-t border-slate-200 text-xs text-amber-800">
                                    <span class="font-bold">⏳ Ditunda Pelanggan (Dipakai Dulu • Rp 0):</span>
                                    {{ $rejectedParts->pluck('item_name')->join(', ') }}
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif

<script>
    window.isCustomerUploadingProof = window.isCustomerUploadingProof || false;

    function highlightDashStars(selected) {
        document.querySelectorAll('.dash-star-btn').forEach(el => {
            const val = parseInt(el.getAttribute('data-star') || '0', 10);
            if (val <= selected) {
                el.className = 'dash-star-btn w-11 h-11 rounded-xl bg-amber-100 border-2 border-amber-400 text-amber-600 flex items-center justify-center text-2xl font-black transition-all hover:scale-105';
            } else {
                el.className = 'dash-star-btn w-11 h-11 rounded-xl bg-slate-100 border border-slate-300 text-slate-400 flex items-center justify-center text-2xl font-black transition-all hover:scale-105';
            }
        });
    }

    async function submitDashboardReviewAjax(event, formEl, cardId) {
        event.preventDefault();
        const submitBtn = formEl.querySelector('button[type="submit"]');
        const origText  = submitBtn ? submitBtn.textContent : '';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Mengirim...';
        }

        try {
            const formData = new FormData(formEl);
            const res = await fetch(formEl.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            });

            if (!res.ok) {
                formEl.submit();
                return;
            }

            const data = await res.json();
            const cardEl = document.getElementById(cardId);
            if (cardEl) {
                cardEl.style.opacity = '0';
                cardEl.style.transform = 'translateY(-8px)';
                setTimeout(() => cardEl.remove(), 280);
            }
            if (typeof showCustomerToast === 'function' && data.message) {
                showCustomerToast(data.message);
            }
        } catch (err) {
            formEl.submit();
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = origText;
            }
        }
    }

    function copyCustomerBillAmount(amount, btnEl) {
        const val = String(amount || 0);
        navigator.clipboard?.writeText(val);
        if (btnEl) {
            const orig = btnEl.textContent;
            btnEl.textContent = '✓ Tersalin!';
            setTimeout(() => { btnEl.textContent = orig; }, 1800);
        }
        if (typeof showCustomerToast === 'function') {
            showCustomerToast('Nominal Rp ' + Number(val).toLocaleString('id-ID') + ' disalin ke clipboard.');
        }
    }

    function previewCustomerPaymentProof(inputEl, bookingId) {
        const file = inputEl.files && inputEl.files[0];
        const wrap = document.getElementById('proofPreviewWrap-' + bookingId);
        const img  = document.getElementById('proofPreviewImg-' + bookingId);
        const name = document.getElementById('proofPreviewName-' + bookingId);

        if (!file || !wrap || !img || !name) return;

        if (file.size > 4 * 1024 * 1024) {
            alert('Ukuran foto melebihi 4 MB. Silakan pilih gambar yang lebih kecil.');
            inputEl.value = '';
            wrap.classList.add('hidden');
            return;
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            img.src = e.target.result;
            name.textContent = file.name;
            wrap.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }

    function openProofUploadDrawer(bookingId, channel) {
        window.isCustomerUploadingProof = true;
        document.querySelectorAll('[id^="proofUploadForm-"]').forEach(el => el.classList.add('hidden'));

        const form    = document.getElementById('proofUploadForm-' + bookingId);
        const chInput = document.getElementById('proofChannelInput-' + bookingId);
        const chLabel = document.getElementById('proofChannelLabel-' + bookingId);

        if (chInput) chInput.value = channel;
        if (chLabel) chLabel.textContent = channel === 'shopeepay' ? 'UPLOAD BUKTI SHOPEEPAY' : 'UPLOAD BUKTI QRIS BRI';
        if (form) form.classList.remove('hidden');
    }

    function closeProofUploadDrawer(bookingId) {
        window.isCustomerUploadingProof = false;
        const form = document.getElementById('proofUploadForm-' + bookingId);
        if (form) form.classList.add('hidden');
    }

    function downloadBookingIcs(code, plate, vehicle, serviceName, startUtc, endUtc) {
        const summary = `Auto Barito Garage (${plate}) - ${serviceName}`;
        const desc = `Kode Tiket: ${code}\\nKendaraan: ${vehicle} (${plate})\\nHarap hadir tepat waktu dan tunjukkan QR E-Ticket di kasir.`;
        const icsContent = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Auto Barito Garage//Booking Reminder//ID',
            'BEGIN:VEVENT',
            `UID:${code}@autobaritogarage.local`,
            `DTSTAMP:${startUtc}`,
            `DTSTART:${startUtc}`,
            `DTEND:${endUtc}`,
            `SUMMARY:${summary}`,
            `DESCRIPTION:${desc}`,
            'LOCATION:Auto Barito Garage',
            'BEGIN:VALARM',
            'TRIGGER:-PT1H',
            'ACTION:DISPLAY',
            `DESCRIPTION:1 jam lagi jadwal ${summary}`,
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR'
        ].join('\r\n');

        const blob = new Blob([icsContent], { type: 'text/calendar;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `Jadwal-${code}.ics`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    }

    function refreshBookingCountdowns() {
        const nowMs = Date.now();
        document.querySelectorAll('.booking-countdown').forEach(el => {
            const iso = el.getAttribute('data-target-iso');
            if (!iso) return;
            const targetMs = Date.parse(iso);
            if (Number.isNaN(targetMs)) return;

            const diffSec = Math.floor((targetMs - nowMs) / 1000);
            if (diffSec > 0) {
                const hrs = Math.floor(diffSec / 3600);
                const mins = Math.floor((diffSec % 3600) / 60);
                const remText = hrs > 0 ? `${hrs} jam ${mins} menit lagi` : `${mins} menit lagi`;
                el.textContent = `⏳ Mulai dalam ${remText}`;
            } else {
                el.textContent = '⚠️ Waktu jadwal sudah masuk / melewati jam sesi';
            }
        });
    }

    refreshBookingCountdowns();
    if (!window.__bookingCountdownInterval) {
        window.__bookingCountdownInterval = setInterval(refreshBookingCountdowns, 30000);
    }
</script>
