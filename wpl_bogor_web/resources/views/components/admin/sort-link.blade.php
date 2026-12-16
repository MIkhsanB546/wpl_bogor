@props(['kolom', 'label', 'align' => 'left'])

@php
    $sort = \App\Support\PemesananSorter::resolve(request('sort'));
    $aktif = $sort['kolom'] === $kolom;
    $arahBaru = $aktif && $sort['arah'] === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery([
        'sort' => $kolom.':'.$arahBaru,
        'page' => null,
    ]);
    $perataan = $align === 'right' ? 'justify-end' : '';
@endphp

<th
    scope="col"
    aria-sort="{{ $aktif ? ($sort['arah'] === 'asc' ? 'ascending' : 'descending') : 'none' }}"
    {{ $attributes->merge(['class' => 'px-4 py-3 font-medium']) }}
>
    <a
        href="{{ $url }}"
        class="flex w-full items-center gap-1.5 whitespace-nowrap transition hover:text-slate-900 {{ $perataan }}"
        title="Urutkan berdasarkan {{ $label }}"
    >
        {{ $label }}
        @if ($aktif)
            <span aria-hidden="true">{{ $sort['arah'] === 'asc' ? '↑' : '↓' }}</span>
        @else
            <span class="text-slate-300" aria-hidden="true">↕</span>
        @endif
    </a>
</th>
