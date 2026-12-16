@extends('admin.layouts.app')

@section('title', 'Detail Pemesanan')
@section('subtitle', $pemesanan->kode_pemesanan)

@section('content')
    @php
        $banner = \App\Support\PemesananStatusBanner::untuk($pemesanan);
        $bisaSetujui = \Illuminate\Support\Facades\Gate::allows('setujui', $pemesanan);
        $bisaTolak = \Illuminate\Support\Facades\Gate::allows('tolak', $pemesanan);
        $bisaTawarkanAlternatif = \Illuminate\Support\Facades\Gate::allows('tawarkanAlternatif', $pemesanan);
        $bisaBayar = \Illuminate\Support\Facades\Gate::allows('catatPembayaran', $pemesanan);
        $bisaSelesai = \Illuminate\Support\Facades\Gate::allows('selesaikan', $pemesanan);

        $tanggalKunjungan = $pemesanan->tanggal_kunjungan?->translatedFormat('d F Y') ?? '—';
        $hariKunjungan = $pemesanan->tanggal_kunjungan?->translatedFormat('l');
        $pembayaranHint = $pemesanan->pembayaran
            ? 'Dibayar '.($pemesanan->pembayaran->dibayar_pada?->translatedFormat('d F Y H:i') ?? '—')
            : 'Belum ada pembayaran tercatat';

        $layananPerOrang = (int) $pemesanan->fasilitas->sum('harga_satuan');
        $subtotalLayanan = (int) $pemesanan->fasilitas->sum('subtotal');
        $snackGratis = (int) $pemesanan->harga_snack === 0;

        $telepon = preg_replace('/[^0-9]/', '', $pemesanan->pengguna?->nomor_telepon ?? '');

        if (str_starts_with($telepon, '0')) {
            $telepon = '62'.substr($telepon, 1);
        } elseif (str_starts_with($telepon, '8')) {
            $telepon = '62'.$telepon;
        }
    @endphp

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.pemesanan.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
            &larr; Kembali ke daftar
        </a>

        <div class="flex flex-wrap items-center gap-2">
            @if (\Illuminate\Support\Facades\Gate::allows('ubah', $pemesanan))
                <a href="{{ route('admin.pemesanan.edit', $pemesanan) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                    Edit Pemesanan
                </a>
            @endif

            @if ($banner['perlu_tindakan'])
                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    Perlu tindakan
                </span>
            @endif

            @include('admin.pemesanan._status', ['status' => $pemesanan->status])
            @include('admin.pemesanan._status_pembayaran', ['status' => $pemesanan->status_pembayaran])
        </div>
    </div>

    @if ($errors->any())
        <x-admin.alert tone="danger" title="Periksa kembali data yang dikirim." class="mb-4">
            <ul class="list-disc space-y-1 pl-4">
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </x-admin.alert>
    @endif

    <x-admin.alert :tone="$banner['tone']" :title="$banner['judul']">
        {{ $banner['deskripsi'] }}
    </x-admin.alert>

    <x-admin.card class="mt-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Kelompok</p>
                <h2 class="mt-1 text-xl font-semibold tracking-tight text-slate-900">{{ $pemesanan->nama_kelompok }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $pemesanan->jenis_kelompok }}</p>
            </div>

            <div class="text-left sm:text-right">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Diajukan</p>
                <p class="mt-1 text-sm text-slate-700">{{ $pemesanan->created_at?->translatedFormat('d F Y H:i') }}</p>
            </div>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-admin.stat
                label="Tanggal kunjungan"
                :value="$tanggalKunjungan"
                :hint="$hariKunjungan"
                tone="info"
            />
            <x-admin.stat
                label="Peserta"
                :value="$pemesanan->jumlah_peserta.' orang'"
                :hint="$pemesanan->jumlah_anak.' anak · '.$pemesanan->jumlah_dewasa.' dewasa'"
            />
            <x-admin.stat
                label="Total tagihan"
                :value="'Rp '.number_format($pemesanan->total_harga, 0, ',', '.')"
                hint="Snapshot harga saat pengajuan"
                tone="success"
            />
            <x-admin.stat
                label="Pembayaran"
                :value="$pemesanan->status_pembayaran?->label() ?? '—'"
                :hint="$pembayaranHint"
                :tone="$pemesanan->status_pembayaran?->tone() ?? 'neutral'"
            />
        </div>
    </x-admin.card>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <aside class="space-y-4 self-start lg:col-start-3 lg:row-start-1">
            <x-admin.card title="Tindakan" description="Aksi yang tersedia sesuai status pemesanan.">
                @if ($pemesanan->status === \App\Enums\StatusPemesanan::MenungguPersetujuan)
                    <div class="space-y-3">
                        @if ($bisaSetujui)
                            <form method="POST" action="{{ route('admin.pemesanan.setujui', $pemesanan) }}" class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4">
                                @csrf

                                <p class="text-sm font-semibold text-emerald-900">Setujui pemesanan</p>
                                <p class="mt-1 text-xs leading-5 text-emerald-800">
                                    Pemesanan akan disetujui dan pengunjung dapat melihat statusnya.
                                </p>

                                <label for="catatan_setujui" class="mt-3 mb-1 block text-sm font-medium text-slate-700">
                                    Catatan (opsional)
                                </label>
                                <textarea
                                    id="catatan_setujui"
                                    name="catatan"
                                    rows="2"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                                ></textarea>

                                <x-admin.button variant="success" class="mt-3 w-full">Setujui Pemesanan</x-admin.button>
                            </form>
                        @endif

                        @if ($bisaTawarkanAlternatif)
                            <details class="rounded-xl border border-slate-200 bg-white p-4">
                                <summary class="cursor-pointer text-sm font-semibold text-slate-800">
                                    Tawarkan tanggal alternatif
                                </summary>
                                <p class="mt-1 text-xs leading-5 text-slate-500">
                                    Pengunjung harus menerima salah satu tanggal sebelum pemesanan dapat disetujui.
                                </p>

                                <form method="POST" action="{{ route('admin.pemesanan.alternatif', $pemesanan) }}" class="mt-3">
                                    @csrf

                                    <div id="daftar-tanggal" class="space-y-2">
                                        <input
                                            type="date"
                                            name="tanggal[]"
                                            required
                                            min="{{ now()->toDateString() }}"
                                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                                        >
                                    </div>

                                    <button type="button" onclick="tambahTanggalAlternatif()" class="mt-2 text-xs font-medium text-slate-600 hover:text-slate-900">
                                        + Tambah tanggal
                                    </button>

                                    <label for="catatan_alternatif" class="mt-3 mb-1 block text-sm font-medium text-slate-700">
                                        Catatan (opsional)
                                    </label>
                                    <textarea
                                        id="catatan_alternatif"
                                        name="catatan"
                                        rows="2"
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                                    ></textarea>

                                    <x-admin.button variant="primary" class="mt-3 w-full">Tawarkan Alternatif</x-admin.button>
                                </form>
                            </details>
                        @endif

                        @if ($bisaTolak)
                            <details class="rounded-xl border border-rose-200 bg-rose-50/40 p-4">
                                <summary class="cursor-pointer text-sm font-semibold text-rose-800">
                                    Tolak pemesanan
                                </summary>

                                <form method="POST" action="{{ route('admin.pemesanan.tolak', $pemesanan) }}" class="mt-3">
                                    @csrf

                                    <label for="alasan_tolak" class="mb-1 block text-sm font-medium text-slate-700">
                                        Alasan penolakan
                                    </label>
                                    <textarea
                                        id="alasan_tolak"
                                        name="alasan"
                                        rows="3"
                                        required
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                                    ></textarea>

                                    <x-admin.button variant="danger" class="mt-3 w-full">Tolak Pemesanan</x-admin.button>
                                </form>
                            </details>
                        @endif

                        @if (! $bisaSetujui && ! $bisaTawarkanAlternatif && ! $bisaTolak)
                            <x-admin.alert tone="neutral">
                                Tidak ada tindakan yang tersedia untuk status ini.
                            </x-admin.alert>
                        @endif
                    </div>
                @elseif ($pemesanan->status === \App\Enums\StatusPemesanan::MenungguKonfirmasiAlternatif)
                    <x-admin.alert tone="accent" title="Menunggu pengunjung">
                        Pengunjung perlu memilih salah satu tanggal alternatif. Admin belum perlu tindakan.
                    </x-admin.alert>

                    <a href="#alternatif-jadwal" class="mt-3 inline-flex text-sm font-medium text-slate-600 hover:text-slate-900">
                        Lihat detail alternatif jadwal &rarr;
                    </a>
                @elseif ($pemesanan->status === \App\Enums\StatusPemesanan::Disetujui)
                    <div class="space-y-3">
                        @if ($bisaBayar)
                            <form method="POST" action="{{ route('admin.pemesanan.pembayaran', $pemesanan) }}" class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4">
                                @csrf

                                <p class="text-sm font-semibold text-emerald-900">Catat pembayaran</p>

                                <div class="mt-2 flex items-center justify-between rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-emerald-100">
                                    <span class="text-slate-600">Total tagihan</span>
                                    <span class="font-semibold tabular-nums text-slate-900">
                                        Rp {{ number_format($pemesanan->total_harga, 0, ',', '.') }}
                                    </span>
                                </div>

                                <p class="mt-2 text-xs leading-5 text-emerald-800">
                                    Pembayaran tunai penuh. Batas pencatatan: {{ $tanggalKunjungan }}.
                                </p>

                                <label for="catatan_pembayaran" class="mt-3 mb-1 block text-sm font-medium text-slate-700">
                                    Catatan (opsional)
                                </label>
                                <textarea
                                    id="catatan_pembayaran"
                                    name="catatan"
                                    rows="2"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                                ></textarea>

                                <x-admin.button variant="success" class="mt-3 w-full">Catat Pembayaran Lunas</x-admin.button>
                            </form>
                        @endif

                        @if ($bisaSelesai)
                            <form method="POST" action="{{ route('admin.pemesanan.selesai', $pemesanan) }}" class="rounded-xl border border-sky-200 bg-sky-50/50 p-4">
                                @csrf

                                <p class="text-sm font-semibold text-sky-900">Selesaikan kunjungan</p>
                                <p class="mt-1 text-xs leading-5 text-sky-800">
                                    Tandai selesai setelah kunjungan kelompok berlangsung.
                                </p>

                                <label for="catatan_selesai" class="mt-3 mb-1 block text-sm font-medium text-slate-700">
                                    Catatan (opsional)
                                </label>
                                <textarea
                                    id="catatan_selesai"
                                    name="catatan"
                                    rows="2"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                                ></textarea>

                                <x-admin.button variant="info" class="mt-3 w-full">Tandai Selesai</x-admin.button>
                            </form>
                        @endif

                        @if (! $bisaBayar && ! $bisaSelesai)
                            <x-admin.alert tone="info">
                                @if ($pemesanan->status_pembayaran === \App\Enums\StatusPembayaran::BelumDibayar)
                                    Pembayaran belum dapat dicatat. Periksa tanggal kunjungan dan total tagihan.
                                @else
                                    Pembayaran sudah lunas. Tombol selesai aktif pada atau setelah {{ $tanggalKunjungan }}.
                                @endif
                            </x-admin.alert>
                        @endif
                    </div>
                @else
                    <x-admin.alert tone="neutral">
                        Tidak ada tindakan lanjutan untuk pemesanan ini.
                    </x-admin.alert>
                @endif
            </x-admin.card>

            <x-admin.card title="Pemesan">
                <dl class="space-y-3">
                    <x-admin.detail-item label="Nama" value-class="font-medium text-slate-900">
                        {{ $pemesanan->pengguna?->nama ?? '—' }}
                    </x-admin.detail-item>

                    <x-admin.detail-item label="Email">
                        @if ($pemesanan->pengguna?->email)
                            <a href="mailto:{{ $pemesanan->pengguna->email }}" class="underline-offset-2 hover:underline">
                                {{ $pemesanan->pengguna->email }}
                            </a>
                        @else
                            —
                        @endif
                    </x-admin.detail-item>

                    <x-admin.detail-item label="Telepon">
                        @if ($telepon !== '')
                            <a href="https://wa.me/{{ $telepon }}" target="_blank" rel="noopener noreferrer" class="underline-offset-2 hover:underline">
                                {{ $pemesanan->pengguna?->nomor_telepon }}
                            </a>
                        @else
                            —
                        @endif
                    </x-admin.detail-item>
                </dl>
            </x-admin.card>

            <x-admin.card title="Pembayaran" description="Pembayaran dilakukan secara tunai di lokasi.">
                <dl class="space-y-3">
                    <x-admin.detail-item label="Total tagihan" value-class="font-semibold tabular-nums text-slate-900">
                        Rp {{ number_format($pemesanan->total_harga, 0, ',', '.') }}
                    </x-admin.detail-item>

                    @if ($pemesanan->pembayaran)
                        <x-admin.detail-item label="Kode pembayaran" value-class="font-mono text-slate-800">
                            {{ $pemesanan->pembayaran->kode_pembayaran }}
                        </x-admin.detail-item>

                        <x-admin.detail-item label="Jumlah dibayar" value-class="tabular-nums text-slate-800">
                            Rp {{ number_format($pemesanan->pembayaran->jumlah, 0, ',', '.') }}
                        </x-admin.detail-item>

                        <x-admin.detail-item label="Metode">
                            Tunai
                        </x-admin.detail-item>

                        <x-admin.detail-item label="Dibayar pada">
                            {{ $pemesanan->pembayaran->dibayar_pada?->translatedFormat('d F Y H:i') ?? '—' }}
                        </x-admin.detail-item>

                        @if ($pemesanan->pembayaran->dicatatOleh)
                            <x-admin.detail-item label="Dicatat oleh">
                                {{ $pemesanan->pembayaran->dicatatOleh->nama }}
                            </x-admin.detail-item>
                        @endif

                        @if ($pemesanan->pembayaran->catatan)
                            <x-admin.detail-item label="Catatan">
                                <span class="block rounded-lg bg-slate-50 px-3 py-2">
                                    {{ $pemesanan->pembayaran->catatan }}
                                </span>
                            </x-admin.detail-item>
                        @endif
                    @else
                        <x-admin.detail-item label="Status pembayaran">
                            Belum ada pembayaran tercatat.
                        </x-admin.detail-item>
                    @endif
                </dl>
            </x-admin.card>
        </aside>

        <div class="space-y-4 lg:col-span-2 lg:col-start-1 lg:row-start-1">
            <x-admin.card title="Informasi Kunjungan">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <x-admin.detail-item label="Jenis kelompok">
                        {{ $pemesanan->jenis_kelompok }}
                    </x-admin.detail-item>

                    <x-admin.detail-item label="Tanggal kunjungan">
                        {{ $pemesanan->tanggal_kunjungan?->translatedFormat('l, d F Y') ?? '—' }}
                    </x-admin.detail-item>

                    <x-admin.detail-item label="Petugas konfirmasi">
                        {{ $pemesanan->dikonfirmasiOleh?->nama ?? 'Belum dikonfirmasi' }}
                    </x-admin.detail-item>

                    <x-admin.detail-item label="Jumlah peserta">
                        <span class="font-medium text-slate-900">{{ $pemesanan->jumlah_peserta }} orang</span>
                        <span class="text-slate-500">({{ $pemesanan->jumlah_anak }} anak, {{ $pemesanan->jumlah_dewasa }} dewasa)</span>
                    </x-admin.detail-item>

                    <x-admin.detail-item label="Snack">
                        {{ $pemesanan->jumlah_snack }} porsi
                        @if ($pemesanan->jumlah_snack > 0)
                            <span class="text-slate-500">
                                @if ($snackGratis)
                                    &middot; Gratis
                                @else
                                    &middot; Rp {{ number_format($pemesanan->harga_snack, 0, ',', '.') }}/porsi
                                    &middot; Rp {{ number_format($pemesanan->subtotal_snack, 0, ',', '.') }}
                                @endif
                            </span>
                        @endif
                    </x-admin.detail-item>

                    <div class="sm:col-span-2">
                        <x-admin.detail-item label="Catatan">
                            {{ $pemesanan->catatan ?: '—' }}
                        </x-admin.detail-item>
                    </div>
                </dl>
            </x-admin.card>

            <x-admin.card title="Rincian Biaya" description="Harga menggunakan snapshot saat pemesanan dibuat.">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="py-2 pr-4 font-medium">Fasilitas</th>
                                <th class="py-2 pr-4 font-medium">Tarif</th>
                                <th class="py-2 pr-4 text-right font-medium">Harga Satuan</th>
                                <th class="py-2 text-right font-medium">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($pemesanan->fasilitas as $item)
                                <tr>
                                    <td class="py-2 pr-4 text-slate-700">{{ $item->nama_fasilitas }}</td>
                                    <td class="py-2 pr-4 text-slate-500">{{ $item->nama_tarif ?: 'Gratis' }}</td>
                                    <td class="py-2 pr-4 text-right tabular-nums text-slate-700">
                                        Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}
                                    </td>
                                    <td class="py-2 text-right font-medium tabular-nums text-slate-800">
                                        Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach

                            @if ($pemesanan->jumlah_snack > 0)
                                <tr>
                                    <td class="py-2 pr-4 text-slate-700">Snack</td>
                                    <td class="py-2 pr-4 text-slate-500">{{ $pemesanan->jumlah_snack }} porsi</td>
                                    <td class="py-2 pr-4 text-right tabular-nums text-slate-700">
                                        {{ $snackGratis ? 'Gratis' : 'Rp '.number_format($pemesanan->harga_snack, 0, ',', '.') }}
                                    </td>
                                    <td class="py-2 text-right font-medium tabular-nums text-slate-800">
                                        {{ $snackGratis ? 'Gratis' : 'Rp '.number_format($pemesanan->subtotal_snack, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-slate-200">
                                <td colspan="3" class="pt-3 text-right text-sm text-slate-500">
                                    Biaya layanan
                                    <span class="block text-xs text-slate-400">
                                        Rp {{ number_format($layananPerOrang, 0, ',', '.') }}/orang &times; {{ $pemesanan->jumlah_peserta }} peserta
                                    </span>
                                </td>
                                <td class="pt-3 text-right font-medium tabular-nums text-slate-800">
                                    Rp {{ number_format($subtotalLayanan, 0, ',', '.') }}
                                </td>
                            </tr>
                            @if ($pemesanan->jumlah_snack > 0)
                                <tr>
                                    <td colspan="3" class="pt-2 text-right text-sm text-slate-500">
                                        Biaya snack
                                        <span class="block text-xs text-slate-400">
                                            @if ($snackGratis)
                                                Gratis &times; {{ $pemesanan->jumlah_snack }} porsi
                                            @else
                                                Rp {{ number_format($pemesanan->harga_snack, 0, ',', '.') }}/porsi &times; {{ $pemesanan->jumlah_snack }} porsi
                                            @endif
                                        </span>
                                    </td>
                                    <td class="pt-2 text-right font-medium tabular-nums text-slate-800">
                                        {{ $snackGratis ? 'Gratis' : 'Rp '.number_format($pemesanan->subtotal_snack, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endif
                            <tr class="border-t border-slate-200">
                                <td colspan="3" class="py-3 text-right text-sm font-medium text-slate-600">Total</td>
                                <td class="py-3 text-right text-base font-semibold tabular-nums text-slate-900">
                                    Rp {{ number_format($pemesanan->total_harga, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <p class="mt-3 text-xs leading-5 text-slate-500">
                    Biaya layanan dihitung per orang untuk {{ $pemesanan->jumlah_peserta }} peserta,
                    ditambah biaya snack {{ $pemesanan->jumlah_snack }} porsi. Total dijumlahkan dari
                    keduanya.
                </p>
            </x-admin.card>

            <x-admin.card id="alternatif-jadwal" title="Alternatif Jadwal">
                @if ($pemesanan->status === \App\Enums\StatusPemesanan::MenungguKonfirmasiAlternatif)
                    <x-admin.alert tone="accent" title="Menunggu konfirmasi pengunjung">
                        Pengunjung perlu menerima salah satu tanggal di bawah ini sebelum pemesanan dapat disetujui.
                    </x-admin.alert>
                @endif

                @if ($pemesanan->alternatifJadwal->isEmpty())
                    <x-admin.empty-state
                        class="mt-3"
                        title="Belum ada alternatif jadwal"
                        description="Admin dapat menawarkan tanggal alternatif dari panel tindakan."
                    />
                @else
                    <ul class="mt-3 space-y-2">
                        @foreach ($pemesanan->alternatifJadwal as $alternatif)
                            <li class="flex flex-wrap items-start justify-between gap-3 rounded-xl border border-slate-200 p-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-slate-900">
                                        {{ $alternatif->tanggal?->translatedFormat('l, d F Y') }}
                                    </p>

                                    @if ($alternatif->catatan)
                                        <p class="mt-1 text-xs leading-5 text-slate-500">{{ $alternatif->catatan }}</p>
                                    @endif

                                    @if ($alternatif->dijawab_pada)
                                        <p class="mt-1 text-xs text-slate-500">
                                            Dijawab {{ $alternatif->dijawab_pada->translatedFormat('d F Y H:i') }}
                                        </p>
                                    @endif
                                </div>

                                @include('admin.pemesanan._status_alternatif', ['status' => $alternatif->status])
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-admin.card>

            <x-admin.card title="Riwayat" description="Perubahan status, tanggal, dan pembayaran.">
                @if ($pemesanan->riwayat->isEmpty())
                    <x-admin.empty-state
                        title="Belum ada riwayat"
                        description="Perubahan akan tercatat otomatis setelah ada tindakan."
                    />
                @else
                    <ol class="space-y-5">
                        @foreach ($pemesanan->riwayat as $riwayat)
                            @php
                                $dot = match ($riwayat->status_baru?->tone()) {
                                    'warning' => 'bg-amber-400',
                                    'accent' => 'bg-violet-400',
                                    'success' => 'bg-emerald-400',
                                    'danger' => 'bg-rose-400',
                                    'info' => 'bg-sky-400',
                                    default => 'bg-slate-300',
                                };
                            @endphp

                            <li class="flex gap-3">
                                <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $dot }}"></span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <p class="text-sm font-medium text-slate-900">
                                            @if ($riwayat->status_lama && $riwayat->status_lama !== $riwayat->status_baru)
                                                {{ $riwayat->status_lama->label() }}
                                                &rarr; {{ $riwayat->status_baru?->label() }}
                                            @else
                                                {{ $riwayat->status_baru?->label() }}
                                            @endif
                                        </p>

                                        <span class="text-xs text-slate-500">
                                            {{ $riwayat->created_at?->translatedFormat('d M Y H:i') }}
                                        </span>
                                    </div>

                                    @if ($riwayat->status_pembayaran_baru)
                                        <p class="mt-1 text-xs text-slate-500">
                                            Pembayaran:
                                            @if ($riwayat->status_pembayaran_lama && $riwayat->status_pembayaran_lama !== $riwayat->status_pembayaran_baru)
                                                {{ $riwayat->status_pembayaran_lama->label() }}
                                                &rarr; {{ $riwayat->status_pembayaran_baru->label() }}
                                            @else
                                                {{ $riwayat->status_pembayaran_baru->label() }}
                                            @endif
                                        </p>
                                    @endif

                                    @if ($riwayat->tanggal_lama || $riwayat->tanggal_baru)
                                        <p class="mt-1 text-xs text-slate-500">
                                            @if ($riwayat->tanggal_lama && $riwayat->tanggal_baru)
                                                Tanggal: {{ $riwayat->tanggal_lama->translatedFormat('d M Y') }}
                                                &rarr; {{ $riwayat->tanggal_baru->translatedFormat('d M Y') }}
                                            @elseif ($riwayat->tanggal_baru)
                                                Tanggal alternatif: {{ $riwayat->tanggal_baru->translatedFormat('d M Y') }}
                                            @else
                                                Tanggal diajukan: {{ $riwayat->tanggal_lama->translatedFormat('d M Y') }}
                                            @endif
                                        </p>
                                    @endif

                                    @if ($riwayat->catatan)
                                        <p class="mt-1 text-sm leading-6 text-slate-600">{{ $riwayat->catatan }}</p>
                                    @endif

                                    <p class="mt-1 text-xs text-slate-500">
                                        oleh {{ $riwayat->pengguna?->nama ?? 'Sistem' }}
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-admin.card>
        </div>
    </div>

    <script>
        function tambahTanggalAlternatif() {
            const wadah = document.getElementById('daftar-tanggal');

            if (! wadah) {
                return;
            }

            const input = document.createElement('input');
            input.type = 'date';
            input.name = 'tanggal[]';
            input.required = true;
            input.min = '{{ now()->toDateString() }}';
            input.className = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none';
            wadah.appendChild(input);
        }
    </script>
@endsection
