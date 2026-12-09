@extends('layouts.superadmin')

@section('title', '02. Monitoring Aktivitas Live')

@section('tutorial_title', '02. Monitoring Aktivitas — Radar Pit, Wash & SPK Live')
@section('tutorial_body')
    <p><strong>Halaman 02. Monitoring Aktivitas</strong> memantau seluruh pergerakan unit kendaraan di lantai bengkel secara <strong class="text-emerald-700">Real-Time Auto-Sync (5 Detik)</strong>.</p>
    <ul class="list-disc pl-4 space-y-1.5 text-slate-700">
        <li><strong class="text-indigo-700">Kendali Jam Operasional & Sesi:</strong> Klik tombol <em>Atur Jam & Sesi</em> untuk mengatur jam buka/tutup otomatis, jeda ISHOMA, serta generator sesi booking pelanggan.</li>
        <li><strong class="text-blue-700">Radar 4 Pit Hoist & 4 Wash Bay Interaktif:</strong> Klik <em>+ Masukkan Unit</em> pada slot kosong untuk menugaskan antrean ke bay, atau klik <em>Hold Part / Selesai ✓</em> langsung dari kartu bay.</li>
        <li><strong class="text-amber-700">Master Template Kertas SPK:</strong> Klik <em>Template Kertas SPK</em> untuk meninjau & mengubah format kertas SPK A4 yang tersinkron ke Kasir & Scan OCR POS.</li>
        <li><strong class="text-rose-700">Pusat Eskalasi S.O.S Kasir:</strong> Tiket darurat dari Kasir muncul otomatis di bagian atas untuk langsung diputuskan Owner.</li>
    </ul>
@endsection

