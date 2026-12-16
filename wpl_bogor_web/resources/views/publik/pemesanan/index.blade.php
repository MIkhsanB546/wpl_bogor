@extends('publik.layouts.app')

@section('judul', 'Pemesanan Saya — Perpustakaan dan Galeri Kota Bogor')

@section('konten')
    <section class="relative overflow-hidden bg-lembaga-950 text-white">
        <div class="pola-arsip absolute inset-0 opacity-70"></div>
        <div class="relative mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-14">
            <nav class="flex items-center gap-2 text-xs text-lembaga-300" aria-label="Remah roti">
                <a href="{{ route('beranda') }}" class="hover:text-white">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-lembaga-100">Pemesanan Saya</span>
            </nav>

            <div class="mt-5 flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-300">Portal Pengunjung</p>
                    <h1 class="mt-2 font-serif text-3xl font-semibold tracking-tight sm:text-4xl">Pemesanan Saya</h1>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-lembaga-200">
                        Selamat datang, {{ auth()->user()->nama }}. Pantau status pengajuan kunjungan
                        Wisata Perpustakaan dan Literasi Anda di sini.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-3">
                    <a href="{{ route('akun.edit') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/15">
                        <x-publik.ikon nama="pengguna" kelas="h-4 w-4" />
                        Akun Saya
                    </a>
                    <a href="{{ route('pemesanan-saya.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emas-400 px-5 py-3 text-sm font-semibold text-lembaga-950 shadow-lg shadow-emas-500/20 transition hover:bg-emas-300">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M12 5v14M5 12h14" stroke-linecap="round"/>
                        </svg>
                        Ajukan Kunjungan
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="py-10">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            {{-- Penyaring status --}}
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('pemesanan-saya.index') }}" @class([
                    'inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium transition',
                    'bg-lembaga-900 text-white shadow-sm' => ! $status,
                    'border border-lembaga-200 bg-white text-lembaga-700 hover:border-lembaga-400' => (bool) $status,
                ])>
                    Semua
                    <span @class([
                        'rounded-full px-1.5 py-0.5 text-[10px] font-semibold',
                        'bg-white/15 text-white' => ! $status,
                        'bg-lembaga-50 text-lembaga-600' => (bool) $status,
                    ])>{{ $jumlahPerStatus->sum() }}</span>
                </a>

                @foreach (\App\Enums\StatusPemesanan::cases() as $pilihan)
                    @continue($pilihan === \App\Enums\StatusPemesanan::Dibatalkan && (int) $jumlahPerStatus->get($pilihan->value, 0) === 0)
                    <a href="{{ route('pemesanan-saya.index', ['status' => $pilihan->value]) }}" @class([
                        'inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium transition',
                        'bg-lembaga-900 text-white shadow-sm' => $status === $pilihan,
                        'border border-lembaga-200 bg-white text-lembaga-700 hover:border-lembaga-400' => $status !== $pilihan,
                    ])>
                        {{ $pilihan->label() }}
                        <span @class([
                            'rounded-full px-1.5 py-0.5 text-[10px] font-semibold',
                            'bg-white/15 text-white' => $status === $pilihan,
                            'bg-lembaga-50 text-lembaga-600' => $status !== $pilihan,
                        ])>{{ (int) $jumlahPerStatus->get($pilihan->value, 0) }}</span>
                    </a>
                @endforeach
            </div>

            {{-- Daftar --}}
            @if ($daftar->isEmpty())
                <div class="mt-8 rounded-2xl border border-dashed border-lembaga-200 bg-white px-6 py-16 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-lembaga-50 text-lembaga-700">
                        <x-publik.ikon nama="kalender" kelas="h-7 w-7" />
                    </div>
                    <h2 class="mt-4 font-serif text-xl font-semibold text-lembaga-950">
                        {{ $status ? 'Belum ada pemesanan dengan status ini' : 'Belum ada pemesanan' }}
                    </h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500">
                        Ajukan kunjungan kelompok Anda. Admin akan meninjau jadwal dan menghubungi
                        melalui kontak akun.
                    </p>
                    <a href="{{ route('pemesanan-saya.create') }}" class="mt-6 inline-flex items-center gap-2 rounded-xl bg-lembaga-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-lembaga-800">
                        Ajukan kunjungan pertama
                        <x-publik.ikon nama="panah" kelas="h-4 w-4" />
                    </a>
                </div>
            @else
                <div class="mt-6 grid gap-4">
                    @foreach ($daftar as $item)
                        <article class="overflow-hidden rounded-2xl border border-lembaga-100 bg-white shadow-sm transition hover:border-lembaga-200 hover:shadow-md">
                            <div class="flex flex-col gap-5 p-5 sm:p-6 lg:flex-row lg:items-center">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-publik.lencana :label="$item->status?->label()" :tone="$item->status?->tone()" />
                                        <x-publik.lencana :label="$item->status_pembayaran?->label()" :tone="$item->status_pembayaran?->tone()" ukuran="kecil" />
                                        <span class="text-xs font-medium text-slate-400">{{ $item->kode_pemesanan }}</span>
                                    </div>

                                    <h2 class="mt-3 truncate font-serif text-xl font-semibold text-lembaga-950">
                                        {{ $item->nama_kelompok }}
                                    </h2>

                                    <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-600">
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-publik.ikon nama="kalender" kelas="h-4 w-4 text-slate-400" />
                                            {{ $item->tanggal_kunjungan?->translatedFormat('d F Y') }}
                                        </span>
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-publik.ikon nama="pengguna" kelas="h-4 w-4 text-slate-400" />
                                            {{ $item->jumlah_peserta }} peserta
                                        </span>
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-publik.ikon nama="galeri" kelas="h-4 w-4 text-slate-400" />
                                            {{ $item->fasilitas->pluck('nama_fasilitas')->join(', ') }}
                                        </span>
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center justify-between gap-6 border-t border-lembaga-100 pt-4 lg:border-t-0 lg:pt-0">
                                    <div class="text-left lg:text-right">
                                        <p class="text-[11px] uppercase tracking-wide text-slate-400">Total biaya</p>
                                        <p class="mt-0.5 font-serif text-xl font-semibold text-lembaga-950">
                                            Rp {{ number_format((int) $item->total_harga, 0, ',', '.') }}
                                        </p>
                                    </div>
                                    <a href="{{ route('pemesanan-saya.show', $item) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-lembaga-200 px-4 py-2.5 text-sm font-semibold text-lembaga-800 transition hover:border-lembaga-500 hover:bg-lembaga-50">
                                        Detail
                                        <x-publik.ikon nama="panah" kelas="h-4 w-4" />
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $daftar->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
