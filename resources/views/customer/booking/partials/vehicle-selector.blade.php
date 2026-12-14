@php
    $activeRoda = (int) ($selectedKendaraan->jumlah_roda ?? 4);
    $activeTipe = strtoupper($selectedKendaraan->tipeKendaraan->nama_tipe ?? ($activeRoda === 4 ? 'MOBIL' : 'MOTOR'));
@endphp

<div class="bg-white border border-slate-200 shadow-sm overflow-hidden hud-cut">
    <div class="px-5 sm:px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex items-center gap-2.5">
            <span class="px-2.5 py-0.5 bg-slate-900 text-cyan-400 font-mono text-xs font-black">UNIT</span>
            <h2 class="text-xs sm:text-sm font-black uppercase tracking-wider text-slate-900">
                Kendaraan yang Akan Diproses
            </h2>
        </div>
        <span class="font-mono text-xs font-bold px-3 py-1 bg-blue-50 text-blue-800 border border-blue-200">
            KELAS AKTIF: RODA {{ $activeRoda }} • {{ $activeTipe }}
        </span>
    </div>

    <div class="p-5 sm:p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($kendaraans as $unit)
                @php
                    $isActive = $selectedKendaraan && $unit->id === $selectedKendaraan->id;
                @endphp
                <a href="{{ route('customer.layanan', ['kendaraan_id' => $unit->id]) }}"
                   class="min-h-[76px] p-4 border-2 transition-all flex items-center justify-between gap-3 hud-btn {{ $isActive ? 'border-cyan-500 bg-slate-900 text-white shadow-lg' : 'border-slate-200 bg-slate-50 hover:border-slate-900 hover:bg-white text-slate-900' }}">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-11 h-11 flex items-center justify-center shrink-0 {{ $isActive ? 'bg-cyan-500 text-slate-950' : 'bg-white border border-slate-200 text-slate-800' }}">
                            <i data-lucide="{{ (int) $unit->jumlah_roda === 4 ? 'car' : 'bike' }}" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs sm:text-sm font-black tracking-wider {{ $isActive ? 'text-cyan-400' : 'text-blue-700' }}">
                                    {{ strtoupper($unit->plate_number) }}
                                </span>
                                @if(!empty($unit->year))
                                    <span class="font-mono text-xs {{ $isActive ? 'text-slate-300' : 'text-slate-600' }}">
                                        • {{ $unit->year }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-sm font-extrabold truncate mt-0.5">{{ $unit->vehicle_name }}</p>
                            <p class="text-xs truncate {{ $isActive ? 'text-slate-300' : 'text-slate-600' }}">
                                Roda {{ $unit->jumlah_roda }} • {{ $unit->tipeKendaraan->nama_tipe ?? 'Umum' }}
                                @if(!empty($unit->color))
                                    • {{ $unit->color }}
                                @endif
                            </p>
                        </div>
                    </div>

                    <span class="px-3 py-1.5 font-mono text-xs font-black uppercase shrink-0 {{ $isActive ? 'bg-cyan-400 text-slate-950' : 'bg-slate-200 text-slate-700' }}">
                        {{ $isActive ? 'DIPILIH ✓' : 'PILIH' }}
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</div>
