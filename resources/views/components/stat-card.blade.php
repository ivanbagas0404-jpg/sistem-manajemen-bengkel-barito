@props([
    'label',
    'value',
    'sub' => null,
    'accent' => 'slate', // slate | amber | blue | cyan | emerald | rose
    'valueId' => null,
    'subId' => null,
])

@php
    $styles = [
        'slate'   => ['border' => 'border-slate-200', 'bar' => 'bg-slate-900', 'pill' => 'bg-slate-100 text-slate-700'],
        'amber'   => ['border' => 'border-amber-300/80', 'bar' => 'bg-amber-500', 'pill' => 'bg-amber-50 text-amber-800'],
        'blue'    => ['border' => 'border-blue-200', 'bar' => 'bg-blue-600', 'pill' => 'bg-blue-50 text-blue-700'],
        'cyan'    => ['border' => 'border-cyan-200', 'bar' => 'bg-cyan-600', 'pill' => 'bg-cyan-50 text-cyan-800'],
        'emerald' => ['border' => 'border-emerald-200', 'bar' => 'bg-emerald-600', 'pill' => 'bg-emerald-50 text-emerald-800'],
        'rose'    => ['border' => 'border-rose-200', 'bar' => 'bg-rose-600', 'pill' => 'bg-rose-50 text-rose-800'],
    ];
    $cfg = $styles[$accent] ?? $styles['slate'];
@endphp

<div {{ $attributes->merge(['class' => "lux-card relative overflow-hidden rounded-2xl border {$cfg['border']} p-4 sm:p-5 flex flex-col justify-between"]) }}>
    <div class="absolute top-0 inset-x-0 h-1 {{ $cfg['bar'] }}"></div>

    <div class="flex items-start justify-between gap-2">
        <span class="text-xs font-extrabold uppercase tracking-wider text-slate-600">{{ $label }}</span>
        @if(isset($icon))
            <div class="w-9 h-9 rounded-xl {{ $cfg['pill'] }} flex items-center justify-center shrink-0">
                {{ $icon }}
            </div>
        @endif
    </div>

    <div class="mt-3">
        <div @if($valueId) id="{{ $valueId }}" @endif class="font-hud text-2xl sm:text-[28px] font-bold text-slate-950 tracking-tight leading-none">
            {{ $value }}
        </div>
        @if($sub)
            <p @if($subId) id="{{ $subId }}" @endif class="text-xs font-semibold text-slate-600 mt-2 leading-snug">
                {{ $sub }}
            </p>
        @endif
    </div>
</div>
