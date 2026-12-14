<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
<script>
    let soundEnabled = true;
    let sharedDetailAudioCtx = null;
    let currentItemsHash = @json($initialHash);
    let detailScanRows = [];
    let detailCamStream = null;
    let detailZoom = 1;
    let detailRot = 0;
    let isDetailScannerOpen = false;

    function getDetailAudioCtx() {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return null;
        if (!sharedDetailAudioCtx) sharedDetailAudioCtx = new AudioCtx();
        if (sharedDetailAudioCtx.state === 'suspended') sharedDetailAudioCtx.resume();
        return sharedDetailAudioCtx;
    }

    function toggleConsoleSound() {
        soundEnabled = !soundEnabled;
        const btn = document.getElementById('btnAudioToggle');
        if (btn) btn.textContent = soundEnabled ? '🔊 Efek Suara: ON' : '🔇 Efek Suara: OFF';
        if (soundEnabled) playTactileClick();
    }

    function playTactileClick(freq = 680) {
        if (!soundEnabled) return;
        try {
            const ctx = getDetailAudioCtx();
            if (!ctx) return;
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(freq, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(freq * 0.55, ctx.currentTime + 0.045);
            gain.gain.setValueAtTime(0.08, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.05);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.055);
        } catch (e) {}
    }

    function playApprovalChime() {
        if (!soundEnabled) return;
        try {
            const ctx = getDetailAudioCtx();
            if (!ctx) return;
            [523.25, 659.25, 783.99].forEach((f, idx) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(f, ctx.currentTime + idx * 0.09);
                gain.gain.setValueAtTime(0.09, ctx.currentTime + idx * 0.09);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + idx * 0.09 + 0.18);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(ctx.currentTime + idx * 0.09);
                osc.stop(ctx.currentTime + idx * 0.09 + 0.2);
            });
        } catch (e) {}
    }

    function switchInitialTab(type) {
        playTactileClick(720);
        const btnJasa    = document.getElementById('tabBtnJasaAwal');
        const btnPart    = document.getElementById('tabBtnPartSpk');
        const grpJasa    = document.getElementById('presetGroupJasaAwal');
        const grpPart    = document.getElementById('presetGroupPartSpk');
        const hiddenType = document.getElementById('initialItemType');
        const inputNama  = document.getElementById('inputInitialNama');
        const btnSubmit  = document.getElementById('btnSubmitInitial');

        hiddenType.value = type;

        if (type === 'part') {
            btnPart.className = 'py-2 px-2.5 rounded-lg bg-blue-600 text-white text-[11px] font-black uppercase tracking-wider transition-all cursor-pointer';
            btnJasa.className = 'py-2 px-2.5 rounded-lg text-slate-700 hover:text-slate-900 text-[11px] font-black uppercase tracking-wider transition-all cursor-pointer';
            grpPart.classList.remove('hidden');
            grpPart.classList.add('flex');
            grpJasa.classList.add('hidden');
            grpJasa.classList.remove('flex');
            inputNama.placeholder = 'Nama Sparepart di Kertas SPK (cth: Oli Mesin 4L)';
            btnSubmit.textContent = '+ Masukkan Sparepart SPK ke Tagihan';
        } else {
            btnJasa.className = 'py-2 px-2.5 rounded-lg bg-indigo-600 text-white text-[11px] font-black uppercase tracking-wider transition-all cursor-pointer';
            btnPart.className = 'py-2 px-2.5 rounded-lg text-slate-700 hover:text-slate-900 text-[11px] font-black uppercase tracking-wider transition-all cursor-pointer';
            grpJasa.classList.remove('hidden');
            grpJasa.classList.add('flex');
            grpPart.classList.add('hidden');
            grpPart.classList.remove('flex');
            inputNama.placeholder = 'Nama Jasa / Kerusakan di Kertas SPK';
            btnSubmit.textContent = '+ Masukkan Jasa SPK ke Tagihan';
        }
    }

    function fillInitialPreset(type, nama, harga, note) {
        switchInitialTab(type);
        document.getElementById('inputInitialNama').value = nama;
        document.getElementById('inputInitialHarga').value = harga;
        document.getElementById('inputInitialNote').value = note;
        document.getElementById('inputInitialHarga').focus();
    }

    function applyDbServicePreset(sel) {
        if (!sel || !sel.value) return;
        const [type, nama, harga] = sel.value.split('|');
        fillInitialPreset(type === 'wash' ? 'repair' : type, nama, parseInt(harga || '0', 10), 'Katalog layanan resmi bengkel');
        sel.value = '';
    }

    function fillAdditionalPreset(nama, harga, urgency, note) {
        playTactileClick(820);
        document.getElementById('inputAddNama').value = nama;
        document.getElementById('inputAddHarga').value = harga;
        document.getElementById('inputAddNote').value = note;
        if (urgency === 'emergency') {
            document.getElementById('urgencyEmergency').checked = true;
        } else {
            document.getElementById('urgencyOptional').checked = true;
        }
        document.getElementById('inputAddHarga').focus();
    }

    function openDetailSpkScanner() {
        playTactileClick(780);
        isDetailScannerOpen = true;
        const modal = document.getElementById('detailSpkScannerModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeDetailSpkScanner() {
        stopDetailWebcam();
        isDetailScannerOpen = false;
        const modal = document.getElementById('detailSpkScannerModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    async function startDetailWebcam() {
        playTactileClick(720);
        try {
            detailCamStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 960 } }
            });
            document.getElementById('detailVideoFeed').srcObject = detailCamStream;
            document.getElementById('detailSpkPlaceholder').classList.add('hidden');
            document.getElementById('detailPreviewWrap').classList.add('hidden');
            document.getElementById('detailWebcamWrapper').classList.remove('hidden');
        } catch (e) {
            alert('Kamera tidak tersedia. Gunakan tombol "Upload Foto".');
        }
    }

    function stopDetailWebcam() {
        if (detailCamStream) {
            detailCamStream.getTracks().forEach(t => t.stop());
            detailCamStream = null;
        }
        document.getElementById('detailWebcamWrapper')?.classList.add('hidden');
    }

    function captureDetailWebcam() {
        const video = document.getElementById('detailVideoFeed');
        if (!video || !video.videoWidth) return;
        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        stopDetailWebcam();
        canvas.toBlob(blob => {
            if (!blob) return;
            processDetailSpkFile(new File([blob], 'detail-spk.jpg', { type: 'image/jpeg' }));
        }, 'image/jpeg', 0.92);
    }

    function adjustDetailPreview(z, r) {
        detailZoom = Math.min(2.6, Math.max(0.6, detailZoom + z));
        detailRot = (detailRot + r) % 360;
        const img = document.getElementById('detailSpkPreviewImg');
        if (img) img.style.transform = `scale(${detailZoom}) rotate(${detailRot}deg)`;
    }

    function handleDetailSpkFile(event) {
        const file = event.target.files?.[0];
        if (!file) return;
        stopDetailWebcam();
        processDetailSpkFile(file);
    }

    async function processDetailSpkFile(file) {
        const img = document.getElementById('detailSpkPreviewImg');
        const loader = document.getElementById('detailSpkLoading');
        const noteEl = document.getElementById('detailScanStatusNote');
        const badgeEl = document.getElementById('detailScanEngineBadge');

        detailZoom = 1;
        detailRot = 0;
        img.style.transform = 'scale(1) rotate(0deg)';

        document.getElementById('detailSpkPlaceholder').classList.add('hidden');
        document.getElementById('detailPreviewWrap').classList.remove('hidden');
        document.getElementById('detailImageTools').classList.remove('hidden');
        img.src = URL.createObjectURL(file);
        loader.classList.remove('hidden');

        try {
            const fd = new FormData();
            fd.append('spk_image', file);
            fd.append('booking_code', @json($booking->booking_code));

            const res = await fetch(@json(route('kasir.transaksi.scan_spk')), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' },
                body: fd
            });
            const data = await res.json();
            let items = Array.isArray(data.items) ? data.items : [];

            if (data.engine === 'gemini_vision_ai') {
                badgeEl.textContent = '⚡ GEMINI VISION AI';
                badgeEl.classList.remove('hidden');
            } else if (items.length === 0 && typeof Tesseract !== 'undefined') {
                badgeEl.textContent = '🔍 HYBRID LOCAL OCR';
                badgeEl.classList.remove('hidden');
                const worker = await Tesseract.createWorker('ind+eng');
                const { data: { text } } = await worker.recognize(img);
                await worker.terminate();
                const lines = (text || '').split('\n').map(l => l.trim()).filter(l => l.length >= 4);
                lines.forEach(line => {
                    const lower = line.toLowerCase();
                    if (lower.includes('auto barito') || lower.includes('surat perintah') || lower.includes('uraian pekerjaan')) return;
                    const match = (data.catalog || []).find(c => (c.keywords || []).some(kw => kw.length >= 3 && lower.includes(kw)));
                    if (match) {
                        items.push({ item_name: match.name, item_type: match.type === 'part' ? 'part' : 'repair', qty: 1, unit_price: match.price, confidence: 'low' });
                    }
                });
            }

            if (items.length > 0) {
                items.forEach(it => {
                    detailScanRows.push({
                        item_name: it.item_name || '',
                        item_type: it.item_type === 'part' ? 'part' : 'repair',
                        qty: Math.max(1, parseInt(it.qty) || 1),
                        unit_price: Math.max(0, parseInt(it.unit_price) || 0),
                        confidence: it.confidence || 'manual',
                        mechanic_note: it.mechanic_note || 'Terverifikasi dari lembar SPK'
                    });
                });
                renderDetailScanRows();
                noteEl.innerHTML = `<span class="text-emerald-400 font-bold">✓ ${items.length} item berhasil dibaca!</span> Cek baris kuning atau tambah baris manual jika ada tulisan yang belum terbaca.`;
            } else {
                addDetailScanRow({ item_name: '', item_type: 'repair', qty: 1, unit_price: 0, confidence: 'manual' });
                noteEl.innerHTML = `<span class="text-amber-300 font-bold">⚠️ Tulisan tangan kurang jelas.</span> Silakan ketik item SPK secara manual di tabel kanan.`;
            }
        } catch (e) {
            addDetailScanRow({ item_name: '', item_type: 'repair', qty: 1, unit_price: 0, confidence: 'manual' });
        } finally {
            loader.classList.add('hidden');
            playTactileClick(820);
        }
    }

    function addDetailScanRow(item) {
        detailScanRows.push({
            item_name: item.item_name || '',
            item_type: item.item_type === 'part' ? 'part' : 'repair',
            qty: Math.max(1, parseInt(item.qty) || 1),
            unit_price: Math.max(0, parseInt(item.unit_price) || 0),
            confidence: item.confidence || 'manual',
            mechanic_note: item.mechanic_note || 'Terverifikasi dari lembar SPK'
        });
        renderDetailScanRows();
    }

    function removeDetailScanRow(idx) {
        detailScanRows.splice(idx, 1);
        renderDetailScanRows();
    }

    function updateDetailScanField(idx, field, val) {
        if (!detailScanRows[idx]) return;
        if (field === 'qty') detailScanRows[idx].qty = Math.max(1, parseInt(val) || 1);
        else if (field === 'unit_price') detailScanRows[idx].unit_price = Math.max(0, parseInt(val) || 0);
        else detailScanRows[idx][field] = val;
        updateDetailScanTotal();
    }

    function updateDetailScanTotal() {
        const total = detailScanRows.reduce((sum, r) => sum + (r.qty * r.unit_price), 0);
        document.getElementById('detailScanTotalDisplay').textContent = 'Rp ' + total.toLocaleString('id-ID');
    }

    function renderDetailScanRows() {
        const tbody = document.getElementById('detailScanTbody');
        if (detailScanRows.length === 0) {
            tbody.innerHTML = `<tr><td colspan="6" class="py-10 text-center text-slate-400">Belum ada baris. Unggah foto SPK atau klik "+ Tambah Item Manual".</td></tr>`;
            updateDetailScanTotal();
            return;
        }
        tbody.innerHTML = detailScanRows.map((r, i) => `
            <tr>
                <td class="py-2 px-3">
                    <span class="px-2 py-0.5 rounded text-[11px] font-black uppercase ${r.confidence === 'high' ? 'bg-emerald-500/20 text-emerald-300' : (r.confidence === 'low' ? 'bg-amber-500/20 text-amber-300' : 'bg-cyan-500/20 text-cyan-300')}">
                        ${r.confidence === 'high' ? '✓ Terbaca' : (r.confidence === 'low' ? '⚠️ Cek' : '✎ Manual')}
                    </span>
                </td>
                <td class="py-2 px-3">
                    <input type="text" value="${String(r.item_name).replace(/"/g, '&quot;')}" oninput="updateDetailScanField(${i}, 'item_name', this.value)"
                           placeholder="Nama jasa / sparepart..." class="w-full px-2.5 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-xs font-bold text-white">
                </td>
                <td class="py-2 px-2">
                    <select onchange="updateDetailScanField(${i}, 'item_type', this.value)" class="w-full px-2 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-xs font-bold text-slate-200">
                        <option value="repair" ${r.item_type === 'repair' ? 'selected' : ''}>🔧 Jasa</option>
                        <option value="part" ${r.item_type === 'part' ? 'selected' : ''}>📦 Part</option>
                    </select>
                </td>
                <td class="py-2 px-2">
                    <input type="number" min="1" value="${r.qty}" oninput="updateDetailScanField(${i}, 'qty', this.value)"
                           class="w-14 px-2 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-center font-mono text-xs font-black text-white">
                </td>
                <td class="py-2 px-3">
                    <input type="number" min="0" step="1000" value="${r.unit_price}" oninput="updateDetailScanField(${i}, 'unit_price', this.value)"
                           class="w-28 px-2.5 py-1.5 rounded-lg bg-slate-900 border border-slate-700 text-right font-mono text-xs font-black text-emerald-300">
                </td>
                <td class="py-2 px-2 text-center">
                    <button type="button" onclick="removeDetailScanRow(${i})" class="w-7 h-7 rounded-lg bg-slate-800 hover:bg-rose-600 text-slate-300 text-xs font-bold cursor-pointer">✕</button>
                </td>
            </tr>
        `).join('');
        updateDetailScanTotal();
    }

    function submitDetailBatchSpk(e) {
        const valid = detailScanRows.filter(r => String(r.item_name || '').trim() !== '');
        if (valid.length === 0) {
            e.preventDefault();
            alert('Isi minimal 1 item pekerjaan atau sparepart sebelum menyimpan.');
            return false;
        }
        document.getElementById('detailBatchHiddenInputs').innerHTML = valid.map((r, i) => `
            <input type="hidden" name="items[${i}][item_name]" value="${String(r.item_name).replace(/"/g, '&quot;')}">
            <input type="hidden" name="items[${i}][item_type]" value="${r.item_type}">
            <input type="hidden" name="items[${i}][qty]" value="${r.qty}">
            <input type="hidden" name="items[${i}][unit_price]" value="${r.unit_price}">
            <input type="hidden" name="items[${i}][mechanic_note]" value="${String(r.mechanic_note || '').replace(/"/g, '&quot;')}">
        `).join('');
        return true;
    }

    function isOperatorBusyEditing() {
        if (isDetailScannerOpen) return true;
        const activeTag = document.activeElement?.tagName;
        return activeTag === 'INPUT' || activeTag === 'TEXTAREA' || activeTag === 'SELECT';
    }

    setInterval(async () => {
        if (document.hidden) return;
        try {
            const res = await fetch(@json($syncEndpointUrl), {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const data = await res.json();
            if (data.items_hash && data.items_hash !== currentItemsHash) {
                currentItemsHash = data.items_hash;
                playApprovalChime();
                const toast = document.getElementById('liveCustomerSyncToast');
                const msgEl = document.getElementById('liveCustomerSyncMsg');
                if (toast) {
                    toast.classList.remove('hidden');
                    toast.classList.add('flex');
                }
                if (isOperatorBusyEditing()) {
                    if (msgEl) {
                        msgEl.textContent = 'Pelanggan merespons konfirmasi sparepart! Klik "Muat Ulang Rincian" setelah Anda selesai mengetik.';
                    }
                } else {
                    setTimeout(() => window.location.reload(), 1200);
                }
            }
        } catch (e) {}
    }, 5000);
</script>
