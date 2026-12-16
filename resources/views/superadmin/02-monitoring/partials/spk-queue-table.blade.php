{{-- TABEL RADAR ANTREAN & KONTROL KERTAS SPK --}}
<div class="lux-card rounded-2xl bg-white border border-slate-200/90 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-slate-200 bg-gradient-to-r from-slate-50 via-white to-amber-50/40 flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="px-2.5 py-0.5 rounded bg-gradient-to-r from-violet-600 to-purple-700 text-white font-mono text-[11px] font-black uppercase tracking-wider">SPK STREAM</span>
                <h2 class="font-hud text-lg font-bold text-slate-900 uppercase tracking-wide">Radar Antrean & Dokumen SPK Aktif</h2>

                <button type="button"
                        onclick="openMasterSpkModal()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-orange-500 text-slate-950 font-mono text-xs font-black shadow-sm shadow-amber-500/25 transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Lihat & Edit Kertas SPK</span>
                </button>
            </div>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Klik <strong>Kelola SPK ⚡</strong> pada baris kendaraan untuk mengubah status, mengedit isi SPK, atau mencetak dokumen SPK A4.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Filter Pills --}}
            <div class="inline-flex flex-wrap rounded-xl bg-slate-100 p-1 gap-1 text-xs font-extrabold" id="spkFilterTabs">
                <button type="button" onclick="setSpkFilter('all', this)" class="spk-tab px-3 py-1.5 rounded-lg bg-slate-900 text-amber-300 shadow-xs transition cursor-pointer">Semua</button>
                <button type="button" onclick="setSpkFilter('in_progress', this)" class="spk-tab px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition cursor-pointer">Dikerjakan</button>
                <button type="button" onclick="setSpkFilter('pending', this)" class="spk-tab px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition cursor-pointer">Menunggu</button>
                <button type="button" onclick="setSpkFilter('waiting_approval', this)" class="spk-tab px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition cursor-pointer">Hold Part</button>
                <button type="button" onclick="setSpkFilter('ready', this)" class="spk-tab px-3 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition cursor-pointer">Siap Bayar</button>
            </div>

            {{-- Search Box --}}
            <input type="text"
                   oninput="window.monSearchQuery = this.value; window.renderSpkTable();"
                   placeholder="Cari Nopol / Pelanggan / SPK..."
                   class="rounded-xl border border-slate-300 focus:border-purple-500 focus:outline-none text-xs px-3.5 py-2 w-full sm:w-56 font-medium text-slate-900">
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs sm:text-sm">
            <thead>
                <tr class="bg-slate-900 text-amber-300 font-mono text-[11px] uppercase tracking-wider">
                    <th class="py-3.5 px-4">Kode SPK & Masuk</th>
                    <th class="py-3.5 px-4">Pelanggan</th>
                    <th class="py-3.5 px-4">Kendaraan</th>
                    <th class="py-3.5 px-4">Layanan</th>
                    <th class="py-3.5 px-4">Estimasi</th>
                    <th class="py-3.5 px-4 text-center">Status</th>
                    <th class="py-3.5 px-4 text-right">Kontrol Owner & SPK</th>
                </tr>
            </thead>
            <tbody id="spkQueueTableBody" class="divide-y divide-slate-200/80">
                <tr>
                    <td colspan="7" class="py-10 text-center text-slate-500 font-semibold bg-white">Memuat data antrean SPK aktif...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

{{-- SLIDE-OVER DRAWER: INSPEKTOR & EDITOR SPK KENDARAAN --}}
<div id="spkInspectorBackdrop" onclick="closeSpkInspectorDrawer()" class="fixed inset-0 z-40 hidden bg-slate-950/60 backdrop-blur-sm"></div>

