@props(['label', 'valueClass' => 'text-slate-700'])

<div {{ $attributes->merge(['class' => '']) }}>
    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</dt>
    <dd class="mt-1 text-sm leading-6 {{ $valueClass }}">{{ $slot }}</dd>
</div>
