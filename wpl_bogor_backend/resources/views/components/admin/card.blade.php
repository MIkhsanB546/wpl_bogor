@props(['title' => null, 'description' => null, 'padding' => 'p-6'])

<section {{ $attributes->merge(['class' => "rounded-2xl bg-white {$padding} shadow-sm ring-1 ring-slate-200"]) }}>
    @if ($title || $description || isset($actions))
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-base font-semibold text-slate-900">{{ $title }}</h2>
                @endif

                @if ($description)
                    <p class="mt-1 text-sm leading-5 text-slate-500">{{ $description }}</p>
                @endif
            </div>

            @isset($actions)
                <div class="shrink-0">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div class="{{ ($title || $description || isset($actions)) ? 'mt-4' : '' }}">
        {{ $slot }}
    </div>
</section>
