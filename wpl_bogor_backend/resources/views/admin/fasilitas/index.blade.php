@extends('admin.layouts.app')

@section('title', 'Fasilitas')
@section('subtitle', 'Kelola fasilitas dan tarif kunjungan')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="max-w-xl text-sm text-slate-600">
            Fasilitas aktif akan tampil di aplikasi pengunjung. Atur tarif per orang pada halaman kelola.
        </p>
        <a href="{{ route('admin.fasilitas.create') }}" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
            Tambah Fasilitas
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Nama</th>
                        <th class="px-4 py-3 font-medium">Kode</th>
                        <th class="px-4 py-3 font-medium">Tarif</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($fasilitas as $item)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{{ $item->nama }}</p>
                                <p class="mt-0.5 max-w-md truncate text-xs text-slate-500">{{ $item->deskripsi ?: 'Tanpa deskripsi' }}</p>
                                <p class="mt-0.5 text-xs text-slate-400">/{{ $item->slug }}</p>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $item->kode_fasilitas }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $item->tarif_count }} tarif</td>
                            <td class="px-4 py-3">
                                @if ($item->aktif)
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Aktif</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-500">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.fasilitas.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                        Kelola
                                    </a>
                                    <form method="POST" action="{{ route('admin.fasilitas.destroy', $item) }}" onsubmit="return confirm('Hapus fasilitas ini beserta seluruh tarifnya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">
                                Belum ada fasilitas. Tambahkan fasilitas pertama Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($fasilitas->hasPages())
        <div class="mt-4">{{ $fasilitas->links() }}</div>
    @endif
@endsection
