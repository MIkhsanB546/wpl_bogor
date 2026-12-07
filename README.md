Aplikasi Wisata Pustaka Lokal Bogor (WPL Bogor) adalah aplikasi untuk menjadwalkan WPL di Perpustakaan dan Galeri Kota Bogor.

Aplikasi ini terdiri dari backend Laravel REST API dan aplikasi mobile menggunakan Flutter.

## Struktur

- `wpl_bogor_backend` — Laravel 13, REST API `/api/v1`, dashboard admin Blade, laporan PDF/Excel.
- `wpl_bogor_mobile` — Flutter Android untuk pengunjung, application ID `id.bogor.wplbogor`.

## Menjalankan backend

```bash
cd wpl_bogor_backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Gunakan akun Super Admin dari variabel `SUPER_ADMIN_*` di `.env`.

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

Detail fitur dan perintah build ada di `wpl_bogor_mobile/README.md`.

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
