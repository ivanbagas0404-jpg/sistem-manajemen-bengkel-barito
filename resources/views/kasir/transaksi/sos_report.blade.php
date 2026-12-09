@extends('layouts.app')
@section('title', 'Pusat Eskalasi & Laporan S.O.S')

@section('content')
@php
    $kasirName = $kasirUser->name ?? 'Kasir Operasional';
    $totalMenunggu  = $reports->where('status_resolusi', 'Menunggu')->count();
    $totalDisetujui = $reports->where('status_resolusi', 'Disetujui')->count();
    $totalDitolak   = $reports->where('status_resolusi', 'Ditolak')->count();

    $errorCategories = [
        [
            'value' => 'Salah Harga',
            'badge' => 'BILLING',
            'desc'  => 'Kesalahan nominal tarif jasa, sparepart, atau diskon',
        ],
        [
            'value' => 'Salah Tipe Kendaraan',
            'badge' => 'UNIT',
            'desc'  => 'Kategori mobil/motor atau jenis layanan tertukar',
        ],
        [
            'value' => 'Batal Sepihak',
            'badge' => 'CANCEL',
            'desc'  => 'Pelanggan membatalkan unit setelah check-in / proses',
        ],
        [
            'value' => 'Sistem Error',
            'badge' => 'SYSTEM',
            'desc'  => 'Kendala teknis QRIS, sinkronisasi status, atau printer',
        ],
        [
            'value' => 'Lainnya',
            'badge' => 'OTHER',
            'desc'  => 'Insiden khusus di luar kategori standar operasional',
        ],
    ];
@endphp

