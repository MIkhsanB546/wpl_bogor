@php
    $dataPengguna = $pengguna ?? null;
    $akunSendiri = $dataPengguna?->is(auth()->user()) ?? false;
    $nilaiNama = old('nama', $dataPengguna?->nama ?? '');
    $nilaiEmail = old('email', $dataPengguna?->email ?? '');
    $nilaiTelepon = old('nomor_telepon', $dataPengguna?->nomor_telepon ?? '');
    $nilaiRole = old('role', $dataPengguna?->role?->value ?? \App\Enums\Role::Admin->value);
    $nilaiAktif = old('aktif', $dataPengguna?->aktif ?? true);
    $kelasInput = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none';
@endphp

<div class="space-y-4">
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Lengkap</label>
            <input id="nama" name="nama" type="text" value="{{ $nilaiNama }}" required maxlength="100" class="{{ $kelasInput }}">
            @error('nama')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
            <input id="email" name="email" type="email" value="{{ $nilaiEmail }}" required maxlength="150" class="{{ $kelasInput }}">
            @error('email')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="nomor_telepon" class="mb-1 block text-sm font-medium text-slate-700">Nomor Telepon <span class="font-normal text-slate-400">(opsional)</span></label>
            <input id="nomor_telepon" name="nomor_telepon" type="text" value="{{ $nilaiTelepon }}" maxlength="20" placeholder="08xxxxxxxxxx" class="{{ $kelasInput }}">
            @error('nomor_telepon')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        @if ($akunSendiri)
            <div>
                <p class="mb-1 block text-sm font-medium text-slate-700">Peran</p>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                    {{ $dataPengguna->role?->label() }}
                </div>
                <input type="hidden" name="role" value="{{ $nilaiRole }}">
                <p class="mt-1 text-xs text-slate-500">Anda tidak dapat mengubah peran akun sendiri.</p>
                @error('role')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        @else
            <div>
                <label for="role" class="mb-1 block text-sm font-medium text-slate-700">Peran</label>
                <select id="role" name="role" required class="{{ $kelasInput }}">
                    @foreach (\App\Enums\Role::cases() as $opsi)
                        <option value="{{ $opsi->value }}" @selected($nilaiRole === $opsi->value)>{{ $opsi->label() }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Super admin dapat mengelola pengguna; admin mengelola operasional WPL.</p>
                @error('role')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        @endif
    </div>

    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
        <p class="text-sm font-semibold text-slate-700">Status akun</p>

        @if ($akunSendiri)
            <p class="mt-1 text-sm text-slate-600">Akun Anda selalu aktif dan tidak dapat dinonaktifkan dari halaman ini.</p>
            <input type="hidden" name="aktif" value="{{ $nilaiAktif ? 1 : 0 }}">
        @else
            <input type="hidden" name="aktif" value="0">
            <label class="mt-2 flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="aktif" value="1" @checked($nilaiAktif) class="rounded border-slate-300">
                Akun aktif dan dapat masuk ke sistem
            </label>
        @endif

        @error('aktif')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="password" class="mb-1 block text-sm font-medium text-slate-700">
                Kata Sandi
                @if ($dataPengguna)
                    <span class="font-normal text-slate-400">(kosongkan jika tidak diubah)</span>
                @endif
            </label>
            <input
                id="password"
                name="password"
                type="password"
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                @if (! $dataPengguna) required @endif
                class="{{ $kelasInput }}"
            >
            @error('password')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="mb-1 block text-sm font-medium text-slate-700">Ulangi Kata Sandi</label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                placeholder="Ketik ulang kata sandi"
                @if (! $dataPengguna) required @endif
                class="{{ $kelasInput }}"
            >
        </div>
    </div>
</div>
