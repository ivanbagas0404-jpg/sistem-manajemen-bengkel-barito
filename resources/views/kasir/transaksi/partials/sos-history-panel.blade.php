{{-- KOLOM KANAN: LIVE TRACKER & KEPUTUSAN SUPERADMIN --}}
<div class="xl:col-span-6 bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-6 py-5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-black text-cyan-700 uppercase tracking-widest block">AUDIT TRAIL & RESOLUSI</span>
            <h2 class="text-lg md:text-xl font-extrabold text-slate-900">Riwayat Eskalasi & Tanggapan Owner</h2>
        </div>
        <span id="sosTotalBadge" class="px-3.5 py-1.5 rounded-full bg-slate-900 text-white text-xs font-black">
            {{ $reports->count() }} Laporan
        </span>
    </div>

    {{-- Filter Status & Pencarian Cepat --}}
    <div class="px-6 py-4 bg-white border-b border-slate-200 space-y-3">
        <div class="flex flex-wrap items-center gap-2" id="sosFilterPills">
            <button type="button" data-status-filter="ALL" onclick="setSosStatusFilter('ALL')"
                    class="sos-filter-btn min-h-[40px] px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-extrabold cursor-pointer transition-all">
                Semua
            </button>
            <button type="button" data-status-filter="Menunggu" onclick="setSosStatusFilter('Menunggu')"
                    class="sos-filter-btn min-h-[40px] px-3.5 py-2 rounded-xl bg-amber-50 text-amber-900 border border-amber-300 text-xs font-extrabold cursor-pointer transition-all">
                Menunggu
            </button>
            <button type="button" data-status-filter="Disetujui" onclick="setSosStatusFilter('Disetujui')"
                    class="sos-filter-btn min-h-[40px] px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-900 border border-emerald-300 text-xs font-extrabold cursor-pointer transition-all">
                Disetujui
            </button>
            <button type="button" data-status-filter="Ditolak" onclick="setSosStatusFilter('Ditolak')"
                    class="sos-filter-btn min-h-[40px] px-3.5 py-2 rounded-xl bg-rose-50 text-rose-900 border border-rose-300 text-xs font-extrabold cursor-pointer transition-all">
                Ditolak
            </button>
        </div>

        <div>
            <label for="sosHistorySearch" class="sr-only">Cari Laporan S.O.S</label>
            <input type="text"
                   id="sosHistorySearch"
                   oninput="applySosHistoryFilter()"
                   placeholder="Cari kode #SOS, kategori, atau plat nomor..."
                   class="min-h-[44px] w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-2.5 text-xs md:text-sm font-semibold text-slate-900 focus:border-cyan-600 focus:outline-none">
        </div>
    </div>

    <div id="sosReportsList" class="divide-y divide-slate-200 max-h-[680px] overflow-y-auto">
        @forelse($reports as $rep)
            @php
                $st = $rep->status_resolusi;
                $badgeStyle = 'bg-amber-50 text-amber-900 border-amber-300';
                $dotStyle   = 'bg-amber-500 animate-pulse';
                if ($st === 'Disetujui') {
                    $badgeStyle = 'bg-emerald-50 text-emerald-900 border-emerald-300';
                    $dotStyle   = 'bg-emerald-500';
                } elseif ($st === 'Ditolak') {
                    $badgeStyle = 'bg-rose-50 text-rose-900 border-rose-300';
                    $dotStyle   = 'bg-rose-500';
                }
                $sosCode = $rep->formatted_code;
                $searchBlob = strtolower($sosCode . ' ' . $rep->jenis_error . ' ' . $rep->keterangan_kasir . ' ' . ($rep->user->name ?? ''));
            @endphp
            <div class="sos-report-card p-5 hover:bg-slate-50/90 transition-colors space-y-3"
                 data-status="{{ $st }}"
                 data-search="{{ $searchBlob }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="px-3 py-1 rounded-lg bg-slate-900 text-white font-mono text-xs font-black">
                            {{ $sosCode }}
                        </span>
                        <span class="px-3 py-1 rounded-lg bg-rose-50 text-rose-800 border border-rose-300 text-xs font-extrabold">
                            {{ $rep->jenis_error }}
                        </span>
                    </div>

                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border text-xs font-black uppercase {{ $badgeStyle }}">
                        <span class="w-2 h-2 rounded-full {{ $dotStyle }}"></span>
                        {{ $st }}
                    </span>
                </div>

                <p class="text-xs md:text-sm text-slate-800 leading-relaxed bg-slate-50 p-4 rounded-2xl border border-slate-200 font-medium">
                    {{ $rep->keterangan_kasir }}
                </p>

                @if(!empty($rep->tanggapan_owner))
                    <div class="p-4 rounded-2xl bg-cyan-50 border border-cyan-300 text-xs md:text-sm text-cyan-950 space-y-1">
                        <p class="font-black uppercase tracking-wider text-xs text-cyan-800">
                            ✓ Keputusan & Arahan Resmi Owner / SuperAdmin:
                        </p>
                        <p class="font-semibold leading-relaxed">{{ $rep->tanggapan_owner }}</p>
                    </div>
                @else
                    <p class="text-xs font-bold text-slate-600 italic">
                        Menunggu peninjauan & keputusan resmi dari SuperAdmin...
                    </p>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-slate-600 pt-1">
                    <span>Pelapor: <strong class="text-slate-900">{{ $rep->user->name ?? 'Kasir' }}</strong></span>
                    <span>{{ $rep->created_at?->timezone('Asia/Jakarta')->format('d M Y • H:i') }} WIB</span>
                </div>
            </div>
        @empty
            <div class="py-16 px-6 text-center">
                <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-600 flex items-center justify-center mx-auto mb-3 text-xl font-black">
                    ✓
                </div>
                <p class="text-base font-extrabold text-slate-900">Belum Ada Laporan S.O.S</p>
                <p class="text-xs md:text-sm font-semibold text-slate-600 mt-1">Operasional bengkel berjalan normal tanpa eskalasi insiden.</p>
            </div>
        @endforelse
    </div>
</div>
