@php
    $pitCount    = min(4, $unitDiPit->count());
    $washCount   = min(4, $unitDiWash->count());
    $pitPercent  = round(($pitCount / 4) * 100);
    $washPercent = round(($washCount / 4) * 100);
    $circ        = 150.8;
@endphp

<div class="grid grid-cols-1 xl:grid-cols-2 gap-5 mb-6">
    {{-- =================================================================== --}}
    {{-- PANEL KIRI: 4 PIT HOIST MEKANIKAL (ROYAL SAPPHIRE BLUE + GOLD RING) --}}
    {{-- =================================================================== --}}
    <div class="lux-card rounded-2xl bg-white border border-blue-200/90 shadow-sm overflow-hidden flex flex-col justify-between">
        <div>
            <div class="px-5 py-4 bg-gradient-to-r from-blue-600 via-blue-600 to-indigo-700 text-white flex items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-mono font-extrabold uppercase tracking-widest text-amber-300">BAY TELEMETRY // 01</span>
                        @if(($summary['pit_overflow'] ?? 0) > 0)
                            <span class="px-2 py-0.5 rounded bg-amber-400 text-slate-950 font-mono text-[9px] font-black">
                                +{{ $summary['pit_overflow'] }} Antre Pit
                            </span>
                        @endif
                    </div>
                    <h2 class="font-hud text-lg font-bold tracking-wide text-white">Radar Pit Hoist Mekanikal</h2>
                    <p class="text-[11px] text-blue-100">Kapasitas Tetap 4 Pit • Servis Berkala, Perbaikan & Kombo</p>
                </div>

                <div class="relative w-14 h-14 flex items-center justify-center shrink-0">
                    <svg class="w-14 h-14 -rotate-90" viewBox="0 0 56 56">
                        <circle cx="28" cy="28" r="24" fill="none" stroke="rgba(255,255,255,0.25)" stroke-width="5"/>
                        <circle id="monPitRing" cx="28" cy="28" r="24" fill="none" stroke="#FBBF24" stroke-width="5"
                                stroke-linecap="round"
                                stroke-dasharray="{{ $circ }}"
                                stroke-dashoffset="{{ $circ - ($pitPercent / 100) * $circ }}"
                                class="transition-all duration-500"/>
                    </svg>
                    <span id="monPitBadge" class="absolute font-mono text-[11px] font-black text-white">
                        {{ $pitCount }}/4
                    </span>
                </div>
            </div>

            <div id="monPitGrid" class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-3.5 bg-white">
                @for ($p = 0; $p < 4; $p++)
                    @php
                        $item = $unitDiPit->get($p);
                        $spkCode = $item ? ($item->booking_code ?? ('SPK-' . str_pad((string) $item->id, 4, '0', STR_PAD_LEFT))) : null;
                        $isHold = $item && in_array(strtolower((string) $item->status), ['waiting_approval', 'hold', 'konfirmasi'], true);
                    @endphp

                    @if ($item)
                        <div class="p-3.5 rounded-xl bg-gradient-to-br from-blue-600 via-blue-600 to-indigo-700 text-white border border-blue-500 border-t-4 border-t-amber-400 shadow-md shadow-blue-600/20 flex flex-col justify-between gap-2.5">
                            <div>
                                <div class="flex items-center justify-between text-[10px] font-mono font-extrabold">
                                    <span class="text-amber-300">PIT 0{{ $p + 1 }} • {{ $spkCode }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] {{ $isHold ? 'bg-rose-500 text-white font-black' : 'bg-amber-400 text-slate-950 font-black' }}">
                                        {{ $isHold ? 'HOLD PART' : 'AKTIF' }}
                                    </span>
                                </div>
                                <div class="font-mono text-base font-extrabold text-white truncate mt-1.5">
                                    {{ $item->vehicle->plate_number ?? '-' }}
                                </div>
                                <div class="text-[11px] text-blue-100 truncate">
                                    {{ $item->vehicle->vehicle_name ?? '-' }}
                                </div>
                                <div class="flex items-center justify-between text-[10px] font-mono text-blue-200 mt-1.5 pt-1.5 border-t border-blue-500/50">
                                    <span class="truncate">{{ $item->user->name ?? 'Pelanggan' }}</span>
                                    <span class="shrink-0 ml-1">{{ $item->updated_at ? $item->updated_at->diffForHumans(['parts' => 2, 'short' => true]) : '-' }}</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-1.5">
                                <a href="{{ route('superadmin.monitoring.booking.spk_print', $item->id) }}?preview=1" target="_blank"
                                   class="py-1.5 rounded-lg bg-white/15 hover:bg-white text-white hover:text-blue-900 text-center font-mono text-[9px] font-black transition">
                                    SPK ↗
                                </a>
                                <button type="button"
                                        onclick="quickUpdateBookingStatus('{{ route('superadmin.monitoring.booking.status', $item->id) }}', 'waiting_approval', 'Unit di PIT 0{{ $p + 1 }} ditahan sementara untuk konfirmasi sparepart.')"
                                        class="py-1.5 rounded-lg bg-rose-500/80 hover:bg-rose-500 text-white font-mono text-[9px] font-black transition cursor-pointer">
                                    Hold Part
                                </button>
                                <button type="button"
                                        onclick="quickUpdateBookingStatus('{{ route('superadmin.monitoring.booking.status', $item->id) }}', 'ready', 'Pengerjaan di PIT 0{{ $p + 1 }} selesai, unit siap bayar di kasir.')"
                                        class="py-1.5 rounded-lg bg-amber-400 hover:bg-amber-300 text-slate-950 font-mono text-[9px] font-black transition cursor-pointer">
                                    Selesai ✓
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="p-3.5 rounded-xl bg-blue-50/55 border border-blue-200/90 border-t-4 border-t-blue-500 flex flex-col justify-between gap-2.5">
                            <div>
                                <div class="flex items-center justify-between text-[10px] font-mono font-extrabold">
                                    <span class="text-blue-700">PIT 0{{ $p + 1 }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] bg-blue-100 text-blue-800">KOSONG</span>
                                </div>
                                <div class="font-mono text-sm font-extrabold text-slate-900 truncate mt-1.5">STANDBY BAY</div>
                                <div class="text-[11px] text-slate-500 truncate">Siap menerima unit servis / kombo</div>
                            </div>

                            <button type="button"
                                    onclick="openBayDispatchModal('PIT 0{{ $p + 1 }}', 'PIT')"
                                    class="w-full py-1.5 rounded-lg bg-white hover:bg-blue-600 text-blue-700 hover:text-white border border-blue-200 hover:border-blue-600 font-mono text-[10px] font-extrabold transition cursor-pointer">
                                + Masukkan Unit
                            </button>
                        </div>
                    @endif
                @endfor
            </div>
        </div>
    </div>

    {{-- =================================================================== --}}
    {{-- PANEL KANAN: 4 BAY CUCI KENDARAAN (AQUA EMERALD TEAL + WHITE RING)  --}}
    {{-- =================================================================== --}}
    <div class="lux-card rounded-2xl bg-white border border-teal-200/90 shadow-sm overflow-hidden flex flex-col justify-between">
        <div>
            <div class="px-5 py-4 bg-gradient-to-r from-cyan-600 via-teal-600 to-emerald-600 text-white flex items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-[10px] font-mono font-extrabold uppercase tracking-widest text-cyan-100">BAY TELEMETRY // 02</span>
                        @if(($summary['wash_overflow'] ?? 0) > 0)
                            <span class="px-2 py-0.5 rounded bg-white text-teal-900 font-mono text-[9px] font-black">
                                +{{ $summary['wash_overflow'] }} Antre Cuci
                            </span>
                        @endif
                    </div>
                    <h2 class="font-hud text-lg font-bold tracking-wide text-white">Radar Bay Cuci Kendaraan</h2>
                    <p class="text-[11px] text-cyan-50">Jalur Cepat 4 Wash Bay • Mobil (R4) & Motor (R2)</p>
                </div>

                <div class="relative w-14 h-14 flex items-center justify-center shrink-0">
                    <svg class="w-14 h-14 -rotate-90" viewBox="0 0 56 56">
                        <circle cx="28" cy="28" r="24" fill="none" stroke="rgba(255,255,255,0.25)" stroke-width="5"/>
                        <circle id="monWashRing" cx="28" cy="28" r="24" fill="none" stroke="#FFFFFF" stroke-width="5"
                                stroke-linecap="round"
                                stroke-dasharray="{{ $circ }}"
                                stroke-dashoffset="{{ $circ - ($washPercent / 100) * $circ }}"
                                class="transition-all duration-500"/>
                    </svg>
                    <span id="monWashBadge" class="absolute font-mono text-[11px] font-black text-white">
                        {{ $washCount }}/4
                    </span>
                </div>
            </div>

            <div id="monWashGrid" class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-3.5 bg-white">
                @for ($w = 0; $w < 4; $w++)
                    @php
                        $washItem = $unitDiWash->get($w);
                        $washSpk  = $washItem ? ($washItem->booking_code ?? ('SPK-' . str_pad((string) $washItem->id, 4, '0', STR_PAD_LEFT))) : null;
                    @endphp

                    @if ($washItem)
                        <div class="p-3.5 rounded-xl bg-gradient-to-br from-teal-600 via-teal-600 to-emerald-700 text-white border border-teal-500 border-t-4 border-t-white shadow-md shadow-teal-600/20 flex flex-col justify-between gap-2.5">
                            <div>
                                <div class="flex items-center justify-between text-[10px] font-mono font-extrabold">
                                    <span class="text-cyan-100">WASH 0{{ $w + 1 }} • {{ $washSpk }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] bg-white text-teal-950 font-black">
                                        {{ strtoupper((string) ($washItem->vehicle->vehicle_type ?? 'R4')) }} • CUCI
                                    </span>
                                </div>
                                <div class="font-mono text-base font-extrabold text-white truncate mt-1.5">
                                    {{ $washItem->vehicle->plate_number ?? '-' }}
                                </div>
                                <div class="text-[11px] text-cyan-50 truncate">
                                    {{ $washItem->vehicle->vehicle_name ?? '-' }}
                                </div>
                                <div class="flex items-center justify-between text-[10px] font-mono text-cyan-100 mt-1.5 pt-1.5 border-t border-teal-500/50">
                                    <span class="truncate">{{ $washItem->user->name ?? 'Pelanggan' }}</span>
                                    <span class="shrink-0 ml-1">{{ $washItem->updated_at ? $washItem->updated_at->diffForHumans(['parts' => 2, 'short' => true]) : '-' }}</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-1.5">
                                <a href="{{ route('superadmin.monitoring.booking.spk_print', $washItem->id) }}?preview=1" target="_blank"
                                   class="py-1.5 rounded-lg bg-white/15 hover:bg-white text-white hover:text-teal-900 text-center font-mono text-[9px] font-black transition">
                                    Cetak SPK ↗
                                </a>
                                <button type="button"
                                        onclick="quickUpdateBookingStatus('{{ route('superadmin.monitoring.booking.status', $washItem->id) }}', 'ready', 'Cuci kendaraan di WASH 0{{ $w + 1 }} selesai, siap bayar di kasir.')"
                                        class="py-1.5 rounded-lg bg-white hover:bg-amber-300 text-teal-950 font-mono text-[9px] font-black transition cursor-pointer">
                                    Selesai Cuci ✓
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="p-3.5 rounded-xl bg-teal-50/55 border border-teal-200/90 border-t-4 border-t-teal-500 flex flex-col justify-between gap-2.5">
                            <div>
                                <div class="flex items-center justify-between text-[10px] font-mono font-extrabold">
                                    <span class="text-teal-700">WASH 0{{ $w + 1 }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] bg-teal-100 text-teal-800">TERSEDIA</span>
                                </div>
                                <div class="font-mono text-sm font-extrabold text-slate-900 truncate mt-1.5">JALUR KOSONG</div>
                                <div class="text-[11px] text-slate-500 truncate">Siap cuci cepat mobil & motor</div>
                            </div>

                            <button type="button"
                                    onclick="openBayDispatchModal('WASH 0{{ $w + 1 }}', 'WASH')"
                                    class="w-full py-1.5 rounded-lg bg-white hover:bg-teal-600 text-teal-700 hover:text-white border border-teal-200 hover:border-teal-600 font-mono text-[10px] font-extrabold transition cursor-pointer">
                                + Masukkan Unit
                            </button>
                        </div>
                    @endif
                @endfor
            </div>
        </div>
    </div>
