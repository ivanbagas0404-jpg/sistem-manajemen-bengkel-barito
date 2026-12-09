{{-- 1. MODAL INSPEKSI FORENSIK & BUKTI BAYAR --}}
<div id="forensicDetailModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden shadow-2xl border border-slate-200 flex flex-col">
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
            <div>
                <div class="text-[10px] font-mono font-extrabold text-amber-400 uppercase tracking-widest">FORENSIC TRANSACTION INSPECTOR</div>
                <h3 id="fmTitle" class="font-hud text-xl font-bold tracking-wide">Memuat Data Invoice...</h3>
            </div>
            <button type="button" onclick="closeModal('forensicDetailModal')" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white font-black cursor-pointer">✕</button>
        </div>

        <div id="fmBody" class="p-6 overflow-y-auto space-y-5 text-xs">
            <div class="text-center py-8 text-slate-500 font-bold">Mengambil data forensik transaksi...</div>
        </div>
    </div>
</div>

{{-- 2. MODAL TOLAK BUKTI PEMBAYARAN --}}
<div id="rejectPaymentModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-rose-200">
        <div class="px-6 py-4 bg-rose-600 text-white flex items-center justify-between">
            <div>
                <div class="text-[10px] font-mono font-extrabold text-rose-100 uppercase tracking-widest">PAYMENT REJECTION</div>
                <h3 id="rmTitle" class="font-hud text-lg font-bold">Tolak Bukti Pembayaran</h3>
            </div>
            <button type="button" onclick="closeModal('rejectPaymentModal')" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white font-black cursor-pointer">✕</button>
        </div>

        <form id="rejectPaymentForm" method="POST" action="" class="p-6 space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-800 mb-1.5">Pilih Alasan Cepat:</label>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ([
                        'Nominal transfer tidak sesuai total tagihan.',
                        'Foto bukti transfer buram / terpotong.',
                        'Mutasi dana belum masuk ke rekening bengkel.',
                        'Bukti transfer duplikat / sudah pernah digunakan.',
                    ] as $presetReason)
                        <button type="button"
                                onclick="document.getElementById('rmReasonInput').value = '{{ $presetReason }}'"
                                class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200 text-[11px] font-semibold text-left cursor-pointer">
                            {{ $presetReason }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-800 mb-1">Alasan Penolakan (Tampil ke Pelanggan) <span class="text-rose-600">*</span></label>
                <textarea id="rmReasonInput" name="rejection_reason" rows="3" required minlength="5"
                          placeholder="Tuliskan alasan penolakan secara jelas..."
                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-rose-500 outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('rejectPaymentModal')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold cursor-pointer">Tolak & Minta Unggah Ulang</button>
            </div>
        </form>
    </div>
</div>

{{-- 3. MODAL BUKA KUNCI AUDIT (UNLOCK) --}}
<div id="unlockTransaksiModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-amber-300">
        <div class="px-6 py-4 bg-gradient-to-r from-amber-500 to-orange-500 text-slate-950 flex items-center justify-between">
            <div>
                <div class="text-[10px] font-mono font-black uppercase tracking-widest">AUDIT LOCK OVERRIDE</div>
                <h3 id="umTitle" class="font-hud text-lg font-bold">Buka Kunci Audit Transaksi</h3>
            </div>
            <button type="button" onclick="closeModal('unlockTransaksiModal')" class="w-8 h-8 rounded-lg bg-black/10 hover:bg-black/20 font-black cursor-pointer">✕</button>
        </div>

        <form id="unlockTransaksiForm" method="POST" action="" class="p-6 space-y-4 text-xs">
            @csrf
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-950 font-medium">
                Membuka kunci akan mencatat identitas akun SuperAdmin, alamat IP, dan waktu pembukaan ke dalam <strong>Forensic Audit Trail</strong>.
            </div>

            <div>
                <label class="block font-bold text-slate-800 mb-1">Alasan Pembukaan Kunci (Wajib) <span class="text-rose-600">*</span></label>
                <textarea name="reason" rows="3" required minlength="5"
                          placeholder="Contoh: Koreksi salah input diskon/nominal dari kasir shift pagi..."
                          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-amber-500 outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('unlockTransaksiModal')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-amber-300 font-extrabold cursor-pointer">🔓 Buka Kunci Sekarang</button>
            </div>
        </form>
    </div>
</div>

{{-- 4. MODAL KOREKSI NOMINAL & REKONSILIASI --}}
<div id="editNominalModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full overflow-hidden shadow-2xl border border-indigo-200">
        <div class="px-6 py-4 bg-indigo-700 text-white flex items-center justify-between">
            <div>
                <div class="text-[10px] font-mono font-extrabold text-indigo-200 uppercase tracking-widest">RECONCILED NOMINAL ADJUSTMENT</div>
                <h3 id="emTitle" class="font-hud text-lg font-bold">Koreksi Nominal Transaksi</h3>
            </div>
            <button type="button" onclick="closeModal('editNominalModal')" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white font-black cursor-pointer">✕</button>
        </div>

        <form id="editNominalForm" method="POST" action="" class="p-6 space-y-4 text-xs">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Subtotal Jasa & Part (Rp)</label>
                    <input type="number" id="emSubtotal" name="subtotal" min="0" required oninput="recalcEditNominal()"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono font-bold text-slate-900">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pajak / PPN (Rp)</label>
                    <input type="number" id="emTax" name="tax_amount" min="0" required oninput="recalcEditNominal()"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono font-bold text-slate-900">
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 flex items-center justify-between">
                <div>
                    <div class="text-[10px] font-mono font-extrabold text-indigo-700 uppercase">Total Akhir Baru</div>
                    <div id="emDeltaBadge" class="text-[11px] font-mono font-bold text-slate-600 mt-0.5">Selisih: Rp 0</div>
                </div>
                <div id="emTotalPreview" class="font-hud text-2xl font-bold text-indigo-950">Rp 0</div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Uang Diterima (Rp)</label>
                    <input type="number" id="emReceived" name="amount_received" min="0" required oninput="recalcEditNominal()"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono font-bold text-slate-900">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Metode Pembayaran</label>
                    <select id="emMethod" name="payment_method" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-bold text-slate-900 bg-white">
                        <option value="cash">CASH (Tunai)</option>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer Bank</option>
                    </select>
                </div>
            </div>

            <div class="text-right font-mono text-[11px] font-bold text-emerald-700">
                Estimasi Kembalian: <span id="emChangePreview">Rp 0</span>
            </div>

            <div>
                <label class="block font-bold text-slate-800 mb-1">Alasan Koreksi Nominal (Wajib Tercatat di Audit Log) <span class="text-rose-600">*</span></label>
                <textarea name="reason" rows="2" required minlength="5"
                          placeholder="Jelaskan alasan penyesuaian nominal secara spesifik..."
                          class="w-full px-3.5 py-2 rounded-xl border border-slate-300 focus:border-indigo-500 outline-none"></textarea>
            </div>

            <label class="flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
                <input type="checkbox" name="auto_relock" value="1" checked class="rounded border-slate-300 text-indigo-600">
                Kunci kembali (LOCKED) secara otomatis setelah koreksi disimpan
            </label>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeModal('editNominalModal')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold cursor-pointer">💾 Simpan & Sinkronkan</button>
            </div>
        </form>
    </div>
</div>
