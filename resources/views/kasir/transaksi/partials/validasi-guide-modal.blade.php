<!-- Modal Panduan Check-In -->
<div id="checkInGuideModal" role="dialog" aria-modal="true" aria-labelledby="checkInGuideTitle"
     onclick="if(event.target === this) closeCheckInGuide()"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-[#050B14]/90 backdrop-blur-md p-4 transition-all duration-300">
    <div class="bg-[#0A0F1C] rounded-2xl max-w-2xl w-full overflow-hidden shadow-[0_0_50px_rgba(59,130,246,0.15)] border border-slate-700 relative">
        <div class="p-6 border-b border-slate-800 flex items-center justify-between bg-slate-900/60">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-blue-500/20 border border-blue-500/50 flex items-center justify-center">
                    <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div>
                    <span class="text-xs font-black text-blue-400 uppercase tracking-widest block mb-0.5">CHECK-IN GUIDE & SHORTCUT</span>
                    <h3 id="checkInGuideTitle" class="text-base md:text-lg font-black text-white tracking-wide">Cara Menggunakan Validasi Check-In</h3>
                </div>
            </div>
            <button type="button" onclick="closeCheckInGuide()" aria-label="Tutup Panduan Check-In"
                    class="w-11 h-11 rounded-xl bg-slate-800 border border-slate-700 text-slate-200 hover:text-white flex items-center justify-center font-black cursor-pointer">✕</button>
        </div>

        <div class="p-6 space-y-4">
            <div class="bg-slate-900/90 border border-slate-800 rounded-xl p-5">
                <div class="flex gap-4">
                    <div class="w-8 h-8 rounded-lg bg-slate-800 text-blue-400 flex items-center justify-center font-black text-sm shrink-0 border border-slate-700">1</div>
                    <div>
                        <h4 class="text-sm font-black text-white uppercase tracking-wide">Scan QR E-Ticket & Auto-SPK (<kbd class="px-1.5 py-0.5 rounded bg-slate-800 text-cyan-300 font-mono text-xs">F4</kbd>)</h4>
                        <p class="text-xs md:text-sm text-slate-200 mt-1 leading-relaxed">Klik tombol <strong>"Scan QR E-Ticket"</strong> untuk memindai QR Code pada HP pelanggan atau arahkan USB Scanner ke kolom pencarian (<kbd class="px-1.5 py-0.5 rounded bg-slate-800 text-cyan-300 font-mono text-xs">F2</kbd>). Jika mode <strong class="text-emerald-400">AUTO-SPK SCAN: ON</strong> aktif, lembar SPK untuk <strong>Servis/Combo</strong> otomatis terunduh begitu scan berhasil.</p>
                    </div>
                </div>
            </div>
            <div class="bg-slate-900/90 border border-slate-800 rounded-xl p-5">
                <div class="flex gap-4">
                    <div class="w-8 h-8 rounded-lg bg-slate-800 text-emerald-400 flex items-center justify-center font-black text-sm shrink-0 border border-slate-700">2</div>
                    <div>
                        <h4 class="text-sm font-black text-white uppercase tracking-wide">Alur Cepat Khusus Cuci (Wash Bay)</h4>
                        <p class="text-xs md:text-sm text-slate-200 mt-1 leading-relaxed">Untuk layanan <strong>Cuci</strong>, tidak perlu cetak SPK mekanik maupun checklist pit. Langsung klik <strong>Validasi & Mulai Cuci (Wash Bay)</strong>.</p>
                    </div>
                </div>
            </div>
            <div class="bg-slate-900/90 border border-slate-800 rounded-xl p-5">
                <div class="flex gap-4">
                    <div class="w-8 h-8 rounded-lg bg-slate-800 text-blue-400 flex items-center justify-center font-black text-sm shrink-0 border border-slate-700">3</div>
                    <div>
                        <h4 class="text-sm font-black text-white uppercase tracking-wide">Alur Detail Servis & Combo</h4>
                        <p class="text-xs md:text-sm text-slate-200 mt-1 leading-relaxed">Untuk <strong>Servis & Combo</strong>, centang 3 checklist serah terima fisik (Kunci/STNK, Kabin Aman, Keluhan Sesuai), serahkan lembar SPK ke mekanik, lalu validasi unit masuk ke Pit.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="p-5 border-t border-slate-800 flex justify-end">
            <button type="button" onclick="closeCheckInGuide()" class="min-h-[44px] px-8 py-3 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-black uppercase tracking-widest cursor-pointer">
                Lanjutkan Tugas
            </button>
        </div>
    </div>
</div>
