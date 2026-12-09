@extends('layouts.superadmin')

@section('title', '03. Kuota Harian & Analisa Bulanan')

@section('tutorial_title', '03. Kuota Harian — Auto-Pilot, Hari Libur & Evaluasi 1 Bulan')
@section('tutorial_body')
    <p><strong>Halaman 03. Kuota Harian</strong> kini menggunakan tampilan ringkas yang fokus pada KPI real-time & jadwal operasional.</p>
    <ul class="list-disc pl-4 space-y-1.5 text-slate-700">
        <li><strong class="text-slate-900">Tombol Kendali Drawer:</strong> Klik <em>"Atur Kuota Global & Libur Rutin"</em> atau <em>"Tetapkan Hari Libur / Custom Tanggal"</em> untuk membuka panel pengaturan tanpa membuat layar utama penuh.</li>
        <li><strong class="text-slate-900">Detektor Bentrok Booking:</strong> Saat memilih tanggal libur, sistem otomatis memeriksa apakah ada pelanggan/walk-in yang sudah terdaftar pada tanggal tersebut.</li>
        <li><strong class="text-slate-900">Analisa Evaluasi 1 Bulan & Cetak PDF:</strong> Tabel harian 30 hari dapat dibuka/tutup dengan 1 klik dan diekspor ke PDF landscape.</li>
    </ul>
@endsection

@section('content')
@php
    $selectedMonth  = $selectedMonth ?? now('Asia/Jakarta')->format('Y-m');
    $monthlyReport  = $monthlyReport ?? \App\Services\DailyQuotaService::getMonthlyEvaluationReport($selectedMonth);
    $srvEval        = $monthlyReport['servis_eval'] ?? [];
    $kmbEval        = $monthlyReport['kombo_eval'] ?? [];
    $mSummary       = $monthlyReport['summary'] ?? [];
    $dailyRows      = $monthlyReport['daily_rows'] ?? [];
@endphp

    @include('superadmin.03-kuota.partials.hero-header')

    @include('superadmin.03-kuota.partials.kpi-cards')

    {{-- SLIDE-OVER DRAWERS & TOGGLEABLE INLINE CONFIG CONTAINER --}}
    <div id="kuotaDrawerBackdrop" onclick="closeAllKuotaDrawers()"
         class="fixed inset-0 z-40 hidden bg-slate-950/60 backdrop-blur-xs transition-opacity"></div>

    <div id="kuotaFormsContainer" class="mb-6">
        <div id="kuotaFormsGrid" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Panel 1: Kuota Standar Global (Default: Slide-Over Drawer) --}}
            <div id="drawerGlobalQuota"
                 class="kuota-drawer-panel fixed inset-y-0 right-0 z-50 w-full max-w-xl bg-slate-50 shadow-2xl border-l border-slate-200 overflow-y-auto p-5 sm:p-6 hidden">
                <div class="drawer-header-bar flex items-center justify-between pb-4 mb-4 border-b border-slate-200">
                    <div>
                        <span class="font-mono text-[10px] font-black uppercase tracking-widest text-violet-700">SLIDE-OVER PANEL // 01</span>
                        <h3 class="font-hud text-lg font-extrabold text-slate-900">Kuota Standar Harian & Libur Rutin</h3>
                    </div>
                    <button type="button" onclick="closeAllKuotaDrawers()"
                            class="w-9 h-9 rounded-xl bg-white border border-slate-300 hover:bg-rose-600 hover:text-white hover:border-rose-600 text-slate-700 font-black transition cursor-pointer">
                        ✕
                    </button>
                </div>
                @include('superadmin.03-kuota.partials.default-quota-card')
            </div>

            {{-- Panel 2: Hari Libur & Custom Tanggal (Default: Slide-Over Drawer) --}}
            <div id="drawerDateOverride"
                 class="kuota-drawer-panel fixed inset-y-0 right-0 z-50 w-full max-w-xl bg-slate-50 shadow-2xl border-l border-slate-200 overflow-y-auto p-5 sm:p-6 hidden">
                <div class="drawer-header-bar flex items-center justify-between pb-4 mb-4 border-b border-slate-200">
                    <div>
                        <span class="font-mono text-[10px] font-black uppercase tracking-widest text-rose-700">SLIDE-OVER PANEL // 02</span>
                        <h3 class="font-hud text-lg font-extrabold text-slate-900">Hari Libur & Custom Kuota Tanggal</h3>
                    </div>
                    <button type="button" onclick="closeAllKuotaDrawers()"
                            class="w-9 h-9 rounded-xl bg-white border border-slate-300 hover:bg-rose-600 hover:text-white hover:border-rose-600 text-slate-700 font-black transition cursor-pointer">
                        ✕
                    </button>
                </div>

                {{-- Banner Peringatan Bentrok Booking Aktif --}}
                <div id="holidayImpactWarningBox" class="hidden mb-4 p-3.5 rounded-xl bg-amber-50 border-2 border-amber-400 text-xs text-amber-950">
                    <div class="font-extrabold flex items-center gap-1.5 text-amber-900">
                        <span>⚠️ PERINGATAN BENTROK JADWAL BOOKING</span>
                    </div>
                    <p id="holidayImpactWarningText" class="mt-1 text-amber-800 font-medium"></p>
                </div>

                @include('superadmin.03-kuota.partials.date-override-card')
            </div>
        </div>
    </div>

    <div class="mb-6">
        @include('superadmin.03-kuota.partials.quota-schedule-table')
    </div>

    @include('superadmin.03-kuota.partials.monthly-evaluation-section')

    @include('superadmin.03-kuota.partials.history-detail-modal')
