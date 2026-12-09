@php
    $tpl = $spkTemplate ?? \App\Http\Controllers\SuperAdmin\MonitoringController::getSpkTemplate();
    $sampleQrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&margin=4&data=SPK-0001';
@endphp

{{-- ======================================================================= --}}
{{-- TABEL RADAR ANTREAN & KONTROL KERTAS SPK (LIVE STREAM)                  --}}
{{-- ======================================================================= --}}
<div class="lux-card rounded-2xl bg-white border border-slate-200/90 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-slate-200 bg-gradient-to-r from-slate-50 via-white to-amber-50/40 flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="px-2.5 py-0.5 rounded bg-gradient-to-r from-violet-600 to-purple-700 text-white font-mono text-[10px] font-black uppercase tracking-wider">SPK STREAM</span>
                <h2 class="font-hud text-lg font-bold text-slate-900 uppercase tracking-wide">Radar Antrean & Dokumen SPK Aktif</h2>

                <button type="button"
                        onclick="openMasterSpkModal()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-orange-500 text-slate-950 font-mono text-[11px] font-black shadow-sm shadow-amber-500/25 transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Lihat & Edit Kertas SPK</span>
                </button>
            </div>
            <p class="text-xs text-slate-600 mt-1">
                Klik <strong>Kelola SPK ⚡</strong> pada baris kendaraan untuk mengubah status, mengedit isi SPK, atau mencetak dokumen SPK A4.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Filter Pills --}}
            <div class="inline-flex flex-wrap rounded-xl bg-slate-100 p-1 gap-1 text-[11px] font-extrabold" id="spkFilterTabs">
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
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-900 text-amber-300 font-mono text-[10px] uppercase tracking-wider">
                    <th class="py-3 px-4">Kode SPK & Masuk</th>
                    <th class="py-3 px-4">Pelanggan</th>
                    <th class="py-3 px-4">Kendaraan</th>
                    <th class="py-3 px-4">Layanan</th>
                    <th class="py-3 px-4">Estimasi</th>
                    <th class="py-3 px-4 text-center">Status</th>
                    <th class="py-3 px-4 text-right">Kontrol Owner & SPK</th>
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

{{-- ======================================================================= --}}
{{-- SLIDE-OVER DRAWER: INSPEKTOR & EDITOR SPK KENDARAAN                     --}}
{{-- ======================================================================= --}}
<div id="spkInspectorBackdrop" onclick="closeSpkInspectorDrawer()" class="fixed inset-0 z-40 hidden bg-slate-950/60 backdrop-blur-sm"></div>

