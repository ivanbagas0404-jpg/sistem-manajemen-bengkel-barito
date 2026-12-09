<div class="lux-card rounded-2xl bg-white border border-slate-200/90 p-5 mb-6">
    <form method="GET" action="{{ route('superadmin.transaksi') }}" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            {{-- Pencarian Kata Kunci --}}
            <div class="lg:col-span-2">
                <label class="block text-[10px] font-mono font-extrabold uppercase tracking-wider text-slate-500 mb-1">
                    Cari Invoice / Kode Booking / Plat / Nama
                </label>
                <input type="text"
                       name="q"
                       value="{{ $filters['q'] ?? '' }}"
                       placeholder="Contoh: INV-2026, ABG-, AB 1234 XY, Budi..."
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-900 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none">
            </div>

            {{-- Filter Status Pembayaran --}}
            <div>
                <label class="block text-[10px] font-mono font-extrabold uppercase tracking-wider text-slate-500 mb-1">
                    Status Pembayaran
                </label>
                <select name="payment_status"
                        class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-800 bg-white focus:border-amber-500 outline-none">
                    <option value="">Semua Status</option>
                    <option value="pending_verification" @selected(($filters['payment_status'] ?? '') === 'pending_verification')>Menunggu Verifikasi</option>
                    <option value="paid" @selected(($filters['payment_status'] ?? '') === 'paid')>Lunas (Verified / Paid)</option>
                    <option value="rejected" @selected(($filters['payment_status'] ?? '') === 'rejected')>Ditolak (Rejected)</option>
                    <option value="unpaid" @selected(($filters['payment_status'] ?? '') === 'unpaid')>Belum Dibayar (Unpaid)</option>
                </select>
            </div>

            {{-- Filter Metode Bayar --}}
            <div>
                <label class="block text-[10px] font-mono font-extrabold uppercase tracking-wider text-slate-500 mb-1">
                    Metode Pembayaran
                </label>
                <select name="payment_method"
                        class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-800 bg-white focus:border-amber-500 outline-none">
                    <option value="">Semua Metode</option>
                    <option value="cash" @selected(($filters['payment_method'] ?? '') === 'cash')>Tunai (CASH)</option>
                    <option value="qris" @selected(($filters['payment_method'] ?? '') === 'qris')>QRIS / Transfer</option>
                </select>
            </div>

            {{-- Filter Kunci Audit --}}
            <div>
                <label class="block text-[10px] font-mono font-extrabold uppercase tracking-wider text-slate-500 mb-1">
                    Status Kunci Audit
                </label>
                <select name="lock_state"
                        class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-800 bg-white focus:border-amber-500 outline-none">
                    <option value="">Semua Kunci</option>
                    <option value="locked" @selected(($filters['lock_state'] ?? '') === 'locked')>LOCKED (Terkunci)</option>
                    <option value="unlocked" @selected(($filters['lock_state'] ?? '') === 'unlocked')>UNLOCKED (Terbuka)</option>
                </select>
            </div>

            {{-- Tombol Eksekusi Filter --}}
            <div class="flex items-end gap-2">
                <button type="submit"
                        class="flex-1 py-2 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-black shadow-xs transition cursor-pointer">
                    Terapkan Filter
                </button>
                <a href="{{ route('superadmin.transaksi') }}"
                   class="py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-extrabold transition">
                    Reset
                </a>
            </div>
        </div>

        {{-- Baris Rentang Tanggal + Quick Presets --}}
        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="text-[10px] font-mono font-extrabold uppercase text-slate-400">RENTANG TANGGAL:</span>
                <input type="date"
                       name="date_from"
                       value="{{ $filters['date_from'] ?? '' }}"
                       class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-mono font-bold text-slate-800">
                <span class="text-slate-400 font-bold">s/d</span>
                <input type="date"
                       name="date_to"
                       value="{{ $filters['date_to'] ?? '' }}"
                       class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-mono font-bold text-slate-800">
            </div>

            @php
                $todayDate = now('Asia/Jakarta')->toDateString();
                $weekAgo   = now('Asia/Jakarta')->subDays(6)->toDateString();
                $monthStart = now('Asia/Jakarta')->startOfMonth()->toDateString();
            @endphp
            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                <span class="text-[10px] font-mono uppercase text-slate-400 mr-1">PRESET CEPAT:</span>
                <a href="{{ route('superadmin.transaksi', ['date_from' => $todayDate, 'date_to' => $todayDate]) }}"
                   class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 transition">
                    Hari Ini
                </a>
                <a href="{{ route('superadmin.transaksi', ['date_from' => $weekAgo, 'date_to' => $todayDate]) }}"
                   class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                    7 Hari Terakhir
                </a>
                <a href="{{ route('superadmin.transaksi', ['date_from' => $monthStart, 'date_to' => $todayDate]) }}"
                   class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                    Bulan Ini
                </a>
                <a href="{{ route('superadmin.transaksi', ['lock_state' => 'unlocked']) }}"
                   class="px-2.5 py-1 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-800 border border-orange-200 transition">
                    Hanya Unlocked
                </a>
            </div>
        </div>
    </form>
</div>
