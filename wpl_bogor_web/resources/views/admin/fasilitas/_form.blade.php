@php
    $nilaiNama = old('nama', $fasilitas->nama ?? '');
    $nilaiDeskripsi = old('deskripsi', $fasilitas->deskripsi ?? '');
    $nilaiUrutan = old('urutan', $fasilitas->urutan ?? 0);
    $nilaiAktif = old('aktif', $fasilitas->aktif ?? true);
    $kelasInput = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none';
@endphp

<div class="space-y-4">
    <div>
        <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Fasilitas</label>
        <input
            id="nama"
            name="nama"
            type="text"
            value="{{ $nilaiNama }}"
            required
            class="{{ $kelasInput }}"
        >
        @error('nama')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="deskripsi" class="mb-1 block text-sm font-medium text-slate-700">Deskripsi</label>
        <textarea id="deskripsi" name="deskripsi" rows="3" class="{{ $kelasInput }}">{{ $nilaiDeskripsi }}</textarea>
        @error('deskripsi')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="urutan" class="mb-1 block text-sm font-medium text-slate-700">Urutan Tampil</label>
            <input
                id="urutan"
                name="urutan"
                type="number"
                min="0"
                max="999"
                value="{{ $nilaiUrutan }}"
                required
                class="{{ $kelasInput }}"
            >
            @error('urutan')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-end pb-2">
            <input type="hidden" name="aktif" value="0">
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="aktif" value="1" @checked($nilaiAktif) class="rounded border-slate-300">
                Aktif dan tampil di aplikasi
            </label>
        </div>
    </div>

    @error('aktif')
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
</div>
