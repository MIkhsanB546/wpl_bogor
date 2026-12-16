@extends('admin.layouts.app')

@section('title', 'Tambah Fasilitas')
@section('subtitle', 'Tambahkan fasilitas baru untuk kunjungan kelompok')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.fasilitas.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">&larr; Kembali ke daftar fasilitas</a>
    </div>

    <div class="max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <form method="POST" action="{{ route('admin.fasilitas.store') }}">
            @csrf
            @include('admin.fasilitas._form')

            <div class="mt-6 flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Simpan Fasilitas
                </button>
                <a href="{{ route('admin.fasilitas.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
