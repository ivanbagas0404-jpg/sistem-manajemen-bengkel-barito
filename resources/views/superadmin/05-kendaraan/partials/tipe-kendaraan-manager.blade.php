<div id="tipeKendaraanPanel" class="{{ ($stats['unmapped'] ?? 0) > 0 ? '' : 'hidden' }} lux-card rounded-2xl p-5 border border-amber-300 bg-amber-50/25 mt-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3.5 border-b border-amber-200/80">
        <div>
            <span class="text-[10px] font-mono font-extrabold text-amber-800 uppercase tracking-widest">MASTER CLASSIFICATION</span>
            <h2 class="font-hud text-base font-bold text-slate-900">Master Tipe Kendaraan (Sinkron Katalog Layanan & Garasi)</h2>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('superadmin.kendaraan.tipe.seed') }}" class="inline">
                @csrf
                <button type="submit"
                        class="px-3 py-1.5 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-950 border border-amber-300 text-[11px] font-extrabold transition cursor-pointer">
                    + Generate Preset Standar (SUV, Sedan, dll.)
                </button>
            </form>
            <button type="button" onclick="toggleTipeManager()"
                    class="px-3 py-1.5 rounded-xl bg-slate-200/80 hover:bg-slate-300 text-slate-800 text-[11px] font-extrabold cursor-pointer">
                Tutup Panel ✕
            </button>
        </div>
    </div>

    {{-- Form Tambah Master Tipe Baru --}}
    <form method="POST" action="{{ route('superadmin.kendaraan.tipe.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 mt-4">
        @csrf
        <div class="md:col-span-6">
            <input type="text" name="nama_tipe" required placeholder="Nama Tipe (Contoh: SUV / MPV Besar, Sedan / Hatchback, Motor Sport)"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-bold text-slate-900 focus:outline-none focus:border-amber-500">
        </div>
        <div class="md:col-span-4">
            <select name="jumlah_roda" required
                    class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-extrabold text-slate-900 focus:outline-none focus:border-amber-500">
                <option value="4">4 Roda (Mobil)</option>
                <option value="2">2 Roda (Motor)</option>
            </select>
        </div>
        <div class="md:col-span-2">
            <button type="submit"
                    class="w-full h-full py-2.5 px-4 rounded-xl bg-slate-950 hover:bg-slate-800 text-amber-300 font-extrabold text-xs transition cursor-pointer">
                + Tambah Tipe
            </button>
        </div>
    </form>

    {{-- Daftar Master Tipe Aktif --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 mt-4">
        @foreach ($tipeKendaraans as $tk)
            @php
                $wCode = $tk->wheel_code ?? ('R' . ($tk->jumlah_roda ?? 4));
                $layananCount = $tk->layanans_count ?? $tk->layanan_tipe_kendaraans_count ?? 0;
            @endphp
            <div class="p-3.5 rounded-xl bg-white border border-slate-200 shadow-2xs flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded font-mono text-[10px] font-black {{ ($tk->jumlah_roda ?? 4) == 2 ? 'bg-amber-100 text-amber-900' : 'bg-blue-100 text-blue-900' }}">
                            {{ $wCode }}
                        </span>
                        <span class="font-extrabold text-xs text-slate-900 truncate">{{ $tk->nama_tipe }}</span>
                    </div>
                    <div class="text-[11px] text-slate-500 mt-1 font-mono">
                        {{ $tk->kendaraans_count ?? 0 }} Unit • {{ $layananCount }} Tarif Layanan
                    </div>
                </div>

                @if (($tk->kendaraans_count ?? 0) === 0 && $layananCount === 0)
                    <form method="POST" action="{{ route('superadmin.kendaraan.tipe.destroy', $tk->id) }}" class="shrink-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit" onclick="return confirm('Hapus Master Tipe {{ addslashes($tk->nama_tipe) }}?')"
                                title="Hapus tipe yang belum digunakan"
                                class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-black cursor-pointer">
                            ✕
                        </button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
</div>
