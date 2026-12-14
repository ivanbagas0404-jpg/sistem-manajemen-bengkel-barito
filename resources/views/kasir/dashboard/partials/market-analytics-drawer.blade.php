<div class="bg-slate-950 rounded-3xl border border-slate-800 shadow-xl overflow-hidden text-white">

    <div class="px-4 py-4 sm:px-6 bg-gradient-to-r from-slate-900 via-slate-950 to-slate-900 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-xs font-black uppercase tracking-wider text-emerald-300">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                RINGKASAN HARIAN
            </span>
            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-200">
                <span class="font-semibold">Hari Ini:</span>
                <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-cyan-300 font-bold">Cuci <b id="miniCuciCount">0</b></span>
                <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-amber-300 font-bold">Servis <b id="miniServisCount">0</b></span>
                <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-fuchsia-300 font-bold">Kombo <b id="miniKomboCount">0</b></span>
                <span class="px-2.5 py-1 rounded-lg bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 font-black" id="miniOmzetCount">Rp 0</span>
            </div>
        </div>

        <button type="button" onclick="toggleMarketDrawer()" id="toggleMarketBtn" class="w-full lg:w-auto px-5 py-3 rounded-2xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-black uppercase tracking-wider flex items-center justify-center gap-2.5 cursor-pointer shadow-[0_0_20px_rgba(6,182,212,0.3)] transition-all shrink-0">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path></svg>
            <span id="toggleMarketBtnText">BUKA GRAFIK & ANALITIK BENGKEL</span>
            <svg id="toggleMarketChevron" class="w-4 h-4 transition-transform duration-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
        </button>
    </div>

    <div id="marketTelemetryDrawer" class="hidden border-t border-slate-800 animate-[scaleIn_0.2s_ease-out]">

        <div class="bg-slate-900/80 border-b border-slate-800 px-4 py-3.5 sm:px-6 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                <span id="marketTrendStatusPill" class="px-3 py-1 rounded-lg bg-slate-800 text-slate-200 font-black uppercase">
                    STATUS TREN: -
                </span>
                <span id="marketLastSyncText" class="text-xs font-semibold text-slate-300">
                    DIPERBARUI: {{ now('Asia/Jakarta')->format('H:i:s') }} WIB
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold text-slate-300 uppercase mr-1">PERIODE:</span>
                <button type="button" onclick="setMarketRange(7, this)" class="market-range-btn px-3.5 py-1.5 rounded-xl bg-cyan-500 text-slate-950 text-xs font-black uppercase tracking-wider cursor-pointer transition-all">
                    7 HARI
                </button>
                <button type="button" onclick="setMarketRange(14, this)" class="market-range-btn px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-bold uppercase tracking-wider cursor-pointer transition-all">
                    14 HARI
                </button>
                <button type="button" onclick="setMarketRange(30, this)" class="market-range-btn px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-bold uppercase tracking-wider cursor-pointer transition-all">
                    30 HARI
                </button>
                <button type="button" onclick="refreshMarketData(true)" title="Perbarui Grafik Sekarang" class="px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-slate-700 text-xs font-black cursor-pointer transition-all">
                    ↻ SEGARKAN
                </button>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-5 border-b border-slate-800 bg-slate-900/40">
            <div class="p-4 border-b border-r md:border-b-0 border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                <div>
                    <span class="text-xs font-black text-cyan-300 uppercase tracking-wider">LAYANAN CUCI</span>
                    <p class="text-lg sm:text-xl font-black text-white mt-0.5"><span id="tickerCuciVal">0</span> <span class="text-xs font-bold text-slate-300">unit</span></p>
                </div>
                <span id="tickerCuciDelta" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-800 text-slate-300">0</span>
            </div>

            <div class="p-4 border-b md:border-b-0 md:border-r border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                <div>
                    <span class="text-xs font-black text-amber-300 uppercase tracking-wider">LAYANAN SERVIS</span>
                    <p class="text-lg sm:text-xl font-black text-white mt-0.5"><span id="tickerServisVal">0</span> <span class="text-xs font-bold text-slate-300">unit</span></p>
                </div>
                <span id="tickerServisDelta" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-800 text-slate-300">0</span>
            </div>

            <div class="p-4 border-b border-r md:border-b-0 border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                <div>
                    <span class="text-xs font-black text-fuchsia-300 uppercase tracking-wider">PAKET KOMBO</span>
                    <p class="text-lg sm:text-xl font-black text-white mt-0.5"><span id="tickerKomboVal">0</span> <span class="text-xs font-bold text-slate-300">unit</span></p>
                </div>
                <span id="tickerKomboDelta" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-800 text-slate-300">0</span>
            </div>

            <div class="p-4 border-b md:border-b-0 md:border-r border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                <div>
                    <span class="text-xs font-black text-emerald-300 uppercase tracking-wider">OMZET HARI INI</span>
                    <p id="tickerRevenueVal" class="text-base sm:text-lg font-black text-emerald-300 mt-0.5">Rp 0</p>
                </div>
                <span id="tickerRevenueDelta" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-800 text-slate-300">0%</span>
            </div>

            <div class="col-span-2 md:col-span-1 p-4 flex items-center justify-between gap-2">
                <div>
                    <span class="text-xs font-black text-indigo-300 uppercase tracking-wider">UNIT LUNAS</span>
                    <p class="text-lg sm:text-xl font-black text-white mt-0.5"><span id="tickerPaidRatioVal">0%</span></p>
                </div>
                <span id="tickerFavoriteBadge" class="px-2.5 py-1 rounded-lg text-xs font-black bg-amber-500/20 text-amber-200 border border-amber-400/30 uppercase">
                    TOP: -
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 border-b border-slate-800 divide-y md:divide-y-0 md:divide-x divide-slate-800 bg-slate-950/90">
            <div class="p-4 flex items-center justify-between gap-3">
                <div>
                    <span class="text-xs font-black text-sky-300 uppercase tracking-wider">RATA-RATA TRANSAKSI / UNIT</span>
                    <p id="avgTicketSizeVal" class="text-base sm:text-lg font-black text-white mt-0.5">Rp 0</p>
                    <p class="text-xs text-slate-300 mt-0.5">Rata-rata belanja tiap kendaraan lunas</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-sky-500/15 border border-sky-500/30 text-xs font-black text-sky-200 shrink-0">RATA-RATA</span>
            </div>

            <div class="p-4 flex items-center justify-between gap-3">
                <div>
                    <span class="text-xs font-black text-amber-300 uppercase tracking-wider">KONTRIBUSI OMZET LAYANAN</span>
                    <p id="valueShareText" class="text-xs sm:text-sm font-black text-white mt-1">Cuci 0% • Servis 0% • Kombo 0%</p>
                    <p class="text-xs text-slate-300 mt-0.5">Porsi pemasukan rupiah tiap layanan</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-amber-500/15 border border-amber-500/30 text-xs font-black text-amber-200 shrink-0">PORSI</span>
            </div>

            <div class="p-4 flex items-center justify-between gap-3">
                <div>
                    <span class="text-xs font-black text-purple-300 uppercase tracking-wider">ESTIMASI UNIT DI PIT</span>
                    <p id="pipelineValueVal" class="text-base sm:text-lg font-black text-purple-200 mt-0.5">Rp 0 <span class="text-xs font-bold text-slate-300">(0 unit)</span></p>
                    <p class="text-xs text-slate-300 mt-0.5">Nilai tagihan unit yang masih dikerjakan</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-purple-500/15 border border-purple-500/30 text-xs font-black text-purple-200 shrink-0">PROSES</span>
            </div>
        </div>

        <div class="p-4 sm:p-6 md:p-7 space-y-6 market-grid-bg">

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 sm:gap-6">
                <div class="xl:col-span-6 bg-slate-900/90 border border-slate-800 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-2.5">
                        <div>
                            <span class="text-xs font-black text-cyan-300 uppercase tracking-wider">GRAFIK 01 • PERBANDINGAN 3 LAYANAN</span>
                            <h3 class="text-base sm:text-lg font-black text-white mt-0.5">Jumlah Kendaraan (Cuci • Servis • Kombo)</h3>
                            <p class="text-xs text-slate-300 mt-0.5">Perbandingan langsung trafik harian ketiga layanan bengkel.</p>
                        </div>
                        <span id="favoriteServicePill" class="px-3 py-1 rounded-xl bg-amber-500/15 border border-amber-400/40 text-xs font-black text-amber-200 uppercase shrink-0">
                            ★ TERLARIS: -
                        </span>
                    </div>

                    <div class="relative h-60 sm:h-64 w-full">
                        <canvas id="serviceStockChart"></canvas>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5 pt-2 border-t border-slate-800 text-center">
                        <div class="p-2.5 rounded-xl bg-slate-950/80 border border-cyan-500/20">
                            <span class="block text-xs font-black text-cyan-300">TOTAL CUCI</span>
                            <span id="periodTotalCuci" class="block text-sm font-black text-white mt-0.5">0 Unit</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-950/80 border border-amber-500/20">
                            <span class="block text-xs font-black text-amber-300">TOTAL SERVIS</span>
                            <span id="periodTotalServis" class="block text-sm font-black text-white mt-0.5">0 Unit</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-950/80 border border-fuchsia-500/20">
                            <span class="block text-xs font-black text-fuchsia-300">TOTAL KOMBO</span>
                            <span id="periodTotalKombo" class="block text-sm font-black text-white mt-0.5">0 Unit</span>
                        </div>
                    </div>
                </div>

                <div class="xl:col-span-6 bg-slate-900/90 border border-slate-800 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-2.5">
                        <div>
                            <span class="text-xs font-black text-emerald-300 uppercase tracking-wider">GRAFIK 02 • PEMASUKAN HARIAN</span>
                            <h3 class="text-base sm:text-lg font-black text-white mt-0.5">Omzet Harian & Garis Rata-Rata</h3>
                            <p class="text-xs text-slate-300 mt-0.5">Garis hijau = omzet harian, garis kuning putus-putus = rata-rata periode.</p>
                        </div>
                        <div id="revenueTrendBadge" class="px-3 py-1 rounded-xl bg-emerald-500/15 border border-emerald-400/40 text-xs font-black text-emerald-200 uppercase shrink-0">
                            STABIL
                        </div>
                    </div>

                    <div class="relative h-60 sm:h-64 w-full">
                        <canvas id="revenueStockChart"></canvas>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5 pt-2 border-t border-slate-800 text-center">
                        <div class="p-2.5 rounded-xl bg-slate-950/80 border border-emerald-500/20">
                            <span class="block text-xs font-black text-emerald-300">TOTAL PERIODE</span>
                            <span id="periodTotalRevenue" class="block text-xs sm:text-sm font-black text-white mt-0.5">Rp 0</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-700">
                            <span class="block text-xs font-black text-slate-300">RATA-RATA / HARI</span>
                            <span id="periodAvgRevenue" class="block text-xs sm:text-sm font-black text-cyan-300 mt-0.5">Rp 0</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-950/80 border border-amber-500/20">
                            <span class="block text-xs font-black text-amber-300">REKOR HARIAN</span>
                            <span id="periodPeakRevenue" class="block text-xs sm:text-sm font-black text-amber-200 mt-0.5">Rp 0</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 px-1">
                    <div>
                        <span class="text-xs font-black text-slate-300 uppercase tracking-wider">RINCIAN PER LAYANAN</span>
                        <h4 class="text-sm sm:text-base font-black text-white">Grafik Pergerakan Individu: Cuci, Servis, dan Kombo</h4>
                    </div>
                    <span class="text-xs text-slate-300">Garis Solid = Unit Masuk • Garis Putus = Unit Lunas</span>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6">
                    <div class="bg-slate-900/90 border border-cyan-500/25 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="text-xs font-black text-cyan-300 uppercase tracking-wider">LAYANAN 01</span>
                                <h4 class="text-base font-black text-white mt-0.5">Grafik Layanan Cuci</h4>
                            </div>
                            <span id="cardCuciDelta" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-800 text-slate-300 shrink-0">0</span>
                        </div>

                        <div class="relative h-48 w-full">
                            <canvas id="cuciSingleChart"></canvas>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-slate-800 text-xs">
                            <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800">
                                <span class="block text-xs text-slate-300">MASUK / LUNAS</span>
                                <span id="singleCuciCountText" class="text-cyan-300 font-black">0 / 0 Unit</span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800">
                                <span class="block text-xs text-slate-300">OMZET CUCI</span>
                                <span id="singleCuciRevText" class="text-emerald-300 font-black">Rp 0</span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-slate-900/90 border border-amber-500/25 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="text-xs font-black text-amber-300 uppercase tracking-wider">LAYANAN 02</span>
                                <h4 class="text-base font-black text-white mt-0.5">Grafik Layanan Servis</h4>
                            </div>
                            <span id="cardServisDelta" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-800 text-slate-300 shrink-0">0</span>
                        </div>

                        <div class="relative h-48 w-full">
                            <canvas id="servisSingleChart"></canvas>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-slate-800 text-xs">
                            <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800">
                                <span class="block text-xs text-slate-300">MASUK / LUNAS</span>
                                <span id="singleServisCountText" class="text-amber-300 font-black">0 / 0 Unit</span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800">
                                <span class="block text-xs text-slate-300">OMZET SERVIS</span>
                                <span id="singleServisRevText" class="text-emerald-300 font-black">Rp 0</span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-slate-900/90 border border-fuchsia-500/25 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="text-xs font-black text-fuchsia-300 uppercase tracking-wider">LAYANAN 03</span>
                                <h4 class="text-base font-black text-white mt-0.5">Grafik Paket Kombo</h4>
                            </div>
                            <span id="cardKomboDelta" class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-800 text-slate-300 shrink-0">0</span>
                        </div>

                        <div class="relative h-48 w-full">
                            <canvas id="komboSingleChart"></canvas>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-slate-800 text-xs">
                            <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800">
                                <span class="block text-xs text-slate-300">MASUK / LUNAS</span>
                                <span id="singleKomboCountText" class="text-fuchsia-300 font-black">0 / 0 Unit</span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800">
                                <span class="block text-xs text-slate-300">OMZET KOMBO</span>
                                <span id="singleKomboRevText" class="text-emerald-300 font-black">Rp 0</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 sm:gap-6">
                <div class="xl:col-span-6 bg-slate-900/90 border border-slate-800 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                    <div>
                        <span class="text-xs font-black text-indigo-300 uppercase tracking-wider">GRAFIK 03 • PENYELESAIAN PEMBAYARAN</span>
                        <h3 class="text-base sm:text-lg font-black text-white mt-0.5">Perbandingan Unit Masuk vs Unit Lunas</h3>
                        <p class="text-xs text-slate-300 mt-0.5">Memantau unit yang sudah terdaftar dibandingkan yang sudah lunas dibayar.</p>
                    </div>

                    <div class="relative h-56 w-full">
                        <canvas id="bookingVsPaidChart"></canvas>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5 pt-2 border-t border-slate-800 text-xs">
                        <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-1">
                            <span class="text-cyan-300 font-black">CUCI</span>
                            <span id="convCuciText" class="text-white font-black">0 / 0 (0%)</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-1">
                            <span class="text-amber-300 font-black">SERVIS</span>
                            <span id="convServisText" class="text-white font-black">0 / 0 (0%)</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-950/80 border border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-1">
                            <span class="text-fuchsia-300 font-black">KOMBO</span>
                            <span id="convKomboText" class="text-white font-black">0 / 0 (0%)</span>
                        </div>
                    </div>
                </div>

                <div class="xl:col-span-6 bg-slate-900/90 border border-slate-800 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <span class="text-xs font-black text-sky-300 uppercase tracking-wider">GRAFIK 04 • DISTRIBUSI JAM KEDATANGAN</span>
                            <h3 class="text-base sm:text-lg font-black text-white mt-0.5">Jam Sibuk Bengkel (Padat vs Lengang)</h3>
                            <p class="text-xs text-slate-300 mt-0.5">Membantu kasir dan mekanik mengantisipasi jam antrean tertinggi.</p>
                        </div>
                        <span id="peakSessionBadge" class="px-3 py-1 rounded-xl bg-sky-500/15 border border-sky-400/40 text-xs font-black text-sky-200 uppercase shrink-0">
                            TERPADAT: -
                        </span>
                    </div>

                    <div class="relative h-56 w-full">
                        <canvas id="peakSessionChart"></canvas>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800 text-xs text-slate-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-1">
                        <span>Saran Saat Jam Lengang:</span>
                        <span class="text-cyan-300 font-bold">Tawarkan paket Cuci Cepat atau Pemeriksaan Gratis</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 sm:gap-6">
                <div class="xl:col-span-7 bg-slate-900/90 border border-slate-800 rounded-2xl p-4 sm:p-5 flex flex-col justify-between space-y-4">
                    <div>
                        <span class="text-xs font-black text-amber-300 uppercase tracking-wider">EVALUASI OTOMATIS</span>
                        <h3 class="text-base sm:text-lg font-black text-white mt-0.5">Ringkasan Evaluasi Operasional</h3>
                        <p class="text-xs text-slate-300 mt-0.5">Rangkuman otomatis berdasarkan data transaksi harian bengkel.</p>
                    </div>

                    <div id="workshopInsightsContainer" class="grid grid-cols-1 md:grid-cols-3 gap-3"></div>

                    <div class="p-3.5 rounded-xl bg-cyan-950/40 border border-cyan-500/30 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                        <p class="text-xs text-cyan-100 leading-relaxed">
                            <strong>Tips Kasir:</strong> Jika paket <em>Kombo</em> masih sedikit, tawarkan paket <strong>Servis + Cuci</strong> saat pelanggan melakukan check-in untuk meningkatkan nilai transaksi.
                        </p>
                        <a href="{{ url('/kasir/walk-in') }}" class="w-full sm:w-auto text-center px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-black uppercase shrink-0 transition-all">
                            + Input Unit
                        </a>
                    </div>
                </div>

                <div class="xl:col-span-5 bg-slate-900/90 border border-slate-800 rounded-2xl p-4 sm:p-5 space-y-3">
                    <div>
                        <span class="text-xs font-black text-emerald-300 uppercase tracking-wider">PANDUAN MEMBACA GRAFIK</span>
                        <h3 class="text-base font-black text-white mt-0.5">Keterangan Indikator Bengkel</h3>
                    </div>

                    <div class="space-y-2.5 text-xs text-slate-200 leading-relaxed">
                        <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800">
                            <strong class="text-amber-300">1. Garis Rata-Rata:</strong> Jika garis hijau omzet hari ini berada di atas garis kuning putus-putus, pemasukan bengkel melampaui rata-rata harian.
                        </div>
                        <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800">
                            <strong class="text-sky-300">2. Rata-Rata Transaksi / Unit:</strong> Nilai rupiah rata-rata dari setiap kendaraan yang lunas. Paket Kombo dan penggantian sparepart menaikkan angka ini.
                        </div>
                        <div class="p-3 rounded-xl bg-slate-950/80 border border-slate-800">
                            <strong class="text-purple-300">3. Jumlah Unit vs Nilai Rupiah:</strong> Layanan Cuci biasanya unggul di jumlah unit, sedangkan Servis dan Kombo unggul di besar pemasukan rupiah.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
