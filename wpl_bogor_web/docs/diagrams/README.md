# Diagram Sistem Informasi WPL Bogor

Kumpulan diagram untuk dokumentasi aplikasi WPL Bogor. Semua diagram dibuat
sebagai *diagram-as-code* agar label, relasi, dan kardinalitas dapat diperiksa
dan dirender ulang secara konsisten.

Gaya yang dipakai: hitam putih, tanpa bayangan atau gradasi, garis tegas, dan
font `Liberation Sans`.

## Struktur

```
docs/diagrams/
├── sumber/     # sumber diagram PlantUML (.puml)
├── render/     # hasil render .svg dan .png 300 DPI
├── AUDIT.md    # ringkasan audit dan perbaikan diagram
└── README.md
```

## Daftar diagram

### Basis data

| Diagram | Sumber | Hasil | Keterangan |
| --- | --- | --- | --- |
| ERD | `sumber/erd.puml` | `render/erd.svg`, `.png` | Notasi Chen: persegi = entitas, elips = atribut, belah ketupat = relasi; atribut kunci digarisbawahi dan seluruh atribut bisnis ditampilkan dengan penanda PK/FK/unique/nullable; kardinalitas ditulis sebagai teks `1`, `0..1`, `N`/`M`. |
| LRS | `sumber/lrs.puml` | `render/lrs.svg`, `.png` | Seluruh kolom tabel bisnis, tipe data, PK/FK/unique/nullable, serta relasi berpanah antarentitas dengan kardinalitas berupa teks `1`, `0..1`, `N`/`M`. |

ERD dan LRS ditulis sebagai sumber PlantUML mandiri (tanpa `!include`) agar
dapat disalin langsung ke draw.io. Keduanya memuat seluruh atribut tabel
bisnis, bukan hanya primary/foreign key. Tata letak dirender oleh PlantUML;
di draw.io diagram hasil impor dapat dipindahkan dan disunting sebagai objek
draw.io biasa. ERD memakai `allowmixing` agar persegi (`rectangle`), elips
(`usecase`), dan belah ketupat (`<>`) dapat tampil bersama.

Konverter PlantUML draw.io memetakan belah ketupat `<>` menjadi objek
rhombus, tetapi belum mendukung teks di dalam rhombus tersebut. Karena itu nama
relasi pada ERD diletakkan pada sisi garis yang menuju belah ketupat. Atribut
kunci memakai garis bawah karakter (combining low line) sekaligus penanda
`(PK)` agar garis bawah tetap terlihat setelah dikonversi ke draw.io.

Tabel yang dicakup: `users`, `fasilitas`, `tarif_fasilitas`,
`pengaturan_sistem`, `kode_sequence`, `pemesanan`, `pemesanan_fasilitas`,
`riwayat_pemesanan`, `alternatif_jadwal`, dan `pembayaran`.

Primary key tabel bisnis memakai nama tabel, bukan `id` generik: `id_user`,
`id_fasilitas`, `id_tarif_fasilitas`, `id_pengaturan_sistem`, `prefix` pada
`kode_sequence`, `id_pemesanan`, `id_pemesanan_fasilitas`,
`id_riwayat_pemesanan`, `id_alternatif_jadwal`, dan `id_pembayaran`. Foreign
key tetap memakai nama relasi seperti `pengguna_id`, `pemesanan_id`, dan
`fasilitas_id`.

Tabel infrastruktur framework (`sessions`, `cache`, `jobs`,
`personal_access_tokens`) tidak digambarkan karena bukan entitas bisnis.
`users` memakai *soft delete* melalui kolom `deleted_at`; penghapusan akun juga
menganonimkan data pribadi dan mencabut token/sesi.

### Mengimpor diagram ke draw.io

1. Buka draw.io, lalu pilih **Arrange > Insert > Advanced > PlantUML**
   (atau **+ > Advanced > PlantUML**).
2. Pada dialog PlantUML, pilih opsi **Diagram** agar hasilnya dapat disunting
   sebagai bentuk draw.io, bukan gambar statis.
3. Salin seluruh isi berkas sumber mandiri (ERD, LRS, atau diagram kelas model
   basis data sederhana), tempel ke kotak teks, lalu klik **Insert**.
