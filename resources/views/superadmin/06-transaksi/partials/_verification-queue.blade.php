@if ($pendingQueue->isNotEmpty())
    <div class="lux-card rounded-2xl bg-white border-2 border-sky-300 shadow-sm overflow-hidden mb-6">
        <div class="px-5 py-4 bg-gradient-to-r from-sky-600 via-blue-600 to-indigo-600 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="flex items-center gap-3">
                <span class="px-2.5 py-1 rounded-lg bg-amber-400 text-slate-950 font-mono text-[10px] font-black uppercase tracking-wider animate-pulse">
                    PRIORITAS VERIFIKASI ({{ $pendingQueue->count() }})
                </span>
                <div>
                    <h2 class="font-hud text-lg font-bold tracking-wide">Antrean Bukti Pembayaran Online / QRIS Pelanggan</h2>
                    <p class="text-[11px] text-sky-100">Periksa nominal dan bukti transfer sebelum mengesahkan pelunasan ke brankas audit.</p>
                </div>
            </div>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 bg-sky-50/30">
            @foreach ($pendingQueue as $pq)
                @php
                    $pqBooking = $pq->booking;
                    $pqVeh     = $pqBooking?->vehicle;
                    $pqClient  = $pqBooking?->user ?? $pq->user;
                    $pqTotal   = $pq->effective_total;
                    $pqProof   = $pq->payment_proof_url;
                @endphp
                <div class="rounded-2xl bg-white border border-sky-200 p-4 shadow-2xs flex flex-col justify-between gap-4">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="font-mono text-xs font-black text-slate-900">{{ $pq->invoice_number }}</span>
                                <div class="text-[11px] font-mono text-slate-500 mt-0.5">
                                    Tiket: <strong class="text-slate-700">{{ $pqBooking->booking_code ?? '-' }}</strong> • {{ optional($pq->updated_at)->timezone('Asia/Jakarta')->format('H:i') }} WIB
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 font-mono text-[10px] font-extrabold uppercase">
                                {{ $pq->payment_method ?? 'QRIS' }}
                            </span>
                        </div>

                        <div class="mt-3 p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1 text-xs">
                            <div class="flex justify-between">
                                <span class="text-slate-500">Pelanggan:</span>
                                <span class="font-bold text-slate-900">{{ $pqClient->name ?? 'Pelanggan' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Unit:</span>
                                <span class="font-mono font-bold text-slate-800">{{ strtoupper($pqVeh->plate_number ?? '-') }} ({{ $pqVeh->vehicle_name ?? '-' }})</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Pengirim Rekening:</span>
                                <span class="font-bold text-sky-800">{{ $pq->sender_name ?: 'Tidak dicantumkan' }}</span>
                            </div>
                            <div class="pt-1.5 mt-1.5 border-t border-slate-200 flex justify-between items-baseline">
                                <span class="text-slate-600 font-bold">Total Tagihan:</span>
                                <span class="font-hud text-xl font-bold text-slate-900">Rp {{ number_format($pqTotal, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        @if ($pqProof)
                            <div class="mt-3">
                                <button type="button"
                                        onclick="openForensicModal({{ $pq->id }})"
                                        class="w-full py-2 px-3 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-200 text-xs font-extrabold flex items-center justify-center gap-2 transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    Lihat Bukti Mutasi & Rincian SPK
                                </button>
                            </div>
                        @else
                            <div class="mt-3 px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-800 font-semibold">
                                Belum ada file gambar bukti transfer terlampir.
                            </div>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100">
                        <form method="POST" action="{{ route('superadmin.transaksi.verify_payment', $pq->id) }}">
                            @csrf
                            <button type="submit"
                                    onclick="return confirm('Sahkan pembayaran invoice {{ $pq->invoice_number }} sebesar Rp {{ number_format($pqTotal, 0, ',', '.') }}?')"
                                    class="w-full py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-xs transition cursor-pointer">
                                ✓ Sahkan Lunas
                            </button>
                        </form>

                        <button type="button"
                                onclick="openRejectModal({{ $pq->id }}, '{{ e($pq->invoice_number) }}')"
                                class="w-full py-2.5 px-3 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-xs font-extrabold transition cursor-pointer">
                            ✕ Tolak Bukti
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
