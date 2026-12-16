@extends('publik.layouts.app')

@section('judul', 'Ajukan Kunjungan WPL — Perpustakaan dan Galeri Kota Bogor')

@section('konten')
    @php
        $lama = collect(old('fasilitas', []))->filter(fn($item) => is_array($item));
        $dipilihLama = $lama->pluck('fasilitas_id')->map(fn($id) => (int) $id)->all();
        $tarifLama = $lama
            ->mapWithKeys(fn($item) => [(int) ($item['fasilitas_id'] ?? 0) => (int) ($item['tarif_fasilitas_id'] ?? 0)])
            ->all();
        $anakAwal = (int) old('jumlah_anak', 0);
        $dewasaAwal = (int) old('jumlah_dewasa', 1);
        $snackAwal = old('jumlah_snack');
        $snackAwal = $snackAwal === null ? $anakAwal : (int) $snackAwal;
        $snackGratis = (int) $hargaSnack === 0;
    @endphp

    <section class="relative overflow-hidden bg-lembaga-950 text-white">
        <div class="pola-arsip absolute inset-0 opacity-70"></div>
        <div class="relative mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-12">
            <nav class="flex items-center gap-2 text-xs text-lembaga-300" aria-label="Remah roti">
                <a href="{{ route('beranda') }}" class="hover:text-white">Beranda</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('pemesanan-saya.index') }}" class="hover:text-white">Pemesanan Saya</a>
                <span aria-hidden="true">/</span>
                <span class="text-lembaga-100">Ajukan Kunjungan</span>
            </nav>

            <div class="mt-5">
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-300">Wisata Perpustakaan &amp;
                    Literasi</p>
                <h1 class="mt-2 font-serif text-3xl font-semibold tracking-tight sm:text-4xl">Ajukan Kunjungan</h1>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-lembaga-200">
                    Lengkapi data kelompok dan pilih layanan yang diinginkan. Pengajuan akan ditinjau
                    admin; pembayaran dilakukan langsung setelah jadwal disetujui.
                </p>
            </div>
        </div>
    </section>

    <section class="py-10">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div
                class="mb-6 flex items-start gap-3 rounded-2xl border border-lembaga-200 bg-white p-4 text-sm leading-relaxed text-slate-600 shadow-sm">
                <x-publik.ikon nama="info" kelas="mt-0.5 h-5 w-5 shrink-0 text-lembaga-700" />
                <p>
                    Jika jadwal yang diajukan belum tersedia, admin dapat menawarkan tanggal
                    alternatif. Anda dapat menerima atau menolak tawaran tersebut melalui halaman
                    detail pemesanan.
                </p>
            </div>

            <form method="POST" action="{{ route('pemesanan-saya.store') }}" id="form-pemesanan"
                class="grid gap-6 lg:grid-cols-[1.35fr_0.65fr] lg:items-start">
                @csrf

                <div class="space-y-6">
                    {{-- Data kelompok --}}
                    <fieldset class="rounded-2xl border border-lembaga-100 bg-white p-5 shadow-sm sm:p-6">
                        <legend class="px-1 font-serif text-xl font-semibold text-lembaga-950">Data Kelompok</legend>

                        <div class="mt-5 space-y-5">
                            <div>
                                <label for="nama_kelompok" class="block text-sm font-medium text-lembaga-900">Nama kelompok
                                    <span class="text-rose-600">*</span></label>
                                <input id="nama_kelompok" name="nama_kelompok" type="text"
                                    value="{{ old('nama_kelompok') }}" required maxlength="150"
                                    placeholder="Contoh: SD Negeri 1 Bogor" @class([
                                        'mt-1.5 block w-full rounded-xl border bg-white px-4 py-3 text-sm text-lembaga-950 shadow-sm outline-none transition placeholder:text-slate-400 focus:ring-2',
                                        'border-rose-300 focus:border-rose-400 focus:ring-rose-100' => $errors->has(
                                            'nama_kelompok'),
                                        'border-lembaga-200 focus:border-lembaga-500 focus:ring-lembaga-100' => !$errors->has(
                                            'nama_kelompok'),
                                    ])>
                                @error('nama_kelompok')
                                    <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="jenis_kelompok" class="block text-sm font-medium text-lembaga-900">Jenis
                                        kelompok <span class="text-rose-600">*</span></label>
                                    <select id="jenis_kelompok" name="jenis_kelompok" required
                                        class="mt-1.5 block w-full rounded-xl border border-lembaga-200 bg-white px-4 py-3 text-sm text-lembaga-950 shadow-sm outline-none transition focus:border-lembaga-500 focus:ring-2 focus:ring-lembaga-100">
                                        @foreach (['Sekolah', 'Universitas', 'Instansi', 'Komunitas', 'Keluarga', 'Lainnya'] as $jenis)
                                            <option value="{{ $jenis }}" @selected(old('jenis_kelompok', 'Sekolah') === $jenis)>
                                                {{ $jenis }}</option>
                                        @endforeach
                                    </select>
                                    @error('jenis_kelompok')
                                        <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="tanggal_kunjungan"
                                        class="block text-sm font-medium text-lembaga-900">Tanggal kunjungan <span
                                            class="text-rose-600">*</span></label>
                                    <input id="tanggal_kunjungan" name="tanggal_kunjungan" type="date"
                                        value="{{ old('tanggal_kunjungan') }}" min="{{ now()->toDateString() }}" required
                                        @class([
                                            'mt-1.5 block w-full rounded-xl border bg-white px-4 py-3 text-sm text-lembaga-950 shadow-sm outline-none transition focus:ring-2',
                                            'border-rose-300 focus:border-rose-400 focus:ring-rose-100' => $errors->has(
                                                'tanggal_kunjungan'),
                                            'border-lembaga-200 focus:border-lembaga-500 focus:ring-lembaga-100' => !$errors->has(
                                                'tanggal_kunjungan'),
                                        ])>
                                    @error('tanggal_kunjungan')
                                        <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="grid gap-5 sm:grid-cols-3">
                                <div>
                                    <label for="jumlah_anak" class="block text-sm font-medium text-lembaga-900">Jumlah anak
                                        <span class="text-rose-600">*</span></label>
                                    <input id="jumlah_anak" name="jumlah_anak" type="number" min="0" max="1000"
                                        value="{{ old('jumlah_anak', 0) }}" required inputmode="numeric"
                                        class="mt-1.5 block w-full rounded-xl border border-lembaga-200 bg-white px-4 py-3 text-sm text-lembaga-950 shadow-sm outline-none transition focus:border-lembaga-500 focus:ring-2 focus:ring-lembaga-100">
                                    @error('jumlah_anak')
                                        <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="jumlah_dewasa" class="block text-sm font-medium text-lembaga-900">Jumlah
                                        dewasa <span class="text-rose-600">*</span></label>
                                    <input id="jumlah_dewasa" name="jumlah_dewasa" type="number" min="0"
                                        max="1000" value="{{ old('jumlah_dewasa', 1) }}" required inputmode="numeric"
                                        class="mt-1.5 block w-full rounded-xl border border-lembaga-200 bg-white px-4 py-3 text-sm text-lembaga-950 shadow-sm outline-none transition focus:border-lembaga-500 focus:ring-2 focus:ring-lembaga-100">
                                    @error('jumlah_dewasa')
                                        <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="jumlah_snack" class="block text-sm font-medium text-lembaga-900">Jumlah
                                        snack</label>
                                    <input id="jumlah_snack" name="jumlah_snack" type="number" min="0"
                                        max="1000" value="{{ $snackAwal }}" inputmode="numeric"
                                        class="mt-1.5 block w-full rounded-xl border border-lembaga-200 bg-white px-4 py-3 text-sm text-lembaga-950 shadow-sm outline-none transition focus:border-lembaga-500 focus:ring-2 focus:ring-lembaga-100">
                                    <p class="mt-1 text-xs text-slate-400">
                                        @if ($snackGratis)
                                            Snack gratis, terisi otomatis sesuai jumlah anak.
                                        @else
                                            (Rp {{ number_format($hargaSnack, 0, ',', '.') }}/orang)
                                            Terisi otomatis sesuai jumlah anak.
                                        @endif
                                    </p>
                                    @error('jumlah_snack')
                                        <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            @error('jumlah_peserta')
                                <p class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </fieldset>

                    {{-- Fasilitas --}}
                    <fieldset class="rounded-2xl border border-lembaga-100 bg-white p-5 shadow-sm sm:p-6">
                        <legend class="px-1 font-serif text-xl font-semibold text-lembaga-950">Pilih Fasilitas</legend>
                        <p class="mt-1 text-sm text-slate-500">Pilih minimal satu layanan. Tarif dihitung per peserta.</p>

                        @error('fasilitas')
                            <p class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</p>
                        @enderror

                        <div class="mt-5 space-y-3">
                            @foreach ($fasilitas as $item)
                                @php
                                    $terpilih = in_array($item->getKey(), $dipilihLama, true);
                                    $tarifTerpilih = $tarifLama[$item->getKey()] ?? null;
                                @endphp

                                <div
                                    class="rounded-xl border border-lembaga-200 bg-[#fbf8f1] p-4 transition has-[:checked]:border-lembaga-500 has-[:checked]:bg-lembaga-50/60">
                                    <div class="flex items-start gap-3">
                                        <input id="fasilitas-{{ $item->getKey() }}" type="checkbox"
                                            name="fasilitas[{{ $item->getKey() }}][fasilitas_id]"
                                            value="{{ $item->getKey() }}" data-fasilitas @checked($terpilih)
                                            class="mt-1 h-4 w-4 shrink-0 rounded border-lembaga-300 text-lembaga-900 focus:ring-lembaga-500">
                                        <div class="min-w-0 flex-1">
                                            <label for="fasilitas-{{ $item->getKey() }}"
                                                class="cursor-pointer font-semibold text-lembaga-950">{{ $item->nama }}</label>
                                            @if ($item->deskripsi)
                                                <p class="mt-0.5 text-sm leading-relaxed text-slate-500">
                                                    {{ $item->deskripsi }}</p>
                                            @endif

                                            @if ($item->tarifAktif->isNotEmpty())
                                                <div class="mt-3">
                                                    @if ($item->tarifAktif->count() > 1)
                                                        <label for="tarif-{{ $item->getKey() }}"
                                                            class="block text-xs font-medium text-slate-500">Pilihan
                                                            tarif</label>
                                                    @endif
                                                    <select id="tarif-{{ $item->getKey() }}"
                                                        name="fasilitas[{{ $item->getKey() }}][tarif_fasilitas_id]"
                                                        data-tarif @disabled(!$terpilih)
                                                        class="mt-1 block w-full rounded-lg border border-lembaga-200 bg-white px-3 py-2.5 text-sm text-lembaga-950 shadow-sm outline-none disabled:cursor-not-allowed disabled:bg-lembaga-100 disabled:text-slate-400 focus:border-lembaga-500 focus:ring-2 focus:ring-lembaga-100">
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
                            <p class="mt-3 text-sm text-rose-700">{{ $message }}</p>
                        @enderror
                        @error('fasilitas.*.tarif_fasilitas_id')
                            <p class="mt-3 text-sm text-rose-700">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    {{-- Catatan --}}
                    <fieldset class="rounded-2xl border border-lembaga-100 bg-white p-5 shadow-sm sm:p-6">
                        <legend class="px-1 font-serif text-xl font-semibold text-lembaga-950">Catatan Tambahan</legend>
                        <label for="catatan" class="mt-4 block text-sm font-medium text-lembaga-900">Kebutuhan khusus
                            atau informasi lain <span class="font-normal text-slate-400">(opsional)</span></label>
                        <textarea id="catatan" name="catatan" rows="4" maxlength="2000"
                            placeholder="Contoh: jumlah pendamping, kebutuhan aksesibilitas, atau permintaan khusus."
                            class="mt-1.5 block w-full rounded-xl border border-lembaga-200 bg-white px-4 py-3 text-sm text-lembaga-950 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-lembaga-500 focus:ring-2 focus:ring-lembaga-100">{{ old('catatan') }}</textarea>
                        @error('catatan')
                            <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p>
                        @enderror
                    </fieldset>
                </div>

                {{-- Ringkasan --}}
                <aside class="lg:sticky lg:top-28">
                    <div class="rounded-2xl border border-lembaga-100 bg-white p-5 shadow-sm sm:p-6">
                        <h2 class="font-serif text-lg font-semibold text-lembaga-950">Ringkasan Pengajuan</h2>

                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Total peserta</dt>
                                <dd class="font-semibold text-lembaga-950" id="ringkasan-peserta">
                                    {{ $anakAwal + $dewasaAwal }} orang</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Fasilitas dipilih</dt>
                                <dd class="font-semibold text-lembaga-950" id="ringkasan-fasilitas">0 layanan</dd>
                            </div>
                        </dl>

                        <dl class="mt-4 space-y-4 border-t border-lembaga-100 pt-4 text-sm">
                            <div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Biaya layanan</dt>
                                    <dd class="font-semibold tabular-nums text-lembaga-950" id="ringkasan-biaya-layanan">
                                        Rp 0</dd>
                                </div>
                                <p class="mt-0.5 text-xs text-slate-400" id="ringkasan-layanan-per-orang">Rp 0/orang
                                    &times; 0 orang</p>
                            </div>
                            <div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Biaya snack</dt>
                                    <dd class="font-semibold tabular-nums text-lembaga-950" id="ringkasan-biaya-snack">
                                        @if ($snackAwal === 0)
                                            Rp 0
                                        @elseif ($snackGratis)
                                            Gratis
                                        @else
                                            Rp {{ number_format((int) $hargaSnack * $snackAwal, 0, ',', '.') }}
                                        @endif
                                    </dd>
                                </div>
                                <p class="mt-0.5 text-xs text-slate-400" id="ringkasan-snack-rincian">
                                    @if ($snackAwal === 0)
                                        Tidak memesan snack
                                    @elseif ($snackGratis)
                                        Snack gratis
                                    @else
                                        Rp {{ number_format((int) $hargaSnack, 0, ',', '.') }}/porsi &times;
                                        {{ $snackAwal }} porsi
                                    @endif
                                </p>
                            </div>
                        </dl>

                        <div class="mt-4 flex items-baseline justify-between gap-3 border-t border-lembaga-100 pt-4">
                            <span class="text-sm font-medium text-slate-600">Total perkiraan</span>
                            <span class="font-serif text-2xl font-semibold text-lembaga-950" id="ringkasan-total">Rp
                                0</span>
                        </div>
                        <p class="mt-1 text-xs leading-relaxed text-slate-400">
                            Total adalah biaya layanan per orang ditambah biaya snack. Perkiraan dapat
                            berubah bila admin menyesuaikan layanan; total final tampil pada halaman
                            detail setelah pengajuan.
                        </p>

                        <button type="submit"
                            class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-lembaga-900 px-5 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-lembaga-800">
                            Kirim Pengajuan
                            <x-publik.ikon nama="panah" kelas="h-4 w-4" />
                        </button>

                        <a href="{{ route('pemesanan-saya.index') }}"
                            class="mt-3 block text-center text-sm font-medium text-slate-500 hover:text-lembaga-800">
                            Batal dan kembali
                        </a>
                    </div>

                    <div class="mt-4 rounded-2xl border border-lembaga-100 bg-lembaga-50/60 p-5 text-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Kontak pemesan</p>
                        <p class="mt-2 font-semibold text-lembaga-950">{{ auth()->user()->nama }}</p>
                        <p class="mt-0.5 break-all text-slate-500">{{ auth()->user()->email }}</p>
                        @if (auth()->user()->nomor_telepon)
                            <p class="mt-0.5 text-slate-500">{{ auth()->user()->nomor_telepon }}</p>
                        @endif
                        <p class="mt-3 text-xs leading-relaxed text-slate-400">
                            Admin akan menghubungi kontak ini untuk konfirmasi jadwal dan pembayaran.
                        </p>
                    </div>
                </aside>
            </form>
        </div>
    </section>
@endsection

@push('skrip')
    <script>
        (() => {
            const form = document.getElementById('form-pemesanan');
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
                biayaSnackEl.textContent = jumlahSnack === 0 ?
                    rupiah(0) :
                    (snackGratis ? 'Gratis' : rupiah(biayaSnack));
                snackRincianEl.textContent = jumlahSnack === 0 ?
                    'Tidak memesan snack' :
                    (snackGratis ? 'Snack gratis' : rupiah(hargaSnack) + '/porsi × ' + jumlahSnack + ' porsi');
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
@endpush
