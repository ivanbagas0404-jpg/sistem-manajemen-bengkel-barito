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

    $urlLayanan = \Illuminate\Support\Facades\Route::has('customer.booking.layanan')
        ? route('customer.booking.layanan')
        : (\Illuminate\Support\Facades\Route::has('customer.layanan') ? route('customer.layanan') : url('/customer/booking/layanan'));
@endphp

@if($unitUtama)
    @php
        $platUtama = strtoupper($unitUtama->plate_number ?? 'NON-PLAT');
        $namaUtama = trim(($unitUtama->brand ? strtoupper($unitUtama->brand) . ' ' : '') . ($unitUtama->vehicle_name ?? 'Kendaraan Terdaftar'));
    @endphp
    <div class="bg-white rounded-3xl p-5 md:p-6 border border-slate-200/90 shadow-sm hover:shadow-md transition-all flex flex-col lg:flex-row lg:items-center justify-between gap-4 relative overflow-hidden">
        <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-gradient-to-b from-emerald-400 to-cyan-500"></div>

        <div class="flex items-start sm:items-center gap-4 pl-2">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center shrink-0 shadow-inner">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono text-xs font-black uppercase tracking-wider">
                    GARASI SIAP • {{ $listKendaraan->count() }} UNIT TERDAFTAR
                </span>
                <h2 class="text-base md:text-lg font-black text-slate-900 mt-1">
                    Kendaraan Siap Dipesankan Layanan
                </h2>
                <p class="text-sm text-slate-600 mt-0.5 leading-relaxed">
                    Unit utama <strong class="text-slate-900">{{ $namaUtama }} ({{ $platUtama }})</strong> siap digunakan. Pilih layanan perawatan atau tambah unit baru.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pl-2 lg:pl-0 shrink-0">
            <a href="{{ $urlTambahUnit }}"
               class="touch-target-accessible min-h-[48px] px-4 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-900 border border-slate-300 text-xs sm:text-sm font-extrabold inline-flex items-center justify-center gap-1.5 transition-colors">
                <span>+ Tambah Unit</span>
            </a>
            <a href="{{ $urlLayanan }}"
               class="touch-target-accessible min-h-[48px] px-5 py-3 bg-slate-900 hover:bg-cyan-700 text-white text-xs sm:text-sm font-black uppercase tracking-wider shadow-sm hud-chamfer transition-colors inline-flex items-center justify-center gap-2">
                <span>Pilih Layanan Sekarang</span>
                <span aria-hidden="true">→</span>
            </a>
        </div>
    </div>
@else
    <div class="bg-white rounded-3xl p-5 md:p-6 border border-amber-300 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4 relative overflow-hidden">
        <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-amber-400"></div>
        <div class="flex items-center gap-4 pl-2">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0 font-black text-xl">
                !
            </div>
            <div>
                <span class="font-mono text-xs font-black uppercase tracking-wider text-amber-700">LANGKAH AWAL GARASI</span>
                <h2 class="text-base md:text-lg font-black text-slate-900">Belum Ada Unit Kendaraan Terdaftar</h2>
                <p class="text-sm text-slate-600 mt-0.5 leading-relaxed">Daftarkan mobil atau motor Anda terlebih dahulu sebelum melakukan booking servis atau cuci.</p>
            </div>
        </div>
        <a href="{{ $urlTambahUnit }}"
           class="touch-target-accessible min-h-[48px] px-5 py-3 bg-slate-900 hover:bg-cyan-700 text-white text-xs sm:text-sm font-black uppercase tracking-wider hud-chamfer transition-colors inline-flex items-center justify-center self-start lg:self-center">
            + Daftarkan Unit Pertama →
        </a>
    </div>
@endif
