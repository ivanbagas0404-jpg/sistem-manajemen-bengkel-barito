@php
    $baseLayananUrl = \Illuminate\Support\Facades\Route::has('customer.layanan')
        ? route('customer.layanan')
        : (\Illuminate\Support\Facades\Route::has('customer.booking.layanan')
            ? route('customer.booking.layanan')
            : url('/customer/layanan'));

    $primaryUnit     = $kendaraanUtama ?? ($kendaraans->first() ?? null);
    $primaryUnitId   = $primaryUnit->id ?? null;
    $primaryUnitRoda = (int) ($primaryUnit->jumlah_roda ?? 4);
    $isPrimaryRoda2  = $primaryUnitRoda === 2;
    $primaryPlate    = $primaryUnit ? strtoupper((string) ($primaryUnit->plate_number ?? '-')) : null;

    $qToday      = $quotaToday ?? \App\Services\DailyQuotaService::getQuotaForDate(now('Asia/Jakarta')->toDateString());
    $sisaServis  = (int) ($qToday['sisa_servis'] ?? 0);
    $totalServis = max(1, (int) ($qToday['kuota_servis'] ?? 0));
    $sisaKombo   = (int) ($qToday['sisa_kombo'] ?? 0);
    $totalKombo  = max(1, (int) ($qToday['kuota_kombo'] ?? 0));
    $isGarageDayOpen = (bool) ($qToday['is_open'] ?? true);

    $quickPackages = [
        [
            'key'        => 'servis',
            'title'      => 'Servis Berkala',
            'price'      => 'Mulai dari Rp 350.000',
            'badge'      => 'KHUSUS RODA 4',
            'badgeClass' => 'bg-slate-200/90 text-slate-800',
            'duration'   => '± 1 – 2 Jam',
            'highlight'  => 'General Check-Up 25 titik, Scan ECU OBD2, Tune-Up & konfirmasi part sebelum pasang.',
            'roda4Only'  => true,
        ],
        [
            'key'        => 'cuci',
            'title'      => 'Cuci Kendaraan',
            'price'      => 'Mulai dari Rp 15.000',
            'badge'      => 'RODA 2 & RODA 4',
            'badgeClass' => 'bg-cyan-50 text-cyan-800 border border-cyan-200',
            'duration'   => '± 15 – 30 Menit',
            'highlight'  => 'Snow Wash pH netral aman coating/PPF, cuci kolong hidrolik (mobil) & vakum interior.',
            'roda4Only'  => false,
        ],
        [
            'key'        => 'combo',
            'title'      => 'Servis + Cuci Combo',
            'price'      => 'Mulai dari Rp 380.000',
            'badge'      => 'KHUSUS RODA 4',
            'badgeClass' => 'bg-emerald-100 text-emerald-800',
            'duration'   => '± 1,5 – 2,5 Jam',
            'highlight'  => 'Paket hemat prioritas 1 kunjungan: Pit Servis langsung masuk Wash Bay & 1 nota terpadu.',
            'roda4Only'  => true,
        ],
    ];

    $defaultSelectedKey = $isPrimaryRoda2 ? 'cuci' : 'combo';
    $defaultPackage     = collect($quickPackages)->firstWhere('key', $defaultSelectedKey) ?? $quickPackages[0];
    $defaultActionUrl   = $primaryUnitId
        ? $baseLayananUrl . '?kendaraan_id=' . $primaryUnitId . '&paket=' . $defaultSelectedKey
        : $baseLayananUrl . '?paket=' . $defaultSelectedKey;
@endphp

