<script>
    const DB_CATALOG_ITEMS = @json($dbCatalog);

    const CATALOG_DATA = Array.isArray(window.VEHICLE_CATALOG)
        ? window.VEHICLE_CATALOG.map(item => ({
            brand: String(item.brand || '').toUpperCase(),
            rawBrand: String(item.brand || ''),
            origin: item.origin || '',
            code: String(item.code || 'JPN').toUpperCase(),
            roda: Number(item.roda || 4),
            wheel: Number(item.roda) === 2 ? 'Roda 2' : 'Roda 4',
            models: Array.isArray(item.models) ? item.models : []
        }))
        : [];

    if (Array.isArray(DB_CATALOG_ITEMS) && DB_CATALOG_ITEMS.length > 0) {
        DB_CATALOG_ITEMS.forEach(item => {
            if (!item.brand || !item.name) return;
            const bUpper = String(item.brand).toUpperCase();
            let brandEntry = CATALOG_DATA.find(b => b.brand === bUpper && b.wheel === item.wheel_type);
            if (!brandEntry) {
                brandEntry = {
                    brand: bUpper,
                    rawBrand: item.brand,
                    origin: 'Database Bengkel',
                    code: 'DB',
                    roda: item.wheel_type === 'Roda 2' ? 2 : 4,
                    wheel: item.wheel_type,
                    models: []
                };
                CATALOG_DATA.push(brandEntry);
            }
            const exists = brandEntry.models.some(m => m.name.toLowerCase() === item.name.toLowerCase());
            if (!exists) {
                brandEntry.models.unshift({ name: item.name, body: item.vehicle_type || (brandEntry.roda === 2 ? 'Matic / Skutik' : 'MPV') });
            }
        });
    }

    const SWATCH_LIST = Array.isArray(window.PAINT_SWATCHES) && window.PAINT_SWATCHES.length > 0
        ? window.PAINT_SWATCHES
        : [
            { name: "Putih (Super White)", hex: "#F8FAFC", border: "#CBD5E1" },
            { name: "Hitam (Attitude Black)", hex: "#0F172A", border: "#334155" },
            { name: "Silver Metallic", hex: "#CBD5E1", border: "#94A3B8" },
            { name: "Abu-Abu (Gunmetal Grey)", hex: "#475569", border: "#334155" },
            { name: "Merah (Crimson Red)", hex: "#DC2626", border: "#991B1B" },
            { name: "Biru (Deep Blue Mica)", hex: "#1D4ED8", border: "#1E3A8A" },
        ];

    const BODY_OPTIONS_4W = [
        'MPV',
        'SUV',
        'Crossover / Compact SUV',
        'LCGC',
        'Hatchback',
        'Sedan',
        'Pick Up / Double Cabin',
        'Minibus / Van / Niaga',
        'Sport / Coupe'
    ];

    const BODY_OPTIONS_2W = [
        'Matic / Skutik',
        'Bebek / Cub',
        'Sport / Naked',
        'Trail / Adventure',
        'Big Bike / Moge (>250cc)'
    ];

    const FUEL_OPTIONS_4W = [
        { value: 'Bensin', label: 'Bensin', sub: 'Gasoline' },
        { value: 'Diesel', label: 'Diesel', sub: 'Solar / Dex' },
        { value: 'Hybrid', label: 'Hybrid', sub: 'HEV / e-Power' },
        { value: 'Listrik (EV)', label: 'Listrik (EV)', sub: 'Full Electric' }
    ];

    const FUEL_OPTIONS_2W = [
        { value: 'Bensin', label: 'Bensin', sub: 'Pertalite / Pertamax' },
        { value: 'Listrik (EV)', label: 'Listrik (EV)', sub: 'Motor Listrik' }
    ];

    const TRANS_OPTIONS_4W = [
        { value: 'Automatic (AT / CVT)', label: 'Automatic (AT / CVT)', short: 'AT / CVT' },
        { value: 'Manual (MT)', label: 'Manual (MT)', short: 'MT' }
    ];

    const TRANS_OPTIONS_2W = [
        { value: 'Matic (CVT)', label: 'Otomatis / Matic (CVT)', short: 'MATIC' },
        { value: 'Manual Kopling', label: 'Manual Kopling (Sport / Trail)', short: 'MANUAL' },
        { value: 'Semi-Otomatis (Bebek)', label: 'Semi-Otomatis (Bebek / Cub)', short: 'SEMI-AUTO' }
    ];

    const QUICK_TAGS_4W = [
        'Oli Full Synthetic',
        'Mesin Turbo / Diesel',
        'Full PPF / Nano Coating',
        'Velg Aftermarket R18+',
        'Suspensi CePer / Airsus',
        'AC Kurang Dingin',
        'Cek Kaki-Kaki & Spooring'
    ];

    const QUICK_TAGS_2W = [
        'Oli Matic / Scooter',
        'Full Coating / Cat Doff',
        'Knalpot Racing / Aftermarket',
        'Velg Repaint / Jari-Jari',
        'Bore Up / Kirian CVT',
        'Cuci Kolong & Rantai Bersih'
    ];

    let currentWheelClass   = @json($oldWheel);
    let currentRegion       = 'ALL';
    let selectedBrandObj    = null;
    let selectedModelName   = @json($oldModel);
    let currentBodyType     = @json($oldBody);
    let currentFuelType     = @json($oldFuel);
    let currentTransmission = @json($oldTrans);
    let currentPaintFinish  = 'Glossy / Metalik';

    function formatShortColor(fullColorName) {
        if (!fullColorName) return '-';
        return fullColorName.split('(')[0].trim();
    }

    function detectPlateRegion(plate) {
        if (!window.PlatNomorIndonesia) return '';
        const hasil = window.PlatNomorIndonesia.detect(plate);
        if (!hasil.valid) return '';
        return `${hasil.labelLengkap} (${hasil.kodeDepan})`;
    }

    function syncLivePlate(val) {
        const clean = val.trim().toUpperCase();
        document.getElementById('previewPlateText').textContent = clean !== '' ? clean : 'AB 0000 XX';

        const regionText = detectPlateRegion(clean);
        const hintEl     = document.getElementById('plateRegionHint');
        const hudTag     = document.getElementById('previewPlateRegionTag');

        if (regionText !== '') {
            if (hintEl) hintEl.textContent = 'Wilayah: ' + regionText;
            if (hudTag) {
                hudTag.textContent = regionText;
                hudTag.classList.remove('hidden');
            }
        } else {
            if (hintEl) hintEl.textContent = '';
            if (hudTag) hudTag.classList.add('hidden');
        }

        updateReadinessAndStepper();
    }

    function toggleManualEntryBox() {
        const box  = document.getElementById('manualEntryBox');
        const icon = document.getElementById('manualToggleIcon');
        if (!box) return;

        const isHidden = box.classList.contains('hidden');
        if (isHidden) {
            box.classList.remove('hidden');
            if (icon) icon.textContent = '−';
        } else {
            box.classList.add('hidden');
            if (icon) icon.textContent = '+';
        }
    }

    function inferSmartSpecs(brandName, modelName, bodyType, wheel) {
        const text = (brandName + ' ' + modelName + ' ' + bodyType).toLowerCase();

        if (wheel === 'Roda 2') {
            let fuel = 'Bensin';
            if (/\b(ev|electric|gesits|alva|polytron)\b/.test(text)) {
                fuel = 'Listrik (EV)';
            }

            let trans = 'Matic (CVT)';
            if (bodyType.includes('Bebek') || /\b(supra|revo|sonic|mx king|jupiter|satria)\b/.test(text)) {
                trans = 'Semi-Otomatis (Bebek)';
            } else if (
                bodyType.includes('Sport') ||
                bodyType.includes('Trail') ||
                (bodyType.includes('Big Bike') && !/\b(forza|xmax|gts)\b/.test(text))
            ) {
                trans = 'Manual Kopling';
            }

            return { fuel, trans };
        }

        let fuel = 'Bensin';
        if (/\b(ev|ioniq|air ev|binguo|cloud|atto|seal|dolphin|bz4x|leaf)\b/.test(text)) {
            fuel = 'Listrik (EV)';
        } else if (/\b(hybrid|zenix|e-power|300h)\b/.test(text)) {
            fuel = 'Hybrid';
        } else if (/\b(2\.8|2\.4|diesel|pajero|triton|l300|hilux|hiace|panther|mu-x|d-max|traga|elf|ranger|everest|trailblazer|colorado|gran max|carry)\b/.test(text)) {
            fuel = 'Diesel';
        }

        let trans = 'Automatic (AT / CVT)';
        if (/\b(l300|carry|gran max|traga|elf|civic type r|gr yaris|gr86|wrx)\b/.test(text)) {
            trans = 'Manual (MT)';
        }

        return { fuel, trans };
    }

    function renderPowertrainControls(wheel) {
        const bodyOptions  = wheel === 'Roda 2' ? BODY_OPTIONS_2W : BODY_OPTIONS_4W;
        const fuelOptions  = wheel === 'Roda 2' ? FUEL_OPTIONS_2W : FUEL_OPTIONS_4W;
        const transOptions = wheel === 'Roda 2' ? TRANS_OPTIONS_2W : TRANS_OPTIONS_4W;

        if (!bodyOptions.includes(currentBodyType)) currentBodyType = bodyOptions[0];
        if (!fuelOptions.some(f => f.value === currentFuelType)) currentFuelType = fuelOptions[0].value;
        if (!transOptions.some(t => t.value === currentTransmission)) currentTransmission = transOptions[0].value;

        const bodyContainer = document.getElementById('bodyTypePillsContainer');
        if (bodyContainer) {
            bodyContainer.innerHTML = bodyOptions.map(b => {
                const active = currentBodyType === b;
                const safeB  = b.replace(/'/g, "\\'");
                return `
                    <button type="button"
                            onclick="selectBodyType('${safeB}')"
                            class="min-h-[38px] px-3.5 py-2 rounded-xl border ${active ? 'border-slate-950 bg-slate-950 text-amber-300 font-black shadow-sm' : 'border-slate-200 bg-slate-50/70 hover:bg-white hover:border-slate-950 text-slate-700 font-bold'} text-xs transition-all cursor-pointer">
                        ${b}
                    </button>
                `;
            }).join('');
        }

        const fuelContainer = document.getElementById('fuelPillsContainer');
        if (fuelContainer) {
            fuelContainer.innerHTML = fuelOptions.map(f => {
                const active = currentFuelType === f.value;
                return `
                    <button type="button"
                            onclick="selectFuelType('${f.value}')"
                            class="min-h-[54px] p-3 rounded-xl border ${active ? 'border-slate-950 bg-slate-950 text-white shadow-sm' : 'border-slate-200 bg-white hover:border-slate-400 text-slate-700'} text-left transition-all cursor-pointer">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-black ${active ? 'text-amber-300' : ''}">${f.label}</span>
                            ${active ? '<span class="w-2 h-2 rounded-full bg-emerald-400"></span>' : ''}
                        </div>
                        <span class="block text-[11px] ${active ? 'text-slate-300' : 'text-slate-500'} mt-0.5">${f.sub}</span>
                    </button>
                `;
            }).join('');
        }

        const transContainer = document.getElementById('transmissionPillsContainer');
        if (transContainer) {
            transContainer.innerHTML = transOptions.map(t => {
                const active = currentTransmission === t.value;
                return `
                    <button type="button"
                            onclick="selectTransmission('${t.value}')"
                            class="min-h-[42px] px-3.5 py-2.5 rounded-xl border ${active ? 'border-slate-950 bg-slate-950 text-white shadow-sm' : 'border-slate-200 bg-white hover:border-slate-400 text-slate-700'} flex items-center justify-between text-left transition-all cursor-pointer">
                        <span class="text-xs font-extrabold">${t.label}</span>
                        <span class="px-2 py-0.5 rounded ${active ? 'bg-amber-400 text-slate-950' : 'bg-slate-100 text-slate-600'} text-[11px] font-black">${t.short}</span>
                    </button>
                `;
            }).join('');
        }

        syncAllHiddenAndPreview();
    }

    function syncAllHiddenAndPreview() {
        document.getElementById('hiddenVehicleType').value  = currentBodyType;
        document.getElementById('hiddenFuelType').value     = currentFuelType;
        document.getElementById('hiddenTransmission').value = currentTransmission;

        if (currentWheelClass) {
            document.getElementById('previewClassBadge').textContent = currentWheelClass.toUpperCase() + ' • ' + currentBodyType;
        }

        const transObj   = (currentWheelClass === 'Roda 2' ? TRANS_OPTIONS_2W : TRANS_OPTIONS_4W)
            .find(t => t.value === currentTransmission);
        const shortTrans = transObj ? transObj.short : currentTransmission;

        document.getElementById('previewPowertrainText').textContent = currentFuelType.toUpperCase() + ' • ' + shortTrans;
    }

    function selectBodyType(bodyType) {
        currentBodyType = bodyType;
        if (currentWheelClass === 'Roda 2' && selectedModelName) {
            const inferred      = inferSmartSpecs('', selectedModelName, bodyType, 'Roda 2');
            currentTransmission = inferred.trans;
        }
        renderPowertrainControls(currentWheelClass || 'Roda 4');
    }

    function selectFuelType(fuel) {
        currentFuelType = fuel;
        const badge     = document.getElementById('smartSpecBadge');
        if (badge) {
            badge.textContent = 'Pilihan Manual ✓';
            badge.className   = 'px-3 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-xs font-bold text-slate-700 uppercase';
        }
        renderPowertrainControls(currentWheelClass || 'Roda 4');
    }

    function selectTransmission(trans) {
        currentTransmission = trans;
        const badge         = document.getElementById('smartSpecBadge');
        if (badge) {
            badge.textContent = 'Pilihan Manual ✓';
            badge.className   = 'px-3 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-xs font-bold text-slate-700 uppercase';
        }
        renderPowertrainControls(currentWheelClass || 'Roda 4');
    }

    function renderPaintSwatches() {
        const container    = document.getElementById('paintSwatchContainer');
        const currentColor = document.getElementById('hiddenColor').value;
        if (!container) return;

        const swatchButtons = SWATCH_LIST.map((sw, idx) => {
            const isSelected = currentColor === sw.name;
            return `
                <button type="button"
                        data-swatch-idx="${idx}"
                        onclick="selectColorByIndex(${idx}, this)"
                        class="color-pill min-h-[40px] inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border ${isSelected ? 'border-slate-950 bg-slate-950 text-amber-300 font-black shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-500 font-bold'} text-xs cursor-pointer transition-all">
                    <span class="w-3.5 h-3.5 rounded-full border shrink-0" style="background: ${sw.hex}; border-color: ${sw.border || '#cbd5e1'};"></span>
                    <span>${sw.name}</span>
                </button>
            `;
        }).join('');

        const customButton = `
            <button type="button"
                    id="btnCustomColorPill"
                    onclick="openCustomColorBox()"
                    class="color-pill min-h-[40px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 hover:border-slate-950 text-slate-700 font-bold text-xs cursor-pointer transition-all">
                <span>+ Warna Custom...</span>
            </button>
        `;

        container.innerHTML = swatchButtons + customButton;
    }

    function selectColorByIndex(idx, btn) {
        const sw = SWATCH_LIST[idx];
        if (!sw) return;

        const customBox = document.getElementById('customColorBox');
        if (customBox) customBox.classList.add('hidden');

        document.getElementById('hiddenColor').value              = sw.name;
        document.getElementById('previewColorText').textContent   = formatShortColor(sw.name);
        document.getElementById('previewColorDot').style.background = sw.hex;

        const glow = document.getElementById('previewAmbientGlow');
        if (glow) glow.style.background = sw.hex.includes('gradient') ? '#F59E0B' : sw.hex;

        document.querySelectorAll('.color-pill').forEach(p => {
            if (p.id === 'btnCustomColorPill') {
                p.className = 'color-pill min-h-[40px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 hover:border-slate-950 text-slate-700 font-bold text-xs cursor-pointer transition-all';
            } else {
                p.className = 'color-pill min-h-[40px] inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 hover:border-slate-500 font-bold text-xs cursor-pointer transition-all';
            }
        });
        if (btn) {
            btn.className = 'color-pill min-h-[40px] inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-950 bg-slate-950 text-amber-300 font-black shadow-sm text-xs cursor-pointer transition-all';
        }
    }

    function openCustomColorBox() {
        const customBox = document.getElementById('customColorBox');
        if (customBox) customBox.classList.remove('hidden');

        document.querySelectorAll('.color-pill').forEach(p => {
            p.className = 'color-pill min-h-[40px] inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 hover:border-slate-500 font-bold text-xs cursor-pointer transition-all';
        });
        const customBtn = document.getElementById('btnCustomColorPill');
        if (customBtn) {
            customBtn.className = 'color-pill min-h-[40px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-950 bg-slate-950 text-amber-300 font-black text-xs cursor-pointer transition-all';
        }
        syncCustomColor();
    }

    function syncCustomColor() {
        const hex  = document.getElementById('customColorPicker').value;
        const name = document.getElementById('customColorNameInput').value.trim() || 'Warna Custom';
        document.getElementById('hiddenColor').value              = name;
        document.getElementById('previewColorText').textContent   = name;
        document.getElementById('previewColorDot').style.background = hex;

        const glow = document.getElementById('previewAmbientGlow');
        if (glow) glow.style.background = hex;
    }

    function selectPaintFinish(finishName, btn) {
        currentPaintFinish = finishName;
        document.getElementById('previewFinishText').textContent = finishName.toUpperCase();

        document.querySelectorAll('.finish-pill').forEach(p => {
            p.className = 'finish-pill min-h-[38px] px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-700 hover:border-slate-400 font-bold text-xs cursor-pointer transition-all inline-flex items-center gap-1.5';
        });
        if (btn) {
            btn.className = 'finish-pill min-h-[38px] px-3.5 py-1.5 rounded-xl border border-slate-950 bg-slate-950 text-amber-300 font-black shadow-xs text-xs cursor-pointer transition-all inline-flex items-center gap-1.5';
        }
    }

    function renderQuickNoteTags(wheel) {
        const container = document.getElementById('quickNoteTagsContainer');
        if (!container) return;

        const tags = wheel === 'Roda 2' ? QUICK_TAGS_2W : QUICK_TAGS_4W;
        container.innerHTML = tags.map(tag => {
            const safeTag = tag.replace(/'/g, "\\'");
            return `
                <button type="button"
                        onclick="toggleQuickNoteTag('${safeTag}', this)"
                        class="note-tag-pill min-h-[36px] px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:border-slate-950 hover:bg-white text-xs font-semibold text-slate-700 cursor-pointer transition-all">
                    + ${tag}
                </button>
            `;
        }).join('');
    }

    function toggleQuickNoteTag(tagText, btn) {
        const input = document.getElementById('notesInput');
        if (!input) return;

        let parts = input.value
            .split(',')
            .map(s => s.trim())
            .filter(Boolean);

        const idx = parts.findIndex(p => p.toLowerCase() === tagText.toLowerCase());
        if (idx >= 0) {
            parts.splice(idx, 1);
            if (btn) {
                btn.className   = 'note-tag-pill min-h-[36px] px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:border-slate-950 hover:bg-white text-xs font-semibold text-slate-700 cursor-pointer transition-all';
                btn.textContent = '+ ' + tagText;
            }
        } else {
            parts.push(tagText);
            if (btn) {
                btn.className   = 'note-tag-pill min-h-[36px] px-3 py-1.5 rounded-lg border border-slate-950 bg-slate-950 text-amber-300 text-xs font-bold cursor-pointer transition-all';
                btn.textContent = '✓ ' + tagText;
            }
        }

        input.value = parts.join(', ');
    }

    function formatOdometerInput(el) {
        const digits = el.value.replace(/\D/g, '');
        el.value     = digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    }

    function updateReadinessAndStepper() {
        const plate = document.getElementById('plateInput').value.trim();
        const wheel = document.getElementById('hiddenWheelType').value.trim();
        const brand = document.getElementById('hiddenBrand').value.trim();
        const model = document.getElementById('hiddenVehicleName').value.trim();
        const year  = document.getElementById('hiddenYear').value.trim();

        let score = 0;
        const missing = [];
        if (plate !== '') score += 25; else missing.push('Pelat Nomor');
        if (wheel !== '') score += 25; else missing.push('Kategori Roda');
        if (brand !== '' && model !== '') score += 30; else missing.push('Merek & Model');
        if (year !== '') score += 20; else missing.push('Tahun Perakitan');

        document.getElementById('readinessPercentText').textContent = score + '%';
        document.getElementById('readinessBarFill').style.width     = score + '%';

        const hintEl = document.getElementById('formChecklistHint');
        if (hintEl) {
            if (missing.length === 0) {
                hintEl.innerHTML = '<span class="text-emerald-600">✓ Semua data wajib lengkap — unit siap didaftarkan!</span>';
            } else {
                hintEl.textContent = 'Belum diisi: ' + missing.join(', ');
            }
        }

        setStepState('stepPill01', 'stepDot01', wheel !== '', true);
        setStepState('stepPill02', 'stepDot02', brand !== '' && model !== '', wheel !== '');
        setStepState('stepPill03', 'stepDot03', brand !== '' && model !== '', brand !== '' && model !== '');
        setStepState('stepPill04', 'stepDot04', year !== '', brand !== '' && model !== '');
    }

    function setStepState(pillId, dotId, isDone, isActive) {
        const pill = document.getElementById(pillId);
        const dot  = document.getElementById(dotId);
        if (!pill || !dot) return;

        if (isDone) {
            pill.className = 'px-3 py-2.5 rounded-xl bg-emerald-500/15 border border-emerald-400/40 text-emerald-300 font-black flex items-center justify-between transition-all';
            dot.className  = 'w-2 h-2 rounded-full bg-emerald-400';
        } else if (isActive) {
            pill.className = 'px-3 py-2.5 rounded-xl bg-white/10 border border-amber-400/50 text-amber-300 font-black flex items-center justify-between transition-all';
            dot.className  = 'w-2 h-2 rounded-full bg-amber-400 animate-pulse';
        } else {
            pill.className = 'px-3 py-2.5 rounded-xl bg-white/[0.03] border border-white/10 text-slate-300 font-bold flex items-center justify-between transition-all';
            dot.className  = 'w-2 h-2 rounded-full bg-slate-600';
        }
    }

    function applyWheelButtonStyle(btn, iconBox, badge, isActive) {
        if (!btn || !iconBox || !badge) return;
        const titleEl = btn.querySelector('.wheel-title');
        const subEl   = btn.querySelector('.wheel-sub');

        if (isActive) {
            btn.className     = 'group p-5 rounded-2xl border-2 border-slate-950 bg-slate-950 text-white shadow-xl text-left flex items-center justify-between gap-3 transition-all cursor-pointer';
            iconBox.className = 'w-12 h-12 rounded-2xl bg-white/10 border border-amber-400/30 flex items-center justify-center text-amber-300 shrink-0';
            badge.className   = 'px-3 py-1 rounded-lg bg-amber-400 text-slate-950 text-xs font-black uppercase';
            badge.textContent = 'Aktif';
            if (titleEl) titleEl.className = 'wheel-title block text-sm font-black text-white uppercase mt-0.5';
            if (subEl)   subEl.className   = 'wheel-sub block text-xs text-slate-300 mt-0.5';
        } else {
            btn.className     = 'group p-5 rounded-2xl border-2 border-slate-200/90 bg-white hover:border-slate-950 text-left flex items-center justify-between gap-3 transition-all cursor-pointer';
            iconBox.className = 'w-12 h-12 rounded-2xl bg-slate-100 group-hover:bg-slate-950 border border-slate-200 flex items-center justify-center text-slate-800 group-hover:text-amber-300 shrink-0 transition-colors';
            badge.className   = 'px-3 py-1 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 text-xs font-black uppercase';
            badge.textContent = 'Pilih';
            if (titleEl) titleEl.className = 'wheel-title block text-sm font-black text-slate-950 uppercase mt-0.5';
            if (subEl)   subEl.className   = 'wheel-sub block text-xs text-slate-600 mt-0.5';
        }
    }

    function selectWheelClass(wheel, resetSelection = true) {
        currentWheelClass = wheel;
        document.getElementById('hiddenWheelType').value  = wheel;
        document.getElementById('hiddenJumlahRoda').value = wheel === 'Roda 2' ? '2' : '4';

        const promptBox = document.getElementById('wheelSelectionPrompt');
        const wrapper   = document.getElementById('configuratorDetailsWrapper');
        if (promptBox) promptBox.classList.add('hidden');
        if (wrapper && wrapper.classList.contains('hidden')) {
            wrapper.classList.remove('hidden');
            wrapper.classList.add('animate-reveal');
        }

        const btn4 = document.getElementById('btnClass4W');
        const btn2 = document.getElementById('btnClass2W');
        const bdg4 = document.getElementById('badgeClass4W');
        const bdg2 = document.getElementById('badgeClass2W');
        const ico4 = document.getElementById('iconBox4W');
        const ico2 = document.getElementById('iconBox2W');
        const svg4 = document.getElementById('previewSvg4W');
        const svg2 = document.getElementById('previewSvg2W');

        const is4W = wheel === 'Roda 4';
        applyWheelButtonStyle(btn4, ico4, bdg4, is4W);
        applyWheelButtonStyle(btn2, ico2, bdg2, !is4W);

        if (is4W) {
            if (svg4) svg4.classList.remove('hidden');
            if (svg2) svg2.classList.add('hidden');
            document.getElementById('previewWheelSubtitle').textContent = 'Mobil • Roda 4';

            if (resetSelection) {
                currentBodyType     = 'MPV';
                currentFuelType     = 'Bensin';
                currentTransmission = 'Automatic (AT / CVT)';
            }
        } else {
            if (svg2) svg2.classList.remove('hidden');
            if (svg4) svg4.classList.add('hidden');
            document.getElementById('previewWheelSubtitle').textContent = 'Motor • Roda 2';

            if (resetSelection) {
                currentBodyType     = 'Matic / Skutik';
                currentFuelType     = 'Bensin';
                currentTransmission = 'Matic (CVT)';
            }
        }

        if (resetSelection) {
            selectedBrandObj  = null;
            selectedModelName = '';
            document.getElementById('hiddenBrand').value              = '';
            document.getElementById('hiddenVehicleName').value        = '';
            document.getElementById('previewBrandText').textContent   = '-';
            document.getElementById('previewModelTitle').textContent  = 'Pilih Merek & Model';
            document.getElementById('previewStatusText').textContent  = '-';
            document.getElementById('previewStatusText').className    = 'text-xs text-slate-400 font-bold';
        }

        renderPowertrainControls(wheel);
        renderQuickNoteTags(wheel);
        renderBrandAndModelGrid();
        updateReadinessAndStepper();
    }

    function setRegionFilter(region, btn) {
        currentRegion = region;
        document.querySelectorAll('.region-pill').forEach(p => {
            p.className = 'region-pill min-h-[36px] px-3.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-bold uppercase cursor-pointer';
        });
        if (btn) {
            btn.className = 'region-pill min-h-[36px] px-3.5 py-1.5 rounded-lg bg-slate-950 text-amber-300 text-xs font-black uppercase cursor-pointer';
        }
        renderBrandAndModelGrid();
    }

    function resetCatalogFilter() {
        document.getElementById('vehicleSearchInput').value = '';
        setRegionFilter('ALL', document.querySelector('.region-pill'));
    }

    function matchRegionCode(code, filterRegion) {
        if (filterRegion === 'ALL') return true;
        if (filterRegion === 'JPN') return code === 'JPN';
        if (filterRegion === 'KOR_CHN') return code === 'KOR' || code === 'CHN';
        if (filterRegion === 'EUR_USA') return code === 'EUR' || code === 'USA';
        return true;
    }

    function renderBrandAndModelGrid() {
        const keyword   = document.getElementById('vehicleSearchInput').value.trim().toLowerCase();
        const brandGrid = document.getElementById('brandGridContainer');
        const modelGrid = document.getElementById('modelGridContainer');

        const filteredBrands = CATALOG_DATA.filter(b => {
            if (b.wheel !== currentWheelClass) return false;
            if (!matchRegionCode(b.code, currentRegion)) return false;
            if (keyword === '') return true;
            const matchBrand = b.brand.toLowerCase().includes(keyword) || b.origin.toLowerCase().includes(keyword);
            const matchModel = b.models.some(m => m.name.toLowerCase().includes(keyword));
            return matchBrand || matchModel;
        });

        document.getElementById('brandCountLabel').textContent = filteredBrands.length + ' Pabrikan';

        brandGrid.innerHTML = filteredBrands.map(b => {
            const isSelected = selectedBrandObj && selectedBrandObj.brand === b.brand;
            return `
                <button type="button"
                        onclick="selectBrand('${b.brand.replace(/'/g, "\\'")}')"
                        class="p-3 rounded-xl border ${isSelected ? 'border-slate-950 bg-slate-950 text-white shadow-md ring-2 ring-amber-400/40' : 'border-slate-200 bg-white hover:border-slate-950 text-slate-900'} text-left transition-all cursor-pointer">
                    <div class="flex items-center justify-between font-mono text-[11px] ${isSelected ? 'text-amber-300' : 'text-slate-500'}">
                        <span>${b.code}</span>
                        <span>${b.models.length} model</span>
                    </div>
                    <span class="block text-xs sm:text-sm font-black tracking-wide mt-1 truncate">${b.brand}</span>
                    <span class="block text-[11px] ${isSelected ? 'text-slate-300' : 'text-slate-500'} truncate mt-0.5">${b.origin}</span>
                </button>
            `;
        }).join('');

        let modelsToShow = [];
        if (selectedBrandObj) {
            modelsToShow = selectedBrandObj.models
                .filter(m => keyword === '' || m.name.toLowerCase().includes(keyword) || selectedBrandObj.brand.toLowerCase().includes(keyword))
                .map(m => ({ ...m, brand: selectedBrandObj.brand, origin: selectedBrandObj.origin }));
            document.getElementById('modelCountLabel').textContent = selectedBrandObj.brand + ' (' + modelsToShow.length + ' Model)';
        } else if (keyword !== '') {
            filteredBrands.forEach(b => {
                b.models.forEach(m => {
                    if (m.name.toLowerCase().includes(keyword) || b.brand.toLowerCase().includes(keyword)) {
                        modelsToShow.push({ ...m, brand: b.brand, origin: b.origin });
                    }
                });
            });
            document.getElementById('modelCountLabel').textContent = modelsToShow.length + ' Hasil Pencarian';
        } else {
            document.getElementById('modelCountLabel').textContent = 'Pilih Pabrikan di Atas';
            modelGrid.innerHTML = `
                <div class="col-span-full p-4 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs sm:text-sm text-slate-600">
                    Klik salah satu kotak merek/pabrikan di atas untuk menampilkan daftar model kendaraan.
                </div>
            `;
            return;
        }

        if (modelsToShow.length === 0) {
            modelGrid.innerHTML = `
                <div class="col-span-full p-4 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs sm:text-sm text-slate-600">
                    Model tidak ditemukan di daftar. Klik tombol input manual di bawah untuk mengetik unit Anda.
                </div>
            `;
            return;
        }

        modelGrid.innerHTML = modelsToShow.map(m => {
            const active    = selectedModelName === m.name;
            const safeBrand = m.brand.replace(/'/g, "\\'");
            const safeModel = m.name.replace(/'/g, "\\'");
            const safeBody  = m.body.replace(/'/g, "\\'");
            return `
                <button type="button"
                        onclick="selectModel('${safeBrand}', '${safeModel}', '${safeBody}')"
                        class="min-h-[52px] p-3.5 rounded-xl border ${active ? 'border-slate-950 bg-amber-50/70 text-slate-950 font-black shadow-xs ring-1 ring-amber-400' : 'border-slate-200 bg-white hover:border-slate-950 text-slate-800'} text-left flex items-center justify-between gap-2 transition-all cursor-pointer">
                    <div>
                        <span class="block text-xs sm:text-sm font-extrabold">${m.name}</span>
                        <span class="block text-[11px] text-slate-500 mt-0.5">${m.brand} • ${m.origin}</span>
                    </div>
                    <span class="px-2.5 py-0.5 rounded ${active ? 'bg-slate-950 text-amber-300' : 'bg-slate-900 text-white'} text-[11px] font-black shrink-0">${m.body}</span>
                </button>
            `;
        }).join('');
    }

    function selectBrand(brandName) {
        selectedBrandObj = CATALOG_DATA.find(b => b.brand === brandName && b.wheel === currentWheelClass) || null;
        document.getElementById('hiddenBrand').value            = brandName;
        document.getElementById('previewBrandText').textContent = brandName;
        renderBrandAndModelGrid();
        updateReadinessAndStepper();
    }

    function selectModel(brandName, modelName, bodyType) {
        selectedModelName = modelName;
        document.getElementById('hiddenBrand').value              = brandName;
        document.getElementById('hiddenVehicleName').value        = modelName;

        document.getElementById('previewBrandText').textContent   = brandName;
        document.getElementById('previewModelTitle').textContent  = modelName;
        document.getElementById('previewStatusText').textContent  = 'Terpilih ✓';
        document.getElementById('previewStatusText').className    = 'text-xs text-emerald-400 font-black';

        currentBodyType     = bodyType;
        const smart         = inferSmartSpecs(brandName, modelName, bodyType, currentWheelClass);
        currentFuelType     = smart.fuel;
        currentTransmission = smart.trans;

        const badge = document.getElementById('smartSpecBadge');
        if (badge) {
            badge.textContent = 'Terdeteksi: ' + smart.fuel + ' ✓';
            badge.className   = 'px-3 py-0.5 rounded-full bg-emerald-950 border border-emerald-500/40 text-xs font-black text-emerald-300 uppercase';
        }

        renderPowertrainControls(currentWheelClass);
        renderBrandAndModelGrid();
        updateReadinessAndStepper();
    }

    function syncManualInput() {
        const b = document.getElementById('manualBrandInput').value.trim().toUpperCase();
        const m = document.getElementById('manualModelInput').value.trim();

        if (b !== '') {
            document.getElementById('hiddenBrand').value            = b;
            document.getElementById('previewBrandText').textContent = b;
        }
        if (m !== '') {
            selectedModelName = m;
            document.getElementById('hiddenVehicleName').value       = m;
            document.getElementById('previewModelTitle').textContent = m;
            document.getElementById('previewStatusText').textContent = 'Input Manual ✓';
            document.getElementById('previewStatusText').className   = 'text-xs text-amber-300 font-black';

            const smart         = inferSmartSpecs(b, m, currentBodyType, currentWheelClass);
            currentFuelType     = smart.fuel;
            currentTransmission = smart.trans;
            renderPowertrainControls(currentWheelClass);
        }
        updateReadinessAndStepper();
    }

    function selectYear(yr, btn) {
        if (!yr) return;
        const numYear = parseInt(yr, 10);
        document.getElementById('hiddenYear').value            = yr;
        document.getElementById('previewYearText').textContent = yr;

        const genBadge = document.getElementById('yearGenerationBadge');
        if (genBadge && !isNaN(numYear)) {
            let label = '';
            if (numYear >= 2024) label = 'Unit Baru / Garansi Pabrik';
            else if (numYear >= 2019) label = 'Generasi Modern';
            else if (numYear >= 2010) label = 'Perawatan Berkala / Tune-Up';
            else label = 'Unit Klasik / Koleksi';

            genBadge.textContent = label;
            genBadge.classList.remove('hidden');
        }

        document.querySelectorAll('.year-pill').forEach(p => {
            p.className = 'year-pill min-h-[42px] py-2.5 px-2 rounded-xl border bg-white text-slate-800 border-slate-200 hover:border-slate-950 font-bold font-mono text-xs sm:text-sm text-center cursor-pointer transition-all';
        });
        if (btn) {
            btn.className = 'year-pill min-h-[42px] py-2.5 px-2 rounded-xl border bg-slate-950 text-amber-300 border-slate-950 font-black font-mono text-xs sm:text-sm text-center shadow-md cursor-pointer transition-all';
            document.getElementById('fullYearSelect').value = '';
        }
        updateReadinessAndStepper();
    }

    document.getElementById('unitConfiguratorForm').addEventListener('submit', function (e) {
        const plate = document.getElementById('plateInput').value.trim();
        const wheel = document.getElementById('hiddenWheelType').value.trim();
        const brand = document.getElementById('hiddenBrand').value.trim();
        const model = document.getElementById('hiddenVehicleName').value.trim();
        const year  = document.getElementById('hiddenYear').value.trim();

        let errMsg = '';
        if (!plate) errMsg = 'Nomor polisi kendaraan wajib diisi terlebih dahulu.';
        else if (!wheel) errMsg = 'Silakan pilih kategori Roda Empat (Mobil) atau Roda Dua (Motor).';
        else if (!brand || !model) errMsg = 'Silakan pilih Merek & Model kendaraan dari katalog (atau isi manual).';
        else if (!year) errMsg = 'Silakan pilih Tahun Perakitan kendaraan pada bagian 04.';

        if (errMsg !== '') {
            e.preventDefault();
            const alertBox = document.getElementById('clientValidationAlert');
            document.getElementById('clientValidationMessage').textContent = errMsg;
            alertBox.classList.remove('hidden');
            alertBox.classList.add('flex');
            alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        const notesEl   = document.getElementById('notesInput');
        const odoEl     = document.getElementById('odometerInput');
        const extraMeta = [];

        if (currentPaintFinish && currentPaintFinish !== 'Glossy / Metalik') {
            extraMeta.push('Cat: ' + currentPaintFinish);
        }
        if (odoEl && odoEl.value.trim() !== '') {
            extraMeta.push('Odo: ' + odoEl.value.trim() + ' KM');
        }

        if (extraMeta.length > 0 && notesEl) {
            const rawNote = notesEl.value.trim();
            if (!rawNote.startsWith('[')) {
                const prefix  = '[' + extraMeta.join(' • ') + ']';
                notesEl.value = rawNote !== '' ? (prefix + ' ' + rawNote) : prefix;
            }
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        renderPaintSwatches();

        const initialSwatchIdx = SWATCH_LIST.findIndex(s => s.name === @json($oldColor));
        if (initialSwatchIdx >= 0) {
            const btn = document.querySelector(`.color-pill[data-swatch-idx="${initialSwatchIdx}"]`);
            selectColorByIndex(initialSwatchIdx, btn);
        }

        const initialPlate = @json($oldPlate);
        if (initialPlate) {
            syncLivePlate(initialPlate);
        }

        const initialYear = @json($oldYear);
        if (initialYear) {
            const yrBtn = document.querySelector(`.year-pill[data-year="${initialYear}"]`);
            selectYear(initialYear, yrBtn);
        }

        const initialWheel = @json($oldWheel);
        const initialBrand = @json($oldBrand);

        if (initialWheel === 'Roda 4' || initialWheel === 'Roda 2') {
            if (initialBrand) {
                selectedBrandObj = CATALOG_DATA.find(b => b.brand === initialBrand && b.wheel === initialWheel) || null;
            }
            selectWheelClass(initialWheel, false);
        }

        updateReadinessAndStepper();
    });
</script>
