@props(['tone' => 'info', 'title' => null])

@php
    $kelas = match ($tone) {
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
        'danger' => 'border-rose-200 bg-rose-50 text-rose-800',
        'accent' => 'border-violet-200 bg-violet-50 text-violet-800',
        'info' => 'border-sky-200 bg-sky-50 text-sky-800',
        default => 'border-slate-200 bg-slate-50 text-slate-700',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-xl border px-4 py-3 text-sm {$kelas}"]) }}>
    @if ($title)
        <p class="font-semibold">{{ $title }}</p>
    @endif

    <div class="{{ $title ? 'mt-1' : '' }} leading-6">{{ $slot }}</div>
</div>
