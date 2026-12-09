<div id="monthlyEvaluationSection" class="lux-card rounded-2xl bg-white border border-slate-200/90 overflow-hidden mb-6">
    <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <span class="text-[10px] font-mono font-black uppercase tracking-widest text-violet-700">
                MONTHLY CAPACITY AUDIT • ACUAN EVALUASI KUOTA BULAN BERIKUTNYA
            </span>
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900 mt-0.5">
                Analisa Real-Time Sisa Kuota & Unit Selesai — {{ $monthlyReport['month_label'] }}
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Membandingkan kuota yang ditetapkan vs realisasi terpakai, sisa kuota harian, dan unit yang benar-benar selesai selama 1 bulan penuh.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <form method="GET" action="{{ route('superadmin.kuota') }}" class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5">
                <span class="font-mono text-[10px] font-bold text-slate-500 uppercase">Bulan:</span>
                <input type="month"
                       name="bulan"
                       value="{{ $selectedMonth }}"
                       onchange="this.form.submit()"
                       class="bg-transparent font-mono text-xs font-extrabold text-slate-900 focus:outline-none cursor-pointer">
            </form>

            <a href="{{ route('superadmin.kuota.export_pdf', ['bulan' => $selectedMonth]) }}"
               target="_blank"
               class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-mono text-[11px] font-black uppercase tracking-wider shadow-xs transition flex items-center gap-2">
                <span>📄 Cetak PDF ({{ $monthlyReport['month_label'] }})</span>
            </a>
        </div>
    </div>

    {{-- RINGKASAN KPI 1 BULAN & REKOMENDASI OTOMATIS --}}
    <div class="p-5 sm:p-6 bg-slate-50/70 border-b border-slate-200/80 space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-4 rounded-xl bg-white border border-slate-200">
                <span class="font-mono text-[10px] font-black text-slate-500 uppercase">RATA-RATA SERVIS / HARI</span>
                <div class="font-hud text-2xl font-black text-blue-700 mt-1">
                    {{ $srvEval['avg_used'] ?? 0 }} <span class="font-sans text-xs font-bold text-slate-400">/ {{ $srvEval['avg_quota'] ?? 0 }} kuota</span>
                </div>
                <p class="text-[11px] text-slate-600 mt-1">
                    Rata-rata sisa: <strong class="text-amber-700">{{ $srvEval['avg_sisa'] ?? 0 }} slot/hari</strong> • Selesai: <strong class="text-emerald-700">{{ $srvEval['avg_selesai'] ?? 0 }}/hari</strong>
                </p>
            </div>

            <div class="p-4 rounded-xl bg-white border border-slate-200">
                <span class="font-mono text-[10px] font-black text-slate-500 uppercase">RATA-RATA KOMBO / HARI</span>
                <div class="font-hud text-2xl font-black text-indigo-700 mt-1">
                    {{ $kmbEval['avg_used'] ?? 0 }} <span class="font-sans text-xs font-bold text-slate-400">/ {{ $kmbEval['avg_quota'] ?? 0 }} kuota</span>
                </div>
                <p class="text-[11px] text-slate-600 mt-1">
                    Rata-rata sisa: <strong class="text-amber-700">{{ $kmbEval['avg_sisa'] ?? 0 }} slot/hari</strong> • Selesai: <strong class="text-emerald-700">{{ $kmbEval['avg_selesai'] ?? 0 }}/hari</strong>
                </p>
            </div>

            <div class="p-4 rounded-xl bg-white border border-slate-200">
                <span class="font-mono text-[10px] font-black text-slate-500 uppercase">TOTAL UNIT SELESAI (1 BULAN)</span>
                <div class="font-hud text-2xl font-black text-emerald-700 mt-1">
                    {{ $mSummary['total_selesai'] ?? 0 }} <span class="font-sans text-xs font-bold text-slate-400">/ {{ $mSummary['total_unit'] ?? 0 }} masuk</span>
                </div>
                <p class="text-[11px] text-slate-600 mt-1">
                    Penyelesaian: <strong>{{ $mSummary['completion_rate'] ?? 100 }}%</strong> • Batal/Hangus: <strong class="text-rose-600">{{ $mSummary['total_batal'] ?? 0 }}</strong>
                </p>
            </div>

            <div class="p-4 rounded-xl bg-white border border-slate-200">
                <span class="font-mono text-[10px] font-black text-slate-500 uppercase">TOTAL CUCI & OMZET BULAN INI</span>
                <div class="font-hud text-xl font-black text-slate-900 mt-1">
                    Rp {{ number_format($mSummary['total_omzet'] ?? 0, 0, ',', '.') }}
                </div>
                <p class="text-[11px] text-slate-600 mt-1">
                    Cuci Unlimited: <strong class="text-teal-700">{{ $mSummary['total_cuci'] ?? 0 }} unit</strong> (R4: {{ $mSummary['cuci_r4'] ?? 0 }} • R2: {{ $mSummary['cuci_r2'] ?? 0 }})
                </p>
            </div>
        </div>

        {{-- KARTU KESIMPULAN EVALUASI OTOMATIS UNTUK BULAN BERIKUTNYA --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="p-4 rounded-xl bg-white border-2 border-amber-300 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-mono text-[10px] font-black uppercase text-amber-900">
                        EVALUASI KUOTA SERVIS → ACUAN {{ strtoupper($monthlyReport['next_month_label']) }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded bg-amber-100 text-amber-950 font-mono text-[10px] font-black">
                        {{ $srvEval['status_label'] ?? 'OPTIMAL' }}
                    </span>
                </div>
                <p class="text-xs text-slate-700 leading-relaxed">
                    {{ $srvEval['advice'] ?? '-' }}
                </p>
                <div class="pt-1 flex items-center justify-between">
                    <span class="font-mono text-[11px] font-extrabold text-slate-600">
                        Saran Kuota Servis Bulan Depan: <strong class="text-violet-700">{{ $srvEval['recommended_next'] ?? 15 }} Unit/Hari</strong>
                    </span>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-white border-2 border-indigo-300 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-mono text-[10px] font-black uppercase text-indigo-900">
                        EVALUASI KUOTA KOMBO → ACUAN {{ strtoupper($monthlyReport['next_month_label']) }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded bg-indigo-100 text-indigo-950 font-mono text-[10px] font-black">
                        {{ $kmbEval['status_label'] ?? 'SEIMBANG' }}
                    </span>
                </div>
                <p class="text-xs text-slate-700 leading-relaxed">
                    {{ $kmbEval['advice'] ?? '-' }}
                </p>
                <div class="pt-1 flex flex-wrap items-center justify-between gap-2">
                    <span class="font-mono text-[11px] font-extrabold text-slate-600">
                        Saran Kuota Kombo Bulan Depan: <strong class="text-indigo-700">{{ $kmbEval['recommended_next'] ?? 8 }} Unit/Hari</strong>
                    </span>

                    <form method="POST" action="{{ route('superadmin.kuota.global') }}">
                        @csrf
                        <input type="hidden" name="kuota_servis" value="{{ $srvEval['recommended_next'] ?? 15 }}">
                        <input type="hidden" name="kuota_kombo" value="{{ $kmbEval['recommended_next'] ?? 8 }}">
                        <input type="hidden" name="auto_lock_on_zero" value="1">
                        <input type="hidden" name="apply_today" value="1">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-violet-700 text-amber-300 hover:text-white font-mono text-[10px] font-black uppercase transition cursor-pointer">
                            ⚡ Terapkan Rekomendasi ({{ $srvEval['recommended_next'] ?? 15 }} / {{ $kmbEval['recommended_next'] ?? 8 }})
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- TOMBOL LIPAT / BUKA TABEL HARIAN 1 BULAN PENUH AGAR HALAMAN RINGKAS --}}
        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <p class="text-[11px] text-slate-500 font-medium">
                Klik tombol di samping untuk membuka rincian harian tanggal 1 s/d {{ $monthlyReport['days_in_month'] ?? 30 }} (klik baris tanggal untuk detail unit).
            </p>
            <button type="button" onclick="toggleMonthlyDailyTable()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-violet-700 text-white text-xs font-extrabold shadow-xs transition cursor-pointer">
                <span id="monthlyTableToggleIcon">📋</span>
                <span id="monthlyTableToggleLabel">Lihat Rincian Harian 1 Bulan Penuh ({{ count($dailyRows) }} Hari)</span>
            </button>
        </div>
    </div>

    {{-- TABEL REAL-TIME HARIAN 1 BULAN PENUH (TERSEMBUNYI DEFAULT AGAR RAPI, DIBUKA SAAT DIKLIK) --}}
    <div id="monthlyDailyTableWrapper" class="hidden overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-900 text-white font-mono text-[10px] font-black uppercase tracking-wider">
                    <th class="py-3.5 px-4">Tanggal</th>
                    <th class="py-3.5 px-4">Status Hari</th>
                    <th class="py-3.5 px-4">Servis (Terpakai / Kuota)</th>
                    <th class="py-3.5 px-4">Sisa Kuota Servis</th>
                    <th class="py-3.5 px-4">Kombo (Terpakai / Kuota)</th>
                    <th class="py-3.5 px-4">Sisa Kuota Kombo</th>
                    <th class="py-3.5 px-4">Cuci (∞)</th>
                    <th class="py-3.5 px-4">Unit Selesai</th>
                    <th class="py-3.5 px-4 text-right">Omzet Lunas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                @foreach($dailyRows as $dRow)
                    <tr @if(!$dRow['is_future']) onclick="fetchAndOpenHistoryDate('{{ $dRow['tanggal'] }}')" @endif
                        class="{{ !$dRow['is_open'] ? 'bg-rose-50/60' : ($dRow['is_today'] ? 'bg-amber-50/70' : ($dRow['is_future'] ? 'bg-slate-50/40 text-slate-400' : 'odd:bg-white even:bg-slate-50/40 hover:bg-violet-50/50 cursor-pointer')) }} transition">
                        <td class="py-3 px-4">
                            <div class="flex items-center gap-2">
                                <span class="font-extrabold {{ $dRow['is_future'] ? 'text-slate-500' : 'text-slate-900' }}">
                                    {{ $dRow['hari_label'] }}, {{ $dRow['short_date'] }}
                                </span>
                                @if($dRow['is_today'])
                                    <span class="px-2 py-0.5 rounded bg-amber-400 text-slate-950 font-mono text-[9px] font-black">HARI INI</span>
                                @endif
                            </div>
                        </td>

                        <td class="py-3 px-4 font-mono text-[10px]">
                            @if(!$dRow['is_open'])
                                <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 border border-rose-300 font-black">
                                    LIBUR ({{ $dRow['catatan'] ?? 'Tutup' }})
                                </span>
                            @elseif($dRow['is_future'])
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-500 font-bold">TERJADWAL</span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-extrabold">OPERASIONAL</span>
                            @endif
                        </td>

                        <td class="py-3 px-4 font-mono font-bold">
                            {{ $dRow['is_open'] ? ($dRow['terpakai_servis'] . ' / ' . $dRow['kuota_servis']) : '-' }}
                        </td>

                        <td class="py-3 px-4 font-mono">
                            @if($dRow['is_open'])
                                <span class="px-2 py-0.5 rounded font-black {{ $dRow['sisa_servis'] > 0 ? 'bg-blue-50 text-blue-700' : 'bg-rose-100 text-rose-700' }}">
                                    Sisa {{ $dRow['sisa_servis'] }}
                                </span>
                            @else
                                <span class="text-rose-500 font-bold">Libur</span>
                            @endif
                        </td>

                        <td class="py-3 px-4 font-mono font-bold">
                            {{ $dRow['is_open'] ? ($dRow['terpakai_kombo'] . ' / ' . $dRow['kuota_kombo']) : '-' }}
                        </td>

                        <td class="py-3 px-4 font-mono">
                            @if($dRow['is_open'])
                                <span class="px-2 py-0.5 rounded font-black {{ $dRow['sisa_kombo'] > 0 ? 'bg-indigo-50 text-indigo-700' : 'bg-rose-100 text-rose-700' }}">
                                    Sisa {{ $dRow['sisa_kombo'] }}
                                </span>
                            @else
                                <span class="text-rose-500 font-bold">Libur</span>
                            @endif
                        </td>

                        <td class="py-3 px-4 font-mono font-bold text-teal-700">
                            {{ $dRow['is_open'] ? ($dRow['terpakai_cuci'] . ' Unit') : '-' }}
                        </td>

                        <td class="py-3 px-4 font-mono">
                            @if(!$dRow['is_future'] && $dRow['is_open'])
                                <span class="font-black text-emerald-700">{{ $dRow['selesai_unit'] }} Selesai</span>
                                @if($dRow['batal_unit'] > 0)
                                    <span class="text-[10px] text-rose-500 block">({{ $dRow['batal_unit'] }} Batal/Hangus)</span>
                                @endif
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>

                        <td class="py-3 px-4 text-right font-mono font-extrabold text-slate-900">
                            {{ (!$dRow['is_future'] && $dRow['omzet_lunas'] > 0) ? 'Rp ' . number_format($dRow['omzet_lunas'], 0, ',', '.') : '-' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
