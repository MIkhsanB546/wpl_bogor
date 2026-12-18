# WPL Bogor Mobile

Aplikasi Android untuk pengunjung WPL Bogor. Dibuat dengan Flutter dan terhubung
ke REST API Laravel di `wpl_bogor_web`.

## Fitur

- Halaman informasi publik Bogor Library & Gallery untuk pengunjung tanpa akun
- Registrasi dan login pengunjung, wajib saat mengajukan pemesanan
- Beranda fasilitas dan kontak pengelola
- Pengajuan kunjungan kelompok dengan estimasi rincian biaya fasilitas dan snack; jumlah snack otomatis mengikuti jumlah anak dan dapat diubah
- Daftar dan detail pemesanan, termasuk rincian biaya snack
- Konfirmasi atau penolakan jadwal alternatif
- Pembatalan pemesanan sebelum disetujui
- Profil dan ubah data pengunjung
- Tampilan biru yang konsisten di seluruh layar

## Menjalankan

Backend harus berjalan lebih dulu:

```bash
cd ../wpl_bogor_web
php artisan serve
```

Emulator Android memakai `10.0.2.2` untuk mengakses localhost mesin host:

```bash
flutter run
```

Perangkat fisik memakai alamat IP LAN mesin:

```bash
flutter run --dart-define=API_BASE_URL=http://192.168.1.10:8000/api/v1
```

Build APK debug:

```bash
flutter build apk --debug
```

APK debug berada di `build/app/outputs/flutter-apk/app-debug.apk`.

## Build rilis

Build release wajib memakai URL API HTTPS:

```bash
flutter build apk --release \
  --dart-define=API_BASE_URL=https://domain-anda/api/v1

flutter build appbundle --release \
  --dart-define=API_BASE_URL=https://domain-anda/api/v1
```

Hasil:

- `build/app/outputs/flutter-apk/app-release.apk`
- `build/app/outputs/bundle/release/app-release.aab`

### Signing

Konfigurasi signing membaca `android/key.properties`. Jika file tersebut tidak
ada, build release akan memakai debug signing dan tidak siap didistribusikan.

1. Buat keystore:

   ```bash
   mkdir -p android/keystore
   keytool -genkeypair -v \
     -keystore android/keystore/wpl-bogor-release.jks \
     -alias wplbogor \
     -keyalg RSA -keysize 2048 -validity 10000 \
     -dname "CN=WPL Bogor, O=WPL Bogor, L=Kota Bogor, ST=Jawa Barat, C=ID"
   ```

2. Salin `android/key.properties.example` menjadi `android/key.properties`.
3. Isi `storePassword`, `keyPassword`, `keyAlias`, dan `storeFile`.
4. Jangan commit keystore maupun `key.properties`.

Verifikasi signature:

```bash
apksigner verify --print-certs build/app/outputs/flutter-apk/app-release.apk
```

## Pemeriksaan

```bash
flutter analyze
flutter test
```

## Catatan

- Application ID: `id.bogor.wplbogor`
- Nama aplikasi: `WPL Bogor`
- HTTP cleartext hanya diizinkan pada manifest `debug` dan `profile`.
  Build release menolak koneksi HTTP biasa; gunakan HTTPS untuk produksi.
- URL API ditanam saat build melalui `--dart-define=API_BASE_URL=...`.
- Harga snack dibaca dari API `/api/v1/pengaturan/kontak` dan disimpan sebagai snapshot saat pemesanan dibuat. Nilai awalnya diisi seeder sebesar `0` (gratis) dan dapat diubah admin melalui dashboard; tidak diatur lewat `.env` atau config.
- Profil pengunjung dapat mengubah nama, email, dan nomor telepon. Perubahan email memerlukan kata sandi saat ini.
- Ganti kata sandi dan hapus akun tersedia di menu Profil aplikasi mobile dan situs web pengunjung.
- Panduan deploy lengkap ada di `../DEPLOYMENT.md`.