<div id="quickServiceWidget"
     data-base-url="{{ $baseLayananUrl }}"
     data-vehicle-id="{{ $primaryUnitId ?? '' }}"
     data-is-roda2="{{ $isPrimaryRoda2 ? '1' : '0' }}"
     class="showroom-card bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm hover:shadow-xl hover:border-blue-300 flex flex-col justify-between space-y-5">

    <div class="space-y-4">
        <!-- Header Kartu -->
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-sm shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-black text-slate-900 leading-tight">Pilih Layanan</h3>
                    @if($primaryPlate)
                        <span class="font-mono text-[11px] font-bold text-slate-500">
                            Unit Utama: <strong class="text-slate-800">{{ $primaryPlate }}</strong> (Roda {{ $primaryUnitRoda }})
                        </span>
                    @endif
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 font-mono text-[10px] font-extrabold uppercase tracking-wider shrink-0">
                BOOKING CEPAT
            </span>
        </div>

        <p class="text-xs sm:text-[13px] text-slate-600 leading-relaxed">
            Klik salah satu paket di bawah untuk melihat rincian cakupan dan lanjut memilih jadwal pit secara instan.
        </p>

        <!-- Pilihan Paket Interaktif -->
        <div class="space-y-2.5" role="radiogroup" aria-label="Pilihan Paket Layanan Bengkel">
            @foreach($quickPackages as $pkg)
                @php
                    $isSelected = $pkg['key'] === $defaultSelectedKey;
                    $isDisabledForUnit = $isPrimaryRoda2 && $pkg['roda4Only'];
                @endphp
                <button type="button"
                        data-pkg-key="{{ $pkg['key'] }}"
                        data-pkg-title="{{ $pkg['title'] }}"
                        data-pkg-duration="{{ $pkg['duration'] }}"
                        data-pkg-highlight="{{ $pkg['highlight'] }}"
                        data-pkg-roda4="{{ $pkg['roda4Only'] ? '1' : '0' }}"
                        aria-checked="{{ $isSelected ? 'true' : 'false' }}"
                        class="quick-pkg-option w-full text-left p-3.5 rounded-2xl border transition-all cursor-pointer flex items-center justify-between gap-2.5 {{ $isSelected ? 'bg-blue-50/70 border-blue-600 ring-2 ring-blue-600/15' : ($isDisabledForUnit ? 'bg-slate-50/60 border-slate-200/70 opacity-70' : 'bg-slate-50 hover:bg-white border-slate-200/90 hover:border-blue-400') }}">
                    <div class="flex items-start gap-2.5 min-w-0">
                        <span class="quick-pkg-radio mt-0.5 w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0 {{ $isSelected ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-300 bg-white' }}">
                            <span class="w-1.5 h-1.5 rounded-full bg-white {{ $isSelected ? '' : 'hidden' }}"></span>
                        </span>
                        <div class="min-w-0">
                            <span class="text-xs sm:text-sm font-extrabold text-slate-900 block truncate">
                                {{ $pkg['title'] }}
                            </span>
                            <span class="text-xs font-semibold {{ $pkg['key'] === 'combo' ? 'text-amber-800' : 'text-slate-600' }} block mt-0.5">
                                {{ $pkg['price'] }}
                            </span>
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded {{ $pkg['badgeClass'] }} font-mono text-[10px] font-black uppercase shrink-0">
                        {{ $pkg['badge'] }}
                    </span>
                </button>
            @endforeach
        </div>

        <!-- Ringkasan Paket Terpilih (Mengisi Konteks Fungsional) -->
        <div class="rounded-2xl bg-slate-950 text-white p-4 border border-slate-800 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <span id="quickPkgPreviewTitle" class="text-xs font-black uppercase tracking-wider text-amber-300">
                    ★ {{ $defaultPackage['title'] }}
                </span>
                <span id="quickPkgPreviewDuration" class="px-2 py-0.5 rounded bg-white/10 font-mono text-[11px] font-bold text-cyan-300">
                    {{ $defaultPackage['duration'] }}
                </span>
            </div>
            <p id="quickPkgPreviewDesc" class="text-xs text-slate-200 leading-relaxed">
                {{ $defaultPackage['highlight'] }}
            </p>
            <p id="quickPkgRodaWarning" class="{{ $isPrimaryRoda2 ? '' : 'hidden' }} text-[11px] font-bold text-amber-300 bg-amber-500/15 border border-amber-400/30 rounded-lg px-2.5 py-1.5">
                Info: Unit utama Anda Roda 2 (Motor), sehingga layanan otomatis diarahkan ke Cuci Kendaraan.
            </p>
        </div>

        <!-- Telemetri Sisa Kuota Pit Hari Ini -->
        <div class="rounded-2xl bg-slate-50 border border-slate-200/90 p-3.5 space-y-2">
            <div class="flex items-center justify-between text-[11px] font-mono font-extrabold uppercase">
                <span class="text-slate-600">Kesiapan Pit Hari Ini</span>
                <span class="{{ $isGarageDayOpen ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ $isGarageDayOpen ? '● SLOT TERBUKA' : '● JADWAL TUTUP' }}
                </span>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center font-mono">
                <div class="p-2 rounded-xl bg-white border border-slate-200/80">
                    <span class="block text-[10px] text-slate-500 font-bold">SERVIS</span>
                    <span class="block text-xs font-black text-slate-900 mt-0.5">{{ $sisaServis }}/{{ $totalServis }}</span>
                </div>
                <div class="p-2 rounded-xl bg-white border border-slate-200/80">
                    <span class="block text-[10px] text-slate-500 font-bold">COMBO</span>
                    <span class="block text-xs font-black text-amber-700 mt-0.5">{{ $sisaKombo }}/{{ $totalKombo }}</span>
                </div>
                <div class="p-2 rounded-xl bg-white border border-slate-200/80">
                    <span class="block text-[10px] text-slate-500 font-bold">WASH BAY</span>
                    <span class="block text-xs font-black text-emerald-700 mt-0.5">READY</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Tombol Aksi -->
    <div class="space-y-2 pt-1">
        <a id="quickPkgSubmitLink"
           href="{{ $defaultActionUrl }}"
           class="touch-target-accessible w-full py-3.5 px-4 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-600 hover:from-blue-500 hover:to-cyan-500 text-white text-xs sm:text-sm font-extrabold uppercase tracking-wider flex items-center justify-center gap-2 transition-all shadow-md shadow-blue-600/20">
            <span id="quickPkgSubmitText">Pesan {{ $defaultPackage['title'] }}</span>
            <span>→</span>
        </a>
        <a href="{{ $baseLayananUrl }}"
           class="block text-center text-xs font-bold text-slate-500 hover:text-blue-700 transition-colors">
            Bandingkan detail lengkap semua paket &amp; benefit →
        </a>
    </div>
