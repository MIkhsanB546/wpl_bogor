@extends('admin.layouts.app')

@section('title', 'Pemesanan')
@section('subtitle', 'Kelola pemesanan kunjungan kelompok')

@section('content')
    <form method="GET" action="{{ route('admin.pemesanan.index') }}" class="mb-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-5">
            <div class="md:col-span-2">
                <label for="q" class="mb-1 block text-sm font-medium text-slate-700">Cari</label>
                <input
                    id="q"
                    name="q"
                    type="text"
                    value="{{ request('q') }}"
                    placeholder="Kode, nama kelompok, pemesan, atau email"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                >
            </div>

            <div>
                <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status pemesanan</label>
                <select
                    id="status"
                    name="status"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                >
                    <option value="">Semua status</option>
                    @foreach (\App\Enums\StatusPemesanan::cases() as $opsi)
                        <option value="{{ $opsi->value }}" @selected($status?->value === $opsi->value)>
                            {{ $opsi->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status_pembayaran" class="mb-1 block text-sm font-medium text-slate-700">Status pembayaran</label>
                <select
                    id="status_pembayaran"
                    name="status_pembayaran"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                >
                    <option value="">Semua pembayaran</option>
                    @foreach (\App\Enums\StatusPembayaran::cases() as $opsi)
                        <option value="{{ $opsi->value }}" @selected($statusPembayaran?->value === $opsi->value)>
                            {{ $opsi->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="sort" class="mb-1 block text-sm font-medium text-slate-700">Urutkan</label>
                <select
                    id="sort"
                    name="sort"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"
                >
                    @if (! array_key_exists($sort['nilai'], \App\Support\PemesananSorter::OPSI))
                        <option value="{{ $sort['nilai'] }}" selected>
                            {{ \App\Support\PemesananSorter::KOLOM[$sort['kolom']] }}
                            ({{ $sort['arah'] === 'asc' ? 'naik' : 'turun' }})
                        </option>
                    @endif

                    @foreach (\App\Support\PemesananSorter::OPSI as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($sort['nilai'] === $nilai)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2 md:col-span-2 xl:col-span-5">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Terapkan Filter
                </button>

                @if (request()->filled('q') || request()->filled('status') || request()->filled('status_pembayaran') || $sort['nilai'] !== \App\Support\PemesananSorter::BAWAAN)
                    <a href="{{ route('admin.pemesanan.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <span class="mr-1 text-xs font-semibold uppercase tracking-wide text-slate-400">Status</span>

        <a
            href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}"
            class="rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset transition {{ $status === null ? 'bg-slate-900 text-white ring-slate-900' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50' }}"
        >
            Semua
        </a>

        @foreach (\App\Enums\StatusPemesanan::cases() as $opsi)
            <a
                href="{{ request()->fullUrlWithQuery(['status' => $opsi->value, 'page' => null]) }}"
                class="rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset transition {{ $status === $opsi ? 'bg-slate-900 text-white ring-slate-900' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50' }}"
            >
                {{ $opsi->label() }}
            </a>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <x-admin.sort-link kolom="kode_pemesanan" label="Kode" />
                        <x-admin.sort-link kolom="nama_kelompok" label="Kelompok" />
                        <x-admin.sort-link kolom="tanggal_kunjungan" label="Tanggal" />
                        <th class="px-4 py-3 font-medium">Petugas Konfirmasi</th>
                        <x-admin.sort-link kolom="jumlah_peserta" label="Peserta" class="text-right" align="right" />
                        <x-admin.sort-link kolom="total_harga" label="Total" class="text-right" align="right" />
                        <x-admin.sort-link kolom="status" label="Status" />
                        <x-admin.sort-link kolom="status_pembayaran" label="Pembayaran" />
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pemesanan as $item)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3">
                                <a href="{{ route('admin.pemesanan.show', $item) }}"
                                    class="font-medium text-slate-700 underline-offset-2 hover:text-slate-900 hover:underline">
                                    {{ $item->kode_pemesanan }}
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-800">{{ $item->nama_kelompok }}</p>
                                <p class="text-xs text-slate-500">{{ $item->pengguna?->nama }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                {{ $item->tanggal_kunjungan?->format('d M Y') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                {{ $item->dikonfirmasiOleh?->nama ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right text-slate-600">{{ $item->jumlah_peserta }} orang</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right text-slate-700">
                                Rp {{ number_format($item->total_harga, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3">
                                @include('admin.pemesanan._status', ['status' => $item->status])
                            </td>
                            <td class="px-4 py-3">
                                @include('admin.pemesanan._status_pembayaran', ['status' => $item->status_pembayaran])
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="relative inline-block" data-dropdown>
                                    <button type="button" data-dropdown-trigger aria-haspopup="menu" aria-expanded="false"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                        Aksi
                                        <svg class="h-3.5 w-3.5 text-slate-500" viewBox="0 0 20 20" fill="currentColor"
                                            aria-hidden="true">
                                            <path fill-rule="evenodd"
                                                d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z"
                                                clip-rule="evenodd" />
                                        </svg>
                                    </button>

                                    <div data-dropdown-menu role="menu" hidden
                                        class="fixed z-50 w-48 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 text-left shadow-xl ring-1 ring-slate-900/5">
                                        <a href="{{ route('admin.pemesanan.show', $item) }}" role="menuitem"
                                            class="flex items-center gap-2 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                            Detail Pemesanan
                                        </a>

                                        @can('ubah', $item)
                                            <a href="{{ route('admin.pemesanan.edit', $item) }}" role="menuitem"
                                                class="flex items-center gap-2 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                                Edit Pemesanan
                                            </a>
                                        @endcan
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center text-sm text-slate-500">
                                Tidak ada pemesanan yang sesuai dengan filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($pemesanan->hasPages())
        <div class="mt-4">{{ $pemesanan->links() }}</div>
    @endif

    <script>
        (() => {
            const dropdowns = Array.from(document.querySelectorAll('[data-dropdown]'));
            if (!dropdowns.length) return;

            const tutupSemua = (kecuali) => {
                dropdowns.forEach((dropdown) => {
                    if (dropdown === kecuali) return;

                    dropdown.querySelector('[data-dropdown-menu]').hidden = true;
                    dropdown.querySelector('[data-dropdown-trigger]').setAttribute('aria-expanded', 'false');
                });
            };

            const posisikanMenu = (trigger, menu) => {
                const margin = 8;
                const tombol = trigger.getBoundingClientRect();

                menu.hidden = false;
                menu.style.visibility = 'hidden';

                const ukuran = menu.getBoundingClientRect();
                const kiri = Math.min(
                    Math.max(tombol.right - ukuran.width, margin),
                    window.innerWidth - ukuran.width - margin,
                );

                let atas = tombol.bottom + 4;

                if (atas + ukuran.height > window.innerHeight - margin) {
                    atas = Math.max(margin, tombol.top - ukuran.height - 4);
                }

                menu.style.left = `${kiri}px`;
                menu.style.top = `${atas}px`;
                menu.style.visibility = 'visible';
            };

            dropdowns.forEach((dropdown) => {
                const trigger = dropdown.querySelector('[data-dropdown-trigger]');
                const menu = dropdown.querySelector('[data-dropdown-menu]');

                trigger.addEventListener('click', (event) => {
                    event.stopPropagation();

                    const akanTerbuka = menu.hidden;
                    tutupSemua(dropdown);

                    if (!akanTerbuka) {
                        menu.hidden = true;
                        trigger.setAttribute('aria-expanded', 'false');

                        return;
                    }

                    posisikanMenu(trigger, menu);
                    trigger.setAttribute('aria-expanded', 'true');
                });
            });

            document.addEventListener('click', (event) => {
                if (!event.target.closest('[data-dropdown]')) {
                    tutupSemua();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    tutupSemua();
                }
            });

            window.addEventListener('resize', () => tutupSemua());
            window.addEventListener('scroll', () => tutupSemua(), true);
        })();
    </script>
@endsection
