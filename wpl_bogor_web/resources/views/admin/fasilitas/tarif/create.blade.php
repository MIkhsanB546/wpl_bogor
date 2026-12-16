@extends('admin.layouts.app')

@section('title', 'Tambah Tarif')
@section('subtitle', $fasilitas->nama)

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.fasilitas.edit', $fasilitas) }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">&larr; Kembali ke fasilitas</a>
    </div>

    <div class="max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <form method="POST" action="{{ route('admin.fasilitas.tarif.store', $fasilitas) }}">
            @csrf
            @include('admin.fasilitas.tarif._form')

            <div class="mt-6 flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Simpan Tarif
                </button>
                <a href="{{ route('admin.fasilitas.edit', $fasilitas) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
