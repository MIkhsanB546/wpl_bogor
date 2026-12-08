@props(['label', 'value', 'hint' => null, 'tone' => 'neutral'])

@php
    $dot = match ($tone) {
        'warning' => 'bg-amber-500',
        'accent' => 'bg-violet-500',
        'success' => 'bg-emerald-500',
        'danger' => 'bg-rose-500',
        'info' => 'bg-sky-500',
        default => 'bg-slate-400',
    };
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200']) }}>
    <div class="flex items-center gap-2">
        <span class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p>
    </div>

    <p class="mt-2 text-lg font-semibold tabular-nums text-slate-900">{{ $value }}</p>

    @if ($hint)
        <p class="mt-1 text-xs leading-5 text-slate-500">{{ $hint }}</p>
    @endif
</div>
