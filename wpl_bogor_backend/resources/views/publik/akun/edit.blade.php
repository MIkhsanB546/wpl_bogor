@extends('publik.layouts.app')

@section('judul', 'Akun Saya — Perpustakaan dan Galeri Kota Bogor')

@section('konten')
    <section class="relative overflow-hidden bg-lembaga-950 text-white">
        <div class="pola-arsip absolute inset-0 opacity-70"></div>
        <div class="relative mx-auto max-w-5xl px-4 py-12 sm:px-6 sm:py-14">
            <nav class="flex items-center gap-2 text-xs text-lembaga-300" aria-label="Remah roti">
                <a href="{{ route('beranda') }}" class="hover:text-white">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-lembaga-100">Akun Saya</span>
            </nav>

            <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-300">Pengaturan Akun</p>
                    <h1 class="mt-2 font-serif text-3xl font-semibold tracking-tight sm:text-4xl">Akun Saya</h1>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-lembaga-200">
                        Perbarui data akun, ganti kata sandi, atau hapus akun Anda.
                        Perubahan berlaku untuk akses web dan aplikasi mobile.
                    </p>
                </div>

                <a href="{{ route('pemesanan-saya.index') }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/15">
                    <x-publik.ikon nama="tiket" kelas="h-4 w-4" />
                    Pemesanan Saya
                </a>
            </div>
        </div>
    </section>

    <section class="py-10">
        <div class="mx-auto grid max-w-5xl gap-6 px-4 sm:px-6 lg:grid-cols-[0.8fr_1.6fr] lg:items-start">
            {{-- Ringkasan akun --}}
            <aside class="rounded-2xl border border-lembaga-100 bg-white p-6 shadow-sm lg:sticky lg:top-24">
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-lembaga-900 text-emas-300">
                    <x-publik.ikon nama="pengguna" kelas="h-7 w-7" />
                </div>
                <h2 class="mt-4 font-serif text-xl font-semibold text-lembaga-950">{{ $pengguna->nama }}</h2>
                <p class="mt-1 break-all text-sm text-slate-500">{{ $pengguna->email }}</p>

                <dl class="mt-6 space-y-3 border-t border-lembaga-100 pt-5 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Kode pengguna</dt>
                        <dd class="font-semibold text-lembaga-900">{{ $pengguna->kode_pengguna }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Status</dt>
                        <dd class="font-semibold text-emerald-700">{{ $pengguna->aktif ? 'Aktif' : 'Nonaktif' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Terdaftar</dt>
                        <dd class="font-medium text-lembaga-900">{{ $pengguna->created_at?->translatedFormat('d F Y') }}</dd>
                    </div>
                </dl>

                <p class="mt-6 rounded-xl bg-lembaga-50 px-4 py-3 text-xs leading-relaxed text-slate-500">
                    Data akun digunakan untuk menghubungi penanggung jawab kunjungan dan menampilkan
                    riwayat pemesanan Anda.
                </p>
            </aside>

            <div class="space-y-6">
                {{-- Data akun --}}
                <section class="rounded-2xl border border-lembaga-100 bg-white p-6 shadow-sm sm:p-8">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-lembaga-50 text-lembaga-800">
                            <x-publik.ikon nama="pengguna" kelas="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="font-serif text-xl font-semibold text-lembaga-950">Data akun</h2>
                            <p class="mt-1 text-sm text-slate-500">Perbarui nama, email, dan nomor telepon Anda.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('akun.update') }}" class="mt-6 space-y-5">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="nama" class="block text-sm font-medium text-lembaga-900">Nama lengkap</label>
                            <input
                                id="nama"
                                name="nama"
                                type="text"
                                value="{{ old('nama', $pengguna->nama) }}"
                                required
                                autocomplete="name"
                                maxlength="100"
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
                                    value="{{ old('email', $pengguna->email) }}"
                                    required
                                    autocomplete="email"
                                    maxlength="150"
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
                                <label for="nomor_telepon" class="block text-sm font-medium text-lembaga-900">
                                    Nomor telepon <span class="font-normal text-slate-400">(opsional)</span>
                                </label>
                                <input
                                    id="nomor_telepon"
                                    name="nomor_telepon"
                                    type="text"
                                    value="{{ old('nomor_telepon', $pengguna->nomor_telepon) }}"
                                    autocomplete="tel"
                                    maxlength="20"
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

                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                            <label for="current_password_profil" class="block text-sm font-medium text-amber-900">
                                Kata sandi saat ini
                            </label>
                            <p class="mt-1 text-xs leading-relaxed text-amber-800">
                                Wajib diisi hanya jika Anda mengubah alamat email.
                            </p>
                            <input
                                id="current_password_profil"
                                name="current_password"
                                type="password"
                                autocomplete="current-password"
                                placeholder="Kata sandi akun"
                                @class([
                                    'mt-2 block w-full rounded-xl border bg-white px-4 py-3 text-sm text-lembaga-950 shadow-sm outline-none transition placeholder:text-slate-400 focus:ring-2',
                                    'border-rose-300 focus:border-rose-400 focus:ring-rose-100' => $errors->has('current_password'),
                                    'border-amber-200 focus:border-amber-400 focus:ring-amber-100' => ! $errors->has('current_password'),
                                ])
                            >
                            @error('current_password')
                                <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-lembaga-900 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-lembaga-800">
                                Simpan perubahan
                                <x-publik.ikon nama="cek" kelas="h-4 w-4" />
                            </button>
                        </div>
                    </form>
                </section>

                {{-- Kata sandi --}}
                <section class="rounded-2xl border border-lembaga-100 bg-white p-6 shadow-sm sm:p-8">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-lembaga-50 text-lembaga-800">
                            <x-publik.ikon nama="digital" kelas="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="font-serif text-xl font-semibold text-lembaga-950">Kata sandi</h2>
                            <p class="mt-1 text-sm text-slate-500">Gunakan kata sandi yang kuat dan tidak dipakai di layanan lain.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('akun.password') }}" class="mt-6 space-y-5">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="current_password" class="block text-sm font-medium text-lembaga-900">Kata sandi saat ini</label>
                            <input
                                id="current_password"
                                name="current_password"
                                type="password"
                                required
                                autocomplete="current-password"
                                @class([
                                    'mt-1.5 block w-full rounded-xl border bg-white px-4 py-3 text-sm text-lembaga-950 shadow-sm outline-none transition placeholder:text-slate-400 focus:ring-2',
                                    'border-rose-300 focus:border-rose-400 focus:ring-rose-100' => $errors->has('current_password'),
                                    'border-lembaga-200 focus:border-lembaga-500 focus:ring-lembaga-100' => ! $errors->has('current_password'),
                                ])
                            >
                            @error('current_password')
                                <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="password" class="block text-sm font-medium text-lembaga-900">Kata sandi baru</label>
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
                                <label for="password_confirmation" class="block text-sm font-medium text-lembaga-900">Ulangi kata sandi baru</label>
                                <input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    required
                                    autocomplete="new-password"
                                    class="mt-1.5 block w-full rounded-xl border border-lembaga-200 bg-white px-4 py-3 text-sm text-lembaga-950 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-lembaga-500 focus:ring-2 focus:ring-lembaga-100"
                                >
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-lembaga-900 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-lembaga-800">
                                Perbarui kata sandi
                                <x-publik.ikon nama="cek" kelas="h-4 w-4" />
                            </button>
                        </div>
                    </form>
                </section>

                {{-- Hapus akun --}}
                <section class="rounded-2xl border border-rose-200 bg-white p-6 shadow-sm sm:p-8">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-700">
                            <x-publik.ikon nama="info" kelas="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="font-serif text-xl font-semibold text-rose-900">Hapus akun</h2>
                            <p class="mt-1 text-sm leading-relaxed text-slate-600">
                                Akun tidak dapat dipakai lagi setelah dihapus. Nama, email, nomor telepon,
                                dan kata sandi akan dianonimkan. Riwayat pemesanan tetap disimpan untuk
                                kebutuhan administrasi.
                            </p>
                        </div>
                    </div>

                    @if ($punyaPemesananAktif)
                        <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-relaxed text-amber-900">
                            <p class="font-semibold">Akun belum dapat dihapus.</p>
                            <p class="mt-1">
                                Masih ada pemesanan yang aktif. Selesaikan atau batalkan pemesanan tersebut
                                terlebih dahulu melalui
                                <a href="{{ route('pemesanan-saya.index') }}" class="font-semibold underline underline-offset-2">Pemesanan Saya</a>.
                            </p>
                        </div>
                    @endif

                    <form
                        method="POST"
                        action="{{ route('akun.destroy') }}"
                        class="mt-5 space-y-5"
                        onsubmit="return confirm('Hapus akun Anda secara permanen? Tindakan ini tidak dapat dibatalkan.');"
                    >
                        @csrf
                        @method('DELETE')

                        <div>
                            <label for="password_hapus" class="block text-sm font-medium text-lembaga-900">Kata sandi akun</label>
                            <input
                                id="password_hapus"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi untuk konfirmasi"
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

                        <label class="flex items-start gap-3 text-sm text-slate-600">
                            <input
                                type="checkbox"
                                name="setuju"
                                value="1"
                                required
                                class="mt-0.5 h-4 w-4 rounded border-lembaga-300 text-rose-700 focus:ring-rose-500"
                            >
                            <span>Saya memahami bahwa akun ini akan dihapus dan tidak dapat dipulihkan.</span>
                        </label>
                        @error('setuju')
                            <p class="text-sm text-rose-700">{{ $message }}</p>
                        @enderror
                        @error('akun')
                            <p class="text-sm text-rose-700">{{ $message }}</p>
                        @enderror

                        <div class="flex justify-end">
                            <button
                                type="submit"
                                @disabled($punyaPemesananAktif)
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-800 disabled:cursor-not-allowed disabled:bg-rose-300"
                            >
                                Hapus akun saya
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </section>
@endsection
