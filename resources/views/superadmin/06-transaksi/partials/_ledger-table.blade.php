<div class="lux-card rounded-2xl bg-white border border-slate-200/90 overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200/80 bg-gradient-to-r from-slate-50 via-amber-50/40 to-white flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <div class="text-[10px] font-mono font-extrabold uppercase tracking-widest text-amber-800">
                MASTER FINANCIAL LEDGER
            </div>
            <h2 class="font-hud text-lg font-bold text-slate-900 tracking-wide">
                Daftar Seluruh Transaksi & Kontrol Penguncian Audit
            </h2>
        </div>
        <div class="text-xs font-mono font-bold text-slate-500">
            Menampilkan {{ $transaksis->firstItem() ?? 0 }}–{{ $transaksis->lastItem() ?? 0 }} dari {{ $transaksis->total() }} transaksi
        </div>
    </div>

    {{-- TAMPILAN MOBILE RESPONSIVE (< 768px) --}}
    <div class="md:hidden divide-y divide-slate-200 bg-white">
        @forelse ($transaksis as $trx)
            @php
                $booking         = $trx->booking;
                $veh             = $booking?->vehicle;
                $client          = $booking?->user ?? $trx->user;
                $effStatus       = $trx->effective_payment_status;
                $effTotal        = $trx->effective_total;
                $isLocked        = (bool) ($trx->is_locked ?? true);
                $isZeroPaid      = ($effStatus === 'paid' && $effTotal <= 0);
                $invalidVerifier = $trx->verifier && strtolower(trim((string) $trx->verifier->role)) === 'customer';
            @endphp
            <div class="p-4 space-y-2.5 {{ $isZeroPaid ? 'bg-rose-50/50' : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-mono font-black text-slate-900 text-xs">{{ $trx->invoice_number ?? '-' }}</div>
                        <div class="font-mono text-[11px] font-bold text-indigo-700">{{ $booking->booking_code ?? 'TANPA TIKET' }}</div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-black {{ $isLocked ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-orange-600 text-white' }}">
                        {{ $isLocked ? 'LOCKED' : 'UNLOCKED' }}
                    </span>
                </div>

                <div class="text-xs">
                    <span class="font-bold text-slate-900">{{ $client->name ?? 'Pelanggan Walk-In' }}</span>
                    <span class="font-mono font-bold text-slate-600"> • {{ strtoupper($veh->plate_number ?? '-') }}</span>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <span class="font-mono font-black text-sm text-slate-900">Rp {{ number_format($effTotal, 0, ',', '.') }}</span>
                    <span class="px-2 py-0.5 rounded font-mono text-[10px] font-extrabold uppercase bg-slate-100 text-slate-800">
                        {{ strtoupper((string) ($trx->payment_method ?? 'CASH')) }} • {{ strtoupper($effStatus) }}
                    </span>
                </div>

                @if ($isZeroPaid || $invalidVerifier)
                    <div class="px-2.5 py-1 rounded bg-rose-100 text-rose-800 font-mono text-[10px] font-black">
                        ⚠ ANOMALI DATA: Jalankan php artisan barito:audit-integrity --fix
                    </div>
                @endif

                <div class="flex flex-wrap gap-1.5 pt-1">
                    <button type="button" onclick="openForensicModal({{ $trx->id }})" class="px-3 py-1.5 rounded-lg bg-slate-900 text-amber-300 font-mono text-[10.5px] font-extrabold">Detail</button>
                    @if ($isLocked)
                        <button type="button" onclick="openUnlockModal({{ $trx->id }}, '{{ e($trx->invoice_number) }}')" class="px-3 py-1.5 rounded-lg bg-amber-100 text-amber-900 border border-amber-300 font-mono text-[10.5px] font-extrabold">Unlock</button>
                    @else
                        <button type="button" onclick="openEditNominalModal({{ $trx->id }})" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white font-mono text-[10.5px] font-extrabold">Koreksi Rp</button>
                    @endif
                    @if ($booking?->booking_code)
                        <a href="{{ route('superadmin.transaksi.struk', $booking->booking_code) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-mono text-[10.5px] font-extrabold">Struk ↗</a>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-xs text-slate-500 font-semibold">Tidak ditemukan data transaksi.</div>
        @endforelse
    </div>

    {{-- TAMPILAN DESKTOP LEDGER (>= 768px) --}}
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-900 text-amber-300 text-[10px] font-mono font-extrabold uppercase tracking-wider">
                    <th class="py-3.5 px-4">Invoice & Tiket</th>
                    <th class="py-3.5 px-4">Customer & Kendaraan</th>
                    <th class="py-3.5 px-4">Metode & Status Bayar</th>
                    <th class="py-3.5 px-4 text-right">Rincian Nominal</th>
                    <th class="py-3.5 px-4 text-center">Kunci Audit</th>
                    <th class="py-3.5 px-4 text-right">Kendali SuperAdmin</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs bg-white">
                @forelse ($transaksis as $trx)
                    @php
                        $booking         = $trx->booking;
                        $veh             = $booking?->vehicle;
                        $client          = $booking?->user ?? $trx->user;
                        $effStatus       = $trx->effective_payment_status;
                        $effTotal        = $trx->effective_total;
                        $isLocked        = (bool) ($trx->is_locked ?? true);
                        $hasVariance     = $booking && (int) $booking->total_price > 0 && (int) $booking->total_price !== $effTotal;
                        $isZeroPaid      = ($effStatus === 'paid' && $effTotal <= 0);
                        $invalidVerifier = $trx->verifier && strtolower(trim((string) $trx->verifier->role)) === 'customer';

                        $statusBadge = match (true) {
                            $isZeroPaid                        => 'bg-rose-100 text-rose-800 border-rose-300',
                            $effStatus === 'paid'              => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                            $effStatus === 'pending_verification' => 'bg-sky-50 text-sky-800 border-sky-300',
                            $effStatus === 'rejected'          => 'bg-rose-50 text-rose-800 border-rose-300',
                            default                            => 'bg-slate-100 text-slate-700 border-slate-300',
                        };

                        $statusLabel = match (true) {
                            $isZeroPaid                        => 'ANOMALI Rp 0',
                            $effStatus === 'paid'              => 'LUNAS / VERIFIED',
                            $effStatus === 'pending_verification' => 'PERLU VERIFIKASI',
                            $effStatus === 'rejected'          => 'BUKTI DITOLAK',
                            default                            => 'BELUM LUNAS',
                        };
                    @endphp
                    <tr class="odd:bg-white even:bg-slate-50/50 hover:bg-amber-50/50 transition {{ ($isZeroPaid || $invalidVerifier) ? 'bg-rose-50/40' : '' }}">
                        {{-- Kolom 1: Invoice & Tiket --}}
                        <td class="py-3.5 px-4 align-top">
                            <div class="font-mono font-black text-slate-900 text-[12px]">
                                {{ $trx->invoice_number ?? '-' }}
                            </div>
                            <div class="text-[11px] font-mono text-indigo-700 font-bold mt-0.5">
                                {{ $booking->booking_code ?? 'TANPA TIKET' }}
                            </div>
                            <div class="text-[10.5px] text-slate-500 mt-0.5">
                                {{ optional($trx->created_at)->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                            </div>
                        </td>

                        {{-- Kolom 2: Customer & Kendaraan --}}
                        <td class="py-3.5 px-4 align-top">
                            <div class="font-bold text-slate-900">{{ $client->name ?? 'Pelanggan Walk-In' }}</div>
                            <div class="text-[11px] font-mono font-extrabold text-slate-700 mt-0.5">
                                {{ strtoupper($veh->plate_number ?? '-') }}
                                <span class="font-sans font-normal text-slate-500">• {{ $veh->vehicle_name ?? '-' }}</span>
                            </div>
                            <div class="mt-1">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px] uppercase">
                                    {{ $booking->booking_type ?? 'Transaksi' }}
                                </span>
                            </div>
                        </td>

                        {{-- Kolom 3: Metode & Status Bayar --}}
                        <td class="py-3.5 px-4 align-top">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded font-mono text-[10px] font-extrabold uppercase {{ strtolower((string) $trx->payment_method) === 'cash' ? 'bg-emerald-100 text-emerald-900' : 'bg-indigo-100 text-indigo-900' }}">
                                    {{ strtoupper((string) ($trx->payment_method ?? 'CASH')) }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full border font-mono text-[10px] font-extrabold {{ $statusBadge }}">
                                    {{ $statusLabel }}
                                </span>
                            </div>

                            @if ($invalidVerifier)
                                <div class="text-[10px] text-rose-700 font-extrabold mt-1">
                                    ⚠ Verifikator tidak valid ({{ $trx->verifier->name }})
                                </div>
                            @elseif ($trx->verifier)
                                <div class="text-[10px] text-emerald-700 font-semibold mt-1">
                                    Sah oleh: {{ $trx->verifier->name }}
                                </div>
                            @elseif ($effStatus === 'rejected' && $trx->rejection_reason)
                                <div class="text-[10px] text-rose-700 font-semibold mt-1 max-w-[220px] truncate" title="{{ $trx->rejection_reason }}">
                                    Alasan: {{ $trx->rejection_reason }}
                                </div>
                            @endif
                        </td>

                        {{-- Kolom 4: Rincian Nominal --}}
                        <td class="py-3.5 px-4 align-top text-right">
                            <div class="font-mono font-black text-slate-900 text-sm">
                                Rp {{ number_format($effTotal, 0, ',', '.') }}
                            </div>
                            <div class="text-[10.5px] font-mono text-slate-500 mt-0.5">
                                Sub: {{ number_format((int) $trx->subtotal, 0, ',', '.') }} | Pajak: {{ number_format((int) $trx->tax_amount, 0, ',', '.') }}
                            </div>
                            @if ($hasVariance)
                                <span class="inline-block mt-1 px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-mono text-[9.5px] font-black">
                                    ⚠ SELISIH TIKET (Rp {{ number_format((int) $booking->total_price, 0, ',', '.') }})
                                </span>
                            @endif
                        </td>

                        {{-- Kolom 5: Kunci Audit --}}
                        <td class="py-3.5 px-4 align-top text-center">
                            @if ($isLocked)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 border border-amber-300 font-mono text-[10px] font-black">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                    LOCKED
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-orange-600 text-white font-mono text-[10px] font-black shadow-2xs">
                                    UNLOCKED
                                </span>
                                @if ($trx->unlock_reason)
                                    <div class="text-[10px] text-orange-800 font-semibold mt-1 max-w-[150px] mx-auto truncate" title="{{ $trx->unlock_reason }}">
                                        "{{ $trx->unlock_reason }}"
                                    </div>
                                @endif
                            @endif
                        </td>

                        {{-- Kolom 6: Kendali SuperAdmin --}}
                        <td class="py-3.5 px-4 align-top text-right">
                            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                <button type="button"
                                        onclick="openForensicModal({{ $trx->id }})"
                                        class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-amber-300 font-mono text-[10.5px] font-extrabold transition cursor-pointer"
                                        title="Inspeksi Forensik & Audit Trail">
                                    Detail
                                </button>

                                @if (in_array($effStatus, ['pending_verification', 'rejected', 'unpaid'], true) && $effTotal > 0)
                                    <form method="POST" action="{{ route('superadmin.transaksi.verify_payment', $trx->id) }}" class="inline">
                                        @csrf
                                        <button type="submit"
                                                onclick="return confirm('Sahkan lunas invoice {{ $trx->invoice_number }}?')"
                                                class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-mono text-[10.5px] font-extrabold transition cursor-pointer">
                                            ✓ Verify
                                        </button>
                                    </form>
                                @endif

                                @if ($isLocked)
                                    <button type="button"
                                            onclick="openUnlockModal({{ $trx->id }}, '{{ e($trx->invoice_number) }}')"
                                            class="px-2.5 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 font-mono text-[10.5px] font-extrabold transition cursor-pointer">
                                        Unlock
                                    </button>
                                @else
                                    <button type="button"
                                            onclick="openEditNominalModal({{ $trx->id }})"
                                            class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-mono text-[10.5px] font-extrabold transition cursor-pointer">
                                        Koreksi Rp
                                    </button>

                                    <form method="POST" action="{{ route('superadmin.transaksi.lock', $trx->id) }}" class="inline">
                                        @csrf
                                        <button type="submit"
                                                class="px-2.5 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-800 font-mono text-[10.5px] font-extrabold transition cursor-pointer">
                                            Lock
                                        </button>
                                    </form>
                                @endif

                                @if ($booking?->booking_code)
                                    <a href="{{ route('superadmin.transaksi.struk', $booking->booking_code) }}"
                                       target="_blank"
                                       class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-mono text-[10.5px] font-extrabold transition"
                                       title="Buka Struk Resmi">
                                        Struk ↗
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-500 font-semibold">
                            Tidak ditemukan data transaksi yang sesuai dengan filter saat ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($transaksis->hasPages())
        <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/70">
            {{ $transaksis->links() }}
        </div>
    @endif
</div>
