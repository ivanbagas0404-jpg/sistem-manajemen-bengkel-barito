<div onclick="window.location.href='{{ url('/kasir/validasi?q=') }}{{ $item['kode'] }}'" class="relative z-10 flex gap-3 group cursor-pointer">

    <div class="w-6 h-6 shrink-0 rounded-full border-2 flex items-center justify-center text-[10px] font-black {{ $isAktif ? 'bg-slate-800 border-slate-800 text-white shadow-md' : 'bg-white border-slate-300 text-slate-400 group-hover:border-slate-500 group-hover:text-slate-600 transition-colors' }}">
        {{ $index + 1 }}
    </div>

    <div class="flex-1 rounded-xl p-3.5 transition-all duration-200 border {{ $isAktif ? 'bg-white border-slate-800 shadow-md ring-1 ring-slate-800 transform scale-[1.02]' : 'bg-slate-50 border-slate-200 shadow-sm hover:border-slate-400 hover:shadow-md hover:bg-white' }}">

        <div class="flex justify-between items-start mb-2">
            <span class="px-2 py-0.5 text-[9px] font-black uppercase tracking-widest rounded border {{ $item['jenis'] == 'Booking' ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                {{ $item['sumber'] }}
            </span>
            <div class="text-right">
                <span class="text-[11px] font-black font-mono {{ $isAktif ? 'text-slate-800' : 'text-slate-500' }}">{{ $item['waktu'] }}</span>
                @if($index === 0)
                    <p class="text-[8px] font-bold text-red-500 uppercase mt-0.5 tracking-wider animate-pulse">Antrean 1</p>
                @endif
            </div>
        </div>

        <div>
            <h4 class="font-black text-slate-800 text-lg font-mono tracking-wider">{{ $item['plat'] }}</h4>
            <p class="text-[10px] text-slate-500 font-semibold mb-2">{{ $item['mobil'] }} ({{ $item['tipe'] }})</p>

            <div class="flex justify-between items-center pt-2 border-t {{ $isAktif ? 'border-slate-200' : 'border-slate-200' }}">
                <span class="px-2 py-1 text-[9px] font-black uppercase tracking-wider rounded border {{ $wfColor }} flex items-center gap-1.5">
                    {{ $item['layanan'] }}
                </span>
                <span class="text-[10px] font-black {{ $isAktif ? 'text-slate-800' : 'text-slate-300 group-hover:text-slate-500' }} transition-colors">
                    {{ $isAktif ? 'DIPROSES ➔' : 'PILIH' }}
                </span>
            </div>
        </div>
    </div>
</div>
