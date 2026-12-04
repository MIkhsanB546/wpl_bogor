# WPL Bogor Mobile

Aplikasi Android untuk pengunjung WPL Bogor. Dibuat dengan Flutter dan terhubung
ke REST API Laravel di `wpl_bogor_backend`.

## Fitur

- Registrasi dan login pengunjung
- Beranda fasilitas dan kontak pengelola
- Pengajuan kunjungan kelompok
- Daftar dan detail pemesanan
- Konfirmasi atau penolakan jadwal alternatif
- Pembatalan pemesanan sebelum disetujui
- Profil dan ubah data pengunjung

## Menjalankan

Backend harus berjalan lebih dulu:

```bash
cd ../wpl_bogor_backend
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

Build APK:

```bash
flutter build apk --debug
# atau
flutter build apk --release --dart-define=API_BASE_URL=https://domain-anda/api/v1
```

APK debug berada di `build/app/outputs/flutter-apk/app-debug.apk`.

## Pemeriksaan

```bash
flutter analyze
flutter test
```

## Catatan

- Application ID: `id.bogor.wplbogor`
- Nama aplikasi: `WPL Bogor`
- Untuk pengembangan, manifest mengizinkan HTTP cleartext agar dapat terhubung
  ke server lokal. Gunakan HTTPS untuk produksi.
