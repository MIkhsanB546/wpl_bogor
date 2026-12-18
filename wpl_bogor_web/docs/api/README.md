# API WPL Bogor — Dokumentasi & Bruno

Dokumentasi OpenAPI dihasilkan otomatis oleh [Scramble](https://scramble.dedoc.co)
dari route, controller, FormRequest, dan API Resource Laravel.

## Berkas

| Berkas | Fungsi |
| --- | --- |
| `openapi.json` | Spesifikasi OpenAPI 3.1 untuk diimpor ke Bruno atau tool lain. |
| `bruno/bruno.json` | Konfigurasi collection Bruno `WPL Bogor API`. |
| `bruno/collection.bru` | Auth bearer level collection memakai variabel `{{token}}`. |
| `bruno/environments/Local.bru` | Environment `Local` berisi `baseUrl`, `token`, dan ID contoh. |
| `bruno/Auth/`, `bruno/Fasilitas/`, dll. | Request siap pakai per domain. |

## Membuka collection

1. Buka Bruno, lalu **Open Collection** dan pilih folder `docs/api/bruno`.
2. Pilih environment **Local** di pojok kanan atas.
3. Request yang butuh login memakai auth bearer dari collection secara
   otomatis (`auth: inherit`). Endpoint publik memakai `auth: none`.

Alternatif: impor `docs/api/openapi.json` melalui **Import → OpenAPI** bila
ingin membuat collection baru dari spesifikasi. Spesifikasi menandai endpoint
publik dengan `security: []`.

## Menyiapkan token

1. Jalankan backend: `php artisan serve`.
2. Jalankan request **Auth → Registrasi pengunjung** atau **Auth → Login
   pengunjung**. Gunakan email dan kata sandi contoh, bukan akun sungguhan.
   Jika database lokal diisi dengan `php artisan migrate --seed`, tersedia
   akun contoh dari `PengunjungPemesananSeeder`, misalnya
   `andi.pratama@example.com` dengan kata sandi `password`.
3. Salin nilai `data.token` dari respons.
4. Buka environment **Local**, isi variabel secret `token`, lalu simpan.
   Nilai secret tidak ditulis ke berkas environment.

Untuk request detail/batal/alternatif, isi variabel `pemesanan` dan
`alternatif` dengan ID milik akun yang sedang dipakai. Nilai contoh `1` hanya
placeholder.

Jangan pernah menyimpan token asli, kata sandi, atau data pengguna sungguhan
di dalam collection atau berkas yang di-commit.

## Endpoint yang didokumentasikan

| Method | Path | Auth | Ringkasan |
| --- | --- | --- | --- |
| POST | `/auth/register` | Publik (throttle 5/menit) | Registrasi pengunjung dan penerbitan token. |
| POST | `/auth/login` | Publik (throttle 5/menit) | Login pengunjung dan penerbitan token. |
| POST | `/auth/logout` | Bearer | Hapus token yang sedang dipakai. |
| GET | `/fasilitas` | Publik | Fasilitas aktif beserta tarif aktif. |
| GET | `/pengaturan/kontak` | Publik | Kontak publik dan harga snack. |
| GET | `/profil` | Bearer | Profil pengguna yang sedang login. |
| PUT | `/profil` | Bearer | Ubah nama, email, dan nomor telepon; perubahan email wajib `current_password`. |
| PUT | `/profil/kata-sandi` | Bearer | Ubah kata sandi dan cabut token lain. |
| DELETE | `/profil` | Bearer | Hapus akun (soft delete + anonimisasi) dengan konfirmasi kata sandi. |
| GET | `/pemesanan` | Bearer | Daftar pemesanan milik pengguna (paginasi 10). |
| POST | `/pemesanan` | Bearer | Buat pemesanan baru. |
| GET | `/pemesanan/{pemesanan}` | Bearer | Detail pemesanan beserta relasinya. |
| POST | `/pemesanan/{pemesanan}/batalkan` | Bearer | Batalkan sebelum disetujui. |
| POST | `/pemesanan/{pemesanan}/alternatif/{alternatif}/terima` | Bearer | Terima salah satu alternatif jadwal. |
| POST | `/pemesanan/{pemesanan}/alternatif/tolak` | Bearer | Tolak semua alternatif jadwal. |

## Regenerasi

```bash
cd wpl_bogor_web
php artisan scramble:export
```

Perintah tersebut menulis ulang `docs/api/openapi.json` sesuai
`export_path` pada `config/scramble.php`. Request Bruno tidak dibuat ulang
otomatis; sesuaikan manual bila ada endpoint baru.

UI dokumentasi interaktif tersedia di `/docs/api` saat `APP_ENV=local`.
