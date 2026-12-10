@extends('publik.layouts.app')

@section('judul', 'Daftar Anggota — Perpustakaan dan Galeri Kota Bogor')
@section('sembunyikan-galat')
@endsection

@section('konten')
    <section class="relative overflow-hidden py-12 sm:py-16">
        <div class="pola-titik absolute inset-0 opacity-40"></div>
        <div class="relative mx-auto grid max-w-5xl gap-10 px-4 sm:px-6 lg:grid-cols-[0.85fr_1.15fr] lg:items-center">
            <div class="hidden lg:block">
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-700">Pendaftaran Anggota</p>
                <h1 class="mt-3 font-serif text-4xl font-semibold leading-tight tracking-tight text-lembaga-950">
                    Satu akun untuk semua layanan
                </h1>
                <p class="mt-5 max-w-md text-base leading-relaxed text-slate-600">
                    Buat akun pengunjung untuk mengajukan kunjungan WPL dan mengelola riwayat
                    kunjungan kelompok Anda. Pendaftaran akun tidak dipungut biaya.
                </p>

                <div class="mt-8 rounded-2xl border border-emas-200 bg-emas-50 p-5 text-sm leading-relaxed text-emas-900">
                    <p class="font-semibold">Siapkan data berikut</p>
                    <ul class="mt-2 space-y-1.5">
                        <li>Nama lengkap penanggung jawab kelompok.</li>
                        <li>Email aktif untuk menerima informasi.</li>
                        <li>Nomor telepon/WhatsApp yang dapat dihubungi.</li>
                    </ul>
                </div>

                <p class="mt-6 text-xs leading-relaxed text-slate-500">
                    Untuk penerbitan kartu anggota perpustakaan, lengkapi persyaratan di layanan
                    keanggotaan pada jam kerja.
                </p>
            </div>

            <div class="w-full rounded-[1.5rem] border border-lembaga-100 bg-white p-6 shadow-xl sm:p-8">
                <div class="lg:hidden">
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-700">Pendaftaran Anggota</p>
                    <h1 class="mt-2 font-serif text-2xl font-semibold tracking-tight text-lembaga-950">Buat akun pengunjung</h1>
                </div>
                <div class="hidden lg:block">
                    <h2 class="font-serif text-2xl font-semibold tracking-tight text-lembaga-950">Buat akun</h2>
                    <p class="mt-1 text-sm text-slate-500">Isi data penanggung jawab kunjungan.</p>
                </div>

                <form method="POST" action="{{ route('daftar.store') }}" class="mt-6 space-y-5">
                    @csrf

                    <div>
                        <label for="nama" class="block text-sm font-medium text-lembaga-900">Nama lengkap</label>
                        <input
                            id="nama"
                            name="nama"
                            type="text"
                            value="{{ old('nama') }}"
                            required
                            autofocus
                            autocomplete="name"
                            maxlength="100"
                            placeholder="Nama penanggung jawab"
                            @class([
                                'mt-1.5 block w-full rounded-xl border bg-white px-4 py-3 text-sm text-lembaga-950 shadow-sm outline-none transition placeholder:text-slate-400 focus:ring-2',
                                'border-rose-300 focus:border-rose-400 focus:ring-rose-100' => $errors->has('nama'),
                                'border-lembaga-200 focus:border-lembaga-500 focus:ring-lembaga-100' => ! $errors->has('nama'),
                            ])
                        >
                        @error('nama')
                            <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="email" class="block text-sm font-medium text-lembaga-900">Email</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                required
                                autocomplete="email"
                                maxlength="150"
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
                            <label for="nomor_telepon" class="block text-sm font-medium text-lembaga-900">Nomor telepon <span class="font-normal text-slate-400">(opsional)</span></label>
                            <input
                                id="nomor_telepon"
                                name="nomor_telepon"
                                type="text"
                                value="{{ old('nomor_telepon') }}"
                                autocomplete="tel"
                                maxlength="20"
                                placeholder="08xxxxxxxxxx"
                                @class([
                                    'mt-1.5 block w-full rounded-xl border bg-white px-4 py-3 text-sm text-lembaga-950 shadow-sm outline-none transition placeholder:text-slate-400 focus:ring-2',
                                    'border-rose-300 focus:border-rose-400 focus:ring-rose-100' => $errors->has('nomor_telepon'),
                                    'border-lembaga-200 focus:border-lembaga-500 focus:ring-lembaga-100' => ! $errors->has('nomor_telepon'),
                                ])
                            >
                            @error('nomor_telepon')
                                <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="password" class="block text-sm font-medium text-lembaga-900">Kata sandi</label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="new-password"
                                placeholder="Minimal 8 karakter"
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

                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium text-lembaga-900">Ulangi kata sandi</label>
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                required
                                autocomplete="new-password"
                                placeholder="Ketik ulang kata sandi"
                                class="mt-1.5 block w-full rounded-xl border border-lembaga-200 bg-white px-4 py-3 text-sm text-lembaga-950 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-lembaga-500 focus:ring-2 focus:ring-lembaga-100"
                            >
                        </div>
                    </div>

                    <p class="rounded-xl bg-lembaga-50 px-4 py-3 text-xs leading-relaxed text-slate-500">
                        Dengan mendaftar, Anda menyetujui data digunakan untuk keperluan layanan
                        perpustakaan dan komunikasi terkait kunjungan.
                    </p>

                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-lembaga-900 px-5 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-lembaga-800">
                        Buat akun
                        <x-publik.ikon nama="panah" kelas="h-4 w-4" />
                    </button>
                </form>

                <p class="mt-6 border-t border-lembaga-100 pt-5 text-center text-sm text-slate-600">
                    Sudah memiliki akun?
                    <a href="{{ route('masuk') }}" class="font-semibold text-lembaga-800 underline decoration-emas-400 decoration-2 underline-offset-4 hover:text-lembaga-600">
                        Masuk di sini
                    </a>
                </p>
            </div>
        </div>
    </section>
@endsection
