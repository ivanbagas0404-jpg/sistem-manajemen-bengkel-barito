<div id="sosEscalationSection" class="{{ $sosMenunggu->isNotEmpty() ? '' : 'hidden' }} lux-card rounded-2xl bg-rose-50/80 border-2 border-rose-400 mb-5 overflow-hidden shadow-md shadow-rose-500/15">
    <div class="px-5 py-3.5 bg-gradient-to-r from-rose-600 via-red-600 to-rose-700 text-white flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <span class="relative flex h-3 w-3">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                <span class="relative inline-flex rounded-full h-3 w-3 bg-amber-300"></span>
            </span>
            <div>
                <h2 class="font-hud text-base font-bold tracking-wide uppercase leading-none">Pusat Eskalasi S.O.S Kasir</h2>
                <p class="text-xs text-rose-100 mt-0.5 font-medium">Laporan kendala langsung dari meja kasir POS yang membutuhkan keputusan resmi Owner</p>
            </div>
        </div>
        <span id="sosCounterPill" class="px-3 py-1 rounded-full bg-white text-rose-700 font-mono text-[11px] font-black tracking-wider shadow-xs">
            {{ $sosMenunggu->count() }} TIKET DARURAT
        </span>
    </div>

    <div id="sosCardsContainer" class="p-4 space-y-3">
        @foreach ($sosMenunggu as $sos)
            @php
                $sosCode    = '#SOS-' . str_pad((string) $sos->id, 4, '0', STR_PAD_LEFT);
                $sosTitle   = $sos->jenis_error ?? 'Kendala Operasional';
                $sosPelapor = $sos->pelapor_name ?? 'Kasir Operasional';
                $sosWaktu   = isset($sos->created_at)
                    ? \Carbon\Carbon::parse($sos->created_at)->timezone('Asia/Jakarta')->format('H:i') . ' WIB'
                    : '-';
                $sosTrxId   = $sos->transaksi_id ?? null;
            @endphp
            <div class="p-4 rounded-xl bg-white border border-rose-200 hover:border-rose-400 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3 transition">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded bg-rose-600 text-white font-mono text-[11px] font-black tracking-wider">{{ $sosCode }}</span>
                        <span class="font-extrabold text-rose-950 text-xs sm:text-sm">{{ $sosTitle }}</span>
                        <span class="px-2.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 text-[11px] font-bold">Pelapor: {{ $sosPelapor }}</span>
                        @if ($sosTrxId)
                            <a href="{{ route('superadmin.transaksi') }}"
                               class="px-2.5 py-0.5 rounded bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 font-mono text-[11px] font-extrabold transition">
                                Terkait Transaksi #{{ $sosTrxId }} ↗
                            </a>
                        @endif
                        <span class="text-[11px] font-mono text-slate-500">• {{ $sosWaktu }}</span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-700 mt-2 font-medium bg-rose-50/70 border-l-2 border-rose-500 pl-3 py-1.5 rounded-r-lg">
                        "{{ $sos->keterangan_kasir ?? '-' }}"
                    </p>
                </div>

                <button type="button"
                        data-url="{{ route('superadmin.monitoring.sos.resolve', $sos->id) }}"
                        data-id="{{ $sos->id }}"
                        data-title="{{ $sosTitle }}"
                        data-pelapor="{{ $sosPelapor }}"
                        data-keterangan="{{ $sos->keterangan_kasir ?? '-' }}"
                        onclick="openSosResolveModalFromBtn(this)"
                        class="min-h-[42px] px-4 py-2.5 rounded-xl bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white text-xs font-extrabold shrink-0 transition shadow-sm cursor-pointer">
                    Putuskan & Beri Arahan →
                </button>
            </div>
        @endforeach
    </div>
</div>

