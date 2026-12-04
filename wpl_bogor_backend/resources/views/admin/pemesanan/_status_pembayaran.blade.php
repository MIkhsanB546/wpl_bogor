@php
    $kelas = match ($status) {
        \App\Enums\StatusPembayaran::BelumDibayar => 'bg-amber-50 text-amber-700',
        \App\Enums\StatusPembayaran::Lunas => 'bg-emerald-50 text-emerald-700',
    };
@endphp

<span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $kelas }}">{{ $status->label() }}</span>
