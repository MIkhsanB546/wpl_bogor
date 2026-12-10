@props(['label' => null, 'tone' => 'neutral', 'ukuran' => 'biasa'])

@php
    $kelas = match ($tone) {
        'success' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'warning' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'danger' => 'bg-rose-50 text-rose-800 ring-rose-200',
        'info' => 'bg-sky-50 text-sky-800 ring-sky-200',
        'accent' => 'bg-violet-50 text-violet-800 ring-violet-200',
        default => 'bg-slate-100 text-slate-700 ring-slate-200',
    };

    $ukuranKelas = $ukuran === 'kecil' ? 'px-2 py-0.5 text-[10px]' : 'px-2.5 py-1 text-xs';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full font-semibold ring-1 ring-inset $kelas $ukuranKelas"]) }}>
    <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>
    {{ $label }}
</span>
