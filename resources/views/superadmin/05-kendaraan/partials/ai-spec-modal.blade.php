<div id="aiSpecModal" class="fixed inset-0 z-50 hidden bg-slate-950/75 backdrop-blur-xs p-4 flex items-center justify-center overflow-y-auto"
     onclick="if (event.target === this) closeAiSpecModal()">
    <div class="bg-white w-full max-w-4xl rounded-3xl border-2 border-cyan-400 shadow-2xl overflow-hidden my-auto">
        {{-- Header --}}
        <div class="px-6 py-4 bg-gradient-to-r from-[#070A12] via-[#0F172A] to-[#1E293B] text-white flex items-center justify-between border-b border-cyan-500/30">
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-cyan-400/20 border border-cyan-400/40 text-cyan-300 font-mono text-[10px] font-black tracking-widest">
                    <span>🤖 ABG AUTOMOTIVE AI INTELLIGENCE</span>
                </div>
                <h3 class="font-hud text-lg sm:text-xl font-bold text-white mt-1">
                    Global Vehicle Generation, Chassis & Engine Code Decoder
                </h3>
                <p class="text-[11px] text-slate-300">
                    Cari nama kendaraan atau kode mesin/sasis (contoh: <b class="text-amber-300">Innova</b>, <b class="text-amber-300">2KD</b>, <b class="text-amber-300">2GD</b>, <b class="text-amber-300">GK5</b>, <b class="text-amber-300">GE8</b>, <b class="text-amber-300">Fortuner</b>, <b class="text-amber-300">NMAX</b>).
                </p>
            </div>
            <button type="button" onclick="closeAiSpecModal()" class="text-slate-400 hover:text-white font-mono text-base font-bold cursor-pointer">✕</button>
        </div>

        {{-- Search & Quick Chips --}}
        <div class="p-5 bg-slate-50 border-b border-slate-200 space-y-3">
            <div class="flex flex-col sm:flex-row gap-2.5">
                <input id="aiSpecQueryInput" type="text"
                       placeholder="Ketik mobil/motor atau kode mesin (contoh: Innova, GK5, GE8, 2KD, Pajero, CBR250RR)..."
                       onkeydown="if (event.key === 'Enter') { event.preventDefault(); runAiSpecDecode(); }"
                       class="flex-1 px-4 py-3 rounded-2xl bg-white border-2 border-slate-300 focus:border-cyan-500 text-xs font-extrabold text-slate-900 focus:outline-none">
                <button type="button" onclick="runAiSpecDecode()"
                        class="px-5 py-3 rounded-2xl bg-slate-950 hover:bg-slate-800 text-cyan-300 font-extrabold text-xs shadow transition cursor-pointer shrink-0">
                    🤖 Analisis Spesifikasi Global
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                <span class="font-mono font-bold text-slate-500 mr-1">Pencarian Cepat:</span>
                @foreach (['Innova', 'Fortuner', 'Jazz GK5', 'Jazz GE8', 'Civic Turbo', 'Brio', 'Pajero', 'Avanza', 'Vario', 'NMAX', 'CBR250RR'] as $chip)
                    <button type="button" onclick="quickAiQuery('{{ $chip }}')"
                            class="px-2.5 py-1 rounded-lg bg-white hover:bg-cyan-50 text-slate-700 hover:text-cyan-900 border border-slate-200 font-bold transition cursor-pointer">
                        {{ $chip }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Results Area --}}
        <div id="aiSpecResultsBody" class="p-5 max-h-[60vh] overflow-y-auto space-y-3 text-xs">
            <div class="p-6 rounded-2xl bg-cyan-50/60 border border-cyan-200 text-center text-cyan-950">
                <div class="font-extrabold text-sm">Siap Mendekode Spesifikasi Otomotif Global</div>
                <p class="text-[11px] text-cyan-800 mt-1">
                    Klik salah satu tombol pencarian cepat di atas atau ketik nama kendaraan / kode mesin untuk melihat seluruh generasi, tahun produksi, kode sasis, kode mesin, dan transmisinya.
                </p>
            </div>
        </div>
    </div>
</div>
