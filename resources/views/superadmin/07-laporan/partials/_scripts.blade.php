<script>
    (function () {
        const baseAuditUrl = "{{ url('/superadmin/laporan/audit') }}";

        function esc(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        window.openAuditDiffModal = async function (id) {
            const modal = document.getElementById('auditDiffModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');

            document.getElementById('admTitle').textContent = `Audit Log #${id}`;
            document.getElementById('admBody').innerHTML = '<div class="text-center py-8 text-slate-500 font-bold">Memuat rekaman sebelum & sesudah...</div>';

            try {
                const res = await fetch(`${baseAuditUrl}/${id}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const json = await res.json();
                if (!json.ok) return;

                const d = json.data;
                document.getElementById('admTitle').textContent = `#${d.id} • ${d.action} (${d.reference_code})`;

                const riskClass = d.risk_level === 'CRITICAL'
                    ? 'bg-rose-600 text-white'
                    : (d.risk_level === 'WARNING' ? 'bg-amber-500 text-slate-950' : 'bg-emerald-600 text-white');

                const diffRowsHtml = (d.diff_rows || []).length
                    ? `
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-900 text-amber-300 text-[10px] font-mono uppercase">
                                        <th class="py-2.5 px-3">Field / Atribut</th>
                                        <th class="py-2.5 px-3">Sebelum (Old Values)</th>
                                        <th class="py-2.5 px-3">Sesudah (New Values)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 font-mono text-[11px]">
                                    ${d.diff_rows.map(r => `
                                        <tr class="${r.changed ? 'bg-amber-50/60' : 'bg-white'}">
                                            <td class="py-2.5 px-3 font-extrabold text-slate-900">${esc(r.field)}</td>
                                            <td class="py-2.5 px-3 text-rose-700 break-all">${esc(r.old)}</td>
                                            <td class="py-2.5 px-3 text-emerald-700 font-bold break-all">${esc(r.new)}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    `
                    : '<div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-slate-500 italic">Tidak ada perubahan atribut JSON yang tercatat pada aksi ini.</div>';

                const linkBtn = d.related_transaksi_url
                    ? `
                        <div class="pt-2 flex justify-end">
                            <a href="${esc(d.related_transaksi_url)}"
                               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-xs transition">
                                Buka Transaksi di Modul 06 →
                            </a>
                        </div>
                    `
                    : '';

                document.getElementById('admBody').innerHTML = `
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5">
                            <div class="font-mono text-[10px] font-extrabold text-slate-500 uppercase">Metadata Eksekusi</div>
                            <div class="flex justify-between"><span class="text-slate-500">Tingkat Risiko:</span><span class="px-2 py-0.5 rounded font-mono text-[10px] font-black ${riskClass}">${esc(d.risk_level)}</span></div>
                            <div class="flex justify-between"><span class="text-slate-500">Aktor:</span><span class="font-bold text-slate-900">${esc(d.actor_name)} (${esc(d.actor_role)})</span></div>
                            <div class="flex justify-between"><span class="text-slate-500">Waktu:</span><span class="font-mono text-slate-800">${esc(d.created_at_wib)}</span></div>
                            <div class="flex justify-between"><span class="text-slate-500">IP Address:</span><span class="font-mono text-slate-800">${esc(d.ip_address)}</span></div>
                        </div>

                        <div class="p-4 rounded-2xl bg-amber-50/60 border border-amber-200 space-y-1.5">
                            <div class="font-mono text-[10px] font-extrabold text-amber-800 uppercase">Target & Alasan Audit</div>
                            <div class="flex justify-between"><span class="text-slate-600">Target:</span><span class="font-mono font-bold text-slate-900">${esc(d.target_type)} #${esc(d.target_id ?? '-')}</span></div>
                            <div class="flex justify-between"><span class="text-slate-600">Referensi:</span><span class="font-mono font-black text-indigo-700">${esc(d.reference_code)}</span></div>
                            <div class="pt-1 border-t border-amber-200/80">
                                <span class="text-slate-600 block mb-0.5">Catatan Alasan:</span>
                                <p class="font-semibold text-slate-900">${esc(d.reason)}</p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="font-mono text-[10px] font-extrabold text-slate-700 uppercase mb-2">Perbandingan Data Sebelum vs Sesudah</div>
                        ${diffRowsHtml}
                    </div>

                    ${linkBtn}
                `;
            } catch (e) {
                document.getElementById('admBody').innerHTML = '<div class="text-center py-8 text-rose-600 font-bold">Gagal memuat detail forensik audit log.</div>';
            }
        };

        window.closeAuditDiffModal = function () {
            const modal = document.getElementById('auditDiffModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeAuditDiffModal();
        });
    })();
</script>