<aside id="spkInspectorDrawer"
       class="fixed inset-y-0 right-0 z-50 w-full max-w-lg bg-white shadow-2xl border-l-2 border-amber-400 transform translate-x-full transition-transform duration-300 flex flex-col">

    <div class="px-5 py-4 bg-gradient-to-r from-slate-950 via-purple-950 to-slate-900 text-white flex items-center justify-between shrink-0">
        <div>
            <span id="inspSpkCode" class="font-mono text-[11px] font-extrabold text-amber-300 uppercase">SPK-0000</span>
            <h3 id="inspHeaderTitle" class="font-hud text-lg font-bold mt-0.5">Kelola SPK Kendaraan</h3>
        </div>
        <button type="button" onclick="closeSpkInspectorDrawer()" class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white font-bold cursor-pointer">✕</button>
    </div>

    <div class="p-5 overflow-y-auto flex-1 space-y-5 text-xs sm:text-sm">
        <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200 flex items-center justify-between gap-3">
            <div>
                <div id="inspCustomerName" class="font-extrabold text-slate-900 text-sm">-</div>
                <div id="inspVehicleInfo" class="text-slate-600 font-semibold mt-0.5 text-xs">-</div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <a id="inspWaLink" href="#" target="_blank" class="hidden px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-mono text-[11px] font-black">WhatsApp</a>
                <a id="inspPrintLink" href="#" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-indigo-700 text-amber-300 hover:text-white font-mono text-[11px] font-black">Cetak A4 ↗</a>
            </div>
        </div>

        {{-- Form 1: Ubah Status Pengerjaan --}}
        <form id="inspStatusForm" method="POST" action="" onsubmit="submitInspectorStatusAjax(event)" class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
            @csrf
            <div class="font-mono text-[11px] font-black uppercase tracking-wider text-purple-800">1. INTERVENSI STATUS PENGERJAAN</div>
            <select id="inspStatusSelect" name="status" required class="w-full rounded-xl bg-white border border-slate-300 p-2.5 text-xs font-bold text-slate-900">
                <option value="pending">MENUNGGU ANTREAN (Pending)</option>
                <option value="in_progress">SEDANG DIKERJAKAN DI BAY (In Progress)</option>
                <option value="waiting_approval">HOLD / KONFIRMASI SPAREPART (Waiting Approval)</option>
                <option value="ready">SELESAI / SIAP BAYAR DI KASIR (Ready)</option>
                <option value="cancelled">BATALKAN SPK (Cancelled)</option>
            </select>
            <input type="text" name="alasan_override" value="Pembaruan status melalui Inspektor SPK SuperAdmin" required
                   class="w-full rounded-xl bg-white border border-slate-300 p-2.5 text-xs text-slate-800" placeholder="Alasan perubahan status...">
            <button type="submit" class="min-h-[42px] w-full py-2.5 rounded-xl bg-gradient-to-r from-purple-700 to-indigo-700 hover:from-purple-800 hover:to-indigo-800 text-white font-mono text-xs font-black uppercase tracking-wider cursor-pointer">
                Terapkan Status Baru
            </button>
        </form>

        {{-- Form 2: Edit Rincian SPK --}}
        <form id="inspEditForm" method="POST" action="" onsubmit="submitInspectorEditAjax(event)" class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
            @csrf
            @method('PUT')
            <div class="font-mono text-[11px] font-black uppercase tracking-wider text-amber-800">2. EDIT RINCIAN DOKUMEN SPK</div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold text-slate-700 mb-1 text-xs">Jenis Layanan</label>
                    <input type="text" id="inspTypeInput" name="booking_type" required class="w-full rounded-xl bg-white border border-slate-300 p-2.5 text-xs font-bold text-slate-900">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1 text-xs">Estimasi Biaya (Rp)</label>
                    <input type="number" id="inspPriceInput" name="total_price" min="0" class="w-full rounded-xl bg-white border border-slate-300 p-2.5 font-mono text-xs font-bold text-slate-900">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1 text-xs">Keluhan Pelanggan</label>
                <textarea id="inspComplaintInput" name="complaint" rows="2" class="w-full rounded-xl bg-white border border-slate-300 p-2.5 text-xs text-slate-900"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1 text-xs">Catatan Teknis Mekanik</label>
                <textarea id="inspNotesInput" name="mechanic_notes" rows="2" class="w-full rounded-xl bg-white border border-slate-300 p-2.5 text-xs text-slate-900"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1 text-xs">Alasan Perubahan (Audit Trail)</label>
                <input type="text" name="alasan_edit_spk" value="Penyesuaian rincian SPK oleh SuperAdmin" required class="w-full rounded-xl bg-white border border-slate-300 p-2.5 text-xs text-slate-800">
            </div>

            <button type="submit" class="min-h-[42px] w-full py-2.5 rounded-xl bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-orange-500 text-slate-950 font-mono text-xs font-black uppercase tracking-wider cursor-pointer">
                Simpan Perubahan SPK
            </button>
        </form>
    </div>