<aside id="spkInspectorDrawer"
       class="fixed inset-y-0 right-0 z-50 w-full max-w-lg bg-white shadow-2xl border-l-2 border-amber-400 transform translate-x-full transition-transform duration-300 flex flex-col">

    <div class="px-5 py-4 bg-gradient-to-r from-slate-950 via-purple-950 to-slate-900 text-white flex items-center justify-between shrink-0">
        <div>
            <span id="inspSpkCode" class="font-mono text-[10px] font-extrabold text-amber-300 uppercase">SPK-0000</span>
            <h3 id="inspHeaderTitle" class="font-hud text-lg font-bold mt-0.5">Kelola SPK Kendaraan</h3>
        </div>
        <button type="button" onclick="closeSpkInspectorDrawer()" class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white font-bold cursor-pointer">✕</button>
    </div>

    <div class="p-5 overflow-y-auto flex-1 space-y-5 text-xs">
        <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200 flex items-center justify-between gap-3">
            <div>
                <div id="inspCustomerName" class="font-extrabold text-slate-900 text-sm">-</div>
                <div id="inspVehicleInfo" class="text-slate-600 font-semibold mt-0.5">-</div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <a id="inspWaLink" href="#" target="_blank" class="hidden px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-mono text-[10px] font-black">WhatsApp</a>
                <a id="inspPrintLink" href="#" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-indigo-700 text-amber-300 hover:text-white font-mono text-[10px] font-black">Cetak A4 ↗</a>
            </div>
        </div>

        {{-- Form 1: Ubah Status Pengerjaan --}}
        <form id="inspStatusForm" method="POST" action="" onsubmit="submitInspectorStatusAjax(event)" class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
            @csrf
            <div class="font-mono text-[10px] font-black uppercase tracking-wider text-purple-800">1. INTERVENSI STATUS PENGERJAAN</div>
            <select id="inspStatusSelect" name="status" required class="w-full rounded-xl bg-white border border-slate-300 p-2.5 text-xs font-bold text-slate-900">
                <option value="pending">MENUNGGU ANTREAN (Pending)</option>
                <option value="in_progress">SEDANG DIKERJAKAN DI BAY (In Progress)</option>
                <option value="waiting_approval">HOLD / KONFIRMASI SPAREPART (Waiting Approval)</option>
                <option value="ready">SELESAI / SIAP BAYAR DI KASIR (Ready)</option>
                <option value="cancelled">BATALKAN SPK (Cancelled)</option>
            </select>
            <input type="text" name="alasan_override" value="Pembaruan status melalui Inspektor SPK SuperAdmin" required
                   class="w-full rounded-xl bg-white border border-slate-300 p-2.5 text-xs text-slate-800" placeholder="Alasan perubahan status...">
            <button type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-purple-700 to-indigo-700 hover:from-purple-800 hover:to-indigo-800 text-white font-mono text-xs font-black uppercase tracking-wider cursor-pointer">
                Terapkan Status Baru
            </button>
        </form>

        {{-- Form 2: Edit Rincian SPK --}}
        <form id="inspEditForm" method="POST" action="" onsubmit="submitInspectorEditAjax(event)" class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
            @csrf
            @method('PUT')
            <div class="font-mono text-[10px] font-black uppercase tracking-wider text-amber-800">2. EDIT RINCIAN DOKUMEN SPK</div>

            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Jenis Layanan</label>
                    <input type="text" id="inspTypeInput" name="booking_type" required class="w-full rounded-xl bg-white border border-slate-300 p-2.5 text-xs font-bold text-slate-900">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Estimasi Biaya (Rp)</label>
                    <input type="number" id="inspPriceInput" name="total_price" min="0" class="w-full rounded-xl bg-white border border-slate-300 p-2.5 font-mono text-xs font-bold text-slate-900">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Keluhan Pelanggan</label>
                <textarea id="inspComplaintInput" name="complaint" rows="2" class="w-full rounded-xl bg-white border border-slate-300 p-2.5 text-xs text-slate-900"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Catatan Teknis Mekanik</label>
                <textarea id="inspNotesInput" name="mechanic_notes" rows="2" class="w-full rounded-xl bg-white border border-slate-300 p-2.5 text-xs text-slate-900"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Alasan Perubahan (Audit Trail)</label>
                <input type="text" name="alasan_edit_spk" value="Penyesuaian rincian SPK oleh SuperAdmin" required class="w-full rounded-xl bg-white border border-slate-300 p-2.5 text-xs text-slate-800">
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-orange-500 text-slate-950 font-mono text-xs font-black uppercase tracking-wider cursor-pointer">
                Simpan Perubahan SPK
            </button>
        </form>
    </div>
</aside>

