<div class="lux-card rounded-2xl bg-white border border-slate-200/90 p-5 sm:p-6 mb-6 relative overflow-hidden">
    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-gradient-to-b from-violet-600 via-amber-500 to-emerald-500"></div>

    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <div class="flex items-start sm:items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-white p-1.5 ring-2 ring-amber-400 flex items-center justify-center shrink-0 shadow-xs">
                <img src="{{ asset('images/Logo Bengkel.png') }}"
                     alt="Logo Resmi Auto Barito Garage"
                     class="w-full h-full object-contain contrast-[1.05]">
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-md bg-violet-600 text-white font-mono text-[10px] font-black uppercase tracking-wider shadow-2xs">
                        MODULE 03 • AUTO-PILOT QUOTA ENGINE
                    </span>
                    <span class="px-2.5 py-0.5 rounded-md bg-emerald-100 text-emerald-800 font-mono text-[10px] font-extrabold uppercase">
                        SET ONCE • AUTO-RUN DAILY
                    </span>
                </div>
                <h1 class="font-hud text-xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1 uppercase">
                    Pengaturan Kuota Harian & Hari Libur
                </h1>
                <p class="text-xs text-slate-600 mt-0.5 font-medium">
                    Kuota <strong class="text-blue-700">Servis</strong> & <strong class="text-indigo-700">Kombo</strong> berjalan otomatis setiap hari, sedangkan <strong class="text-teal-700">Cuci</strong> tanpa batas kuota (Unlimited).
                </p>
            </div>
        </div>

        {{-- Live Sync & Export PDF --}}
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <div class="px-3.5 py-2.5 rounded-xl bg-teal-50 border border-teal-200 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-teal-500 animate-ping"></span>
                <span class="font-mono text-[10px] font-black text-teal-900 uppercase">SYNC PELANGGAN & KASIR</span>
                <span id="kuotaLiveClock" class="font-mono text-[11px] font-extrabold text-slate-800">
                    {{ now('Asia/Jakarta')->format('H:i:s') }} WIB
                </span>
            </div>

            <a href="{{ route('superadmin.kuota.export_pdf', ['bulan' => $selectedMonth ?? now('Asia/Jakarta')->format('Y-m')]) }}"
               target="_blank"
               class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-mono text-[11px] font-black uppercase tracking-wider shadow-xs transition flex items-center gap-2">
                <span>📄 Cetak PDF 1 Bulan</span>
            </a>
        </div>
    </div>

    {{-- BILAH TOMBOL AKSI EKSEKUTIF (MEMBUKA DRAWER DETAIL AGAR LAYAR UTAMA BERSIH) --}}
    <div class="mt-5 pt-4 border-t border-slate-100 flex flex-wrap items-center gap-2.5">
        <span class="font-mono text-[10px] font-black text-slate-400 uppercase tracking-wider mr-1">KENDALI KONFIGURASI:</span>

        <button type="button" onclick="openKuotaDrawer('global')"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-extrabold shadow-xs transition cursor-pointer">
            <span>⚙ Atur Kuota Global & Libur Rutin</span>
            <span class="px-1.5 py-0.5 rounded bg-white/20 font-mono text-[10px]">
                {{ $globalDefaults['kuota_servis'] ?? 15 }} / {{ $globalDefaults['kuota_kombo'] ?? 8 }}
            </span>
        </button>

        <button type="button" onclick="openKuotaDrawer('override')"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-amber-300 text-xs font-extrabold shadow-xs transition cursor-pointer">
            <span>🗓️ Tetapkan Hari Libur / Custom Tanggal</span>
            @if (!empty($holidays))
                <span class="px-1.5 py-0.5 rounded bg-rose-600 text-white font-mono text-[10px]">
                    {{ count($holidays) }} Libur
                </span>
            @endif
        </button>

        <a href="#monthlyEvaluationSection"
           class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 text-xs font-extrabold transition">
            <span>📊 Analisa & Rekomendasi Bulan Depan</span>
        </a>

        <button type="button" id="btnToggleInlineForms" onclick="toggleInlineConfigForms()"
                class="ml-auto inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold border border-slate-200 transition cursor-pointer">
            <span id="inlineFormToggleText">⊞ Tampilkan Form di Halaman</span>
        </button>
    </div>
</div>
