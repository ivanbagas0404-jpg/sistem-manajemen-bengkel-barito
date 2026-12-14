<div class="hud-lane rounded-3xl border border-cyan-500/30 shadow-xl p-3.5 space-y-3 min-h-[600px]">
    <div class="flex items-center justify-between px-1.5 pb-2.5 border-b border-cyan-500/20">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-cyan-400 animate-ping"></span>
            <h2 class="text-xs font-black text-cyan-300 uppercase tracking-wider">2. SEDANG DIKERJAKAN</h2>
        </div>
        <span class="px-2.5 py-0.5 rounded-full bg-cyan-500/20 text-cyan-300 border border-cyan-400/30 text-xs font-black">
            {{ $listProses->count() }} Tiket
        </span>
    </div>

    <div data-lane-scroll="col-2" class="space-y-3 max-h-[72vh] overflow-y-auto hud-scroll pr-0.5">
        @forelse($listProses as $item)
            @php
                $veh      = $item->vehicle ?? $item->kendaraan;
                $plate    = strtoupper($veh->plate_number ?? 'NON-PLAT');
                $vName    = $veh->vehicle_name ?? 'Kendaraan Terdaftar';
                $uName    = $item->user->name ?? 'Pelanggan Walk-In';
                $isWash   = $item->isWashOnly();
                $isWalkIn = \App\Support\WorkshopPresenter::isWalkIn($item);

                $runningTotal = (int) ($item->total_price ?: ($item->approvedItems ?? collect())->sum('agreed_price'));
                $sinceTs  = optional($item->updated_at ?? $item->created_at)->timestamp ?? time();
                $elapsedM = max(0, (int) floor((time() - $sinceTs) / 60));

                $decidedParts = ($item->items ?? collect())->whereIn('approval_status', ['approved', 'rejected'])->filter(function ($i) {
                    $n = (string) ($i->mechanic_note ?? '');
                    return str_starts_with($n, '[DARURAT]') || str_starts_with($n, '[OPSIONAL]');
                });
                $hasFreshCustomerReply = $decidedParts->filter(function ($dp) {
                    return $dp->responded_at && $dp->responded_at->diffInMinutes(now()) <= 10;
                })->isNotEmpty();
            @endphp
            <div data-kanban-search="{{ strtolower($plate . ' ' . $vName . ' ' . $uName . ' ' . $item->booking_code) }}"
                 data-card-source="{{ $isWalkIn ? 'walkin' : 'online' }}"
                 data-card-urgent="{{ $hasFreshCustomerReply ? '1' : '0' }}"
                 data-plate-card="{{ $plate }}"
                 class="hud-card p-3.5 rounded-2xl border {{ $hasFreshCustomerReply ? 'border-amber-400 border-l-4 border-l-amber-400 shadow-[0_0_25px_rgba(245,158,11,0.22)]' : 'border-cyan-500/40 border-l-4 border-l-cyan-400 shadow-[0_0_20px_rgba(6,182,212,0.08)]' }} space-y-2.5">
                <div class="flex items-center justify-between gap-1.5">
                    <span class="hud-plate px-2.5 py-1 rounded-lg border border-cyan-500/40 text-cyan-300 font-mono text-xs font-black tracking-widest">
                        {{ $plate }}
                    </span>
                    <div class="flex items-center gap-1">
                        <span class="px-2 py-0.5 rounded text-xs font-black uppercase {{ $isWalkIn ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-indigo-500/20 text-indigo-300 border border-indigo-400/30' }}">
                            {{ $isWalkIn ? 'WALK-IN' : 'ONLINE' }}
                        </span>
                        @if($hasFreshCustomerReply)
                            <span class="px-2 py-0.5 rounded bg-amber-400 text-slate-950 text-xs font-black uppercase animate-pulse">
                                📢 INFOKAN MEKANIK
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded bg-cyan-500/20 text-cyan-300 border border-cyan-400/30 text-xs font-black uppercase">
                                DIKERJAKAN
                            </span>
                        @endif
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-extrabold text-white leading-snug truncate" title="{{ $vName }}">{{ $vName }}</h3>
                        <span data-pit-since="{{ $sinceTs }}" class="text-xs font-mono font-bold {{ $elapsedM >= 60 ? 'text-rose-400' : ($elapsedM >= 35 ? 'text-amber-300' : 'text-cyan-300') }} shrink-0">
                            ⏱ {{ $elapsedM }}m
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <p class="font-medium text-slate-200 truncate">
                            {{ $uName }} • <span class="text-cyan-400 font-extrabold uppercase">{{ $item->booking_type ?? 'SERVIS' }}</span>
                        </p>
                        @if($runningTotal > 0)
                            <span class="font-mono text-xs font-extrabold text-emerald-400 shrink-0">
                                Rp {{ number_format($runningTotal, 0, ',', '.') }}
                            </span>
                        @endif
                    </div>
                    @if($item->complaint)
                        <p class="text-xs text-slate-200 italic mt-1 line-clamp-1">"{{ $item->complaint }}"</p>
                    @endif

                    @if($decidedParts->isNotEmpty())
                        <div class="mt-2 px-2.5 py-1.5 rounded-xl bg-slate-950/95 border {{ $hasFreshCustomerReply ? 'border-amber-400/60' : 'border-cyan-500/30' }} space-y-1">
                            @foreach($decidedParts as $dp)
                                @php
                                    $isFreshItem = $dp->responded_at && $dp->responded_at->diffInMinutes(now()) <= 10;
                                @endphp
                                <p data-decided-id="{{ $dp->id }}"
                                   data-decided-fresh="{{ $isFreshItem ? '1' : '0' }}"
                                   class="text-xs font-extrabold truncate {{ $dp->approval_status === 'approved' ? 'text-emerald-400' : 'text-amber-300' }}">
                                    {{ $dp->approval_status === 'approved' ? '✓ ACC:' : '⏳ Tunda:' }} {{ $dp->item_name }}
                                </p>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="flex items-center gap-1.5 pt-0.5">
                    <a href="{{ url('/kasir/transaksi/detail/' . $item->booking_code) }}"
                       title="Buka Konsol Pengerjaan & Scan SPK"
                       class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-slate-700 text-xs font-extrabold transition-all">
                        Detail
                    </a>

                    @if(!$isWash)
                        <button type="button"
                                data-no-loader="true"
                                onclick="openPartEscalationModal({{ $item->id }}, '{{ addslashes($plate) }}', '{{ addslashes($vName) }}', '{{ addslashes($uName) }}')"
                                class="px-2.5 py-2 rounded-xl bg-gradient-to-r from-amber-400 to-orange-400 hover:from-amber-300 hover:to-orange-300 text-slate-950 text-xs font-black transition-all cursor-pointer active:scale-95">
                            Part?
                        </button>
                    @endif

                    <form action="{{ route('cashier.update.status') }}" method="POST" data-instant-kanban="true" data-no-loader="true" class="flex-1">
                        @csrf
                        <input type="hidden" name="booking_id" value="{{ $item->id }}">
                        <input type="hidden" name="status" value="waiting_payment">
                        <button type="submit" data-no-loader="true" title="Pindahkan ke Kolom Selesai Tanpa Keluar Kanban" class="w-full py-2 px-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 text-xs font-black transition-all cursor-pointer active:scale-95">
                            Selesai ✓
                        </button>
                    </form>

                    <form action="{{ route('cashier.update.status') }}" method="POST" class="shrink-0">
                        @csrf
                        <input type="hidden" name="booking_id" value="{{ $item->id }}">
                        <input type="hidden" name="status" value="waiting_payment">
                        <input type="hidden" name="redirect_to_pos" value="1">
                        <button type="submit" title="Selesai & Langsung Buka Kasir POS" class="px-2.5 py-2 rounded-xl bg-emerald-950 hover:bg-emerald-900 text-emerald-300 border border-emerald-500/40 text-xs font-black transition-all cursor-pointer active:scale-95">
                            POS ⚡
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="h-44 rounded-2xl border border-dashed border-cyan-500/25 flex flex-col items-center justify-center text-center p-4">
                <p class="text-xs font-black text-cyan-300 uppercase tracking-wider">BELUM ADA UNIT DI PIT</p>
                <p class="text-xs text-slate-400 mt-0.5">Klik "Masuk Pit" dari kolom kiri</p>
            </div>
        @endforelse
    </div>
</div>
