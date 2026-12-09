<!-- MODAL: AI SMART SPK VISION SCANNER & MEJA VERIFIKASI KASIR -->
<div id="spkScannerModal" role="dialog" aria-modal="true" aria-labelledby="spkScannerTitle"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-[#050B14]/90 backdrop-blur-md p-3 md:p-6 overflow-y-auto">
    <div class="bg-[#0B1120] border border-slate-700/80 rounded-3xl w-full max-w-[1440px] shadow-[0_0_80px_rgba(6,182,212,0.2)] overflow-hidden my-auto">
        <!-- Top Modal Bar -->
        <div class="px-6 py-4 bg-gradient-to-r from-slate-950 via-[#0E172A] to-slate-950 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-11 h-11 rounded-2xl bg-cyan-500/20 border border-cyan-500/40 text-cyan-300 flex items-center justify-center text-xl">📷</span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded bg-cyan-500/20 text-cyan-300 text-xs font-black uppercase tracking-wider">AI VISION OCR + HYBRID VERIFICATION</span>
                        <span id="scanEngineBadge" class="hidden px-2.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-xs font-black uppercase">READY</span>
                    </div>
                    <h3 id="spkScannerTitle" class="text-base md:text-lg font-black text-white mt-0.5">Smart Scanner Kertas SPK Mekanik & Meja Koreksi Kasir</h3>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <!-- Target Booking Selector -->
                <div class="flex items-center gap-2 bg-slate-900 border border-slate-700 px-3.5 py-2 rounded-xl min-h-[44px]">
                    <label for="scannerTargetBookingSelect" class="text-xs font-extrabold text-slate-300 uppercase">Unit Target:</label>
                    <select id="scannerTargetBookingSelect" onchange="onScannerTargetChanged()"
                            class="bg-transparent text-xs md:text-sm font-black text-cyan-300 focus:outline-none cursor-pointer">
                        <option value="" class="bg-slate-900 text-white">-- Auto-Detect QR SPK / Pilih Mobil --</option>
                        @foreach($activeUnitsJson as $uItem)
                            <option value="{{ $uItem['code'] }}"
                                    data-plate="{{ $uItem['plate'] }}"
                                    data-unit="{{ $uItem['unit'] }}"
                                    {{ (isset($booking) && $booking && $booking->booking_code === $uItem['code']) ? 'selected' : '' }}
                                    class="bg-slate-900 text-white">
                                {{ $uItem['plate'] }} • {{ $uItem['unit'] }} ({{ $uItem['code'] }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="button" onclick="closeSpkScannerModal()" aria-label="Tutup Scanner SPK"
                        class="w-11 h-11 rounded-xl bg-slate-800 hover:bg-rose-600 text-slate-200 hover:text-white flex items-center justify-center font-black text-base transition-colors cursor-pointer">✕</button>
            </div>
        </div>

        <!-- Split Screen Body -->
        <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-800">

            <!-- SISI KIRI (5 Kolom): KAMERA LIVE / UPLOAD FOTO SPK & PRATINJAU ZOOM -->
            <div class="lg:col-span-5 p-5 bg-[#070C18] flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-black text-slate-200 uppercase tracking-wider">1. Ambil / Unggah Foto Kertas SPK</span>
                        <div class="flex items-center gap-2">
                            <button type="button" id="btnStartCam" onclick="startSpkWebcam()"
                                    class="min-h-[40px] px-3.5 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-500 text-white text-xs font-black uppercase tracking-wider cursor-pointer">
                                🎥 Buka Kamera
                            </button>
                            <label class="min-h-[40px] px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-100 border border-slate-600 text-xs font-black uppercase tracking-wider inline-flex items-center cursor-pointer">
                                📁 Upload Foto SPK
                                <input type="file" id="spkFileInput" accept="image/*" capture="environment" onchange="handleSpkFileUpload(event)" class="hidden">
                            </label>
                        </div>
                    </div>

                    <!-- Area Viewport Kamera / Preview Foto SPK -->
                    <div class="relative rounded-2xl bg-slate-950 border-2 border-dashed border-slate-700 overflow-hidden min-h-[340px] flex items-center justify-center">
                        <div id="spkPlaceholderBox" class="p-6 text-center space-y-2.5">
                            <div class="w-14 h-14 mx-auto rounded-2xl bg-cyan-500/10 border border-cyan-500/30 text-cyan-400 flex items-center justify-center text-2xl">📄</div>
                            <p class="text-sm font-extrabold text-slate-100">Arahkan Kertas SPK ke Kamera atau Upload Foto</p>
                            <p class="text-xs text-slate-300 max-w-xs mx-auto leading-relaxed">
                                Sistem otomatis membaca <strong>QR Code tiket</strong> di pojok kanan atas dan mengekstrak <strong>tulisan tangan mekanik</strong> ke tabel di samping.
                            </p>
                        </div>

                        <div id="spkWebcamWrapper" class="hidden w-full h-full relative">
                            <video id="spkVideoFeed" autoplay playsinline class="w-full max-h-[360px] object-cover"></video>
                            <div class="absolute inset-4 border-2 border-cyan-400/70 rounded-xl pointer-events-none flex items-end justify-center pb-2">
                                <span class="px-3 py-1 rounded bg-slate-950/85 text-cyan-200 text-xs font-bold">Posisikan Tabel Pekerjaan & QR Code di dalam bingkai</span>
                            </div>
                            <div class="absolute bottom-3 inset-x-0 flex justify-center gap-2.5">
                                <button type="button" onclick="captureSpkWebcam()" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-emerald-400 hover:bg-emerald-300 text-slate-950 text-xs font-black uppercase tracking-wider shadow-lg cursor-pointer">
                                    📸 Jepret & Scan SPK
                                </button>
                                <button type="button" onclick="stopSpkWebcam()" class="min-h-[44px] px-4 py-2.5 rounded-xl bg-slate-900/95 text-slate-200 text-xs font-bold cursor-pointer">
                                    Tutup
                                </button>
                            </div>
                        </div>

                        <div id="spkPreviewWrapper" class="hidden w-full h-[360px] overflow-auto flex items-center justify-center bg-slate-950 p-2">
                            <img id="spkPreviewImg" src="" alt="Preview Kertas SPK" class="max-w-full max-h-full object-contain transition-transform duration-200 origin-center">
                        </div>

                        <div id="spkScanningOverlay" class="hidden absolute inset-0 bg-slate-950/90 backdrop-blur-sm flex flex-col items-center justify-center p-6 text-center z-20">
                            <div class="w-12 h-12 rounded-full border-4 border-cyan-500/30 border-t-cyan-400 animate-spin mb-3"></div>
                            <p id="spkScanProgressTitle" class="text-sm font-black text-white">Memindai Tulisan Tangan Mekanik...</p>
                            <p id="spkScanProgressSub" class="text-xs text-cyan-300 mt-1">Mendeteksi QR Code tiket & mengekstrak rincian jasa/sparepart</p>
                        </div>
                    </div>

                    <!-- Kontrol Zoom & Putar Foto SPK -->
                    <div id="spkImageTools" class="hidden flex flex-wrap items-center justify-between gap-2 bg-slate-900 border border-slate-700 px-3.5 py-2.5 rounded-xl">
                        <span class="text-xs font-bold text-slate-200">Alat Bantu Baca Tulisan:</span>
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="adjustSpkPreview(0.2, 0)" class="min-h-[36px] px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-white text-xs font-black cursor-pointer">🔍 +</button>
                            <button type="button" onclick="adjustSpkPreview(-0.2, 0)" class="min-h-[36px] px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-white text-xs font-black cursor-pointer">🔍 -</button>
                            <button type="button" onclick="adjustSpkPreview(0, 90)" class="min-h-[36px] px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-white text-xs font-black cursor-pointer">↻ Putar 90°</button>
                            <button type="button" onclick="resetSpkPreviewTransform()" class="min-h-[36px] px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold cursor-pointer">Reset</button>
                        </div>
                    </div>
                </div>

                <!-- Status Deteksi QR & Raw OCR Log -->
                <div class="p-4 rounded-2xl bg-slate-900/95 border border-slate-700 space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-black text-slate-200 uppercase tracking-wider">Status Pembacaan Dokumen</span>
                        <span id="qrDetectStatus" class="text-xs font-mono font-bold text-slate-300">Menunggu foto SPK...</span>
                    </div>
                    <p id="ocrStatusMessage" class="text-xs text-slate-200 leading-relaxed">
                        Tips: Jika ada tulisan mekanik yang terlalu tipis dan tidak terbaca otomatis, kasir dapat langsung menambahkannya lewat tombol <strong>"+ Tambah Item Manual"</strong> di sebelah kanan.
                    </p>
                </div>
            </div>

            <!-- SISI KANAN (7 Kolom): TABEL VERIFIKASI HASIL SCAN & INPUT MANUAL KASIR -->
            <div class="lg:col-span-7 p-5 bg-[#0B1120] flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="text-xs font-black text-emerald-400 uppercase tracking-wider block">2. Verifikasi Hasil Scan & Tambah Manual</span>
                            <p class="text-xs text-slate-300">Periksa baris bertanda kuning, sesuaikan harga/qty, atau tambah baris baru secara manual.</p>
                        </div>
                        <button type="button" onclick="addScannedRow({ item_name: '', item_type: 'repair', qty: 1, unit_price: 0, confidence: 'manual', mechanic_note: 'Input manual kasir dari SPK' })"
                                class="min-h-[42px] px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-black uppercase tracking-wider shadow-sm cursor-pointer active:scale-95">
                            + Tambah Item Manual
                        </button>
                    </div>

                    <!-- Tabel Item Hasil Scan -->
                    <div class="rounded-2xl border border-slate-700 bg-slate-950/90 overflow-x-auto max-h-[370px] overflow-y-auto">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-slate-900 text-xs font-black uppercase tracking-wider text-slate-200 sticky top-0 z-10">
                                <tr>
                                    <th class="py-3 px-3">Status</th>
                                    <th class="py-3 px-3">Nama Pekerjaan / Sparepart</th>
                                    <th class="py-3 px-2 w-28">Kategori</th>
                                    <th class="py-3 px-2 w-16 text-center">Qty</th>
                                    <th class="py-3 px-3 w-32 text-right">Harga Satuan</th>
                                    <th class="py-3 px-3 w-28 text-right">Subtotal</th>
                                    <th class="py-3 px-2 w-11 text-center"></th>
                                </tr>
                            </thead>
                            <tbody id="scannedItemsTbody" class="divide-y divide-slate-800 text-xs md:text-sm">
                                <tr id="emptyScanTableRow">
                                    <td colspan="7" class="py-12 px-4 text-center text-slate-300 text-xs md:text-sm">
                                        Belum ada baris hasil scan. Unggah foto kertas SPK di sebelah kiri atau klik <strong>"+ Tambah Item Manual"</strong>.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Quick Chip Tambah Cepat dari Katalog Bengkel -->
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <span class="text-xs font-bold text-slate-200 mr-1">Tambah Cepat:</span>
                        <button type="button" onclick="addScannedRow({ item_name: 'Tune Up & Bersih TB', item_type: 'repair', qty: 1, unit_price: 175000, confidence: 'manual', mechanic_note: 'Tambahan kasir' })" class="min-h-[36px] px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-cyan-200 text-xs font-bold cursor-pointer">+ Tune Up</button>
                        <button type="button" onclick="addScannedRow({ item_name: 'Oli Mesin Sintetik 4L', item_type: 'part', qty: 1, unit_price: 360000, confidence: 'manual', mechanic_note: 'Tambahan kasir' })" class="min-h-[36px] px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-200 text-xs font-bold cursor-pointer">+ Oli 4L</button>
                        <button type="button" onclick="addScannedRow({ item_name: 'Filter Oli Mesin', item_type: 'part', qty: 1, unit_price: 65000, confidence: 'manual', mechanic_note: 'Tambahan kasir' })" class="min-h-[36px] px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-200 text-xs font-bold cursor-pointer">+ Filter Oli</button>
                        <button type="button" onclick="addScannedRow({ item_name: 'Kampas Rem Depan (Set)', item_type: 'part', qty: 1, unit_price: 360000, confidence: 'manual', mechanic_note: 'Tambahan kasir' })" class="min-h-[36px] px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-200 text-xs font-bold cursor-pointer">+ Kampas Rem</button>
                        <button type="button" onclick="addScannedRow({ item_name: 'Jasa Ganti Oli & Cek Umum', item_type: 'repair', qty: 1, unit_price: 85000, confidence: 'manual', mechanic_note: 'Tambahan kasir' })" class="min-h-[36px] px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-cyan-200 text-xs font-bold cursor-pointer">+ Jasa Ganti Oli</button>
                    </div>
                </div>

                <!-- Footer Total Keseluruhan & Simpan ke Transaksi -->
                <form id="batchSaveSpkForm" method="POST" action="{{ isset($booking) && $booking ? route('kasir.transaksi.batch_items', $booking->booking_code) : '' }}"
                      onsubmit="return prepareBatchSpkSubmit(event)"
                      class="p-4 rounded-2xl bg-slate-900 border border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    @csrf
                    <input type="hidden" name="redirect_to_pos" value="1">
                    <div id="batchHiddenInputsContainer"></div>

                    <div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-200">
                            <span>Total Baris: <strong id="scanTotalRowCount" class="text-white">0</strong></span>
                            <span>•</span>
                            <span>Jasa: <strong id="scanSubtotalJasa" class="text-cyan-300 font-mono">Rp 0</strong></span>
                            <span>•</span>
                            <span>Part: <strong id="scanSubtotalPart" class="text-amber-300 font-mono">Rp 0</strong></span>
                        </div>
                        <div class="flex items-baseline gap-2 mt-1">
                            <span class="text-xs font-extrabold uppercase text-slate-200">Total Keseluruhan SPK:</span>
                            <span id="scanGrandTotalDisplay" class="text-2xl font-black font-mono text-emerald-400">Rp 0</span>
                        </div>
                    </div>

                    <button type="submit" id="btnSaveBatchSpk"
                            class="min-h-[48px] px-6 py-3.5 rounded-2xl bg-gradient-to-r from-emerald-400 to-teal-400 hover:from-emerald-300 hover:to-teal-300 text-slate-950 text-xs font-black uppercase tracking-widest shadow-lg shadow-emerald-500/20 cursor-pointer active:scale-95 shrink-0">
                        ✓ Simpan ke Tagihan & Lanjut Bayar →
                    </button>
                </form>
            </div>

        </div>
    </div>
</div>