{{-- ======================================================================= --}}
{{-- MODAL MASTER TEMPLATE KERTAS SPK GLOBAL                                 --}}
{{-- ======================================================================= --}}
<div id="masterSpkModal" class="fixed inset-0 z-50 hidden bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-2 sm:p-4">
    <div class="bg-white rounded-2xl max-w-7xl w-full max-h-[95vh] flex flex-col overflow-hidden border-2 border-amber-400 shadow-2xl">
        <div class="px-5 py-3.5 bg-gradient-to-r from-slate-950 via-slate-900 to-amber-950 text-white flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3">
                <span class="px-2.5 py-1 rounded-md bg-amber-400 text-slate-950 font-mono text-[10px] font-black uppercase tracking-wider">MASTER KERTAS SPK</span>
                <div>
                    <h3 class="font-hud text-base sm:text-lg font-bold tracking-wide">Pratinjau & Editor Bentuk Kertas SPK A4</h3>
                    <p class="text-[11px] text-slate-300">Tersinkron 100% dengan cetakan Kasir & Scan OCR POS.</p>
                </div>
            </div>
            <button type="button" onclick="closeMasterSpkModal()" class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white font-bold cursor-pointer">✕</button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 flex-1 overflow-y-auto">
            <div class="lg:col-span-7 bg-slate-200/90 p-4 sm:p-6 overflow-y-auto border-b lg:border-b-0 lg:border-r border-slate-300">
                <div class="bg-white shadow-xl border border-slate-400 p-5 sm:p-7 text-slate-900 font-sans text-xs mx-auto max-w-[19.5cm]">
                    <div class="flex justify-between items-start border-b-2 border-black pb-3.5 mb-4 gap-3">
                        <div class="flex items-center gap-3">
                            <img src="{{ asset('images/Logo Bengkel.png') }}" alt="Logo" style="width: 48px; height: 48px; max-width: 48px;" class="object-contain shrink-0">
                            <div>
                                <div id="prevTplNama" class="text-xl font-black uppercase tracking-tighter text-black">{{ $tpl['nama_bengkel'] }}</div>
                                <div id="prevTplAlamat" class="text-[9.5px] font-bold text-slate-600 mt-0.5">{{ $tpl['alamat_bengkel'] }}</div>
                                <div id="prevTplSubjudul" class="text-[9px] font-semibold text-slate-500">{{ $tpl['subjudul_kop'] }}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2.5 shrink-0">
                            <div class="text-right">
                                <span id="prevTplJudul" class="bg-slate-900 text-white px-2.5 py-0.5 text-[10px] font-black uppercase tracking-widest inline-block">{{ $tpl['judul_dokumen'] }}</span>
                                <div class="text-[10.5px] font-black font-mono mt-1 text-black">ID: SPK-0001</div>
                            </div>
                            <div class="border-2 border-black p-1 bg-white text-center shrink-0">
                                <img src="{{ $sampleQrUrl }}" alt="QR" style="width: 48px; height: 48px; max-width: 48px;" class="block">
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div id="prevTplBag1" class="bg-slate-900 text-white border border-black px-2.5 py-1 text-[9px] font-black uppercase tracking-widest">
                            {{ $tpl['judul_bagian_1'] }}
                        </div>
                        <div id="prevTplChecklistGrid" class="grid grid-cols-2 border-x border-b border-black text-[9.5px]"></div>
                    </div>

                    <div class="mb-4">
                        <div id="prevTplBag2" class="bg-slate-900 text-white border border-black px-2.5 py-1 text-[9px] font-black uppercase tracking-widest">
                            {{ $tpl['judul_bagian_2'] }}
                        </div>
                        <table class="w-full border-collapse border-x border-b border-black text-[9.5px]">
                            <thead>
                                <tr class="bg-slate-100 border-b border-black text-[8.5px] font-black uppercase text-black">
                                    <th class="border-r border-black py-1 px-1.5 w-7 text-center">No</th>
                                    <th class="border-r border-black py-1 px-2 text-left">Uraian Pekerjaan / Nama Sparepart</th>
                                    <th class="border-r border-black py-1 px-1.5 w-10 text-center">Qty</th>
                                    <th class="py-1 px-1.5 w-24 text-center">Harga</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for ($r = 1; $r <= 6; $r++)
                                    <tr class="border-b border-black h-6">
                                        <td class="border-r border-black text-center font-mono font-bold text-black">{{ $r }}</td>
                                        <td class="border-r border-black px-2"></td>
                                        <td class="border-r border-black px-1.5 text-center"></td>
                                        <td class="px-1.5"></td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>

                    <div class="border border-black rounded p-2 mb-5">
                        <div id="prevTplBag3" class="text-[8.5px] font-black uppercase tracking-widest text-black mb-1">{{ $tpl['judul_bagian_3'] }}</div>
                        <div class="border-b border-dashed border-slate-400 h-4"></div>
                    </div>

                    <div class="grid grid-cols-3 gap-4 text-center text-[9.5px] text-black">
                        <div>
                            <div id="prevTplTtdKiri" class="font-bold uppercase text-[9px]">{{ $tpl['ttd_kiri'] }}</div>
                            <div class="h-10"></div>
                            <div class="border-t border-black pt-0.5 font-bold">( Kasir )</div>
                        </div>
                        <div>
                            <div id="prevTplTtdTengah" class="font-bold uppercase text-[9px]">{{ $tpl['ttd_tengah'] }}</div>
                            <div class="h-10"></div>
                            <div class="border-t border-black pt-0.5 font-bold">( Mekanik )</div>
                        </div>
                        <div>
                            <div id="prevTplTtdKanan" class="font-bold uppercase text-[9px]">{{ $tpl['ttd_kanan'] }}</div>
                            <div class="h-10"></div>
                            <div class="border-t border-black pt-0.5 font-bold">( Pelanggan )</div>
                        </div>
                    </div>

                    <div id="prevTplFooter" class="text-[8.5px] text-center text-slate-500 mt-3 font-mono">{{ $tpl['catatan_kaki'] }}</div>
                </div>
            </div>

            <form method="POST" action="{{ route('superadmin.monitoring.spk_template.update') }}" class="lg:col-span-5 flex flex-col justify-between bg-white">
                @csrf
                @method('PUT')

                <div class="p-5 space-y-3 overflow-y-auto text-xs">
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block font-extrabold text-slate-800 mb-1">Nama Bengkel</label>
                            <input type="text" id="inpTplNama" name="nama_bengkel" value="{{ $tpl['nama_bengkel'] }}" required oninput="syncMasterSpkPreview()" class="w-full rounded-xl border border-slate-300 text-xs font-bold p-2 text-slate-900">
                        </div>
                        <div>
                            <label class="block font-extrabold text-slate-800 mb-1">Judul Dokumen</label>
                            <input type="text" id="inpTplJudul" name="judul_dokumen" value="{{ $tpl['judul_dokumen'] }}" required oninput="syncMasterSpkPreview()" class="w-full rounded-xl border border-slate-300 text-xs font-bold p-2 text-slate-900">
                        </div>
                    </div>

                    <div>
                        <label class="block font-extrabold text-slate-800 mb-1">Alamat Bengkel</label>
                        <input type="text" id="inpTplAlamat" name="alamat_bengkel" value="{{ $tpl['alamat_bengkel'] }}" required oninput="syncMasterSpkPreview()" class="w-full rounded-xl border border-slate-300 text-xs p-2 text-slate-900">
                    </div>

                    <div>
                        <label class="block font-extrabold text-slate-800 mb-1">Subjudul Kop</label>
                        <input type="text" id="inpTplSubjudul" name="subjudul_kop" value="{{ $tpl['subjudul_kop'] }}" oninput="syncMasterSpkPreview()" class="w-full rounded-xl border border-slate-300 text-xs p-2 text-slate-900">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="font-extrabold text-slate-800">Checklist Pemeriksaan Unit</label>
                            <button type="button" onclick="addMasterChecklistItem()" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-mono text-[10px] font-extrabold cursor-pointer">+ Tambah Poin</button>
                        </div>
                        <input type="text" id="inpTplBag1" name="judul_bagian_1" value="{{ $tpl['judul_bagian_1'] }}" required oninput="syncMasterSpkPreview()" class="w-full rounded-xl border border-slate-300 text-[11px] font-bold p-2 mb-2 text-slate-900">
                        <div id="masterChecklistContainer" class="space-y-1.5 max-h-40 overflow-y-auto">
                            @foreach ($tpl['checklist_items'] as $chkItem)
                                <div class="tpl-chk-row flex items-center gap-1.5">
                                    <input type="text" name="checklist_items[]" value="{{ $chkItem }}" oninput="syncMasterSpkPreview()" class="tpl-chk-input w-full rounded-lg border border-slate-300 text-[11px] p-1.5 text-slate-900">
                                    <button type="button" onclick="removeMasterChecklistItem(this)" class="w-7 h-7 rounded-lg bg-rose-100 hover:bg-rose-600 text-rose-700 hover:text-white font-bold text-[10px] shrink-0 cursor-pointer">✕</button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block font-extrabold text-slate-800 mb-1">Judul Bagian II</label>
                        <input type="text" id="inpTplBag2" name="judul_bagian_2" value="{{ $tpl['judul_bagian_2'] }}" required oninput="syncMasterSpkPreview()" class="w-full rounded-xl border border-slate-300 text-[11px] font-bold p-2 text-slate-900">
                    </div>

                    <div>
                        <label class="block font-extrabold text-slate-800 mb-1">Judul Bagian III</label>
                        <input type="text" id="inpTplBag3" name="judul_bagian_3" value="{{ $tpl['judul_bagian_3'] }}" required oninput="syncMasterSpkPreview()" class="w-full rounded-xl border border-slate-300 text-[11px] font-bold p-2 text-slate-900">
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block font-extrabold text-slate-800 mb-1 text-[10px]">TTD Kiri</label>
                            <input type="text" id="inpTplTtdKiri" name="ttd_kiri" value="{{ $tpl['ttd_kiri'] }}" required oninput="syncMasterSpkPreview()" class="w-full rounded-lg border border-slate-300 text-[11px] p-1.5 text-slate-900">
                        </div>
                        <div>
                            <label class="block font-extrabold text-slate-800 mb-1 text-[10px]">TTD Tengah</label>
                            <input type="text" id="inpTplTtdTengah" name="ttd_tengah" value="{{ $tpl['ttd_tengah'] }}" required oninput="syncMasterSpkPreview()" class="w-full rounded-lg border border-slate-300 text-[11px] p-1.5 text-slate-900">
                        </div>
                        <div>
                            <label class="block font-extrabold text-slate-800 mb-1 text-[10px]">TTD Kanan</label>
                            <input type="text" id="inpTplTtdKanan" name="ttd_kanan" value="{{ $tpl['ttd_kanan'] }}" required oninput="syncMasterSpkPreview()" class="w-full rounded-lg border border-slate-300 text-[11px] p-1.5 text-slate-900">
                        </div>
                    </div>

                    <div>
                        <label class="block font-extrabold text-slate-800 mb-1">Catatan Kaki</label>
                        <input type="text" id="inpTplFooter" name="catatan_kaki" value="{{ $tpl['catatan_kaki'] }}" oninput="syncMasterSpkPreview()" class="w-full rounded-xl border border-slate-300 text-[11px] p-2 text-slate-900">
                    </div>
                </div>

                <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2 shrink-0">
                    <button type="button" onclick="closeMasterSpkModal()" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-slate-700 text-xs font-bold cursor-pointer">Tutup</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-gradient-to-r from-amber-400 to-orange-500 hover:from-amber-500 hover:to-orange-600 text-slate-950 text-xs font-black shadow-md shadow-amber-500/25 cursor-pointer">Luncurkan Kertas SPK</button>
                </div>
            </form>
        </div>
    </div>
