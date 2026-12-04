@php
    $kelas = match ($status) {
        \App\Enums\StatusPemesanan::MenungguPersetujuan => 'bg-amber-50 text-amber-700',
        \App\Enums\StatusPemesanan::MenungguKonfirmasiAlternatif => 'bg-violet-50 text-violet-700',
        \App\Enums\StatusPemesanan::Disetujui => 'bg-emerald-50 text-emerald-700',
        \App\Enums\StatusPemesanan::Ditolak => 'bg-rose-50 text-rose-700',
        \App\Enums\StatusPemesanan::Dibatalkan => 'bg-slate-100 text-slate-500',
        \App\Enums\StatusPemesanan::Selesai => 'bg-sky-50 text-sky-700',
    };
@endphp

<span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $kelas }}">{{ $status->label() }}</span>