@section('content')
    {{-- ===================================================================== --}}
    {{-- FLOATING TOAST NOTIFICATION (INSTANT FEEDBACK TANPA RELOAD)           --}}
    {{-- ===================================================================== --}}
    <div id="monToastContainer" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none max-w-sm w-full px-4 sm:px-0"></div>

    {{-- ===================================================================== --}}
    {{-- HERO COMMAND HEADER — PURE WHITE BANNER & LOGO TAJAM (MODULE 02)      --}}
    {{-- ===================================================================== --}}
    <div class="lux-card rounded-2xl p-5 sm:p-6 mb-4 bg-white border border-slate-200/90 shadow-sm relative overflow-hidden">
        <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-gradient-to-b from-cyan-500 via-teal-500 to-blue-600"></div>
        <div class="absolute right-0 top-0 bottom-0 w-72 bg-gradient-to-l from-cyan-50/70 via-teal-50/30 to-transparent pointer-events-none"></div>

        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 relative z-10">
            <div class="flex items-center gap-4 min-w-0">
                {{-- Emblem Logo Bengkel 64x64px Terkunci Presisi --}}
                <div class="w-16 h-16 rounded-2xl bg-white p-1.5 flex items-center justify-center shadow-sm ring-2 ring-amber-400 shrink-0 overflow-hidden">
                    <img src="{{ asset('images/Logo Bengkel.png') }}"
                         alt="Logo Resmi Auto Barito Garage"
                         class="w-12 h-12 object-contain contrast-[1.06]">
                </div>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-mono font-extrabold uppercase tracking-widest">
                        <span class="px-2.5 py-0.5 rounded-md bg-gradient-to-r from-teal-600 to-cyan-600 text-white font-black shadow-xs">MODULE 02</span>
                        <span class="text-slate-300">•</span>
                        <span class="text-teal-700 truncate">LIVE FLOOR RADAR • PIT, WASH & SPK OPERATIONS</span>
                    </div>
                    <h1 class="font-hud text-xl sm:text-2xl lg:text-3xl font-bold text-slate-900 tracking-wide mt-1 uppercase truncate">
                        Monitoring Aktivitas Live
                    </h1>
                    <p class="text-xs text-slate-600 mt-0.5 font-medium truncate">
                        Kendali real-time 4 Pit Hoist Mekanikal, 4 Jalur Cuci, jadwal operasional otomatis, & standar kertas SPK.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                {{-- Live Real-Time Telemetry Pill --}}
                <div class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-emerald-50 border border-emerald-300 text-xs font-extrabold shadow-xs">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-500 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-600"></span>
                    </span>
                    <span class="font-mono text-emerald-700 tracking-wider">LIVE 5S</span>
                    <span class="text-emerald-300">|</span>
                    <span id="monLiveTime" class="font-mono text-[11px] text-slate-900">{{ now('Asia/Jakarta')->format('H:i:s') }} WIB</span>
                </div>

                {{-- Tombol Buka Command Drawer Jam Operasional --}}
                <button type="button" onclick="openOperatingHoursDrawer()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-indigo-700 text-amber-300 hover:text-white text-xs font-black shadow-md transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Atur Jam & Sesi</span>
                </button>

                {{-- Tombol Master Template Kertas SPK --}}
                <button type="button" onclick="openMasterSpkModal()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-orange-500 text-slate-950 text-xs font-black shadow-md shadow-amber-500/25 transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Template Kertas SPK</span>
                </button>

                <a href="{{ route('superadmin.kuota') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-gradient-to-r from-violet-600 to-purple-600 hover:from-violet-700 hover:to-purple-700 text-white text-xs font-extrabold shadow-md shadow-violet-600/20 transition">
                    <span>Kuota Harian</span>
                    <span>→</span>
                </a>
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- BAR STATUS OPERASIONAL INTERAKTIF + SLIDE-OVER COMMAND DRAWER         --}}
    {{-- ===================================================================== --}}
    @include('superadmin.02-monitoring.partials.operating-hours-panel')

    {{-- ===================================================================== --}}
    {{-- BARIS 1: 5 KARTU KPI BERWARNA TEGAS (VIBRANT ACCENT CARDS)            --}}
    {{-- ===================================================================== --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5 mb-5">
        <div class="lux-card rounded-2xl p-4 bg-gradient-to-br from-white via-white to-indigo-50/70 border-t-4 border-t-indigo-600 border border-indigo-100 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-indigo-700">Total Unit Aktif</span>
                <span class="w-6 h-6 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center font-mono text-[10px] font-black">ALL</span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span id="sumTotalAktif" class="font-hud text-3xl font-bold text-slate-900">{{ $summary['total_aktif'] }}</span>
                <span class="text-[11px] font-bold text-indigo-600">SPK Aktif</span>
            </div>
        </div>

        <div class="lux-card rounded-2xl p-4 bg-gradient-to-br from-white via-white to-sky-50/70 border-t-4 border-t-sky-500 border border-sky-100 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-sky-700">Sedang Dikerjakan</span>
                <span class="w-6 h-6 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center font-mono text-[10px] font-black">BAY</span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span id="sumSedangProses" class="font-hud text-3xl font-bold text-sky-700">{{ $summary['sedang_proses'] }}</span>
                <span class="text-[11px] font-bold text-sky-600">Di Pit/Wash</span>
            </div>
        </div>

        <div class="lux-card rounded-2xl p-4 bg-gradient-to-br from-white via-white to-amber-50/70 border-t-4 border-t-amber-500 border border-amber-100 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-amber-800">Menunggu Antrean</span>
                <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center font-mono text-[10px] font-black">QUE</span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span id="sumMenungguBay" class="font-hud text-3xl font-bold text-amber-700">{{ $summary['menunggu_bay'] }}</span>
                <span class="text-[11px] font-bold text-amber-600">Menunggu</span>
            </div>
        </div>

        <div class="lux-card rounded-2xl p-4 bg-gradient-to-br from-white via-white to-rose-50/70 border-t-4 border-t-rose-500 border border-rose-100 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-rose-700">Hold / Sparepart</span>
                <span class="w-6 h-6 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center font-mono text-[10px] font-black">HLD</span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span id="sumHoldPart" class="font-hud text-3xl font-bold text-rose-600">{{ $summary['hold_part'] }}</span>
                <span class="text-[11px] font-bold text-rose-600">Konfirmasi</span>
            </div>
        </div>

        <div class="lux-card rounded-2xl p-4 bg-gradient-to-br from-white via-white to-emerald-50/70 border-t-4 border-t-emerald-500 border border-emerald-100 shadow-xs col-span-2 sm:col-span-1">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-mono font-extrabold uppercase tracking-wider text-emerald-700">Selesai / Siap Bayar</span>
                <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center font-mono text-[10px] font-black">POS</span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span id="sumSiapBayar" class="font-hud text-3xl font-bold text-emerald-700">{{ $summary['siap_bayar'] }}</span>
                <span class="text-[11px] font-bold text-emerald-600">Ke Kasir</span>
            </div>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- PARTIAL 1: PUSAT ESKALASI S.O.S KASIR (CRIMSON ROSE PANEL)            --}}
    {{-- ===================================================================== --}}
    @include('superadmin.02-monitoring.partials.sos-panel')

    {{-- ===================================================================== --}}
    {{-- PARTIAL 2: RADAR 4 PIT HOIST (ROYAL BLUE) & 4 WASH BAY (AQUA TEAL)    --}}
    {{-- ===================================================================== --}}
    @include('superadmin.02-monitoring.partials.bay-telemetry')

    {{-- ===================================================================== --}}
    {{-- PARTIAL 3: TABEL RADAR ANTREAN & SPK AKTIF + MASTER TEMPLATE SPK      --}}
    {{-- ===================================================================== --}}
    @include('superadmin.02-monitoring.partials.spk-queue-table')
