<script>
    let activeCategoryFilter = 'ALL';

    function resolveWilayahText(plateNumber) {
        if (!window.PlatNomorIndonesia) return '';
        const hasil = window.PlatNomorIndonesia.detect(plateNumber);
        if (!hasil.valid) return '';
        return `${hasil.labelLengkap} (${hasil.kodeDepan})`;
    }

    function syncEditPlateRegion(val) {
        const hint = document.getElementById('editPlateRegionHint');
        if (!hint) return;
        const wilayah = resolveWilayahText(val);
        hint.textContent = wilayah ? `WILAYAH: ${wilayah}` : '';
    }

    function filterFleet(category, btn) {
        activeCategoryFilter = category;
        document.querySelectorAll('.fleet-filter-btn').forEach(b => {
            b.className = 'fleet-filter-btn min-h-[40px] px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold uppercase cursor-pointer transition-all';
        });
        if (btn) {
            btn.className = 'fleet-filter-btn min-h-[40px] px-3.5 py-2 rounded-xl bg-slate-950 text-amber-300 font-black uppercase cursor-pointer transition-all';
        }
        applyFleetFilter();
    }

    function applyFleetFilter() {
        const query = (document.getElementById('fleetSearchInput')?.value || '').trim().toLowerCase();
        const cards = document.querySelectorAll('.fleet-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const roda       = card.dataset.roda || '';
            const isPrimary  = card.dataset.primary === '1';
            const searchPool = card.dataset.search || '';

            let matchCategory = true;
            if (activeCategoryFilter === '4') matchCategory = roda === '4';
            else if (activeCategoryFilter === '2') matchCategory = roda === '2';
            else if (activeCategoryFilter === 'PRIMARY') matchCategory = isPrimary;

            const matchSearch = query === '' || searchPool.includes(query);

            if (matchCategory && matchSearch) {
                card.classList.remove('hidden');
                visibleCount++;
            } else {
                card.classList.add('hidden');
            }
        });

        const emptyState = document.getElementById('emptyFilterState');
        if (emptyState) {
            if (cards.length > 0 && visibleCount === 0) emptyState.classList.remove('hidden');
            else emptyState.classList.add('hidden');
        }
    }

    function getVehicleFromTrigger(btn) {
        const card = btn.closest('.fleet-card');
        if (!card || !card.dataset.vehicle) return null;
        try {
            return JSON.parse(card.dataset.vehicle);
        } catch (e) {
            return null;
        }
    }

    function openModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function openDetailModal(btn) {
        const v = getVehicleFromTrigger(btn);
        if (!v) return;

        document.getElementById('detailBayBadge').textContent   = v.bay + ' // DETAIL SPESIFIKASI';
        document.getElementById('detailModelTitle').textContent = v.vehicle_name;
        document.getElementById('detailBrandSub').textContent   = v.brand + ' • Roda ' + v.jumlah_roda;
        document.getElementById('detailPlateText').textContent  = v.plate_number;

        const detailRegionBadge = document.getElementById('detailPlateRegionBadge');
        const wilayah = resolveWilayahText(v.plate_number);
        if (detailRegionBadge) {
            if (wilayah) {
                detailRegionBadge.textContent = wilayah;
                detailRegionBadge.classList.remove('hidden');
            } else {
                detailRegionBadge.classList.add('hidden');
            }
        }

        document.getElementById('detailRodaText').textContent       = 'Roda ' + v.jumlah_roda + (v.jumlah_roda === 4 ? ' (Mobil)' : ' (Motor)');
        document.getElementById('detailTipeText').textContent       = v.tipe_nama;
        document.getElementById('detailYear').textContent           = 'Tahun ' + v.year;
        document.getElementById('detailColor').textContent          = v.color;
        document.getElementById('detailColorDot').style.background  = v.paint_hex || '#F8FAFC';
        document.getElementById('detailKeteranganText').textContent = v.tipe_keterangan
            ? v.tipe_keterangan
            : (v.jumlah_roda === 4 ? 'Mendukung layanan Servis Berkala, Cuci Mobil, dan Paket Combo.' : 'Mendukung layanan Cuci Motor Express.');
        document.getElementById('detailBookingLink').href = '{{ $urlBooking }}?vehicle_id=' + v.id;

        openModal('detailVehicleModal');
    }

    function filterEditTipeOptions() {
        const roda   = document.getElementById('editRodaSelect').value;
        const select = document.getElementById('editTipeSelect');
        Array.from(select.options).forEach(opt => {
            if (!opt.value) {
                opt.hidden = false;
                return;
            }
            opt.hidden = opt.dataset.roda !== roda;
        });
    }

    function openEditModal(btn) {
        const v = getVehicleFromTrigger(btn);
        if (!v) return;

        document.getElementById('editVehicleForm').action = '{{ url('/customer/garasi') }}/' + v.id;
        document.getElementById('editPlateInput').value   = v.plate_number;
        syncEditPlateRegion(v.plate_number);
        document.getElementById('editRodaSelect').value = String(v.jumlah_roda);
        filterEditTipeOptions();
        document.getElementById('editTipeSelect').value        = v.tipe_kendaraan_id || '';
        document.getElementById('editBrandInput').value        = v.brand;
        document.getElementById('editModelInput').value        = v.vehicle_name;
        document.getElementById('editYearInput').value         = v.year === '-' ? '' : v.year;
        document.getElementById('editColorInput').value        = v.color;
        document.getElementById('editPrimaryCheckbox').checked = Boolean(v.is_primary);

        openModal('editVehicleModal');
    }

    function openDeleteModal(btn) {
        const v = getVehicleFromTrigger(btn);
        if (!v) return;

        document.getElementById('deleteVehicleForm').action = '{{ url('/customer/garasi') }}/' + v.id;
        document.getElementById('deletePlateText').textContent = v.plate_number;
        document.getElementById('deleteModelText').textContent = v.brand + ' ' + v.vehicle_name + ' (' + v.year + ')';

        openModal('deleteVehicleModal');
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.plate-region-badge').forEach(badge => {
            const plate   = badge.getAttribute('data-plate') || '';
            const wilayah = resolveWilayahText(plate);
            if (wilayah) {
                badge.textContent = wilayah;
                badge.classList.remove('hidden');
                badge.classList.add('inline-block');

                const card = badge.closest('.fleet-card');
                if (card) {
                    card.dataset.search = (card.dataset.search || '') + ' ' + wilayah.toLowerCase();
                }
            }
        });
    });

    ['detailVehicleModal', 'editVehicleModal', 'deleteVehicleModal'].forEach(modalId => {
        const el = document.getElementById(modalId);
        if (el) {
            el.addEventListener('click', function (e) {
                if (e.target === el) closeModal(modalId);
            });
        }
    });
</script>
