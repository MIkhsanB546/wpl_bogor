@extends('publik.layouts.app')

@section('judul', $pemesanan->kode_pemesanan.' — Pemesanan Saya')

@section('konten')
    @php
        $alternatifDitawarkan = $pemesanan->alternatifJadwal->where('status', \App\Enums\StatusAlternatif::Ditawarkan);
        $bisaDibatalkan = (bool) $pemesanan->status?->bisaDibatalkan();
        $total = (int) $pemesanan->total_harga;
        $layananPerOrang = (int) $pemesanan->fasilitas->sum('harga_satuan');
        $subtotalLayanan = (int) $pemesanan->fasilitas->sum('subtotal');
        $snackGratis = (int) $pemesanan->harga_snack === 0;
        $kelasBanner = match (true) {
            in_array($pemesanan->status, [\App\Enums\StatusPemesanan::Ditolak, \App\Enums\StatusPemesanan::Dibatalkan], true) => 'border-rose-200 bg-rose-50 text-rose-900',
            $pemesanan->status === \App\Enums\StatusPemesanan::Selesai => 'border-sky-200 bg-sky-50 text-sky-900',
            $pemesanan->status === \App\Enums\StatusPemesanan::Disetujui && $pemesanan->status_pembayaran === \App\Enums\StatusPembayaran::Lunas => 'border-emerald-200 bg-emerald-50 text-emerald-900',
            $pemesanan->status === \App\Enums\StatusPemesanan::MenungguKonfirmasiAlternatif => 'border-violet-200 bg-violet-50 text-violet-900',
            $pemesanan->status === \App\Enums\StatusPemesanan::MenungguPersetujuan => 'border-amber-200 bg-amber-50 text-amber-900',
            default => 'border-lembaga-200 bg-white text-lembaga-900',
        };
    @endphp

    <section class="relative overflow-hidden bg-lembaga-950 text-white">
        <div class="pola-arsip absolute inset-0 opacity-70"></div>
        <div class="relative mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-12">
            <nav class="flex flex-wrap items-center gap-2 text-xs text-lembaga-300" aria-label="Remah roti">
                <a href="{{ route('beranda') }}" class="hover:text-white">Beranda</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('pemesanan-saya.index') }}" class="hover:text-white">Pemesanan Saya</a>
                <span aria-hidden="true">/</span>
                <span class="text-lembaga-100">{{ $pemesanan->kode_pemesanan }}</span>
            </nav>

            <div class="mt-5 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-publik.lencana :label="$pemesanan->status?->label()" :tone="$pemesanan->status?->tone()" />
                        <x-publik.lencana :label="$pemesanan->status_pembayaran?->label()" :tone="$pemesanan->status_pembayaran?->tone()" ukuran="kecil" />
                    </div>
                    <h1 class="mt-3 font-serif text-3xl font-semibold tracking-tight sm:text-4xl">{{ $pemesanan->nama_kelompok }}</h1>
                    <p class="mt-2 text-sm text-lembaga-200">
                        {{ $pemesanan->kode_pemesanan }} &middot; diajukan {{ $pemesanan->created_at?->translatedFormat('d F Y, H:i') }} WIB
                    </p>
                </div>

                <div class="rounded-2xl border border-white/15 bg-white/5 px-5 py-4 text-left backdrop-blur sm:text-right">
                    <p class="text-[11px] uppercase tracking-[0.16em] text-lembaga-300">Tanggal kunjungan</p>
                    <p class="mt-1 font-serif text-xl font-semibold text-emas-300">{{ $pemesanan->tanggal_kunjungan?->translatedFormat('d F Y') }}</p>
                    <p class="mt-0.5 text-xs text-lembaga-300">{{ $pemesanan->jumlah_peserta }} peserta</p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-10">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            {{-- Status --}}
            <div class="flex flex-col gap-3 rounded-2xl border p-5 sm:flex-row sm:items-start {{ $kelasBanner }}">
                <svg viewBox="0 0 24 24" class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path d="M12 8.25v.008M12 11.25v4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" stroke-linecap="round"/>
                </svg>
                <div class="text-sm leading-relaxed">
                    <p class="font-semibold">{{ $pemesanan->status?->label() }}</p>
                    <p class="mt-0.5">{{ $pemesanan->status?->deskripsi() }}</p>

                    @if ($pemesanan->status === \App\Enums\StatusPemesanan::Disetujui)
                        <p class="mt-1">
                            @if ($pemesanan->status_pembayaran === \App\Enums\StatusPembayaran::Lunas)
                                Pembayaran telah dicatat lunas. Tunjukkan bukti pemesanan kepada petugas saat berkunjung.
                            @elseif ($total > 0)
                                Silakan lakukan pembayaran sebesar <span class="font-semibold">Rp {{ number_format($total, 0, ',', '.') }}</span>
                                secara langsung kepada petugas sebelum tanggal kunjungan.
                            @else
                                Kunjungan ini tidak dikenakan biaya. Tunjukkan bukti pemesanan kepada petugas saat berkunjung.
                            @endif
                        </p>
                    @endif
                </div>
            </div>

            {{-- Alternatif jadwal --}}
            @if ($pemesanan->status === \App\Enums\StatusPemesanan::MenungguKonfirmasiAlternatif && $alternatifDitawarkan->isNotEmpty())
                <div class="mt-6 overflow-hidden rounded-2xl border border-violet-200 bg-white shadow-sm">
                    <div class="border-b border-violet-100 bg-violet-50 px-5 py-4">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-violet-700">Perlu konfirmasi Anda</p>
                        <h2 class="mt-1 font-serif text-xl font-semibold text-violet-950">Admin menawarkan jadwal alternatif</h2>
                        <p class="mt-1 text-sm leading-relaxed text-violet-800">
                            Jadwal yang Anda ajukan belum tersedia. Pilih salah satu tanggal alternatif
                            di bawah, atau tolak semua tawaran agar admin dapat meninjau ulang.
                        </p>
                    </div>

                    <ul class="divide-y divide-violet-100">
                        @foreach ($alternatifDitawarkan as $alternatif)
                            <li class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="font-serif text-lg font-semibold text-lembaga-950">{{ $alternatif->tanggal?->translatedFormat('l, d F Y') }}</p>
                                    @if ($alternatif->catatan)
                                        <p class="mt-1 text-sm text-slate-500">{{ $alternatif->catatan }}</p>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('pemesanan-saya.alternatif.terima', [$pemesanan, $alternatif]) }}" onsubmit="return confirm('Terima jadwal {{ $alternatif->tanggal?->translatedFormat('d F Y') }}?')">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-violet-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-violet-800">
                                        <x-publik.ikon nama="cek" kelas="h-4 w-4" />
                                        Terima jadwal ini
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>

                    <div class="border-t border-violet-100 bg-violet-50/50 px-5 py-4">
                        <form method="POST" action="{{ route('pemesanan-saya.alternatif.tolak', $pemesanan) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end" onsubmit="return confirm('Tolak semua jadwal alternatif?')">
                            @csrf
                            <div class="flex-1">
                                <label for="alasan-tolak" class="block text-sm font-medium text-violet-950">Alasan menolak <span class="font-normal text-violet-600">(opsional)</span></label>
                                <input id="alasan-tolak" name="alasan" type="text" maxlength="500" placeholder="Contoh: seluruh tanggal bentrok dengan agenda sekolah" class="mt-1.5 block w-full rounded-xl border border-violet-200 bg-white px-4 py-2.5 text-sm outline-none focus:border-violet-400 focus:ring-2 focus:ring-violet-100">
                            </div>
                            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl border border-violet-300 bg-white px-4 py-2.5 text-sm font-semibold text-violet-800 transition hover:bg-violet-100">
                                Tolak semua
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            <div class="mt-6 grid gap-6 lg:grid-cols-[1.4fr_0.6fr] lg:items-start">
                <div class="space-y-6">
                    {{-- Informasi kunjungan --}}
                    <div class="rounded-2xl border border-lembaga-100 bg-white p-5 shadow-sm sm:p-6">
                        <h2 class="font-serif text-xl font-semibold text-lembaga-950">Informasi Kunjungan</h2>

                        <dl class="mt-5 grid gap-x-8 gap-y-5 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Kode pemesanan</dt>
                                <dd class="mt-1 font-semibold text-lembaga-950">{{ $pemesanan->kode_pemesanan }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Jenis kelompok</dt>
                                <dd class="mt-1 font-semibold text-lembaga-950">{{ $pemesanan->jenis_kelompok }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Tanggal kunjungan</dt>
                                <dd class="mt-1 font-semibold text-lembaga-950">{{ $pemesanan->tanggal_kunjungan?->translatedFormat('l, d F Y') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Jumlah peserta</dt>
                                <dd class="mt-1 font-semibold text-lembaga-950">
                                    {{ $pemesanan->jumlah_peserta }} orang
                                    <span class="font-normal text-slate-500">({{ $pemesanan->jumlah_anak }} anak, {{ $pemesanan->jumlah_dewasa }} dewasa)</span>
                                </dd>
                            </div>
                        </dl>

                        @if ($pemesanan->catatan)
                            <div class="mt-5 rounded-xl bg-lembaga-50 px-4 py-3">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Catatan</p>
                                <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $pemesanan->catatan }}</p>
                            </div>
                        @endif
                    </div>

                    {{-- Rincian biaya --}}
                    <div class="rounded-2xl border border-lembaga-100 bg-white p-5 shadow-sm sm:p-6">
                        <h2 class="font-serif text-xl font-semibold text-lembaga-950">Rincian Layanan &amp; Biaya</h2>

                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full min-w-[32rem] text-sm">
                                <thead>
                                    <tr class="border-b border-lembaga-100 text-left text-xs uppercase tracking-wide text-slate-400">
                                        <th class="pb-2 font-medium">Layanan</th>
                                        <th class="pb-2 text-right font-medium">Tarif</th>
                                        <th class="pb-2 text-right font-medium">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-lembaga-50">
                                    @foreach ($pemesanan->fasilitas as $item)
                                        <tr>
                                            <td class="py-3">
                                                <p class="font-medium text-lembaga-950">{{ $item->nama_fasilitas }}</p>
                                                <p class="text-xs text-slate-400">{{ $item->nama_tarif ?: 'Tanpa tarif' }}</p>
                                            </td>
                                            <td class="py-3 text-right text-slate-600">
                                                Rp {{ number_format((int) $item->harga_satuan, 0, ',', '.') }}
                                                <span class="text-xs text-slate-400">/orang</span>
                                            </td>
                                            <td class="py-3 text-right font-medium text-lembaga-950">
                                                Rp {{ number_format((int) $item->subtotal, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endforeach

                                    @if ((int) $pemesanan->jumlah_snack > 0)
                                        <tr>
                                            <td class="py-3">
                                                <p class="font-medium text-lembaga-950">Snack</p>
                                                <p class="text-xs text-slate-400">{{ $pemesanan->jumlah_snack }} porsi</p>
                                            </td>
                                            <td class="py-3 text-right text-slate-600">
                                                @if ($snackGratis)
                                                    Gratis
                                                @else
                                                    Rp {{ number_format((int) $pemesanan->harga_snack, 0, ',', '.') }}
                                                    <span class="text-xs text-slate-400">/porsi</span>
                                                @endif
                                            </td>
                                            <td class="py-3 text-right font-medium text-lembaga-950">
                                                {{ $snackGratis ? 'Gratis' : 'Rp '.number_format((int) $pemesanan->subtotal_snack, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                                <tfoot>
                                    <tr class="border-t border-lembaga-100">
                                        <td colspan="2" class="pt-4 text-right text-sm text-slate-500">
                                            Biaya layanan
                                            <span class="block text-xs text-slate-400">
                                                Rp {{ number_format($layananPerOrang, 0, ',', '.') }}/orang &times; {{ $pemesanan->jumlah_peserta }} orang
                                            </span>
                                        </td>
                                        <td class="pt-4 text-right font-medium tabular-nums text-lembaga-950">
                                            Rp {{ number_format($subtotalLayanan, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                    @if ((int) $pemesanan->jumlah_snack > 0)
                                        <tr>
                                            <td colspan="2" class="pt-2 text-right text-sm text-slate-500">
                                                Biaya snack
                                                <span class="block text-xs text-slate-400">
                                                    @if ($snackGratis)
                                                        Gratis &times; {{ $pemesanan->jumlah_snack }} porsi
                                                    @else
                                                        Rp {{ number_format((int) $pemesanan->harga_snack, 0, ',', '.') }}/porsi &times; {{ $pemesanan->jumlah_snack }} porsi
                                                    @endif
                                                </span>
                                            </td>
                                            <td class="pt-2 text-right font-medium tabular-nums text-lembaga-950">
                                                {{ $snackGratis ? 'Gratis' : 'Rp '.number_format((int) $pemesanan->subtotal_snack, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endif
                                    <tr class="border-t border-lembaga-200">
                                        <td colspan="2" class="pt-3 text-right font-semibold text-lembaga-950">Total biaya</td>
                                        <td class="pt-3 text-right font-serif text-xl font-semibold text-lembaga-950">
                                            Rp {{ number_format($total, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    {{-- Riwayat --}}
                    <div class="rounded-2xl border border-lembaga-100 bg-white p-5 shadow-sm sm:p-6">
                        <h2 class="font-serif text-xl font-semibold text-lembaga-950">Riwayat Pemesanan</h2>

                        <ol class="mt-5 space-y-0">
                            @foreach ($pemesanan->riwayat as $riwayat)
                                <li class="relative flex gap-4 pb-6 last:pb-0">
                                    <div class="flex flex-col items-center">
                                        <span @class([
                                            'mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full ring-4',
                                            'bg-amber-400 ring-amber-100' => $riwayat->status_baru?->tone() === 'warning',
                                            'bg-emerald-500 ring-emerald-100' => $riwayat->status_baru?->tone() === 'success',
                                            'bg-rose-500 ring-rose-100' => $riwayat->status_baru?->tone() === 'danger',
                                            'bg-sky-500 ring-sky-100' => $riwayat->status_baru?->tone() === 'info',
                                            'bg-violet-500 ring-violet-100' => $riwayat->status_baru?->tone() === 'accent',
                                            'bg-slate-400 ring-slate-100' => in_array($riwayat->status_baru?->tone(), [null, 'neutral'], true),
                                        ])></span>
                                        @unless ($loop->last)
                                            <span class="mt-1 w-px flex-1 bg-lembaga-100"></span>
                                        @endunless
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                                            <p class="font-medium text-lembaga-950">{{ $riwayat->status_baru?->label() }}</p>
                                            <time class="text-xs text-slate-400">{{ $riwayat->created_at?->translatedFormat('d M Y, H:i') }}</time>
                                        </div>
                                        @if ($riwayat->catatan)
                                            <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $riwayat->catatan }}</p>
                                        @endif
                                        @if ($riwayat->tanggal_baru && $riwayat->tanggal_baru->toDateString() !== $pemesanan->tanggal_kunjungan?->toDateString())
                                            <p class="mt-1 text-xs text-slate-400">Tanggal tercatat: {{ $riwayat->tanggal_baru->translatedFormat('d F Y') }}</p>
                                        @endif
                                        <p class="mt-1 text-xs text-slate-400">Oleh {{ $riwayat->pengguna?->nama ?? 'Sistem' }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>

                <aside class="space-y-6 lg:sticky lg:top-28">
                    {{-- Pembayaran --}}
                    <div class="rounded-2xl border border-lembaga-100 bg-white p-5 shadow-sm sm:p-6">
                        <h2 class="font-serif text-lg font-semibold text-lembaga-950">Pembayaran</h2>
                        <div class="mt-3 flex items-center justify-between gap-3">
                            <span class="text-sm text-slate-500">Status</span>
                            <x-publik.lencana :label="$pemesanan->status_pembayaran?->label()" :tone="$pemesanan->status_pembayaran?->tone()" ukuran="kecil" />
                        </div>
                        <div class="mt-3 flex items-baseline justify-between gap-3 border-t border-lembaga-100 pt-3">
                            <span class="text-sm text-slate-500">Jumlah</span>
                            <span class="font-serif text-xl font-semibold text-lembaga-950">Rp {{ number_format($total, 0, ',', '.') }}</span>
                        </div>

                        @if ($pemesanan->pembayaran)
                            <dl class="mt-4 space-y-2 rounded-xl bg-emerald-50 p-4 text-sm">
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-emerald-800">Kode pembayaran</dt>
                                    <dd class="font-mono font-medium text-emerald-900">{{ $pemesanan->pembayaran->kode_pembayaran }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-emerald-800">Metode</dt>
                                    <dd class="font-medium text-emerald-900">{{ ucfirst($pemesanan->pembayaran->metode) }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-emerald-800">Dibayar</dt>
                                    <dd class="font-medium text-emerald-900">{{ $pemesanan->pembayaran->dibayar_pada?->translatedFormat('d F Y') }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-emerald-800">Dicatat oleh</dt>
                                    <dd class="font-medium text-emerald-900">{{ $pemesanan->pembayaran->dicatatOleh?->nama ?? 'Petugas' }}</dd>
                                </div>
                            </dl>
                        @elseif ($total === 0)
                            <p class="mt-3 rounded-xl bg-lembaga-50 px-4 py-3 text-xs leading-relaxed text-slate-500">
                                Kunjungan ini tidak dikenakan biaya.
                            </p>
                        @else
                            <p class="mt-3 rounded-xl bg-lembaga-50 px-4 py-3 text-xs leading-relaxed text-slate-500">
                                Pembayaran dilakukan secara langsung kepada petugas setelah jadwal
                                disetujui dan paling lambat pada tanggal kunjungan. Tidak ada pembayaran
                                daring pada situs ini.
                            </p>
                        @endif
                    </div>

                    {{-- Pembatalan --}}
                    @if ($bisaDibatalkan)
                        <div class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm sm:p-6">
                            <h2 class="font-serif text-lg font-semibold text-lembaga-950">Batalkan pengajuan</h2>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                Pengajuan dapat dibatalkan selama belum disetujui admin. Tindakan ini tidak
                                dapat dibatalkan.
                            </p>
                            <form method="POST" action="{{ route('pemesanan-saya.batalkan', $pemesanan) }}" class="mt-4" onsubmit="return confirm('Batalkan pemesanan {{ $pemesanan->kode_pemesanan }}?')">
                                @csrf
                                <label for="alasan-batal" class="block text-sm font-medium text-lembaga-900">Alasan <span class="font-normal text-slate-400">(opsional)</span></label>
                                <textarea id="alasan-batal" name="alasan" rows="2" maxlength="500" placeholder="Contoh: jadwal kegiatan berubah" class="mt-1.5 block w-full rounded-xl border border-lembaga-200 px-3 py-2.5 text-sm outline-none focus:border-rose-400 focus:ring-2 focus:ring-rose-100"></textarea>
                                <button type="submit" class="mt-3 inline-flex w-full items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                                    Batalkan pemesanan
                                </button>
                            </form>
                        </div>
                    @endif

                    {{-- Bantuan --}}
                    <div class="rounded-2xl border border-lembaga-100 bg-lembaga-50/60 p-5 text-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Butuh bantuan?</p>
                        <p class="mt-2 leading-relaxed text-slate-600">
                            Hubungi layanan kami dengan menyebutkan kode pemesanan
                            <span class="font-semibold text-lembaga-950">{{ $pemesanan->kode_pemesanan }}</span>.
                        </p>
                        <div class="mt-3 space-y-2">
                            @if ($kontak['whatsapp_url'])
                                <a href="{{ $kontak['whatsapp_url'] }}" target="_blank" rel="noopener" class="flex items-center gap-2 font-medium text-lembaga-800 hover:text-lembaga-600">
                                    <x-publik.ikon nama="telepon" kelas="h-4 w-4" />
                                    {{ $kontak['whatsapp_tampil'] }}
                                </a>
                            @endif
                            @if ($kontak['email'])
                                <a href="mailto:{{ $kontak['email'] }}" class="flex items-center gap-2 break-all font-medium text-lembaga-800 hover:text-lembaga-600">
                                    <x-publik.ikon nama="email" kelas="h-4 w-4 shrink-0" />
                                    {{ $kontak['email'] }}
                                </a>
                            @endif
                        </div>
                    </div>
                </aside>
            </div>

            <div class="mt-8">
                <a href="{{ route('pemesanan-saya.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-lembaga-700 hover:text-lembaga-900">
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    Kembali ke daftar pemesanan
                </a>
            </div>
        </div>
    </section>
@endsection
