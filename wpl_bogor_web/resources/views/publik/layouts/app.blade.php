<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1d31">
    <link rel="icon" type="image/x-icon" href="{{ asset('images/favicon/favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/favicon/favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/favicon/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <title>@yield('judul', 'Perpustakaan dan Galeri Kota Bogor')</title>
    <meta name="description" content="@yield('deskripsi', 'Situs resmi Perpustakaan dan Galeri Kota Bogor. Informasi koleksi, layanan, keanggotaan, dan pengajuan kunjungan WPL.')">

    @fonts

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-[#fbf8f1] font-sans text-lembaga-950 antialiased">
    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-lembaga-900 focus:shadow-lg">
        Lewati ke konten utama
    </a>

    {{-- Bilah lembaga --}}
    <div class="bg-lembaga-950 text-lembaga-100">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-2 text-[11px] tracking-wide sm:px-6">
            <p class="uppercase tracking-[0.18em] text-emas-300">Pemerintah Kota Bogor</p>
            <p class="text-lembaga-300">Dinas Arsip dan Perpustakaan</p>
        </div>
    </div>

    {{-- Navigasi utama --}}
    <header class="sticky top-0 z-40 border-b border-lembaga-900/10 bg-[#fbf8f1]/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <x-publik.brand />

            <nav class="hidden items-center gap-7 text-sm font-medium text-lembaga-800 lg:flex" aria-label="Navigasi utama">
                <a href="{{ route('beranda') }}#profil" class="transition hover:text-lembaga-600">Profil</a>
                <a href="{{ route('beranda') }}#koleksi" class="transition hover:text-lembaga-600">Koleksi</a>
                <a href="{{ route('beranda') }}#layanan" class="transition hover:text-lembaga-600">Layanan</a>
                <a href="{{ route('beranda') }}#agenda" class="transition hover:text-lembaga-600">Agenda</a>
                <a href="{{ route('beranda') }}#keanggotaan" class="transition hover:text-lembaga-600">Keanggotaan</a>
                <a href="{{ route('beranda') }}#kontak" class="transition hover:text-lembaga-600">Kontak</a>
            </nav>

            <div class="hidden items-center gap-3 lg:flex">
                @auth
                    @if (auth()->user()->role?->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="rounded-lg bg-lembaga-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-lembaga-800">
                            Dashboard Admin
                        </a>
                    @else
                        <a href="{{ route('pemesanan-saya.index') }}" class="rounded-lg bg-lembaga-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-lembaga-800">
                            Pemesanan Saya
                        </a>
                        <a href="{{ route('akun.edit') }}" class="text-sm font-medium text-slate-500 transition hover:text-lembaga-800">
                            Akun
                        </a>
                    @endif
                    <form method="POST" action="{{ route('keluar') }}">
                        @csrf
                        <button type="submit" class="text-sm font-medium text-slate-500 transition hover:text-lembaga-800">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('masuk') }}" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-lembaga-800 transition hover:bg-lembaga-100">
                        Masuk
                    </a>
                    <a href="{{ route('daftar') }}" class="rounded-lg bg-lembaga-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-lembaga-800">
                        Daftar Anggota
                    </a>
                @endauth
            </div>

            {{-- Menu seluler --}}
            <details class="group relative lg:hidden">
                <summary class="flex cursor-pointer list-none items-center gap-2 rounded-lg border border-lembaga-200 px-3 py-2 text-sm font-semibold text-lembaga-800 marker:hidden">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round"/>
                    </svg>
                    Menu
                </summary>
                <div class="absolute right-0 mt-2 w-64 rounded-2xl border border-lembaga-100 bg-white p-3 shadow-xl">
                    <nav class="flex flex-col text-sm font-medium text-lembaga-800" aria-label="Navigasi seluler">
                        <a href="{{ route('beranda') }}#profil" class="rounded-lg px-3 py-2 hover:bg-lembaga-50">Profil</a>
                        <a href="{{ route('beranda') }}#koleksi" class="rounded-lg px-3 py-2 hover:bg-lembaga-50">Koleksi</a>
                        <a href="{{ route('beranda') }}#layanan" class="rounded-lg px-3 py-2 hover:bg-lembaga-50">Layanan</a>
                        <a href="{{ route('beranda') }}#agenda" class="rounded-lg px-3 py-2 hover:bg-lembaga-50">Agenda</a>
                        <a href="{{ route('beranda') }}#keanggotaan" class="rounded-lg px-3 py-2 hover:bg-lembaga-50">Keanggotaan</a>
                        <a href="{{ route('beranda') }}#kontak" class="rounded-lg px-3 py-2 hover:bg-lembaga-50">Kontak</a>
                    </nav>
                    <div class="mt-3 space-y-2 border-t border-lembaga-100 pt-3">
                        @auth
                            @if (auth()->user()->role?->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="block rounded-lg bg-lembaga-900 px-3 py-2 text-center text-sm font-semibold text-white">
                                    Dashboard Admin
                                </a>
                            @else
                                <a href="{{ route('pemesanan-saya.index') }}" class="block rounded-lg bg-lembaga-900 px-3 py-2 text-center text-sm font-semibold text-white">
                                    Pemesanan Saya
                                </a>
                                <a href="{{ route('akun.edit') }}" class="block rounded-lg border border-lembaga-200 px-3 py-2 text-center text-sm font-semibold text-lembaga-800 hover:bg-lembaga-50">
                                    Akun Saya
                                </a>
                            @endif
                            <form method="POST" action="{{ route('keluar') }}">
                                @csrf
                                <button type="submit" class="block w-full rounded-lg px-3 py-2 text-sm font-medium text-slate-500 hover:bg-lembaga-50">
                                    Keluar
                                </button>
                            </form>
                        @else
                            <a href="{{ route('masuk') }}" class="block rounded-lg border border-lembaga-200 px-3 py-2 text-center text-sm font-semibold text-lembaga-800">
                                Masuk
                            </a>
                            <a href="{{ route('daftar') }}" class="block rounded-lg bg-lembaga-900 px-3 py-2 text-center text-sm font-semibold text-white">
                                Daftar Anggota
                            </a>
                        @endauth
                    </div>
                </div>
            </details>
        </div>
    </header>

    @if (session('sukses') || $errors->any())
        <div class="pointer-events-none fixed inset-x-4 top-4 z-[60] flex flex-col gap-2 sm:inset-x-auto sm:right-6 sm:top-6 sm:w-full sm:max-w-sm">
            @if (session('sukses'))
                <div role="status" data-notifikasi data-durasi="5000" class="pointer-events-auto flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-lg shadow-emerald-900/10 transition-all duration-300 ease-out">
                    <svg viewBox="0 0 24 24" class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="m4.5 12.75 6 6 9-13.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <p class="min-w-0 flex-1 leading-6">{{ session('sukses') }}</p>
                    <button type="button" data-tutup-notifikasi aria-label="Tutup notifikasi" class="-mr-1 -mt-1 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-emerald-700 transition hover:bg-emerald-100 hover:text-emerald-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M6 6l12 12M18 6 6 18" stroke-linecap="round"/>
                        </svg>
                    </button>
                </div>
            @endif

            @hasSection('sembunyikan-galat')
            @else
                @if ($errors->any())
                    <div role="alert" data-notifikasi data-durasi="8000" class="pointer-events-auto flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-lg shadow-rose-900/10 transition-all duration-300 ease-out">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">Periksa kembali isian Anda.</p>
                            <ul class="mt-1 list-inside list-disc space-y-0.5">
                                @foreach ($errors->all() as $galat)
                                    <li>{{ $galat }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" data-tutup-notifikasi aria-label="Tutup notifikasi" class="-mr-1 -mt-1 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-rose-700 transition hover:bg-rose-100 hover:text-rose-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M6 6l12 12M18 6 6 18" stroke-linecap="round"/>
                            </svg>
                        </button>
                    </div>
                @endif
            @endif
        </div>
    @endif

    <main id="konten-utama">
        @yield('konten')
    </main>

    {{-- Kaki halaman --}}
    <footer class="mt-20 bg-lembaga-950 text-lembaga-200">
        <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <div class="grid gap-10 md:grid-cols-[1.4fr_1fr_1fr]">
                <div>
                    <x-publik.brand terang />
                    <p class="mt-5 max-w-sm text-sm leading-relaxed text-lembaga-300">
                        Perpustakaan dan Galeri Kota Bogor melayani masyarakat sejak 1972 melalui koleksi,
                        ruang baca, kegiatan literasi, dan kunjungan edukatif Wisata Perpustakaan dan Literasi.
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-emas-300">Kunjungi</p>
                    <p class="mt-4 text-sm leading-relaxed text-lembaga-200">
                        {{ $kontak['alamat'] }}<br>
                        Kota Bogor, Jawa Barat
                    </p>
                    <a href="{{ $kontak['peta_url'] }}" target="_blank" rel="noopener" class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-emas-300 hover:text-emas-200">
                        Lihat peta lokasi
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M7 17 17 7m0 0H9m8 0v8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-emas-300">Hubungi</p>
                    <ul class="mt-4 space-y-3 text-sm">
                        @if ($kontak['whatsapp_url'])
                            <li>
                                <a href="{{ $kontak['whatsapp_url'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-lembaga-200 hover:text-white">
                                    <x-publik.ikon nama="telepon" kelas="h-4 w-4 text-emas-400" />
                                    {{ $kontak['whatsapp_tampil'] }}
                                </a>
                            </li>
                        @endif
                        @if ($kontak['email'])
                            <li>
                                <a href="mailto:{{ $kontak['email'] }}" class="inline-flex items-center gap-2 text-lembaga-200 hover:text-white">
                                    <x-publik.ikon nama="email" kelas="h-4 w-4 text-emas-400" />
                                    {{ $kontak['email'] }}
                                </a>
                            </li>
                        @endif
                        @if ($kontak['instagram_url'])
                            <li>
                                <a href="{{ $kontak['instagram_url'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-lembaga-200 hover:text-white">
                                    <x-publik.ikon nama="instagram" kelas="h-4 w-4 text-emas-400" />
                                    {{ $kontak['instagram'] }}
                                </a>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="mt-12 flex flex-col gap-3 border-t border-white/10 pt-6 text-xs text-lembaga-400 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ now()->year }} Perpustakaan dan Galeri Kota Bogor. Seluruh hak cipta dilindungi.</p>
                <p>Dikelola oleh Dinas Arsip dan Perpustakaan Kota Bogor</p>
            </div>
        </div>
    </footer>

    @if (session('sukses') || $errors->any())
        <script>
            (() => {
                const daftarNotifikasi = document.querySelectorAll('[data-notifikasi]');

                if (!daftarNotifikasi.length) {
                    return;
                }

                const tutupNotifikasi = (elemen) => {
                    if (elemen.dataset.menutup === '1') {
                        return;
                    }

                    elemen.dataset.menutup = '1';
                    elemen.classList.add('translate-x-4', 'opacity-0');
                    window.setTimeout(() => elemen.remove(), 300);
                };

                daftarNotifikasi.forEach((elemen) => {
                    const durasi = Number(elemen.dataset.durasi || 5000);
                    const tombolTutup = elemen.querySelector('[data-tutup-notifikasi]');
                    let timer = null;

                    const jadwalkanTutup = () => {
                        if (elemen.dataset.menutup === '1') {
                            return;
                        }

                        window.clearTimeout(timer);
                        timer = window.setTimeout(() => tutupNotifikasi(elemen), durasi);
                    };

                    const tundaTutup = () => window.clearTimeout(timer);

                    elemen.classList.add('opacity-0', 'translate-x-4');
                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            elemen.classList.remove('opacity-0', 'translate-x-4');
                        });
                    });

                    tombolTutup?.addEventListener('click', () => {
                        tundaTutup();
                        tutupNotifikasi(elemen);
                    });
                    elemen.addEventListener('mouseenter', tundaTutup);
                    elemen.addEventListener('mouseleave', jadwalkanTutup);
                    elemen.addEventListener('focusin', tundaTutup);
                    elemen.addEventListener('focusout', jadwalkanTutup);

                    jadwalkanTutup();
                });
            })();
        </script>
    @endif

    @stack('skrip')
</body>
</html>
