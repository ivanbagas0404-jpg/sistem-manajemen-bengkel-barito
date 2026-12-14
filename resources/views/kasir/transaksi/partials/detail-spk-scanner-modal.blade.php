<div id="detailSpkScannerModal" onclick="if(event.target === this) closeDetailSpkScanner()" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#050B14]/90 backdrop-blur-md p-3 md:p-6 overflow-y-auto">
    <div class="bg-[#0B1120] border border-slate-700/80 rounded-3xl w-full max-w-[1440px] shadow-[0_0_80px_rgba(6,182,212,0.2)] overflow-hidden my-auto">
        <div class="px-6 py-4 bg-slate-950 border-b border-slate-800 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-2xl bg-cyan-500/20 border border-cyan-500/40 text-cyan-300 flex items-center justify-center text-lg">📷</span>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] font-black text-cyan-400 uppercase tracking-widest">UNIT: {{ $platNomor }} • {{ $booking->booking_code }}</span>
                        <span id="detailScanEngineBadge" class="hidden px-2.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[11px] font-black uppercase">READY</span>
                    </div>
                    <h3 class="text-base md:text-lg font-black text-white">Scan Kertas SPK Mekanik & Meja Koreksi Kasir</h3>
                </div>
            </div>
            <button type="button" onclick="closeDetailSpkScanner()" class="w-9 h-9 rounded-xl bg-slate-800 hover:bg-rose-600 text-slate-300 hover:text-white flex items-center justify-center font-black cursor-pointer">✕</button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-800">
            <div class="lg:col-span-5 p-5 bg-[#070C18] flex flex-col justify-between space-y-3">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-black text-slate-200 uppercase">1. Foto / Scan Kertas SPK</span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="startDetailWebcam()" class="px-3 py-1.5 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-black uppercase cursor-pointer">
                                🎥 Buka Kamera
                            </button>
                            <label class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-black uppercase cursor-pointer">
                                📁 Upload Foto
                                <input type="file" accept="image/*" capture="environment" onchange="handleDetailSpkFile(event)" class="hidden">
                            </label>
                        </div>
                    </div>

                    <div class="relative rounded-2xl bg-slate-950 border-2 border-dashed border-slate-700 overflow-hidden min-h-[330px] flex items-center justify-center">
                        <div id="detailSpkPlaceholder" class="p-6 text-center space-y-2">
                            <div class="text-3xl">📄</div>
                            <p class="text-xs font-extrabold text-slate-200">Buka Kamera atau Unggah Foto Kertas SPK Mekanik</p>
                            <p class="text-xs text-slate-400">Tulisan tangan mekanik akan diekstrak ke tabel di sebelah kanan.</p>
                        </div>

                        <div id="detailWebcamWrapper" class="hidden w-full h-full relative">
                            <video id="detailVideoFeed" autoplay playsinline class="w-full max-h-[340px] object-cover"></video>
                            <div class="absolute bottom-3 inset-x-0 flex justify-center gap-2">
                                <button type="button" onclick="captureDetailWebcam()" class="px-5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black uppercase cursor-pointer">
                                    📸 Jepret & Scan SPK
                                </button>
                                <button type="button" onclick="stopDetailWebcam()" class="px-3 py-2 rounded-xl bg-slate-900/90 text-slate-200 text-xs font-bold cursor-pointer">
                                    Tutup
                                </button>
                            </div>
                        </div>

                        <div id="detailPreviewWrap" class="hidden w-full h-[340px] overflow-auto flex items-center justify-center p-2">
                            <img id="detailSpkPreviewImg" src="" alt="Preview SPK" class="max-w-full max-h-full object-contain transition-transform duration-200">
                        </div>

                        <div id="detailSpkLoading" class="hidden absolute inset-0 bg-slate-950/85 flex flex-col items-center justify-center p-6 text-center z-20">
                            <div class="w-10 h-10 rounded-full border-4 border-cyan-500/30 border-t-cyan-400 animate-spin mb-3"></div>
                            <p class="text-xs font-black text-white">Membaca Tulisan Tangan Kertas SPK...</p>
                        </div>
                    </div>

                    <div id="detailImageTools" class="hidden flex items-center justify-between bg-slate-900 border border-slate-800 px-3 py-2 rounded-xl">
                        <span class="text-xs font-bold text-slate-300">Zoom / Putar Foto:</span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="adjustDetailPreview(0.2, 0)" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-xs font-black cursor-pointer">🔍 +</button>
                            <button type="button" onclick="adjustDetailPreview(-0.2, 0)" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-xs font-black cursor-pointer">🔍 -</button>
                            <button type="button" onclick="adjustDetailPreview(0, 90)" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-xs font-black cursor-pointer">↻ 90°</button>
                        </div>
                    </div>
                </div>

                <p id="detailScanStatusNote" class="text-xs text-slate-300 leading-relaxed bg-slate-900/90 border border-slate-800 p-3 rounded-xl">
                    Jika ada baris tulisan tangan mekanik yang tidak terbaca otomatis, klik <strong>"+ Tambah Item Manual"</strong> di samping kanan.
                </p>
            </div>

            <div class="lg:col-span-7 p-5 bg-[#0B1120] flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black text-emerald-400 uppercase">2. Hasil Scan & Tambah Manual Kasir</span>
                        <button type="button" onclick="addDetailScanRow({ item_name: '', item_type: 'repair', qty: 1, unit_price: 0, confidence: 'manual' })"
                                class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black uppercase cursor-pointer">
                            + Tambah Item Manual
                        </button>
                    </div>

                    <div class="rounded-2xl border border-slate-800 bg-slate-950/80 overflow-x-auto max-h-[340px] overflow-y-auto">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-slate-900 text-[11px] font-black uppercase text-slate-300">
                                <tr>
                                    <th class="py-2.5 px-3">Status</th>
                                    <th class="py-2.5 px-3">Nama Pekerjaan / Sparepart</th>
                                    <th class="py-2.5 px-2 w-28">Kategori</th>
                                    <th class="py-2.5 px-2 w-16 text-center">Qty</th>
                                    <th class="py-2.5 px-3 w-32 text-right">Harga</th>
                                    <th class="py-2.5 px-2 w-10"></th>
                                </tr>
                            </thead>
                            <tbody id="detailScanTbody" class="divide-y divide-slate-800 text-xs">
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-slate-400">Belum ada baris. Unggah foto SPK atau klik "+ Tambah Item Manual".</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-xs font-bold text-slate-300 mr-1">Tambah Cepat:</span>
                        <button type="button" onclick="addDetailScanRow({ item_name: 'Tune Up & Bersih TB', item_type: 'repair', qty: 1, unit_price: 175000, confidence: 'manual' })" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-cyan-300 text-xs font-bold cursor-pointer">+ Tune Up</button>
                        <button type="button" onclick="addDetailScanRow({ item_name: 'Oli Mesin Sintetik 4L', item_type: 'part', qty: 1, unit_price: 360000, confidence: 'manual' })" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-300 text-xs font-bold cursor-pointer">+ Oli 4L</button>
                        <button type="button" onclick="addDetailScanRow({ item_name: 'Filter Oli Mesin', item_type: 'part', qty: 1, unit_price: 65000, confidence: 'manual' })" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-300 text-xs font-bold cursor-pointer">+ Filter Oli</button>
                        <button type="button" onclick="addDetailScanRow({ item_name: 'Kampas Rem Depan (Set)', item_type: 'part', qty: 1, unit_price: 360000, confidence: 'manual' })" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-300 text-xs font-bold cursor-pointer">+ Kampas Rem</button>
                    </div>
                </div>

                <form action="{{ route('kasir.transaksi.batch_items', $booking->booking_code) }}" method="POST" onsubmit="return submitDetailBatchSpk(event)"
                      class="p-4 rounded-2xl bg-slate-900 border border-slate-700 flex flex-wrap items-center justify-between gap-3">
                    @csrf
                    <input type="hidden" name="redirect_to_pos" value="0">
                    <div id="detailBatchHiddenInputs"></div>

                    <div>
                        <span class="text-xs font-bold text-slate-300 block">Total Tambahan dari SPK:</span>
                        <span id="detailScanTotalDisplay" class="text-xl font-black font-mono text-emerald-400">Rp 0</span>
                    </div>

                    <button type="submit" class="px-5 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black uppercase tracking-wider cursor-pointer">
                        ✓ Simpan Semua ke Tagihan
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
