@props([
    'badge' => null,
    'title',
    'subtitle' => null,
    'theme' => 'light', // light | obsidian
])

@php
    $isDark = $theme === 'obsidian';
@endphp

<div {{ $attributes->merge(['class' => $isDark
    ? 'rounded-2xl bg-gradient-to-r from-[#110F0B] via-slate-950 to-slate-900 border border-amber-500/35 p-5 sm:p-6 text-white shadow-lg flex flex-col lg:flex-row lg:items-center justify-between gap-4'
    : 'rounded-2xl bg-white border border-slate-200/90 p-5 sm:p-6 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-4']) }}>
    <div class="space-y-1.5 min-w-0">
        @if($badge)
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full font-mono text-[11px] font-black uppercase tracking-widest {{ $isDark ? 'bg-amber-400/15 text-amber-300 border border-amber-400/40' : 'bg-slate-900 text-amber-300' }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $isDark ? 'bg-amber-400 animate-pulse' : 'bg-cyan-400' }}"></span>
                {{ $badge }}
            </span>
        @endif
        <h1 class="font-hud text-xl sm:text-2xl lg:text-[26px] font-bold tracking-tight leading-snug {{ $isDark ? 'text-white' : 'text-slate-950' }}">
            {{ $title }}
        </h1>
        @if($subtitle)
            <p class="text-xs sm:text-sm font-medium leading-relaxed {{ $isDark ? 'text-slate-300' : 'text-slate-600' }}">
                {{ $subtitle }}
            </p>
        @endif
    </div>

    @if(isset($actions))
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            {{ $actions }}
        </div>
    @endif
</div>
