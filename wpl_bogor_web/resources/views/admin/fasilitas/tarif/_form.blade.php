@php
    $nilaiNama = old('nama', $tarif->nama ?? '');
    $nilaiHarga = old('harga', $tarif->harga ?? 0);
    $nilaiSatuan = old('satuan', $tarif->satuan ?? 'orang');
    $nilaiUrutan = old('urutan', $tarif->urutan ?? 0);
    $nilaiAktif = old('aktif', $tarif->aktif ?? true);
    $kelasInput = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none';
@endphp

<div class="space-y-4">
    <div>
        <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Tarif</label>
        <input
            id="nama"
            name="nama"
            type="text"
            value="{{ $nilaiNama }}"
            placeholder="Contoh: Tanpa Pemandu"
            required
            class="{{ $kelasInput }}"
        >
        @error('nama')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="harga" class="mb-1 block text-sm font-medium text-slate-700">Harga (Rp)</label>
            <input
                id="harga"
                name="harga"
                type="number"
                min="0"
                step="1"
                value="{{ $nilaiHarga }}"
                required
                class="{{ $kelasInput }}"
            >
            @error('harga')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="satuan" class="mb-1 block text-sm font-medium text-slate-700">Satuan</label>
            <input
                id="satuan"
                name="satuan"
                type="text"
                value="{{ $nilaiSatuan }}"
                placeholder="orang"
                required
                class="{{ $kelasInput }}"
            >
            @error('satuan')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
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
                Aktif
            </label>
        </div>
    </div>

    @error('aktif')
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
</div>
