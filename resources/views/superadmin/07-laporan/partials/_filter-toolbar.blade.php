<div class="lux-card rounded-2xl bg-white border border-slate-200/90 p-5 mb-6">
    <form method="GET" action="{{ route('superadmin.laporan') }}" class="space-y-4">
        {{-- Baris 1: Preset Periode Cepat + Rentang Tanggal --}}
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-extrabold">
                <span class="font-mono text-[10px] text-slate-400 uppercase mr-1">PERIODE CEPAT:</span>
                @php
                    $activePeriod = $filters['period'] ?? 'month';
                    $presets = [
                        'today'      => 'Hari Ini',
                        '7d'         => '7 Hari Terakhir',
                        'month'      => 'Bulan Ini',
                        'last_month' => 'Bulan Lalu',
                        'all'        => 'Semua Waktu',
                    ];
                @endphp
                @foreach ($presets as $pKey => $pLabel)
                    <a href="{{ route('superadmin.laporan', ['period' => $pKey]) }}"
                       class="px-3 py-1.5 rounded-lg border transition {{ $activePeriod === $pKey
                           ? 'bg-slate-900 text-amber-300 border-slate-900 shadow-2xs'
                           : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200' }}">
                        {{ $pLabel }}
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-mono text-[10px] font-extrabold uppercase text-slate-400">CUSTOM:</span>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
                       class="px-3 py-1.5 rounded-lg border border-slate-300 font-mono text-xs font-bold text-slate-800">
                <span class="text-slate-400 font-bold">s/d</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
                       class="px-3 py-1.5 rounded-lg border border-slate-300 font-mono text-xs font-bold text-slate-800">
            </div>
        </div>

        {{-- Baris 2: Filter Spesifik Forensic Audit Log --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-[10px] font-mono font-extrabold uppercase tracking-wider text-slate-500 mb-1">
                    Cari Kode Referensi / Aktor / Alasan / IP
                </label>
                <input type="text"
                       name="search"
                       value="{{ $filters['search'] ?? '' }}"
                       placeholder="Contoh: INV-2026, ABG-, UNLOCK, 127.0.0.1..."
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-900 focus:border-amber-500 outline-none">
            </div>

            <div>
                <label class="block text-[10px] font-mono font-extrabold uppercase tracking-wider text-slate-500 mb-1">
                    Tingkat Risiko Audit
                </label>
                <select name="risk_level" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-800 bg-white">
                    <option value="">Semua Tingkat Risiko</option>
                    <option value="critical" @selected(($filters['risk_level'] ?? '') === 'critical')>CRITICAL (Unlock / Reject / Delete)</option>
                    <option value="warning" @selected(($filters['risk_level'] ?? '') === 'warning')>WARNING (Edit Nominal / Override)</option>
                    <option value="normal" @selected(($filters['risk_level'] ?? '') === 'normal')>NORMAL (Verify / Lock / Export)</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-mono font-extrabold uppercase tracking-wider text-slate-500 mb-1">
                    Jenis Aksi
                </label>
                <select name="action" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-800 bg-white">
                    <option value="">Semua Aksi</option>
                    @foreach ($availableActions as $act)
                        <option value="{{ $act }}" @selected(($filters['action'] ?? '') === $act)>{{ $act }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-mono font-extrabold uppercase tracking-wider text-slate-500 mb-1">
                    Aktor Pelaksana
                </label>
                <select name="user_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-800 bg-white">
                    <option value="">Semua Aktor</option>
                    @foreach ($availableActors as $actor)
                        <option value="{{ $actor->id }}" @selected((int) ($filters['user_id'] ?? 0) === (int) $actor->id)>
                            {{ $actor->name }} ({{ strtoupper((string) $actor->role) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="flex-1 py-2 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-black shadow-xs transition cursor-pointer">
                    Terapkan
                </button>
                <a href="{{ route('superadmin.laporan') }}"
                   class="py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-extrabold transition">
                    Reset
                </a>
            </div>
        </div>
    </form>
</div>
