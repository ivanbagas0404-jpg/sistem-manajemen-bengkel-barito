@php
    $q = \App\Services\DailyQuotaService::getQuotaForDate(now('Asia/Jakarta')->toDateString());
@endphp

<div id="sharedLiveQuotaBanner" class="rounded-2xl bg-slate-950 text-white border border-slate-800 px-4 py-3.5 shadow-md">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <span class="w-2.5 h-2.5 rounded-full {{ $q['is_open'] ? 'bg-emerald-400 animate-ping' : 'bg-rose-500' }}"></span>
            <div>
                <span class="block font-mono text-[10px] font-black uppercase tracking-widest text-amber-300">
                    KAPASITAS BENGKEL HARI INI • {{ strtoupper($q['date_label']) }}
                </span>
                <span class="text-[11px] text-slate-300" id="bannerStatusDesc">
                    @if(!$q['is_open'])
                        Bengkel sedang tutup / libur pada tanggal ini.
                    @else
                        Tersinkron langsung dengan pusat operasional Auto Barito Garage.
                    @endif
                </span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 font-mono text-[11px]">
            <!-- Slot Servis -->
            <div class="px-3 py-1.5 rounded-xl bg-white/5 border {{ $q['can_accept_servis'] ? 'border-blue-400/40' : 'border-rose-500/50' }}">
                <span class="text-slate-400 text-[9px] block">SERVIS (PIT)</span>
                <strong id="bannerServisText" class="{{ $q['can_accept_servis'] ? 'text-blue-300' : 'text-rose-400' }}">
                    {{ $q['can_accept_servis'] ? 'Sisa ' . $q['sisa_servis'] . ' / ' . $q['kuota_servis'] . ' Slot' : 'PENUH (' . $q['terpakai_servis'] . '/' . $q['kuota_servis'] . ')' }}
                </strong>
            </div>

            <!-- Slot Kombo -->
            <div class="px-3 py-1.5 rounded-xl bg-white/5 border {{ $q['can_accept_kombo'] ? 'border-indigo-400/40' : 'border-rose-500/50' }}">
                <span class="text-slate-400 text-[9px] block">KOMBO (SERVIS+CUCI)</span>
                <strong id="bannerKomboText" class="{{ $q['can_accept_kombo'] ? 'text-indigo-300' : 'text-rose-400' }}">
                    {{ $q['can_accept_kombo'] ? 'Sisa ' . $q['sisa_kombo'] . ' / ' . $q['kuota_kombo'] . ' Slot' : 'PENUH (' . $q['terpakai_kombo'] . '/' . $q['kuota_kombo'] . ')' }}
                </strong>
            </div>

            <!-- Layanan Cuci (Unlimited Terpantau) -->
            <div class="px-3 py-1.5 rounded-xl bg-emerald-500/10 border border-emerald-400/30">
                <span class="text-emerald-300 text-[9px] block">CUCI KENDARAAN</span>
                <strong id="bannerCuciText" class="text-emerald-300">
                    {{ $q['is_open'] ? 'TERSEDIA • Tanpa Batas (' . $q['terpakai_cuci'] . ' unit masuk)' : 'TUTUP' }}
                </strong>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__quotaBannerPollingStarted) return;
        window.__quotaBannerPollingStarted = true;

        setInterval(async () => {
            try {
                const res = await fetch(@json(route('quota.live_status')), {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data.ok || !data.quota) return;

                const q = data.quota;
                const sEl = document.getElementById('bannerServisText');
                const kEl = document.getElementById('bannerKomboText');
                const cEl = document.getElementById('bannerCuciText');

                if (sEl) {
                    sEl.textContent = q.can_accept_servis
                        ? `Sisa ${q.sisa_servis} / ${q.kuota_servis} Slot`
                        : `PENUH (${q.terpakai_servis}/${q.kuota_servis})`;
                }
                if (kEl) {
                    kEl.textContent = q.can_accept_kombo
                        ? `Sisa ${q.sisa_kombo} / ${q.kuota_kombo} Slot`
                        : `PENUH (${q.terpakai_kombo}/${q.kuota_kombo})`;
                }
                if (cEl) {
                    cEl.textContent = q.is_open
                        ? `TERSEDIA • Tanpa Batas (${q.terpakai_cuci} unit masuk)`
                        : 'TUTUP';
                }
            } catch (e) {}
        }, 6000);
    })();
</script>