<div class="max-w-[1550px] mx-auto space-y-6 pb-10">

    {{-- FLASH ALERTS --}}
    @if(session('success'))
        <div role="status" class="bg-emerald-50 border-2 border-emerald-300 text-emerald-950 px-5 py-4 rounded-2xl flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-3.5">
                <span class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-black text-base shrink-0">✓</span>
                <div>
                    <p class="text-xs font-black uppercase tracking-wider text-emerald-800">ESKALASI TERKIRIM</p>
                    <p class="text-sm md:text-base font-bold">{{ session('success') }}</p>
                </div>
            </div>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div role="alert" class="bg-rose-50 border-2 border-rose-300 text-rose-950 px-5 py-4 rounded-2xl shadow-xs">
            <p class="text-xs font-black uppercase tracking-wider text-rose-800 mb-1">PERIKSA FORMULIR S.O.S</p>
            @if(session('error'))
                <p class="text-sm font-bold">{{ session('error') }}</p>
            @endif
            @if($errors->any())
                <ul class="list-disc list-inside text-xs md:text-sm font-bold space-y-0.5 mt-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    {{-- 1. HERO HEADER DARK COMMAND CENTER --}}
    <div class="bg-slate-900 rounded-3xl p-6 sm:p-8 text-white relative overflow-hidden border border-slate-800 shadow-xl">
        <div class="absolute -top-20 -right-20 w-80 h-80 bg-rose-600/20 blur-[90px] rounded-full pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-16 w-72 h-72 bg-amber-500/10 blur-[80px] rounded-full pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2.5">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rose-500/20 border border-rose-400/50 text-rose-200 text-xs font-black uppercase tracking-widest">
                        <span class="w-2 h-2 rounded-full bg-rose-500 animate-ping"></span>
                        S.O.S ESCALATION PROTOCOL
                    </span>
                    <span class="px-3 py-1 rounded-full bg-slate-800 border border-slate-700 text-cyan-200 text-xs font-mono font-bold uppercase">
                        OPERATOR: {{ strtoupper($kasirName) }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-200 text-xs font-black uppercase tracking-wider">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        LIVE SYNC AKTIF
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight">Pusat Eskalasi & Laporan S.O.S</h1>
                <p class="text-xs sm:text-sm text-slate-200 max-w-2xl leading-relaxed">
                    Laporkan pembatalan darurat, koreksi harga transaksi, kesalahan tipe kendaraan, atau kendala sistem secara resmi agar tercatat di audit log dan segera ditindaklanjuti oleh <strong>SuperAdmin / Owner</strong>.
                </p>
            </div>

            <div class="grid grid-cols-3 gap-3 shrink-0">
                <div class="bg-slate-800/90 border border-amber-400/40 rounded-2xl px-4 py-3.5 text-center">
                    <p class="text-xs font-black text-amber-300 uppercase tracking-wider">MENUNGGU</p>
                    <p id="sosCountMenunggu" class="text-2xl font-black text-white mt-0.5">{{ $totalMenunggu }}</p>
                </div>
                <div class="bg-slate-800/90 border border-emerald-400/40 rounded-2xl px-4 py-3.5 text-center">
                    <p class="text-xs font-black text-emerald-300 uppercase tracking-wider">DISETUJUI</p>
                    <p id="sosCountDisetujui" class="text-2xl font-black text-white mt-0.5">{{ $totalDisetujui }}</p>
                </div>
                <div class="bg-slate-800/90 border border-rose-400/40 rounded-2xl px-4 py-3.5 text-center">
                    <p class="text-xs font-black text-rose-300 uppercase tracking-wider">DITOLAK</p>
                    <p id="sosCountDitolak" class="text-2xl font-black text-white mt-0.5">{{ $totalDitolak }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. GRID UTAMA: FORMULIR LAPORAN (KIRI) & LIVE TRACKER SUPERADMIN (KANAN) --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

        {{-- KOLOM KIRI: FORMULIR PENGAJUAN S.O.S --}}
        <div class="xl:col-span-6 bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3">
                <div>
                    <span class="text-xs font-black text-rose-700 uppercase tracking-widest block">FORMULIR INSIDEN RESMI</span>
                    <h2 class="text-lg md:text-xl font-extrabold text-slate-900">Buat Tiket Eskalasi S.O.S</h2>
                </div>
                <a href="{{ route('kasir.dashboard') }}"
                   class="min-h-[44px] px-4 py-2.5 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 text-xs font-extrabold transition-colors inline-flex items-center">
                    ← Dashboard
                </a>
            </div>

            <form action="{{ route('kasir.sos.store') }}" method="POST"
                  onsubmit="lockSosSubmitButton(this)"
                  class="p-6 space-y-5">
                @csrf

                {{-- Identitas Pelapor Otomatis --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <span class="block text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-1">Kasir Pelapor (Otomatis)</span>
                        <p class="text-sm md:text-base font-extrabold text-slate-900">{{ $kasirName }}</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <span class="block text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-1">Waktu Pelaporan (WIB)</span>
                        <p id="sosLiveFormClock" class="text-sm md:text-base font-mono font-extrabold text-slate-900">{{ now('Asia/Jakarta')->format('d M Y • H:i:s') }} WIB</p>
                    </div>
                </div>

                {{-- Pilih Tiket / Transaksi Terkait --}}
                <div>
                    <label for="booking_id" class="block text-xs md:text-sm font-extrabold text-slate-900 mb-2">
                        Unit / Tiket Transaksi Terkait <span class="text-slate-600 font-semibold">(Opsional — pilih jika terkait kendaraan tertentu)</span>
                    </label>
                    <select id="booking_id" name="booking_id"
                            class="min-h-[48px] w-full rounded-2xl border-2 border-slate-300 bg-white px-4 py-3 text-xs md:text-sm font-bold text-slate-900 focus:border-rose-600 focus:ring-2 focus:ring-rose-500/20 outline-none transition-all">
                        <option value="">-- Tidak terkait tiket spesifik (Insiden Umum / Sistem) --</option>
                        @foreach($recentBookings as $bk)
                            @php
                                $kodeBk = $bk->booking_code ?? ('TKT-' . $bk->id);
                                $platBk = strtoupper($bk->vehicle->plate_number ?? 'NON-PLAT');
                                $ownerBk = $bk->user->name ?? 'Walk-In';
                                $isPreselected = (old('booking_id') == $bk->id) || ($selectedKode !== '' && strcasecmp($selectedKode, $kodeBk) === 0);
                            @endphp
                            <option value="{{ $bk->id }}" {{ $isPreselected ? 'selected' : '' }}>
                                {{ $kodeBk }} • {{ $platBk }} ({{ $ownerBk }} — {{ strtoupper($bk->booking_type ?? 'UMUM') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Kategori Insiden (Sesuai Enum Tabel sos_reports) --}}
                <div>
                    <label class="block text-xs md:text-sm font-extrabold text-slate-900 mb-2">
                        Kategori Insiden / Permasalahan <span class="text-rose-600">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($errorCategories as $cat)
                            @php
                                $checked = old('jenis_error', 'Salah Harga') === $cat['value'];
                            @endphp
                            <label class="min-h-[76px] relative flex items-start gap-3 p-4 rounded-2xl border-2 cursor-pointer transition-all hover:border-rose-500 {{ $checked ? 'border-rose-600 bg-rose-50/70' : 'border-slate-200 bg-white' }}">
                                <input type="radio" name="jenis_error" value="{{ $cat['value'] }}" {{ $checked ? 'checked' : '' }} class="mt-1 w-4 h-4 accent-rose-600 shrink-0">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-xs md:text-sm font-black text-slate-900">{{ $cat['value'] }}</span>
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-xs font-black">{{ $cat['badge'] }}</span>
                                    </div>
                                    <p class="text-xs text-slate-600 mt-1 leading-snug">{{ $cat['desc'] }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Kronologi & Detail --}}
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <label for="keterangan_kasir" class="block text-xs md:text-sm font-extrabold text-slate-900">
                            Kronologi Lengkap & Nominal Koreksi <span class="text-rose-600">*</span>
                        </label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" onclick="appendSosTemplate('Nominal terinput salah, mohon persetujuan koreksi harga menjadi Rp ... karena ...')"
                                    class="min-h-[38px] px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 text-xs font-extrabold cursor-pointer">
                                + Template Harga
                            </button>
                            <button type="button" onclick="appendSosTemplate('Pelanggan membatalkan pengerjaan secara mendadak saat unit sudah check-in karena ...')"
                                    class="min-h-[38px] px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 text-xs font-extrabold cursor-pointer">
                                + Template Batal
                            </button>
                        </div>
                    </div>
                    <textarea id="keterangan_kasir" name="keterangan_kasir" rows="4" required maxlength="2000"
                        oninput="updateSosCharCounter()"
                        placeholder="Tuliskan kronologi secara jelas: apa yang terjadi, nominal awal vs seharusnya, atau alasan pembatalan pelanggan..."
                        class="w-full rounded-2xl border-2 border-slate-300 bg-white p-4 text-sm text-slate-900 focus:border-rose-600 focus:ring-2 focus:ring-rose-500/20 outline-none transition-all">{{ old('keterangan_kasir') }}</textarea>
                    <div class="flex items-center justify-between mt-1.5 text-xs font-bold text-slate-600">
                        <span>Minimal 10 karakter agar mudah diverifikasi Owner</span>
                        <span id="sosCharCounter" class="font-mono">0 / 2000</span>
                    </div>
                </div>

                <div class="pt-2 flex flex-col sm:flex-row items-center justify-end gap-3">
                    <button type="submit" id="btnSubmitSosReport"
                            class="min-h-[48px] w-full sm:w-auto px-7 py-3.5 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white text-xs md:text-sm font-black uppercase tracking-widest shadow-lg shadow-rose-600/25 transition-all cursor-pointer">
                        🚨 KIRIM LAPORAN S.O.S SEKARANG
                    </button>
                </div>
            </form>
        </div>

        @includeIf('kasir.transaksi.partials.sos-history-panel')
    </div>
</div>

<script>
    let activeSosStatusFilter = 'ALL';
    let lastSosEtag           = null;
    let isSosSyncing          = false;

    function lockSosSubmitButton(formEl) {
        if (!formEl) return;
        const btn = formEl.querySelector('button[type="submit"]');
        if (btn && !btn.disabled) {
            btn.disabled = true;
            btn.classList.add('opacity-70', 'cursor-not-allowed');
            btn.textContent = 'Mengirim Laporan S.O.S...';
        }
    }

    function updateSosCharCounter() {
        const box = document.getElementById('keterangan_kasir');
        const counter = document.getElementById('sosCharCounter');
        if (!box || !counter) return;
        const len = (box.value || '').length;
        counter.textContent = `${len} / 2000`;
        counter.className = len >= 10 ? 'font-mono text-emerald-700' : 'font-mono text-slate-600';
    }

    function appendSosTemplate(text) {
        const box = document.getElementById('keterangan_kasir');
        if (!box) return;
        box.value = box.value.trim() === '' ? text : (box.value.trim() + '\n' + text);
        updateSosCharCounter();
        box.focus();
    }

    function escapeSosHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function setSosStatusFilter(status) {
        activeSosStatusFilter = status;
        document.querySelectorAll('.sos-filter-btn').forEach(btn => {
            const btnStatus = btn.getAttribute('data-status-filter');
            if (btnStatus === status) {
                btn.classList.add('ring-2', 'ring-offset-1', 'ring-slate-900');
            } else {
                btn.classList.remove('ring-2', 'ring-offset-1', 'ring-slate-900');
            }
        });
        applySosHistoryFilter();
    }

    function applySosHistoryFilter() {
        const q = (document.getElementById('sosHistorySearch')?.value || '').trim().toLowerCase();
        document.querySelectorAll('.sos-report-card').forEach(card => {
            const st   = card.getAttribute('data-status') || '';
            const blob = card.getAttribute('data-search') || '';
            const matchStatus = activeSosStatusFilter === 'ALL' || st === activeSosStatusFilter;
            const matchQuery  = q === '' || blob.includes(q);
            card.style.display = (matchStatus && matchQuery) ? 'block' : 'none';
        });
    }

    function updateSosFormClock() {
        const el = document.getElementById('sosLiveFormClock');
        if (!el) return;
        const now = new Date();
        const datePart = now.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            timeZone: 'Asia/Jakarta'
        });
        const timePart = now.toLocaleTimeString('en-GB', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            timeZone: 'Asia/Jakarta'
        });
        el.textContent = `${datePart} • ${timePart} WIB`;
    }

    async function syncSosReportsLive() {
        if (document.hidden || isSosSyncing) return;
        isSosSyncing = true;

        try {
            const headers = {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            };
            if (lastSosEtag) {
                headers['If-None-Match'] = lastSosEtag;
            }

            const res = await fetch("{{ route('kasir.sos.sync') }}", { headers });
            if (res.status === 304 || !res.ok) return;

            const newEtag = res.headers.get('ETag');
            if (newEtag) lastSosEtag = newEtag;

            const data = await res.json();

            if (data.counts) {
                const mEl = document.getElementById('sosCountMenunggu');
                const dEl = document.getElementById('sosCountDisetujui');
                const tEl = document.getElementById('sosCountDitolak');
                const bEl = document.getElementById('sosTotalBadge');
                if (mEl) mEl.textContent = data.counts.menunggu ?? 0;
                if (dEl) dEl.textContent = data.counts.disetujui ?? 0;
                if (tEl) tEl.textContent = data.counts.ditolak ?? 0;
                if (bEl) bEl.textContent = `${data.counts.total ?? 0} Laporan`;
            }

            const listEl = document.getElementById('sosReportsList');
            if (!listEl || !Array.isArray(data.reports)) return;

            if (data.reports.length === 0) {
                listEl.innerHTML = `
                    <div class="py-16 px-6 text-center">
                        <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-600 flex items-center justify-center mx-auto mb-3 text-xl font-black">✓</div>
                        <p class="text-base font-extrabold text-slate-900">Belum Ada Laporan S.O.S</p>
                        <p class="text-xs md:text-sm font-semibold text-slate-600 mt-1">Operasional bengkel berjalan normal tanpa eskalasi insiden.</p>
                    </div>
                `;
                return;
            }

            listEl.innerHTML = data.reports.map(rep => {
                let badgeStyle = 'bg-amber-50 text-amber-900 border-amber-300';
                let dotStyle   = 'bg-amber-500 animate-pulse';
                if (rep.status_resolusi === 'Disetujui') {
                    badgeStyle = 'bg-emerald-50 text-emerald-900 border-emerald-300';
                    dotStyle   = 'bg-emerald-500';
                } else if (rep.status_resolusi === 'Ditolak') {
                    badgeStyle = 'bg-rose-50 text-rose-900 border-rose-300';
                    dotStyle   = 'bg-rose-500';
                }

                const ownerBlock = rep.tanggapan_owner
                    ? `<div class="p-4 rounded-2xl bg-cyan-50 border border-cyan-300 text-xs md:text-sm text-cyan-950 space-y-1">
                            <p class="font-black uppercase tracking-wider text-xs text-cyan-800">✓ Keputusan & Arahan Resmi Owner / SuperAdmin:</p>
                            <p class="font-semibold leading-relaxed">${escapeSosHtml(rep.tanggapan_owner)}</p>
                       </div>`
                    : `<p class="text-xs font-bold text-slate-600 italic">Menunggu peninjauan & keputusan resmi dari SuperAdmin...</p>`;

                const searchBlob = escapeSosHtml(
                    `${rep.code} ${rep.jenis_error} ${rep.keterangan_kasir} ${rep.pelapor}`.toLowerCase()
                );

                return `
                    <div class="sos-report-card p-5 hover:bg-slate-50/90 transition-colors space-y-3"
                         data-status="${escapeSosHtml(rep.status_resolusi)}"
                         data-search="${searchBlob}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="px-3 py-1 rounded-lg bg-slate-900 text-white font-mono text-xs font-black">${escapeSosHtml(rep.code)}</span>
                                <span class="px-3 py-1 rounded-lg bg-rose-50 text-rose-800 border border-rose-300 text-xs font-extrabold">${escapeSosHtml(rep.jenis_error)}</span>
                            </div>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border text-xs font-black uppercase ${badgeStyle}">
                                <span class="w-2 h-2 rounded-full ${dotStyle}"></span>
                                ${escapeSosHtml(rep.status_resolusi)}
                            </span>
                        </div>
                        <p class="text-xs md:text-sm text-slate-800 leading-relaxed bg-slate-50 p-4 rounded-2xl border border-slate-200 font-medium">${escapeSosHtml(rep.keterangan_kasir)}</p>
                        ${ownerBlock}
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-slate-600 pt-1">
                            <span>Pelapor: <strong class="text-slate-900">${escapeSosHtml(rep.pelapor)}</strong></span>
                            <span>${escapeSosHtml(rep.created_at_wib)}</span>
                        </div>
                    </div>
                `;
            }).join('');

            applySosHistoryFilter();
        } catch (err) {
            // Silent retry on next tick
        } finally {
            isSosSyncing = false;
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) syncSosReportsLive();
    });

    document.addEventListener('DOMContentLoaded', () => {
        updateSosCharCounter();
        updateSosFormClock();
        setInterval(updateSosFormClock, 1000);
        setInterval(syncSosReportsLive, 5000);
    });
</script>
@endsection
