@props(['date' => null])

@php
    $targetDate = $date ?: now('Asia/Jakarta')->toDateString();
    $q = \App\Services\DailyQuotaService::getQuotaForDate($targetDate);
@endphp

<div id="sharedLiveQuotaBanner" class="rounded-2xl bg-slate-950 text-white border border-slate-800 px-4 sm:px-5 py-4 shadow-md">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
        <div class="flex items-start sm:items-center gap-3">
            <span id="bannerStatusDot" class="w-3 h-3 rounded-full mt-1 sm:mt-0 shrink-0 {{ $q['is_open'] ? 'bg-emerald-400 animate-ping' : 'bg-rose-500' }}"></span>
            <div>
                <span class="block font-mono text-[11px] font-black uppercase tracking-widest text-amber-300">
                    KAPASITAS BENGKEL • {{ strtoupper($q['date_label']) }}
                </span>
                <span class="text-xs sm:text-sm text-slate-200 font-medium" id="bannerStatusDesc">
                    @if(!$q['is_open'])
                        Bengkel sedang tutup / libur pada tanggal ini.
                    @else
                        Tersinkron langsung dengan pusat operasional Auto Barito Garage.
                    @endif
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 font-mono text-xs">
            {{-- Slot Servis --}}
            <div id="bannerServisCard" class="px-3.5 py-2 rounded-xl bg-white/[0.04] border transition-colors {{ $q['can_accept_servis'] ? 'border-blue-400/40' : 'border-rose-500/50' }}">
                <span class="text-slate-300 text-[11px] font-bold block">SERVIS (PIT)</span>
                <strong id="bannerServisText" class="text-xs sm:text-sm {{ $q['can_accept_servis'] ? 'text-blue-300' : 'text-rose-400' }}">
                    {{ $q['can_accept_servis'] ? 'Sisa ' . $q['sisa_servis'] . ' / ' . $q['kuota_servis'] . ' Slot' : 'PENUH (' . $q['terpakai_servis'] . '/' . $q['kuota_servis'] . ')' }}
                </strong>
            </div>

            {{-- Slot Kombo --}}
            <div id="bannerKomboCard" class="px-3.5 py-2 rounded-xl bg-white/[0.04] border transition-colors {{ $q['can_accept_kombo'] ? 'border-indigo-400/40' : 'border-rose-500/50' }}">
                <span class="text-slate-300 text-[11px] font-bold block">KOMBO (SERVIS+CUCI)</span>
                <strong id="bannerKomboText" class="text-xs sm:text-sm {{ $q['can_accept_kombo'] ? 'text-indigo-300' : 'text-rose-400' }}">
                    {{ $q['can_accept_kombo'] ? 'Sisa ' . $q['sisa_kombo'] . ' / ' . $q['kuota_kombo'] . ' Slot' : 'PENUH (' . $q['terpakai_kombo'] . '/' . $q['kuota_kombo'] . ')' }}
                </strong>
            </div>

            {{-- Layanan Cuci --}}
            <div id="bannerCuciCard" class="px-3.5 py-2 rounded-xl border transition-colors {{ $q['is_open'] ? 'bg-emerald-500/10 border-emerald-400/35' : 'bg-rose-500/10 border-rose-500/40' }}">
                <span class="text-slate-300 text-[11px] font-bold block">CUCI KENDARAAN</span>
                <strong id="bannerCuciText" class="text-xs sm:text-sm {{ $q['is_open'] ? 'text-emerald-300' : 'text-rose-400' }}">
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

        let isFetchingQuota = false;

        async function refreshLiveQuotaBanner() {
            if (document.hidden || isFetchingQuota) return;
            isFetchingQuota = true;

            try {
                const res = await fetch(@json(route('quota.live_status')), {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data.ok || !data.quota) return;

                const q = data.quota;
                const dotEl   = document.getElementById('bannerStatusDot');
                const descEl  = document.getElementById('bannerStatusDesc');
                const sCard   = document.getElementById('bannerServisCard');
                const sEl     = document.getElementById('bannerServisText');
                const kCard   = document.getElementById('bannerKomboCard');
                const kEl     = document.getElementById('bannerKomboText');
                const cCard   = document.getElementById('bannerCuciCard');
                const cEl     = document.getElementById('bannerCuciText');

                if (dotEl) {
                    dotEl.className = `w-3 h-3 rounded-full mt-1 sm:mt-0 shrink-0 ${q.is_open ? 'bg-emerald-400 animate-ping' : 'bg-rose-500'}`;
                }
                if (descEl) {
                    descEl.textContent = q.is_open
                        ? 'Tersinkron langsung dengan pusat operasional Auto Barito Garage.'
                        : 'Bengkel sedang tutup / libur pada tanggal ini.';
                }
                if (sEl && sCard) {
                    sCard.className = `px-3.5 py-2 rounded-xl bg-white/[0.04] border transition-colors ${q.can_accept_servis ? 'border-blue-400/40' : 'border-rose-500/50'}`;
                    sEl.className   = `text-xs sm:text-sm ${q.can_accept_servis ? 'text-blue-300' : 'text-rose-400'}`;
                    sEl.textContent = q.can_accept_servis
                        ? `Sisa ${q.sisa_servis} / ${q.kuota_servis} Slot`
                        : `PENUH (${q.terpakai_servis}/${q.kuota_servis})`;
                }
                if (kEl && kCard) {
                    kCard.className = `px-3.5 py-2 rounded-xl bg-white/[0.04] border transition-colors ${q.can_accept_kombo ? 'border-indigo-400/40' : 'border-rose-500/50'}`;
                    kEl.className   = `text-xs sm:text-sm ${q.can_accept_kombo ? 'text-indigo-300' : 'text-rose-400'}`;
                    kEl.textContent = q.can_accept_kombo
                        ? `Sisa ${q.sisa_kombo} / ${q.kuota_kombo} Slot`
                        : `PENUH (${q.terpakai_kombo}/${q.kuota_kombo})`;
                }
                if (cEl && cCard) {
                    cCard.className = `px-3.5 py-2 rounded-xl border transition-colors ${q.is_open ? 'bg-emerald-500/10 border-emerald-400/35' : 'bg-rose-500/10 border-rose-500/40'}`;
                    cEl.className   = `text-xs sm:text-sm ${q.is_open ? 'text-emerald-300' : 'text-rose-400'}`;
                    cEl.textContent = q.is_open
                        ? `TERSEDIA • Tanpa Batas (${q.terpakai_cuci} unit masuk)`
                        : 'TUTUP';
                }
            } catch (e) {
            } finally {
                isFetchingQuota = false;
            }
        }

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) refreshLiveQuotaBanner();
        });

        setInterval(refreshLiveQuotaBanner, 8000);
    })();
</script>
