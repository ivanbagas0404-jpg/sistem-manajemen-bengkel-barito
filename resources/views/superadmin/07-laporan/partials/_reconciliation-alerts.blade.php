@php
    $unlockedCount = $unlockedPaidTrx->count();
    $varianceCount = $varianceTrx->count();
    $rejectedCount = $rejectedTrx->count();
    $hasAnyAlert   = ($unlockedCount + $varianceCount + $rejectedCount) > 0;
@endphp

@if ($hasAnyAlert)
    <div class="lux-card rounded-2xl bg-amber-50/80 border-2 border-amber-300 p-4 mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-start gap-3">
            <span class="px-2.5 py-1 rounded-lg bg-amber-500 text-slate-950 font-mono text-[10px] font-black uppercase tracking-wider shrink-0 mt-0.5">
                RADAR REKONSILIASI
            </span>
            <div class="text-xs space-y-1 text-slate-800">
                <div class="font-extrabold text-slate-900">Ditemukan catatan rekonsiliasi pada periode ini yang perlu perhatian SuperAdmin:</div>
                <div class="flex flex-wrap gap-2 pt-0.5">
                    @if ($unlockedCount > 0)
                        <a href="{{ route('superadmin.transaksi', ['lock_state' => 'unlocked']) }}"
                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-orange-600 text-white font-mono text-[11px] font-bold hover:bg-orange-700 transition">
                            ⚠ {{ $unlockedCount }} Invoice Lunas Masih UNLOCKED →
                        </a>
                    @endif
                    @if ($varianceCount > 0)
                        <a href="{{ route('superadmin.transaksi', ['inspect' => $varianceTrx->first()->id]) }}"
                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-600 text-white font-mono text-[11px] font-bold hover:bg-rose-700 transition">
                            ⚠ {{ $varianceCount }} Selisih Nominal Tiket vs Invoice →
                        </a>
                    @endif
                    @if ($rejectedCount > 0)
                        <a href="{{ route('superadmin.transaksi', ['payment_status' => 'rejected']) }}"
                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-800 text-amber-300 font-mono text-[11px] font-bold hover:bg-slate-900 transition">
                            {{ $rejectedCount }} Bukti Bayar Ditolak →
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