@endsection

@push('scripts')
    <script>
        let isInlineFormsMode = false;

        function openKuotaDrawer(type) {
            if (isInlineFormsMode) {
                const target = type === 'global' ? document.getElementById('drawerGlobalQuota') : document.getElementById('drawerDateOverride');
                target?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            closeAllKuotaDrawers();
            const backdrop = document.getElementById('kuotaDrawerBackdrop');
            const panel = type === 'global'
                ? document.getElementById('drawerGlobalQuota')
                : document.getElementById('drawerDateOverride');

            backdrop?.classList.remove('hidden');
            panel?.classList.remove('hidden');
        }

        function closeAllKuotaDrawers() {
            if (isInlineFormsMode) return;
            document.getElementById('kuotaDrawerBackdrop')?.classList.add('hidden');
            document.querySelectorAll('.kuota-drawer-panel').forEach(el => el.classList.add('hidden'));
        }

        function toggleInlineConfigForms() {
            isInlineFormsMode = !isInlineFormsMode;
            const backdrop = document.getElementById('kuotaDrawerBackdrop');
            const panels = document.querySelectorAll('.kuota-drawer-panel');
            const headers = document.querySelectorAll('.drawer-header-bar');
            const label = document.getElementById('inlineFormToggleText');

            backdrop?.classList.add('hidden');

            panels.forEach(p => {
                if (isInlineFormsMode) {
                    p.classList.remove('fixed', 'inset-y-0', 'right-0', 'z-50', 'max-w-xl', 'bg-slate-50', 'shadow-2xl', 'border-l', 'p-5', 'sm:p-6', 'hidden');
                } else {
                    p.classList.add('fixed', 'inset-y-0', 'right-0', 'z-50', 'max-w-xl', 'bg-slate-50', 'shadow-2xl', 'border-l', 'p-5', 'sm:p-6', 'hidden');
                }
            });

            headers.forEach(h => h.classList.toggle('hidden', isInlineFormsMode));
            if (label) {
                label.textContent = isInlineFormsMode ? '⊟ Ringkas ke Mode Tombol Drawer' : '⊞ Tampilkan Form di Halaman';
            }
        }

        function toggleMonthlyDailyTable() {
            const wrapper = document.getElementById('monthlyDailyTableWrapper');
            const icon = document.getElementById('monthlyTableToggleIcon');
            const label = document.getElementById('monthlyTableToggleLabel');
            if (!wrapper) return;

            const isHidden = wrapper.classList.toggle('hidden');
            if (icon) icon.textContent = isHidden ? '📋' : '▲';
            if (label) {
                label.textContent = isHidden
                    ? 'Lihat Rincian Harian 1 Bulan Penuh ({{ count($dailyRows) }} Hari)'
                    : 'Sembunyikan Rincian Harian 1 Bulan';
            }
        }

        // Detektor otomatis bentrok booking saat memilih tanggal libur
        async function checkHolidayBookingImpact(startDate, endDate = '') {
            const box = document.getElementById('holidayImpactWarningBox');
            const txt = document.getElementById('holidayImpactWarningText');
            if (!box || !txt || !startDate) return;

            try {
                const url = `{{ route('superadmin.kuota.impact_check') }}?start=${encodeURIComponent(startDate)}&end=${encodeURIComponent(endDate || startDate)}`;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (data.ok && data.has_impact) {
                    box.classList.remove('hidden');
                    txt.textContent = `Terdapat ${data.active_count} tiket aktif (${data.online_count} Booking Online, ${data.walkin_count} Walk-In Kasir — kode: ${data.samples.join(', ')}) pada tanggal tersebut. Pastikan pelanggan dikonfirmasi sebelum menutup tanggal.`;
                } else {
                    box.classList.add('hidden');
                }
            } catch (e) {
                box.classList.add('hidden');
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const startInput = document.querySelector('input[name="tanggal_mulai"]');
            const endInput = document.querySelector('input[name="tanggal_selesai"]');
            if (startInput) {
                startInput.addEventListener('change', () => checkHolidayBookingImpact(startInput.value, endInput?.value || ''));
            }
            if (endInput) {
                endInput.addEventListener('change', () => checkHolidayBookingImpact(startInput?.value || '', endInput.value));
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeAllKuotaDrawers();
        });
    </script>
    @include('superadmin.03-kuota.partials.scripts')
@endpush
