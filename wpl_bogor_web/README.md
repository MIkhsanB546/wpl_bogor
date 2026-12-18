# WPL Bogor Backend

Backend Laravel 13 untuk aplikasi Wisata Pustaka Lokal (WPL) Bogor. Berisi REST
API `/api/v1` untuk aplikasi Android, situs publik pengunjung, dashboard admin
Blade, serta laporan PDF/Excel.

## Fitur

### Situs publik pengunjung

- Beranda informasi Perpustakaan dan Galeri Kota Bogor
- Registrasi dan login pengunjung
- Pengajuan pemesanan kunjungan kelompok
- Daftar dan detail pemesanan, termasuk riwayat dan alternatif jadwal
- Pembatalan pemesanan sebelum disetujui
- Penerimaan atau penolakan jadwal alternatif
- Pengelolaan akun: ubah profil, ganti kata sandi, dan hapus akun

### Dashboard admin

- Login admin dan pemeriksaan role (`admin`, `super_admin`)
- Dashboard ringkasan
- CRUD fasilitas dan tarif fasilitas
- Pengelolaan pemesanan: setujui, tolak, tawarkan alternatif jadwal, catat
  pembayaran tunai, selesaikan kunjungan, dan ubah data pemesanan sebelum
  pembayaran
- Penyelesaian otomatis pemesanan lunas setelah tanggal kunjungan
- Laporan pemesanan dengan filter, ekspor PDF, dan ekspor Excel
- Pengaturan kontak publik dan harga snack per porsi
- Manajemen pengguna khusus Super Admin (`/backend/pengguna`)

### REST API mobile

- Autentikasi Sanctum bearer token
- Master data fasilitas aktif beserta tarif
- Pengaturan kontak dan harga snack
- Profil pengunjung, ganti kata sandi, dan hapus akun
- Pemesanan, pembatalan, serta penerimaan/penolakan alternatif jadwal
- Kode berurutan otomatis untuk pemesanan, pembayaran, pengguna, dan fasilitas
- Snapshot harga fasilitas dan snack disimpan pada pemesanan

## Kebutuhan

- PHP 8.3+ sesuai `composer.json` (deployment menggunakan PHP 8.4)
- Composer 2
- MySQL 8 / MariaDB 10.4+
- Node.js 22 + npm untuk build aset Blade/Tailwind

## Menjalankan secara lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Siapkan database MySQL (default `wpl_bogor`), lalu sesuaikan `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wpl_bogor
DB_USERNAME=root
DB_PASSWORD=

SUPER_ADMIN_NAME=admin
SUPER_ADMIN_EMAIL=admin@example.com
SUPER_ADMIN_PASSWORD=ganti-dengan-password-awal
```

`SUPER_ADMIN_PASSWORD` wajib diisi sebelum menjalankan seeder. Harga snack
awal ditentukan melalui seeder (`PengaturanSistemSeeder`) sebesar `0`
(gratis)—tidak melalui `.env` maupun config—dan dapat diubah melalui menu
Pengaturan di dashboard admin.

Jalankan migrasi, seed, build aset, dan server:

```bash
php artisan migrate --seed
npm install
npm run build
php artisan storage:link
php artisan serve
```

### Data contoh

`DatabaseSeeder` memanggil:

1. `FasilitasSeeder` — 5 fasilitas dan tarif Tour Galeri.
2. `PengaturanSistemSeeder` — kontak publik dan harga snack `0`.
3. `PengunjungPemesananSeeder` — 20 pengunjung dan 24 pemesanan dengan status
   beragam (`menunggu_persetujuan`, `menunggu_konfirmasi_alternatif`,
   `disetujui`, `ditolak`, `dibatalkan`, `selesai`) beserta riwayat, alternatif
   jadwal, dan pembayaran.

Semua akun pengunjung contoh memakai domain `@example.com` dan kata sandi
`password`, misalnya `andi.pratama@example.com` / `password`. Seeder ini
idempoten dan hanya ditujukan untuk pengembangan/demo; lepaskan pemanggilannya
dari `DatabaseSeeder` sebelum seeding produksi.

## Alamat penting

| Halaman | URL |
| --- | --- |
| Situs publik pengunjung | `/` |
| Login/registrasi pengunjung | `/masuk`, `/daftar` |
| Pemesanan pengunjung | `/pemesanan` |
| Akun pengunjung | `/akun` |
| Dashboard admin | `/backend` |
| Login admin | `/backend/login` |
| Manajemen pengguna (Super Admin) | `/backend/pengguna` |
| Dokumentasi API interaktif (local) | `/docs/api` |

## Dokumentasi API

Dokumentasi OpenAPI dihasilkan oleh Scramble dari route, controller,
FormRequest, dan API Resource:

- `docs/api/openapi.json` — spesifikasi OpenAPI 3.1
- `docs/api/bruno/` — koleksi request Bruno
- `docs/api/README.md` — daftar endpoint dan panduan penggunaan

Regenerate `openapi.json` setelah mengubah kontrak API:

```bash
php artisan scramble:export
```

## Penjadwal

Command `pemesanan:selesaikan-otomatis` dijadwalkan harian pukul 00:05 melalui
`routes/console.php` dan juga dipicu saat daftar, detail, serta laporan
pemesanan dibuka. Pastikan scheduler Laravel berjalan di server produksi:

```bash
php artisan schedule:work
# atau cron: * * * * * cd /path/ke/wpl_bogor_web && php artisan schedule:run >> /dev/null 2>&1
```

## Testing dan format kode

Test PHPUnit memakai SQLite in-memory sesuai `phpunit.xml`:

```bash
php artisan test --compact
vendor/bin/pint --test
```

## Struktur utama

- `app/Http/Controllers/Web/` — controller situs publik pengunjung
- `app/Http/Controllers/Admin/` — controller dashboard admin
- `app/Http/Controllers/Api/V1/` — controller REST API mobile
- `app/Services/` — logika pemesanan, akun, dan pembayaran
- `app/Models/`, `app/Enums/`, `app/Policies/` — model, status, dan otorisasi
- `docs/api/` — dokumentasi OpenAPI dan Bruno
- `docs/admin-design-system.md` — panduan komponen visual admin
- `docs/diagrams/` — diagram sistem dalam format kode dan hasil render

Panduan deploy produksi, konfigurasi Nginx, dan checklist UAT ada di
[`../DEPLOYMENT.md`](../DEPLOYMENT.md). Ringkasan proyek ada di
[`../README.md`](../README.md).
