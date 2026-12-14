<div class="hud-lane rounded-3xl border border-emerald-500/30 shadow-xl p-3.5 space-y-3 min-h-[600px]">
    <div class="flex items-center justify-between px-1.5 pb-2.5 border-b border-emerald-500/20">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
            <h2 class="text-xs font-black text-emerald-300 uppercase tracking-wider">4. SELESAI (KASIR)</h2>
        </div>
        <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 text-xs font-black">
            {{ $listSelesai->count() }} Tiket
        </span>
    </div>

    <div data-lane-scroll="col-4" class="space-y-3 max-h-[72vh] overflow-y-auto hud-scroll pr-0.5">
        @forelse($listSelesai as $item)
            @php
                $veh           = $item->vehicle ?? $item->kendaraan;
                $plate         = strtoupper($veh->plate_number ?? 'NON-PLAT');
                $vName         = $veh->vehicle_name ?? 'Kendaraan Terdaftar';
                $uName         = $item->user->name ?? 'Pelanggan Walk-In';
                $uPhone        = trim((string) ($item->user->phone_number ?? $item->user->phone ?? ''));
                $total         = (int) ($item->total_price ?: ($item->approvedItems ?? collect())->sum('agreed_price'));
                $onlineConfirm = ($item->transaksi->payment_status ?? '') === 'pending_verification';
                $isWalkIn      = \App\Support\WorkshopPresenter::isWalkIn($item);
                $rawWaDone     = \App\Support\WorkshopPresenter::formatWhatsappNumber($uPhone);

                $waDoneMsg = urlencode(
                    "Halo *{$uName}*,\n"
                    . "Pengerjaan kendaraan *{$vName} ({$plate})* (Tiket *{$item->booking_code}*) di *Auto Barito Garage* telah *SELESAI*.\n"
                    . "Total Tagihan: *Rp " . number_format($total, 0, ',', '.') . "*\n"
                    . "Silakan menuju meja kasir untuk penyelesaian pembayaran & serah terima kunci. Terima kasih!"
                );
            @endphp
            <div data-kanban-search="{{ strtolower($plate . ' ' . $vName . ' ' . $uName . ' ' . $item->booking_code) }}"
                 data-card-source="{{ $isWalkIn ? 'walkin' : 'online' }}"
                 data-card-urgent="{{ $onlineConfirm ? '1' : '0' }}"
                 class="hud-card p-3.5 rounded-2xl border border-emerald-500/40 border-l-4 border-l-emerald-400 space-y-2.5">
                <div class="flex items-center justify-between gap-1.5">
                    <span class="hud-plate px-2.5 py-1 rounded-lg border border-emerald-400/40 text-emerald-300 font-mono text-xs font-black tracking-widest">
                        {{ $plate }}
                    </span>
                    <div class="flex items-center gap-1">
                        <span class="px-2 py-0.5 rounded text-xs font-black uppercase {{ $isWalkIn ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-indigo-500/20 text-indigo-300 border border-indigo-400/30' }}">
                            {{ $isWalkIn ? 'WALK-IN' : 'ONLINE' }}
                        </span>
                        @if($onlineConfirm)
                            <span class="px-2 py-0.5 rounded bg-cyan-500 text-slate-950 text-xs font-black uppercase animate-pulse">
                                Bayar Online
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 text-xs font-black uppercase">
                                SIAP BAYAR
                            </span>
                        @endif
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-extrabold text-white truncate" title="{{ $vName }}">{{ $vName }}</h3>
                    <p class="text-xs font-medium text-slate-200 truncate">{{ $uName }}</p>
                    <p class="text-base font-mono font-black text-emerald-400 mt-1">
                        Rp {{ number_format($total, 0, ',', '.') }}
                    </p>
                </div>

                <div class="flex items-center gap-1.5">
                    @if($rawWaDone !== '')
                        <a href="https://wa.me/{{ $rawWaDone }}?text={{ $waDoneMsg }}"
                           target="_blank"
                           data-no-loader="true"
                           title="Info Pelanggan Unit Sudah Selesai via WA"
                           class="px-3 py-2 rounded-xl bg-emerald-500/20 hover:bg-emerald-500 text-emerald-300 hover:text-slate-950 border border-emerald-400/30 text-xs font-black uppercase transition-all shrink-0">
                            📲 WA
                        </a>
                    @endif

                    <a href="{{ url('/kasir/pembayaran?q=' . $item->booking_code) }}"
                       class="flex-1 py-2 px-3 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 text-xs font-black uppercase tracking-wider flex items-center justify-center transition-all shadow-md">
                        Proses Bayar →
                    </a>
                </div>
            </div>
        @empty
            <div class="h-44 rounded-2xl border border-dashed border-emerald-500/25 flex flex-col items-center justify-center text-center p-4">
                <p class="text-xs font-black text-emerald-300 uppercase tracking-wider">BELUM ADA UNIT SELESAI</p>
                <p class="text-xs text-slate-400 mt-0.5">Unit selesai muncul di sini</p>
            </div>
        @endforelse
    </div>
</div>