4. Setelah masuk kanvas, klik ikon pensil pada kontainer PlantUML untuk
   mengubah kode, atau pindahkan dan sunting objek di dalamnya secara langsung.

Berkas ERD, LRS, dan diagram kelas model basis data sederhana sengaja tidak
memakai `!include` karena impor PlantUML di draw.io tidak membaca berkas gaya
terpisah. Gaya yang diperlukan sudah ditulis di masing-masing berkas.

PlantUML di draw.io adalah implementasi parsial yang berjalan di browser, bukan
renderer PlantUML resmi. Tata letak, `skinparam linetype ortho`, jarak node,
gaya package, `legend`, dan sebagian direktif lain dapat diabaikan atau
dirender berbeda, sehingga posisi kotak dan garis tidak identik dengan hasil
`render/`. Untuk diagram kelas model basis data sederhana, `hide circle` sudah
ditulis langsung di berkas agar ikon kelas tidak tampil, dan stereotype
`<<entity>>` dihapus agar nama kelas hanya berupa nama tabel.

### Use case

| Diagram | Sumber | Keterangan |
| --- | --- | --- |
| Use case umum | `sumber/use-case.puml` | Gambaran aktor dan kelompok use case utama. |
| Use case pengunjung | `sumber/use-case-pengunjung.puml` | Registrasi, login, pemesanan, alternatif jadwal, dan pengelolaan akun. |
| Use case admin | `sumber/use-case-admin.puml` | Operasional admin, pengelolaan pengguna oleh Super Admin, dan proses otomatis oleh Sistem. |

Aktor yang dipakai sesuai route dan middleware: `Pengunjung`, `Admin`,
`Super Admin` (spesialisasi `Admin`), dan `Sistem`. Relasi `«include»` dan
`«extend»` hanya dipakai bila perilakunya benar-benar opsional atau selalu
terpanggil.

### Activity diagram

Setiap berkas menggambarkan satu proses dengan tepat satu *initial node* dan
satu *activity final node*. Alur memakai *swimlane* hanya untuk pihak yang
benar-benar terlibat: aksi aktor berada di lane aktor (misalnya `Pengunjung`,
`Admin`, atau `Super Admin`), sedangkan pemrosesan, validasi, dan penyimpanan
berada di lane `Sistem`. Lane `Penjadwal` dipakai pada proses otomatis.
Perpindahan lane hanya terjadi pada blok tanggung jawab, bukan setiap langkah.
Percabangan memakai decision dengan guard; cabang yang bertemu kembali melewati
merge. Aksi CRUD memakai `switch` pada lane aktor dan `switch` pasangannya pada
lane `Sistem`, sehingga setiap aksi tetap terbaca sebagai satu alur.

| Berkas | Alur |
| --- | --- |
| `activity-01-registrasi` | Registrasi pengunjung dan login otomatis. |
| `activity-02-login-pengunjung` | Login pengunjung, termasuk penolakan akun nonpengunjung. |
| `activity-03-login-admin` | Login admin dan pemeriksaan role. |
| `activity-04-logout` | Logout sesi web dan penghapusan token API. |
| `activity-05-pengajuan-pemesanan` | Validasi berlapis dan penyimpanan pemesanan baru. |
| `activity-06-pembatalan` | Pembatalan pemesanan beserta penolakan alternatif terbuka. |
| `activity-07-konfirmasi-alternatif` | Menerima satu tanggal atau menolak semua alternatif. |
| `activity-08-persetujuan-pemesanan` | Persetujuan admin dan penandaan lunas untuk total nol. |
| `activity-09-penolakan-pemesanan` | Penolakan pemesanan dengan alasan wajib. |
| `activity-10-penawaran-alternatif` | Penawaran satu atau beberapa tanggal alternatif. |
| `activity-11-pembayaran` | Pencatatan pembayaran tunai dan status lunas. |
| `activity-12-penyelesaian-manual` | Penyelesaian setelah tanggal kunjungan tiba. |
| `activity-13-penyelesaian-otomatis` | Perulangan penyelesaian oleh scheduler. |
| `activity-14-ubah-profil` | Ubah profil dengan konfirmasi kata sandi bila email berubah. |
| `activity-15-ganti-kata-sandi` | Ganti kata sandi dan cabut token lain. |
| `activity-16-hapus-akun` | Hapus akun dengan pemeriksaan pemesanan aktif. |
| `activity-17-kelola-fasilitas` | Tambah, ubah, dan hapus fasilitas. |
| `activity-18-kelola-tarif-fasilitas` | Tambah, ubah, dan hapus tarif pada fasilitas. |
| `activity-19-kelola-pengguna` | Tambah, ubah, dan ubah status pengguna oleh Super Admin. |
| `activity-20-laporan` | Tampilan laporan dan ekspor PDF/Excel. |
| `activity-21-kelola-pengaturan-sistem` | Ubah kontak dan harga snack. |

