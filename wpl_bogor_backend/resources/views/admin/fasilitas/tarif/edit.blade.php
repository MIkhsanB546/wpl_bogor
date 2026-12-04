@extends('admin.layouts.app')

@section('title', 'Edit Tarif')
@section('subtitle', $fasilitas->nama)

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.fasilitas.edit', $fasilitas) }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">&larr; Kembali ke fasilitas</a>
    </div>

    <div class="max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <form method="POST" action="{{ route('admin.fasilitas.tarif.update', [$fasilitas, $tarif]) }}">
            @csrf
            @method('PUT')
            @include('admin.fasilitas.tarif._form')

            <div class="mt-6 flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.fasilitas.edit', $fasilitas) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </form>

        <form method="POST" action="{{ route('admin.fasilitas.tarif.destroy', [$fasilitas, $tarif]) }}" class="mt-4 border-t border-slate-100 pt-4" onsubmit="return confirm('Hapus tarif ini?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50">
                Hapus Tarif
            </button>
        </form>
    </div>
@endsection