</aside>

{{-- MODAL MASTER TEMPLATE KERTAS SPK GLOBAL (DIPISAH KE PARTIAL MANDIRI) --}}
@include('superadmin.02-monitoring.partials.master-spk-modal')

@push('scripts')
<script>
    window.setSpkFilter = function (filter, btn) {
        window.monActiveFilter = filter;
        document.querySelectorAll('.spk-tab').forEach(el => {
            el.classList.remove('bg-slate-900', 'text-amber-300', 'shadow-xs');
            el.classList.add('text-slate-600');
        });
        btn.classList.add('bg-slate-900', 'text-amber-300', 'shadow-xs');
        btn.classList.remove('text-slate-600');
        window.renderSpkTable();
    };

    window.openSpkInspectorDrawer = function (item) {
        document.getElementById('inspSpkCode').textContent      = `${item.spk_code} • ${item.waktu_masuk}`;
        document.getElementById('inspHeaderTitle').textContent  = `${item.plate} — ${item.vehicle_name}`;
        document.getElementById('inspCustomerName').textContent = `${item.customer} (${item.phone})`;
        document.getElementById('inspVehicleInfo').textContent  = `${item.layanan} • ${item.estimasi}`;

        const waLink = document.getElementById('inspWaLink');
        if (item.wa_url) {
            waLink.href = item.wa_url;
            waLink.classList.remove('hidden');
        } else {
            waLink.classList.add('hidden');
        }

        document.getElementById('inspPrintLink').href = `${item.spk_print_url}?preview=1`;
        document.getElementById('inspStatusForm').action = item.update_url;
        document.getElementById('inspStatusSelect').value = item.status_group;

        document.getElementById('inspEditForm').action = item.spk_edit_url;
        document.getElementById('inspTypeInput').value = item.layanan || '';
        document.getElementById('inspPriceInput').value = item.total_price || 0;
        document.getElementById('inspComplaintInput').value = item.complaint || '';
        document.getElementById('inspNotesInput').value = item.mechanic_notes || '';

        document.getElementById('spkInspectorBackdrop')?.classList.remove('hidden');
        document.getElementById('spkInspectorDrawer')?.classList.remove('translate-x-full');
    };

    window.closeSpkInspectorDrawer = function () {
        document.getElementById('spkInspectorBackdrop')?.classList.add('hidden');
        document.getElementById('spkInspectorDrawer')?.classList.add('translate-x-full');
    };

    window.submitInspectorStatusAjax = async function (e) {
        e.preventDefault();
        const form = e.target;
        const fd = new FormData(form);
        const ok = await window.quickUpdateBookingStatus(form.action, fd.get('status'), fd.get('alasan_override'));
        if (ok) window.closeSpkInspectorDrawer();
    };

    window.submitInspectorEditAjax = async function (e) {
        e.preventDefault();
        const form = e.target;
        const fd = new FormData(form);
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': fd.get('_token'),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: fd
            });
            const data = await res.json();
            if (!res.ok) {
                window.showMonToast(data.message || 'Gagal menyimpan SPK.', true);
                return;
            }
            window.closeSpkInspectorDrawer();
            window.showMonToast(data.message || 'Isi SPK berhasil diperbarui.');
            await window.syncMonitoringRealtime();
        } catch (err) {
            form.submit();
        }
    };
</script>
@endpush
