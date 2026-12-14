<div id="partEscalationModal" onclick="if(event.target === this) closePartEscalationModal()" class="fixed inset-0 z-[65] hidden items-center justify-center bg-[#050B14]/90 backdrop-blur-md p-4 overflow-y-auto">
    <div class="bg-[#0B1120] border-2 border-amber-400/70 rounded-3xl max-w-2xl w-full overflow-hidden shadow-[0_0_60px_rgba(245,158,11,0.3)] text-white my-auto">
        <div class="px-6 py-4 bg-slate-950 border-b border-slate-800 flex items-center justify-between gap-3">
            <div>
                <span class="text-[11px] font-black uppercase tracking-widest text-amber-400 block">ESKALASI TEMUAN MEKANIK</span>
                <h3 id="escModalTitle" class="text-base font-black text-white mt-0.5">Kirim Konfirmasi Sparepart ke Pelanggan</h3>
            </div>
            <button type="button" data-no-loader="true" onclick="closePartEscalationModal()" class="w-9 h-9 rounded-xl bg-slate-800 hover:bg-rose-600 text-slate-300 hover:text-white flex items-center justify-center font-black cursor-pointer">✕</button>
        </div>

        <form action="{{ route('cashier.update.status') }}"
              method="POST"
              data-instant-kanban="true"
              data-no-loader="true"
              oninput="recalcDrawerPartsTotal(this)"
              class="p-6 space-y-4">
            @csrf
            <input type="hidden" id="escBookingIdInput" name="booking_id" value="">
            <input type="hidden" name="status" value="waiting_approval">

            <div class="p-3.5 rounded-2xl bg-slate-900 border border-slate-800 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span id="escUnitPlate" class="px-2.5 py-1 rounded-lg bg-slate-950 border border-amber-400/40 font-mono text-xs font-black text-amber-300">-</span>
                    <span id="escUnitName" class="text-sm font-extrabold text-white ml-2">-</span>
                </div>
                <span id="escOwnerName" class="text-xs font-bold text-slate-300">-</span>
            </div>

            <div class="space-y-1.5">
                <p class="text-xs font-bold text-slate-300">Pilih Cepat Sparepart Umum (Klik untuk mengisi):</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($quickPresets as $qp)
                        <button type="button" data-no-loader="true"
                                onclick="applyCardPartPreset(this, '{{ addslashes($qp['name']) }}', {{ $qp['price'] }}, '{{ $qp['urg'] }}', '{{ addslashes($qp['note']) }}')"
                                class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-amber-400 text-slate-200 hover:text-slate-950 border border-slate-700 text-xs font-extrabold transition-all cursor-pointer">
                            + {{ $qp['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div id="escPartsRowsContainer" class="js-parts-rows-container space-y-3 max-h-[42vh] overflow-y-auto pr-1">
                <div class="js-part-row p-3.5 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="js-row-label text-xs font-black uppercase tracking-wider text-slate-300">Komponen #1</span>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="parts[0][urgency]" value="emergency" class="peer sr-only js-urg-emergency" checked>
                            <div class="py-2 px-3 rounded-xl bg-slate-950 border border-slate-700 peer-checked:border-rose-500 peer-checked:bg-rose-950/70 text-center text-xs font-black text-rose-300 transition-all">
                                🔴 DARURAT
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="parts[0][urgency]" value="optional" class="peer sr-only js-urg-optional">
                            <div class="py-2 px-3 rounded-xl bg-slate-950 border border-slate-700 peer-checked:border-amber-400 peer-checked:bg-amber-950/60 text-center text-xs font-black text-amber-300 transition-all">
                                🟡 TIDAK DARURAT
                            </div>
                        </label>
                    </div>

                    <input type="text" name="parts[0][part_name]" required placeholder="Ketik nama sparepart yang kendala..."
                           class="js-part-name w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 focus:border-cyan-400 focus:outline-none text-xs font-bold text-white placeholder-slate-400">

                    <input type="number" name="parts[0][part_price]" required min="0" step="1000" placeholder="Harga estimasi + pasang (Rp)"
                           class="js-part-price w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 focus:border-cyan-400 focus:outline-none font-mono text-xs font-black text-emerald-300 placeholder-slate-400">

                    <input type="text" name="parts[0][mechanic_note]" placeholder="Catatan mekanik / kondisi kerusakan..."
                           class="js-part-note w-full px-3.5 py-2 rounded-xl bg-slate-950 border border-slate-700 focus:border-cyan-400 focus:outline-none text-xs text-slate-200 placeholder-slate-400">
                </div>
            </div>

            <button type="button" data-no-loader="true" onclick="addExtraPartRow(this)"
                    class="w-full py-2.5 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-cyan-300 border border-dashed border-cyan-500/40 text-xs font-black uppercase tracking-wider transition-all cursor-pointer">
                + Tambah Komponen Lain (Multi-Part)
            </button>

            <div class="flex items-center justify-between px-4 py-3 rounded-2xl bg-slate-950 border border-slate-800 text-xs">
                <span class="font-bold text-slate-300">Total Estimasi Tambahan:</span>
                <span class="js-drawer-parts-total font-mono text-base font-black text-emerald-400">Rp 0</span>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-1">
                <button type="button" data-no-loader="true" onclick="closePartEscalationModal()"
                        class="px-5 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-black uppercase cursor-pointer">
                    Batal
                </button>
                <button type="submit" data-no-loader="true"
                        class="flex-1 py-3 px-5 rounded-xl bg-gradient-to-r from-amber-400 to-orange-400 hover:from-amber-300 hover:to-orange-300 text-slate-950 text-xs font-black uppercase tracking-wider shadow-lg cursor-pointer active:scale-95">
                    Kirim ke Dashboard Pemilik & Pindah Kolom →
                </button>
            </div>
        </form>
    </div>
</div>
