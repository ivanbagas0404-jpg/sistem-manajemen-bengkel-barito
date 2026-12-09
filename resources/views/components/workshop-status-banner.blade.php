@php
    $ws = $workshopStatus ?? \App\Http\Controllers\SuperAdmin\MonitoringController::evaluateOperatingStatus();
@endphp

<div id="globalWorkshopBanner"
     class="rounded-2xl px-4 py-3 mb-5 border flex flex-col sm:flex-row sm:items-center justify-between gap-2 transition-all {{ $ws['is_open'] ? 'bg-emerald-50/90 border-emerald-300 text-emerald-950' : 'bg-rose-50/95 border-rose-300 text-rose-950' }}">
    <div class="flex items-center gap-3">
        <span id="globalWsDot"
              class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-mono text-[11px] font-black uppercase tracking-wider shrink-0 {{ $ws['is_open'] ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white' }}">
            ● {{ $ws['status_label'] }}
        </span>
        <div>
            <div class="text-xs font-extrabold">
                Jam Operasional Auto Barito Garage: <span id="globalWsHours" class="font-mono">{{ $ws['jadwal_text'] }}</span>
            </div>
            <div id="globalWsMsg" class="text-[11px] font-medium opacity-90">{{ $ws['pesan'] }}</div>
        </div>
    </div>

    <div id="globalWsClock" class="font-mono text-[11px] font-extrabold px-3 py-1 rounded-lg bg-white/80 border border-slate-200 text-slate-800 shrink-0 self-start sm:self-center">
        {{ $ws['server_time'] }}
    </div>
</div>

<script>
    (function () {
        if (window.__wsBannerPollingStarted) return;
        window.__wsBannerPollingStarted = true;

        async function refreshWorkshopBanner() {
            try {
                const res = await fetch("{{ route('workshop.status.live') }}", {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const ws = await res.json();

                const banner = document.getElementById('globalWorkshopBanner');
                const dot    = document.getElementById('globalWsDot');
                const hours  = document.getElementById('globalWsHours');
                const msg    = document.getElementById('globalWsMsg');
                const clock  = document.getElementById('globalWsClock');

                if (!banner) return;

                banner.className = `rounded-2xl px-4 py-3 mb-5 border flex flex-col sm:flex-row sm:items-center justify-between gap-2 transition-all ${ws.is_open ? 'bg-emerald-50/90 border-emerald-300 text-emerald-950' : 'bg-rose-50/95 border-rose-300 text-rose-950'}`;
                dot.className = `inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-mono text-[11px] font-black uppercase tracking-wider shrink-0 ${ws.is_open ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white'}`;
                dot.textContent = `● ${ws.status_label}`;
                hours.textContent = ws.jadwal_text;
                msg.textContent = ws.pesan;
                clock.textContent = ws.server_time;
            } catch (e) {}
        }

        setInterval(refreshWorkshopBanner, 15000);
    })();
</script>
