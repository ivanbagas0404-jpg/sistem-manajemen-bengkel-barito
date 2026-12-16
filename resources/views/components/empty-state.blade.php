@props([
    'title' => 'Belum Ada Data',
    'description' => 'Data yang Anda cari belum tersedia saat ini.',
    'actionLabel' => null,
    'actionHref' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/70 px-6 py-10 text-center flex flex-col items-center justify-center']) }}>
    <div class="w-12 h-12 rounded-2xl bg-white border border-slate-200 text-slate-500 flex items-center justify-center shadow-2xs mb-3">
        @if(isset($icon))
            {{ $icon }}
        @else
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
        @endif
    </div>
    <h3 class="text-sm sm:text-base font-black text-slate-900">{{ $title }}</h3>
    <p class="text-xs sm:text-sm text-slate-600 max-w-md mt-1 leading-relaxed">{{ $description }}</p>

    @if($actionLabel && $actionHref)
        <a href="{{ $actionHref }}" class="mt-4 min-h-[42px] inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 text-amber-300 text-xs sm:text-sm font-extrabold transition shadow-xs">
            {{ $actionLabel }}
        </a>
    @endif
</div>
