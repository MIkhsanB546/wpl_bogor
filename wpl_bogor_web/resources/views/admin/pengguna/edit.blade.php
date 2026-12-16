@extends('admin.layouts.app')

@section('title', 'Kelola Pengguna')
@section('subtitle', $pengguna->nama)

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.pengguna.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">&larr; Kembali ke daftar pengguna</a>
    </div>

    <div class="max-w-3xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <p class="text-sm font-semibold text-slate-800">{{ $pengguna->email }}</p>
                <p class="mt-0.5 text-xs text-slate-500">
                    Terdaftar {{ $pengguna->created_at?->translatedFormat('d F Y') }}
                    @if ($pengguna->updated_at && ! $pengguna->updated_at->equalTo($pengguna->created_at))
                        &middot; diperbarui {{ $pengguna->updated_at->translatedFormat('d F Y') }}
                    @endif
                </p>
            </div>

            @if ($pengguna->is(auth()->user()))
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">Akun Anda</span>
            @elseif ($pengguna->aktif)
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Aktif</span>
            @else
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-500">Nonaktif</span>
            @endif
        </div>

        <form method="POST" action="{{ route('admin.pengguna.update', $pengguna) }}">
            @csrf
            @method('PUT')
            @include('admin.pengguna._form')

            <div class="mt-6 flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.pengguna.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
