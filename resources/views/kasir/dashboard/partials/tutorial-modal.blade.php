<div id="dashboardTutorialModal" onclick="if(event.target === this) closeDashTutorial()" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#050B14]/90 backdrop-blur-md p-4 transition-all duration-300">
    <div class="bg-[#0A0F1C] rounded-2xl max-w-3xl w-full overflow-hidden shadow-[0_0_50px_rgba(6,182,212,0.15)] border border-slate-800 animate-[scaleIn_0.2s_ease-out] relative">
        <div class="p-5 sm:p-6 border-b border-slate-800 flex items-center justify-between gap-3 bg-slate-900/60">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-cyan-500/20 border border-cyan-500/50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div>
                    <span class="text-xs font-black text-cyan-400 uppercase tracking-wider block">PANDUAN OPERASIONAL</span>
                    <h3 class="text-base font-black text-white">Cara Menggunakan Dashboard Kasir</h3>
                </div>
            </div>
            <button type="button" onclick="closeDashTutorial()" class="w-9 h-9 rounded-xl bg-slate-800 border border-slate-700 text-slate-300 hover:text-white flex items-center justify-center cursor-pointer shrink-0">✕</button>
        </div>

        <div class="p-5 sm:p-6 max-h-[65vh] overflow-y-auto space-y-4">
            <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-4 sm:p-5">
                <div class="flex items-start gap-3.5">
                    <div class="w-8 h-8 rounded-lg bg-slate-800 text-cyan-300 flex items-center justify-center font-black text-sm shrink-0 border border-slate-700">1</div>
                    <div>
                        <h4 class="text-sm font-black text-white">Kuota Slot & Jam Operasional Otomatis</h4>
                        <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">
                            Panel atas menampilkan sisa <strong>Slot Servis</strong>, <strong>Slot Kombo</strong>, dan <strong>Slot Cuci (Tanpa Batas)</strong> yang terhubung langsung dengan pengaturan kuota harian SuperAdmin.
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-4 sm:p-5">
                <div class="flex items-start gap-3.5">
                    <div class="w-8 h-8 rounded-lg bg-slate-800 text-amber-300 flex items-center justify-center font-black text-sm shrink-0 border border-slate-700">2</div>
                    <div>
                        <h4 class="text-sm font-black text-white">Filter & Pencarian Cepat Kendaraan</h4>
                        <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">
                            Gunakan kotak pencarian plat nomor atau klik salah satu dari 4 kotak status (<strong>Dikerjakan</strong>, <strong>Menunggu / Part</strong>, <strong>Siap Bayar / Lunas</strong>, atau <strong>S.O.S / Batal</strong>) untuk menyaring daftar kendaraan secara otomatis, atau tekan <kbd class="px-2 py-0.5 bg-slate-800 rounded text-cyan-300">Alt + W</kbd> untuk mendaftarkan Walk-In baru.
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-4 sm:p-5">
                <div class="flex items-start gap-3.5">
                    <div class="w-8 h-8 rounded-lg bg-slate-800 text-emerald-300 flex items-center justify-center font-black text-sm shrink-0 border border-slate-700">3</div>
                    <div>
                        <h4 class="text-sm font-black text-white">Grafik & Analitik Bengkel</h4>
                        <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">
                            Klik tombol <strong>"Buka Grafik & Analitik Bengkel"</strong> di bagian bawah jika Anda ingin melihat tren omzet 7–30 hari terakhir maupun jam kedatangan terpadat.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="p-4 sm:p-5 border-t border-slate-800 bg-[#0A0F1C] flex justify-end">
            <button type="button" onclick="closeDashTutorial()" class="w-full sm:w-auto px-7 py-3 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-black uppercase tracking-wider cursor-pointer transition-all">
                MENGERTI, TUTUP PANDUAN
            </button>
        </div>
    </div>
</div>
