@php
    $kelas = match ($status) {
        \App\Enums\StatusAlternatif::Ditawarkan => 'bg-amber-50 text-amber-700',
        \App\Enums\StatusAlternatif::Diterima => 'bg-emerald-50 text-emerald-700',
        \App\Enums\StatusAlternatif::Ditolak => 'bg-rose-50 text-rose-700',
    };
@endphp

<span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $kelas }}">{{ $status->label() }}</span>
