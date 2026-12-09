@if ($errors->any())
    <div class="mb-5 rounded-2xl bg-rose-50 border-2 border-rose-300 p-4 shadow-sm">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="w-7 h-7 rounded-xl bg-rose-600 text-white font-mono font-black text-xs flex items-center justify-center shrink-0 mt-0.5">!</span>
                <div>
                    <div class="text-xs font-extrabold text-rose-900 uppercase tracking-wide">
                        Validasi Gagal — Periksa Input Kendaraan:
                    </div>
                    <ul class="mt-1.5 list-disc list-inside text-xs font-semibold text-rose-800 space-y-0.5">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <button type="button" onclick="this.closest('.rounded-2xl').remove()"
                    class="text-rose-500 hover:text-rose-800 font-mono text-xs font-black cursor-pointer">✕</button>
        </div>
    </div>
@endif
