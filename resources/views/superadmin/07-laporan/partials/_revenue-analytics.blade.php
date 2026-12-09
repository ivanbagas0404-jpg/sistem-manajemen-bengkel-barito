@php
    $points   = $dailyTrend['points'] ?? [];
    $maxPoint = max(1, (int) ($dailyTrend['max'] ?? 1));
    $safeRev  = max(1, $grossRevenue);
    $safeItemRev = max(1, $revJasaItem + $revPartItem + max(0, $revAdjustmentItem));
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
    {{-- PANEL KIRI (2 KOLOM): GRAFIK TREN PENDAPATAN HARIAN --}}
    <div class="lg:col-span-2 lux-card rounded-2xl bg-white border border-slate-200/90 overflow-hidden flex flex-col justify-between">
        <div class="px-5 py-4 bg-gradient-to-r from-slate-900 via-slate-800 to-indigo-950 text-white flex items-center justify-between">
            <div>
                <div class="text-[10px] font-mono font-extrabold uppercase tracking-widest text-amber-400">DAILY REVENUE TELEMETRY</div>
                <h2 class="font-hud text-lg font-bold tracking-wide">Grafik Arus Pendapatan Harian</h2>
                <p class="text-[11px] text-slate-300">Arahkan kursor pada batang untuk melihat rincian omzet dan jumlah unit harian.</p>
            </div>
            <span class="px-3 py-1 rounded-lg bg-white/10 border border-white/15 font-mono text-[10px] font-extrabold text-amber-300">
                MAX: Rp {{ number_format($dailyTrend['max'] ?? 0, 0, ',', '.') }}
            </span>
        </div>

        <div class="p-5 bg-white">
            @if (count($points) > 0)
                <div class="h-56 flex items-end gap-1.5 sm:gap-2 pt-6 pb-2 px-1 border-b border-slate-200 overflow-x-auto">
                    @foreach ($points as $pt)
                        @php
                            $heightPct = $pt['total'] > 0 ? max(8, round(($pt['total'] / $maxPoint) * 100)) : 3;
                        @endphp
                        <div class="flex-1 min-w-[22px] h-full flex flex-col justify-end items-center group relative">
                            {{-- Tooltip Hover --}}
                            <div class="opacity-0 group-hover:opacity-100 pointer-events-none transition-opacity absolute -top-2 z-20 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[10px] font-mono whitespace-nowrap shadow-lg">
                                <div class="text-amber-300 font-bold">{{ $pt['full_label'] }}</div>
                                <div>Rp {{ number_format($pt['total'], 0, ',', '.') }} ({{ $pt['count'] }} trx)</div>
                            </div>

                            <div class="w-full rounded-t-lg transition-all duration-300 {{ $pt['total'] > 0
                                ? 'bg-gradient-to-t from-blue-600 via-indigo-500 to-amber-400 group-hover:brightness-110 shadow-2xs'
                                : 'bg-slate-100' }}"
                                 style="height: {{ $heightPct }}%">
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-between gap-1 pt-2 text-[9.5px] font-mono font-bold text-slate-400 overflow-x-auto">
                    @foreach ($points as $idx => $pt)
                        @if ($idx === 0 || $idx === count($points) - 1 || $idx % max(1, (int) floor(count($points) / 6)) === 0)
                            <span>{{ $pt['label'] }}</span>
                        @endif
                    @endforeach
                </div>
            @else
                <div class="h-56 flex items-center justify-center text-xs text-slate-400 font-semibold">
                    Tidak ada data grafik pada rentang tanggal ini.
                </div>
            @endif
        </div>

        {{-- Breakdown Jasa vs Sparepart vs Koreksi --}}
        <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            <div class="p-2.5 rounded-xl bg-white border border-blue-100">
                <div class="text-[10px] font-mono font-extrabold text-blue-700 uppercase">Jasa Mekanik & Cuci</div>
                <div class="font-mono font-black text-slate-900 mt-0.5">Rp {{ number_format($revJasaItem, 0, ',', '.') }}</div>
            </div>
            <div class="p-2.5 rounded-xl bg-white border border-emerald-100">
                <div class="text-[10px] font-mono font-extrabold text-emerald-700 uppercase">Sparepart & Material</div>
                <div class="font-mono font-black text-slate-900 mt-0.5">Rp {{ number_format($revPartItem, 0, ',', '.') }}</div>
            </div>
            <div class="p-2.5 rounded-xl bg-white border border-amber-200">
                <div class="text-[10px] font-mono font-extrabold text-amber-800 uppercase">Penyesuaian Audit</div>
                <div class="font-mono font-black text-slate-900 mt-0.5">
                    {{ $revAdjustmentItem >= 0 ? '+' : '' }}Rp {{ number_format($revAdjustmentItem, 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>

    {{-- PANEL KANAN (1 KOLOM): PROPORSI LAYANAN & ARMADA --}}
    <div class="lux-card rounded-2xl bg-white border border-purple-200/90 overflow-hidden flex flex-col justify-between">
        <div>
            <div class="px-5 py-4 bg-gradient-to-r from-purple-600 via-violet-600 to-fuchsia-600 text-white">
                <div class="text-[10px] font-mono font-extrabold uppercase tracking-widest text-purple-200">REVENUE MIX</div>
                <h2 class="font-hud text-lg font-bold tracking-wide">Kontribusi Lini & Armada</h2>
                <p class="text-[11px] text-purple-100">Distribusi omzet berdasarkan kategori order</p>
            </div>

            <div class="p-5 space-y-4 text-xs">
                <div>
                    <div class="flex justify-between font-bold mb-1">
                        <span class="text-slate-800">Servis Berkala / Perbaikan ({{ $cntServis }})</span>
                        <span class="font-mono font-black text-blue-700">Rp {{ number_format($revServis, 0, ',', '.') }}</span>
                    </div>
                    <div class="w-full h-2.5 bg-blue-100 rounded-full overflow-hidden">
                        <div class="h-full bg-blue-600 rounded-full" style="width: {{ round(($revServis / $safeRev) * 100) }}%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between font-bold mb-1">
                        <span class="text-slate-800">Cuci Kendaraan ({{ $cntCuci }})</span>
                        <span class="font-mono font-black text-teal-700">Rp {{ number_format($revCuci, 0, ',', '.') }}</span>
                    </div>
                    <div class="w-full h-2.5 bg-teal-100 rounded-full overflow-hidden">
                        <div class="h-full bg-teal-500 rounded-full" style="width: {{ round(($revCuci / $safeRev) * 100) }}%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between font-bold mb-1">
                        <span class="text-slate-800">Paket Kombo ({{ $cntKombo }})</span>
                        <span class="font-mono font-black text-orange-700">Rp {{ number_format($revKombo, 0, ',', '.') }}</span>
                    </div>
                    <div class="w-full h-2.5 bg-orange-100 rounded-full overflow-hidden">
                        <div class="h-full bg-orange-500 rounded-full" style="width: {{ round(($revKombo / $safeRev) * 100) }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="px-5 py-3.5 bg-purple-50/70 border-t border-purple-100 grid grid-cols-2 gap-3 text-center">
            <div class="p-3 rounded-xl bg-gradient-to-br from-indigo-600 to-blue-600 text-white">
                <div class="text-[10px] font-mono font-extrabold text-indigo-100 uppercase">Roda 4 ({{ $cntRoda4 }} Unit)</div>
                <div class="font-mono text-xs font-black mt-1">Rp {{ number_format($revRoda4, 0, ',', '.') }}</div>
            </div>
            <div class="p-3 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white">
                <div class="text-[10px] font-mono font-extrabold text-amber-100 uppercase">Roda 2 ({{ $cntRoda2 }} Unit)</div>
                <div class="font-mono text-xs font-black mt-1">Rp {{ number_format($revRoda2, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
</div>
