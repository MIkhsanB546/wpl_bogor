# Panduan Deploy WPL Bogor

Dokumen ini menjelaskan langkah finalisasi dan deploy backend Laravel serta
aplikasi Android Flutter WPL Bogor.

## 1. Prasyarat Server

- PHP 8.3+ sesuai `composer.json` (disarankan 8.4) dengan ekstensi: `bcmath`,
  `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`,
  `pdo_mysql`, `tokenizer`, `xml`, `zip`
- Composer 2
- MySQL 8 / MariaDB 10.4+
- Nginx + PHP-FPM
- Node.js 22 + npm (untuk build aset Blade/Tailwind)
- HTTPS aktif (wajib untuk produksi)

## 2. Deploy Backend

```bash
git clone <repo> wpl_bogor
cd wpl_bogor/wpl_bogor_web

composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Isi `.env` produksi minimal seperti berikut:

```dotenv
APP_NAME="WPL Bogor"
APP_ENV=production
APP_KEY=base64:...
APP_DEBUG=false
APP_URL=https://wplbogor.domain.go.id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wpl_bogor
DB_USERNAME=wpl_bogor
DB_PASSWORD=<password-kuat>

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
SESSION_ENCRYPT=true

LOG_CHANNEL=stack
LOG_LEVEL=warning

SUPER_ADMIN_NAME="Super Admin"
SUPER_ADMIN_EMAIL=admin@wplbogor.domain.go.id
SUPER_ADMIN_PASSWORD=<password-awal-kuat>
```

Catatan:

- `SUPER_ADMIN_PASSWORD` wajib diisi sebelum `db:seed`.
- Ganti password Super Admin setelah login pertama.
- `SESSION_SECURE_COOKIE=true` hanya dipakai jika HTTPS sudah aktif.
- Harga snack awal diisi `PengaturanSistemSeeder` sebesar `0` (gratis), bukan
  dari `.env`/config. Ubah melalui menu **Pengaturan** bila diperlukan.

> **Penting sebelum `db:seed` produksi:** `DatabaseSeeder` saat ini juga
> memanggil `PengunjungPemesananSeeder`, yang membuat 20 pengunjung dan 24
> pemesanan contoh. Lepaskan pemanggilan seeder contoh tersebut dari
> `DatabaseSeeder` sebelum menjalankan `db:seed --force` di produksi agar data
> demo tidak ikut masuk.

Lanjutkan migrasi, seed, dan optimasi:

```bash
php artisan migrate --force
php artisan db:seed --force
npm ci
npm run build
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

Hak akses direktori:

```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
```

### Konfigurasi Nginx

```nginx
server {
    listen 80;
    server_name wplbogor.domain.go.id;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name wplbogor.domain.go.id;

    root /var/www/wpl_bogor/wpl_bogor_web/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/wplbogor.domain.go.id/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/wplbogor.domain.go.id/privkey.pem;

    client_max_body_size 10m;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header Referrer-Policy "strict-origin-when-cross-origin";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### Setelah deploy ulang

```bash
php artisan down --retry=60
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan up
```

## 3. Build Aplikasi Android

### 3.1 Siapkan keystore

Keystore release tidak disimpan di repositori. Jika belum ada:

```bash
cd wpl_bogor_mobile
mkdir -p android/keystore
keytool -genkeypair -v \
  -keystore android/keystore/wpl-bogor-release.jks \
  -alias wplbogor \
  -keyalg RSA -keysize 2048 -validity 10000 \
  -dname "CN=WPL Bogor, O=WPL Bogor, L=Kota Bogor, ST=Jawa Barat, C=ID"
```

Salin `android/key.properties.example` menjadi `android/key.properties`, lalu
isi `storePassword`, `keyPassword`, `keyAlias`, dan `storeFile`.

> Simpan keystore dan password di tempat aman. Kehilangan keystore berarti
> aplikasi tidak bisa diperbarui di Play Store dengan identitas yang sama.

### 3.2 Build APK dan App Bundle

Ganti URL API dengan domain produksi:

```bash
flutter pub get
flutter analyze
flutter test

