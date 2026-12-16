@extends('admin.layouts.app')

@section('title', 'Edit Pemesanan')
@section('subtitle', $pemesanan->kode_pemesanan)

@section('content')
    @php
        $lama = collect(
            old(
                'fasilitas',
                $pemesanan->fasilitas
                    ->mapWithKeys(
                        fn ($item) => [
                            $item->fasilitas_id => [
                                'fasilitas_id' => $item->fasilitas_id,
                                'tarif_fasilitas_id' => $item->tarif_fasilitas_id,
                            ],
                        ],
                    )
                    ->all(),
            ),
        )->filter(fn ($item) => is_array($item));

        $dipilihLama = $lama->pluck('fasilitas_id')->map(fn ($id) => (int) $id)->all();
        $tarifLama = $lama
            ->mapWithKeys(fn ($item) => [(int) ($item['fasilitas_id'] ?? 0) => (int) ($item['tarif_fasilitas_id'] ?? 0)])
            ->all();

        $anakAwal = (int) old('jumlah_anak', $pemesanan->jumlah_anak);
        $dewasaAwal = (int) old('jumlah_dewasa', $pemesanan->jumlah_dewasa);
        $snackAwal = (int) old('jumlah_snack', $pemesanan->jumlah_snack ?? $pemesanan->jumlah_anak);
        $snackGratis = (int) $hargaSnack === 0;

        $kelasInput = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none';
    @endphp

    <div class="mb-4">
        <a href="{{ route('admin.pemesanan.show', $pemesanan) }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
            &larr; Kembali ke detail pemesanan
        </a>
    </div>

    <form method="POST" action="{{ route('admin.pemesanan.update', $pemesanan) }}" id="form-ubah-pemesanan"
        class="grid gap-6 xl:grid-cols-[1.4fr_0.6fr] xl:items-start">
        @csrf
        @method('PUT')

        <div class="space-y-4">
            <x-admin.card title="Data Kelompok" description="Perubahan akan disimpan dan dicatat pada riwayat pemesanan.">
                <div class="space-y-4">
                    <div>
                        <label for="nama_kelompok" class="mb-1 block text-sm font-medium text-slate-700">Nama kelompok</label>
                        <input id="nama_kelompok" name="nama_kelompok" type="text"
                            value="{{ old('nama_kelompok', $pemesanan->nama_kelompok) }}" required maxlength="150"
                            class="{{ $kelasInput }}">
                        @error('nama_kelompok')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="jenis_kelompok" class="mb-1 block text-sm font-medium text-slate-700">Jenis kelompok</label>
                            <select id="jenis_kelompok" name="jenis_kelompok" required class="{{ $kelasInput }}">
                                @foreach (['Sekolah', 'Universitas', 'Instansi', 'Komunitas', 'Keluarga', 'Lainnya'] as $jenis)
                                    <option value="{{ $jenis }}" @selected(old('jenis_kelompok', $pemesanan->jenis_kelompok) === $jenis)>
                                        {{ $jenis }}</option>
                                @endforeach
                            </select>
                            @error('jenis_kelompok')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tanggal_kunjungan" class="mb-1 block text-sm font-medium text-slate-700">Tanggal kunjungan</label>
                            <input id="tanggal_kunjungan" name="tanggal_kunjungan" type="date"
                                value="{{ old('tanggal_kunjungan', $pemesanan->tanggal_kunjungan?->toDateString()) }}"
                                min="{{ now()->toDateString() }}" required class="{{ $kelasInput }}">
                            @error('tanggal_kunjungan')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="jumlah_anak" class="mb-1 block text-sm font-medium text-slate-700">Jumlah anak</label>
                            <input id="jumlah_anak" name="jumlah_anak" type="number" min="0" max="1000"
                                value="{{ $anakAwal }}" required inputmode="numeric" class="{{ $kelasInput }}">
                            @error('jumlah_anak')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="jumlah_dewasa" class="mb-1 block text-sm font-medium text-slate-700">Jumlah dewasa</label>
                            <input id="jumlah_dewasa" name="jumlah_dewasa" type="number" min="0" max="1000"
                                value="{{ $dewasaAwal }}" required inputmode="numeric" class="{{ $kelasInput }}">
                            @error('jumlah_dewasa')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="jumlah_snack" class="mb-1 block text-sm font-medium text-slate-700">Jumlah snack</label>
                            <input id="jumlah_snack" name="jumlah_snack" type="number" min="0" max="1000"
                                value="{{ $snackAwal }}" inputmode="numeric" class="{{ $kelasInput }}">
                            <p class="mt-1 text-xs text-slate-400">
                                @if ($snackGratis)
                                    Snack gratis, terisi otomatis sesuai jumlah anak.
                                @else
                                    Rp {{ number_format($hargaSnack, 0, ',', '.') }}/porsi, terisi otomatis sesuai jumlah anak.
                                @endif
                            </p>
                            @error('jumlah_snack')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @error('jumlah_peserta')
                        <p class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ $message }}</p>
                    @enderror

                    <div>
                        <label for="catatan" class="mb-1 block text-sm font-medium text-slate-700">Catatan pengunjung</label>
                        <textarea id="catatan" name="catatan" rows="3" maxlength="2000" class="{{ $kelasInput }}">{{ old('catatan', $pemesanan->catatan) }}</textarea>
                        @error('catatan')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="catatan_perubahan" class="mb-1 block text-sm font-medium text-slate-700">
                            Catatan perubahan <span class="font-normal text-slate-400">(opsional)</span>
                        </label>
                        <textarea id="catatan_perubahan" name="catatan_perubahan" rows="2" maxlength="1000"
                            placeholder="Contoh: peserta bertambah 5 orang setelah konfirmasi."
                            class="{{ $kelasInput }}">{{ old('catatan_perubahan') }}</textarea>
                        <p class="mt-1 text-xs text-slate-400">Disimpan pada riwayat pemesanan, bukan pada catatan pengunjung.</p>
                        @error('catatan_perubahan')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card title="Fasilitas" description="Pilih minimal satu layanan. Tarif dihitung per peserta.">
                @error('fasilitas')
                    <p class="mb-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ $message }}</p>
                @enderror

                <div class="space-y-3">
                    @foreach ($fasilitas as $item)
                        @php
                            $terpilih = in_array($item->getKey(), $dipilihLama, true);
                            $tarifTerpilih = $tarifLama[$item->getKey()] ?? null;
                        @endphp

                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 transition has-[:checked]:border-slate-400 has-[:checked]:bg-white">
                            <div class="flex items-start gap-3">
                                <input id="fasilitas-{{ $item->getKey() }}" type="checkbox"
                                    name="fasilitas[{{ $item->getKey() }}][fasilitas_id]"
                                    value="{{ $item->getKey() }}" data-fasilitas @checked($terpilih)
                                    class="mt-1 h-4 w-4 shrink-0 rounded border-slate-300 text-slate-900 focus:ring-slate-500">
                                <div class="min-w-0 flex-1">
                                    <label for="fasilitas-{{ $item->getKey() }}"
                                        class="cursor-pointer font-semibold text-slate-900">{{ $item->nama }}
                                        @unless ($item->aktif)
                                            <span class="ml-1 rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-600">Nonaktif</span>
                                        @endunless
                                    </label>
                                    @if ($item->deskripsi)
                                        <p class="mt-0.5 text-sm leading-relaxed text-slate-500">{{ $item->deskripsi }}</p>
                                    @endif

                                    @if ($item->tarifAktif->isNotEmpty())
                                        <div class="mt-3">
                                            @if ($item->tarifAktif->count() > 1)
                                                <label for="tarif-{{ $item->getKey() }}"
                                                    class="block text-xs font-medium text-slate-500">Pilihan tarif</label>
                                            @endif
                                            <select id="tarif-{{ $item->getKey() }}"
                                                name="fasilitas[{{ $item->getKey() }}][tarif_fasilitas_id]"
                                                data-tarif @disabled(!$terpilih)
                                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm outline-none disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400 focus:border-slate-500 focus:ring-2 focus:ring-slate-200">
                                                @foreach ($item->tarifAktif as $tarif)
                                                    <option value="{{ $tarif->getKey() }}"
                                                        data-harga="{{ (int) $tarif->harga }}"
                                                        @selected((int) $tarifTerpilih === (int) $tarif->getKey())>
                                                        {{ $tarif->nama }} — Rp
                                                        {{ number_format((int) $tarif->harga, 0, ',', '.') }}/{{ $tarif->satuan }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @else
                                        <p class="mt-2 text-xs font-medium text-emerald-700">Tanpa biaya</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @error('fasilitas.*.fasilitas_id')
                    <p class="mt-3 text-xs text-rose-600">{{ $message }}</p>
                @enderror
                @error('fasilitas.*.tarif_fasilitas_id')
                    <p class="mt-3 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </x-admin.card>

            <div class="flex flex-wrap items-center gap-2">
                <button type="submit"
                    class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.pemesanan.show', $pemesanan) }}"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </div>

        <aside class="space-y-4 xl:sticky xl:top-6">
            <x-admin.card title="Ringkasan Perubahan">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Total peserta</dt>
                        <dd class="font-semibold text-slate-900" id="ringkasan-peserta">{{ $anakAwal + $dewasaAwal }} orang</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Fasilitas dipilih</dt>
                        <dd class="font-semibold text-slate-900" id="ringkasan-fasilitas">0 layanan</dd>
                    </div>
                </dl>

                <dl class="mt-4 space-y-4 border-t border-slate-200 pt-4 text-sm">
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Biaya layanan</dt>
                            <dd class="font-semibold tabular-nums text-slate-900" id="ringkasan-biaya-layanan">Rp 0</dd>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-400" id="ringkasan-layanan-per-orang">Rp 0/orang &times; 0 orang</p>
                    </div>
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-slate-500">Biaya snack</dt>
                            <dd class="font-semibold tabular-nums text-slate-900" id="ringkasan-biaya-snack">Rp 0</dd>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-400" id="ringkasan-snack-rincian">Tidak memesan snack</p>
                    </div>
                </dl>

                <div class="mt-4 flex items-baseline justify-between gap-3 border-t border-slate-200 pt-4">
                    <span class="text-sm font-medium text-slate-600">Total</span>
                    <span class="text-xl font-semibold tabular-nums text-slate-900" id="ringkasan-total">Rp 0</span>
                </div>

                <p class="mt-3 text-xs leading-5 text-slate-500">
                    Total dihitung ulang dari tarif fasilitas terpilih. Harga snack mengikuti harga
                    saat pemesanan dibuat.
                </p>
            </x-admin.card>

            <x-admin.alert tone="info" title="Batasan perubahan">
                Pemesanan yang sudah lunas atau berstatus selesai, ditolak, atau dibatalkan tidak dapat diubah.
                Status pemesanan tidak berubah melalui halaman ini.
            </x-admin.alert>
        </aside>
    </form>

    <script>
        (() => {
            const form = document.getElementById('form-ubah-pemesanan');
            if (!form) return;

            const anak = document.getElementById('jumlah_anak');
            const dewasa = document.getElementById('jumlah_dewasa');
            const snack = document.getElementById('jumlah_snack');
            const totalEl = document.getElementById('ringkasan-total');
            const pesertaEl = document.getElementById('ringkasan-peserta');
            const fasilitasEl = document.getElementById('ringkasan-fasilitas');
            const biayaLayananEl = document.getElementById('ringkasan-biaya-layanan');
            const layananPerOrangEl = document.getElementById('ringkasan-layanan-per-orang');
            const biayaSnackEl = document.getElementById('ringkasan-biaya-snack');
            const snackRincianEl = document.getElementById('ringkasan-snack-rincian');
            const hargaSnack = {{ (int) $hargaSnack }};
            const snackGratis = {{ $snackGratis ? 'true' : 'false' }};
            let snackManual = {{ old('jumlah_snack') === null ? 'false' : 'true' }};

            const rupiah = (angka) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(angka)));

            const hitung = () => {
                const jumlahAnak = Math.max(0, parseInt(anak.value || '0', 10) || 0);
                const jumlahDewasa = Math.max(0, parseInt(dewasa.value || '0', 10) || 0);
                const jumlahPeserta = jumlahAnak + jumlahDewasa;
                const jumlahSnack = Math.max(0, parseInt(snack.value || '0', 10) || 0);

                let hargaPerOrang = 0;
                let dipilih = 0;

                form.querySelectorAll('[data-fasilitas]:checked').forEach((checkbox) => {
                    dipilih++;
                    const kartu = checkbox.closest('div');
                    const select = kartu ? kartu.querySelector('[data-tarif]') : null;
                    if (!select) return;

                    const opsi = select.options[select.selectedIndex];
                    hargaPerOrang += Number(opsi?.dataset.harga || 0);
                });

                const biayaLayanan = hargaPerOrang * jumlahPeserta;
                const biayaSnack = jumlahSnack * hargaSnack;

                pesertaEl.textContent = jumlahPeserta + ' orang';
                fasilitasEl.textContent = dipilih + ' layanan';
                biayaLayananEl.textContent = rupiah(biayaLayanan);
                layananPerOrangEl.textContent = rupiah(hargaPerOrang) + '/orang × ' + jumlahPeserta + ' orang';
                biayaSnackEl.textContent = jumlahSnack === 0
                    ? rupiah(0)
                    : (snackGratis ? 'Gratis' : rupiah(biayaSnack));
                snackRincianEl.textContent = jumlahSnack === 0
                    ? 'Tidak memesan snack'
                    : (snackGratis ? 'Snack gratis' : rupiah(hargaSnack) + '/porsi × ' + jumlahSnack + ' porsi');
                totalEl.textContent = rupiah(biayaLayanan + biayaSnack);
            };

            const sinkronSnack = () => {
                if (!snackManual) {
                    snack.value = Math.max(0, parseInt(anak.value || '0', 10) || 0);
                }
                hitung();
            };

            anak.addEventListener('input', sinkronSnack);
            dewasa.addEventListener('input', hitung);
            snack.addEventListener('input', () => {
                snackManual = true;
                hitung();
            });

            form.querySelectorAll('[data-fasilitas]').forEach((checkbox) => {
                const kartu = checkbox.closest('div');
                const select = kartu ? kartu.querySelector('[data-tarif]') : null;

                if (select) {
                    select.disabled = !checkbox.checked;
                }

                checkbox.addEventListener('change', () => {
                    if (select) {
                        select.disabled = !checkbox.checked;
                    }
                    hitung();
                });
            });

            form.querySelectorAll('[data-tarif]').forEach((select) => {
                select.addEventListener('change', hitung);
            });

            hitung();
        })();
    </script>
@endsection
