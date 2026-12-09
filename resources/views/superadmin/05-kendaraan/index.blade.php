@extends('layouts.superadmin')

@section('title', '05. Data Kendaraan')

@section('content')
    @include('superadmin.05-kendaraan.partials.validation-alerts')
    @include('superadmin.05-kendaraan.partials.header-kpi')
    @include('superadmin.05-kendaraan.partials.garage-showroom-3d')
    @include('superadmin.05-kendaraan.partials.tipe-kendaraan-manager')
    @include('superadmin.05-kendaraan.partials.vehicle-table')

    @include('superadmin.05-kendaraan.partials.vehicle-form-drawer')
    @include('superadmin.05-kendaraan.partials.service-history-modal')
    @include('superadmin.05-kendaraan.partials.ai-spec-modal')
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/loaders/GLTFLoader.js"></script>
<script src="{{ asset('js/plat-nomor-indonesia.js') }}"></script>
<script src="{{ asset('js/vehicle-catalog.js') }}"></script>
<script src="{{ asset('js/garage-showroom-3d.js') }}"></script>
<script>
    const SHOWROOM_FLEET_DATA = @json($showroomFleet);
    let isManualCatalogMode = false;

    function switchFleetViewMode(mode) {
        const tableSec = document.getElementById('fleetTableSection');
        const showroomSec = document.getElementById('garageShowroom3dSection');
        const btnTable = document.getElementById('btnModeTable');
        const btnShowroom = document.getElementById('btnModeShowroom');

        if (mode === 'showroom') {
            tableSec?.classList.add('hidden');
            showroomSec?.classList.remove('hidden');
            if (btnShowroom) btnShowroom.className = 'px-4 py-2 rounded-xl bg-amber-400 text-slate-950 font-extrabold text-xs transition cursor-pointer flex items-center gap-1.5';
            if (btnTable) btnTable.className = 'px-4 py-2 rounded-xl text-slate-300 hover:text-white font-extrabold text-xs transition cursor-pointer';

            const firstUnit = SHOWROOM_FLEET_DATA[0] || {
                plate_number: 'ABG-DEMO',
                title: 'TOYOTA Kijang Innova Reborn 2.4 V',
                brand: 'TOYOTA',
                model: 'Kijang Innova Reborn',
                roda: 4,
                body_type: 'MPV',
                color: 'Hitam Metalik (Attitude Black)',
                fuel_type: 'Diesel / Solar',
                transmission: 'Automatic (AT)',
                notes: 'Chassis: GUN142 | Engine: 2GD-FTV 2.4L VNT',
            };
            window.ABGShowroom3D?.init(firstUnit);
        } else {
            showroomSec?.classList.add('hidden');
            tableSec?.classList.remove('hidden');
            if (btnTable) btnTable.className = 'px-4 py-2 rounded-xl bg-amber-400 text-slate-950 font-extrabold text-xs transition cursor-pointer';
            if (btnShowroom) btnShowroom.className = 'px-4 py-2 rounded-xl text-slate-300 hover:text-white font-extrabold text-xs transition cursor-pointer flex items-center gap-1.5';
        }
    }

    function inspectVehicleIn3D(unitData) {
        switchFleetViewMode('showroom');
        window.ABGShowroom3D?.init(unitData);
        window.ABGShowroom3D?.loadVehicle(unitData);
        document.getElementById('garageShowroom3dSection')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function selectShowroomUnit(unitData, btnEl) {
        document.querySelectorAll('.sr-deck-card').forEach(el => {
            el.className = 'sr-deck-card shrink-0 text-left px-3.5 py-2.5 rounded-2xl border transition cursor-pointer bg-white/5 border-white/10 text-slate-300 hover:bg-white/10';
        });
        if (btnEl) {
            btnEl.className = 'sr-deck-card shrink-0 text-left px-3.5 py-2.5 rounded-2xl border transition cursor-pointer bg-amber-400/20 border-amber-400 text-white';
        }
        window.ABGShowroom3D?.loadVehicle(unitData);
    }

    // ================= AI AUTOMOTIVE SPEC DECODER =================
    function openAiSpecModal() {
        document.getElementById('aiSpecModal')?.classList.remove('hidden');
        setTimeout(() => document.getElementById('aiSpecQueryInput')?.focus(), 80);
    }

    function closeAiSpecModal() {
        document.getElementById('aiSpecModal')?.classList.add('hidden');
    }

    function quickAiQuery(term) {
        const input = document.getElementById('aiSpecQueryInput');
        if (input) input.value = term;
        runAiSpecDecode();
    }

    async function runAiSpecDecode() {
        const input = document.getElementById('aiSpecQueryInput');
        const body = document.getElementById('aiSpecResultsBody');
        const query = (input?.value || '').trim();
        if (!query || !body) return;

        body.innerHTML = '<div class="py-10 text-center text-cyan-800 font-extrabold animate-pulse">🤖 AI sedang memindai database generasi, kode sasis, kode mesin & standar oli bengkel...</div>';

        try {
            const res = await fetch(`{{ route('superadmin.kendaraan.ai_decode') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
                },
                body: JSON.stringify({ query }),
            });
            const data = await res.json();

            if (!data.variants || data.variants.length === 0) {
                body.innerHTML = '<div class="p-5 rounded-2xl bg-slate-100 text-center text-slate-600 font-bold">Tidak ada data ditemukan.</div>';
                return;
            }

            const headerHtml = `
                <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2 rounded-xl bg-slate-900 text-cyan-300 font-mono text-[10px]">
                    <span>SOURCE: ${data.source}</span>
                    <span>${data.summary}</span>
                </div>
            `;

            const cardsHtml = data.variants.map(v => `
                <div class="p-4 rounded-2xl bg-white border-2 border-slate-200 hover:border-cyan-400 transition shadow-2xs space-y-2.5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded bg-slate-950 text-amber-300 font-mono text-[10px] font-black">${v.brand}</span>
                                <span class="px-2 py-0.5 rounded bg-cyan-100 text-cyan-900 font-mono text-[10px] font-extrabold">Chassis: ${v.chassis_code}</span>
                                <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-900 font-mono text-[10px] font-extrabold">${v.years}</span>
                                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-900 font-mono text-[10px] font-extrabold">R${v.roda} • ${v.body_type}</span>
                            </div>
                            <h4 class="font-hud text-base font-bold text-slate-900 mt-1">${v.model}</h4>
                            <div class="text-[11px] text-slate-500 font-semibold">${v.generation}</div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick='previewAiVariantIn3D(${JSON.stringify(v)})'
                                    class="px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-cyan-300 font-extrabold text-[11px] cursor-pointer">
                                🎮 Lihat 3D & Mesin
                            </button>
                            <button type="button" onclick='applyAiVariantToForm(${JSON.stringify(v)})'
                                    class="px-3 py-2 rounded-xl bg-gradient-to-r from-amber-400 to-yellow-500 text-slate-950 font-black text-[11px] cursor-pointer">
                                + Pakai ke Form Unit
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 border-t border-slate-100 text-[11px]">
                        <div>
                            <span class="text-[9.5px] font-mono text-slate-400 block">KODE MESIN</span>
                            <b class="text-slate-900">${v.engine_code}</b>
                        </div>
                        <div>
                            <span class="text-[9.5px] font-mono text-slate-400 block">TENAGA / TORSI</span>
                            <b class="text-slate-800">${v.displacement}</b>
                        </div>
                        <div>
                            <span class="text-[9.5px] font-mono text-slate-400 block">TRANSMISI & PENGGERAK</span>
                            <b class="text-slate-800">${v.transmission} • ${v.drivetrain}</b>
                        </div>
                        <div>
                            <span class="text-[9.5px] font-mono text-slate-400 block">BAHAN BAKAR</span>
                            <b class="text-emerald-700">${v.fuel_type}</b>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1 text-[11px]">
                        <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-950">
                            <span class="text-[9.5px] font-mono font-extrabold text-amber-800 block">🛢️ STANDAR OLI & INTERVAL SERVIS</span>
                            <b>${v.oil_spec || '-'}</b>
                            <div class="text-[10.5px] text-amber-900 mt-0.5">${v.service_interval || ''}</div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-rose-50/70 border border-rose-200 text-rose-950">
                            <span class="text-[9.5px] font-mono font-extrabold text-rose-800 block">🔧 DIAGNOSTIK & TITIK PERHATIAN MEKANIK</span>
                            <span>${v.common_issues || v.notes}</span>
                        </div>
                    </div>
                </div>
            `).join('');

            body.innerHTML = headerHtml + cardsHtml;
        } catch (err) {
            body.innerHTML = '<div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 font-bold">Gagal terhubung ke layanan AI Spec Decoder.</div>';
        }
    }

    function previewAiVariantIn3D(v) {
        closeAiSpecModal();
        inspectVehicleIn3D({
            plate_number: v.chassis_code || 'AI-PREVIEW',
            title: `${v.brand} ${v.model}`,
            brand: v.brand,
            model: v.model,
            roda: v.roda || 4,
            body_type: v.body_type || 'SUV',
            chassis_code: v.chassis_code || 'OEM',
            engine_code: v.engine_code || 'OEM Engine',
            engine_layout: v.engine_layout || 'INLINE_4_NA',
            oil_spec: v.oil_spec || '5W-30 API SP',
            color: 'Silver Metalik',
            fuel_type: v.fuel_type,
            transmission: v.transmission,
            owner_name: 'Global AI Spec Catalog',
            owner_code: v.years,
            notes: `Engine: ${v.engine_code} | ${v.notes}`,
            spk_count: 0,
        });
    }

    function applyAiVariantToForm(v) {
        closeAiSpecModal();
        const drawer = document.getElementById('vehicleFormDrawer');
        if (drawer?.classList.contains('hidden')) {
            openVehicleDrawer();
        }

        const roda = Number(v.roda || 4);
        document.getElementById('vehRoda').value = String(roda);
        populateCatalogBrands(roda);
        setCatalogMode(true);

        document.getElementById('vehBrand').value = (v.brand || '').toUpperCase();
        document.getElementById('vehName').value = v.model || '';
        document.getElementById('vehVehicleType').value = v.body_type || '';
        document.getElementById('vehBodyDetectedHint').textContent = `AI Body: ${v.body_type} (${v.chassis_code})`;

        if (v.mapped_tipe_id) {
            document.getElementById('vehTipeId').value = String(v.mapped_tipe_id);
        }

        const fuelSel = document.getElementById('vehFuelType');
        if (fuelSel && v.fuel_type) {
            Array.from(fuelSel.options).forEach(opt => {
                if (opt.value && v.fuel_type.toLowerCase().includes(opt.value.toLowerCase().split(' ')[0])) {
                    fuelSel.value = opt.value;
                }
            });
        }

        const transSel = document.getElementById('vehTransmission');
        if (transSel && v.transmission) {
            const tLow = v.transmission.toLowerCase();
            if (tLow.includes('cvt')) transSel.value = 'CVT';
            else if (tLow.includes('manual') || tLow.includes('mt')) transSel.value = 'Manual (MT)';
            else if (tLow.includes('automatic') || tLow.includes('at')) transSel.value = 'Automatic (AT)';
        }

        const yearMatch = String(v.years || '').match(/(20\d{2}|19\d{2})/);
        if (yearMatch && !document.getElementById('vehYear').value) {
            document.getElementById('vehYear').value = yearMatch[1];
        }

        document.getElementById('vehNotes').value = `[Chassis: ${v.chassis_code} | Engine: ${v.engine_code} | ${v.drivetrain}] ${v.notes || ''}`.trim();
    }

    // ================= EXISTING DRAWER & CATALOG LOGIC =================
    function toggleTipeManager() {
        document.getElementById('tipeKendaraanPanel')?.classList.toggle('hidden');
    }

    function setCatalogMode(manual) {
        isManualCatalogMode = Boolean(manual);
        const selectBox = document.getElementById('catalogSelectMode');
        const manualBox = document.getElementById('catalogManualMode');
        const btn = document.getElementById('toggleManualCatalogBtn');

        if (isManualCatalogMode) {
            selectBox?.classList.add('hidden');
            manualBox?.classList.remove('hidden');
            manualBox?.classList.add('grid');
            if (btn) btn.textContent = 'Kembali ke Pilihan Katalog';
        } else {
            selectBox?.classList.remove('hidden');
            manualBox?.classList.add('hidden');
            manualBox?.classList.remove('grid');
            if (btn) btn.textContent = 'Input Merek/Model Manual';
        }
    }

    function toggleVehicleCatalogMode() {
        setCatalogMode(!isManualCatalogMode);
    }

    function populateCatalogBrands(roda, preselectBrand = '', preselectModel = '') {
        const brandSelect = document.getElementById('vehBrandSelect');
        const modelSelect = document.getElementById('vehModelSelect');
        if (!brandSelect || !modelSelect) return;

        const catalog = Array.isArray(window.VEHICLE_CATALOG) ? window.VEHICLE_CATALOG : [];
        const filtered = catalog.filter(item => Number(item.roda) === Number(roda));

        brandSelect.innerHTML = '<option value="">-- Pilih Pabrikan --</option>';
        filtered.forEach(item => {
            const opt = document.createElement('option');
            opt.value = item.brand;
            opt.textContent = `${item.brand} (${item.origin})`;
            brandSelect.appendChild(opt);
        });

        modelSelect.innerHTML = '<option value="">-- Pilih Model --</option>';

        if (preselectBrand) {
            const matchedBrand = filtered.find(i => i.brand.toLowerCase() === preselectBrand.toLowerCase());
            if (matchedBrand) {
                brandSelect.value = matchedBrand.brand;
                onCatalogBrandChange(preselectModel);
                return true;
            }
            return false;
        }
        return true;
    }

    function onCatalogBrandChange(preselectModel = '') {
        const roda = Number(document.getElementById('vehRoda')?.value || 4);
        const brandVal = document.getElementById('vehBrandSelect')?.value || '';
        const modelSelect = document.getElementById('vehModelSelect');
        const brandInput = document.getElementById('vehBrand');
        const nameInput = document.getElementById('vehName');

        if (brandInput) brandInput.value = brandVal.toUpperCase();
        if (!modelSelect) return;

        modelSelect.innerHTML = '<option value="">-- Pilih Model --</option>';
        if (!brandVal) {
            if (nameInput) nameInput.value = '';
            return;
        }

        const catalog = Array.isArray(window.VEHICLE_CATALOG) ? window.VEHICLE_CATALOG : [];
        const entry = catalog.find(i => Number(i.roda) === roda && i.brand === brandVal);
        if (!entry || !Array.isArray(entry.models)) return;

        entry.models.forEach(m => {
            const opt = document.createElement('option');
            opt.value = m.name;
            opt.dataset.body = m.body || '';
            opt.textContent = `${m.name} [${m.body}]`;
            modelSelect.appendChild(opt);
        });

        if (preselectModel) {
            const matchedModel = entry.models.find(m => m.name.toLowerCase() === preselectModel.toLowerCase());
            if (matchedModel) {
                modelSelect.value = matchedModel.name;
                onCatalogModelChange();
                return true;
            }
            return false;
        }
        return true;
    }

    function onCatalogModelChange() {
        const modelSelect = document.getElementById('vehModelSelect');
        const nameInput = document.getElementById('vehName');
        const typeHidden = document.getElementById('vehVehicleType');
        const bodyHint = document.getElementById('vehBodyDetectedHint');
        const tipeSelect = document.getElementById('vehTipeId');
        const roda = Number(document.getElementById('vehRoda')?.value || 4);

        if (!modelSelect) return;
        const selectedOpt = modelSelect.options[modelSelect.selectedIndex];
        const modelName = modelSelect.value || '';
        const bodyType = selectedOpt?.dataset?.body || '';

        if (nameInput) nameInput.value = modelName;
        if (typeHidden) typeHidden.value = bodyType;
        if (bodyHint) bodyHint.textContent = bodyType ? `Body: ${bodyType}` : '';

        if (tipeSelect && bodyType) {
            const bodyLower = bodyType.toLowerCase();
            let matchedTipeId = '';
            Array.from(tipeSelect.options).forEach(opt => {
                if (!opt.value) return;
                const optRoda = Number(opt.dataset.roda || 4);
                const optNama = (opt.dataset.nama || '').toLowerCase();
                if (optRoda === roda && (bodyLower.includes(optNama) || optNama.includes(bodyLower))) {
                    matchedTipeId = opt.value;
                }
            });
            if (matchedTipeId) tipeSelect.value = matchedTipeId;
        }
    }

    function onWheelCountChange() {
        const roda = Number(document.getElementById('vehRoda')?.value || 4);
        populateCatalogBrands(roda);
        document.getElementById('vehBrand').value = '';
        document.getElementById('vehName').value = '';
        document.getElementById('vehVehicleType').value = '';
        document.getElementById('vehBodyDetectedHint').textContent = '';
    }

    function resolvePaintSwatch(colorName) {
        const swatches = Array.isArray(window.PAINT_SWATCHES) ? window.PAINT_SWATCHES : [];
        const q = String(colorName || '').trim().toLowerCase();
        if (!q) return null;
        const exact = swatches.find(s => s.name.toLowerCase() === q);
        if (exact) return exact;
        const keywords = ['putih', 'hitam', 'silver', 'abu', 'merah', 'biru', 'hijau', 'kuning', 'emas', 'gold', 'oranye', 'cokelat', 'ungu', 'cream', 'pink'];
        const hit = keywords.find(k => q.includes(k));
        return hit ? (swatches.find(s => s.name.toLowerCase().includes(hit)) || null) : null;
    }

    function renderPaintSwatches() {
        const swatches = Array.isArray(window.PAINT_SWATCHES) ? window.PAINT_SWATCHES : [];
        const grid = document.getElementById('vehPaintSwatchGrid');
        if (grid) {
            grid.innerHTML = swatches.map(swatch => `
                <button type="button" title="${swatch.name}"
                        onclick='selectPaintSwatch(${JSON.stringify(swatch.name)}, ${JSON.stringify(swatch.hex)}, ${JSON.stringify(swatch.border)})'
                        class="w-6 h-6 rounded-lg border-2 hover:scale-110 transition cursor-pointer shadow-2xs"
                        style="background: ${swatch.hex}; border-color: ${swatch.border};">
                </button>
            `).join('');
        }

        const srPalette = document.getElementById('srPaintPalette');
        if (srPalette) {
            srPalette.innerHTML = swatches.slice(0, 18).map(swatch => `
                <button type="button" title="Cat 3D: ${swatch.name}"
                        onclick='window.ABGShowroom3D?.applyPaintColor(${JSON.stringify(swatch.name)})'
                        class="w-5 h-5 rounded-md border border-white/40 hover:scale-125 transition cursor-pointer"
                        style="background: ${swatch.hex};">
                </button>
            `).join('');
        }
    }

    function selectPaintSwatch(name, hex, border) {
        const input = document.getElementById('vehColor');
        const dot = document.getElementById('vehColorPreviewDot');
        if (input) input.value = name;
        if (dot) {
            dot.style.background = hex;
            dot.style.borderColor = border || '#64748B';
        }
    }

    function syncColorDotFromInput(val) {
        const dot = document.getElementById('vehColorPreviewDot');
        if (!dot) return;
        const found = resolvePaintSwatch(val);
        if (found) {
            dot.style.background = found.hex;
            dot.style.borderColor = found.border;
        }
    }

    function openVehicleDrawer(veh = null) {
        const form = document.getElementById('vehicleForm');
        const methodSpoof = document.getElementById('vehicleMethodSpoof');
        const plateInput = document.getElementById('vehPlate');
        if (!form) return;

        if (veh) {
            form.action = `{{ url('/superadmin/kendaraan') }}/${veh.id}`;
            methodSpoof.disabled = false;
            methodSpoof.value = 'PUT';
            document.getElementById('vehicleDrawerTag').textContent = `EDIT FLEET • ${veh.plate_number}`;
            document.getElementById('vehicleDrawerTitle').textContent = 'Perbarui Spesifikasi Unit';
            document.getElementById('vehUserId').value = veh.user_id || '';
            plateInput.value = veh.plate_number || '';
            document.getElementById('vehRoda').value = String(veh.jumlah_roda || 4);
            document.getElementById('vehTipeId').value = veh.tipe_kendaraan_id || '';
            document.getElementById('vehVehicleType').value = veh.vehicle_type || '';
            document.getElementById('vehYear').value = veh.year || '';
            document.getElementById('vehFuelType').value = veh.fuel_type || '';
            document.getElementById('vehColor').value = veh.color || '';
            syncColorDotFromInput(veh.color || '');
            document.getElementById('vehTransmission').value = veh.transmission || '';
            document.getElementById('vehNotes').value = veh.notes || '';
            document.getElementById('vehPrimary').checked = Boolean(veh.is_primary);

            const brandMatched = populateCatalogBrands(veh.jumlah_roda || 4, veh.brand || '', veh.vehicle_name || '');
            const modelMatched = brandMatched && document.getElementById('vehModelSelect')?.value !== '';
            document.getElementById('vehBrand').value = (veh.brand || '').toUpperCase();
            document.getElementById('vehName').value = veh.vehicle_name || '';
            setCatalogMode(!modelMatched);
        } else {
            form.reset();
            form.action = `{{ route('superadmin.kendaraan.store') }}`;
            methodSpoof.disabled = true;
            document.getElementById('vehicleDrawerTag').textContent = 'NEW FLEET REGISTRATION';
            document.getElementById('vehicleDrawerTitle').textContent = 'Registrasi Unit Kendaraan';
            document.getElementById('vehRoda').value = '4';
            document.getElementById('vehVehicleType').value = '';
            document.getElementById('vehBodyDetectedHint').textContent = '';
            populateCatalogBrands(4);
            setCatalogMode(false);
            selectPaintSwatch('Putih Solid (Super White)', '#F8FAFC', '#CBD5E1');
        }

        plateInput?.dispatchEvent(new Event('input'));
        document.getElementById('vehicleFormDrawer')?.classList.remove('hidden');
    }

    function closeVehicleDrawer() {
        document.getElementById('vehicleFormDrawer')?.classList.add('hidden');
    }

    async function openVehicleHistoryModal(id) {
        const modal = document.getElementById('vehicleHistoryModal');
        const body = document.getElementById('vhBody');
        modal?.classList.remove('hidden');
        body.innerHTML = '<div class="text-center py-8 text-slate-500 font-bold">Mengambil data riwayat servis...</div>';

        try {
            const res = await fetch(`{{ url('/superadmin/kendaraan') }}/${id}/history`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            const tnkbInfo = window.PlatNomorIndonesia ? window.PlatNomorIndonesia.detect(data.vehicle.plate_number) : null;
            const regionText = (tnkbInfo && tnkbInfo.valid) ? ` • ${tnkbInfo.labelLengkap}` : '';

            document.getElementById('vhPlateBadge').textContent = `${data.vehicle.plate_number} • ${data.vehicle.roda}`;
            document.getElementById('vhTitle').textContent = data.vehicle.title;
            document.getElementById('vhSubtitle').textContent = `Pemilik: ${data.vehicle.owner} | ${data.vehicle.tipe} | ${data.vehicle.year_color}${regionText}`;

            if (!data.bookings || data.bookings.length === 0) {
                body.innerHTML = '<div class="p-6 rounded-xl bg-slate-50 border border-slate-200 text-center text-slate-500 font-bold">Unit ini belum memiliki riwayat booking atau servis di bengkel.</div>';
                return;
            }

            body.innerHTML = data.bookings.map(b => `
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono font-black text-blue-700">${b.kode}</span>
                            <span class="px-2 py-0.5 rounded bg-slate-900 text-amber-300 font-mono text-[10px] font-bold">${b.status}</span>
                        </div>
                        <div class="text-[11px] text-slate-600 mt-1">Jadwal: <b>${b.tanggal}</b> (${b.jam}) • Keluhan: ${b.keluhan}</div>
                    </div>
                    <div class="text-left sm:text-right shrink-0">
                        <div class="font-mono font-extrabold text-slate-900">${b.nominal_fmt}</div>
                        <div class="text-[10px] font-mono text-emerald-700 font-bold">${b.pay_status} (${b.invoice})</div>
                    </div>
                </div>
            `).join('');
        } catch (err) {
            body.innerHTML = '<div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 font-bold">Gagal memuat riwayat kendaraan.</div>';
        }
    }

    function closeVehicleHistoryModal() {
        document.getElementById('vehicleHistoryModal')?.classList.add('hidden');
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (window.PlatNomorIndonesia) {
            window.PlatNomorIndonesia.bindInput('#vehPlate', '#vehPlateRegionLive', {
                fallbackText: 'Ketik plat nomor untuk deteksi wilayah otomatis'
            });

            document.querySelectorAll('[data-tnkb-plate]').forEach(el => {
                const info = window.PlatNomorIndonesia.detect(el.getAttribute('data-tnkb-plate'));
                el.textContent = info.valid ? info.labelLengkap : 'TNKB Nasional';
            });
        }

        renderPaintSwatches();
        document.querySelectorAll('[data-paint-name]').forEach(dot => {
            const found = resolvePaintSwatch(dot.getAttribute('data-paint-name'));
            if (found) {
                dot.style.background = found.hex;
                dot.style.borderColor = found.border;
            }
        });

        populateCatalogBrands(4);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeVehicleDrawer();
            closeVehicleHistoryModal();
            closeAiSpecModal();
        }
    });
</script>
@endpush