@endsection

@push('scripts')
<script>
    (function () {
        const liveEndpoint = "{{ route('superadmin.monitoring', ['live' => 1]) }}";
        const csrfToken    = "{{ csrf_token() }}";
        const CIRC         = 150.8;

        window.monActiveFilter = 'all';
        window.monSearchQuery  = '';
        window.latestBookings  = @json($formattedBookings ?? []);

        function esc(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        window.openSpkInspectorByKey = function (key) {
            const target = (window.latestBookings || []).find(
                b => String(b.id) === String(key) || String(b.spk_code) === String(key)
            );
            if (target && typeof window.openSpkInspectorDrawer === 'function') {
                window.openSpkInspectorDrawer(target);
            }
        };

        window.showMonToast = function (message, isError = false) {
            const container = document.getElementById('monToastContainer');
            if (!container) return;
            const toast = document.createElement('div');
            toast.className = `pointer-events-auto px-4 py-3 rounded-xl shadow-xl border text-xs font-extrabold flex items-center justify-between gap-3 transition-all ${
                isError
                    ? 'bg-rose-600 text-white border-rose-400'
                    : 'bg-slate-900 text-amber-300 border-amber-400/60'
            }`;
            toast.innerHTML = `<span>${esc(message)}</span><button type="button" class="text-white/80 hover:text-white cursor-pointer" onclick="this.parentElement.remove()">✕</button>`;
            container.appendChild(toast);
            setTimeout(() => toast.remove(), 4500);
        };

        window.quickUpdateBookingStatus = async function (updateUrl, newStatus, reasonText) {
            try {
                const res = await fetch(updateUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        status: newStatus,
                        alasan_override: reasonText
                    })
                });
                const data = await res.json();
                if (!res.ok) {
                    window.showMonToast(data.message || 'Gagal memperbarui status SPK.', true);
                    return false;
                }
                window.showMonToast(data.message || 'Status SPK berhasil diperbarui.');
                await window.syncMonitoringRealtime();
                return true;
            } catch (e) {
                window.showMonToast('Koneksi terganggu saat mengirim pembaruan.', true);
                return false;
            }
        };

        function getLayananBadge(layanan) {
            const v = String(layanan ?? '').toLowerCase();
            if (v.includes('kombo') || v.includes('combo')) return 'bg-purple-50 text-purple-700 border-purple-200';
            if (v.includes('cuci')) return 'bg-teal-50 text-teal-700 border-teal-200';
            return 'bg-blue-50 text-blue-700 border-blue-200';
        }

        function getStatusBadge(group) {
            if (group === 'in_progress') return 'bg-sky-100 text-sky-800 border-sky-300';
            if (group === 'waiting_approval') return 'bg-rose-100 text-rose-800 border-rose-300';
            if (group === 'ready') return 'bg-emerald-100 text-emerald-800 border-emerald-300';
            return 'bg-amber-100 text-amber-900 border-amber-300';
        }

        window.renderSpkTable = function () {
            const tbody = document.getElementById('spkQueueTableBody');
            if (!tbody) return;

            const filtered = (window.latestBookings || []).filter(item => {
                const matchTab = window.monActiveFilter === 'all' || item.status_group === window.monActiveFilter;
                const q = window.monSearchQuery.trim().toLowerCase();
                const matchSearch = !q ||
                    item.plate.toLowerCase().includes(q) ||
                    item.customer.toLowerCase().includes(q) ||
                    item.vehicle_name.toLowerCase().includes(q) ||
                    item.spk_code.toLowerCase().includes(q);
                return matchTab && matchSearch;
            });

            if (filtered.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" class="py-10 text-center text-slate-500 font-semibold bg-white">Tidak ada antrean SPK aktif yang sesuai filter saat ini.</td></tr>`;
                return;
            }

            tbody.innerHTML = filtered.map(item => `
                <tr class="odd:bg-white even:bg-indigo-50/20 hover:bg-amber-50/60 transition">
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <div class="font-mono font-extrabold text-slate-900">${esc(item.spk_code)}</div>
                        <div class="text-[10px] font-mono text-slate-500 mt-0.5">${esc(item.waktu_masuk)} • ${esc(item.durasi)}</div>
                    </td>
                    <td class="py-3.5 px-4">
                        <div class="font-bold text-slate-900">${esc(item.customer)}</div>
                        <div class="flex items-center gap-1.5 mt-0.5">
                            <span class="text-[11px] font-mono text-slate-500">${esc(item.phone)}</span>
                            ${item.wa_url ? `<a href="${esc(item.wa_url)}" target="_blank" class="px-1.5 py-0.5 rounded bg-emerald-100 hover:bg-emerald-600 text-emerald-800 hover:text-white font-mono text-[9px] font-black transition">WA</a>` : ''}
                        </div>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <div class="flex items-center gap-1.5">
                            <span class="font-mono font-extrabold text-slate-900">${esc(item.plate)}</span>
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-mono font-extrabold ${item.vehicle_type === 'R2' ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-800'}">${esc(item.vehicle_type)}</span>
                        </div>
                        <div class="text-[11px] text-slate-600 mt-0.5">${esc(item.vehicle_name)}</div>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <span class="px-2.5 py-1 rounded-md border font-bold text-[11px] ${getLayananBadge(item.layanan)}">${esc(item.layanan)}</span>
                    </td>
                    <td class="py-3.5 px-4 font-mono font-extrabold text-slate-900 whitespace-nowrap">
                        ${esc(item.estimasi)}
                    </td>
                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border font-mono text-[10px] font-extrabold ${getStatusBadge(item.status_group)}">
                            ${esc(item.status_label)}
                        </span>
                    </td>
                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                        <div class="inline-flex items-center justify-end gap-1.5">
                            <a href="${esc(item.spk_print_url)}?preview=1" target="_blank"
                               class="px-2.5 py-1.5 rounded-lg bg-cyan-50 hover:bg-cyan-600 text-cyan-800 hover:text-white border border-cyan-200 font-mono text-[10px] font-extrabold transition">
                                Cetak SPK
                            </a>
                            <button type="button"
                                    data-spk="${esc(item.spk_code)}"
                                    onclick="openSpkInspectorByKey(this.dataset.spk)"
                                    class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-indigo-700 text-amber-300 hover:text-white font-mono text-[10px] font-extrabold transition cursor-pointer">
                                Kelola SPK ⚡
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        };

        let isSyncingRealtime = false;
        window.syncMonitoringRealtime = async function () {
            if (isSyncingRealtime) return;
            isSyncingRealtime = true;
            try {
                const res = await fetch(liveEndpoint, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data.status !== 'ok') return;

                const timeEl = document.getElementById('monLiveTime');
                if (timeEl) timeEl.textContent = data.synced_at;

                if (data.workshop_status) {
                    const ws    = data.workshop_status;
                    const badge = document.getElementById('wsStatusBadge');
                    const desc  = document.getElementById('wsStatusDesc');
                    const bar   = document.getElementById('wsAccentBar');
                    const icon  = document.getElementById('wsStatusIconBox');

                    if (badge) {
                        badge.textContent = `● ${ws.status_label}`;
                        badge.className = `px-2.5 py-0.5 rounded-full font-mono text-[10px] font-black uppercase tracking-wider border ${ws.is_open ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-rose-100 text-rose-800 border-rose-300'}`;
                    }
                    if (desc) {
                        desc.textContent = ws.pesan;
                        desc.className = `text-[11px] font-semibold mt-0.5 truncate ${ws.is_open ? 'text-emerald-700' : 'text-rose-700'}`;
                    }
                    if (bar) {
                        bar.className = `absolute left-0 top-0 bottom-0 w-1.5 ${ws.is_open ? 'bg-gradient-to-b from-emerald-400 to-teal-600' : 'bg-gradient-to-b from-rose-500 to-red-700'}`;
                    }
                    if (icon) {
                        icon.className = `w-11 h-11 rounded-xl flex items-center justify-center shrink-0 border ${ws.is_open ? 'bg-emerald-50 border-emerald-300 text-emerald-600' : 'bg-rose-50 border-rose-300 text-rose-600'}`;
                    }
                }

                document.getElementById('sumTotalAktif').textContent   = data.summary.total_aktif;
                document.getElementById('sumSedangProses').textContent = data.summary.sedang_proses;
                document.getElementById('sumMenungguBay').textContent  = data.summary.menunggu_bay;
                document.getElementById('sumHoldPart').textContent     = data.summary.hold_part;
                document.getElementById('sumSiapBayar').textContent    = data.summary.siap_bayar;

                if (typeof window.renderSosEscalationPanel === 'function') {
                    window.renderSosEscalationPanel(data.sos);
                }

                // 3. Update 4 Pit Hoist (Royal Blue + Gold Ring + Direct Actions)
                const activePits = data.pits.filter(p => p.active).length;
                const pitPercent = Math.round((activePits / 4) * 100);
                document.getElementById('monPitBadge').textContent = `${activePits}/4`;
                const pitRing = document.getElementById('monPitRing');
                if (pitRing) pitRing.style.strokeDashoffset = CIRC - (pitPercent / 100) * CIRC;

                document.getElementById('monPitGrid').innerHTML = data.pits.map(p => p.active ? `
                    <div class="p-3.5 rounded-xl bg-gradient-to-br from-blue-600 via-blue-600 to-indigo-700 text-white border border-blue-500 border-t-4 border-t-amber-400 shadow-md shadow-blue-600/20 flex flex-col justify-between gap-2.5">
                        <div>
                            <div class="flex items-center justify-between text-[10px] font-mono font-extrabold">
                                <span class="text-amber-300">${esc(p.slot)} • ${esc(p.spk_code)}</span>
                                <span class="px-1.5 py-0.5 rounded text-[9px] ${p.status_group === 'waiting_approval' ? 'bg-rose-500 text-white font-black' : 'bg-amber-400 text-slate-950 font-black'}">${esc(p.status)}</span>
                            </div>
                            <div class="font-mono text-base font-extrabold text-white truncate mt-1.5">${esc(p.plate)}</div>
                            <div class="text-[11px] text-blue-100 truncate">${esc(p.unit)}</div>
                            <div class="flex items-center justify-between text-[10px] font-mono text-blue-200 mt-1.5 pt-1.5 border-t border-blue-500/50">
                                <span class="truncate">${esc(p.customer)}</span>
                                <span class="shrink-0 ml-1">${esc(p.durasi)}</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-1.5">
                            <a href="${esc(p.spk_print_url)}?preview=1" target="_blank"
                               class="py-1.5 rounded-lg bg-white/15 hover:bg-white text-white hover:text-blue-900 text-center font-mono text-[9px] font-black transition">
                                SPK ↗
                            </a>
                            <button type="button"
                                    onclick="quickUpdateBookingStatus('${esc(p.update_url)}', 'waiting_approval', 'Unit di ${esc(p.slot)} ditahan sementara untuk konfirmasi sparepart.')"
                                    class="py-1.5 rounded-lg bg-rose-500/80 hover:bg-rose-500 text-white font-mono text-[9px] font-black transition cursor-pointer">
                                Hold Part
                            </button>
                            <button type="button"
                                    onclick="quickUpdateBookingStatus('${esc(p.update_url)}', 'ready', 'Pengerjaan di ${esc(p.slot)} selesai, unit siap bayar di kasir.')"
                                    class="py-1.5 rounded-lg bg-amber-400 hover:bg-amber-300 text-slate-950 font-mono text-[9px] font-black transition cursor-pointer">
                                Selesai ✓
                            </button>
                        </div>
                    </div>
                ` : `
                    <div class="p-3.5 rounded-xl bg-blue-50/55 border border-blue-200/90 border-t-4 border-t-blue-500 flex flex-col justify-between gap-2.5">
                        <div>
                            <div class="flex items-center justify-between text-[10px] font-mono font-extrabold">
                                <span class="text-blue-700">${esc(p.slot)}</span>
                                <span class="px-1.5 py-0.5 rounded text-[9px] bg-blue-100 text-blue-800">KOSONG</span>
                            </div>
                            <div class="font-mono text-sm font-extrabold text-slate-900 truncate mt-1.5">STANDBY BAY</div>
                            <div class="text-[11px] text-slate-500 truncate">Siap menerima unit servis / kombo</div>
                        </div>
                        <button type="button"
                                onclick="openBayDispatchModal('${esc(p.slot)}', 'PIT')"
                                class="w-full py-1.5 rounded-lg bg-white hover:bg-blue-600 text-blue-700 hover:text-white border border-blue-200 hover:border-blue-600 font-mono text-[10px] font-extrabold transition cursor-pointer">
                            + Masukkan Unit
                        </button>
                    </div>
                `).join('');

                // 4. Update 4 Wash Bay (Aqua Emerald Teal + White Ring + Direct Actions)
                const activeWashes = data.washes.filter(w => w.active).length;
                const washPercent = Math.round((activeWashes / 4) * 100);
                document.getElementById('monWashBadge').textContent = `${activeWashes}/4`;
                const washRing = document.getElementById('monWashRing');
                if (washRing) washRing.style.strokeDashoffset = CIRC - (washPercent / 100) * CIRC;

                document.getElementById('monWashGrid').innerHTML = data.washes.map(w => w.active ? `
                    <div class="p-3.5 rounded-xl bg-gradient-to-br from-teal-600 via-teal-600 to-emerald-700 text-white border border-teal-500 border-t-4 border-t-white shadow-md shadow-teal-600/20 flex flex-col justify-between gap-2.5">
                        <div>
                            <div class="flex items-center justify-between text-[10px] font-mono font-extrabold">
                                <span class="text-cyan-100">${esc(w.slot)} • ${esc(w.spk_code)}</span>
                                <span class="px-1.5 py-0.5 rounded text-[9px] bg-white text-teal-950 font-black">${esc(w.wheel)} • CUCI</span>
                            </div>
                            <div class="font-mono text-base font-extrabold text-white truncate mt-1.5">${esc(w.plate)}</div>
                            <div class="text-[11px] text-cyan-50 truncate">${esc(w.unit)}</div>
                            <div class="flex items-center justify-between text-[10px] font-mono text-cyan-100 mt-1.5 pt-1.5 border-t border-teal-500/50">
                                <span class="truncate">${esc(w.customer)}</span>
                                <span class="shrink-0 ml-1">${esc(w.durasi)}</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <a href="${esc(w.spk_print_url)}?preview=1" target="_blank"
                               class="py-1.5 rounded-lg bg-white/15 hover:bg-white text-white hover:text-teal-900 text-center font-mono text-[9px] font-black transition">
                                Cetak SPK ↗
                            </a>
                            <button type="button"
                                    onclick="quickUpdateBookingStatus('${esc(w.update_url)}', 'ready', 'Cuci kendaraan di ${esc(w.slot)} selesai, siap bayar di kasir.')"
                                    class="py-1.5 rounded-lg bg-white hover:bg-amber-300 text-teal-950 font-mono text-[9px] font-black transition cursor-pointer">
                                Selesai Cuci ✓
                            </button>
                        </div>
                    </div>
                ` : `
                    <div class="p-3.5 rounded-xl bg-teal-50/55 border border-teal-200/90 border-t-4 border-t-teal-500 flex flex-col justify-between gap-2.5">
                        <div>
                            <div class="flex items-center justify-between text-[10px] font-mono font-extrabold">
                                <span class="text-teal-700">${esc(w.slot)}</span>
                                <span class="px-1.5 py-0.5 rounded text-[9px] bg-teal-100 text-teal-800">TERSEDIA</span>
                            </div>
                            <div class="font-mono text-sm font-extrabold text-slate-900 truncate mt-1.5">JALUR KOSONG</div>
                            <div class="text-[11px] text-slate-500 truncate">Siap cuci cepat mobil & motor</div>
                        </div>
                        <button type="button"
                                onclick="openBayDispatchModal('${esc(w.slot)}', 'WASH')"
                                class="w-full py-1.5 rounded-lg bg-white hover:bg-teal-600 text-teal-700 hover:text-white border border-teal-200 hover:border-teal-600 font-mono text-[10px] font-extrabold transition cursor-pointer">
                            + Masukkan Unit
                        </button>
                    </div>
                `).join('');

                window.latestBookings = data.bookings;
                window.renderSpkTable();
            } catch (err) {
                console.warn('Monitoring sync retrying...', err);
            } finally {
                isSyncingRealtime = false;
            }
        };

        window.renderSpkTable();
        setInterval(window.syncMonitoringRealtime, 5000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) window.syncMonitoringRealtime();
        });
    })();
</script>
@endpush
