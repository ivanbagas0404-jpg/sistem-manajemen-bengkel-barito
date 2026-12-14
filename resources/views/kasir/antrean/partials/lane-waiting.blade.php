<div class="hud-lane rounded-3xl border border-slate-800 shadow-xl p-3.5 space-y-3 min-h-[600px]">
    <div class="flex items-center justify-between px-1.5 pb-2.5 border-b border-slate-800">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
            <h2 class="text-xs font-black text-slate-100 uppercase tracking-wider">1. MENUNGGU PIT</h2>
        </div>
        <span class="px-2.5 py-0.5 rounded-full bg-slate-800 text-slate-100 border border-slate-700 text-xs font-black">
            {{ $listMenunggu->count() }} Tiket
        </span>
    </div>

    <div data-lane-scroll="col-1" class="space-y-3 max-h-[72vh] overflow-y-auto hud-scroll pr-0.5">
        @forelse($listMenunggu as $item)
            @php
                $veh      = $item->vehicle ?? $item->kendaraan;
                $plate    = strtoupper($veh->plate_number ?? 'NON-PLAT');
                $vName    = $veh->vehicle_name ?? 'Kendaraan Terdaftar';
                $uName    = $item->user->name ?? 'Pelanggan Walk-In';
                $isWalkIn = \App\Support\WorkshopPresenter::isWalkIn($item);
                $sinceTs  = optional($item->updated_at ?? $item->created_at)->timestamp ?? time();
                $elapsedM = max(0, (int) floor((time() - $sinceTs) / 60));
            @endphp
            <div data-kanban-search="{{ strtolower($plate . ' ' . $vName . ' ' . $uName . ' ' . $item->booking_code) }}"
                 data-card-source="{{ $isWalkIn ? 'walkin' : 'online' }}"
                 data-card-urgent="0"
                 class="hud-card p-3.5 rounded-2xl border border-slate-700/80 border-l-4 border-l-slate-400 space-y-2.5">
                <div class="flex items-center justify-between gap-1.5">
                    <span class="hud-plate px-2.5 py-1 rounded-lg border border-slate-600 text-white font-mono text-xs font-black tracking-widest">
                        {{ $plate }}
                    </span>
                    <div class="flex items-center gap-1">
                        <span class="px-2 py-0.5 rounded text-xs font-black uppercase {{ $isWalkIn ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-indigo-500/20 text-indigo-300 border border-indigo-400/30' }}">
                            {{ $isWalkIn ? 'WALK-IN' : 'ONLINE' }}
                        </span>
                        <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-100 text-xs font-black uppercase">
                            {{ $item->booking_type ?? 'SERVIS' }}
                        </span>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-extrabold text-white leading-snug truncate" title="{{ $vName }}">{{ $vName }}</h3>
                        <span data-pit-since="{{ $sinceTs }}" class="text-xs font-mono font-bold {{ $elapsedM >= 30 ? 'text-amber-400' : 'text-slate-200' }} shrink-0">
                            ⏱ {{ $elapsedM }}m
                        </span>
                    </div>
                    <p class="text-xs font-medium text-slate-200 truncate">{{ $uName }} • <span class="font-mono text-xs text-slate-300">{{ $item->booking_code }}</span></p>
                    @if($item->complaint)
                        <p class="text-xs text-slate-200 italic mt-1 line-clamp-1">"{{ $item->complaint }}"</p>
                    @endif
                </div>

                <div class="flex items-center gap-1.5 pt-0.5">
                    <a href="{{ route('kasir.spk', ['kode' => $item->booking_code]) }}" target="_blank"
                       class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-100 border border-slate-700 text-xs font-extrabold transition-all">
                        SPK
                    </a>
                    <a href="{{ url('/kasir/transaksi/detail/' . $item->booking_code) }}"
                       title="Buka Konsol Detail Unit"
                       class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-slate-700 text-xs font-extrabold transition-all">
                        Detail
                    </a>
                    <form action="{{ route('cashier.update.status') }}" method="POST" data-instant-kanban="true" data-no-loader="true" class="flex-1">
                        @csrf
                        <input type="hidden" name="booking_id" value="{{ $item->id }}">
                        <input type="hidden" name="status" value="processing">
                        <button type="submit" data-no-loader="true" class="w-full py-2 px-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-sky-500 hover:from-cyan-400 hover:to-sky-400 text-slate-950 text-xs font-black transition-all cursor-pointer active:scale-95">
                            Masuk Pit →
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="h-44 rounded-2xl border border-dashed border-slate-800 flex flex-col items-center justify-center text-center p-4">
                <p class="text-xs font-black text-slate-300 uppercase tracking-wider">SLOT PIT KOSONG</p>
                <p class="text-xs text-slate-400 mt-0.5">Siap menerima unit masuk</p>
            </div>
        @endforelse
    </div>
</div>
