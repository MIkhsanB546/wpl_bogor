@extends('admin.layouts.app')

@section('title', 'Laporan Pemesanan')
@section('subtitle', 'Rekap kunjungan, peserta, dan pembayaran')

@section('content')
    @php
        $sort = \App\Support\PemesananSorter::resolve($filter['sort'] ?? null);
    @endphp

    <form method="GET" action="{{ route('admin.laporan.index') }}" class="mb-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-6">
            <div>
                <label for="dari" class="mb-1 block text-sm font-medium text-slate-700">Dari tanggal</label>
                <input
                    id="dari"
                    name="dari"
                    type="date"
                    value="{{ $filter['dari'] }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="sampai" class="mb-1 block text-sm font-medium text-slate-700">Sampai tanggal</label>
                <input
                    id="sampai"
                    name="sampai"
                    type="date"
                    value="{{ $filter['sampai'] }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status pemesanan</label>
                <select
                    id="status"
                    name="status"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                >
                    <option value="">Semua status</option>
                    @foreach (\App\Enums\StatusPemesanan::cases() as $opsi)
                        <option value="{{ $opsi->value }}" @selected(($filter['status'] ?? null) === $opsi->value)>
                            {{ $opsi->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status_pembayaran" class="mb-1 block text-sm font-medium text-slate-700">Status pembayaran</label>
                <select
                    id="status_pembayaran"
                    name="status_pembayaran"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                >
                    <option value="">Semua status</option>
                    @foreach (\App\Enums\StatusPembayaran::cases() as $opsi)
                        <option value="{{ $opsi->value }}" @selected(($filter['status_pembayaran'] ?? null) === $opsi->value)>
                            {{ $opsi->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="sort" class="mb-1 block text-sm font-medium text-slate-700">Urutkan</label>
                <select
                    id="sort"
                    name="sort"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                >
                    @if (! array_key_exists($sort['nilai'], \App\Support\PemesananSorter::OPSI))
                        <option value="{{ $sort['nilai'] }}" selected>
                            {{ \App\Support\PemesananSorter::KOLOM[$sort['kolom']] }}
                            ({{ $sort['arah'] === 'asc' ? 'naik' : 'turun' }})
                        </option>
                    @endif

                    @foreach (\App\Support\PemesananSorter::OPSI as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($sort['nilai'] === $nilai)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Terapkan
                </button>
                <a href="{{ route('admin.laporan.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </div>
    </form>

    <div class="mb-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Total Pemesanan</p>
            <p class="mt-2 text-3xl font-semibold">{{ number_format($ringkasan['jumlah_pemesanan'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Total Peserta</p>
            <p class="mt-2 text-3xl font-semibold">{{ number_format($ringkasan['jumlah_peserta'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Pendapatan Lunas</p>
            <p class="mt-2 text-2xl font-semibold">Rp {{ number_format($ringkasan['total_pendapatan'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-sm text-slate-500">Belum Dibayar</p>
            <p class="mt-2 text-3xl font-semibold">{{ number_format($ringkasan['belum_dibayar'], 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">
            Periode {{ \Illuminate\Support\Carbon::parse($filter['dari'])->translatedFormat('d M Y') }}
            &ndash; {{ \Illuminate\Support\Carbon::parse($filter['sampai'])->translatedFormat('d M Y') }}
            &middot; {{ \App\Support\PemesananSorter::KOLOM[$sort['kolom']] }}
            {{ $sort['arah'] === 'asc' ? 'naik' : 'turun' }}
        </p>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.laporan.pdf', $filter) }}" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">
                Export PDF
            </a>
            <a href="{{ route('admin.laporan.excel', $filter) }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                Export Excel
            </a>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <x-admin.sort-link kolom="kode_pemesanan" label="Kode" />
                        <x-admin.sort-link kolom="tanggal_kunjungan" label="Tanggal" />
                        <x-admin.sort-link kolom="nama_kelompok" label="Kelompok" />
                        <th class="px-4 py-3 font-medium">Pemesan</th>
                        <th class="px-4 py-3 font-medium">Petugas Konfirmasi</th>
                        <x-admin.sort-link kolom="jumlah_peserta" label="Peserta" class="text-right" align="right" />
                        <x-admin.sort-link kolom="total_harga" label="Total" class="text-right" align="right" />
                        <x-admin.sort-link kolom="status" label="Status" />
                        <x-admin.sort-link kolom="status_pembayaran" label="Pembayaran" />
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pemesanan as $item)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-700">{{ $item->kode_pemesanan }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                {{ $item->tanggal_kunjungan?->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{{ $item->nama_kelompok }}</p>
                                <p class="text-xs text-slate-500">{{ $item->jenis_kelompok }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-slate-700">{{ $item->pengguna?->nama }}</p>
                                <p class="text-xs text-slate-500">{{ $item->pengguna?->email }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                {{ $item->dikonfirmasiOleh?->nama ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right text-slate-600">
                                {{ $item->jumlah_peserta }}
                                <span class="text-xs text-slate-400">({{ $item->jumlah_anak }}A/{{ $item->jumlah_dewasa }}D)</span>
                                <span class="block text-xs text-slate-400">{{ $item->jumlah_snack }} snack</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right text-slate-700">
                                Rp {{ number_format($item->total_harga, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3">
                                @include('admin.pemesanan._status', ['status' => $item->status])
                            </td>
                            <td class="px-4 py-3">
                                @include('admin.pemesanan._status_pembayaran', ['status' => $item->status_pembayaran])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center text-sm text-slate-500">
                                Tidak ada pemesanan pada periode dan filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
