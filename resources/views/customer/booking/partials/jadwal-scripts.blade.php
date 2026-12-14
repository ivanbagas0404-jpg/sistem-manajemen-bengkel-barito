<script>
    const ESTIMASI_DURASI_MENIT = {{ (int) $estimasiDurasi }};
    const IS_SELECTED_TODAY     = @json($isSelectedToday);
    const NOW_WIB_TIME          = @json($nowWibTime);
    const IS_WASH_ONLY          = @json((bool) $isWashOnly);
    const DYN_OPEN_TIME         = @json($dynOpenTime);
    const DYN_LAST_ENTRY_TIME   = @json($dynLastEntry);
    const BREAK_ACTIVE          = @json((bool) ($workshopHours['istirahat_aktif'] ?? false));
    const BREAK_START           = @json((string) ($workshopHours['istirahat_mulai'] ?? ''));
    const BREAK_END             = @json((string) ($workshopHours['istirahat_selesai'] ?? ''));
    let selectedUrgencyLabel    = @json(old('urgency_level', 'Rutin / Berkala'));

    function addMinutesToTime(timeStr, minsToAdd) {
        if (!timeStr || !timeStr.includes(':')) return '--:--';
        const [h, m] = timeStr.split(':').map(Number);
        const total  = (h * 60) + m + minsToAdd;
        const endH   = String(Math.floor(total / 60) % 24).padStart(2, '0');
        const endM   = String(total % 60).padStart(2, '0');
        return `${endH}:${endM}`;
    }

    function updateArrivalDisplays(jam, finishAt, densityLabel = null, isBusy = false) {
        document.getElementById('bookingTimeInput').value = jam;

        const tArrive = document.getElementById('telemetryArriveText');
        const tFinish = document.getElementById('telemetryFinishText');
        const tBadge  = document.getElementById('telemetryDensityBadge');
        const sArrive = document.getElementById('summarySelectedTime');
        const sFinish = document.getElementById('summaryEstimatedFinish');

        if (tArrive) tArrive.textContent = `${jam} WIB`;
        if (tFinish) tFinish.textContent = `± ${finishAt} WIB`;
        if (sArrive) sArrive.textContent = `${jam} WIB`;
        if (sFinish) sFinish.textContent = `± ${finishAt} WIB`;

        if (tBadge && densityLabel) {
            tBadge.textContent = densityLabel;
            tBadge.className = isBusy
                ? 'px-2.5 py-1 bg-amber-500/20 border border-amber-400/30 text-amber-300 text-xs font-black uppercase self-start sm:self-center'
                : 'px-2.5 py-1 bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-xs font-black uppercase self-start sm:self-center';
        }
    }

    function setCustomTimeNotice(msg) {
        const noticeEl = document.getElementById('customTimeNotice');
        if (!noticeEl) return;
        if (msg) {
            noticeEl.textContent = msg;
            noticeEl.classList.remove('hidden');
        } else {
            noticeEl.textContent = '';
            noticeEl.classList.add('hidden');
        }
    }

    function selectTimeSlot(jam, finishAt, antreCount, cap, btnEl) {
        const customToggle = document.getElementById('customTimeToggle');
        const customWrap   = document.getElementById('customTimeWrapper');
        if (customToggle && customToggle.checked) {
            customToggle.checked = false;
            customWrap.classList.add('hidden');
        }
        setCustomTimeNotice('');

        const isBusy = antreCount >= cap;
        const label  = isBusy ? 'JADWAL PADAT' : (antreCount > 0 ? `${antreCount} ANTRE TERJADWAL` : 'JADWAL LANCAR');
        updateArrivalDisplays(jam, finishAt, label, isBusy);

        document.querySelectorAll('.time-slot-btn').forEach(btn => {
            btn.className = 'time-slot-btn min-h-[88px] text-left p-4 border-2 border-slate-200 bg-slate-50 hover:border-slate-900 hover:bg-white text-slate-900 transition-all flex flex-col justify-between gap-2.5 hud-btn cursor-pointer';
            const code  = btn.querySelector('.slot-code');
            const sub   = btn.querySelector('.slot-sub');
            const state = btn.querySelector('.slot-state');
            if (code)  code.className  = 'slot-code text-[11px] font-bold block text-slate-500';
            if (sub)   sub.className   = 'slot-sub text-xs text-slate-600';
            if (state) {
                state.className   = 'slot-state text-[10px] font-black text-slate-500';
                state.textContent = 'PILIH';
            }
        });

        btnEl.className = 'time-slot-btn min-h-[88px] text-left p-4 border-2 border-cyan-500 bg-slate-900 text-white shadow-lg transition-all flex flex-col justify-between gap-2.5 hud-btn cursor-pointer';
        const activeCode  = btnEl.querySelector('.slot-code');
        const activeSub   = btnEl.querySelector('.slot-sub');
        const activeState = btnEl.querySelector('.slot-state');
        if (activeCode)  activeCode.className  = 'slot-code text-[11px] font-bold block text-cyan-400';
        if (activeSub)   activeSub.className   = 'slot-sub text-xs text-slate-200';
        if (activeState) {
            activeState.className   = 'slot-state text-[10px] font-black text-cyan-400';
            activeState.textContent = 'TERPILIH';
        }
    }

    function toggleCustomTime(checkboxEl) {
        const wrapper = document.getElementById('customTimeWrapper');
        const input   = document.getElementById('customTimeInput');
        if (checkboxEl.checked) {
            wrapper.classList.remove('hidden');
            applyCustomTime(input.value || DYN_OPEN_TIME);
        } else {
            wrapper.classList.add('hidden');
            setCustomTimeNotice('');
            const firstBtn = document.querySelector('.time-slot-btn');
            if (firstBtn) firstBtn.click();
        }
    }

    function applyCustomTime(val) {
        if (!val) return;
        let normalized = val;
        let notice = '';

        if (normalized < DYN_OPEN_TIME) {
            normalized = DYN_OPEN_TIME;
            notice = `Jam disesuaikan ke jam buka bengkel (${DYN_OPEN_TIME} WIB).`;
        }
        if (normalized > DYN_LAST_ENTRY_TIME) {
            normalized = DYN_LAST_ENTRY_TIME;
            notice = `Jam disesuaikan ke batas kedatangan terakhir (${DYN_LAST_ENTRY_TIME} WIB).`;
        }
        if (IS_SELECTED_TODAY && normalized <= NOW_WIB_TIME) {
            const minToday = addMinutesToTime(NOW_WIB_TIME, 10);
            normalized = minToday <= DYN_LAST_ENTRY_TIME ? minToday : DYN_LAST_ENTRY_TIME;
            notice = `Jam disesuaikan minimal 10 menit dari waktu sekarang (${normalized} WIB).`;
        }
        if (BREAK_ACTIVE && BREAK_START && BREAK_END && BREAK_START < BREAK_END) {
            if (normalized >= BREAK_START && normalized < BREAK_END) {
                normalized = BREAK_END <= DYN_LAST_ENTRY_TIME ? BREAK_END : DYN_OPEN_TIME;
                notice = `Jam berada pada jeda istirahat (${BREAK_START}–${BREAK_END} WIB), otomatis diarahkan ke ${normalized} WIB.`;
            }
        }

        document.getElementById('customTimeInput').value = normalized;
        setCustomTimeNotice(notice);

        const finishAt = addMinutesToTime(normalized, ESTIMASI_DURASI_MENIT);
        updateArrivalDisplays(normalized, finishAt, 'JAM PILIHAN KUSTOM', false);
    }

    function switchDiagnosticTab(panelKey, tabBtn) {
        document.querySelectorAll('.diag-tab-btn').forEach(b => {
            b.className = 'diag-tab-btn min-h-[38px] px-3 py-1.5 bg-slate-100 text-slate-800 hover:bg-slate-200 text-xs font-black uppercase cursor-pointer';
        });
        tabBtn.className = 'diag-tab-btn min-h-[38px] px-3 py-1.5 bg-slate-900 text-cyan-400 text-xs font-black uppercase cursor-pointer';

        document.querySelectorAll('.diag-panel').forEach(p => p.classList.add('hidden'));
        const target = document.getElementById(`diagPanel_${panelKey}`);
        if (target) target.classList.remove('hidden');
    }

    function toggleSymptomChip(symptomText, chipBtn) {
        const textarea = document.getElementById('complaintInput');
        if (!textarea) return;

        let items = textarea.value
            .split(',')
            .map(s => s.trim())
            .filter(Boolean);

        const idx = items.findIndex(i => i.toLowerCase() === symptomText.toLowerCase());
        const plusEl = chipBtn.querySelector('.chip-plus');

        if (idx > -1) {
            items.splice(idx, 1);
            chipBtn.className = 'symptom-chip min-h-[38px] px-3 py-1.5 bg-slate-50 hover:border-slate-900 border border-slate-300 text-xs font-bold text-slate-800 transition flex items-center gap-1.5 cursor-pointer';
            if (plusEl) {
                plusEl.textContent = '+';
                plusEl.className = 'chip-plus font-mono text-blue-600 font-black';
            }
        } else {
            items.push(symptomText);
            chipBtn.className = 'symptom-chip min-h-[38px] px-3 py-1.5 bg-slate-900 border-2 border-cyan-500 text-xs font-bold text-white transition flex items-center gap-1.5 shadow-sm cursor-pointer';
            if (plusEl) {
                plusEl.textContent = '✓';
                plusEl.className = 'chip-plus font-mono text-cyan-400 font-black';
            }
        }

        textarea.value = items.join(', ');
        syncSpkPreview();
    }

    function clearAllSymptoms() {
        const textarea = document.getElementById('complaintInput');
        if (textarea) textarea.value = '';

        document.querySelectorAll('.symptom-chip').forEach(chipBtn => {
            chipBtn.className = 'symptom-chip min-h-[38px] px-3 py-1.5 bg-slate-50 hover:border-slate-900 border border-slate-300 text-xs font-bold text-slate-800 transition flex items-center gap-1.5 cursor-pointer';
            const plusEl = chipBtn.querySelector('.chip-plus');
            if (plusEl) {
                plusEl.textContent = '+';
                plusEl.className = 'chip-plus font-mono text-blue-600 font-black';
            }
        });
        syncSpkPreview();
    }

    function selectUrgency(level, btnEl) {
        selectedUrgencyLabel = level;
        const urgencyInput = document.getElementById('urgencyLevelInput');
        if (urgencyInput) urgencyInput.value = level;

        document.querySelectorAll('.urgency-btn').forEach(b => {
            b.className = 'urgency-btn min-h-[42px] px-3 py-2 border border-slate-300 bg-white hover:border-slate-900 text-slate-800 text-xs font-black uppercase text-center transition cursor-pointer';
        });

        if (level.toLowerCase().includes('urgent')) {
            btnEl.className = 'urgency-btn min-h-[42px] px-3 py-2 border-2 border-red-500 bg-red-600 text-white text-xs font-black uppercase text-center transition cursor-pointer';
        } else if (level.toLowerCase().includes('ringan')) {
            btnEl.className = 'urgency-btn min-h-[42px] px-3 py-2 border-2 border-amber-500 bg-amber-400 text-slate-950 text-xs font-black uppercase text-center transition cursor-pointer';
        } else {
            btnEl.className = 'urgency-btn min-h-[42px] px-3 py-2 border-2 border-cyan-500 bg-slate-900 text-cyan-400 text-xs font-black uppercase text-center transition cursor-pointer';
        }

        syncSpkPreview();
    }

    function syncSpkPreview() {
        if (IS_WASH_ONLY) return;

        const textarea = document.getElementById('complaintInput');
        const odoInput = document.getElementById('odometerInput');
        const counter  = document.getElementById('complaintCharCount');
        const preview  = document.getElementById('spkLivePreview');

        if (!textarea || !preview) return;

        const text   = textarea.value.trim();
        const odoVal = odoInput ? odoInput.value.trim() : '';
        if (counter) counter.textContent = `${textarea.value.length} / 500`;

        const tags = [`[PRIORITAS: ${selectedUrgencyLabel.toUpperCase()}]`];
        if (odoVal) tags.push(`[ODO: ${odoVal} KM]`);

        preview.textContent = text
            ? `${tags.join(' ')} ${text}`
            : `${tags.join(' ')} Belum ada keluhan spesifik ditambahkan.`;
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!IS_WASH_ONLY) {
            syncSpkPreview();
        }
    });
</script>