</div>

{{-- ======================================================================= --}}
{{-- MODAL DIRECT BAY DISPATCH (MASUKKAN ANTREAN KE SLOT PIT / WASH KOSONG)  --}}
{{-- ======================================================================= --}}
<div id="bayDispatchModal" class="fixed inset-0 z-50 hidden bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="lux-card bg-white rounded-2xl max-w-md w-full overflow-hidden border border-indigo-200 shadow-2xl">
        <div class="px-5 py-4 bg-gradient-to-r from-blue-600 to-indigo-700 text-white flex items-center justify-between">
            <div>
                <span class="font-mono text-[10px] font-extrabold uppercase tracking-wider text-amber-300">DIRECT BAY DISPATCH</span>
                <h3 id="bayDispatchTitle" class="font-hud text-lg font-bold mt-0.5">Masukkan Unit ke PIT 01</h3>
            </div>
            <button type="button" onclick="closeBayDispatchModal()" class="w-8 h-8 rounded-lg bg-white/15 hover:bg-white/25 text-white font-bold cursor-pointer">✕</button>
        </div>

        <div class="p-5 space-y-3 text-xs">
            <p class="text-slate-600 font-medium">Pilih kendaraan dari antrean tunggu untuk langsung dikerjakan pada slot ini:</p>
            <div id="bayDispatchList" class="space-y-2 max-h-72 overflow-y-auto"></div>
        </div>

        <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex justify-end">
            <button type="button" onclick="closeBayDispatchModal()" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-slate-700 text-xs font-bold cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    window.openBayDispatchModal = function (slotName, targetCategory) {
        document.getElementById('bayDispatchTitle').textContent = `Masukkan Unit ke ${slotName}`;
        const listEl = document.getElementById('bayDispatchList');
        const waitingUnits = (window.latestBookings || []).filter(b => b.status_group === 'pending');

        if (waitingUnits.length === 0) {
            listEl.innerHTML = `<div class="p-6 text-center rounded-xl bg-slate-50 border border-slate-200 text-slate-500 font-semibold">Tidak ada unit dalam antrean tunggu saat ini.</div>`;
        } else {
            listEl.innerHTML = waitingUnits.map(u => `
                <div class="p-3 rounded-xl border border-slate-200 hover:border-indigo-500 bg-white flex items-center justify-between gap-3 transition">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="font-mono font-extrabold text-slate-900">${u.plate}</span>
                            <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 font-mono text-[9px] font-extrabold">${u.layanan}</span>
                        </div>
                        <div class="text-[11px] text-slate-600 truncate mt-0.5">${u.vehicle_name} • ${u.customer}</div>
                    </div>
                    <button type="button"
                            onclick="executeBayDispatch('${u.update_url}', '${slotName}')"
                            class="px-3 py-1.5 rounded-lg bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-mono text-[10px] font-extrabold shrink-0 cursor-pointer">
                        Tugaskan →
                    </button>
                </div>
            `).join('');
        }

        document.getElementById('bayDispatchModal')?.classList.remove('hidden');
    };

    window.closeBayDispatchModal = function () {
        document.getElementById('bayDispatchModal')?.classList.add('hidden');
    };

    window.executeBayDispatch = async function (updateUrl, slotName) {
        const ok = await window.quickUpdateBookingStatus(updateUrl, 'in_progress', `Penugasan langsung ke ${slotName} melalui Monitoring SuperAdmin.`);
        if (ok) window.closeBayDispatchModal();
    };
</script>
@endpush
