@php
    $user = Auth::guard('customer')->user() ?? Auth::user();
    $riwayatTerbaru = $riwayatServis ?? \App\Models\Booking::with(['kendaraan', 'vehicle', 'layanan', 'transaksi', 'review'])
        ->where('user_id', $user->id)
        ->whereIn('status', ['completed', 'paid', 'finished'])
        ->orderByDesc('updated_at')
        ->take(3)
        ->get();

    $urlRiwayat = \Illuminate\Support\Facades\Route::has('customer.riwayat')
        ? route('customer.riwayat')
        : url('/customer/riwayat');

    $jumlahBalasanBaru = $riwayatTerbaru->filter(fn ($r) => !empty($r->review?->kasir_reply))->count();
@endphp

<div class="showroom-card bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm hover:shadow-xl hover:border-emerald-300 flex flex-col justify-between transition-all">
    <div class="space-y-4">
        <div class="flex items-start justify-between gap-2">
            <div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-xs font-extrabold text-emerald-700 uppercase tracking-wider">Rekam Jejak Lunas</span>
                    @if($jumlahBalasanBaru > 0)
                        <span class="px-2 py-0.5 rounded-full bg-cyan-50 text-cyan-800 border border-cyan-300 text-xs font-extrabold">
                            💬 {{ $jumlahBalasanBaru }} Balasan Bengkel
                        </span>
                    @endif
                </div>
                <h3 class="text-lg font-black text-slate-900 mt-0.5">Riwayat Servis & Cuci</h3>
            </div>
            <a href="{{ $urlRiwayat }}" class="min-h-[36px] px-2.5 py-1 rounded-lg text-xs font-extrabold text-emerald-700 hover:bg-emerald-50 inline-flex items-center transition-colors shrink-0">
                Semua →
            </a>
        </div>

        <div class="space-y-2.5">
            @forelse($riwayatTerbaru as $riwayat)
                @php
                    $unit       = $riwayat->vehicle ?? $riwayat->kendaraan;
                    $trx        = $riwayat->transaksi;
                    $reviewObj  = $riwayat->review;
                    $hasReply   = !empty($reviewObj?->kasir_reply);
                    $totalPaid  = (int) ($trx->total_amount ?? $trx->total_price ?? $riwayat->total_price ?? 0);
                    $metode     = strtoupper($trx->payment_method ?? 'CASH');
                    $tipe       = strtoupper($riwayat->booking_type ?? 'SERVIS');
                    $detailLink = $urlRiwayat . '#booking-' . $riwayat->booking_code;
                @endphp

                <div class="p-3.5 rounded-2xl bg-slate-50 border {{ $hasReply ? 'border-cyan-300 bg-cyan-50/30' : 'border-slate-200/80' }} hover:border-emerald-400 transition-all space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono text-xs font-extrabold">
                                {{ strtoupper($unit->plate_number ?? '-') }}
                            </span>
                            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-xs font-extrabold uppercase">
                                {{ $tipe }} • LUNAS
                            </span>
                            @if($reviewObj)
                                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 text-xs font-extrabold">
                                    ★ {{ $reviewObj->rating }}/5
                                </span>
                            @endif
                        </div>
                        <span class="text-xs font-semibold text-slate-500">
                            {{ optional($trx->paid_at ?? $riwayat->updated_at)->format('d M Y') }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-900 truncate">{{ $unit->vehicle_name ?? 'Kendaraan' }}</p>
                            <p class="text-xs text-slate-600 font-mono">{{ $riwayat->booking_code }} • {{ $metode }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-sm font-black font-mono text-emerald-700">
                                Rp {{ number_format($totalPaid, 0, ',', '.') }}
                            </p>
                            <a href="{{ $detailLink }}" class="text-xs font-bold text-slate-700 hover:text-cyan-700 underline">
                                Detail Nota
                            </a>
                        </div>
                    </div>

                    @if($hasReply)
                        <a href="{{ $detailLink }}" class="block p-2.5 rounded-xl bg-slate-900 text-white hover:bg-slate-800 transition-colors">
                            <span class="block text-xs font-black text-cyan-300 uppercase tracking-wider">
                                💬 Balasan Auto Barito Garage:
                            </span>
                            <p class="text-xs text-slate-100 line-clamp-2 mt-0.5 leading-relaxed">
                                "{{ $reviewObj->kasir_reply }}"
                            </p>
                        </a>
                    @endif
                </div>
            @empty
                <div class="py-10 px-4 text-center bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                    <p class="text-sm font-extrabold text-slate-700">Belum Ada Riwayat Transaksi Lunas</p>
                    <p class="text-xs text-slate-500 mt-1">Riwayat servis & cuci muncul otomatis setelah pembayaran selesai di kasir.</p>
                </div>
            @endforelse
        </div>
    </div>

    <div class="pt-4 mt-4 border-t border-slate-100">
        <a href="{{ \Illuminate\Support\Facades\Route::has('customer.layanan') ? route('customer.layanan') : url('/customer/layanan') }}"
           class="min-h-[44px] w-full py-3 rounded-xl bg-slate-900 hover:bg-emerald-600 text-white text-xs font-extrabold uppercase tracking-wider flex items-center justify-center transition-all">
            + Booking Servis / Cuci Baru
        </a>
    </div>
</div>
