@props(['tone' => 'neutral'])

@php
    $kelas = match ($tone) {
        'warning' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'accent' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'danger' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-200',
        default => 'bg-slate-100 text-slate-600 ring-slate-200',
    };
@endphp

<span
    {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-1 text-center text-xs font-medium ring-1 ring-inset {$kelas}"]) }}>
    {{ $slot }}
</span>
