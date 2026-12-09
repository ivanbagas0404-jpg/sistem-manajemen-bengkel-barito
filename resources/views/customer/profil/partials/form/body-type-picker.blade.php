<div id="tipeSectionWrapper" class="hidden space-y-4 pt-1">
    <div class="flex items-center justify-between pb-2 border-b border-slate-200">
        <div class="flex items-center gap-2.5">
            <span class="px-2 py-0.5 bg-blue-600 text-white font-mono text-xs font-black">03</span>
            <h2 id="tipeSectionTitle" class="text-xs sm:text-sm font-black uppercase tracking-wider text-slate-900">
                Kategori Bodi Kendaraan <span class="text-red-500">*</span>
            </h2>
        </div>
        <span id="tipeCountBadge" class="font-mono text-[10px] font-bold px-2.5 py-0.5 bg-slate-900 text-cyan-400"></span>
    </div>

    {{-- Grid Pilihan Tipe Bodi --}}
    <div id="tipeOptionsContainer" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5"></div>

    {{-- Info Hak Akses Layanan --}}
    <div id="serviceRuleAlert" class="p-3.5 border-l-4 border-l-blue-600 bg-blue-50 text-xs text-slate-800 flex items-start gap-3">
        <i data-lucide="info" class="w-4 h-4 text-blue-600 shrink-0 mt-0.5"></i>
        <div>
            <p id="serviceRuleHeading" class="font-black uppercase tracking-wider text-blue-900"></p>
            <p id="serviceRuleText" class="text-slate-700 mt-0.5 leading-relaxed"></p>
        </div>
    </div>
</div>
