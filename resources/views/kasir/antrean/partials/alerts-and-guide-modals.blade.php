<div id="kasirAntiMelengModal" class="fixed inset-0 z-[70] hidden items-center justify-center bg-black/80 backdrop-blur-md p-4">
    <div class="bg-[#0B1120] border-2 border-amber-400 rounded-3xl max-w-lg w-full overflow-hidden shadow-[0_0_60px_rgba(245,158,11,0.45)] text-white animate-bounce">
        <div class="px-6 py-4 bg-gradient-to-r from-amber-500 to-orange-500 text-slate-950 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="text-xl">📢</span>
                <div>
                    <p class="text-[11px] font-black uppercase tracking-widest">PERHATIAN KASIR • RESPON PELANGGAN MASUK</p>
                    <h3 class="text-sm font-black uppercase">SEGERA INFOKAN KE MEKANIK DI PIT!</h3>
                </div>
            </div>
        </div>
        <div id="kasirAntiMelengBody" class="p-6 space-y-3 max-h-[60vh] overflow-y-auto"></div>
        <div class="px-6 py-4 bg-slate-950 border-t border-slate-800 flex justify-end">
            <button type="button" data-no-loader="true" onclick="acknowledgeAntiMelengAlert()"
                    class="w-full py-3 px-5 rounded-2xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black uppercase tracking-wider shadow-lg cursor-pointer">
                👍 OK, SUDAH SAYA INFOKAN KE MEKANIK
            </button>
        </div>
    </div>
</div>

<div id="kasirResponseLogDrawer" class="hidden fixed top-20 right-6 z-50 w-96 max-w-[92vw] rounded-3xl bg-slate-950 border border-slate-700 shadow-2xl text-white overflow-hidden">
    <div class="px-4 py-3 bg-slate-900 border-b border-slate-800 flex items-center justify-between">
        <span class="text-xs font-black uppercase tracking-wider text-amber-300">🔔 Log Keputusan Pelanggan</span>
        <button type="button" data-no-loader="true" onclick="toggleKasirResponseLog()" class="text-slate-300 hover:text-white text-xs font-bold cursor-pointer">✕</button>
    </div>
    <div id="kasirResponseLogList" class="p-4 space-y-2 max-h-80 overflow-y-auto text-xs text-slate-300">
        Belum ada respon baru masuk.
    </div>
</div>

<div id="kanbanGuideModal" onclick="if(event.target === this) closeKanbanGuide()" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#050B14]/85 backdrop-blur-sm p-4">
    <div class="bg-[#0A0F1C] rounded-3xl max-w-xl w-full overflow-hidden border border-slate-800 text-white shadow-2xl">
        <div class="p-5 border-b border-slate-800 flex items-center justify-between">
            <h3 class="text-sm font-black uppercase tracking-wider text-cyan-400">Panduan Monitor Operasional Kanban</h3>
            <button type="button" data-no-loader="true" onclick="closeKanbanGuide()" class="w-8 h-8 rounded-lg bg-slate-800 text-slate-300 hover:text-white flex items-center justify-center cursor-pointer">✕</button>
        </div>
        <div class="p-6 space-y-3 text-xs text-slate-200 leading-relaxed">
            <p><strong class="text-white">1. Menunggu Pit:</strong> Tiket yang sudah divalidasi & dicetak SPK-nya. Klik <strong>Masuk Pit →</strong> untuk memulai pengerjaan.</p>
            <p><strong class="text-white">2. Sedang Dikerjakan:</strong> Klik <strong>Selesai ✓</strong> jika beres, atau klik <strong>Part?</strong> untuk mengisi temuan sparepart tambahan sekaligus memindahkan unit ke kolom <strong>Butuh Konfirmasi</strong>.</p>
            <p><strong class="text-white">3. Butuh Konfirmasi:</strong> Klik <strong>📲 WA</strong> untuk mengirim rincian estimasi sparepart ke WhatsApp pelanggan, atau proses persetujuan langsung jika pelanggan mengonfirmasi di tempat.</p>
            <p><strong class="text-white">4. Selesai (Kasir):</strong> Kirim pemberitahuan via <strong>📲 WA</strong> jika perlu, lalu lanjut ke Terminal POS untuk selesaikan pembayaran.</p>
        </div>
        <div class="p-4 border-t border-slate-800 flex justify-end">
            <button type="button" data-no-loader="true" onclick="closeKanbanGuide()" class="px-6 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-black uppercase cursor-pointer">Mengerti</button>
        </div>
    </div>
</div>
