@php
    $tpl = $spkTemplate ?? \App\Http\Controllers\SuperAdmin\MonitoringController::getSpkTemplate();
@endphp

<div id="masterSpkModal" onclick="if(event.target === this) closeMasterSpkModal()" class="fixed inset-0 z-50 hidden bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-2 sm:p-4">
    <div class="bg-white rounded-2xl max-w-7xl w-full max-h-[95vh] flex flex-col overflow-hidden border-2 border-amber-400 shadow-2xl">
        <div class="px-5 py-3.5 bg-gradient-to-r from-slate-950 via-slate-900 to-amber-950 text-white flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3">
                <span class="px-2.5 py-1 rounded-md bg-amber-400 text-slate-950 font-mono text-[11px] font-black uppercase tracking-wider">MASTER KERTAS SPK</span>
                <div>
                    <h3 class="font-hud text-base sm:text-lg font-bold tracking-wide">Pratinjau & Editor Bentuk Kertas SPK A4</h3>
                    <p class="text-xs text-slate-300">Tersinkron 100% dengan cetakan Kasir & Scan OCR POS.</p>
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
                                <div id="prevTplAlamat" class="text-[10px] font-bold text-slate-600 mt-0.5">{{ $tpl['alamat_bengkel'] }}</div>
                                <div id="prevTplSubjudul" class="text-[10px] font-semibold text-slate-500">{{ $tpl['subjudul_kop'] }}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2.5 shrink-0">
                            <div class="text-right">
                                <span id="prevTplJudul" class="bg-slate-900 text-white px-2.5 py-0.5 text-[10px] font-black uppercase tracking-widest inline-block">{{ $tpl['judul_dokumen'] }}</span>
                                <div class="text-[11px] font-black font-mono mt-1 text-black">ID: SPK-0001</div>
                            </div>
                            {{-- Offline-Ready Vector QR Code --}}
                            <div class="border-2 border-black p-1 bg-white text-center shrink-0" title="QR Verifikasi SPK">
                                <svg width="46" height="46" viewBox="0 0 21 21" fill="none" xmlns="http://www.w3.org/2000/svg" class="block">
                                    <rect width="21" height="21" fill="#FFFFFF"/>
                                    <path d="M1 1h7v7H1V1zm1 1v5h5V2H2zm1 1h3v3H3V3zm10-2h7v7h-7V1zm1 1v5h5V2h-5zm1 1h3v3h-3V3zM1 13h7v7H1v-7zm1 1v5h5v-5H2zm1 1h3v3H3v-3zm7-13h2v2h-2V2zm0 4h2v2h-2V6zm-1 4h3v2H9v-2zm4 0h2v3h-2v-3zm3 1h3v2h-3v-2zm-5 4h2v4h-2v-4zm3 1h2v3h-2v-3zm3-1h2v2h-2v-2zm-1 3h3v2h-3v-2z" fill="#0F172A"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div id="prevTplBag1" class="bg-slate-900 text-white border border-black px-2.5 py-1 text-[10px] font-black uppercase tracking-widest">
                            {{ $tpl['judul_bagian_1'] }}
                        </div>
                        <div id="prevTplChecklistGrid" class="grid grid-cols-2 border-x border-b border-black text-[10px]"></div>
                    </div>

                    <div class="mb-4">
                        <div id="prevTplBag2" class="bg-slate-900 text-white border border-black px-2.5 py-1 text-[10px] font-black uppercase tracking-widest">
                            {{ $tpl['judul_bagian_2'] }}
                        </div>
                        <table class="w-full border-collapse border-x border-b border-black text-[10px]">
                            <thead>
                                <tr class="bg-slate-100 border-b border-black text-[9.5px] font-black uppercase text-black">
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
                        <div id="prevTplBag3" class="text-[9.5px] font-black uppercase tracking-widest text-black mb-1">{{ $tpl['judul_bagian_3'] }}</div>
                        <div class="border-b border-dashed border-slate-400 h-4"></div>
                    </div>

                    <div class="grid grid-cols-3 gap-4 text-center text-[10px] text-black">
                        <div>
                            <div id="prevTplTtdKiri" class="font-bold uppercase text-[9.5px]">{{ $tpl['ttd_kiri'] }}</div>
                            <div class="h-10"></div>
                            <div class="border-t border-black pt-0.5 font-bold">( Kasir )</div>
                        </div>
                        <div>
                            <div id="prevTplTtdTengah" class="font-bold uppercase text-[9.5px]">{{ $tpl['ttd_tengah'] }}</div>
                            <div class="h-10"></div>
                            <div class="border-t border-black pt-0.5 font-bold">( Mekanik )</div>
                        </div>
                        <div>
                            <div id="prevTplTtdKanan" class="font-bold uppercase text-[9.5px]">{{ $tpl['ttd_kanan'] }}</div>
                            <div class="h-10"></div>
                            <div class="border-t border-black pt-0.5 font-bold">( Pelanggan )</div>
                        </div>
                    </div>

                    <div id="prevTplFooter" class="text-[9.5px] text-center text-slate-500 mt-3 font-mono">{{ $tpl['catatan_kaki'] }}</div>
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
                            <button type="button" onclick="addMasterChecklistItem()" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-mono text-[11px] font-extrabold cursor-pointer">+ Tambah Poin</button>
                        </div>
                        <input type="text" id="inpTplBag1" name="judul_bagian_1" value="{{ $tpl['judul_bagian_1'] }}" required oninput="syncMasterSpkPreview()" class="w-full rounded-xl border border-slate-300 text-xs font-bold p-2 mb-2 text-slate-900">
                        <div id="masterChecklistContainer" class="space-y-1.5 max-h-40 overflow-y-auto">
                            @foreach ($tpl['checklist_items'] as $chkItem)
                                <div class="tpl-chk-row flex items-center gap-1.5">
                                    <input type="text" name="checklist_items[]" value="{{ $chkItem }}" oninput="syncMasterSpkPreview()" class="tpl-chk-input w-full rounded-lg border border-slate-300 text-xs p-1.5 text-slate-900">
                                    <button type="button" onclick="removeMasterChecklistItem(this)" class="w-7 h-7 rounded-lg bg-rose-100 hover:bg-rose-600 text-rose-700 hover:text-white font-bold text-xs shrink-0 cursor-pointer">✕</button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block font-extrabold text-slate-800 mb-1">Judul Bagian II</label>
                        <input type="text" id="inpTplBag2" name="judul_bagian_2" value="{{ $tpl['judul_bagian_2'] }}" required oninput="syncMasterSpkPreview()" class="w-full rounded-xl border border-slate-300 text-xs font-bold p-2 text-slate-900">
                    </div>

                    <div>
                        <label class="block font-extrabold text-slate-800 mb-1">Judul Bagian III</label>
                        <input type="text" id="inpTplBag3" name="judul_bagian_3" value="{{ $tpl['judul_bagian_3'] }}" required oninput="syncMasterSpkPreview()" class="w-full rounded-xl border border-slate-300 text-xs font-bold p-2 text-slate-900">
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block font-extrabold text-slate-800 mb-1 text-[11px]">TTD Kiri</label>
                            <input type="text" id="inpTplTtdKiri" name="ttd_kiri" value="{{ $tpl['ttd_kiri'] }}" required oninput="syncMasterSpkPreview()" class="w-full rounded-lg border border-slate-300 text-xs p-1.5 text-slate-900">
                        </div>
                        <div>
                            <label class="block font-extrabold text-slate-800 mb-1 text-[11px]">TTD Tengah</label>
                            <input type="text" id="inpTplTtdTengah" name="ttd_tengah" value="{{ $tpl['ttd_tengah'] }}" required oninput="syncMasterSpkPreview()" class="w-full rounded-lg border border-slate-300 text-xs p-1.5 text-slate-900">
                        </div>
                        <div>
                            <label class="block font-extrabold text-slate-800 mb-1 text-[11px]">TTD Kanan</label>
                            <input type="text" id="inpTplTtdKanan" name="ttd_kanan" value="{{ $tpl['ttd_kanan'] }}" required oninput="syncMasterSpkPreview()" class="w-full rounded-lg border border-slate-300 text-xs p-1.5 text-slate-900">
                        </div>
                    </div>

                    <div>
                        <label class="block font-extrabold text-slate-800 mb-1">Catatan Kaki</label>
                        <input type="text" id="inpTplFooter" name="catatan_kaki" value="{{ $tpl['catatan_kaki'] }}" oninput="syncMasterSpkPreview()" class="w-full rounded-xl border border-slate-300 text-xs p-2 text-slate-900">
                    </div>
                </div>

                <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2 shrink-0">
                    <button type="button" onclick="closeMasterSpkModal()" class="min-h-[40px] px-4 py-2 rounded-xl bg-white border border-slate-300 text-slate-700 text-xs font-bold cursor-pointer">Tutup</button>
                    <button type="submit" class="min-h-[40px] px-5 py-2 rounded-xl bg-gradient-to-r from-amber-400 to-orange-500 hover:from-amber-500 hover:to-orange-600 text-slate-950 text-xs font-black shadow-md shadow-amber-500/25 cursor-pointer">Luncurkan Kertas SPK</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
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
            <input type="text" name="checklist_items[]" value="" placeholder="Tulis poin pemeriksaan baru..." oninput="syncMasterSpkPreview()" class="tpl-chk-input w-full rounded-lg border border-amber-400 bg-amber-50/40 text-xs p-1.5 font-semibold text-slate-900">
            <button type="button" onclick="removeMasterChecklistItem(this)" class="w-7 h-7 rounded-lg bg-rose-100 hover:bg-rose-600 text-rose-700 hover:text-white font-bold text-xs shrink-0 cursor-pointer">✕</button>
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
                <span class="font-semibold text-black">${idx + 1}. ${label.replace(/&/g, '&amp;').replace(/</g, '&lt;')}</span>
                <span class="font-mono text-[9.5px] font-bold text-black shrink-0 ml-1">[ ] OK &nbsp;[ ] TDK</span>
            </div>
        `).join('');
    };
</script>
@endpush
