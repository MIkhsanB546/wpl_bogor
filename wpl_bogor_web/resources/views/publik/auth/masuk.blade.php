@extends('publik.layouts.app')

@section('judul', 'Masuk — Perpustakaan dan Galeri Kota Bogor')
@section('sembunyikan-galat')
@endsection

@section('konten')
    <section class="relative overflow-hidden py-12 sm:py-16">
        <div class="pola-titik absolute inset-0 opacity-40"></div>
        <div class="relative mx-auto grid max-w-5xl gap-10 px-4 sm:px-6 lg:grid-cols-[1fr_0.9fr] lg:items-center">
            <div class="hidden lg:block">
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-700">Portal Pengunjung</p>
                <h1 class="mt-3 font-serif text-4xl font-semibold leading-tight tracking-tight text-lembaga-950">
                    Masuk untuk mengelola kunjungan Anda
                </h1>
                <p class="mt-5 max-w-md text-base leading-relaxed text-slate-600">
                    Akun pengunjung digunakan untuk mengajukan kunjungan WPL, memantau status
                    persetujuan, menjawab jadwal alternatif, dan melihat riwayat kunjungan.
                </p>

                <ul class="mt-8 space-y-4 text-sm text-slate-600">
                    @foreach ([
                        'Ajukan jadwal kunjungan kelompok secara daring.',
                        'Pantau status persetujuan dan pembayaran.',
                        'Terima atau tolak jadwal alternatif dari admin.',
                    ] as $manfaat)
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-lembaga-900 text-emas-300">
                                <x-publik.ikon nama="cek" kelas="h-3.5 w-3.5" />
                            </span>
                            {{ $manfaat }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="w-full rounded-[1.5rem] border border-lembaga-100 bg-white p-6 shadow-xl sm:p-8">
                <div class="lg:hidden">
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-700">Portal Pengunjung</p>
                    <h1 class="mt-2 font-serif text-2xl font-semibold tracking-tight text-lembaga-950">Masuk ke akun Anda</h1>
                </div>
                <div class="hidden lg:block">
                    <h2 class="font-serif text-2xl font-semibold tracking-tight text-lembaga-950">Masuk</h2>
                    <p class="mt-1 text-sm text-slate-500">Gunakan email dan kata sandi akun pengunjung.</p>
                </div>

                <form method="POST" action="{{ route('masuk.store') }}" class="mt-6 space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="block text-sm font-medium text-lembaga-900">Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="email"
                            placeholder="nama@email.com"
                            @class([
                                'mt-1.5 block w-full rounded-xl border bg-white px-4 py-3 text-sm text-lembaga-950 shadow-sm outline-none transition placeholder:text-slate-400 focus:ring-2',
                                'border-rose-300 focus:border-rose-400 focus:ring-rose-100' => $errors->has('email'),
                                'border-lembaga-200 focus:border-lembaga-500 focus:ring-lembaga-100' => ! $errors->has('email'),
                            ])
                        >
                        @error('email')
                            <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <label for="password" class="block text-sm font-medium text-lembaga-900">Kata sandi</label>
                        </div>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                            @class([
                                'mt-1.5 block w-full rounded-xl border bg-white px-4 py-3 text-sm text-lembaga-950 shadow-sm outline-none transition placeholder:text-slate-400 focus:ring-2',
                                'border-rose-300 focus:border-rose-400 focus:ring-rose-100' => $errors->has('password'),
                                'border-lembaga-200 focus:border-lembaga-500 focus:ring-lembaga-100' => ! $errors->has('password'),
                            ])
                        >
                        @error('password')
                            <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="flex items-center gap-2.5 text-sm text-slate-600">
                        <input type="checkbox" name="ingat" value="1" class="h-4 w-4 rounded border-lembaga-300 text-lembaga-900 focus:ring-lembaga-500">
                        Ingat saya di perangkat ini
                    </label>

                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-lembaga-900 px-5 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-lembaga-800">
                        Masuk
                        <x-publik.ikon nama="panah" kelas="h-4 w-4" />
                    </button>
                </form>

                <p class="mt-6 border-t border-lembaga-100 pt-5 text-center text-sm text-slate-600">
                    Belum memiliki akun?
                    <a href="{{ route('daftar') }}" class="font-semibold text-lembaga-800 underline decoration-emas-400 decoration-2 underline-offset-4 hover:text-lembaga-600">
                        Daftar anggota
                    </a>
                </p>

                <p class="mt-3 text-center text-xs text-slate-400">
                    Administrator?
                    <a href="{{ route('admin.login') }}" class="font-medium text-slate-500 hover:text-lembaga-700">Masuk dashboard admin</a>
                </p>
            </div>
        </div>
    </section>
@endsection
