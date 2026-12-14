<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

@php
    $marketPayload = $marketAnalytics ?? [
        'days' => [],
        'today' => [],
        'yesterday' => [],
        'pipeline_units' => 0,
        'pipeline_value' => 0,
    ];
    $initialQuotaPayload = $quotaSummary ?? [];
    $initialWorkshopPayload = $workshopStatus ?? [];
@endphp

<script>
    let marketData = @json($marketPayload);
    let liveQuotaData = @json($initialQuotaPayload);
    let liveWorkshopData = @json($initialWorkshopPayload);
    let activeRangeDays = 7;
    let isMarketDrawerOpen = false;

    let serviceChartInstance = null;
    let revenueChartInstance = null;
    let cuciSingleChartInstance = null;
    let servisSingleChartInstance = null;
    let komboSingleChartInstance = null;
    let bookingPaidChartInstance = null;
    let peakSessionChartInstance = null;

    function updateQuotaAndStatusUI(quota, ws, quest) {
        if (quota) {
            liveQuotaData = quota;
            const sUsed = Number(quota.servis_used || 0);
            const sMax  = Number(quota.servis_max || 0);
            const sRem  = Number(quota.servis_rem || 0);
            const sPct  = Number(quota.servis_pct || 0);

            const kUsed = Number(quota.kombo_used || 0);
            const kMax  = Number(quota.kombo_max || 0);
            const kRem  = Number(quota.kombo_rem || 0);
            const kPct  = Number(quota.kombo_pct || 0);

            const cUsed = Number(quota.cuci_used || 0);

            const sCircle = document.getElementById('ringServisCircle');
            const kCircle = document.getElementById('ringKomboCircle');
            if (sCircle) sCircle.setAttribute('stroke-dashoffset', String(213 - (213 * Math.min(100, sPct) / 100)));
            if (kCircle) kCircle.setAttribute('stroke-dashoffset', String(213 - (213 * Math.min(100, kPct) / 100)));

            const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
            setTxt('ringServisPct', sPct + '%');
            setTxt('servisUsedText', sUsed);
            setTxt('servisMaxText', sMax);
            const sRemEl = document.getElementById('servisRemText');
            if (sRemEl) {
                sRemEl.textContent = sRem > 0 ? `Sisa ${sRem} slot` : 'Kuota Penuh';
                sRemEl.className = `text-xs font-bold ${sRem > 0 ? 'text-cyan-200' : 'text-rose-300'}`;
            }

            setTxt('ringKomboPct', kPct + '%');
            setTxt('komboUsedText', kUsed);
            setTxt('komboMaxText', kMax);
            const kRemEl = document.getElementById('komboRemText');
            if (kRemEl) {
                kRemEl.textContent = kRem > 0 ? `Sisa ${kRem} slot` : 'Kuota Penuh';
                kRemEl.className = `text-xs font-bold ${kRem > 0 ? 'text-fuchsia-200' : 'text-rose-300'}`;
            }

            setTxt('cuciUsedText', cUsed);

            const noteBanner = document.getElementById('liveQuotaNoteBanner');
            if (noteBanner) {
                if (quota.catatan) {
                    noteBanner.textContent = 'Catatan Jadwal: ' + quota.catatan;
                    noteBanner.classList.remove('hidden');
                } else {
                    noteBanner.classList.add('hidden');
                }
            }
        }

        if (ws) {
            liveWorkshopData = ws;
            const dateOpen = quota ? Boolean(quota.is_open) : true;
            const isOpen   = Boolean(ws.is_open) && dateOpen;
            const label    = !dateOpen ? 'LIBUR / TUTUP TANGGAL' : (ws.status_label || (isOpen ? 'BENGKEL BUKA' : 'BENGKEL TUTUP'));

            const badge = document.getElementById('liveWorkshopBadge');
            const dot   = document.getElementById('liveWorkshopDot');
            const txt   = document.getElementById('liveWorkshopText');
            const hrs   = document.getElementById('liveWorkshopHours');

            if (badge) {
                badge.className = `inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider ${isOpen ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/40' : 'bg-rose-500/15 text-rose-300 border border-rose-500/40'}`;
            }
            if (dot) {
                dot.className = `w-2 h-2 rounded-full ${isOpen ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400'}`;
            }
            if (txt) txt.textContent = label;
            if (hrs && ws.jadwal_text) {
                hrs.textContent = `${ws.jadwal_text} • Batas Masuk ${ws.last_entry_time || '16:30'}`;
            }

            const sideText = document.getElementById('shopStatusText');
            const sideInd  = document.getElementById('shopStatusIndicator');
            if (sideText) {
                sideText.innerText = isOpen ? 'BUKA' : 'TUTUP';
                sideText.className = isOpen ? 'text-xs font-black text-emerald-400' : 'text-xs font-black text-red-400';
            }
            if (sideInd) {
                sideInd.className = isOpen
                    ? 'w-2.5 h-2.5 rounded-full bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.8)] animate-pulse'
                    : 'w-2.5 h-2.5 rounded-full bg-red-500 shadow-[0_0_8px_rgba(239,68,68,0.8)] animate-pulse';
            }
        }

        if (quest) {
            const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
            setTxt('questInProgressCount', quest.in_progress ?? 0);
            setTxt('questHoldCount', quest.hold_queue ?? 0);
            setTxt('questReadyCount', quest.ready_to_pay ?? 0);
            setTxt('questSosCount', quest.sos ?? 0);
            setTxt('tabAllCount', quest.semua ?? 0);

            const totalAll = Number(quest.semua || 0);
            const activeQuotaCap = Number((quota?.servis_max || liveQuotaData?.servis_max || 0)) + Number((quota?.kombo_max || liveQuotaData?.kombo_max || 0));
            const targetHarian = activeQuotaCap > 0 ? activeQuotaCap : 20;
            const pct = totalAll > 0 ? Math.min(100, Math.round((totalAll / targetHarian) * 100)) : 0;

            setTxt('xpCurrentCount', totalAll);
            setTxt('xpTargetLabel', `/ ${targetHarian} Unit (${pct}%)`);
            const xpBar = document.getElementById('xpProgressBar');
            if (xpBar) xpBar.style.width = pct + '%';
        }
    }

    function toggleMarketDrawer() {
        playClickSound();
        const drawer  = document.getElementById('marketTelemetryDrawer');
        const btnText = document.getElementById('toggleMarketBtnText');
        const chevron = document.getElementById('toggleMarketChevron');
        const btn     = document.getElementById('toggleMarketBtn');

        isMarketDrawerOpen = !isMarketDrawerOpen;

        if (isMarketDrawerOpen) {
            drawer.classList.remove('hidden');
            btnText.textContent = 'TUTUP PANEL GRAFIK';
            chevron.classList.add('rotate-180');
            btn.className = 'w-full lg:w-auto px-5 py-3 rounded-2xl bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-cyan-500/40 text-xs font-black uppercase tracking-wider flex items-center justify-center gap-2.5 cursor-pointer transition-all shrink-0';

            renderAllMarketCharts();
            setTimeout(() => {
                drawer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }, 60);
        } else {
            drawer.classList.add('hidden');
            btnText.textContent = 'BUKA GRAFIK & ANALITIK BENGKEL';
            chevron.classList.remove('rotate-180');
            btn.className = 'w-full lg:w-auto px-5 py-3 rounded-2xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-black uppercase tracking-wider flex items-center justify-center gap-2.5 cursor-pointer shadow-[0_0_20px_rgba(6,182,212,0.3)] transition-all shrink-0';
        }
    }

    function formatRupiah(amount) {
        const num = Math.round(Number(amount || 0));
        return 'Rp ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function formatCompactRupiah(amount) {
        const num = Number(amount || 0);
        if (num >= 1000000) return 'Rp ' + (num / 1000000).toFixed(1).replace('.0', '') + ' jt';
        if (num >= 1000) return 'Rp ' + Math.round(num / 1000) + ' rb';
        return 'Rp ' + num;
    }

    function applyDeltaBadge(el, diff, suffix = '') {
        if (!el) return;
        if (diff > 0) {
            el.textContent = '▲ +' + diff + suffix;
            el.className = 'px-2.5 py-1 rounded-lg text-xs font-black bg-emerald-500/20 text-emerald-200 border border-emerald-500/30';
        } else if (diff < 0) {
            el.textContent = '▼ ' + diff + suffix;
            el.className = 'px-2.5 py-1 rounded-lg text-xs font-black bg-rose-500/20 text-rose-200 border border-rose-500/30';
        } else {
            el.textContent = '• 0' + suffix;
            el.className = 'px-2.5 py-1 rounded-lg text-xs font-black bg-slate-800 text-slate-300 border border-slate-700';
        }
    }

    function setMarketRange(days, btnEl) {
        playClickSound();
        activeRangeDays = days;
        document.querySelectorAll('.market-range-btn').forEach(btn => {
            btn.className = 'market-range-btn px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-bold uppercase tracking-wider cursor-pointer transition-all';
        });
        if (btnEl) {
            btnEl.className = 'market-range-btn px-3.5 py-1.5 rounded-xl bg-cyan-500 text-slate-950 text-xs font-black uppercase tracking-wider cursor-pointer transition-all';
        }
        renderAllMarketCharts();
    }

    let isFetchingMarket = false;
    async function refreshMarketData(manual = false) {
        if (isFetchingMarket) return;
        isFetchingMarket = true;
        if (manual) playClickSound();
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('market_feed', '1');
            const res = await fetch(url.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const payload = await res.json();
            if (payload) {
                if (payload.quota || payload.workshop_status || payload.quest) {
                    updateQuotaAndStatusUI(payload.quota, payload.workshop_status, payload.quest);
                }
                if (payload.market) {
                    marketData = payload.market;
                    const syncEl = document.getElementById('marketLastSyncText');
                    if (syncEl && payload.updated_at) {
                        syncEl.textContent = 'DIPERBARUI: ' + payload.updated_at + ' WIB';
                    }
                    updateMiniSummaryBar();
                    if (isMarketDrawerOpen) {
                        renderAllMarketCharts();
                    }
                }
            }
        } catch (e) {
        } finally {
            isFetchingMarket = false;
        }
    }

    function updateMiniSummaryBar() {
        const allDays = Array.isArray(marketData.days) ? marketData.days : [];
        const today = marketData.today || (allDays.length ? allDays[allDays.length - 1] : {});

        const cuciToday   = Number(today.cuci_booked || 0);
        const servisToday = Number(today.servis_booked || 0);
        const komboToday  = Number(today.kombo_booked || 0);
        const revToday    = Number(today.revenue || 0);

        const miniCuci   = document.getElementById('miniCuciCount');
        const miniServis = document.getElementById('miniServisCount');
        const miniKombo  = document.getElementById('miniKomboCount');
        const miniOmzet  = document.getElementById('miniOmzetCount');

        if (miniCuci) miniCuci.textContent = cuciToday;
        if (miniServis) miniServis.textContent = servisToday;
        if (miniKombo) miniKombo.textContent = komboToday;
        if (miniOmzet) miniOmzet.textContent = formatRupiah(revToday);
    }

    function upsertSingleServiceChart(canvasId, existingChart, labels, bookedData, paidData, strokeColor, fillColor) {
        const canvasEl = document.getElementById(canvasId);
        if (!canvasEl || typeof Chart === 'undefined') return existingChart;

        if (existingChart) {
            existingChart.data.labels = labels;
            existingChart.data.datasets[0].data = bookedData;
            existingChart.data.datasets[1].data = paidData;
            existingChart.update('none');
            return existingChart;
        }

        return new Chart(canvasEl.getContext('2d'), {
            type: 'line',
            data: {
                labels,
                datasets: [
                    {
                        label: 'Unit Masuk',
                        data: bookedData,
                        borderColor: strokeColor,
                        backgroundColor: fillColor,
                        borderWidth: 2.5,
                        tension: 0.22,
                        fill: true,
                        pointRadius: 3.5,
                        pointHoverRadius: 6,
                        pointBackgroundColor: strokeColor
                    },
                    {
                        label: 'Unit Lunas',
                        data: paidData,
                        borderColor: '#34d399',
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        borderDash: [4, 4],
                        tension: 0.22,
                        fill: false,
                        pointRadius: 2.5,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#34d399'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        display: true,
                        labels: { color: '#cbd5e1', boxWidth: 12, font: { weight: 'bold', size: 11 } }
                    },
                    tooltip: {
                        backgroundColor: '#020617',
                        borderColor: '#334155',
                        borderWidth: 1,
                        titleColor: '#f8fafc',
                        bodyColor: '#e2e8f0',
                        callbacks: {
                            label: ctx => ` ${ctx.dataset.label}: ${ctx.parsed.y} Unit`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(148, 163, 184, 0.08)' },
                        ticks: { color: '#cbd5e1', font: { size: 11 } }
                    },
                    y: {
                        min: 0,
                        beginAtZero: true,
                        grid: { color: 'rgba(148, 163, 184, 0.08)' },
                        ticks: {
                            precision: 0,
                            color: '#cbd5e1',
                            font: { size: 11 },
                            callback: v => v + ' u'
                        }
                    }
                }
            }
        });
    }

    function renderAllMarketCharts() {
        updateMiniSummaryBar();

        const allDays = Array.isArray(marketData.days) ? marketData.days : [];
        if (allDays.length === 0) return;

        const sliceDays = allDays.slice(-activeRangeDays);
        const today     = marketData.today || allDays[allDays.length - 1];
        const yesterday = marketData.yesterday || (allDays.length >= 2 ? allDays[allDays.length - 2] : today);

        const cuciToday   = Number(today.cuci_booked || 0);
        const servisToday = Number(today.servis_booked || 0);
        const komboToday  = Number(today.kombo_booked || 0);

        const cuciDiff   = cuciToday - Number(yesterday.cuci_booked || 0);
        const servisDiff = servisToday - Number(yesterday.servis_booked || 0);
        const komboDiff  = komboToday - Number(yesterday.kombo_booked || 0);

        document.getElementById('tickerCuciVal').textContent   = cuciToday;
        document.getElementById('tickerServisVal').textContent = servisToday;
        document.getElementById('tickerKomboVal').textContent  = komboToday;

        applyDeltaBadge(document.getElementById('tickerCuciDelta'), cuciDiff);
        applyDeltaBadge(document.getElementById('tickerServisDelta'), servisDiff);
        applyDeltaBadge(document.getElementById('tickerKomboDelta'), komboDiff);

        applyDeltaBadge(document.getElementById('cardCuciDelta'), cuciDiff, ' hr ini');
        applyDeltaBadge(document.getElementById('cardServisDelta'), servisDiff, ' hr ini');
        applyDeltaBadge(document.getElementById('cardKomboDelta'), komboDiff, ' hr ini');

        const revToday = Number(today.revenue || 0);
        const revYest  = Number(yesterday.revenue || 0);
        document.getElementById('tickerRevenueVal').textContent = formatRupiah(revToday);

        let revPct = 0;
        if (revYest > 0) {
            revPct = Math.round(((revToday - revYest) / revYest) * 100);
        } else if (revToday > 0) {
            revPct = 100;
        }
        applyDeltaBadge(document.getElementById('tickerRevenueDelta'), revPct, '%');

        const todayBooked = Number(today.total_booked || 0);
        const todayPaid   = Number(today.total_paid || 0);
        const todayRatio  = todayBooked > 0 ? Math.round((todayPaid / todayBooked) * 100) : 0;
        document.getElementById('tickerPaidRatioVal').textContent = todayPaid + '/' + todayBooked + ' (' + todayRatio + '%)';

        let sumCuciBooked = 0, sumServisBooked = 0, sumKomboBooked = 0;
        let sumCuciPaid = 0, sumServisPaid = 0, sumKomboPaid = 0;
        let sumRevCuci = 0, sumRevServis = 0, sumRevKombo = 0;
        let sumRevenue = 0, peakRevenue = 0, peakDateLabel = '-';

        const sessionTotals = { '08-10': 0, '10-12': 0, '12-14': 0, '14-16': 0, '16-18': 0 };

        const labels           = [];
        const cuciSeries       = [];
        const servisSeries     = [];
        const komboSeries      = [];
        const cuciPaidSeries   = [];
        const servisPaidSeries = [];
        const komboPaidSeries  = [];
        const revSeries        = [];
        const movingAvgSeries  = [];

        sliceDays.forEach((d, idx) => {
            labels.push(d.label);
            const cb = Number(d.cuci_booked || 0);
            const sb = Number(d.servis_booked || 0);
            const kb = Number(d.kombo_booked || 0);

            const cp = Number(d.cuci_paid || 0);
            const sp = Number(d.servis_paid || 0);
            const kp = Number(d.kombo_paid || 0);

            const rv = Number(d.revenue || 0);

            cuciSeries.push(cb);
            servisSeries.push(sb);
            komboSeries.push(kb);

            cuciPaidSeries.push(cp);
            servisPaidSeries.push(sp);
            komboPaidSeries.push(kp);

            revSeries.push(rv);

            const subSlice = revSeries.slice(0, idx + 1);
            const runningAvg = Math.round(subSlice.reduce((a, b) => a + b, 0) / subSlice.length);
            movingAvgSeries.push(runningAvg);

            if (d.sessions) {
                Object.keys(sessionTotals).forEach(slot => {
                    sessionTotals[slot] += Number(d.sessions[slot] || 0);
                });
            }

            sumCuciBooked   += cb;
            sumServisBooked += sb;
            sumKomboBooked  += kb;

            sumCuciPaid   += cp;
            sumServisPaid += sp;
            sumKomboPaid  += kp;

            sumRevCuci   += Number(d.revenue_cuci || 0);
            sumRevServis += Number(d.revenue_servis || 0);
            sumRevKombo  += Number(d.revenue_kombo || 0);

            sumRevenue += rv;
            if (rv >= peakRevenue) {
                peakRevenue = rv;
                peakDateLabel = d.label;
            }
        });

        const avgRevenue = sliceDays.length > 0 ? Math.round(sumRevenue / sliceDays.length) : 0;
        const totalPaidAll = sumCuciPaid + sumServisPaid + sumKomboPaid;

        const avgTicketSize = totalPaidAll > 0 ? Math.round(sumRevenue / totalPaidAll) : 0;
        document.getElementById('avgTicketSizeVal').textContent = formatRupiah(avgTicketSize);

        const shareCuci   = sumRevenue > 0 ? Math.round((sumRevCuci / sumRevenue) * 100) : 0;
        const shareServis = sumRevenue > 0 ? Math.round((sumRevServis / sumRevenue) * 100) : 0;
        const shareKombo  = sumRevenue > 0 ? Math.max(0, 100 - shareCuci - shareServis) : 0;
        document.getElementById('valueShareText').textContent = sumRevenue > 0
            ? `Cuci ${shareCuci}% • Servis ${shareServis}% • Kombo ${shareKombo}%`
            : 'Cuci 0% • Servis 0% • Kombo 0%';

        const pipeUnits = Number(marketData.pipeline_units || 0);
        const pipeVal   = Number(marketData.pipeline_value || 0);
        document.getElementById('pipelineValueVal').innerHTML = `${formatRupiah(pipeVal)} <span class="text-xs font-bold text-slate-300">(${pipeUnits} unit)</span>`;

        document.getElementById('periodTotalCuci').textContent   = sumCuciBooked + ' Unit';
        document.getElementById('periodTotalServis').textContent = sumServisBooked + ' Unit';
        document.getElementById('periodTotalKombo').textContent  = sumKomboBooked + ' Unit';

        document.getElementById('singleCuciCountText').textContent   = `${sumCuciBooked} / ${sumCuciPaid} Unit`;
        document.getElementById('singleCuciRevText').textContent     = formatRupiah(sumRevCuci);

        document.getElementById('singleServisCountText').textContent = `${sumServisBooked} / ${sumServisPaid} Unit`;
        document.getElementById('singleServisRevText').textContent   = formatRupiah(sumRevServis);

        document.getElementById('singleKomboCountText').textContent  = `${sumKomboBooked} / ${sumKomboPaid} Unit`;
        document.getElementById('singleKomboRevText').textContent    = formatRupiah(sumRevKombo);

        document.getElementById('periodTotalRevenue').textContent = formatRupiah(sumRevenue);
        document.getElementById('periodAvgRevenue').textContent   = formatRupiah(avgRevenue);
        document.getElementById('periodPeakRevenue').textContent  = formatCompactRupiah(peakRevenue) + ' (' + peakDateLabel + ')';

        const ranking = [
            { name: 'CUCI KENDARAAN', short: 'CUCI', count: sumCuciBooked, paid: sumCuciPaid },
            { name: 'SERVIS MESIN', short: 'SERVIS', count: sumServisBooked, paid: sumServisPaid },
            { name: 'PAKET KOMBO', short: 'KOMBO', count: sumKomboBooked, paid: sumKomboPaid }
        ].sort((a, b) => b.count - a.count);

        const topService = ranking[0];
        const lowService = ranking[ranking.length - 1];

        document.getElementById('tickerFavoriteBadge').textContent = topService.count > 0 ? ('★ TOP: ' + topService.short) : 'TOP: BELUM ADA';
        document.getElementById('favoriteServicePill').textContent = topService.count > 0
            ? ('★ TERLARIS (' + activeRangeDays + 'H): ' + topService.name + ' (' + topService.count + ' UNIT)')
            : '★ TERLARIS: MENUNGGU DATA';

        const revTrendEl = document.getElementById('revenueTrendBadge');
        const marketStatusPill = document.getElementById('marketTrendStatusPill');
        if (revToday >= avgRevenue && revToday > 0) {
            revTrendEl.textContent = '▲ DI ATAS RATA-RATA';
            revTrendEl.className = 'px-3 py-1 rounded-xl bg-emerald-500/15 border border-emerald-400/40 text-xs font-black text-emerald-200 uppercase shrink-0';
            if (marketStatusPill) {
                marketStatusPill.textContent = 'STATUS TREN: ▲ NAIK (DI ATAS RATA-RATA)';
                marketStatusPill.className = 'px-3 py-1 rounded-lg bg-emerald-500/15 text-emerald-200 border border-emerald-500/30 font-black uppercase';
            }
        } else {
            revTrendEl.textContent = '• KEJAR RATA-RATA HARIAN';
            revTrendEl.className = 'px-3 py-1 rounded-xl bg-amber-500/15 border border-amber-400/40 text-xs font-black text-amber-200 uppercase shrink-0';
            if (marketStatusPill) {
                marketStatusPill.textContent = 'STATUS TREN: • STABIL / DORONG TARGET';
                marketStatusPill.className = 'px-3 py-1 rounded-lg bg-amber-500/15 text-amber-200 border border-amber-500/30 font-black uppercase';
            }
        }

        const pctCuci   = sumCuciBooked > 0 ? Math.round((sumCuciPaid / sumCuciBooked) * 100) : 0;
        const pctServis = sumServisBooked > 0 ? Math.round((sumServisPaid / sumServisBooked) * 100) : 0;
        const pctKombo  = sumKomboBooked > 0 ? Math.round((sumKomboPaid / sumKomboBooked) * 100) : 0;

        document.getElementById('convCuciText').textContent   = `${sumCuciPaid}/${sumCuciBooked} (${pctCuci}%)`;
        document.getElementById('convServisText').textContent = `${sumServisPaid}/${sumServisBooked} (${pctServis}%)`;
        document.getElementById('convKomboText').textContent  = `${sumKomboPaid}/${sumKomboBooked} (${pctKombo}%)`;

        const sessionLabels = ['08:00-10:00', '10:00-12:00', '12:00-14:00', '14:00-16:00', '16:00-18:00'];
        const sessionValues = [
            sessionTotals['08-10'],
            sessionTotals['10-12'],
            sessionTotals['12-14'],
            sessionTotals['14-16'],
            sessionTotals['16-18']
        ];
        const maxSessionVal = Math.max(...sessionValues);
        const peakIdx = sessionValues.indexOf(maxSessionVal);
        document.getElementById('peakSessionBadge').textContent = maxSessionVal > 0
            ? `TERPADAT: ${sessionLabels[peakIdx]} (${maxSessionVal} UNIT)`
            : 'TERPADAT: BELUM ADA DATA';

        renderWorkshopInsights({
            activeRangeDays,
            topService,
            lowService,
            totalBookedPeriod: sumCuciBooked + sumServisBooked + sumKomboBooked,
            totalPaidPeriod: totalPaidAll
        });

        if (!isMarketDrawerOpen || typeof Chart === 'undefined') return;

        if (serviceChartInstance) {
            serviceChartInstance.data.labels = labels;
            serviceChartInstance.data.datasets[0].data = cuciSeries;
            serviceChartInstance.data.datasets[1].data = servisSeries;
            serviceChartInstance.data.datasets[2].data = komboSeries;
            serviceChartInstance.update('none');
        } else {
            const ctx1 = document.getElementById('serviceStockChart').getContext('2d');
            serviceChartInstance = new Chart(ctx1, {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        { label: 'Cuci', data: cuciSeries, borderColor: '#22d3ee', backgroundColor: 'rgba(34, 211, 238, 0.12)', borderWidth: 2.5, tension: 0.22, fill: true, pointRadius: 3.5, pointHoverRadius: 6, pointBackgroundColor: '#22d3ee' },
                        { label: 'Servis', data: servisSeries, borderColor: '#f59e0b', backgroundColor: 'rgba(245, 158, 11, 0.10)', borderWidth: 2.5, tension: 0.22, fill: true, pointRadius: 3.5, pointHoverRadius: 6, pointBackgroundColor: '#f59e0b' },
                        { label: 'Kombo', data: komboSeries, borderColor: '#e879f9', backgroundColor: 'rgba(232, 121, 249, 0.10)', borderWidth: 2.5, tension: 0.22, fill: true, pointRadius: 3.5, pointHoverRadius: 6, pointBackgroundColor: '#e879f9' }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { labels: { color: '#e2e8f0', font: { weight: 'bold', size: 11 } } },
                        tooltip: {
                            backgroundColor: '#020617',
                            borderColor: '#334155',
                            borderWidth: 1,
                            callbacks: { label: ctx => ` ${ctx.dataset.label}: ${ctx.parsed.y} Unit` }
                        }
                    },
                    scales: {
                        x: { grid: { color: 'rgba(148, 163, 184, 0.08)' }, ticks: { color: '#cbd5e1', font: { size: 11 } } },
                        y: { min: 0, beginAtZero: true, grid: { color: 'rgba(148, 163, 184, 0.08)' }, ticks: { precision: 0, color: '#cbd5e1', font: { size: 11 }, callback: v => v + ' unit' } }
                    }
                }
            });
        }

        if (revenueChartInstance) {
            revenueChartInstance.data.labels = labels;
            revenueChartInstance.data.datasets[0].data = revSeries;
            revenueChartInstance.data.datasets[1].data = movingAvgSeries;
            revenueChartInstance.update('none');
        } else {
            const ctx2 = document.getElementById('revenueStockChart').getContext('2d');
            revenueChartInstance = new Chart(ctx2, {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        { label: 'Omzet Harian (Rp)', data: revSeries, borderColor: '#34d399', backgroundColor: 'rgba(52, 211, 153, 0.16)', borderWidth: 3, tension: 0.22, fill: true, pointRadius: 4, pointHoverRadius: 7, pointBackgroundColor: '#10b981', pointBorderColor: '#ecfdf5', pointBorderWidth: 1.5 },
                        { label: 'Garis Rata-Rata', data: movingAvgSeries, borderColor: '#fbbf24', backgroundColor: 'transparent', borderWidth: 2, borderDash: [6, 4], tension: 0.25, fill: false, pointRadius: 0, pointHoverRadius: 5 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { labels: { color: '#e2e8f0', font: { weight: 'bold', size: 11 } } },
                        tooltip: {
                            backgroundColor: '#020617',
                            borderColor: '#059669',
                            borderWidth: 1,
                            callbacks: { label: ctx => ` ${ctx.dataset.label}: ` + formatRupiah(ctx.parsed.y) }
                        }
                    },
                    scales: {
                        x: { grid: { color: 'rgba(148, 163, 184, 0.08)' }, ticks: { color: '#cbd5e1', font: { size: 11 } } },
                        y: { min: 0, beginAtZero: true, grid: { color: 'rgba(148, 163, 184, 0.08)' }, ticks: { color: '#cbd5e1', font: { size: 11 }, callback: v => formatCompactRupiah(v) } }
                    }
                }
            });
        }

        cuciSingleChartInstance = upsertSingleServiceChart('cuciSingleChart', cuciSingleChartInstance, labels, cuciSeries, cuciPaidSeries, '#22d3ee', 'rgba(34, 211, 238, 0.15)');
        servisSingleChartInstance = upsertSingleServiceChart('servisSingleChart', servisSingleChartInstance, labels, servisSeries, servisPaidSeries, '#f59e0b', 'rgba(245, 158, 11, 0.15)');
        komboSingleChartInstance = upsertSingleServiceChart('komboSingleChart', komboSingleChartInstance, labels, komboSeries, komboPaidSeries, '#e879f9', 'rgba(232, 121, 249, 0.15)');

        if (bookingPaidChartInstance) {
            bookingPaidChartInstance.data.datasets[0].data = [sumCuciBooked, sumServisBooked, sumKomboBooked];
            bookingPaidChartInstance.data.datasets[1].data = [sumCuciPaid, sumServisPaid, sumKomboPaid];
            bookingPaidChartInstance.update('none');
        } else {
            const ctx3 = document.getElementById('bookingVsPaidChart').getContext('2d');
            bookingPaidChartInstance = new Chart(ctx3, {
                type: 'bar',
                data: {
                    labels: ['Cuci Kendaraan', 'Servis Mesin', 'Paket Kombo'],
                    datasets: [
                        { label: 'Unit Masuk', data: [sumCuciBooked, sumServisBooked, sumKomboBooked], backgroundColor: 'rgba(56, 189, 248, 0.75)', borderColor: '#38bdf8', borderWidth: 1.5, borderRadius: 8 },
                        { label: 'Sudah Lunas', data: [sumCuciPaid, sumServisPaid, sumKomboPaid], backgroundColor: 'rgba(16, 185, 129, 0.85)', borderColor: '#10b981', borderWidth: 1.5, borderRadius: 8 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: '#e2e8f0', font: { weight: 'bold', size: 11 } } },
                        tooltip: { backgroundColor: '#020617', borderColor: '#334155', borderWidth: 1, callbacks: { label: ctx => ` ${ctx.dataset.label}: ${ctx.parsed.y} Unit` } }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: '#f8fafc', font: { weight: 'bold', size: 11 } } },
                        y: { min: 0, beginAtZero: true, grid: { color: 'rgba(148, 163, 184, 0.08)' }, ticks: { precision: 0, color: '#cbd5e1', font: { size: 11 }, callback: v => v + ' unit' } }
                    }
                }
            });
        }

        const barColors = sessionValues.map(v => v === maxSessionVal && v > 0 ? 'rgba(245, 158, 11, 0.85)' : 'rgba(56, 189, 248, 0.55)');
        const barBorders = sessionValues.map(v => v === maxSessionVal && v > 0 ? '#f59e0b' : '#38bdf8');
        if (peakSessionChartInstance) {
            peakSessionChartInstance.data.datasets[0].data = sessionValues;
            peakSessionChartInstance.data.datasets[0].backgroundColor = barColors;
            peakSessionChartInstance.data.datasets[0].borderColor = barBorders;
            peakSessionChartInstance.update('none');
        } else {
            const ctx4 = document.getElementById('peakSessionChart').getContext('2d');
            peakSessionChartInstance = new Chart(ctx4, {
                type: 'bar',
                data: {
                    labels: sessionLabels,
                    datasets: [{ label: 'Kedatangan Unit', data: sessionValues, backgroundColor: barColors, borderColor: barBorders, borderWidth: 1.5, borderRadius: 8 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { backgroundColor: '#020617', borderColor: '#334155', borderWidth: 1, callbacks: { label: ctx => ` Total Kedatangan: ${ctx.parsed.y} Unit` } }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: '#e2e8f0', font: { size: 11 } } },
                        y: { min: 0, beginAtZero: true, grid: { color: 'rgba(148, 163, 184, 0.08)' }, ticks: { precision: 0, color: '#cbd5e1', font: { size: 11 }, callback: v => v + ' u' } }
                    }
                }
            });
        }
    }

    function renderWorkshopInsights(stats) {
        const container = document.getElementById('workshopInsightsContainer');
        if (!container) return;

        const unpaidGap = Math.max(0, stats.totalBookedPeriod - stats.totalPaidPeriod);

        const cards = [
            {
                badge: 'LAYANAN TERLARIS',
                badgeClass: 'text-amber-200 bg-amber-500/15 border-amber-400/30',
                title: stats.topService.count > 0
                    ? `${stats.topService.name} (${stats.topService.count} Unit)`
                    : 'Belum Ada Transaksi',
                desc: stats.topService.count > 0
                    ? `Layanan paling diminati dalam ${stats.activeRangeDays} hari terakhir. Pastikan stok dan area ${stats.topService.short} selalu siap.`
                    : 'Daftarkan transaksi walk-in atau booking untuk memantau layanan terlaris.'
            },
            {
                badge: 'PELUANG PENAWARAN',
                badgeClass: 'text-fuchsia-200 bg-fuchsia-500/15 border-fuchsia-400/30',
                title: `Tingkatkan ${stats.lowService.name}`,
                desc: `Permintaan ${stats.lowService.name} (${stats.lowService.count} unit) paling rendah. Tawarkan paket Kombo saat kendaraan masuk.`
            },
            {
                badge: 'STATUS PELUNASAN',
                badgeClass: unpaidGap > 0
                    ? 'text-cyan-200 bg-cyan-500/15 border-cyan-400/30'
                    : 'text-emerald-200 bg-emerald-500/15 border-emerald-400/30',
                title: unpaidGap > 0
                    ? `${unpaidGap} Unit Belum Lunas`
                    : '100% Unit Sudah Lunas',
                desc: unpaidGap > 0
                    ? `Dari ${stats.totalBookedPeriod} unit masuk, ${stats.totalPaidPeriod} sudah lunas. Pantau unit selesai agar segera diproses di kasir.`
                    : `Seluruh ${stats.totalPaidPeriod} unit dalam ${stats.activeRangeDays} hari terakhir telah selesai dibayar.`
            }
        ];

        container.innerHTML = cards.map(c => `
            <div class="p-3.5 rounded-xl bg-slate-950/90 border border-slate-800 space-y-1.5">
                <span class="inline-block px-2.5 py-0.5 rounded border text-xs font-black uppercase ${c.badgeClass}">
                    ${c.badge}
                </span>
                <p class="text-xs sm:text-sm font-black text-white pt-0.5">${c.title}</p>
                <p class="text-xs text-slate-300 leading-relaxed">${c.desc}</p>
            </div>
        `).join('');
    }

    function openDashTutorial() {
        playClickSound();
        const modal = document.getElementById('dashboardTutorialModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeDashTutorial() {
        playClickSound();
        const modal = document.getElementById('dashboardTutorialModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    let soundEnabled = localStorage.getItem('abg_sound_fx') !== 'off';
    function updateAudioBtnUI() {
        const txt = document.getElementById('audioToggleText');
        if (txt) txt.innerText = soundEnabled ? 'SUARA: ON' : 'SUARA: OFF';
    }
    updateAudioBtnUI();

    function toggleAudioFx() {
        soundEnabled = !soundEnabled;
        localStorage.setItem('abg_sound_fx', soundEnabled ? 'on' : 'off');
        updateAudioBtnUI();
        if (soundEnabled) playClickSound();
    }

    let sharedAudioCtx = null;
    function playClickSound() {
        if (!soundEnabled) return;
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            if (!sharedAudioCtx) sharedAudioCtx = new AudioCtx();
            if (sharedAudioCtx.state === 'suspended') sharedAudioCtx.resume();

            const osc = sharedAudioCtx.createOscillator();
            const gain = sharedAudioCtx.createGain();
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(600, sharedAudioCtx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(300, sharedAudioCtx.currentTime + 0.05);
            gain.gain.setValueAtTime(0.08, sharedAudioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, sharedAudioCtx.currentTime + 0.05);
            osc.connect(gain);
            gain.connect(sharedAudioCtx.destination);
            osc.start();
            osc.stop(sharedAudioCtx.currentTime + 0.06);
        } catch (e) {}
    }

    document.addEventListener('keydown', function (e) {
        if (e.altKey && (e.key === 'w' || e.key === 'W')) {
            e.preventDefault();
            playClickSound();
            const walkInLink = document.getElementById('btnShortcutWalkIn');
            if (walkInLink && walkInLink.href) {
                window.location.href = walkInLink.href;
            }
        }
    });

    const motivations = [
        "Sistem operasional aktif. Siap melayani kendaraan masuk.",
        "Kecepatan dan ketelitian tinggi menjaga kepuasan pelanggan.",
        "Pastikan data plat nomor dan keluhan unit tercatat lengkap.",
        "Tim mekanik bersiap di Pit. Segera validasi tiket check-in."
    ];
    let motIndex = Math.floor(Math.random() * motivations.length);
    let motChar = 0;
    const txtElement = document.getElementById('motivationalText');

    function typeWriter() {
        if (!txtElement) return;
        if (motChar === 0) txtElement.textContent = '';
        if (motChar < motivations[motIndex].length) {
            txtElement.textContent += motivations[motIndex].charAt(motChar);
            motChar++;
            setTimeout(typeWriter, 40);
        }
    }
    setTimeout(typeWriter, 400);

    document.addEventListener('DOMContentLoaded', () => {
        updateQuotaAndStatusUI(liveQuotaData, liveWorkshopData, null);
        updateMiniSummaryBar();

        setInterval(() => {
            if (!document.hidden) {
                refreshMarketData(false);
            }
        }, 15000);
    });

    let currentStatusFilter = 'Semua';
    function setStatusFilter(statusTarget, btnElement) {
        playClickSound();
        currentStatusFilter = statusTarget;
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.className = 'filter-btn px-3.5 py-1.5 rounded-lg text-xs font-bold text-slate-700 hover:text-slate-900 hover:bg-white/60 transition-all whitespace-nowrap cursor-pointer';
        });
        btnElement.className = 'filter-btn active px-3.5 py-1.5 rounded-lg text-xs font-black transition-all bg-white text-slate-900 shadow-xs whitespace-nowrap cursor-pointer';
        applyFilters();
    }

    function triggerFilterFromCard(statusTarget) {
        playClickSound();
        const targetBtn = document.querySelector(`.filter-btn[data-filter="${statusTarget}"]`);
        if (targetBtn) {
            setStatusFilter(statusTarget, targetBtn);
        }
        document.getElementById('ticketContainer').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function applyFilters() {
        const rows = document.querySelectorAll('.ticket-row');
        const searchInput = document.getElementById('ticketSearchInput');
        const keyword = searchInput ? searchInput.value.trim().toLowerCase() : '';
        let visibleCount = 0;

        rows.forEach(row => {
            const status = row.getAttribute('data-status');
            const haystack = row.getAttribute('data-search') || '';
            const matchStatus =
                currentStatusFilter === 'Semua' ||
                status === currentStatusFilter ||
                (currentStatusFilter === 'pending' && ['pending', 'checking', 'confirmed', 'checked_in', 'waiting_approval'].includes(status)) ||
                (currentStatusFilter === 'processing' && ['processing', 'in_progress', 'working'].includes(status)) ||
                (currentStatusFilter === 'completed' && ['completed', 'waiting_payment', 'paid', 'finished', 'ready'].includes(status)) ||
                (currentStatusFilter === 'cancelled' && ['cancelled', 'batal'].includes(status));

            const matchSearch = keyword === '' || haystack.includes(keyword);

            if (matchStatus && matchSearch) {
                row.style.display = 'flex';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });
        const emptyEl = document.getElementById('emptyState');
        if (emptyEl) {
            emptyEl.style.display = (visibleCount === 0 && rows.length > 0) ? 'block' : 'none';
        }
    }
</script>
