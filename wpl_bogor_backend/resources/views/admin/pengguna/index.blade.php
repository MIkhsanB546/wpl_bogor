@extends('admin.layouts.app')

@section('title', 'Pengguna')
@section('subtitle', 'Kelola akun admin dan pengunjung')

@section('content')
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <p class="max-w-2xl text-sm text-slate-600">
            Tambahkan akun admin baru atau kelola akun yang sudah ada. Hanya super admin yang dapat
            membuka halaman ini. Akun yang dinonaktifkan tidak dapat masuk ke sistem.
        </p>
        <a href="{{ route('admin.pengguna.create') }}" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
            Tambah Pengguna
        </a>
    </div>

    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        @foreach (\App\Enums\Role::cases() as $opsi)
            <a
                href="{{ request()->fullUrlWithQuery(['role' => $opsi->value, 'status' => null, 'page' => null]) }}"
                class="rounded-2xl bg-white p-4 shadow-sm ring-1 transition {{ $role === $opsi ? 'ring-slate-900' : 'ring-slate-200 hover:ring-slate-300' }}"
            >
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $opsi->label() }}</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ (int) $jumlahPerRole->get($opsi->value, 0) }}</p>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.pengguna.index') }}" class="mb-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <div class="md:col-span-2">
                <label for="q" class="mb-1 block text-sm font-medium text-slate-700">Cari pengguna</label>
                <input
                    id="q"
                    name="q"
                    type="text"
                    value="{{ $kataKunci }}"
                    placeholder="Nama, email, kode, atau nomor telepon"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="role" class="mb-1 block text-sm font-medium text-slate-700">Peran</label>
                <select id="role" name="role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
                    <option value="">Semua peran</option>
                    @foreach (\App\Enums\Role::cases() as $opsi)
                        <option value="{{ $opsi->value }}" @selected($role === $opsi)>{{ $opsi->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                <select id="status" name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
            </div>

            <div class="flex items-end gap-2 md:col-span-2 xl:col-span-4">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Terapkan Filter
                </button>

                @if ($kataKunci !== '' || $role || $status)
                    <a href="{{ route('admin.pengguna.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Pengguna</th>
                        <th class="px-4 py-3 font-medium">Peran</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Terdaftar</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pengguna as $item)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">
                                    {{ $item->nama }}
                                    @if ($item->is(auth()->user()))
                                        <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500">
                                            Akun Anda
                                        </span>
                                    @endif
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $item->email }}</p>
                                <p class="mt-0.5 font-mono text-xs text-slate-400">{{ $item->kode_pengguna }}</p>
                                <p class="mt-0.5 text-xs text-slate-400">{{ $item->nomor_telepon ?: 'Nomor telepon belum diisi' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                @php
                                    $kelasPeran = match ($item->role) {
                                        \App\Enums\Role::SuperAdmin => 'bg-violet-50 text-violet-700',
                                        \App\Enums\Role::Admin => 'bg-sky-50 text-sky-700',
                                        default => 'bg-slate-100 text-slate-600',
                                    };
                                @endphp
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $kelasPeran }}">
                                    {{ $item->role?->label() ?? 'Tanpa peran' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if ($item->aktif)
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">Aktif</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-500">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-500">
                                {{ $item->created_at?->translatedFormat('d M Y') }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.pengguna.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                        Edit
                                    </a>

                                    @unless ($item->is(auth()->user()))
                                        <form method="POST" action="{{ route('admin.pengguna.status', $item) }}" onsubmit="return confirm('Ubah status akun ini?')">
                                            @csrf
                                            <button type="submit" class="rounded-lg border px-3 py-1.5 text-xs font-medium {{ $item->aktif ? 'border-rose-200 text-rose-600 hover:bg-rose-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}">
                                                {{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">
                                Tidak ada pengguna yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($pengguna->hasPages())
        <div class="mt-4">{{ $pengguna->links() }}</div>
    @endif
@endsection