{{-- Modal Penyelesaian S.O.S Owner --}}
<div id="sosResolveModal" onclick="if(event.target === this) closeSosResolveModal()" class="fixed inset-0 z-50 hidden bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="lux-card bg-white rounded-2xl max-w-lg w-full overflow-hidden border border-rose-200 shadow-2xl">
        <div class="px-5 py-4 bg-gradient-to-r from-rose-600 via-red-600 to-rose-700 text-white flex items-center justify-between">
            <div>
                <div class="text-[11px] font-mono font-extrabold uppercase tracking-widest text-rose-100">OWNER DECISION • S.O.S CLEARANCE</div>
                <h3 id="sosModalTitle" class="font-hud text-lg font-bold mt-0.5">Tindak Lanjut S.O.S</h3>
            </div>
            <button type="button" onclick="closeSosResolveModal()" class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white font-bold transition cursor-pointer">✕</button>
        </div>

        <form id="sosResolveForm" method="POST" action="" onsubmit="submitSosAjax(event)">
            @csrf
            <div class="p-5 space-y-4 text-xs sm:text-sm">
                <div id="sosModalReportBox" class="p-3 rounded-xl bg-rose-50/80 border border-rose-200 text-rose-950 space-y-1">
                    <div class="flex items-center justify-between text-[11px] font-mono font-extrabold text-rose-700">
                        <span>LAPORAN DARI KASIR</span>
                        <span id="sosModalPelapor">Kasir Operasional</span>
                    </div>
                    <p id="sosModalKeterangan" class="text-xs sm:text-sm text-slate-800 font-semibold italic">"-"</p>
                </div>

                <div>
                    <label class="block font-extrabold text-slate-800 mb-1.5">Keputusan Resmi Owner <span class="text-rose-600">*</span></label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="cursor-pointer">
                            <input type="radio" name="status_resolusi" value="Disetujui" checked class="peer sr-only">
                            <div class="p-3 rounded-xl border-2 border-slate-200 peer-checked:border-emerald-500 peer-checked:bg-emerald-50/80 transition">
                                <div class="font-extrabold text-emerald-800">DISETUJUI</div>
                                <div class="text-[11px] text-slate-600 mt-0.5">Izinkan tindak lanjut di POS</div>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="status_resolusi" value="Ditolak" class="peer sr-only">
                            <div class="p-3 rounded-xl border-2 border-slate-200 peer-checked:border-rose-500 peer-checked:bg-rose-50/80 transition">
                                <div class="font-extrabold text-rose-800">DITOLAK</div>
                                <div class="text-[11px] text-slate-600 mt-0.5">Tolak & pertahankan data</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="sosCatatanOwnerInput" class="block font-extrabold text-slate-800 mb-1.5">Arahan / Tanggapan Resmi Owner <span class="text-rose-600">*</span></label>
                    <div class="flex flex-wrap gap-1.5 mb-2">
                        <button type="button" onclick="setSosPreset('Disetujui. Silakan lanjutkan proses di POS sesuai prosedur dan lampirkan bukti pendukung.')"
                                class="px-2.5 py-1 rounded-md bg-slate-100 hover:bg-amber-100 text-slate-700 hover:text-amber-900 border border-slate-200 text-[11px] font-bold transition cursor-pointer">
                            + Setujui Standar
                        </button>
                        <button type="button" onclick="setSosPreset('Disetujui. Nominal transaksi sudah/akan dikoreksi Owner melalui Menu 06 Audit Lock.')"
                                class="px-2.5 py-1 rounded-md bg-slate-100 hover:bg-amber-100 text-slate-700 hover:text-amber-900 border border-slate-200 text-[11px] font-bold transition cursor-pointer">
                            + Koreksi Nominal Menu 06
                        </button>
                    </div>
                    <textarea id="sosCatatanOwnerInput" name="catatan_owner" rows="3" required
                              placeholder="Tuliskan arahan resmi Owner untuk Kasir..."
                              class="w-full rounded-xl border border-slate-300 focus:border-rose-500 text-xs sm:text-sm p-3 text-slate-900"></textarea>
                </div>
            </div>

            <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="closeSosResolveModal()" class="min-h-[40px] px-4 py-2 rounded-xl bg-white border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-100 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white text-xs font-extrabold cursor-pointer">
                    Kirim Keputusan & Simpan Audit
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function escSosHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    window.openSosResolveModalFromBtn = function (btn) {
        const form = document.getElementById('sosResolveForm');
        if (form) form.action = btn.getAttribute('data-url') || '';

        document.getElementById('sosModalTitle').textContent = `S.O.S #${btn.getAttribute('data-id')} — ${btn.getAttribute('data-title')}`;
        document.getElementById('sosModalPelapor').textContent = btn.getAttribute('data-pelapor') || 'Kasir Operasional';
        document.getElementById('sosModalKeterangan').textContent = `"${btn.getAttribute('data-keterangan') || '-'}"`;
        document.getElementById('sosCatatanOwnerInput').value = '';
        document.getElementById('sosResolveModal')?.classList.remove('hidden');
    };

    window.closeSosResolveModal = function () {
        document.getElementById('sosResolveModal')?.classList.add('hidden');
    };

    window.setSosPreset = function (text) {
        const inputEl = document.getElementById('sosCatatanOwnerInput');
        if (inputEl) {
            inputEl.value = text;
            inputEl.focus();
        }
    };

    window.submitSosAjax = async function (e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': formData.get('_token'),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            });
            const data = await res.json();
            if (!res.ok) {
                window.showMonToast(data.message || 'Gagal menyelesaikan tiket S.O.S.', true);
                return;
            }
            window.closeSosResolveModal();
            window.showMonToast(data.message || 'Tiket S.O.S berhasil diselesaikan.');
            await window.syncMonitoringRealtime();
        } catch (err) {
            form.submit();
        }
    };

    window.renderSosEscalationPanel = function (sosPayload) {
        const section = document.getElementById('sosEscalationSection');
        const pill = document.getElementById('sosCounterPill');
        const container = document.getElementById('sosCardsContainer');
        const trxUrl = "{{ route('superadmin.transaksi') }}";
        if (!section || !pill || !container || !sosPayload) return;

        const count = Number(sosPayload.count || 0);
        const items = Array.isArray(sosPayload.items) ? sosPayload.items : [];

        if (count === 0 || items.length === 0) {
            section.classList.add('hidden');
            return;
        }

        section.classList.remove('hidden');
        pill.textContent = `${count} TIKET DARURAT`;

        container.innerHTML = items.map(item => `
            <div class="p-4 rounded-xl bg-white border border-rose-200 hover:border-rose-400 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3 transition">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded bg-rose-600 text-white font-mono text-[11px] font-black tracking-wider">${escSosHtml(item.code)}</span>
                        <span class="font-extrabold text-rose-950 text-xs sm:text-sm">${escSosHtml(item.jenis_error || 'Kendala Operasional')}</span>
                        <span class="px-2.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 text-[11px] font-bold">Pelapor: ${escSosHtml(item.pelapor || 'Kasir Operasional')}</span>
                        ${item.transaksi_id ? `<a href="${trxUrl}" class="px-2.5 py-0.5 rounded bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 font-mono text-[11px] font-extrabold transition">Terkait Transaksi #${escSosHtml(item.transaksi_id)} ↗</a>` : ''}
                        <span class="text-[11px] font-mono text-slate-500">• ${escSosHtml(item.waktu || '-')}</span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-700 mt-2 font-medium bg-rose-50/70 border-l-2 border-rose-500 pl-3 py-1.5 rounded-r-lg">
                        "${escSosHtml(item.keterangan_kasir || '-')}"
                    </p>
                </div>
                <button type="button"
                        data-url="${escSosHtml(item.resolve_url)}"
                        data-id="${escSosHtml(item.id)}"
                        data-title="${escSosHtml(item.jenis_error || 'Kendala Operasional')}"
                        data-pelapor="${escSosHtml(item.pelapor || 'Kasir Operasional')}"
                        data-keterangan="${escSosHtml(item.keterangan_kasir || '-')}"
                        onclick="openSosResolveModalFromBtn(this)"
                        class="min-h-[42px] px-4 py-2.5 rounded-xl bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white text-xs font-extrabold shrink-0 transition shadow-sm cursor-pointer">
                    Putuskan & Beri Arahan →
                </button>
            </div>
        `).join('');
    };
</script>
@endpush
