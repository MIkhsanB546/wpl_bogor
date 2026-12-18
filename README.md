# WPL Bogor

Aplikasi Wisata Pustaka Lokal Bogor (WPL Bogor) adalah aplikasi untuk menjadwalkan WPL di Perpustakaan dan Galeri Kota Bogor.

Repositori ini terdiri dari:

- `wpl_bogor_web` — Laravel 13: REST API `/api/v1` untuk aplikasi mobile, situs publik pengunjung, dashboard admin Blade (`/backend`), dan laporan PDF/Excel.
- `wpl_bogor_mobile` — aplikasi Android Flutter untuk pengunjung, application ID `id.bogor.wplbogor`.

## Prasyarat Backend

- PHP 8.3+ (deployment menggunakan PHP 8.4)
- Composer 2
- MySQL 8 / MariaDB 10.4+
- Node.js 22 + npm

Daftar ekstensi PHP yang dibutuhkan untuk produksi ada di [`DEPLOYMENT.md`](DEPLOYMENT.md).

## Menjalankan backend

Buat database MySQL terlebih dahulu (default: `wpl_bogor`), lalu jalankan:

```bash
cd wpl_bogor_web
composer install
cp .env.example .env
php artisan key:generate
```

Isi bagian berikut di `.env`:

- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `SUPER_ADMIN_NAME`, `SUPER_ADMIN_EMAIL`, `SUPER_ADMIN_PASSWORD` — `SUPER_ADMIN_PASSWORD` wajib diisi sebelum `db:seed`; seeder akan gagal bila nilainya kosong.

Harga snack **tidak diatur melalui `.env` atau config**. Nilai awalnya diisi
oleh `PengaturanSistemSeeder` sebesar `0` (gratis) dan selanjutnya dapat diubah
admin melalui menu **Pengaturan** di dashboard.

Lanjutkan migrasi, seed, build aset, dan jalankan server:

```bash
php artisan migrate --seed
npm install
npm run build
php artisan storage:link
php artisan serve
```

Perintah `migrate --seed` juga menjalankan `PengunjungPemesananSeeder` yang
mengisi data contoh lokal: 20 pengunjung dan 24 pemesanan dengan status
beragam. Semua akun pengunjung contoh memakai domain `@example.com` dengan
kata sandi `password`, misalnya `andi.pratama@example.com`. Data ini hanya untuk
demo/pengembangan; jangan dijalankan di produksi.

Setelah server berjalan:

- Situs publik pengunjung: `http://127.0.0.1:8000/`
- Login dashboard admin: `http://127.0.0.1:8000/backend/login`
- Gunakan akun Super Admin yang dibuat dari variabel `SUPER_ADMIN_*` di `.env`.
- Dokumentasi API interaktif: `http://127.0.0.1:8000/docs/api` saat `APP_ENV=local`.

## Menjalankan aplikasi mobile

```bash
cd wpl_bogor_mobile
flutter pub get
flutter run
```

Untuk emulator Android, API default mengarah ke `http://10.0.2.2:8000/api/v1`.
Untuk perangkat fisik:

```bash
flutter run --dart-define=API_BASE_URL=http://IP_LAN:8000/api/v1
```

Detail fitur dan perintah build ada di [`wpl_bogor_mobile/README.md`](wpl_bogor_mobile/README.md).

## Pemeriksaan

```bash
cd wpl_bogor_web
php artisan test --compact
vendor/bin/pint --test
```

```bash
cd wpl_bogor_mobile
flutter analyze
flutter test
```

## Build rilis

Panduan lengkap deploy backend, signing Android, build APK/App Bundle, dan
checklist UAT ada di [`DEPLOYMENT.md`](DEPLOYMENT.md).

Ringkasan build Android release:

```bash
cd wpl_bogor_mobile
flutter build apk --release \
  --dart-define=API_BASE_URL=https://domain-anda/api/v1
```

APK release berada di `build/app/outputs/flutter-apk/app-release.apk`.
App Bundle untuk Play Store berada di
`build/app/outputs/bundle/release/app-release.aab`.

## Dokumentasi lain

- [`wpl_bogor_web/README.md`](wpl_bogor_web/README.md) — fitur backend, setup, rute, API, dan testing.
- [`wpl_bogor_web/docs/api/README.md`](wpl_bogor_web/docs/api/README.md) — OpenAPI dan koleksi Bruno.
- [`wpl_bogor_web/docs/admin-design-system.md`](wpl_bogor_web/docs/admin-design-system.md) — panduan komponen dashboard admin.
- [`wpl_bogor_mobile/README.md`](wpl_bogor_mobile/README.md) — fitur, build, dan signing aplikasi Android.
- [`DEPLOYMENT.md`](DEPLOYMENT.md) — deploy produksi dan checklist UAT.
