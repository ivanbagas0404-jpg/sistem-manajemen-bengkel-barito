@php
    $user = \Illuminate\Support\Facades\Auth::guard('customer')->user() ?? \Illuminate\Support\Facades\Auth::user();

    if (isset($kendaraans)) {
        $listKendaraan = collect($kendaraans);
    } elseif ($user && $user->relationLoaded('kendaraans')) {
        $listKendaraan = $user->kendaraans;
    } elseif ($user) {
        $listKendaraan = \App\Models\Kendaraan::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get()
            ->sortByDesc(fn ($k) => (int) ($k->is_primary ?? 0))
            ->values();
        $user->setRelation('kendaraans', $listKendaraan);
    } else {
        $listKendaraan = collect();
    }

    $unitUtama = $kendaraanUtama ?? $listKendaraan->first();

    $urlGarasi = \Illuminate\Support\Facades\Route::has('customer.garasi')
        ? route('customer.garasi')
        : url('/customer/garasi');

    $urlTambahUnit = \Illuminate\Support\Facades\Route::has('customer.kendaraan.create')
        ? route('customer.kendaraan.create')
        : $urlGarasi;
@endphp

<div class="showroom-card bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm hover:shadow-xl hover:border-cyan-500/40 flex flex-col justify-between space-y-5">
    <div class="space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-slate-900 text-cyan-400 flex items-center justify-center shadow-sm shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-black text-slate-900 leading-tight">Garasi Profil</h3>
                    <span class="inline-block mt-0.5 font-mono text-xs font-extrabold text-cyan-700 uppercase tracking-wider">
                        {{ $listKendaraan->count() }} UNIT TERDAFTAR
                    </span>
                </div>
            </div>
        </div>

        <p class="text-sm text-slate-600 leading-relaxed">
            Kelola data mobil dan motor terdaftar Anda untuk mempercepat proses check-in dan penerbitan SPK di bengkel.
        </p>

        @if($unitUtama)
            @php
                $rodaLabel = $unitUtama->wheel_type ?? (((int) ($unitUtama->jumlah_roda ?? 4) === 2) ? 'Roda 2' : 'Roda 4');
                $tipeLabel = $unitUtama->vehicle_type ?? $unitUtama->category ?? 'Unit Terdaftar';
            @endphp
            <div class="p-4 rounded-2xl bg-gradient-to-br from-slate-50 to-slate-100/90 border border-slate-200 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-xs font-extrabold text-cyan-700 uppercase tracking-wider">
                        ★ KENDARAAN UTAMA
                    </span>
                    <span class="auto-plate px-3 py-1 rounded-lg text-white font-mono text-xs sm:text-sm font-black tracking-widest border border-slate-700">
                        {{ strtoupper($unitUtama->plate_number) }}
                    </span>
                </div>
                <div>
                    <p class="text-base font-black text-slate-900 leading-snug">
                        {{ trim(($unitUtama->brand ? strtoupper($unitUtama->brand) . ' ' : '') . $unitUtama->vehicle_name) }}
                    </p>
                    <p class="text-xs sm:text-sm font-semibold text-slate-600 mt-0.5">
                        {{ $rodaLabel }} • {{ $tipeLabel }}@if(!empty($unitUtama->year)) • Thn {{ $unitUtama->year }}@endif
                    </p>
                </div>
            </div>
        @else
            <div class="p-5 rounded-2xl bg-slate-50 border-2 border-dashed border-slate-300 text-center space-y-2">
                <p class="text-sm font-bold text-slate-700">Belum ada unit kendaraan di garasi Anda.</p>
                <a href="{{ $urlTambahUnit }}" class="inline-flex items-center justify-center text-xs font-black text-cyan-700 hover:text-cyan-800 uppercase tracking-wider underline">
                    + Tambah Kendaraan Sekarang
                </a>
            </div>
        @endif
    </div>

    <a href="{{ $urlGarasi }}"
       class="touch-target-accessible w-full min-h-[48px] py-3.5 px-4 rounded-xl bg-slate-900 hover:bg-cyan-700 text-white text-xs sm:text-sm font-black uppercase tracking-wider flex items-center justify-center gap-2 transition-colors shadow-sm">
        <svg class="w-5 h-5 text-cyan-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path>
        </svg>
        <span>Kelola Garasi ({{ $listKendaraan->count() }} Unit)</span>
    </a>
</div>