flutter build apk --release \
  --dart-define=API_BASE_URL=https://wplbogor.domain.go.id/api/v1

flutter build appbundle --release \
  --dart-define=API_BASE_URL=https://wplbogor.domain.go.id/api/v1
```

Hasil build:

- `build/app/outputs/flutter-apk/app-release.apk`
- `build/app/outputs/bundle/release/app-release.aab`

Verifikasi signature:

```bash
apksigner verify --print-certs build/app/outputs/flutter-apk/app-release.apk
```

### 3.3 Naikkan versi

Ubah `version` di `pubspec.yaml`, misalnya `1.0.1+2`:

- angka sebelum `+` = `versionName` yang terlihat pengguna
- angka setelah `+` = `versionCode` yang harus selalu naik

## 4. Checklist UAT

Backend, admin, dan situs publik:

- [ ] Login Super Admin dan Admin berhasil
- [ ] CRUD fasilitas dan tarif berjalan
- [ ] Manajemen pengguna oleh Super Admin: tambah, ubah, dan ubah status pengguna berjalan; minimal satu Super Admin aktif tetap terjaga
- [ ] Kode berurutan otomatis untuk pemesanan, pembayaran, pengguna, dan fasilitas terbentuk
- [ ] Pengaturan kontak dan harga snack (termasuk nilai `0` = gratis) tersimpan dan tampil di API `/api/v1/pengaturan/kontak`
- [ ] Pengajuan pemesanan kelompok tersimpan dengan snapshot harga fasilitas dan snack
- [ ] Admin dapat mengubah data pemesanan sebelum pembayaran dan perubahan tercatat di riwayat
- [ ] Setujui, tolak, dan tawarkan alternatif jadwal berjalan
- [ ] Penerimaan alternatif oleh pengunjung mengembalikan status ke menunggu persetujuan
- [ ] Pembayaran tunai tercatat dan status pembayaran berubah
- [ ] Pemesanan biaya nol otomatis lunas saat disetujui
- [ ] Penyelesaian kunjungan hanya bisa pada/setelah tanggal kunjungan
- [ ] Situs publik pengunjung: registrasi, login, pengajuan pemesanan, daftar/detail, pembatalan, dan penerimaan/penolakan alternatif berjalan
- [ ] Akun pengunjung: ubah profil, ganti kata sandi, dan hapus akun berjalan; data dianonimisasi, token/sesi dicabut, dan penghapusan ditolak bila masih ada pemesanan aktif
- [ ] Laporan PDF dan Excel terunduh dengan filter yang benar
- [ ] Riwayat perubahan status dan perubahan data tercatat

Aplikasi Android:

- [ ] Register dan login pengunjung
- [ ] Beranda menampilkan fasilitas dan kontak
- [ ] Form pengajuan menampilkan estimasi rincian biaya fasilitas dan snack; jumlah snack otomatis mengikuti jumlah anak dan dapat diubah
- [ ] Daftar pemesanan, filter status, dan muat lebih banyak
- [ ] Detail pemesanan menampilkan alternatif, rincian biaya snack, pembayaran, dan riwayat
- [ ] Terima/tolak alternatif jadwal
- [ ] Pembatalan sebelum disetujui
- [ ] Ubah profil (termasuk email), ganti kata sandi, hapus akun, dan logout
- [ ] Tautan WhatsApp/email/Instagram membuka aplikasi yang sesuai
- [ ] APK release terpasang dan terhubung ke API HTTPS

## 5. Operasional

- Backup database harian: `mysqldump`, simpan minimal 14 hari.
- Backup folder `storage/app` jika ada unggahan berkas.
- Ganti data kontak bawaan seeder (email, nomor WhatsApp, dan akun Instagram contoh) serta harga snack (`0`/gratis dari seeder) melalui menu Pengaturan sebelum go-live.
- Pantau `storage/logs/laravel.log` dan log Nginx.
- Perbarui dependensi Composer/Flutter secara berkala di lingkungan uji.
- Jangan pernah mengaktifkan `APP_DEBUG=true` di produksi.
- Jangan mengaktifkan kembali `usesCleartextTraffic` pada build release.
