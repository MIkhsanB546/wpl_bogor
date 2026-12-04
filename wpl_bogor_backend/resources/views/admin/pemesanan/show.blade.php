@extends('admin.layouts.app')

@section('title', 'Detail Pemesanan')
@section('subtitle', $pemesanan->kode_pemesanan)

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <a href="{{ route('admin.pemesanan.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">
            &larr; Kembali ke daftar
        </a>
        @include('admin.pemesanan._status', ['status' => $pemesanan->status])
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-disc pl-4">
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-4">
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-base font-semibold">Informasi Kunjungan</h2>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Nama Kelompok</dt>
                        <dd class="mt-1 text-sm font-medium text-slate-800">{{ $pemesanan->nama_kelompok }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Jenis Kelompok</dt>
                        <dd class="mt-1 text-sm text-slate-700">{{ $pemesanan->jenis_kelompok }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Tanggal Kunjungan</dt>
                        <dd class="mt-1 text-sm text-slate-700">{{ $pemesanan->tanggal_kunjungan?->format('d M Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Jumlah Peserta</dt>
                        <dd class="mt-1 text-sm text-slate-700">
                            {{ $pemesanan->jumlah_peserta }} orang
                            ({{ $pemesanan->jumlah_anak }} anak, {{ $pemesanan->jumlah_dewasa }} dewasa)
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Snack</dt>
                        <dd class="mt-1 text-sm text-slate-700">{{ $pemesanan->jumlah_snack }} porsi</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Status Pembayaran</dt>
                        <dd class="mt-1 text-sm text-slate-700">{{ $pemesanan->status_pembayaran?->label() }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Catatan</dt>
                        <dd class="mt-1 text-sm text-slate-700">{{ $pemesanan->catatan ?: '—' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-base font-semibold">Fasilitas</h2>
                <div class="mt-4 overflow-x-auto">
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
                                    <td class="py-2 pr-4 text-right text-slate-700">
                                        Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}
                                    </td>
                                    <td class="py-2 text-right font-medium text-slate-800">
                                        Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="py-3 text-right text-sm font-medium text-slate-600">Total</td>
                                <td class="py-3 text-right text-base font-semibold text-slate-900">
                                    Rp {{ number_format($pemesanan->total_harga, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold">Alternatif Jadwal</h2>
                    @if ($pemesanan->status === \App\Enums\StatusPemesanan::MenungguKonfirmasiAlternatif)
                        <span class="text-xs font-medium text-amber-600">Menunggu konfirmasi pengunjung</span>
                    @endif
                </div>

                @if ($pemesanan->alternatifJadwal->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">Belum ada alternatif jadwal.</p>
                @else
                    <ul class="mt-4 divide-y divide-slate-100">
                        @foreach ($pemesanan->alternatifJadwal as $alternatif)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <div>
                                    <p class="text-sm font-medium text-slate-800">
                                        {{ $alternatif->tanggal?->format('d M Y') }}
                                    </p>
                                    @if ($alternatif->catatan)
                                        <p class="text-xs text-slate-500">{{ $alternatif->catatan }}</p>
                                    @endif
                                </div>
                                @include('admin.pemesanan._status_alternatif', ['status' => $alternatif->status])
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-base font-semibold">Riwayat</h2>
                <ol class="mt-4 space-y-4">
                    @forelse ($pemesanan->riwayat as $riwayat)
                        <li class="flex gap-3">
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-slate-400"></span>
                            <div>
                                <p class="text-sm font-medium text-slate-800">
                                    @if ($riwayat->status_lama && $riwayat->status_lama !== $riwayat->status_baru)
                                        {{ $riwayat->status_lama->label() }}
                                        &rarr; {{ $riwayat->status_baru?->label() }}
                                    @else
                                        {{ $riwayat->status_baru?->label() }}
                                    @endif
                                </p>
                                @if ($riwayat->status_pembayaran_baru)
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        Pembayaran:
                                        @if ($riwayat->status_pembayaran_lama && $riwayat->status_pembayaran_lama !== $riwayat->status_pembayaran_baru)
                                            {{ $riwayat->status_pembayaran_lama->label() }}
                                            &rarr; {{ $riwayat->status_pembayaran_baru->label() }}
                                        @else
                                            {{ $riwayat->status_pembayaran_baru->label() }}
                                        @endif
                                    </p>
                                @endif
                                <p class="text-xs text-slate-500">
                                    {{ $riwayat->created_at?->format('d M Y H:i') }}
                                    @if ($riwayat->pengguna)
                                        &middot; {{ $riwayat->pengguna->nama }}
                                    @endif
                                </p>
                                @if ($riwayat->catatan)
                                    <p class="mt-1 text-sm text-slate-600">{{ $riwayat->catatan }}</p>
                                @endif
                                @if ($riwayat->tanggal_lama || $riwayat->tanggal_baru)
                                    <p class="mt-1 text-xs text-slate-500">
                                        @if ($riwayat->tanggal_lama && $riwayat->tanggal_baru)
                                            Tanggal: {{ $riwayat->tanggal_lama->format('d M Y') }}
                                            &rarr; {{ $riwayat->tanggal_baru->format('d M Y') }}
                                        @elseif ($riwayat->tanggal_baru)
                                            Tanggal alternatif: {{ $riwayat->tanggal_baru->format('d M Y') }}
                                        @else
                                            Tanggal diajukan: {{ $riwayat->tanggal_lama->format('d M Y') }}
                                        @endif
                                    </p>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Belum ada riwayat.</li>
                    @endforelse
                </ol>
            </div>
        </div>

        <div class="space-y-4">
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-base font-semibold">Pemesan</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Nama</dt>
                        <dd class="mt-1 text-slate-800">{{ $pemesanan->pengguna?->nama }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Email</dt>
                        <dd class="mt-1 text-slate-700">{{ $pemesanan->pengguna?->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Telepon</dt>
                        <dd class="mt-1 text-slate-700">{{ $pemesanan->pengguna?->nomor_telepon ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">Diajukan</dt>
                        <dd class="mt-1 text-slate-700">{{ $pemesanan->created_at?->format('d M Y H:i') }}</dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold">Pembayaran</h2>
                    @include('admin.pemesanan._status_pembayaran', ['status' => $pemesanan->status_pembayaran])
                </div>

                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">Total tagihan</dt>
                        <dd class="font-semibold text-slate-900">
                            Rp {{ number_format($pemesanan->total_harga, 0, ',', '.') }}
                        </dd>
                    </div>

                    @if ($pemesanan->pembayaran)
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">Jumlah dibayar</dt>
                            <dd class="text-slate-800">
                                Rp {{ number_format($pemesanan->pembayaran->jumlah, 0, ',', '.') }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">Metode</dt>
                            <dd class="text-slate-800">Tunai</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">Dibayar pada</dt>
                            <dd class="text-slate-800">
                                {{ $pemesanan->pembayaran->dibayar_pada?->format('d M Y H:i') }}
                            </dd>
                        </div>
                        @if ($pemesanan->pembayaran->dicatatOleh)
                            <div class="flex items-center justify-between">
                                <dt class="text-slate-500">Dicatat oleh</dt>
                                <dd class="text-slate-800">{{ $pemesanan->pembayaran->dicatatOleh->nama }}</dd>
                            </div>
                        @endif
                        @if ($pemesanan->pembayaran->catatan)
                            <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                                {{ $pemesanan->pembayaran->catatan }}
                            </p>
                        @endif
                    @endif
                </dl>

                @can('catatPembayaran', $pemesanan)
                    <form method="POST" action="{{ route('admin.pemesanan.pembayaran', $pemesanan) }}" class="mt-4 border-t border-slate-100 pt-4">
                        @csrf
                        <label for="catatan_pembayaran" class="mb-1 block text-sm font-medium text-slate-700">
                            Catatan (opsional)
                        </label>
                        <textarea
                            id="catatan_pembayaran"
                            name="catatan"
                            rows="2"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                        ></textarea>
                        <button type="submit" class="mt-3 w-full rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                            Catat Pembayaran Lunas
                        </button>
                    </form>
                @endcan

                @if (
                    $pemesanan->status === \App\Enums\StatusPemesanan::Disetujui
                    && $pemesanan->status_pembayaran === \App\Enums\StatusPembayaran::BelumDibayar
                    && (int) $pemesanan->total_harga > 0
                    && now()->toDateString() > $pemesanan->tanggal_kunjungan?->toDateString()
                )
                    <p class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">
                        Batas pencatatan pembayaran sudah lewat. Hubungi admin lain atau periksa kebijakan pembayaran.
                    </p>
                @endif
            </div>

            @if ($pemesanan->status === \App\Enums\StatusPemesanan::Disetujui)
                <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                    <h2 class="text-base font-semibold">Selesaikan Kunjungan</h2>

                    @can('selesaikan', $pemesanan)
                        <p class="mt-1 text-xs leading-5 text-slate-500">
                            Tandai selesai setelah kunjungan kelompok berlangsung.
                        </p>
                        <form method="POST" action="{{ route('admin.pemesanan.selesai', $pemesanan) }}" class="mt-4">
                            @csrf
                            <label for="catatan_selesai" class="mb-1 block text-sm font-medium text-slate-700">
                                Catatan (opsional)
                            </label>
                            <textarea
                                id="catatan_selesai"
                                name="catatan"
                                rows="2"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                            ></textarea>
                            <button type="submit" class="mt-3 w-full rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">
                                Tandai Selesai
                            </button>
                        </form>
                    @else
                        <p class="mt-2 text-xs leading-5 text-slate-500">
                            Tombol aktif pada atau setelah tanggal kunjungan
                            ({{ $pemesanan->tanggal_kunjungan?->format('d M Y') }}).
                        </p>
                    @endcan
                </div>
            @endif

            @if ($pemesanan->status === \App\Enums\StatusPemesanan::MenungguPersetujuan)
                <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                    <h2 class="text-base font-semibold">Tawarkan Alternatif Jadwal</h2>
                    <p class="mt-1 text-xs leading-5 text-slate-500">
                        Pengunjung harus menerima salah satu tanggal sebelum pemesanan dapat disetujui.
                    </p>
                    <form method="POST" action="{{ route('admin.pemesanan.alternatif', $pemesanan) }}" class="mt-4">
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
                        <button type="submit" class="mt-3 w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                            Tawarkan Alternatif
                        </button>
                    </form>
                </div>
            @endif

            @if ($pemesanan->status === \App\Enums\StatusPemesanan::MenungguPersetujuan)
                <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                    <h2 class="text-base font-semibold">Setujui Pemesanan</h2>
                    <form method="POST" action="{{ route('admin.pemesanan.setujui', $pemesanan) }}" class="mt-4">
                        @csrf
                        <label for="catatan_setujui" class="mb-1 block text-sm font-medium text-slate-700">
                            Catatan (opsional)
                        </label>
                        <textarea
                            id="catatan_setujui"
                            name="catatan"
                            rows="2"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                        ></textarea>
                        <button type="submit" class="mt-3 w-full rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                            Setujui
                        </button>
                    </form>
                </div>

                <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                    <h2 class="text-base font-semibold">Tolak Pemesanan</h2>
                    <form method="POST" action="{{ route('admin.pemesanan.tolak', $pemesanan) }}" class="mt-4">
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
                        <button type="submit" class="mt-3 w-full rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">
                            Tolak
                        </button>
                    </form>
                </div>
            @endif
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
