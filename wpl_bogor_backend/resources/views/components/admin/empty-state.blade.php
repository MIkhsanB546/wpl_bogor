@props(['title' => 'Belum ada data', 'description' => null])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center']) }}>
    <p class="text-sm font-medium text-slate-700">{{ $title }}</p>

    @if ($description)
        <p class="mt-1 text-sm leading-5 text-slate-500">{{ $description }}</p>
    @endif
</div>
