@extends('admin.layouts.app')

@section('title', 'Pengaturan')
@section('subtitle', 'Kontak dan harga snack')

@section('content')
    <div class="max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <p class="mb-4 text-sm leading-6 text-slate-600">
            Informasi kontak akan ditampilkan pada aplikasi mobile pengunjung melalui endpoint
            <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">/api/v1/pengaturan/kontak</code>.
            Harga snack dipakai untuk menghitung perkiraan total pengajuan baru.
        </p>

        <form method="POST" action="{{ route('admin.pengaturan.update') }}">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                <div>
                    <label for="kontak_whatsapp" class="mb-1 block text-sm font-medium text-slate-700">WhatsApp</label>
                    <input
                        id="kontak_whatsapp"
                        name="kontak_whatsapp"
                        type="text"
                        value="{{ old('kontak_whatsapp', $kontak['whatsapp']) }}"
                        placeholder="62812xxxxxxx"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                    >
                    <p class="mt-1 text-xs text-slate-500">Gunakan format internasional, contoh 62812xxxxxxx.</p>
                    @error('kontak_whatsapp')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="kontak_email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input
                        id="kontak_email"
                        name="kontak_email"
                        type="email"
                        value="{{ old('kontak_email', $kontak['email']) }}"
                        placeholder="info@example.com"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                    >
                    @error('kontak_email')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="kontak_instagram" class="mb-1 block text-sm font-medium text-slate-700">Instagram</label>
                    <input
                        id="kontak_instagram"
                        name="kontak_instagram"
                        type="text"
                        value="{{ old('kontak_instagram', $kontak['instagram']) }}"
                        placeholder="@wplbogor"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                    >
                    @error('kontak_instagram')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6 border-t border-slate-200 pt-6">
                <h2 class="text-sm font-semibold text-slate-900">Harga Snack</h2>
                <p class="mt-1 text-xs leading-5 text-slate-500">
                    Harga per porsi untuk pengajuan baru. Pemesanan yang sudah ada tetap memakai
                    harga saat pemesanan dibuat. Kosongkan atau isi 0 untuk menampilkan
                    <span class="font-medium text-slate-700">snack gratis</span>.
                </p>

                <div class="mt-3">
                    <label for="harga_snack" class="mb-1 block text-sm font-medium text-slate-700">Harga per porsi</label>
                    <div class="flex items-center gap-2">
                        <span class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-500">Rp</span>
                        <input
                            id="harga_snack"
                            name="harga_snack"
                            type="number"
                            min="0"
                            max="1000000"
                            step="500"
                            value="{{ old('harga_snack', $hargaSnack) }}"
                            inputmode="numeric"
                            placeholder="0"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                        >
                    </div>
                    @if ($hargaSnack === 0)
                        <p class="mt-1 text-xs font-medium text-emerald-700">Saat ini snack gratis.</p>
                    @else
                        <p class="mt-1 text-xs text-slate-500">
                            Saat ini {{ \App\Models\PengaturanSistem::labelHargaSnack($hargaSnack) }}/porsi.
                            Isi 0 atau kosongkan bila snack gratis.
                        </p>
                    @endif
                    @error('harga_snack')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
@endsection
