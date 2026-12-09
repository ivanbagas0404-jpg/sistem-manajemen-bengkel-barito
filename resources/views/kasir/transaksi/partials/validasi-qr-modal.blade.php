<!-- ========================================================================= -->
<!-- MODAL SCANNER QR E-TICKET DENGAN HUD LOCK-ON VERIFICATION OVERLAY         -->
<!-- ========================================================================= -->
<div id="qrScannerModal" role="dialog" aria-modal="true" aria-labelledby="qrScannerModalTitle"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-[#050B14]/90 backdrop-blur-md p-4">
    <div class="bg-[#0A0F1C] rounded-3xl max-w-xl w-full overflow-hidden shadow-[0_0_60px_rgba(6,182,212,0.22)] border border-slate-700 relative">

        <!-- OVERLAY LOCK-ON SUKSES SCAN QR -->
        <div id="qrLockSuccessOverlay" class="hidden absolute inset-0 z-30 bg-[#050B14]/95 backdrop-blur-md flex flex-col items-center justify-center p-8 text-center">
            <div class="w-20 h-20 rounded-3xl bg-emerald-500 text-slate-950 flex items-center justify-center mb-4 verified-glow">
                <svg class="w-11 h-11" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
            <span class="px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/50 text-emerald-300 font-mono text-xs font-black uppercase tracking-widest">
                QR AUTHENTICATED • TARGET LOCKED
            </span>
            <h4 class="text-2xl font-black text-white mt-3 tracking-tight">SCAN QR BERHASIL!</h4>
            <p id="lockOverlayCodeText" class="font-mono text-xl font-black text-cyan-400 mt-1 tracking-widest">
                ABG-XXXXXX
            </p>
            <p id="lockOverlayMetaText" class="font-mono text-xs text-slate-300 mt-2">
                Memuat detail tiket & menyiapkan lembar SPK...
            </p>
            <div class="w-56 h-1.5 bg-slate-800 rounded-full overflow-hidden mt-5">
                <div class="h-full bg-gradient-to-r from-emerald-400 to-cyan-400 w-full animate-pulse"></div>
            </div>
        </div>

        <!-- Header Modal -->
        <div class="p-5 border-b border-slate-800 flex items-center justify-between bg-slate-900/70">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-cyan-500/20 border border-cyan-500/40 text-cyan-400 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                    </svg>
                </div>
                <div>
                    <span class="text-xs font-mono font-black text-cyan-400 uppercase tracking-widest block">FAST CHECK-IN SCANNER</span>
                    <h3 id="qrScannerModalTitle" class="text-base md:text-lg font-extrabold text-white">Pindai QR Code E-Ticket</h3>
                </div>
            </div>
            <button type="button" onclick="closeQrScannerModal()" aria-label="Tutup Modal Scanner"
                    class="w-11 h-11 rounded-xl bg-slate-800 border border-slate-700 text-slate-200 hover:text-white flex items-center justify-center font-black cursor-pointer">✕</button>
        </div>

        <!-- Tab Mode Pemindai -->
        <div class="px-5 pt-4 flex gap-2">
            <button type="button" id="tabBtnCamera" onclick="switchScanTab('camera')"
                    class="min-h-[44px] flex-1 py-2.5 px-3 rounded-xl bg-cyan-600 text-white text-xs font-extrabold uppercase tracking-wider transition-all cursor-pointer">
                1. Kamera Live
            </button>
            <button type="button" id="tabBtnFile" onclick="switchScanTab('file')"
                    class="min-h-[44px] flex-1 py-2.5 px-3 rounded-xl bg-slate-800 text-slate-200 hover:text-white text-xs font-extrabold uppercase tracking-wider transition-all cursor-pointer">
                2. Upload Gambar E-Ticket
            </button>
        </div>

        <div class="p-5 space-y-4">
            <div id="scannerStatusBox" class="p-3.5 rounded-xl bg-slate-900 border border-slate-700 text-xs md:text-sm font-semibold text-cyan-300 text-center">
                Menyiapkan pemindai QR Code...
            </div>

            <!-- Panel Mode 1: Kamera Live -->
            <div id="scanPanelCamera" class="space-y-3">
                <div class="rounded-2xl overflow-hidden border-2 border-cyan-500/40 bg-black min-h-[260px] flex items-center justify-center relative">
                    <div id="qrReaderViewport" class="w-full"></div>
                    <div class="qr-laser-line pointer-events-none absolute left-6 right-6 h-0.5 bg-gradient-to-r from-transparent via-cyan-400 to-transparent shadow-[0_0_12px_#22d3ee]"></div>
                </div>
                <p class="text-xs text-slate-300 text-center">
                    Arahkan kotak <strong>QR Code</strong> pada HP pelanggan ke tengah layar kamera.
                </p>
            </div>

            <!-- Panel Mode 2: Upload File E-Ticket PNG/JPG -->
            <div id="scanPanelFile" class="hidden space-y-3">
                <label for="qrImageFileInput" class="block border-2 border-dashed border-cyan-500/40 hover:border-cyan-400 bg-slate-900/70 rounded-2xl p-8 text-center cursor-pointer transition-all">
                    <div class="w-12 h-12 rounded-2xl bg-cyan-500/15 text-cyan-400 flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                    </div>
                    <p class="text-sm font-extrabold text-white">Pilih Gambar E-Ticket (PNG / JPG)</p>
                    <p class="text-xs text-slate-300 mt-1">Cocok jika pelanggan mengirim gambar E-Ticket via WhatsApp atau pengujian di laptop.</p>
                    <span class="inline-block mt-3 px-4 py-2 rounded-lg bg-cyan-600 text-white text-xs font-extrabold">Pilih File Tiket</span>
                    <input type="file" id="qrImageFileInput" accept="image/*" onchange="handleQrFileUpload(event)" class="hidden">
                </label>
            </div>

            <!-- Input USB Barcode/QR Scanner / Kode Manual -->
            <div class="pt-3 border-t border-slate-800">
                <label for="manualScannerInput" class="block text-xs font-mono font-bold uppercase tracking-wider text-slate-300 mb-2">
                    Input Cepat / USB QR Scanner Gun
                </label>
                <form onsubmit="submitManualTicketCode(event)" class="flex gap-2">
                    <input type="text"
                           id="manualScannerInput"
                           placeholder="Contoh: ABG-261115-VRPV"
                           class="min-h-[44px] flex-1 px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-600 text-white font-mono text-xs md:text-sm font-bold uppercase focus:outline-none focus:border-cyan-400">
                    <button type="submit" class="min-h-[44px] px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black uppercase tracking-wider cursor-pointer">
                        Validasi
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