</div>

@once
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const widget = document.getElementById('quickServiceWidget');
        if (!widget) return;

        const baseUrl      = widget.dataset.baseUrl || '/customer/layanan';
        const vehicleId    = widget.dataset.vehicleId || '';
        const isRoda2      = widget.dataset.isRoda2 === '1';
        const options      = widget.querySelectorAll('.quick-pkg-option');
        const titleEl      = document.getElementById('quickPkgPreviewTitle');
        const durationEl   = document.getElementById('quickPkgPreviewDuration');
        const descEl       = document.getElementById('quickPkgPreviewDesc');
        const warnEl       = document.getElementById('quickPkgRodaWarning');
        const submitLink   = document.getElementById('quickPkgSubmitLink');
        const submitText   = document.getElementById('quickPkgSubmitText');

        options.forEach(btn => {
            btn.addEventListener('click', function () {
                const key       = this.dataset.pkgKey;
                const title     = this.dataset.pkgTitle;
                const duration  = this.dataset.pkgDuration;
                const highlight = this.dataset.pkgHighlight;
                const roda4Only = this.dataset.pkgRoda4 === '1';

                options.forEach(item => {
                    const active = item === this;
                    item.setAttribute('aria-checked', active ? 'true' : 'false');
                    item.classList.toggle('bg-blue-50/70', active);
                    item.classList.toggle('border-blue-600', active);
                    item.classList.toggle('ring-2', active);
                    item.classList.toggle('ring-blue-600/15', active);

                    const radio = item.querySelector('.quick-pkg-radio');
                    const dot   = radio ? radio.querySelector('span') : null;
                    if (radio) {
                        radio.classList.toggle('border-blue-600', active);
                        radio.classList.toggle('bg-blue-600', active);
                        radio.classList.toggle('border-slate-300', !active);
                        radio.classList.toggle('bg-white', !active);
                    }
                    if (dot) {
                        dot.classList.toggle('hidden', !active);
                    }
                });

                if (titleEl) titleEl.textContent = '★ ' + title;
                if (durationEl) durationEl.textContent = duration;
                if (descEl) descEl.textContent = highlight;
                if (warnEl) {
                    warnEl.classList.toggle('hidden', !(isRoda2 && roda4Only));
                }

                const params = new URLSearchParams();
                if (vehicleId) params.set('kendaraan_id', vehicleId);
                params.set('paket', key);

                if (submitLink) submitLink.href = baseUrl + '?' + params.toString();
                if (submitText) submitText.textContent = 'Pesan ' + title;
            });
        });
    });
</script>
@endpush
@endonce