### Sequence diagram

Seluruh sequence diagram memakai penamaan BCE tradisional: halaman atau titik
masuk (boundary), controller/service (control), dan model domain (entity)
ditulis sebagai nama participant biasa tanpa label `«boundary»`, `«control»`,
atau `«entity»`. Tidak ada participant `Database`; akses data dinyatakan
melalui entity. Footbox di bawah diagram disembunyikan dengan `hide footbox`
agar simbol aktor dan objek hanya tampil sekali di bagian atas. Pesan balasan
memakai garis putus-putus, dan `alt`/`opt`/`loop` dipakai untuk cabang
validasi, keputusan, serta perulangan.

| Berkas | Skenario |
| --- | --- |
| `sequence-01-registrasi` | Registrasi web dan catatan perbedaan alur API. |
| `sequence-02-login-pengunjung` | Login pengunjung web/API. |
| `sequence-03-login-admin` | Login admin dan pemeriksaan role. |
| `sequence-04-logout` | Logout web, admin, dan API. |
| `sequence-05-pengajuan-pemesanan` | Penyimpanan pemesanan dan rincian fasilitas. |
| `sequence-06-pembatalan` | Pembatalan dan penolakan alternatif terbuka. |
| `sequence-07-konfirmasi-alternatif` | Penerimaan atau penolakan alternatif jadwal. |
| `sequence-08-persetujuan-pemesanan` | Persetujuan dan penandaan lunas total nol. |
| `sequence-09-penolakan-pemesanan` | Penolakan dengan alasan. |
| `sequence-10-penawaran-alternatif` | Penawaran tanggal alternatif. |
| `sequence-11-pembayaran` | Pencatatan pembayaran dan status lunas. |
| `sequence-12-penyelesaian-manual` | Penyelesaian manual oleh admin. |
| `sequence-13-penyelesaian-otomatis` | Penyelesaian massal oleh scheduler. |
| `sequence-14-ubah-profil` | Ubah profil pengunjung. |
| `sequence-15-ganti-kata-sandi` | Ganti kata sandi dan cabut token lain. |
| `sequence-16-hapus-akun` | Hapus akun dan anonimisasi data. |
| `sequence-17-kelola-fasilitas` | Tambah, ubah, dan hapus fasilitas. |
| `sequence-18-kelola-tarif-fasilitas` | Tambah, ubah, dan hapus tarif. |
| `sequence-19-kelola-pengguna` | Tambah, ubah, dan ubah status pengguna. |
| `sequence-20-tampilan-laporan` | Tampilan laporan beserta ringkasan. |
| `sequence-21-ekspor-pdf` | Ekspor laporan ke PDF. |
| `sequence-22-ekspor-excel` | Ekspor laporan ke Excel. |
| `sequence-23-kelola-pengaturan-sistem` | Tampilan dan penyimpanan pengaturan sistem. |
| `sequence-24-pemesanan-kunjungan-baru` | Pemesanan kunjungan baru: buka form, isi data, simpan pemesanan, rincian fasilitas, dan riwayat awal. |

### Class diagram

Class diagram dipecah menjadi lima view agar tetap terbaca:

| Diagram | Sumber | Cakupan |
| --- | --- | --- |
| Model basis data sederhana | `sumber/class-diagram-database-simplified.puml` | Hanya tabel basis data yang memiliki relasi; nama kelas = nama tabel, operasi = method controller pengelola tabel; tanpa service, controller, enum, atau kelas utilitas. |
| Model domain dan layanan | `sumber/class-diagram.puml` | Model Eloquent, enum, service, dan utilitas kode. |
| Controller Web | `sumber/class-diagram-controller-web.puml` | `BerandaController`, `AuthController`, `AkunController`, `PemesananSayaController`. |
| Controller Admin | `sumber/class-diagram-controller-admin.puml` | 8 controller area admin. |
| Controller API V1 | `sumber/class-diagram-controller-api.puml` | 5 controller API mobile. |

