<script>
    (function () {
        const baseTrxUrl = "{{ url('/superadmin/transaksi') }}";
        const liveUrl = "{{ route('superadmin.transaksi', array_merge(request()->query(), ['live' => 1])) }}";
        const initialInspectId = @json($inspectId ?? null);
        let originalEditTotal = 0;

        function esc(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function formatRp(num) {
            return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
        }

        window.openModal = function (id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.remove('hidden');
            el.classList.add('flex');
        };

        window.closeModal = function (id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.add('hidden');
            el.classList.remove('flex');
        };

        window.openRejectModal = function (id, invoiceNo) {
            document.getElementById('rmTitle').textContent = `Tolak Bukti — ${invoiceNo}`;
            document.getElementById('rejectPaymentForm').action = `${baseTrxUrl}/${id}/reject-payment`;
            document.getElementById('rmReasonInput').value = '';
            openModal('rejectPaymentModal');
        };

        window.openUnlockModal = function (id, invoiceNo) {
            document.getElementById('umTitle').textContent = `Buka Kunci — ${invoiceNo}`;
            document.getElementById('unlockTransaksiForm').action = `${baseTrxUrl}/${id}/unlock`;
            openModal('unlockTransaksiModal');
        };

        window.recalcEditNominal = function () {
            const sub = Math.max(0, parseInt(document.getElementById('emSubtotal').value || '0', 10));
            const tax = Math.max(0, parseInt(document.getElementById('emTax').value || '0', 10));
            const rec = Math.max(0, parseInt(document.getElementById('emReceived').value || '0', 10));
            const tot = sub + tax;
            const chg = Math.max(0, rec - tot);
            const delta = tot - originalEditTotal;

            document.getElementById('emTotalPreview').textContent = formatRp(tot);
            document.getElementById('emChangePreview').textContent = formatRp(chg);
            const deltaSign = delta > 0 ? '+' : '';
            document.getElementById('emDeltaBadge').textContent = `Selisih dari awal: ${deltaSign}${formatRp(delta)}`;
        };

        window.openEditNominalModal = async function (id) {
            try {
                const res = await fetch(`${baseTrxUrl}/${id}/detail`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const json = await res.json();
                if (!json.ok) return;

                const d = json.data;
                originalEditTotal = Number(d.total_amount || 0);
                document.getElementById('emTitle').textContent = `Koreksi Nominal — ${d.invoice_number}`;
                document.getElementById('editNominalForm').action = `${baseTrxUrl}/${id}/update-nominal`;
                document.getElementById('emSubtotal').value = d.subtotal || 0;
                document.getElementById('emTax').value = d.tax_amount || 0;
                document.getElementById('emReceived').value = d.amount_received || d.total_amount || 0;
                document.getElementById('emMethod').value = ['cash', 'qris', 'transfer'].includes(d.payment_method_raw) ? d.payment_method_raw : 'cash';

                recalcEditNominal();
                openModal('editNominalModal');
            } catch (e) {
                alert('Gagal memuat data transaksi untuk koreksi nominal.');
            }
        };

        window.openForensicModal = async function (id) {
            document.getElementById('fmTitle').textContent = 'Memuat Inspeksi Forensik...';
            document.getElementById('fmBody').innerHTML = '<div class="text-center py-8 text-slate-500 font-bold">Mengambil data lengkap dari server...</div>';
            openModal('forensicDetailModal');

            try {
                const res = await fetch(`${baseTrxUrl}/${id}/detail`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const json = await res.json();
                if (!json.ok) return;

                const d = json.data;
                document.getElementById('fmTitle').textContent = `${d.invoice_number} • ${d.booking_code}`;

                const snapHtml = (d.snapshot_items || []).length
                    ? d.snapshot_items.map(it => `
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="font-semibold text-slate-800">${esc(it.item_name || it.name || 'Item')}</span>
                            <span class="font-mono font-bold text-slate-900">${formatRp(it.price ?? it.agreed_price ?? 0)}</span>
                        </div>
                    `).join('')
                    : '<div class="text-slate-400 italic">Snapshot JSON kosong (menggunakan item tiket aktif).</div>';

                const liveItemsHtml = (d.live_booking_items || []).length
                    ? d.live_booking_items.map(it => `
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <div>
                                <span class="font-semibold text-slate-800">${esc(it.item_name)}</span>
                                <span class="ml-1.5 px-1.5 py-0.5 rounded bg-slate-100 font-mono text-[9.5px] uppercase">${esc(it.approval_status)}</span>
                            </div>
                            <span class="font-mono font-bold text-slate-900">${formatRp(it.agreed_price)}</span>
                        </div>
                    `).join('')
                    : '<div class="text-slate-400 italic">Tidak ada item relasional pada tiket.</div>';

                const auditHtml = (d.audit_history || []).length
                    ? d.audit_history.map(a => `
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="px-2 py-0.5 rounded bg-slate-900 text-amber-300 font-mono text-[10px] font-black">${esc(a.action)}</span>
                                <span class="font-mono text-[10px] text-slate-500">${esc(a.created_at)}</span>
                            </div>
                            <div class="font-bold text-slate-800">Aktor: ${esc(a.actor)} <span class="font-mono font-normal text-slate-400">(${esc(a.ip_address)})</span></div>
                            <div class="text-slate-600">Catatan: ${esc(a.reason)}</div>
                        </div>
                    `).join('')
                    : '<div class="text-slate-400 italic">Belum ada riwayat perubahan pada Audit Log untuk invoice ini.</div>';

                const proofSection = d.payment_proof_url
                    ? `
                        <div class="p-4 rounded-2xl bg-sky-50/70 border border-sky-200">
                            <div class="font-mono text-[10px] font-extrabold text-sky-800 uppercase mb-2">Bukti Transfer / Mutasi Pelanggan (Pengirim: ${esc(d.sender_name)})</div>
                            <a href="${esc(d.payment_proof_url)}" target="_blank" class="block">
                                <img src="${esc(d.payment_proof_url)}" alt="Bukti Transfer" class="max-h-64 rounded-xl border border-sky-300 mx-auto object-contain bg-white">
                            </a>
                        </div>
                    `
                    : '';

                document.getElementById('fmBody').innerHTML = `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-mono text-[10px] font-extrabold text-slate-500 uppercase">Identitas Pelanggan & Armada</div>
                            <div class="flex justify-between"><span class="text-slate-500">Pelanggan:</span><span class="font-bold text-slate-900">${esc(d.customer_name)} (${esc(d.customer_phone)})</span></div>
                            <div class="flex justify-between"><span class="text-slate-500">Kendaraan:</span><span class="font-mono font-bold text-slate-900">${esc(d.vehicle_plate)} • ${esc(d.vehicle_name)}</span></div>
                            <div class="flex justify-between"><span class="text-slate-500">Jenis Tiket:</span><span class="font-bold uppercase text-indigo-700">${esc(d.booking_type)} (${esc(d.booking_status)})</span></div>
                            <div class="flex justify-between"><span class="text-slate-500">Waktu Input:</span><span class="font-mono text-slate-700">${esc(d.created_at)}</span></div>
                        </div>

                        <div class="p-4 rounded-2xl bg-amber-50/60 border border-amber-200 space-y-1.5">
                            <div class="font-mono text-[10px] font-extrabold text-amber-800 uppercase">Rekonsiliasi Brankas</div>
                            <div class="flex justify-between"><span class="text-slate-600">Metode & Status:</span><span class="font-mono font-black text-slate-900">${esc(d.payment_method)} • ${esc(d.payment_status.toUpperCase())}</span></div>
                            <div class="flex justify-between"><span class="text-slate-600">Subtotal / Pajak:</span><span class="font-mono font-bold">${formatRp(d.subtotal)} / ${formatRp(d.tax_amount)}</span></div>
                            <div class="flex justify-between"><span class="text-slate-600">Total Invoice:</span><span class="font-mono font-black text-sm text-slate-900">${formatRp(d.total_amount)}</span></div>
                            <div class="flex justify-between"><span class="text-slate-600">Diterima / Kembali:</span><span class="font-mono font-bold text-emerald-700">${formatRp(d.amount_received)} / ${formatRp(d.change_amount)}</span></div>
                        </div>
                    </div>

                    ${proofSection}

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="p-4 rounded-2xl bg-white border border-slate-200">
                            <div class="font-mono text-[10px] font-extrabold text-slate-500 uppercase mb-2">Snapshot Item pada Invoice</div>
                            ${snapHtml}
                        </div>
                        <div class="p-4 rounded-2xl bg-white border border-slate-200">
                            <div class="font-mono text-[10px] font-extrabold text-slate-500 uppercase mb-2">Item Relasional pada Tiket Booking</div>
                            ${liveItemsHtml}
                        </div>
                    </div>

                    <div>
                        <div class="font-mono text-[10px] font-extrabold text-slate-700 uppercase mb-2">Jejak Audit Log (Transaksi Ini)</div>
                        <div class="space-y-2">${auditHtml}</div>
                    </div>
                `;
            } catch (e) {
                document.getElementById('fmBody').innerHTML = '<div class="text-center py-8 text-rose-600 font-bold">Gagal memuat detail forensik transaksi.</div>';
            }
        };

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                ['forensicDetailModal', 'rejectPaymentModal', 'unlockTransaksiModal', 'editNominalModal'].forEach(closeModal);
            }
        });

        if (initialInspectId) {
            openForensicModal(initialInspectId);
        }

        // Real-Time Sync setiap 6 detik
        let lastSignature = null;
        async function syncVaultRealtime() {
            try {
                const res = await fetch(liveUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data.status !== 'ok') return;

                const syncEl = document.getElementById('trxLiveSyncTime');
                if (syncEl) syncEl.textContent = data.synced_at;

                document.getElementById('kpiTrxOmzet').textContent = data.omzet_hari_ini_fmt;
                document.getElementById('kpiTrxCash').textContent = data.omzet_cash_fmt;
                document.getElementById('kpiTrxNonCash').textContent = data.omzet_noncash_fmt;
                document.getElementById('kpiTrxLunasCount').textContent = `${data.jumlah_lunas_hari_ini} Invoice Lunas Hari Ini`;
                document.getElementById('kpiTrxPending').textContent = data.pending_count;
                document.getElementById('kpiTrxLocked').textContent = data.count_locked;
                document.getElementById('kpiTrxUnlocked').textContent = data.count_unlocked;
                document.getElementById('kpiTrxRejectedBadge').textContent = `${data.count_rejected} Ditolak`;

                if (lastSignature !== null && lastSignature !== data.signature) {
                    const anyModalOpen = ['forensicDetailModal', 'rejectPaymentModal', 'unlockTransaksiModal', 'editNominalModal']
                        .some(id => !document.getElementById(id)?.classList.contains('hidden'));
                    if (!anyModalOpen) {
                        window.location.reload();
                    }
                }
                lastSignature = data.signature;
            } catch (err) {
                // Abaikan gangguan jaringan sesaat
            }
        }

        setInterval(syncVaultRealtime, 6000);
    })();
</script>
