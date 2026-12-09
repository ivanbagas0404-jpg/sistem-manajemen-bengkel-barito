@php
    $user = Auth::user();
    $riwayatTerbaru = $riwayatServis ?? \App\Models\Booking::with(['kendaraan', 'vehicle', 'layanan', 'transaksi'])
        ->where('user_id', $user->id)
        ->whereIn('status', ['completed', 'paid', 'finished'])
        ->orderByDesc('updated_at')
        ->take(3)
        ->get();

    $urlRiwayat = \Illuminate\Support\Facades\Route::has('customer.riwayat')
        ? route('customer.riwayat')
        : url('/customer/riwayat');
@endphp

<div class="showroom-card bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm hover:shadow-xl hover:border-emerald-300 flex flex-col justify-between transition-all">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <span class="text-[10px] font-extrabold text-emerald-600 uppercase tracking-widest block">REKAM JEJAK LUNAS</span>
                <h3 class="text-base font-extrabold text-slate-900">Riwayat Servis & Cuci</h3>
            </div>
            <a href="{{ $urlRiwayat }}" class="text-xs font-extrabold text-emerald-600 hover:text-emerald-700">
                Semua →
            </a>
        </div>

        <div class="space-y-2.5">
            @forelse($riwayatTerbaru as $riwayat)
                @php
                    $unit      = $riwayat->vehicle ?? $riwayat->kendaraan;
                    $trx       = $riwayat->transaksi;
                    $totalPaid = (int) ($trx->total_amount ?? $trx->total_price ?? $riwayat->total_price ?? 0);
                    $metode    = strtoupper($trx->payment_method ?? 'CASH');
                    $tipe      = strtoupper($riwayat->booking_type ?? 'SERVIS');
                @endphp

                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 hover:border-emerald-300 transition-all space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono text-[10px] font-extrabold">
                                {{ strtoupper($unit->plate_number ?? '-') }}
                            </span>
                            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[9px] font-black uppercase">
                                {{ $tipe }} • LUNAS
                            </span>
                        </div>
                        <span class="text-[10px] font-semibold text-slate-400">
                            {{ optional($trx->paid_at ?? $riwayat->updated_at)->format('d M Y') }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-slate-800 truncate">{{ $unit->vehicle_name ?? 'Kendaraan' }}</p>
                            <p class="text-[10px] text-slate-500 font-mono">{{ $riwayat->booking_code }} • {{ $metode }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-xs font-black font-mono text-emerald-600">
                                Rp {{ number_format($totalPaid, 0, ',', '.') }}
                            </p>
                            <a href="{{ $urlRiwayat }}" class="text-[10px] font-bold text-slate-500 hover:text-emerald-600 underline">
                                Detail Nota
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-10 px-4 text-center bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                    <p class="text-xs font-extrabold text-slate-600">Belum Ada Riwayat Transaksi Lunas</p>
                    <p class="text-[11px] text-slate-400 mt-1">Riwayat servis & cuci muncul otomatis setelah pembayaran selesai di kasir.</p>
                </div>
            @endforelse
        </div>
    </div>

    <div class="pt-4 mt-4 border-t border-slate-100">
        <a href="{{ \Illuminate\Support\Facades\Route::has('customer.layanan') ? route('customer.layanan') : url('/customer/layanan') }}"
           class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-emerald-600 text-white text-xs font-extrabold uppercase tracking-wider flex items-center justify-center transition-all">
            + Booking Servis / Cuci Baru
        </a>
    </div>
</div>
