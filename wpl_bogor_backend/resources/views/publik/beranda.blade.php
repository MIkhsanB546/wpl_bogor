@extends('publik.layouts.app')

@section('judul', 'Perpustakaan dan Galeri Kota Bogor — Literasi untuk Semua')

@section('konten')
    {{-- Pahlawan --}}
    <section class="relative overflow-hidden bg-lembaga-950 text-white">
        <div class="pola-arsip absolute inset-0 opacity-70"></div>
        <div class="absolute -right-32 -top-40 h-96 w-96 rounded-full bg-lembaga-700/40 blur-3xl"></div>
        <div class="absolute -bottom-48 left-1/4 h-96 w-96 rounded-full bg-emas-500/10 blur-3xl"></div>

        <div
            class="relative mx-auto grid max-w-6xl gap-14 px-4 py-16 sm:px-6 lg:grid-cols-[1.05fr_0.95fr] lg:items-center lg:py-24">
            <div>
                <p
                    class="inline-flex items-center gap-2 rounded-full border border-emas-400/40 bg-white/5 px-3.5 py-1.5 text-[11px] font-semibold uppercase tracking-[0.22em] text-emas-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-emas-400"></span>
                    Situs Resmi
                </p>

                <h1 class="mt-6 max-w-xl font-serif text-4xl font-semibold leading-[1.15] tracking-tight sm:text-5xl">
                    Perpustakaan dan Galeri
                    <span class="block text-emas-300">Kota Bogor</span>
                </h1>

                <p class="mt-6 max-w-xl text-base leading-relaxed text-lembaga-200 sm:text-lg">
                    Rumah belajar dan ruang apresiasi karya warga Kota Bogor. Menyediakan koleksi,
                    layanan literasi, serta kunjungan edukatif bagi sekolah, komunitas, dan keluarga.
                </p>

                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('pemesanan-saya.create') }}"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-emas-400 px-6 py-3.5 text-sm font-semibold text-lembaga-950 shadow-lg shadow-emas-500/20 transition hover:bg-emas-300">
                        Ajukan Kunjungan WPL
                        <x-publik.ikon nama="panah" kelas="h-4 w-4" />
                    </a>
                    <a href="#profil"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/5 px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-white/10">
                        Kenali Perpustakaan
                    </a>
                </div>

                <dl class="mt-12 grid max-w-lg grid-cols-3 gap-4 border-t border-white/10 pt-6">
                    <div>
                        <dt class="text-[11px] uppercase tracking-[0.16em] text-lembaga-400">Berdiri</dt>
                        <dd class="mt-1 font-serif text-2xl font-semibold text-emas-300">1972</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] uppercase tracking-[0.16em] text-lembaga-400">Judul</dt>
                        <dd class="mt-1 font-serif text-2xl font-semibold">27.436</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] uppercase tracking-[0.16em] text-lembaga-400">Eksemplar</dt>
                        <dd class="mt-1 font-serif text-2xl font-semibold">62.700</dd>
                    </div>
                </dl>
            </div>

            <div class="relative mx-auto w-full max-w-md lg:max-w-none">
                <div class="absolute -inset-4 rounded-[2rem] border border-emas-400/20"></div>
                <div class="relative overflow-hidden rounded-[1.5rem] bg-[#fbf7ec] shadow-2xl bingkai-emas">
                    <img src="{{ asset('images/hero-perpustakaan.svg') }}"
                        alt="Ilustrasi ruang baca Perpustakaan Kota Bogor" class="h-full w-full object-cover" width="1000"
                        height="760">
                </div>

                <div
                    class="absolute -bottom-6 -left-3 w-56 rounded-2xl border border-lembaga-900/10 bg-white p-4 text-lembaga-950 shadow-xl sm:-left-8">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-emas-700">Lokasi Layanan</p>
                    <p class="mt-2 text-sm font-semibold leading-snug">Jalan Kapten Muslihat No. 21</p>
                    <p class="mt-1 text-xs text-slate-500">Kota Bogor, Jawa Barat</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Pita statistik --}}
    <section class="border-b border-lembaga-900/10 bg-white">
        <div class="mx-auto grid max-w-6xl grid-cols-2 divide-lembaga-100 px-4 sm:px-6 md:grid-cols-4 md:divide-x">
            @foreach ([['27.436', 'Judul koleksi'], ['62.700', 'Eksemplar buku'], ['913', 'Koleksi digital'], ['9', 'Layanan publik']] as $angka)
                <div class="px-2 py-8 text-center md:px-6">
                    <p class="font-serif text-3xl font-semibold text-lembaga-900">{{ $angka[0] }}</p>
                    <p class="mt-1 text-xs font-medium uppercase tracking-[0.14em] text-slate-500">{{ $angka[1] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Profil --}}
    <section id="profil" class="scroll-mt-24 py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="grid gap-12 lg:grid-cols-2 lg:items-center">
                <div class="relative">
                    <div class="pola-titik absolute -left-6 -top-6 h-40 w-40 rounded-2xl opacity-70"></div>
                    <div class="relative overflow-hidden rounded-[1.5rem] border border-lembaga-900/10 shadow-xl">
                        <img src="{{ asset('images/galeri-kota-bogor.svg') }}" alt="Ilustrasi Galeri Kota Bogor"
                            class="h-full w-full object-cover" width="1000" height="760" loading="lazy">
                    </div>
                    <div
                        class="absolute -right-4 bottom-8 max-w-[13rem] rounded-2xl bg-lembaga-900 p-5 text-white shadow-xl sm:-right-8">
                        <p class="font-serif text-2xl font-semibold text-emas-300">50+</p>
                        <p class="mt-1 text-xs leading-relaxed text-lembaga-200">Tahun melayani literasi warga Kota Bogor
                            sejak 1972.</p>
                    </div>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-700">Tentang Kami</p>
                    <h2 class="mt-3 font-serif text-3xl font-semibold tracking-tight text-lembaga-950 sm:text-4xl">
                        Ruang publik untuk membaca, berkarya, dan bertemu
                    </h2>
                    <p class="mt-5 text-base leading-relaxed text-slate-600">
                        Perpustakaan dan Galeri Kota Bogor merupakan layanan Dinas Arsip dan Perpustakaan
                        Kota Bogor. Berdiri sejak 1972, perpustakaan tumbuh menjadi pusat literasi yang
                        memadukan koleksi bacaan, ruang belajar, kegiatan budaya, dan galeri karya warga.
                    </p>
                    <p class="mt-4 text-base leading-relaxed text-slate-600">
                        Kami terbuka bagi pelajar, mahasiswa, pendidik, komunitas, dan keluarga. Selain
                        layanan harian, tersedia program Wisata Perpustakaan dan Literasi (WPL) untuk
                        kelompok yang ingin mengenal perpustakaan dan galeri secara terarah.
                    </p>

                    <div class="mt-8 grid gap-4 sm:grid-cols-2">
                        <div class="rounded-2xl border border-lembaga-100 bg-white p-5 shadow-sm">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-lembaga-900 text-emas-300">
                                <x-publik.ikon nama="info" kelas="h-5 w-5" />
                            </div>
                            <h3 class="mt-4 font-serif text-lg font-semibold">Visi</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                                Mewujudkan masyarakat Kota Bogor yang berbudaya baca, cerdas, dan
                                berdaya melalui layanan perpustakaan yang inklusif.
                            </p>
                        </div>
                        <div class="rounded-2xl border border-lembaga-100 bg-white p-5 shadow-sm">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emas-400 text-lembaga-950">
                                <x-publik.ikon nama="edukasi" kelas="h-5 w-5" />
                            </div>
                            <h3 class="mt-4 font-serif text-lg font-semibold">Misi</h3>
                            <ul class="mt-2 space-y-1.5 text-sm leading-relaxed text-slate-600">
                                <li class="flex gap-2"><span
                                        class="mt-2 h-1 w-1 shrink-0 rounded-full bg-emas-500"></span>Menyediakan koleksi
                                    yang relevan dan mutakhir.</li>
                                <li class="flex gap-2"><span
                                        class="mt-2 h-1 w-1 shrink-0 rounded-full bg-emas-500"></span>Mengembangkan layanan
                                    literasi yang ramah semua usia.</li>
                                <li class="flex gap-2"><span
                                        class="mt-2 h-1 w-1 shrink-0 rounded-full bg-emas-500"></span>Menghidupkan karya dan
                                    budaya lokal melalui galeri.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Koleksi --}}
    <section id="koleksi" class="scroll-mt-24 border-y border-lembaga-900/10 bg-white py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="grid gap-12 lg:grid-cols-[0.9fr_1.1fr] lg:items-start">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-700">Koleksi Kami</p>
                    <h2 class="mt-3 font-serif text-3xl font-semibold tracking-tight text-lembaga-950 sm:text-4xl">
                        Bacaan untuk setiap usia dan minat
                    </h2>
                    <p class="mt-5 text-base leading-relaxed text-slate-600">
                        Koleksi terus ditambah mengikuti kebutuhan masyarakat, mulai dari buku anak,
                        pelajaran sekolah, referensi, sastra, hingga koleksi digital yang dapat diakses
                        melalui layanan iBogor.
                    </p>

                    <div class="mt-8 grid grid-cols-2 gap-4">
                        <div class="rounded-2xl bg-lembaga-50 p-5 ring-1 ring-lembaga-100">
                            <p class="font-serif text-3xl font-semibold text-lembaga-900">27.436</p>
                            <p class="mt-1 text-xs uppercase tracking-wide text-slate-500">Judul</p>
                        </div>
                        <div class="rounded-2xl bg-lembaga-50 p-5 ring-1 ring-lembaga-100">
                            <p class="font-serif text-3xl font-semibold text-lembaga-900">62.700</p>
                            <p class="mt-1 text-xs uppercase tracking-wide text-slate-500">Eksemplar</p>
                        </div>
                    </div>

                    <div
                        class="mt-6 flex items-start gap-3 rounded-2xl border border-emas-200 bg-emas-50 p-5 text-sm text-emas-900">
                        <x-publik.ikon nama="digital" kelas="mt-0.5 h-5 w-5 shrink-0" />
                        <p>
                            <span class="font-semibold">913 koleksi digital</span> tersedia melalui
                            aplikasi iBogor, mencakup buku sekolah elektronik dan koleksi umum.
                        </p>
                    </div>
                </div>

                <div class="rounded-[1.5rem] border border-lembaga-100 bg-[#fbf8f1] p-6 shadow-sm sm:p-8">
                    <div class="flex items-center justify-between gap-4">
                        <h3 class="font-serif text-xl font-semibold">Komposisi Koleksi Digital</h3>
                        <span
                            class="rounded-full bg-lembaga-900 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-emas-300">iBogor</span>
                    </div>

                    <div class="mt-7 space-y-6">
                        @php $totalDigital = collect($koleksiDigital)->sum('jumlah'); @endphp
                        @foreach ($koleksiDigital as $koleksi)
                            <div>
                                <div class="flex items-baseline justify-between gap-3 text-sm">
                                    <span class="font-medium text-lembaga-900">{{ $koleksi['label'] }}</span>
                                    <span
                                        class="font-serif text-lg font-semibold text-lembaga-700">{{ $koleksi['jumlah'] }}</span>
                                </div>
                                <div class="mt-2 h-2 overflow-hidden rounded-full bg-lembaga-100">
                                    <div class="h-full rounded-full bg-gradient-to-r from-lembaga-700 to-lembaga-500"
                                        style="width: {{ $totalDigital > 0 ? round(($koleksi['jumlah'] / $totalDigital) * 100) : 0 }}%">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-8 border-t border-lembaga-100 pt-5">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">Total koleksi digital</span>
                            <span class="font-serif text-2xl font-semibold text-lembaga-900">{{ $totalDigital }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Sejarah --}}
    <section class="py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-700">Tonggak Layanan</p>
                <h2 class="mt-3 font-serif text-3xl font-semibold tracking-tight text-lembaga-950 sm:text-4xl">
                    Perjalanan lebih dari lima dekade
                </h2>
                <p class="mt-5 text-base leading-relaxed text-slate-600">
                    Dari ruang baca sederhana hingga menjadi pusat literasi dan galeri kota,
                    perjalanan ini dibentuk oleh kepercayaan warga Kota Bogor.
                </p>
            </div>

            <ol class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ([['1972', 'Awal layanan', 'Perpustakaan umum mulai melayani warga Kota Bogor sebagai bagian dari upaya menumbuhkan budaya baca.'], ['1980-an', 'Rumah di Kapten Muslihat', 'Layanan menetap di Jalan Kapten Muslihat No. 21 dan menjadi rujukan pelajar serta mahasiswa.'], ['2000-an', 'Layanan semakin dekat', 'Pengembangan koleksi anak, referensi, dan layanan keliling menjangkau sekolah dan kelurahan.'], ['2008', 'Arsip dan perpustakaan', 'Pengelolaan arsip dan perpustakaan disatukan untuk memperkuat layanan informasi publik.'], ['2016', 'Dinas Arsip dan Perpustakaan', 'Kelembagaan diperkuat melalui dinas yang menaungi arsip, perpustakaan, dan layanan literasi.'], ['Kini', 'Digital dan galeri', 'Koleksi digital iBogor, Galeri Kota Bogor, dan program WPL memperluas cara warga belajar dan berkarya.']] as $tonggak)
                    <li class="relative rounded-2xl border border-lembaga-100 bg-white p-6 shadow-sm">
                        <span
                            class="inline-flex rounded-full bg-lembaga-900 px-3 py-1 text-xs font-semibold text-emas-300">{{ $tonggak[0] }}</span>
                        <h3 class="mt-4 font-serif text-lg font-semibold text-lembaga-950">{{ $tonggak[1] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $tonggak[2] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Jam layanan --}}
    <section class="border-y border-lembaga-900/10 bg-lembaga-900 py-16 text-white">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 sm:px-6 lg:grid-cols-[1fr_1.1fr] lg:items-center">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-300">Waktu Berkunjung</p>
                <h2 class="mt-3 font-serif text-3xl font-semibold tracking-tight sm:text-4xl">Jam layanan</h2>
                <p class="mt-4 max-w-lg text-sm leading-relaxed text-lembaga-200">
                    Silakan datang pada jam layanan. Untuk kunjungan kelompok melalui WPL,
                    ajukan jadwal terlebih dahulu agar admin dapat menyiapkan layanan.
                </p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ $kontak['peta_url'] }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-lembaga-900 transition hover:bg-lembaga-50">
                        <x-publik.ikon nama="lokasi" kelas="h-4 w-4" />
                        Buka peta lokasi
                    </a>
                    <a href="{{ route('pemesanan-saya.create') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/25 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/10">
                        Ajukan kunjungan
                    </a>
                </div>
            </div>

            <div class="rounded-2xl border border-white/15 bg-white/5 p-6 backdrop-blur sm:p-8">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emas-400 text-lembaga-950">
                        <x-publik.ikon nama="jam" kelas="h-5 w-5" />
                    </div>
                    <div>
                        <p class="font-serif text-lg font-semibold">Perpustakaan &amp; Galeri</p>
                        <p class="text-xs text-lembaga-300">{{ $kontak['alamat'] }}</p>
                    </div>
                </div>

                <dl class="mt-6 divide-y divide-white/10 text-sm">
                    <div class="flex items-center justify-between gap-4 py-3">
                        <dt class="text-lembaga-200">Senin – Kamis</dt>
                        <dd class="font-semibold text-white">08:00 – 15:00</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <dt class="text-lembaga-200">Jumat, libur nasional, &amp; cuti bersama</dt>
                        <dd class="font-semibold text-emas-300">Tutup</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <dt class="text-lembaga-200">Sabtu - Minggu</dt>
                        <dd class="font-semibold text-white">08:00 – 20:00</dd>
                    </div>
                </dl>

                <p class="mt-5 rounded-xl bg-lembaga-950/50 px-4 py-3 text-xs leading-relaxed text-lembaga-300">
                    Jam layanan dapat berubah pada hari libur atau kegiatan khusus. Konfirmasi melalui
                    kanal kontak resmi sebelum berkunjung.
                </p>
            </div>
        </div>
    </section>

    {{-- Layanan --}}
    <section id="layanan" class="scroll-mt-24 py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-700">Layanan Publik</p>
                    <h2 class="mt-3 font-serif text-3xl font-semibold tracking-tight text-lembaga-950 sm:text-4xl">
                        Sembilan layanan untuk warga
                    </h2>
                    <p class="mt-5 text-base leading-relaxed text-slate-600">
                        Seluruh layanan dasar perpustakaan dapat digunakan tanpa biaya. Biaya hanya
                        berlaku untuk paket kunjungan WPL tertentu.
                    </p>
                </div>
            </div>

            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([['buku', 'Layanan Sirkulasi', 'Peminjaman dan pengembalian koleksi bagi anggota yang telah terdaftar.'], ['referensi', 'Layanan Referensi', 'Bantuan menelusuri sumber informasi, tugas sekolah, dan penelitian.'], ['anak', 'Layanan Anak', 'Ruang baca dan koleksi bergambar yang ramah anak serta pendampingan orang tua.'], ['pengguna', 'Layanan Remaja & Dewasa', 'Koleksi sastra, ilmu pengetahuan, keterampilan, dan bacaan populer.'], ['multimedia', 'Layanan Multimedia', 'Akses koleksi audio, video, dan komputer untuk pembelajaran.'], ['digital', 'Internet & Wi-Fi', 'Koneksi internet untuk menelusuri katalog dan sumber belajar digital.'], ['keliling', 'Perpustakaan Keliling', 'Layanan koleksi yang menjangkau sekolah, kelurahan, dan ruang publik.'], ['anggota', 'Layanan Keanggotaan', 'Pendaftaran anggota, pembaruan data, dan konsultasi layanan perpustakaan.'], ['galeri', 'Tour Galeri & WPL', 'Kunjungan terarah untuk mengenal perpustakaan, koleksi, dan Galeri Kota Bogor.']] as $layanan)
                    <article
                        class="group rounded-2xl border border-lembaga-100 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-emas-300 hover:shadow-md">
                        <div
                            class="flex h-11 w-11 items-center justify-center rounded-xl bg-lembaga-50 text-lembaga-800 transition group-hover:bg-lembaga-900 group-hover:text-emas-300">
                            <x-publik.ikon :nama="$layanan[0]" kelas="h-5 w-5" />
                        </div>
                        <h3 class="mt-4 font-serif text-lg font-semibold text-lembaga-950">{{ $layanan[1] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $layanan[2] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Agenda --}}
    <section id="agenda" class="scroll-mt-24 border-y border-lembaga-900/10 bg-white py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="grid gap-12 lg:grid-cols-[0.8fr_1.2fr]">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-700">Agenda &amp; Kegiatan</p>
                    <h2 class="mt-3 font-serif text-3xl font-semibold tracking-tight text-lembaga-950 sm:text-4xl">
                        Belajar tidak berhenti di rak buku
                    </h2>
                    <p class="mt-5 text-base leading-relaxed text-slate-600">
                        Perpustakaan hidup melalui kegiatan bersama. Berbagai program rutin dan
                        kunjungan kelompok diselenggarakan sepanjang tahun.
                    </p>
                    <div class="mt-7 overflow-hidden rounded-2xl border border-lembaga-100">
                        <img src="{{ asset('images/literasi-anak.svg') }}" alt="Ilustrasi kegiatan literasi anak"
                            class="h-full w-full object-cover" width="1000" height="760" loading="lazy">
                    </div>
                </div>

                <div class="space-y-4">
                    @foreach ([['Setiap pekan', 'Bercerita &amp; Dongeng Anak', 'Sesi membaca bersama dan mendongeng untuk menumbuhkan minat baca anak sejak dini.'], ['Bulanan', 'Kelas Literasi &amp; Workshop', 'Pelatihan menulis, literasi digital, dan keterampilan belajar untuk pelajar dan komunitas.'], ['Sepanjang tahun', 'Pameran Galeri Kota Bogor', 'Pameran karya seni, batik, dan dokumentasi budaya warga Kota Bogor.'], ['Sesuai jadwal', 'Kunjungan Sekolah (WPL)', 'Kunjungan edukatif terarah dengan pilihan Tour Galeri, ruang baca, dan ruang anak.']] as $agenda)
                        <article class="flex gap-5 rounded-2xl border border-lembaga-100 bg-[#fbf8f1] p-5 sm:p-6">
                            <div
                                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white text-lembaga-800 shadow-sm ring-1 ring-lembaga-100">
                                <x-publik.ikon nama="kalender" kelas="h-5 w-5" />
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-emas-700">
                                    {{ $agenda[0] }}</p>
                                <h3 class="mt-1.5 font-serif text-lg font-semibold text-lembaga-950">
                                    {!! $agenda[1] !!}</h3>
                                <p class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ $agenda[2] }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Keanggotaan --}}
    <section id="keanggotaan" class="scroll-mt-24 py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-700">Keanggotaan</p>
                <h2 class="mt-3 font-serif text-3xl font-semibold tracking-tight text-lembaga-950 sm:text-4xl">
                    Menjadi anggota, tanpa biaya
                </h2>
                <p class="mt-5 text-base leading-relaxed text-slate-600">
                    Kartu anggota membuka akses peminjaman koleksi dan layanan perpustakaan.
                    Pendaftaran dapat dimulai secara daring, lalu diselesaikan di layanan keanggotaan.
                </p>
            </div>

            <div class="mt-12 grid gap-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-lembaga-100 bg-white p-6 shadow-sm sm:p-8">
                    <h3 class="font-serif text-xl font-semibold">Syarat pendaftaran</h3>
                    <ul class="mt-5 space-y-3 text-sm text-slate-600">
                        @foreach (['Kartu Tanda Penduduk (KTP) Kota Bogor atau kartu pelajar/mahasiswa.', 'Foto berwarna terbaru ukuran 3×4 sebanyak satu lembar.', 'Mengisi formulir pendaftaran anggota dengan data yang benar.', 'Bersedia mematuhi tata tertib dan ketentuan peminjaman.', 'Khusus anak, pendaftaran didampingi orang tua atau wali.'] as $syarat)
                            <li class="flex gap-3">
                                <span
                                    class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emas-100 text-emas-700">
                                    <x-publik.ikon nama="cek" kelas="h-3 w-3" />
                                </span>
                                {{ $syarat }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="rounded-2xl border border-lembaga-100 bg-lembaga-900 p-6 text-white shadow-sm sm:p-8">
                    <h3 class="font-serif text-xl font-semibold">Alur pendaftaran</h3>
                    <ol class="mt-5 space-y-5">
                        @foreach ([['Buat akun', 'Daftar melalui situs ini atau datang langsung ke layanan keanggotaan.'], ['Lengkapi berkas', 'Serahkan persyaratan dan verifikasi data kepada petugas.'], ['Terima kartu', 'Kartu anggota diterbitkan dan dapat digunakan untuk meminjam koleksi.']] as $i => $alur)
                            <li class="flex gap-4">
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-emas-400/50 bg-white/5 font-serif text-sm font-semibold text-emas-300">{{ $i + 1 }}</span>
                                <div>
                                    <p class="font-semibold text-white">{{ $alur[0] }}</p>
                                    <p class="mt-1 text-sm leading-relaxed text-lembaga-200">{{ $alur[1] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>

                    <a href="{{ route('daftar') }}"
                        class="mt-7 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emas-400 px-5 py-3 text-sm font-semibold text-lembaga-950 transition hover:bg-emas-300">
                        Daftar akun sekarang
                        <x-publik.ikon nama="panah" kelas="h-4 w-4" />
                    </a>
                </div>
            </div>

            {{-- Tata tertib --}}
            <div class="mt-10 rounded-2xl border border-lembaga-100 bg-white p-6 shadow-sm sm:p-8">
                <h3 class="font-serif text-xl font-semibold">Tata tertib pengunjung</h3>
                <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach (['Menjaga ketenangan dan kenyamanan bersama selama berada di ruang layanan.', 'Menitipkan tas dan barang bawaan besar di loker yang disediakan.', 'Tidak membawa makanan dan minuman ke ruang baca dan galeri.', 'Menjaga koleksi, perabot, dan fasilitas agar tetap dalam kondisi baik.', 'Anak-anak berada dalam pendampingan orang tua, guru, atau wali.', 'Mengonfirmasi pembatalan kunjungan kelompok kepada admin.'] as $aturan)
                        <p
                            class="flex gap-2.5 rounded-xl bg-lembaga-50/70 px-4 py-3 text-sm leading-relaxed text-slate-600">
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-emas-500"></span>
                            {{ $aturan }}
                        </p>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Ajakan WPL --}}
    <section class="px-4 pb-4 sm:px-6">
        <div
            class="relative mx-auto max-w-6xl overflow-hidden rounded-[2rem] bg-lembaga-950 px-6 py-12 text-white shadow-xl sm:px-12 sm:py-16">
            <div class="pola-arsip absolute inset-0 opacity-60"></div>
            <div class="absolute -right-24 -top-24 h-72 w-72 rounded-full bg-emas-500/15 blur-3xl"></div>

            <div class="relative grid gap-10 lg:grid-cols-[1.15fr_0.85fr] lg:items-center">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-300">Wisata Perpustakaan &amp;
                        Literasi</p>
                    <h2 class="mt-3 max-w-xl font-serif text-3xl font-semibold leading-tight tracking-tight sm:text-4xl">
                        Rencanakan kunjungan kelompok Anda
                    </h2>
                    <p class="mt-4 max-w-xl text-sm leading-relaxed text-lembaga-200">
                        Ajukan jadwal kunjungan untuk sekolah, kampus, instansi, atau komunitas.
                        Admin akan meninjau permintaan dan menghubungi pemesan melalui kontak akun.
                    </p>
                    <a href="{{ route('pemesanan-saya.create') }}"
                        class="mt-8 inline-flex items-center gap-2 rounded-xl bg-emas-400 px-6 py-3.5 text-sm font-semibold text-lembaga-950 transition hover:bg-emas-300">
                        Mulai pengajuan
                        <x-publik.ikon nama="panah" kelas="h-4 w-4" />
                    </a>
                </div>

                <div class="space-y-3 rounded-2xl border border-white/15 bg-white/5 p-6 backdrop-blur">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-lembaga-300">Ketentuan biaya</p>
                    <div class="flex items-center justify-between gap-3 border-b border-white/10 pb-3">
                        <span class="text-sm text-lembaga-200">Tour Galeri tanpa pemandu</span>
                        <span class="font-serif text-lg font-semibold">Rp15.000<span
                                class="text-xs font-normal text-lembaga-300">/orang</span></span>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-b border-white/10 pb-3">
                        <span class="text-sm text-lembaga-200">Tour Galeri dengan pemandu</span>
                        <span class="font-serif text-lg font-semibold">Rp25.000<span
                                class="text-xs font-normal text-lembaga-300">/orang</span></span>
                    </div>
                    {{-- <div class="flex items-center justify-between gap-3">
                        <span class="text-sm text-lembaga-200">Snack (opsional)</span>
                        <span
                            class="font-serif text-lg font-semibold">Rp{{ number_format($hargaSnack, 0, ',', '.') }}<span
                                class="text-xs font-normal text-lembaga-300">/porsi</span></span>
                    </div> --}}
                    <p class="pt-2 text-[11px] leading-relaxed text-lembaga-400">
                        Pembayaran dilakukan langsung kepada petugas setelah pengajuan disetujui.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Kontak --}}
    <section id="kontak" class="scroll-mt-24 py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="grid gap-10 lg:grid-cols-[0.9fr_1.1fr] lg:items-start">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-emas-700">Kontak</p>
                    <h2 class="mt-3 font-serif text-3xl font-semibold tracking-tight text-lembaga-950 sm:text-4xl">
                        Hubungi layanan kami
                    </h2>
                    <p class="mt-5 text-base leading-relaxed text-slate-600">
                        Sampaikan pertanyaan mengenai koleksi, keanggotaan, atau kunjungan kelompok.
                        Petugas layanan akan membantu pada jam kerja.
                    </p>
                    <div class="mt-7 rounded-2xl border border-lembaga-100 bg-white p-6 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Alamat</p>
                        <p class="mt-2 font-serif text-lg font-semibold text-lembaga-950">{{ $kontak['alamat'] }}</p>
                        <p class="mt-1 text-sm text-slate-500">Kota Bogor, Jawa Barat</p>
                        <a href="{{ $kontak['peta_url'] }}" target="_blank" rel="noopener"
                            class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-lembaga-700 hover:text-lembaga-900">
                            Petunjuk arah
                            <x-publik.ikon nama="panah" kelas="h-4 w-4" />
                        </a>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    @if ($kontak['whatsapp_url'])
                        <a href="{{ $kontak['whatsapp_url'] }}" target="_blank" rel="noopener"
                            class="rounded-2xl border border-lembaga-100 bg-white p-6 shadow-sm transition hover:border-emas-300 hover:shadow-md">
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                                <x-publik.ikon nama="telepon" kelas="h-5 w-5" />
                            </div>
                            <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-400">WhatsApp</p>
                            <p class="mt-1 font-semibold text-lembaga-950">{{ $kontak['whatsapp_tampil'] }}</p>
                        </a>
                    @endif

                    @if ($kontak['email'])
                        <a href="mailto:{{ $kontak['email'] }}"
                            class="rounded-2xl border border-lembaga-100 bg-white p-6 shadow-sm transition hover:border-emas-300 hover:shadow-md">
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-lembaga-50 text-lembaga-800">
                                <x-publik.ikon nama="email" kelas="h-5 w-5" />
                            </div>
                            <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-400">Email</p>
                            <p class="mt-1 break-all font-semibold text-lembaga-950">{{ $kontak['email'] }}</p>
                        </a>
                    @endif

                    @if ($kontak['instagram_url'])
                        <a href="{{ $kontak['instagram_url'] }}" target="_blank" rel="noopener"
                            class="rounded-2xl border border-lembaga-100 bg-white p-6 shadow-sm transition hover:border-emas-300 hover:shadow-md">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                                <x-publik.ikon nama="instagram" kelas="h-5 w-5" />
                            </div>
                            <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-400">Instagram</p>
                            <p class="mt-1 font-semibold text-lembaga-950">{{ $kontak['instagram'] }}</p>
                        </a>
                    @endif

                    <a href="{{ route('beranda') }}#keanggotaan"
                        class="rounded-2xl border border-lembaga-100 bg-white p-6 shadow-sm transition hover:border-emas-300 hover:shadow-md">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emas-50 text-emas-700">
                            <x-publik.ikon nama="anggota" kelas="h-5 w-5" />
                        </div>
                        <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-400">Keanggotaan</p>
                        <p class="mt-1 font-semibold text-lembaga-950">Syarat &amp; alur pendaftaran</p>
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
