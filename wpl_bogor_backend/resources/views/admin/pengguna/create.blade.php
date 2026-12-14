@extends('admin.layouts.app')

@section('title', 'Tambah Pengguna')
@section('subtitle', 'Buat akun admin atau pengunjung baru')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.pengguna.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">&larr; Kembali ke daftar pengguna</a>
    </div>

    <div class="max-w-3xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <div class="mb-5 rounded-xl bg-sky-50 px-4 py-3 text-sm leading-relaxed text-sky-800">
            Akun dengan peran <span class="font-semibold">Admin</span> dapat mengelola pemesanan, fasilitas,
            pengaturan, dan laporan. Peran <span class="font-semibold">Super Admin</span> juga dapat mengelola
            pengguna.
        </div>

        <form method="POST" action="{{ route('admin.pengguna.store') }}">
            @csrf
            @include('admin.pengguna._form')

            <div class="mt-6 flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Simpan Pengguna
                </button>
                <a href="{{ route('admin.pengguna.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
