@extends('admin.layouts.app')

@section('title', 'Kelola Fasilitas')
@section('subtitle', $fasilitas->nama)

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.fasilitas.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">&larr; Kembali ke daftar fasilitas</a>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-base font-semibold">Detail Fasilitas</h2>
            <p class="mt-1 text-sm text-slate-500">Perubahan nama akan memperbarui slug secara otomatis.</p>

            <form method="POST" action="{{ route('admin.fasilitas.update', $fasilitas) }}" class="mt-4">
                @csrf
                @method('PUT')
                @include('admin.fasilitas._form')

                <div class="mt-6 flex items-center gap-2">
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        Simpan Perubahan
                    </button>
                    <a href="{{ route('admin.fasilitas.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Batal
                    </a>
                </div>
            </form>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold">Tarif</h2>
                    <p class="mt-1 text-sm text-slate-500">Fasilitas tanpa tarif dianggap gratis.</p>
                </div>
                <a href="{{ route('admin.fasilitas.tarif.create', $fasilitas) }}" class="shrink-0 rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                    Tambah Tarif
                </a>
            </div>

            <div class="mt-4 divide-y divide-slate-100">
                @forelse ($fasilitas->tarif as $tarif)
                    <div class="flex items-start justify-between gap-4 py-3">
                        <div class="min-w-0">
                            <p class="font-medium text-slate-800">
                                {{ $tarif->nama }}
                                @unless ($tarif->aktif)
                                    <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500">Nonaktif</span>
                                @endunless
                            </p>
                            <p class="mt-1 text-sm text-slate-600">
                                Rp {{ number_format($tarif->harga, 0, ',', '.') }} / {{ $tarif->satuan }}
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <a href="{{ route('admin.fasilitas.tarif.edit', [$fasilitas, $tarif]) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('admin.fasilitas.tarif.destroy', [$fasilitas, $tarif]) }}" onsubmit="return confirm('Hapus tarif ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-sm text-slate-500">Belum ada tarif. Fasilitas ini gratis.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
