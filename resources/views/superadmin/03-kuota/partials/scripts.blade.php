<script>
    // Jam WIB Real-Time di Hero Header
    setInterval(() => {
        const el = document.getElementById('kuotaLiveClock');
        if (!el) return;
        const now = new Date();
        el.textContent = now.toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour12: false }).replace(/\./g, ':') + ' WIB';
    }, 1000);

    // Preset Kapasitas 1-Klik pada Form Aturan Global
    function applyGlobalQuotaPreset(servisVal, komboVal) {
        const sEl = document.getElementById('globalKuotaServisInput');
        const kEl = document.getElementById('globalKuotaKomboInput');
        if (sEl) sEl.value = servisVal;
        if (kEl) kEl.value = komboVal;
    }

    // Filter baris jadwal 14 hari ke depan
    function filterScheduleRows(mode, activeBtn) {
        document.querySelectorAll('.schedule-filter-btn').forEach(btn => {
            btn.classList.remove('bg-slate-900', 'text-amber-300');
            btn.classList.add('bg-slate-100', 'text-slate-700');
        });
        if (activeBtn) {
            activeBtn.classList.remove('bg-slate-100', 'text-slate-700');
            activeBtn.classList.add('bg-slate-900', 'text-amber-300');
        }

        document.querySelectorAll('.schedule-row').forEach(row => {
            const st = row.getAttribute('data-status');
            const isCustom = row.getAttribute('data-custom') === '1';
            let show = true;
            if (mode === 'open') show = (st === 'open');
            if (mode === 'closed') show = (st === 'closed');
            if (mode === 'custom') show = isCustom;
            row.classList.toggle('hidden', !show);
        });
    }

    // Isi otomatis tanggal hari ini ke form override
    function fillTodayToOverrideForm() {
        const tInput = document.getElementById('overrideTanggalInput');
        const sInput = document.getElementById('overrideServisInput');
        const kInput = document.getElementById('overrideKomboInput');
        const yRadio = document.getElementById('overrideOpenYes');
        if (tInput) tInput.value = @json($todayQuota['tanggal']);
        if (sInput) sInput.value = {{ (int) $todayQuota['kuota_servis'] }};
        if (kInput) kInput.value = {{ (int) $todayQuota['kuota_kombo'] }};
        if (yRadio) yRadio.checked = true;
        if (typeof checkHolidayBookingImpact === 'function') {
            checkHolidayBookingImpact(@json($todayQuota['tanggal']), @json($todayQuota['tanggal']));
        }
    }

    // Buka drawer override & isi form otomatis dari tombol pada tabel jadwal 14 hari
    function editQuotaDate(tanggal, kuotaServis, kuotaKombo, isOpen, catatan = '') {
        if (typeof openKuotaDrawer === 'function') {
            openKuotaDrawer('override');
        }

        const tInput = document.getElementById('overrideTanggalInput');
        const sInput = document.getElementById('overrideServisInput');
        const kInput = document.getElementById('overrideKomboInput');
        const cInput = document.getElementById('overrideCatatanInput');
        const yRadio = document.getElementById('overrideOpenYes');
        const nRadio = document.getElementById('overrideOpenNo');

        if (tInput) tInput.value = tanggal;
        if (sInput) sInput.value = kuotaServis;
        if (kInput) kInput.value = kuotaKombo;
        if (cInput) cInput.value = catatan || '';
        if (isOpen && yRadio) yRadio.checked = true;
        if (!isOpen && nRadio) nRadio.checked = true;

        if (typeof checkHolidayBookingImpact === 'function') {
            checkHolidayBookingImpact(tanggal, tanggal);
        }
    }

    // Live Auto-Sync 5 Detik untuk KPI Kuota Hari Ini (sinkron dengan Kasir & Pelanggan)
    async function pollKuotaLiveStatus() {
        try {
            const url = @json(route('superadmin.kuota.live_status')) + '?date=' + encodeURIComponent(@json($todayQuota['tanggal'])) + '&bulan=' + encodeURIComponent(@json($selectedMonth ?? now('Asia/Jakarta')->format('Y-m')));
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (!data.ok || !data.quota) return;

            const q = data.quota;
            const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };

            setTxt('kpiServisUsed', q.terpakai_servis);
            setTxt('kpiServisQuota', q.kuota_servis);
            setTxt('kpiServisSisa', `Sisa Real-Time: ${q.sisa_servis} Slot`);
            setTxt('kpiServisPct', `${q.persen_servis}%`);
            const sBar = document.getElementById('kpiServisBar');
            if (sBar) sBar.style.width = `${q.persen_servis}%`;

            setTxt('kpiKomboUsed', q.terpakai_kombo);
            setTxt('kpiKomboQuota', q.kuota_kombo);
            setTxt('kpiKomboSisa', `Sisa Real-Time: ${q.sisa_kombo} Slot`);
            setTxt('kpiKomboPct', `${q.persen_kombo}%`);
            const kBar = document.getElementById('kpiKomboBar');
            if (kBar) kBar.style.width = `${q.persen_kombo}%`;

            setTxt('kpiCuciUsed', q.terpakai_cuci);
            setTxt('kpiCuciR4', q.cuci_roda_4 ?? 0);
            setTxt('kpiCuciR2', q.cuci_roda_2 ?? 0);

            setTxt('kpiWorkshopStatusBadge', q.is_open ? 'BUKA' : 'LIBUR');
            setTxt('kpiWorkshopStatusText', q.is_open ? 'OPERASIONAL AKTIF' : 'BENGKEL LIBUR');
            setTxt('kpiWorkshopStatusNote', q.catatan || ('Aturan: ' + (q.rule_source || 'STANDAR GLOBAL')));
        } catch (e) {
            // Abaikan error jaringan sementara
        }
    }
    setInterval(pollKuotaLiveStatus, 5000);

    async function fetchAndOpenHistoryDate(dateStr) {
        try {
            const url = @json(route('superadmin.kuota.history_detail')) + '?date=' + encodeURIComponent(dateStr);
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (data.ok && data.report) {
                renderReportIntoModal(data.report);
            }
        } catch (e) {
            alert('Gagal memuat detail kondisi bengkel pada tanggal tersebut.');
        }
    }

    function renderReportIntoModal(rep) {
        const modal = document.getElementById('historyDetailModal');
        if (!modal) return;
        if (!rep.available) {
            alert(rep.message || 'Data tanggal ini belum tersedia.');
            return;
        }
        const q = rep.quota || {};
        const s = rep.summary || {};

        document.getElementById('modalArchiveBadge').textContent   = rep.archive_badge || 'REKAP HARIAN';
        document.getElementById('modalPolicyBadge').textContent    = q.rule_source || 'STANDAR GLOBAL';
        document.getElementById('modalDateTitle').textContent      = 'Rincian Operasional — ' + (rep.hari_label || rep.tanggal);
        document.getElementById('modalDateNote').textContent       = q.catatan || 'Operasional bengkel tercatat real-time.';
        document.getElementById('modalConditionTitle').textContent = s.kondisi_label || '-';
        document.getElementById('modalConditionDesc').textContent  = s.kondisi_desc || '-';
        document.getElementById('modalUtilPit').textContent        = (s.utilisasi_pit || 0) + '%';
        document.getElementById('modalServisStat').textContent     = `${q.terpakai_servis || 0} / ${q.kuota_servis || 0} (Sisa ${q.sisa_servis || 0})`;
        document.getElementById('modalKomboStat').textContent      = `${q.terpakai_kombo || 0} / ${q.kuota_kombo || 0} (Sisa ${q.sisa_kombo || 0})`;
        document.getElementById('modalCuciStat').textContent       = `${q.terpakai_cuci || 0} Unit (∞)`;
        document.getElementById('modalRevenueStat').textContent    = 'Rp ' + Number(s.omzet_lunas || 0).toLocaleString('id-ID');

        const units = Array.isArray(rep.units) ? rep.units : [];
        const tbody = document.getElementById('modalUnitsTableBody');
        tbody.innerHTML = units.length === 0
            ? `<tr><td colspan="6" class="py-6 text-center text-xs text-slate-400">Tidak ada transaksi tercatat pada tanggal ini.</td></tr>`
            : units.map(u => `
                <tr class="${u.is_batal ? 'bg-rose-50/40 text-slate-400' : ''}">
                    <td class="py-2.5 px-3 font-mono"><span class="font-bold text-slate-900">${u.kode}</span><span class="block text-[10px] text-slate-400">${u.jam} WIB</span></td>
                    <td class="py-2.5 px-3"><span class="font-mono font-bold text-slate-900">${u.plat}</span><span class="block text-[11px] text-slate-600">${u.kendaraan}</span></td>
                    <td class="py-2.5 px-3 font-bold text-slate-800">${u.layanan}</td>
                    <td class="py-2.5 px-3 text-slate-600">${u.sumber}</td>
                    <td class="py-2.5 px-3 font-mono text-[10px] font-extrabold ${u.is_batal ? 'text-rose-600' : 'text-emerald-700'}">${u.status}</td>
                    <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-800">Rp ${Number(u.nominal || 0).toLocaleString('id-ID')}</td>
                </tr>
            `).join('');

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeHistoryModal() {
        const modal = document.getElementById('historyDetailModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
