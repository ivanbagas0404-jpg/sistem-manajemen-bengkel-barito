@if (session('success') || session('warning') || session('error') || $errors->any())
    <div class="mb-5 space-y-2">
        @if (session('success'))
            <div role="status" class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-950 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs">
                <span class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                    <span>{{ session('success') }}</span>
                </span>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup Notifikasi" class="min-w-[32px] min-h-[32px] text-emerald-800 hover:text-emerald-950 font-black ml-3 cursor-pointer">✕</button>
            </div>
        @endif
        @if (session('warning'))
            <div role="status" class="p-3.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-950 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs">
                <span class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                    <span>{{ session('warning') }}</span>
                </span>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup Peringatan" class="min-w-[32px] min-h-[32px] text-amber-800 hover:text-amber-950 font-black ml-3 cursor-pointer">✕</button>
            </div>
        @endif
        @if (session('error'))
            <div role="alert" class="p-3.5 rounded-xl bg-rose-50 border border-rose-300 text-rose-950 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs">
                <span>{{ session('error') }}</span>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup Peringatan" class="min-w-[32px] min-h-[32px] text-rose-800 hover:text-rose-950 font-black ml-3 cursor-pointer">✕</button>
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" class="p-3.5 rounded-xl bg-rose-50 border border-rose-300 text-rose-950 text-xs sm:text-sm font-bold flex items-start justify-between gap-3 shadow-xs">
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup Daftar Error" class="min-w-[32px] min-h-[32px] text-rose-800 hover:text-rose-950 font-black shrink-0 cursor-pointer">✕</button>
            </div>
        @endif
    </div>
@endif
