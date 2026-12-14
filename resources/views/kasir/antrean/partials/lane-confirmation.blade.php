<div class="hud-lane rounded-3xl border border-amber-500/35 shadow-xl p-3.5 space-y-3 min-h-[600px]">
    <div class="flex items-center justify-between px-1.5 pb-2.5 border-b border-amber-500/20">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-ping"></span>
            <h2 class="text-xs font-black text-amber-300 uppercase tracking-wider">3. BUTUH KONFIRMASI</h2>
        </div>
        <span class="px-2.5 py-0.5 rounded-full bg-amber-400 text-slate-950 text-xs font-black">
            {{ $listKonfirmasi->count() }} Tiket
        </span>
    </div>

    <div data-lane-scroll="col-3" class="space-y-3 max-h-[72vh] overflow-y-auto hud-scroll pr-0.5">
        @forelse($listKonfirmasi as $item)
            @php
                $veh      = $item->vehicle ?? $item->kendaraan;
                $plate    = strtoupper($veh->plate_number ?? 'NON-PLAT');
                $vName    = $veh->vehicle_name ?? 'Kendaraan Terdaftar';
                $uName    = $item->user->name ?? 'Pelanggan Walk-In';
                $uPhone   = trim((string) ($item->user->phone_number ?? $item->user->phone ?? ''));
                $pending  = $item->pendingPartItems ?? collect();
                $isWalkIn = \App\Support\WorkshopPresenter::isWalkIn($item);
                $rawWa    = \App\Support\WorkshopPresenter::formatWhatsappNumber($uPhone);

                $decidedPartsCol3 = ($item->items ?? collect())->whereIn('approval_status', ['approved', 'rejected'])->filter(function ($i) {
                    $n = (string) ($i->mechanic_note ?? '');
                    return str_starts_with($n, '[DARURAT]') || str_starts_with($n, '[OPSIONAL]');
                });

                $firstPending = $pending->first();
                $minutesWaiting = $firstPending && $firstPending->created_at
                    ? (int) $firstPending->created_at->diffInMinutes(now())
                    : 0;
                $isOverdue = $pending->isNotEmpty() && $minutesWaiting >= 3;

                $partLinesWa = $pending->map(function ($p) {
                    $rawN = (string) ($p->mechanic_note ?? '');
                    $urg  = str_starts_with($rawN, '[DARURAT]') ? 'DARURAT' : 'TIDAK DARURAT';
                    $cleanN = trim((string) preg_replace('/^\[(DARURAT|OPSIONAL|SPK_AWAL|DIAGNOSA_AWAL)\]\s*/', '', $rawN));
                    $harga = number_format((int) $p->agreed_price, 0, ',', '.');
                    return "• *{$p->item_name}* ({$urg}) — Rp {$harga}" . ($cleanN !== '' ? " ({$cleanN})" : '');
                })->join("\n");

                $totalPendingWa = number_format((int) $pending->sum('agreed_price'), 0, ',', '.');

                if ($isWalkIn) {
                    $waConfirmText = "Halo *{$uName}*,\n"
                        . "Saat mekanik mengerjakan kendaraan *{$vName} ({$plate})* (Tiket *{$item->booking_code}*) di *Auto Barito Garage*, ditemukan bagian/sparepart lain yang ikut bermasalah:\n\n"
                        . ($partLinesWa !== '' ? $partLinesWa : "• Sparepart tambahan temuan mekanik") . "\n"
                        . ($pending->count() > 1 ? "\n*Total Estimasi Tambahan: Rp {$totalPendingWa}*\n" : "\n")
                        . "Apakah Anda setuju untuk langsung diganti sekalian atau dipakai dulu sementara? Silakan balas pesan ini (*SETUJU GANTI* / *PAKAI DULU*) atau konfirmasi ke kasir di ruang tunggu. Terima kasih!";
                } else {
                    $waConfirmText = "Halo *{$uName}*,\n"
                        . "Saat mekanik mengerjakan kendaraan *{$vName} ({$plate})* (Tiket *{$item->booking_code}*) di *Auto Barito Garage*, ditemukan bagian/sparepart lain yang ikut bermasalah:\n\n"
                        . ($partLinesWa !== '' ? $partLinesWa : "• Sparepart tambahan temuan mekanik") . "\n"
                        . ($pending->count() > 1 ? "\n*Total Estimasi Tambahan: Rp {$totalPendingWa}*\n" : "\n")
                        . "Mohon konfirmasi persetujuan Anda melalui Dashboard Pelanggan:\n"
                        . url('/customer/dashboard') . "\n\n"
                        . "Atau balas pesan ini (*SETUJU GANTI* / *PAKAI DULU*). Terima kasih!";
                }
            @endphp

            <div data-kanban-search="{{ strtolower($plate . ' ' . $vName . ' ' . $uName . ' ' . $item->booking_code) }}"
                 data-card-source="{{ $isWalkIn ? 'walkin' : 'online' }}"
                 data-card-urgent="1"
                 data-booking-card-id="{{ $item->id }}"
                 class="hud-card p-3.5 rounded-2xl border {{ $isOverdue ? 'border-rose-500/70 border-l-4 border-l-rose-500 shadow-[0_0_25px_rgba(244,63,94,0.16)]' : 'border-amber-500/45 border-l-4 border-l-amber-400' }} space-y-2.5">

                <div class="flex items-center justify-between gap-1.5">
                    <span class="hud-plate px-2.5 py-1 rounded-lg border border-amber-400/40 text-amber-300 font-mono text-xs font-black tracking-widest">
                        {{ $plate }}
                    </span>
                    <div class="flex items-center gap-1">
                        <span class="px-2 py-0.5 rounded text-xs font-black uppercase {{ $isWalkIn ? 'bg-amber-500/20 text-amber-300 border border-amber-400/30' : 'bg-indigo-500/20 text-indigo-300 border border-indigo-400/30' }}">
                            {{ $isWalkIn ? 'WALK-IN' : 'ONLINE' }}
                        </span>
                        @if($pending->isNotEmpty())
                            <span class="px-2 py-0.5 rounded-full {{ $isOverdue ? 'bg-rose-600 text-white animate-pulse' : 'bg-amber-500/20 text-amber-300 border border-amber-400/30' }} text-xs font-black uppercase">
                                ⏳ {{ $minutesWaiting }}m • {{ $pending->count() }} Part
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-400/30 text-xs font-black uppercase">
                                MENUNGGU PART
                            </span>
                        @endif
                    </div>
                </div>

                <div class="p-2.5 rounded-xl bg-slate-950/95 border border-slate-800 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-extrabold text-white truncate" title="{{ $vName }}">{{ $vName }}</h3>
                        <span class="text-xs font-mono text-slate-300 shrink-0">{{ $item->booking_code }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="text-slate-200 truncate">{{ $uName }}</span>
                        @if($uPhone !== '')
                            <button type="button" data-no-loader="true" onclick="copyOwnerPhone('{{ addslashes($uPhone) }}')" title="Salin Nomor WA"
                                    class="font-mono font-bold text-emerald-400 hover:text-emerald-300 shrink-0 cursor-pointer">
                                📱 {{ $uPhone }} ⧉
                            </button>
                        @else
                            <span class="font-mono text-slate-300 shrink-0">Walk-in (Tanpa WA)</span>
                        @endif
                    </div>
                </div>

                @if($decidedPartsCol3->isNotEmpty())
                    <div class="px-2.5 py-1.5 rounded-xl bg-slate-950/95 border border-emerald-500/40 space-y-1">
                        @foreach($decidedPartsCol3 as $dp)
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

                @if($isOverdue)
                    <div class="px-3 py-2 rounded-xl bg-rose-950/80 border border-rose-500/40 text-xs font-extrabold text-rose-200">
                        ⚠️ > 3 menit belum dibalas! Segera klik <strong>WA</strong> di bawah.
                    </div>
                @endif

                <div class="flex items-center gap-1.5">
                    <button type="button"
                            data-no-loader="true"
                            onclick="togglePartDrawer({{ $item->id }})"
                            id="toggleBtn-{{ $item->id }}"
                            class="flex-1 py-2 px-3 rounded-xl {{ $pending->isEmpty() ? 'bg-gradient-to-r from-amber-400 to-orange-400 hover:from-amber-300 hover:to-orange-300 text-slate-950' : 'bg-slate-800 hover:bg-slate-700 text-amber-300 border border-amber-400/30' }} text-xs font-black uppercase tracking-wider flex items-center justify-center gap-1.5 transition-all cursor-pointer">
                        <span>{{ $pending->isEmpty() ? '+ Input Part' : '📋 Rincian (' . $pending->count() . ')' }}</span>
                        <span id="toggleChevron-{{ $item->id }}" class="text-xs">▼</span>
                    </button>

                    @if($rawWa !== '')
                        <a href="https://wa.me/{{ $rawWa }}?text={{ urlencode($waConfirmText) }}"
                           target="_blank"
                           data-no-loader="true"
                           title="Kirim Konfirmasi ke WhatsApp Pemilik"
                           class="px-3 py-2 rounded-xl {{ $isOverdue ? 'bg-emerald-500 hover:bg-emerald-400 text-slate-950 shadow-[0_0_15px_rgba(16,185,129,0.4)]' : 'bg-emerald-500/20 hover:bg-emerald-500 text-emerald-300 hover:text-slate-950 border border-emerald-400/30' }} text-xs font-black uppercase flex items-center gap-1 transition-all">
                            <span>📲</span> WA
                        </a>
                    @endif

                    @if($pending->isEmpty())
                        <form action="{{ route('cashier.update.status') }}" method="POST" data-instant-kanban="true" data-no-loader="true">
                            @csrf
                            <input type="hidden" name="booking_id" value="{{ $item->id }}">
                            <input type="hidden" name="status" value="processing">
                            <button type="submit" data-no-loader="true" title="Kembalikan ke Pit" class="px-2.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-100 border border-slate-700 text-xs font-black cursor-pointer">
                                ← Pit
                            </button>
                        </form>
                    @endif
                </div>

                <div id="partDrawer-{{ $item->id }}" class="hidden space-y-2.5 pt-2.5 border-t border-slate-800">
                    @if($pending->isNotEmpty())
                        <div class="space-y-2">
                            @foreach($pending as $pItem)
                                @php
                                    $rawNote   = (string) ($pItem->mechanic_note ?? '');
                                    $isUrgent  = str_starts_with($rawNote, '[DARURAT]');
                                    $cleanNote = trim((string) preg_replace('/^\[(DARURAT|OPSIONAL|SPK_AWAL|DIAGNOSA_AWAL)\]\s*/', '', $rawNote));
                                @endphp
                                <div class="p-3 rounded-xl bg-slate-950/90 border {{ $isUrgent ? 'border-rose-500/40' : 'border-amber-500/30' }} space-y-2">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="px-2 py-0.5 rounded text-xs font-black uppercase {{ $isUrgent ? 'bg-rose-600 text-white' : 'bg-amber-400 text-slate-950' }}">
                                            {{ $isUrgent ? '🔴 DARURAT' : '🟡 TIDAK DARURAT' }}
                                        </span>
                                        <span class="font-mono text-xs font-black text-emerald-400">
                                            Rp {{ number_format($pItem->agreed_price, 0, ',', '.') }}
                                        </span>
                                    </div>
                                    <p class="text-sm font-extrabold text-white">{{ $pItem->item_name }}</p>
                                    @if($cleanNote !== '')
                                        <p class="text-xs text-slate-200 italic">"{{ $cleanNote }}"</p>
                                    @endif

                                    <div class="flex items-center gap-1.5 pt-0.5">
                                        <form action="{{ route('kasir.transaksi.item.decide', $pItem->id) }}" method="POST" data-instant-kanban="true" data-no-loader="true" class="flex-1">
                                            @csrf
                                            <input type="hidden" name="decision" value="approved">
                                            <button type="submit" data-no-loader="true" class="w-full py-2 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black uppercase cursor-pointer">
                                                ✓ ACC Ganti
                                            </button>
                                        </form>
                                        <form action="{{ route('kasir.transaksi.item.decide', $pItem->id) }}" method="POST" data-instant-kanban="true" data-no-loader="true" class="flex-1">
                                            @csrf
                                            <input type="hidden" name="decision" value="rejected">
                                            <button type="submit" data-no-loader="true" class="w-full py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-100 text-xs font-black uppercase cursor-pointer">
                                                ⏳ Pakai Dulu
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <form action="{{ route('cashier.update.status') }}" method="POST"
                          data-instant-kanban="true"
                          data-no-loader="true"
                          oninput="recalcDrawerPartsTotal(this)"
                          onfocusin="isTypingPart = true"
                          onfocusout="isTypingPart = false"
                          class="p-3 rounded-2xl bg-slate-950/95 border border-slate-800 space-y-2.5">
                        @csrf
                        <input type="hidden" name="booking_id" value="{{ $item->id }}">
                        <input type="hidden" name="status" value="waiting_approval">

                        <div class="flex items-center justify-between">
                            <span class="text-xs font-black text-amber-400 uppercase tracking-widest">
                                TAMBAH TEMUAN PART
                            </span>
                            <button type="button" data-no-loader="true" onclick="togglePartDrawer({{ $item->id }})" class="text-xs font-bold text-slate-300 hover:text-white cursor-pointer">
                                Tutup ✕
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-1 p-1 rounded-xl bg-slate-900 border border-slate-800">
                            <button type="button" data-no-loader="true"
                                    onclick="switchPartInputMode(this, 'preset')"
                                    class="js-tab-preset py-1.5 px-2 rounded-lg bg-amber-400 text-slate-950 text-xs font-black uppercase tracking-wider transition-all cursor-pointer">
                                ⚡ Pilih Preset
                            </button>
                            <button type="button" data-no-loader="true"
                                    onclick="switchPartInputMode(this, 'manual')"
                                    class="js-tab-manual py-1.5 px-2 rounded-lg text-slate-200 hover:text-white text-xs font-black uppercase tracking-wider transition-all cursor-pointer">
                                ✍️ Input Manual
                            </button>
                        </div>

                        <div class="js-panel-preset space-y-1.5">
                            <p class="text-xs font-bold text-slate-200">Klik sparepart umum untuk isi otomatis:</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($quickPresets as $qp)
                                    <button type="button" data-no-loader="true"
                                            onclick="applyCardPartPreset(this, '{{ addslashes($qp['name']) }}', {{ $qp['price'] }}, '{{ $qp['urg'] }}', '{{ addslashes($qp['note']) }}')"
                                            class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-amber-400 text-slate-100 hover:text-slate-950 border border-slate-700 text-xs font-extrabold transition-all cursor-pointer">
                                        + {{ $qp['label'] }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="js-panel-manual hidden p-2.5 rounded-xl bg-cyan-950/35 border border-cyan-500/30 space-y-1.5">
                            <p class="text-xs font-black text-cyan-300 uppercase tracking-wider">
                                ✍️ Mode Manual (Part Tidak Ada di Daftar)
                            </p>
                            <select onchange="applyManualCategoryPrefix(this)"
                                    class="w-full px-2.5 py-2 rounded-lg bg-slate-900 border border-slate-700 text-xs font-bold text-slate-100 focus:outline-none focus:border-cyan-400">
                                <option value="">-- Pilih Sistem Kendaraan (Opsional) --</option>
                                <option value="Mesin / Transmisi">🔧 Sistem Mesin & Transmisi</option>
                                <option value="Pengereman">🛑 Sistem Pengereman</option>
                                <option value="Kaki-Kaki & Suspensi">🛞 Kaki-Kaki & Suspensi</option>
                                <option value="Kelistrikan & Sensor">⚡ Kelistrikan, ECU & Sensor</option>
                                <option value="Pendingin / Radiator / AC">❄️ Pendingin, Radiator & AC</option>
                                <option value="Body / Aksesoris">🚘 Body, Kaca & Aksesoris</option>
                            </select>
                        </div>

                        <div class="js-parts-rows-container space-y-2.5">
                            <div class="js-part-row p-2.5 rounded-xl bg-slate-900/70 border border-slate-800 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="js-row-label text-xs font-black uppercase tracking-wider text-slate-200">Komponen #1</span>
                                </div>

                                <div class="grid grid-cols-2 gap-1.5">
                                    <label class="cursor-pointer">
                                        <input type="radio" name="parts[0][urgency]" value="emergency" class="peer sr-only js-urg-emergency" checked>
                                        <div class="py-1.5 px-2 rounded-xl bg-slate-900 border border-slate-700 peer-checked:border-rose-500 peer-checked:bg-rose-950/70 text-center text-xs font-black text-rose-300 transition-all">
                                            🔴 DARURAT
                                        </div>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="parts[0][urgency]" value="optional" class="peer sr-only js-urg-optional">
                                        <div class="py-1.5 px-2 rounded-xl bg-slate-900 border border-slate-700 peer-checked:border-amber-400 peer-checked:bg-amber-950/60 text-center text-xs font-black text-amber-300 transition-all">
                                            🟡 TIDAK DARURAT
                                        </div>
                                    </label>
                                </div>

                                <input type="text" name="parts[0][part_name]" required placeholder="Ketik nama sparepart yang kendala..."
                                       class="js-part-name w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 focus:border-cyan-400 focus:outline-none text-xs font-bold text-white placeholder-slate-400">

                                <input type="number" name="parts[0][part_price]" required min="0" step="1000" placeholder="Harga estimasi + pasang (Rp)"
                                       class="js-part-price w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 focus:border-cyan-400 focus:outline-none font-mono text-xs font-black text-emerald-300 placeholder-slate-400">

                                <input type="text" name="parts[0][mechanic_note]" placeholder="Catatan mekanik / kondisi kerusakan..."
                                       class="js-part-note w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 focus:border-cyan-400 focus:outline-none text-xs text-slate-100 placeholder-slate-400">
                            </div>
                        </div>

                        <button type="button" data-no-loader="true" onclick="addExtraPartRow(this)"
                                class="w-full py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-cyan-300 border border-dashed border-cyan-500/40 text-xs font-black uppercase tracking-wider transition-all cursor-pointer">
                            + Tambah Komponen Lain (Multi-Part)
                        </button>

                        <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-xs">
                            <span class="font-bold text-slate-200">Estimasi Tambahan:</span>
                            <span class="js-drawer-parts-total font-mono font-black text-emerald-400">Rp 0</span>
                        </div>

                        <button type="submit" data-no-loader="true" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-amber-400 to-orange-400 hover:from-amber-300 hover:to-orange-300 text-slate-950 text-xs font-black uppercase tracking-wider shadow-lg transition-all cursor-pointer active:scale-95">
                            Kirim ke Dashboard Pemilik →
                        </button>
                    </form>

                    <button type="button" data-no-loader="true" onclick="togglePartDrawer({{ $item->id }})"
                            class="w-full py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-slate-200 hover:text-white border border-slate-800 text-xs font-black uppercase tracking-wider transition-all cursor-pointer">
                        ▲ Tutup Rincian & Kembalikan Ukuran Kartu
                    </button>
                </div>
            </div>
        @empty
            <div class="h-44 rounded-2xl border border-dashed border-amber-500/25 flex flex-col items-center justify-center text-center p-4">
                <p class="text-xs font-black text-amber-300 uppercase tracking-wider">TIDAK ADA HOLD</p>
                <p class="text-xs text-slate-400 mt-0.5">Semua part & estimasi aman</p>
            </div>
        @endforelse
    </div>
</div>