Diagram model basis data sederhana memakai nama tabel sebagai nama kelas:
`users`, `pemesanan`, `pemesanan_fasilitas`, `fasilitas`, `tarif_fasilitas`,
`pembayaran`, `riwayat_pemesanan`, dan `alternatif_jadwal`. Nama kelas
ditampilkan polos tanpa stereotype dan tanpa ikon kelas. Atribut adalah kolom
tabel, sedangkan operasi adalah method controller yang mengelola tabel
tersebut (CRUD dan transisi status); untuk tabel rincian/riwayat, operasi
mengikuti method controller pemicunya. `pengaturan_sistem` tidak ditampilkan
karena tidak memiliki relasi foreign key.

Setiap class memakai tiga kompartemen (nama, atribut, operasi) dengan
visibility `+`, `-`, atau `#`. Controller dan service pada kode aslinya
*stateless*; kompartemen atributnya sengaja dibiarkan kosong dan dependensi
ditampilkan sebagai relasi, bukan atribut rekaan. Pada diagram domain,
ketergantungan service ke banyak model diringkas sebagai `note` agar garis
dependensi tidak memotong kotak kelas. Multiplicity ditulis pada asosiasi
domain, termasuk `0..1` pada foreign key yang nullable. Keterangan tambahan
pada diagram controller diletakkan sebagai `legend` di bawah diagram.

## Render ulang

Prasyarat:

- Python 3 dan Pillow (untuk metadata 300 DPI pada PNG)
- Java 17 atau lebih baru
- PlantUML jar, misalnya dari
  <https://github.com/plantuml/plantuml/releases>

Jalankan dari akar proyek backend:

```bash
PLANTUML_JAR=/path/ke/plantuml.jar scripts/render-diagrams.sh
```

Bila `PLANTUML_JAR` tidak diisi, script memakai
`/tmp/opencode/diagram-tools/plantuml.jar`. Jika jar tersebut tidak ada tetapi
perintah `plantuml` tersedia di `PATH`, script memakai perintah tersebut.

Script akan:

1. Merender seluruh `*.puml` dengan PlantUML ke SVG dan PNG 300 DPI.
2. Menyimpan metadata 300 DPI pada semua PNG dan menulis hasil ke
   `docs/diagrams/render/`.

PlantUML dijalankan dengan `PLANTUML_LIMIT_SIZE=12000` agar diagram yang tinggi
tidak terpotong pada batas bawaan 4096 piksel.

## Catatan notasi

- ERD memakai notasi Chen: persegi untuk entitas, elips untuk seluruh atribut
  bisnis, dan belah ketupat untuk relasi. Atribut kunci digarisbawahi dengan
  penanda `(PK)`; atribut lain memuat penanda `(FK)`, `(unique)`, dan
  `(nullable)`. Kardinalitas ditulis sebagai teks `1`, `0..1`, dan `N`/`M` di
  dekat ujung garis relasi; nama relasi diletakkan di samping belah ketupat.
- LRS menampilkan seluruh kolom, tipe data ringkas, dan penanda `(PK)`, `(FK)`,
  `(unique)`, serta `(nullable)`. Garis relasi antarentitas memakai panah dengan
  kardinalitas berupa teks `1`, `0..1`, dan `N`/`M`; tidak ada simbol crow's
  foot. Pemetaan foreign key ke primary key dicantumkan pada keterangan.
- Activity diagram memakai swimlane aktor dan `Sistem`; hanya pihak yang
  terlibat yang dibuatkan lane. Satu berkas = satu proses, dengan satu initial
  node dan satu final node, serta decision/merge yang eksplisit.
- Sequence diagram memakai penamaan BCE tradisional tanpa stereotype dan tanpa
  participant `Database`. Entity yang dipakai adalah model domain yang
  benar-benar ada, dan footbox participant di bawah diagram disembunyikan.
- Class diagram memakai garis ortogonal, tiga kompartemen, visibility, dan
  multiplicity. Relasi konseptual (asosiasi, komposisi, dependensi) tidak
  menyalin mentah ERD.

Lihat `AUDIT.md` untuk ringkasan temuan, perbaikan, dan hasil validasi.
