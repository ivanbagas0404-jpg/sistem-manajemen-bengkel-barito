@if(session('success') || session('warning') || session('error') || $errors->any())
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 space-y-2">
        @if(session('success'))
            <div role="status" class="flex items-center justify-between gap-3 bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-xl text-xs sm:text-sm font-bold shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup Notifikasi" class="min-w-[32px] min-h-[32px] text-emerald-700 hover:text-emerald-950 font-black cursor-pointer">✕</button>
            </div>
        @endif

        @if(session('warning'))
            <div role="status" class="flex items-center justify-between gap-3 bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 rounded-xl text-xs sm:text-sm font-bold shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 shrink-0"></i>
                    <span>{{ session('warning') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup Peringatan" class="min-w-[32px] min-h-[32px] text-amber-700 hover:text-amber-950 font-black cursor-pointer">✕</button>
            </div>
        @endif

        @if(session('error'))
            <div role="alert" class="flex items-center justify-between gap-3 bg-red-50 border border-red-200 text-red-900 px-4 py-3 rounded-xl text-xs sm:text-sm font-bold shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <i data-lucide="x-circle" class="w-4 h-4 text-red-600 shrink-0"></i>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup Error" class="min-w-[32px] min-h-[32px] text-red-700 hover:text-red-950 font-black cursor-pointer">✕</button>
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="flex items-start justify-between gap-3 bg-red-50 border border-red-200 text-red-900 px-4 py-3 rounded-xl text-xs sm:text-sm font-bold shadow-2xs">
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup Daftar Error" class="min-w-[32px] min-h-[32px] text-red-700 hover:text-red-950 font-black shrink-0 cursor-pointer">✕</button>
            </div>
        @endif
    </div>
@endif
