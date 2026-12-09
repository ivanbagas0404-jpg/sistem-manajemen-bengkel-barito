@php
    $urlLayanan = \Illuminate\Support\Facades\Route::has('customer.booking.layanan')
        ? route('customer.booking.layanan')
        : (\Illuminate\Support\Facades\Route::has('customer.booking') ? route('customer.booking') : url('/customer/booking/layanan'));
@endphp

<div class="showroom-card bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm hover:shadow-xl hover:border-blue-300 flex flex-col justify-between space-y-5">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                </div>
                <h3 class="text-base font-black text-slate-900">Pilih Layanan</h3>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 font-mono text-[10px] font-extrabold uppercase tracking-wider">
                BOOKING CEPAT
            </span>
        </div>

        <p class="text-xs text-slate-500 leading-relaxed">
            Pilih layanan bengkel sesuai kategori jumlah roda kendaraan Anda dengan transparansi biaya.
        </p>

        <div class="space-y-2.5">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                <div>
                    <span class="text-xs font-extrabold text-slate-800 block">Servis Berkala</span>
                    <span class="text-[10px] font-semibold text-slate-500">Mulai dari Rp 350.000</span>
                </div>
                <span class="px-2 py-0.5 rounded bg-slate-200/80 text-slate-700 font-mono text-[9px] font-black uppercase">
                    KHUSUS RODA 4
                </span>
            </div>

            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                <div>
                    <span class="text-xs font-extrabold text-slate-800 block">Cuci Kendaraan</span>
                    <span class="text-[10px] font-semibold text-slate-500">Mulai dari Rp 15.000</span>
                </div>
                <span class="px-2 py-0.5 rounded bg-cyan-50 text-cyan-700 border border-cyan-200 font-mono text-[9px] font-black uppercase">
                    RODA 2 & RODA 4
                </span>
            </div>

            <div class="p-3 rounded-xl bg-amber-50/60 border border-amber-200/80 flex items-center justify-between gap-2">
                <div>
                    <span class="text-xs font-extrabold text-slate-900 block">Servis + Cuci Combo</span>
                    <span class="text-[10px] font-semibold text-amber-800">Mulai dari Rp 380.000</span>
                </div>
                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-mono text-[9px] font-black uppercase">
                    KHUSUS RODA 4
                </span>
            </div>
        </div>
    </div>

    <a href="{{ $urlLayanan }}" class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-600 hover:from-blue-500 hover:to-cyan-500 text-white text-xs font-extrabold uppercase tracking-wider flex items-center justify-center gap-2 transition-all shadow-md shadow-blue-600/20">
        Mulai Pesan Layanan
        <span>→</span>
    </a>
</div>
