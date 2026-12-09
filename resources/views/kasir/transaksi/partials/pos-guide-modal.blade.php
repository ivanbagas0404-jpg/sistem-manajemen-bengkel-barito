<!-- MODAL: PANDUAN OPERASIONAL POS & SCANNER SPK -->
<div id="posGuideModal" role="dialog" aria-modal="true" aria-labelledby="posGuideTitle"
     onclick="if(event.target === this) closePosTutorial()"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-[#050B14]/90 backdrop-blur-md p-4 transition-all duration-300">
    <div class="bg-[#0A0F1C] rounded-2xl max-w-2xl w-full overflow-hidden shadow-[0_0_50px_rgba(16,185,129,0.15)] border border-slate-700 relative">
        <div class="p-6 border-b border-slate-800 flex items-center justify-between bg-slate-900/60">
            <div>
                <span class="text-xs font-black text-emerald-400 uppercase tracking-widest block mb-0.5">POS GUIDE & SHORTCUT</span>
                <h3 id="posGuideTitle" class="text-base md:text-lg font-black text-white tracking-wide">Alur Scan SPK Mekanik, Panggilan & Verifikasi Pembayaran</h3>
            </div>
            <button type="button" onclick="closePosTutorial()" aria-label="Tutup Panduan POS"
                    class="w-11 h-11 rounded-xl bg-slate-800 border border-slate-700 text-slate-200 hover:text-white flex items-center justify-center font-black cursor-pointer">✕</button>
        </div>

        <div class="p-6 space-y-4">
            <div class="bg-slate-900/90 border border-slate-800 rounded-xl p-4">
                <h4 class="text-sm font-black text-white">1. Scan Kertas SPK Tulisan Tangan Mekanik (<kbd class="px-1.5 py-0.5 rounded bg-slate-800 text-cyan-300 font-mono text-xs">F4</kbd>)</h4>
                <p class="text-xs md:text-sm text-slate-200 mt-1 leading-relaxed">Saat mekanik menyerahkan kunci & kertas SPK ke meja kasir, klik <strong>"📷 Scan Kertas SPK Mekanik"</strong>. Sistem otomatis membaca QR tiket & daftar pengerjaan mekanik. Jika ada tulisan yang tidak terbaca, klik <strong>"+ Tambah Item Manual"</strong>.</p>
            </div>
            <div class="bg-slate-900/90 border border-slate-800 rounded-xl p-4">
                <h4 class="text-sm font-black text-white">2. Panggil Pelanggan & Radar Multi-Unit (<kbd class="px-1.5 py-0.5 rounded bg-slate-800 text-cyan-300 font-mono text-xs">F2</kbd> Cari)</h4>
                <p class="text-xs md:text-sm text-slate-200 mt-1 leading-relaxed">Klik <strong>"🔊 Panggil Via Speaker"</strong> untuk memanggil otomatis melalui pengeras suara ruang tunggu, atau klik <strong>"Kirim Tagihan & Link Bayar ke WA"</strong>. Saat pelanggan mengunggah bukti QRIS, kartu mobilnya otomatis menyala dengan badge <strong>📸 Bukti QRIS Masuk</strong>.</p>
            </div>
            <div class="bg-slate-900/90 border border-slate-800 rounded-xl p-4">
                <h4 class="text-sm font-black text-white">3. Validasi Mutasi atau Proses Pembayaran Tunai (<kbd class="px-1.5 py-0.5 rounded bg-slate-800 text-emerald-300 font-mono text-xs">F8</kbd> Uang Pas)</h4>
                <p class="text-xs md:text-sm text-slate-200 mt-1 leading-relaxed">Periksa foto bukti transfer (atau hitung kembalian tunai) lalu tekan <strong>Konfirmasi Lunas & Selesai ✓</strong> untuk menerbitkan nota lunas.</p>
            </div>
        </div>

        <div class="p-5 border-t border-slate-800 flex justify-end">
            <button type="button" onclick="closePosTutorial()" class="min-h-[44px] px-8 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black uppercase tracking-widest cursor-pointer">
                Mengerti
            </button>
        </div>
    </div>
</div>