</div>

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

    window.openMasterSpkModal = function () {
        syncMasterSpkPreview();
        document.getElementById('masterSpkModal')?.classList.remove('hidden');
    };

    window.closeMasterSpkModal = function () {
        document.getElementById('masterSpkModal')?.classList.add('hidden');
    };

    window.addMasterChecklistItem = function () {
        const container = document.getElementById('masterChecklistContainer');
        const div = document.createElement('div');
        div.className = 'tpl-chk-row flex items-center gap-1.5';
        div.innerHTML = `
            <input type="text" name="checklist_items[]" value="" placeholder="Tulis poin pemeriksaan baru..." oninput="syncMasterSpkPreview()" class="tpl-chk-input w-full rounded-lg border border-amber-400 bg-amber-50/40 text-[11px] p-1.5 font-semibold text-slate-900">
            <button type="button" onclick="removeMasterChecklistItem(this)" class="w-7 h-7 rounded-lg bg-rose-100 hover:bg-rose-600 text-rose-700 hover:text-white font-bold text-[10px] shrink-0 cursor-pointer">✕</button>
        `;
        container.appendChild(div);
        div.querySelector('input').focus();
        syncMasterSpkPreview();
    };

    window.removeMasterChecklistItem = function (btn) {
        btn.closest('.tpl-chk-row').remove();
        syncMasterSpkPreview();
    };

    window.syncMasterSpkPreview = function () {
        document.getElementById('prevTplNama').textContent      = document.getElementById('inpTplNama').value || 'AUTO BARITO GARAGE';
        document.getElementById('prevTplJudul').textContent     = document.getElementById('inpTplJudul').value || 'S.P.K MEKANIK';
        document.getElementById('prevTplAlamat').textContent    = document.getElementById('inpTplAlamat').value || '-';
        document.getElementById('prevTplSubjudul').textContent  = document.getElementById('inpTplSubjudul').value || '';
        document.getElementById('prevTplBag1').textContent      = document.getElementById('inpTplBag1').value || 'I. Checklist Pemeriksaan';
        document.getElementById('prevTplBag2').textContent      = document.getElementById('inpTplBag2').value || 'II. Rincian Tindakan Mekanik';
        document.getElementById('prevTplBag3').textContent      = document.getElementById('inpTplBag3').value || 'III. Catatan Hasil Pemeriksaan';
        document.getElementById('prevTplTtdKiri').textContent   = document.getElementById('inpTplTtdKiri').value || 'Kasir';
        document.getElementById('prevTplTtdTengah').textContent = document.getElementById('inpTplTtdTengah').value || 'Mekanik';
        document.getElementById('prevTplTtdKanan').textContent  = document.getElementById('inpTplTtdKanan').value || 'Pelanggan';
        document.getElementById('prevTplFooter').textContent    = document.getElementById('inpTplFooter').value || '';

        const items = [];
        document.querySelectorAll('#masterChecklistContainer .tpl-chk-input').forEach(inp => {
            const val = inp.value.trim();
            if (val) items.push(val);
        });

        const grid = document.getElementById('prevTplChecklistGrid');
        grid.innerHTML = items.map((label, idx) => `
            <div class="px-2.5 py-1 flex items-center justify-between border-b border-slate-300 ${idx % 2 === 0 ? 'border-r border-slate-300' : ''}">
                <span class="font-semibold text-black">${idx + 1}. ${label.replace(/</g, '&lt;')}</span>
                <span class="font-mono text-[9px] font-bold text-black shrink-0 ml-1">[ ] OK &nbsp;[ ] TDK</span>
            </div>
        `).join('');
    };
</script>
@endpush
