@extends('admin.layouts.app')

@section('title', 'Pemesanan')
@section('subtitle', 'Kelola pemesanan kunjungan kelompok')

@section('content')
    <form method="GET" action="{{ route('admin.pemesanan.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-48 flex-1">
            <label for="q" class="mb-1 block text-sm font-medium text-slate-700">Cari</label>
            <input
                id="q"
                name="q"
                type="text"
                value="{{ request('q') }}"
                placeholder="Kode pemesanan atau nama kelompok"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
            >
        </div>

        <div>
            <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
            <select
                id="status"
                name="status"
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
            >
                <option value="">Semua status</option>
                @foreach (\App\Enums\StatusPemesanan::cases() as $opsi)
                    <option value="{{ $opsi->value }}" @selected(request('status') === $opsi->value)>
                        {{ $opsi->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
            Filter
        </button>

        @if (request()->filled('q') || request()->filled('status'))
            <a href="{{ route('admin.pemesanan.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Reset
            </a>
        @endif
    </form>

    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Kode</th>
                        <th class="px-4 py-3 font-medium">Kelompok</th>
                        <th class="px-4 py-3 font-medium">Tanggal</th>
                        <th class="px-4 py-3 font-medium">Peserta</th>
                        <th class="px-4 py-3 font-medium text-right">Total</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Pembayaran</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pemesanan as $item)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-700">{{ $item->kode_pemesanan }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{{ $item->nama_kelompok }}</p>
                                <p class="text-xs text-slate-500">{{ $item->pengguna?->nama }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                {{ $item->tanggal_kunjungan?->format('d M Y') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $item->jumlah_peserta }} orang</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right text-slate-700">
                                Rp {{ number_format($item->total_harga, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3">
                                @include('admin.pemesanan._status', ['status' => $item->status])
                            </td>
                            <td class="px-4 py-3">
                                @include('admin.pemesanan._status_pembayaran', ['status' => $item->status_pembayaran])
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.pemesanan.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">
                                Belum ada pemesanan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($pemesanan->hasPages())
        <div class="mt-4">{{ $pemesanan->links() }}</div>
    @endif
@endsection
