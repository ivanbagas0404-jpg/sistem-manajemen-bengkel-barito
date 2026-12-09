<div class="bg-white border {{ $kendaraan->is_primary ? 'border-slate-900 ring-2 ring-cyan-500/40' : 'border-slate-200' }} overflow-hidden flex flex-col justify-between shadow-sm hover:shadow-xl transition-all duration-300 hud-cut">
    <div>
        {{-- Carbon Top Bay --}}
        <div class="relative carbon-bg p-5 text-white border-b border-slate-800">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="font-mono text-[10px] font-bold text-slate-400">BAY_{{ $bayNumber ?? '01' }}</span>
                    @if($kendaraan->is_primary)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-amber-400 text-slate-950 text-[10px] font-black uppercase tracking-wider">
                            <i data-lucide="crown" class="w-3 h-3"></i>
                            MAIN UNIT
                        </span>
                    @else
                        <form action="{{ route('customer.kendaraan.primary', $kendaraan->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="px-2.5 py-0.5 bg-white/10 hover:bg-cyan-500 hover:text-slate-950 text-slate-200 text-[10px] font-bold uppercase tracking-wider transition">
                                Set Utama
                            </button>
                        </form>
                    @endif
                </div>

                <form action="{{ route('customer.kendaraan.destroy', $kendaraan->id) }}" method="POST"
                      onsubmit="return confirm('Hapus {{ $kendaraan->vehicle_name }} ({{ $kendaraan->plate_number }}) dari garasi?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" title="Hapus Unit"
                            class="p-1.5 bg-white/5 text-slate-400 hover:text-red-400 hover:bg-red-500/20 transition">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    </button>
                </form>
            </div>

            {{-- Plat Nomor & Ikon Kelas --}}
            <div class="mt-5 flex items-center justify-between gap-3">
                <div class="px-3.5 py-2 bg-slate-950 border border-slate-600 shadow-inner">
                    <span class="font-mono text-base font-black tracking-widest text-white block leading-none">
                        {{ $kendaraan->plate_number }}
                    </span>
                    <span class="block h-0.5 w-full bg-gradient-to-r from-cyan-400 to-orange-500 mt-1.5"></span>
                </div>

                <div class="w-12 h-12 bg-cyan-500/15 border border-cyan-400/30 flex items-center justify-center text-cyan-300 hud-btn">
                    <i data-lucide="{{ $kendaraan->jumlah_roda == 4 ? 'car' : 'bike' }}" class="w-6 h-6"></i>
                </div>
            </div>
        </div>

        {{-- Spesifikasi Unit --}}
        <div class="p-5">
            <div class="flex items-center gap-2 mb-1">
                <span class="px-2 py-0.5 bg-slate-900 text-cyan-400 font-mono text-[10px] font-bold uppercase">
                    {{ $kendaraan->jumlah_roda }}W-CLASS
                </span>
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-blue-600">
                    {{ $kendaraan->tipeKendaraan->nama_tipe ?? 'Umum' }}
                </span>
            </div>

            <h3 class="text-lg font-black italic uppercase tracking-tight text-slate-900 mt-1">
                {{ $kendaraan->vehicle_name }}
            </h3>

            <div class="mt-3 flex flex-wrap items-center gap-1.5 text-[11px]">
                @if($kendaraan->brand)
                    <span class="px-2.5 py-1 bg-slate-100 text-slate-800 font-bold uppercase">{{ $kendaraan->brand }}</span>
                @endif
                @if($kendaraan->year)
                    <span class="px-2.5 py-1 bg-slate-100 text-slate-800 font-mono font-bold">{{ $kendaraan->year }}</span>
                @endif
                @if($kendaraan->color)
                    <span class="px-2.5 py-1 bg-slate-100 text-slate-800 font-bold">{{ $kendaraan->color }}</span>
                @endif
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px]">
                <span class="font-mono text-slate-400 uppercase">PIT_ACCESS</span>
                @if($kendaraan->jumlah_roda == 4)
                    <span class="font-extrabold text-emerald-700 bg-emerald-50 px-2.5 py-0.5">SERVIS • CUCI • COMBO</span>
                @else
                    <span class="font-extrabold text-blue-700 bg-blue-50 px-2.5 py-0.5">CUCI MOTOR CEPAT</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Footer Aksi Kartu --}}
    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
        <span class="font-mono text-[11px] font-bold text-slate-500">
            LOGS: <strong class="text-slate-900">{{ $kendaraan->bookings_count }}x</strong>
        </span>

        <a href="{{ route('customer.layanan', ['kendaraan_id' => $kendaraan->id]) }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-900 hover:bg-blue-600 text-white text-[11px] font-black uppercase tracking-wider hud-btn transition">
            <span>Pilih Layanan</span>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
        </a>
    </div>
</div>
