<div id="fleetTableSection">
    {{-- Filter Bar --}}
    <div class="lux-card rounded-2xl p-4 border border-slate-200/80 mt-5">
        <form method="GET" action="{{ route('superadmin.kendaraan') }}" class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach (['all' => 'Semua Roda', '4' => 'Mobil (R4)', '2' => 'Motor (R2)'] as $rKey => $rLabel)
                    <a href="{{ route('superadmin.kendaraan', array_merge(request()->except('page'), ['roda' => $rKey])) }}"
                       class="px-3 py-1.5 rounded-xl text-xs font-extrabold border transition
                       {{ $wheelFilter === (string) $rKey
                            ? 'bg-slate-950 text-amber-300 border-slate-900'
                            : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                        {{ $rLabel }}
                    </a>
                @endforeach

                <a href="{{ route('superadmin.kendaraan', array_merge(request()->except('page'), ['tipe_id' => $tipeFilter === 'unmapped' ? 'all' : 'unmapped'])) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-extrabold border transition
                   {{ $tipeFilter === 'unmapped'
                        ? 'bg-rose-600 text-white border-rose-700'
                        : 'bg-rose-50 text-rose-800 border-rose-200 hover:bg-rose-100' }}">
                    ⚠ Belum Dipetakan ({{ $stats['unmapped'] ?? 0 }})
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select name="tipe_id" onchange="this.form.submit()"
                        class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs font-bold text-slate-800 focus:outline-none focus:border-amber-500">
                    <option value="all">Semua Tipe Body</option>
                    <option value="unmapped" {{ $tipeFilter === 'unmapped' ? 'selected' : '' }}>⚠ Belum Dipetakan</option>
                    @foreach ($tipeKendaraans as $tk)
                        <option value="{{ $tk->id }}" {{ (string) $tipeFilter === (string) $tk->id ? 'selected' : '' }}>
                            [{{ $tk->wheel_code ?? ('R' . $tk->jumlah_roda) }}] {{ $tk->nama_tipe }}
                        </option>
                    @endforeach
                </select>

                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari Nopol (AB 1234 XY), merek, model, pemilik..."
                       class="w-full sm:w-64 px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-300 text-xs font-bold text-slate-900 focus:outline-none focus:border-amber-500">

                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold transition cursor-pointer">
                    Cari
                </button>
            </div>
        </form>
    </div>

    {{-- Data Table --}}
    <div class="lux-card rounded-2xl border border-slate-200/80 overflow-hidden mt-5">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-950 text-slate-200 text-[10px] font-mono uppercase tracking-wider border-b border-amber-500/30">
                        <th class="py-3.5 px-4">Nomor Polisi & Wilayah TNKB</th>
                        <th class="py-3.5 px-4">Unit & Spesifikasi</th>
                        <th class="py-3.5 px-4">Kategori & Tipe</th>
                        <th class="py-3.5 px-4">Pemilik Terdaftar</th>
                        <th class="py-3.5 px-4 text-center">Riwayat SPK</th>
                        <th class="py-3.5 px-4 text-right">Kendali & 3D Showroom</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($kendaraans as $v)
                        @php
                            $vPayload = [
                                'id'                => $v->id,
                                'user_id'           => $v->user_id,
                                'plate_number'      => $v->plate_number,
                                'jumlah_roda'       => (int) ($v->jumlah_roda ?? 4),
                                'tipe_kendaraan_id' => $v->tipe_kendaraan_id,
                                'brand'             => $v->brand,
                                'vehicle_name'      => $v->vehicle_name,
                                'vehicle_type'      => $v->vehicle_type ?? '',
                                'fuel_type'         => $v->fuel_type ?? '',
                                'transmission'      => $v->transmission ?? '',
                                'year'              => $v->year ?? '',
                                'color'             => $v->color ?? '',
                                'notes'             => $v->notes ?? '',
                                'is_primary'        => (bool) $v->is_primary,
                            ];
                            $srPayload = [
                                'id'           => $v->id,
                                'plate_number' => $v->plate_number,
                                'title'        => $v->display_title,
                                'brand'        => strtoupper((string) $v->brand),
                                'model'        => (string) $v->vehicle_name,
                                'roda'         => (int) ($v->jumlah_roda ?? 4),
                                'body_type'    => $v->tipeKendaraan?->nama_tipe ?? ($v->vehicle_type ?: (($v->jumlah_roda ?? 4) == 2 ? 'Matic' : 'SUV')),
                                'year'         => $v->year ?: '2024',
                                'fuel_type'    => $v->fuel_type ?: 'Bensin / Diesel',
                                'transmission' => $v->transmission ?: 'Automatic',
                                'color'        => $v->color ?: 'Putih Solid (Super White)',
                                'notes'        => $v->notes ?: 'Standar Pabrikan OEM',
                                'owner_name'   => $v->user?->name ?? 'Tanpa Pemilik',
                                'owner_code'   => $v->user?->member_code ?? '#ABG-0000',
                                'spk_count'    => (int) $v->bookings_count,
                            ];
                        @endphp
                        <tr class="hover:bg-amber-50/40 transition">
                            <td class="py-3.5 px-4">
                                <div class="inline-flex flex-col items-start">
                                    <span class="px-3 py-1 rounded-lg bg-slate-950 text-white font-mono text-xs font-black tracking-wider border-2 border-slate-700 shadow-2xs">
                                        {{ $v->plate_number }}
                                    </span>
                                    <span data-tnkb-plate="{{ $v->plate_number }}"
                                          class="mt-1 text-[10px] font-mono font-bold text-blue-700">
                                        Mendeteksi wilayah...
                                    </span>
                                    @if ($v->is_primary)
                                        <span class="mt-0.5 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 font-mono text-[9px] font-extrabold border border-amber-300">
                                            ★ PRIMARY UNIT
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="font-extrabold text-slate-900">{{ $v->display_title }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-1.5">
                                    <span>Tahun {{ $v->year ?: '—' }}</span>
                                    <span>•</span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span data-paint-name="{{ $v->color }}" class="w-3 h-3 rounded-full border border-slate-400 inline-block shrink-0 shadow-2xs"></span>
                                        <span>{{ $v->color ?: '—' }}</span>
                                    </span>
                                    @if (!empty($v->fuel_type))
                                        <span>• <b class="text-slate-700">{{ $v->fuel_type }}</b></span>
                                    @endif
                                    @if (!empty($v->transmission))
                                        <span>• {{ $v->transmission }}</span>
                                    @endif
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded font-mono text-[10px] font-black border {{ ($v->jumlah_roda ?? 4) == 2 ? 'bg-amber-100 text-amber-900 border-amber-300' : 'bg-blue-100 text-blue-900 border-blue-300' }}">
                                        R{{ $v->jumlah_roda ?? 4 }}
                                    </span>
                                    @if ($v->tipeKendaraan)
                                        <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-extrabold">
                                            {{ $v->tipeKendaraan->nama_tipe }}
                                        </span>
                                    @else
                                        <button type="button" onclick='openVehicleDrawer(@json($vPayload))'
                                                class="px-2 py-0.5 rounded bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 text-[10px] font-extrabold cursor-pointer">
                                            ⚠ Belum Dipetakan
                                        </button>
                                    @endif
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                @if ($v->user)
                                    <div class="font-extrabold text-slate-900">{{ $v->user->name }}</div>
                                    <div class="text-[10px] font-mono text-slate-500">{{ $v->user->member_code }} • {{ $v->user->phone ?: $v->user->email }}</div>
                                @else
                                    <span class="text-rose-600 font-bold">Tanpa Pemilik</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                <button type="button" onclick="openVehicleHistoryModal({{ $v->id }})"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 font-mono text-[10px] font-extrabold transition cursor-pointer">
                                    <span>{{ $v->bookings_count }} Servis</span>
                                    <span>→</span>
                                </button>
                            </td>

                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" onclick='inspectVehicleIn3D(@json($srPayload))'
                                            class="px-2.5 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-[11px] font-extrabold transition cursor-pointer"
                                            title="Buka tampilan 3D Showroom interaktif untuk unit ini">
                                        🎮 3D View
                                    </button>

                                    <button type="button" onclick='openVehicleDrawer(@json($vPayload))'
                                            class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-amber-300 text-[11px] font-bold transition cursor-pointer">
                                        Edit
                                    </button>

                                    @if ($v->bookings_count === 0)
                                        <form method="POST" action="{{ route('superadmin.kendaraan.destroy', $v->id) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" onclick="return confirm('Hapus unit {{ addslashes($v->plate_number) }}?')"
                                                    class="px-2 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold transition cursor-pointer">
                                                ✕
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-500 text-xs font-bold">
                                Belum ada data kendaraan yang cocok dengan pencarian Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($kendaraans->hasPages())
            <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">
                {{ $kendaraans->links() }}
            </div>
        @endif
    </div>
</div>
