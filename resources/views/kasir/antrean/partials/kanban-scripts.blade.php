<script>
    let isModalOpen = false;
    let isTypingPart = false;
    let isInstantBusy = false;
    let isRefreshingKanban = false;
    let activeOpenDrawerId = null;
    let activeFilterMode = 'all';
    let isPitSoundEnabled = localStorage.getItem('abg_pit_sound_muted') !== '1';
    let sharedPitAudioCtx = null;

    let knownDecidedPartsMap = new Map();
    let unackAlertsMap = new Map();
    let kasirResponseLogs = [];
    const originalPageTitle = document.title;
    const ACK_STORAGE_KEY = 'abg_kasir_ack_part_ids_v1';

    function updateSoundButtonUI() {
        const btn = document.getElementById('btnPitSoundToggle');
        if (!btn) return;
        if (isPitSoundEnabled) {
            btn.textContent = '🔊 Suara';
            btn.className = 'px-3.5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-slate-700 text-xs font-extrabold transition-all cursor-pointer';
        } else {
            btn.textContent = '🔇 Mute';
            btn.className = 'px-3.5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-slate-400 border border-slate-800 text-xs font-extrabold transition-all cursor-pointer';
        }
    }

    function togglePitAlertSound() {
        isPitSoundEnabled = !isPitSoundEnabled;
        localStorage.setItem('abg_pit_sound_muted', isPitSoundEnabled ? '0' : '1');
        updateSoundButtonUI();
        if (isPitSoundEnabled) {
            playKasirPitAlertSound();
            showInstantToast('Suara Pit Alert diaktifkan.');
        } else {
            showInstantToast('Suara Pit Alert dibisukan.');
        }
    }

    function getAcknowledgedPartIds() {
        try {
            const raw = localStorage.getItem(ACK_STORAGE_KEY);
            const arr = raw ? JSON.parse(raw) : [];
            return new Set(Array.isArray(arr) ? arr.map(String) : []);
        } catch (e) {
            return new Set();
        }
    }

    function saveAcknowledgedPartIds(idSet) {
        try {
            const trimmed = Array.from(idSet).slice(-150);
            localStorage.setItem(ACK_STORAGE_KEY, JSON.stringify(trimmed));
        } catch (e) {}
    }

    function suppressGlobalPageLoader() {
        const selectors = [
            '#globalLoader', '#pageLoader', '#loadingScreen', '#page-loader',
            '.global-loader', '.page-loader', '.loading-overlay'
        ];
        selectors.forEach(sel => {
            document.querySelectorAll(sel).forEach(el => {
                el.classList.add('hidden');
                el.style.display = 'none';
                el.style.opacity = '0';
                el.style.pointerEvents = 'none';
            });
        });
    }

    function playKasirPitAlertSound() {
        if (!isPitSoundEnabled) return;
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            if (!sharedPitAudioCtx) sharedPitAudioCtx = new AudioCtx();
            if (sharedPitAudioCtx.state === 'suspended') sharedPitAudioCtx.resume();

            [0, 0.22].forEach((offset, idx) => {
                const osc = sharedPitAudioCtx.createOscillator();
                const gain = sharedPitAudioCtx.createGain();
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(idx === 0 ? 784 : 1046.5, sharedPitAudioCtx.currentTime + offset);
                gain.gain.setValueAtTime(0.18, sharedPitAudioCtx.currentTime + offset);
                gain.gain.exponentialRampToValueAtTime(0.001, sharedPitAudioCtx.currentTime + offset + 0.25);
                osc.connect(gain);
                gain.connect(sharedPitAudioCtx.destination);
                osc.start(sharedPitAudioCtx.currentTime + offset);
                osc.stop(sharedPitAudioCtx.currentTime + offset + 0.26);
            });
        } catch (e) {}
    }

    function openPartEscalationModal(bookingId, plate, vehicleName, ownerName) {
        const modal = document.getElementById('partEscalationModal');
        if (!modal) return;

        isModalOpen = true;
        isTypingPart = true;

        document.getElementById('escBookingIdInput').value = bookingId;
        document.getElementById('escUnitPlate').textContent = plate;
        document.getElementById('escUnitName').textContent = vehicleName;
        document.getElementById('escOwnerName').textContent = ownerName;

        const container = document.getElementById('escPartsRowsContainer');
        if (container) {
            const rows = container.querySelectorAll('.js-part-row');
            rows.forEach((row, idx) => {
                if (idx > 0) {
                    row.remove();
                } else {
                    row.querySelector('.js-part-name').value = '';
                    row.querySelector('.js-part-price').value = '';
                    row.querySelector('.js-part-note').value = '';
                    row.querySelector('.js-urg-emergency').checked = true;
                }
            });
            const form = modal.querySelector('form');
            if (form) recalcDrawerPartsTotal(form);
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');

        const firstNameInput = modal.querySelector('.js-part-name');
        if (firstNameInput) setTimeout(() => firstNameInput.focus(), 50);
    }

    function closePartEscalationModal() {
        const modal = document.getElementById('partEscalationModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        isModalOpen = false;
        isTypingPart = false;
    }

    function extractDecidedPartsFromDoc(doc) {
        const result = new Map();
        doc.querySelectorAll('[data-kanban-search]').forEach(card => {
            const plate = card.querySelector('.hud-plate')?.textContent?.trim() || 'UNIT';
            const carName = card.querySelector('h3')?.textContent?.trim() || '';
            card.querySelectorAll('p[data-decided-id]').forEach(p => {
                const txt = p.textContent.trim();
                const partId = String(p.getAttribute('data-decided-id') || '');
                const isFresh = p.getAttribute('data-decided-fresh') === '1';
                if (partId && (txt.startsWith('✓ ACC:') || txt.startsWith('⏳ Tunda:'))) {
                    result.set(partId, {
                        id: partId,
                        plate,
                        carName,
                        summary: txt,
                        isApproved: txt.startsWith('✓ ACC:'),
                        isFresh
                    });
                }
            });
        });
        return result;
    }

    function triggerAntiMelengPopup(newEntries) {
        if (!newEntries.length) return;
        playKasirPitAlertSound();

        const bodyEl = document.getElementById('kasirAntiMelengBody');
        const modalEl = document.getElementById('kasirAntiMelengModal');
        const logListEl = document.getElementById('kasirResponseLogList');
        const bellBadge = document.getElementById('kasirBellBadge');

        const nowTime = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

        newEntries.forEach(item => {
            if (!unackAlertsMap.has(item.id)) {
                unackAlertsMap.set(item.id, item);
                kasirResponseLogs.unshift({ ...item, time: nowTime });
            }
        });

        const totalUnack = unackAlertsMap.size;

        if (bellBadge) {
            bellBadge.textContent = totalUnack;
            bellBadge.classList.remove('hidden');
        }

        if (logListEl) {
            logListEl.innerHTML = kasirResponseLogs.map(l => `
                <div class="p-3 rounded-xl bg-slate-900 border ${l.isApproved ? 'border-emerald-500/40' : 'border-slate-700'}">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-mono font-black text-cyan-300">${l.plate}</span>
                        <span class="text-slate-300">${l.time} WIB</span>
                    </div>
                    <p class="text-sm font-bold text-white mt-0.5">${l.carName}</p>
                    <p class="text-xs font-extrabold mt-0.5 ${l.isApproved ? 'text-emerald-400' : 'text-amber-300'}">${l.summary}</p>
                </div>
            `).join('');
        }

        if (bodyEl && modalEl) {
            const allPendingAlerts = Array.from(unackAlertsMap.values());
            bodyEl.innerHTML = allPendingAlerts.map(item => `
                <div class="p-4 rounded-2xl bg-slate-900 border ${item.isApproved ? 'border-emerald-500/60' : 'border-amber-400/50'} space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2.5 py-1 rounded bg-slate-950 font-mono text-xs font-black text-cyan-300">${item.plate}</span>
                        <span class="px-2.5 py-1 rounded text-xs font-black uppercase ${item.isApproved ? 'bg-emerald-500 text-slate-950' : 'bg-amber-400 text-slate-950'}">
                            ${item.isApproved ? 'SETUJU DIPASANG' : 'PAKAI DULU (DITUNDA)'}
                        </span>
                    </div>
                    <p class="text-sm font-black text-white pt-0.5">${item.carName}</p>
                    <p class="text-xs font-extrabold ${item.isApproved ? 'text-emerald-400' : 'text-amber-300'}">${item.summary}</p>
                </div>
            `).join('');

            modalEl.classList.remove('hidden');
            modalEl.classList.add('flex');
            setTimeout(() => modalEl.firstElementChild?.classList.remove('animate-bounce'), 2500);
        }

        document.title = `🔔 (${totalUnack}) RESPON PART MASUK!`;
    }

    function acknowledgeAntiMelengAlert() {
        const ackSet = getAcknowledgedPartIds();
        unackAlertsMap.forEach((_, id) => ackSet.add(String(id)));
        saveAcknowledgedPartIds(ackSet);
        unackAlertsMap.clear();

        const modalEl = document.getElementById('kasirAntiMelengModal');
        if (modalEl) {
            modalEl.classList.add('hidden');
            modalEl.classList.remove('flex');
        }
        document.title = originalPageTitle;
        const bellBadge = document.getElementById('kasirBellBadge');
        if (bellBadge) bellBadge.classList.add('hidden');
    }

    function toggleKasirResponseLog() {
        const drawer = document.getElementById('kasirResponseLogDrawer');
        if (drawer) drawer.classList.toggle('hidden');
    }

    function copyOwnerPhone(phone) {
        if (!phone) return;
        navigator.clipboard?.writeText(phone);
        showInstantToast('Nomor WA disalin: ' + phone);
    }

    function recalcDrawerPartsTotal(form) {
        if (!form) return;
        let sum = 0;
        form.querySelectorAll('.js-part-price').forEach(inp => {
            const val = parseInt(String(inp.value || '0').replace(/[^0-9]/g, ''), 10);
            if (!isNaN(val)) sum += val;
        });
        const totalEl = form.querySelector('.js-drawer-parts-total');
        if (totalEl) {
            totalEl.textContent = 'Rp ' + sum.toLocaleString('id-ID');
        }
    }

    function reindexPartRows(form) {
        const rows = form.querySelectorAll('.js-part-row');
        rows.forEach((row, idx) => {
            const labelEl = row.querySelector('.js-row-label');
            if (labelEl) labelEl.textContent = 'Komponen #' + (idx + 1);

            const urgEmerg = row.querySelector('.js-urg-emergency');
            const urgOpt   = row.querySelector('.js-urg-optional');
            const nameInp  = row.querySelector('.js-part-name');
            const priceInp = row.querySelector('.js-part-price');
            const noteInp  = row.querySelector('.js-part-note');

            if (urgEmerg) urgEmerg.name = `parts[${idx}][urgency]`;
            if (urgOpt)   urgOpt.name   = `parts[${idx}][urgency]`;
            if (nameInp)  nameInp.name  = `parts[${idx}][part_name]`;
            if (priceInp) priceInp.name = `parts[${idx}][part_price]`;
            if (noteInp)  noteInp.name  = `parts[${idx}][mechanic_note]`;
        });
        recalcDrawerPartsTotal(form);
    }

    function addExtraPartRow(btn) {
        const form = btn.closest('form');
        if (!form) return;
        const container = form.querySelector('.js-parts-rows-container');
        if (!container) return;

        const nextIdx = container.querySelectorAll('.js-part-row').length;
        const rowHtml = `
            <div class="js-part-row p-3 rounded-xl bg-slate-900/70 border border-cyan-500/30 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="js-row-label text-xs font-black uppercase tracking-wider text-cyan-300">Komponen #${nextIdx + 1}</span>
                    <button type="button" data-no-loader="true" onclick="removeExtraPartRow(this)" class="text-xs font-black text-rose-400 hover:text-rose-300 cursor-pointer">✕ Hapus</button>
                </div>
                <div class="grid grid-cols-2 gap-1.5">
                    <label class="cursor-pointer">
                        <input type="radio" name="parts[${nextIdx}][urgency]" value="emergency" class="peer sr-only js-urg-emergency" checked>
                        <div class="py-1.5 px-2 rounded-xl bg-slate-950 border border-slate-700 peer-checked:border-rose-500 peer-checked:bg-rose-950/70 text-center text-xs font-black text-rose-300 transition-all">
                            🔴 DARURAT
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="parts[${nextIdx}][urgency]" value="optional" class="peer sr-only js-urg-optional">
                        <div class="py-1.5 px-2 rounded-xl bg-slate-950 border border-slate-700 peer-checked:border-amber-400 peer-checked:bg-amber-950/60 text-center text-xs font-black text-amber-300 transition-all">
                            🟡 TIDAK DARURAT
                        </div>
                    </label>
                </div>
                <input type="text" name="parts[${nextIdx}][part_name]" required placeholder="Ketik nama sparepart tambahan..."
                       class="js-part-name w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 focus:border-cyan-400 focus:outline-none text-xs font-bold text-white placeholder-slate-400">
                <input type="number" name="parts[${nextIdx}][part_price]" required min="0" step="1000" placeholder="Harga estimasi + pasang (Rp)"
                       class="js-part-price w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 focus:border-cyan-400 focus:outline-none font-mono text-xs font-black text-emerald-300 placeholder-slate-400">
                <input type="text" name="parts[${nextIdx}][mechanic_note]" placeholder="Catatan mekanik / kondisi kerusakan..."
                       class="js-part-note w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 focus:border-cyan-400 focus:outline-none text-xs text-slate-200 placeholder-slate-400">
            </div>
        `;
        container.insertAdjacentHTML('beforeend', rowHtml);
        reindexPartRows(form);
        const lastInput = container.querySelector('.js-part-row:last-child .js-part-name');
        if (lastInput) lastInput.focus();
    }

    function removeExtraPartRow(btn) {
        const form = btn.closest('form');
        const row  = btn.closest('.js-part-row');
        if (row) row.remove();
        if (form) reindexPartRows(form);
    }

    function switchPartInputMode(btn, mode) {
        const form = btn.closest('form');
        if (!form) return;

        const tabPreset   = form.querySelector('.js-tab-preset');
        const tabManual   = form.querySelector('.js-tab-manual');
        const panelPreset = form.querySelector('.js-panel-preset');
        const panelManual = form.querySelector('.js-panel-manual');

        const rows = form.querySelectorAll('.js-part-row');
        const targetRow = Array.from(rows).find(r => !r.querySelector('.js-part-name')?.value?.trim()) || rows[rows.length - 1];
        const nameInput = targetRow?.querySelector('.js-part-name');

        if (mode === 'manual') {
            tabManual.className = 'js-tab-manual py-1.5 px-2 rounded-lg bg-cyan-400 text-slate-950 text-xs font-black uppercase tracking-wider transition-all cursor-pointer';
            tabPreset.className = 'js-tab-preset py-1.5 px-2 rounded-lg text-slate-200 hover:text-white text-xs font-black uppercase tracking-wider transition-all cursor-pointer';
            panelManual.classList.remove('hidden');
            panelPreset.classList.add('hidden');

            if (nameInput) {
                nameInput.placeholder = 'Ketik manual nama sparepart custom...';
                nameInput.focus();
            }
        } else {
            tabPreset.className = 'js-tab-preset py-1.5 px-2 rounded-lg bg-amber-400 text-slate-950 text-xs font-black uppercase tracking-wider transition-all cursor-pointer';
            tabManual.className = 'js-tab-manual py-1.5 px-2 rounded-lg text-slate-200 hover:text-white text-xs font-black uppercase tracking-wider transition-all cursor-pointer';
            panelPreset.classList.remove('hidden');
            panelManual.classList.add('hidden');
            if (nameInput) nameInput.placeholder = 'Ketik nama sparepart yang kendala...';
        }
    }

    function applyManualCategoryPrefix(selectEl) {
        const form = selectEl.closest('form');
        if (!form) return;
        const cat = selectEl.value;
        const rows = form.querySelectorAll('.js-part-row');
        const targetRow = Array.from(rows).find(r => !r.querySelector('.js-part-name')?.value?.trim()) || rows[rows.length - 1];
        const noteInput = targetRow?.querySelector('.js-part-note');
        const nameInput = targetRow?.querySelector('.js-part-name');
        if (cat && noteInput && !noteInput.value.trim()) {
            noteInput.value = 'Kategori ' + cat + ' - ';
        }
        if (nameInput) nameInput.focus();
    }

    function togglePartDrawer(bookingId) {
        const targetDrawer = document.getElementById('partDrawer-' + bookingId);
        const targetChevron = document.getElementById('toggleChevron-' + bookingId);
        if (!targetDrawer) return;

        const willOpen = targetDrawer.classList.contains('hidden');

        document.querySelectorAll('[id^="partDrawer-"]').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('[id^="toggleChevron-"]').forEach(el => el.textContent = '▼');

        if (willOpen) {
            targetDrawer.classList.remove('hidden');
            if (targetChevron) targetChevron.textContent = '▲';
            activeOpenDrawerId = bookingId;
            const firstInput = targetDrawer.querySelector('.js-part-name');
            if (firstInput) firstInput.focus();
        } else {
            activeOpenDrawerId = null;
            isTypingPart = false;
        }
    }

    function showInstantToast(message, isError = false) {
        const toast = document.getElementById('instantActionToast');
        const msgEl = document.getElementById('instantToastMsg');
        const titleEl = document.getElementById('instantToastTitle');
        const badgeEl = document.getElementById('instantToastBadge');
        if (!toast || !msgEl) return;

        msgEl.textContent = message;
        if (isError) {
            toast.classList.remove('border-cyan-400/50');
            toast.classList.add('border-rose-500/70');
            if (titleEl) {
                titleEl.textContent = 'VALIDASI / AKSI DITOLAK';
                titleEl.className = 'text-xs font-black uppercase tracking-widest text-rose-400';
            }
            if (badgeEl) {
                badgeEl.textContent = '!';
                badgeEl.className = 'w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center font-black text-xs shadow-lg';
            }
        } else {
            toast.classList.remove('border-rose-500/70');
            toast.classList.add('border-cyan-400/50');
            if (titleEl) {
                titleEl.textContent = 'TELEMETRY SYNCED';
                titleEl.className = 'text-xs font-black uppercase tracking-widest text-cyan-400';
            }
            if (badgeEl) {
                badgeEl.textContent = '⚡';
                badgeEl.className = 'w-8 h-8 rounded-xl bg-gradient-to-br from-cyan-400 to-emerald-400 text-slate-950 flex items-center justify-center font-black text-xs shadow-lg';
            }
        }

        toast.classList.remove('hidden');
        toast.classList.add('flex');
        clearTimeout(window.__instantToastTimer);
        window.__instantToastTimer = setTimeout(() => {
            toast.classList.add('hidden');
            toast.classList.remove('flex');
        }, isError ? 3800 : 2600);
    }

    function applyCardPartPreset(btn, name, price, urgency, note) {
        const form = btn.closest('form');
        if (!form) return;

        const rows = form.querySelectorAll('.js-part-row');
        const targetRow = Array.from(rows).find(r => !r.querySelector('.js-part-name')?.value?.trim()) || rows[rows.length - 1];
        if (!targetRow) return;

        targetRow.querySelector('.js-part-name').value = name;
        targetRow.querySelector('.js-part-price').value = price;
        targetRow.querySelector('.js-part-note').value = note;
        if (urgency === 'emergency') {
            targetRow.querySelector('.js-urg-emergency').checked = true;
        } else {
            targetRow.querySelector('.js-urg-optional').checked = true;
        }
        recalcDrawerPartsTotal(form);
        targetRow.querySelector('.js-part-price').focus();
    }

    function updateLivePitStopwatches() {
        const nowSec = Math.floor(Date.now() / 1000);
        document.querySelectorAll('[data-pit-since]').forEach(el => {
            const since = parseInt(el.getAttribute('data-pit-since') || '0', 10);
            if (!since) return;
            const mins = Math.max(0, Math.floor((nowSec - since) / 60));
            el.textContent = `⏱ ${mins}m`;
        });
    }

    function updateSyncTimestampBadge() {
        const syncEl = document.getElementById('hudLiveSyncIndicator');
        if (!syncEl) return;
        const nowTime = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        syncEl.textContent = `LIVE SYNC • ${nowTime} WIB`;
    }

    async function refreshKanbanColumnsSilently(toastMessage = null, reopenBookingId = null, checkExternalDecisions = false) {
        if (isRefreshingKanban) return;
        isRefreshingKanban = true;

        try {
            const res = await fetch(window.location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const html = await res.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const latestMap = extractDecidedPartsFromDoc(doc);
            const ackSet = getAcknowledgedPartIds();
            const brandNewDecisions = [];

            if (checkExternalDecisions) {
                latestMap.forEach((val, partId) => {
                    const isNewInSession = !knownDecidedPartsMap.has(partId);
                    const isUnackFresh   = val.isFresh && !ackSet.has(partId) && !unackAlertsMap.has(partId);
                    if (isNewInSession || isUnackFresh) {
                        brandNewDecisions.push(val);
                    }
                });
            }
            knownDecidedPartsMap = latestMap;

            const savedScrolls = {};
            document.querySelectorAll('[data-lane-scroll]').forEach(el => {
                savedScrolls[el.getAttribute('data-lane-scroll')] = el.scrollTop;
            });

            const freshStrip = doc.getElementById('kanbanTelemetryStrip');
            const currentStrip = document.getElementById('kanbanTelemetryStrip');
            if (freshStrip && currentStrip) {
                currentStrip.innerHTML = freshStrip.innerHTML;
            }

            const freshGrid = doc.getElementById('kanbanColumnsGrid');
            const currentGrid = document.getElementById('kanbanColumnsGrid');
            if (freshGrid && currentGrid) {
                currentGrid.innerHTML = freshGrid.innerHTML;
                filterKanbanCards();
                updateLivePitStopwatches();

                document.querySelectorAll('[data-lane-scroll]').forEach(el => {
                    const key = el.getAttribute('data-lane-scroll');
                    if (savedScrolls[key] !== undefined) {
                        el.scrollTop = savedScrolls[key];
                    }
                });

                const idToRestore = reopenBookingId || activeOpenDrawerId;
                if (idToRestore) {
                    const restoredDrawer = document.getElementById('partDrawer-' + idToRestore);
                    const restoredChevron = document.getElementById('toggleChevron-' + idToRestore);
                    if (restoredDrawer) {
                        restoredDrawer.classList.remove('hidden');
                        if (restoredChevron) restoredChevron.textContent = '▲';
                    }
                }
            }
            updateSyncTimestampBadge();
            suppressGlobalPageLoader();

            if (brandNewDecisions.length > 0) {
                triggerAntiMelengPopup(brandNewDecisions);
            } else if (toastMessage) {
                showInstantToast(toastMessage);
            }
        } catch (e) {
        } finally {
            isRefreshingKanban = false;
        }
    }

    document.addEventListener('submit', async function (e) {
        const form = e.target;
        if (!form || !form.matches('form[data-instant-kanban="true"]')) return;

        e.preventDefault();
        e.stopImmediatePropagation();
        suppressGlobalPageLoader();

        if (isInstantBusy) return;
        isInstantBusy = true;

        const btn = form.querySelector('button[type="submit"]');
        if (btn) btn.style.opacity = '0.7';

        try {
            const formData = new FormData(form);
            const statusVal = formData.get('status');

            const res = await fetch(form.action, {
                method: (form.method || 'POST').toUpperCase(),
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json, text/html'
                }
            });

            if (!res.ok) {
                let errMsg = 'Gagal memproses permintaan. Periksa kembali isian Anda.';
                try {
                    const errJson = await res.json();
                    if (errJson?.message) errMsg = errJson.message;
                } catch (_) {}
                if (btn) btn.style.opacity = '1';
                showInstantToast(errMsg, true);
                return;
            }

            if (form.closest('#partEscalationModal')) {
                closePartEscalationModal();
            }

            isTypingPart = false;
            let feedback = 'Pit-Wall HUD diperbarui!';
            let keepOpenId = null;

            const partCount = form.querySelectorAll('.js-part-row').length;
            const firstPartName = formData.get('parts[0][part_name]') || formData.get('part_name');

            if (statusVal === 'waiting_approval' && firstPartName) {
                feedback = partCount > 1
                    ? partCount + ' komponen sparepart terkirim sekaligus ke Dashboard Pelanggan!'
                    : 'Sparepart "' + firstPartName + '" terkirim ke Dashboard Pelanggan!';
                activeOpenDrawerId = null;
                keepOpenId = null;
            } else if (statusVal === 'waiting_approval') {
                feedback = 'Unit digeser ke kolom Butuh Konfirmasi!';
                activeOpenDrawerId = null;
            } else if (statusVal === 'processing') {
                feedback = 'Unit aktif di Bay Pit (Sedang Dikerjakan)!';
                activeOpenDrawerId = null;
            } else if (statusVal === 'waiting_payment') {
                feedback = 'Unit selesai dikerjakan & dipindahkan ke Kolom Selesai (Siap Bayar)!';
                activeOpenDrawerId = null;
            } else if (formData.get('decision')) {
                feedback = formData.get('decision') === 'approved'
                    ? 'Part disetujui! Unit kembali ke Pit.'
                    : 'Part ditunda (Pakai Dulu)! Unit kembali ke Pit.';
                activeOpenDrawerId = null;
            }

            await refreshKanbanColumnsSilently(feedback, keepOpenId, false);
        } catch (err) {
            window.location.reload();
        } finally {
            isInstantBusy = false;
            suppressGlobalPageLoader();
        }
    }, true);

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-no-loader="true"]')) {
            setTimeout(suppressGlobalPageLoader, 0);
            setTimeout(suppressGlobalPageLoader, 30);
        }
    }, true);

    function openKanbanGuide() {
        isModalOpen = true;
        const modal = document.getElementById('kanbanGuideModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeKanbanGuide() {
        isModalOpen = false;
        const modal = document.getElementById('kanbanGuideModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function setKanbanFilterMode(mode, btn) {
        activeFilterMode = mode;
        document.querySelectorAll('.js-filter-chip').forEach(chip => {
            chip.className = 'js-filter-chip px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-black uppercase tracking-wider cursor-pointer transition-all';
        });
        if (btn) {
            btn.className = 'js-filter-chip px-3 py-1.5 rounded-lg bg-cyan-400 text-slate-950 text-xs font-black uppercase tracking-wider cursor-pointer transition-all';
        }
        filterKanbanCards();
    }

    function filterKanbanCards() {
        const input = document.getElementById('kanbanSearchInput');
        const q = (input ? input.value : '').toLowerCase().trim();
        const cards = document.querySelectorAll('[data-kanban-search]');
        let visibleCount = 0;

        cards.forEach(card => {
            const hay = (card.getAttribute('data-kanban-search') || '').toLowerCase();
            const src = card.getAttribute('data-card-source') || 'all';
            const urg = card.getAttribute('data-card-urgent') === '1';

            const matchesSearch = hay.includes(q);
            let matchesMode = true;
            if (activeFilterMode === 'walkin') matchesMode = (src === 'walkin');
            if (activeFilterMode === 'online') matchesMode = (src === 'online');
            if (activeFilterMode === 'urgent') matchesMode = urg;

            const isVisible = matchesSearch && matchesMode;
            card.style.display = isVisible ? '' : 'none';
            if (isVisible) visibleCount++;
        });

        const counterEl = document.getElementById('kanbanFilterCounter');
        if (counterEl) {
            counterEl.textContent = `Menampilkan ${visibleCount} dari ${cards.length} unit aktif`;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateSoundButtonUI();
        knownDecidedPartsMap = extractDecidedPartsFromDoc(document);
        const ackSet = getAcknowledgedPartIds();
        const initialUnackFresh = [];
        knownDecidedPartsMap.forEach((val, partId) => {
            if (val.isFresh && !ackSet.has(partId)) {
                initialUnackFresh.push(val);
            }
        });
        if (initialUnackFresh.length > 0) {
            triggerAntiMelengPopup(initialUnackFresh);
        }
    });

    setInterval(updateLivePitStopwatches, 30000);

    setInterval(() => {
        if (!document.hidden && !isModalOpen && !isTypingPart && !isInstantBusy) {
            refreshKanbanColumnsSilently(null, null, true);
        }
    }, 5000);
</script>
