<div class="lux-card rounded-2xl bg-white border border-slate-200/90 overflow-hidden">
    <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div>
            <span class="text-[10px] font-mono font-black uppercase tracking-widest text-teal-700">JADWAL OTOMATIS 14 HARI KE DEPAN</span>
            <h2 class="text-base font-extrabold text-slate-900 mt-0.5">Kalender Sinkronisasi Kuota Pelanggan & Kasir</h2>
        </div>

        {{-- FILTER CEPAT JADWAL 14 HARI --}}
        <div class="flex flex-wrap items-center gap-1.5">
            <button type="button" data-schedule-filter="all" onclick="filterScheduleRows('all', this)"
                    class="schedule-filter-btn px-3 py-1.5 rounded-lg bg-slate-900 text-amber-300 font-mono text-[10px] font-black uppercase cursor-pointer transition">
                Semua (14 Hari)
            </button>
            <button type="button" data-schedule-filter="open" onclick="filterScheduleRows('open', this)"
                    class="schedule-filter-btn px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-mono text-[10px] font-extrabold uppercase cursor-pointer transition">
                Tersedia
            </button>
            <button type="button" data-schedule-filter="custom" onclick="filterScheduleRows('custom', this)"
                    class="schedule-filter-btn px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-mono text-[10px] font-extrabold uppercase cursor-pointer transition">
                Custom
            </button>
            <button type="button" data-schedule-filter="closed" onclick="filterScheduleRows('closed', this)"
                    class="schedule-filter-btn px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-mono text-[10px] font-extrabold uppercase cursor-pointer transition">
                Libur / Tutup
            </button>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 font-mono text-[10px] font-black uppercase tracking-wider text-slate-600">
                    <th class="py-3.5 px-4">Tanggal</th>
                    <th class="py-3.5 px-4">Sumber Aturan</th>
                    <th class="py-3.5 px-4">Kuota Servis (Pit)</th>
                    <th class="py-3.5 px-4">Kuota Kombo</th>
                    <th class="py-3.5 px-4">Cuci (Unlimited)</th>
                    <th class="py-3.5 px-4 text-center">Status Slot</th>
                    <th class="py-3.5 px-4 text-right">Kontrol Owner</th>
                </tr>
            </thead>
            <tbody id="quotaScheduleTableBody" class="divide-y divide-slate-100 text-xs">
                @foreach($scheduleList as $row)
                    <tr data-status="{{ $row['is_open'] ? 'open' : 'closed' }}"
                        data-custom="{{ $row['is_custom'] ? '1' : '0' }}"
                        class="schedule-row {{ !$row['is_open'] ? 'bg-rose-50/50' : ($row['is_today'] ? 'bg-amber-50/50' : 'odd:bg-white even:bg-slate-50/40') }} hover:bg-violet-50/40 transition">
                        <td class="py-3.5 px-4">
                            <div class="flex items-center gap-2">
                                <span class="font-extrabold text-slate-900">{{ $row['hari_label'] }}, {{ $row['tanggal_label'] }}</span>
                                @if($row['is_today'])
                                    <span class="px-2 py-0.5 rounded bg-amber-400 text-slate-950 font-mono text-[9px] font-black">HARI INI</span>
                                @endif
                            </div>
                            <div class="font-mono text-[10px] text-slate-400 mt-0.5">
                                {{ $row['tanggal'] }}
                                @if(!empty($row['catatan']))
                                    • <span class="text-rose-600 font-bold">{{ $row['catatan'] }}</span>
                                @endif
                            </div>
                        </td>

                        <td class="py-3.5 px-4">
                            @if(!$row['is_open'])
                                <span class="px-2.5 py-1 rounded-md bg-rose-100 text-rose-800 border border-rose-300 font-mono text-[10px] font-black">
                                    {{ $row['rule_source'] ?? 'HARI LIBUR' }}
                                </span>
                            @elseif($row['is_custom'])
                                <span class="px-2.5 py-1 rounded-md bg-amber-50 text-amber-800 border border-amber-200 font-mono text-[10px] font-extrabold">
                                    CUSTOM TANGGAL
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-md bg-violet-50 text-violet-700 border border-violet-200 font-mono text-[10px] font-bold">
                                    STANDAR GLOBAL
                                </span>
                            @endif
                        </td>

                        <td class="py-3.5 px-4">
                            @if($row['is_open'])
                                <div class="flex items-center justify-between font-mono text-[11px] mb-1">
                                    <span class="font-extrabold text-slate-800">{{ $row['terpakai_servis'] }} / {{ $row['kuota_servis'] }}</span>
                                    <span class="font-bold {{ $row['sisa_servis'] > 0 ? 'text-blue-700' : 'text-rose-600' }}">Sisa {{ $row['sisa_servis'] }}</span>
                                </div>
                                <div class="w-32 h-1.5 rounded-full bg-slate-200 overflow-hidden">
                                    <div class="h-full bg-blue-600" style="width: {{ $row['persen_servis'] }}%"></div>
                                </div>
                            @else
                                <span class="font-mono text-[11px] font-bold text-rose-500">0 / 0 (Tutup)</span>
                            @endif
                        </td>

                        <td class="py-3.5 px-4">
                            @if($row['is_open'])
                                <div class="flex items-center justify-between font-mono text-[11px] mb-1">
                                    <span class="font-extrabold text-slate-800">{{ $row['terpakai_kombo'] }} / {{ $row['kuota_kombo'] }}</span>
                                    <span class="font-bold {{ $row['sisa_kombo'] > 0 ? 'text-indigo-700' : 'text-rose-600' }}">Sisa {{ $row['sisa_kombo'] }}</span>
                                </div>
                                <div class="w-32 h-1.5 rounded-full bg-slate-200 overflow-hidden">
                                    <div class="h-full bg-indigo-600" style="width: {{ $row['persen_kombo'] }}%"></div>
                                </div>
                            @else
                                <span class="font-mono text-[11px] font-bold text-rose-500">0 / 0 (Tutup)</span>
                            @endif
                        </td>

                        <td class="py-3.5 px-4 font-mono">
                            @if($row['is_open'])
                                <span class="px-2 py-0.5 rounded bg-teal-50 text-teal-800 border border-teal-200 text-[10px] font-black">
                                    ∞ {{ $row['terpakai_cuci'] }} Unit
                                </span>
                            @else
                                <span class="text-[11px] font-bold text-rose-500">Tutup</span>
                            @endif
                        </td>

                        <td class="py-3.5 px-4 text-center">
                            @if(!$row['is_open'])
                                <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 border border-rose-300 font-mono text-[10px] font-black">
                                    LIBUR / DITUTUP
                                </span>
                            @elseif($row['sisa_servis'] <= 0 && $row['sisa_kombo'] <= 0)
                                <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 border border-amber-300 font-mono text-[10px] font-black">
                                    PENUH (FULL)
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300 font-mono text-[10px] font-black">
                                    BUKA • TERSEDIA
                                </span>
                            @endif
                        </td>

                        <td class="py-3.5 px-4 text-right">
                            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                <button type="button"
                                        onclick="editQuotaDate('{{ $row['tanggal'] }}', {{ $row['kuota_servis'] }}, {{ $row['kuota_kombo'] }}, {{ $row['is_open'] ? 'true' : 'false' }}, @json($row['catatan'] ?? ''))"
                                        class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-violet-700 text-amber-300 hover:text-white font-mono text-[10px] font-extrabold transition cursor-pointer">
                                    Ubah / Libur
                                </button>

                                @if($row['id'])
                                    <form method="POST" action="{{ route('superadmin.kuota.toggle', $row['id']) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="px-2.5 py-1.5 rounded-lg border {{ $row['is_open'] ? 'bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border-rose-200' : 'bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border-emerald-200' }} font-mono text-[10px] font-extrabold transition cursor-pointer">
                                            {{ $row['is_open'] ? 'Liburkan' : 'Buka' }}
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('superadmin.kuota.destroy', $row['id']) }}" class="inline" onsubmit="return confirm('Reset tanggal {{ $row['tanggal'] }} kembali ke Aturan Global?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-mono text-[10px] font-bold transition cursor-pointer">
                                            Reset
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
