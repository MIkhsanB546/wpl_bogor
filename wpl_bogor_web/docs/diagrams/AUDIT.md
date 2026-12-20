# Audit dan Perbaikan Diagram

Dokumen ini merangkum audit menyeluruh diagram WPL Bogor: apa yang diperiksa,
kesalahan yang ditemukan, perbaikan yang dilakukan, dan hasil validasi.
Diagram diperbarui mengikuti kode dan skema aktual. Selain diagram, penamaan
primary key tabel bisnis diselaraskan pada migrasi, model, dan kode terkait;
business logic tidak diubah.

## Ruang lingkup dan sumber kebenaran

Audit membandingkan diagram lama dengan:

- migrasi di `database/migrations/` untuk kolom, PK/FK, unique, nullable, dan
  soft delete;
- model di `app/Models/` untuk atribut, cast, relasi, dan trait kode otomatis;
- service di `app/Services/` untuk aturan status pemesanan, pembayaran,
  alternatif jadwal, dan penghapusan akun;
- controller di `app/Http/Controllers/` dan route di `routes/web.php` serta
  `routes/api.php` untuk use case, sequence, dan operasi class diagram;
- request validation di `app/Http/Requests/` untuk aturan input.

Tabel bisnis yang dicakup ada sepuluh: `users`, `fasilitas`,
`tarif_fasilitas`, `pengaturan_sistem`, `kode_sequence`, `pemesanan`,
`pemesanan_fasilitas`, `riwayat_pemesanan`, `alternatif_jadwal`, dan
`pembayaran`. Tabel framework tidak termasuk.

## Temuan dan perbaikan

### 1. ERD dan LRS

Temuan:

- ERD dan LRS sebelumnya dihasilkan sebagai gambar SVG/PNG melalui generator
  Python, sehingga tidak dapat disunting langsung di draw.io.
- ERD lama hanya menampilkan sebagian atribut (terutama PK/FK), belum seluruh
  atribut bisnis setiap tabel.
- ERD dan LRS lama sempat memakai Graphviz; relasi tidak menunjukkan pasangan
  kardinalitas dengan konsisten dan perubahan koordinat sulit dilakukan.

Perbaikan:

- ERD dan LRS sekarang ditulis sebagai sumber PlantUML mandiri:
  `sumber/erd.puml` dan `sumber/lrs.puml`. Keduanya tidak memakai `!include`
  agar dapat disalin langsung ke dialog PlantUML draw.io.
- ERD memakai notasi Chen dengan `allowmixing`: persegi (`rectangle`) untuk
  10 entitas, elips (`usecase`) untuk seluruh 99 atribut bisnis, dan belah
  ketupat (`<>`) untuk 11 relasi. Atribut kunci digarisbawahi dan diberi
  penanda `(PK)`; atribut lain memuat penanda `(FK)`, `(unique)`, dan
  `(nullable)`.
- Kardinalitas ERD ditulis sebagai teks di dekat ujung garis relasi: `1` untuk
  relasi wajib, `0..1` untuk foreign key nullable atau relasi opsional, dan
  `N`/`M` untuk sisi banyak. Relasi `pemesanan` ke `pembayaran` memakai `1`
  dan `0..1` karena `pemesanan_id` unik. Nama relasi ditempatkan di samping
  belah ketupat agar tetap terbaca setelah konversi draw.io.
- LRS menampilkan seluruh kolom tabel bisnis beserta tipe data, penanda `(PK)`,
  `(FK)`, `(unique)`, dan `(nullable)`, serta relasi antarentitas berupa panah
  dengan kardinalitas teks `1`, `0..1`, dan `N`/`M` (tanpa simbol crow's foot).
  Pasangan foreign key ke primary key dan unique komposit
  `pemesanan_fasilitas(pemesanan_id, fasilitas_id)` serta
  `alternatif_jadwal(pemesanan_id, tanggal)` dicatat pada keterangan.
- Primary key setiap tabel bisnis memakai nama tabel: `users.id_user`,
  `fasilitas.id_fasilitas`, `tarif_fasilitas.id_tarif_fasilitas`,
  `pengaturan_sistem.id_pengaturan_sistem`, `pemesanan.id_pemesanan`,
  `pemesanan_fasilitas.id_pemesanan_fasilitas`,
  `riwayat_pemesanan.id_riwayat_pemesanan`,
  `alternatif_jadwal.id_alternatif_jadwal`, dan `pembayaran.id_pembayaran`.
  Foreign key tetap memakai nama relasi seperti `pengguna_id` dan
  `pemesanan_id`.
- `pengaturan_sistem` dan `kode_sequence` digambar sebagai entitas/tabel
  berdiri sendiri karena tidak memiliki foreign key.
- Generator Python lama (`erd-chen.py`, `lrs.py`, `_svgkit.py`) beserta output
  `erd-chen.*` dihapus; output baru bernama `erd.*` dan `lrs.*`.

### 2. Use case

Temuan:

- Use case lama memakai catatan dengan garis putus-putus panjang ke sudut
  diagram sehingga sulit dibaca.
- Beberapa perilaku yang sudah ada di kode belum tergambar: ubah profil, ganti
  kata sandi, hapus akun, ekspor laporan PDF/Excel, dan pengaturan sistem.
- Batas antara Admin dan Super Admin belum tegas, padahal route pengguna
  dilindungi middleware `role:super_admin`.
- Proses otomatis (`pemesanan:selesaikan-otomatis`) belum menjadi use case
  tersendiri.

Perbaikan:

- Tiga diagram use case ditulis ulang: gambaran umum, area pengunjung, dan area
  admin.
- Aktor disesuaikan dengan kode: Pengunjung, Admin, Super Admin (spesialisasi
  Admin), dan Sistem.
- `«include»` dipakai untuk perilaku yang selalu terpanggil (`Memilih fasilitas
  dan tarif` di pengajuan pemesanan), sedangkan `«extend»` dipakai untuk
  perilaku opsional (`Menolak semua alternatif jadwal`).
- Catatan panjang diganti `legend` agar tidak ada garis penghubung yang
  menyeberangi diagram.
- Use case admin dipecah menjadi aksi nyata: menyetujui, menolak, menawarkan
  alternatif, mencatat pembayaran, menyelesaikan, dan mengekspor laporan.

### 3. Activity diagram

Temuan:

- Diagram lama menggabungkan beberapa proses dalam satu berkas, misalnya login
  pengunjung, login admin, dan logout dalam `activity-02-autentikasi`.
- Beberapa alur memiliki lebih dari satu node akhir atau cabang yang berhenti
  sendiri-sendiri, sehingga sulit dibaca sebagai satu proses.
- Versi antara sempat menghapus swimlane dan hanya menuliskan pembagian
  aktor/sistem pada nama aktivitas, sehingga tanggung jawab tiap pihak kabur.
- Aksi CRUD pada satu diagram belum dipisahkan per aksi, sehingga cabang tambah,
  ubah, dan hapus bercampur.

Perbaikan:

- Activity dipecah menjadi 21 berkas, satu proses per berkas.
- Setiap berkas memiliki tepat satu `start` dan satu `stop`; percabangan
  memakai `if`/`elseif` atau `switch` dengan guard, dan cabang yang bertemu
  kembali melewati merge (PlantUML menampilkan belah ketupat merge).
- Swimlane dikembalikan hanya untuk pihak yang terlibat: aksi pengguna berada
  di lane aktor (`Pengunjung`, `Admin`, atau `Super Admin`), sedangkan validasi,
  perhitungan, penyimpanan, dan penyiapan respons berada di lane `Sistem`.
  Proses terjadwal memakai lane `Penjadwal` dan `Sistem`.
- Perpindahan lane hanya dilakukan pada blok tanggung jawab, bukan pada setiap
  aktivitas, sehingga garis tidak bolak-balik.
- Aksi CRUD memakai `switch` pada lane aktor dan `switch` serupa pada lane
  `Sistem`; setiap aksi tetap bermuara pada satu jalur penutup.
- Proses berulang (penyelesaian otomatis) memakai `while` dengan guard `ya` dan
  jalur keluar menuju aktivitas penutup.
- Activity lama yang digabung dihapus dan diganti penomoran baru 01–21.

### 4. Sequence diagram

Temuan:

- Diagram lama memakai participant `database "Database"`, bukan entity domain,
  dan peran boundary/control/entity tidak konsisten.
- Beberapa skenario digabung dalam satu diagram (login admin dan logout,
  pengelolaan akun, pengelolaan fasilitas dan tarif).
- Skenario API, ubah profil, ganti kata sandi, hapus akun, ekspor laporan, dan
  pengaturan sistem belum tergambar.

Perbaikan:

- Sequence ditulis ulang menjadi 23 diagram, satu skenario utama per diagram.
- Peran BCE ditulis secara tradisional: nama participant halaman/endpoint,
  controller/service, dan model domain tanpa label `«boundary»`, `«control»`,
  atau `«entity»`; participant `Database` dihapus.
- Footbox participant di bawah diagram disembunyikan (`hide footbox`) sehingga
  simbol aktor dan objek hanya tampil sekali di bagian atas.
- Entity yang dipakai adalah model yang benar-benar ada: `User`, `Pemesanan`,
  `PemesananFasilitas`, `Fasilitas`, `TarifFasilitas`, `PengaturanSistem`,
  `Pembayaran`, `RiwayatPemesanan`, dan `AlternatifJadwal`.
- Pesan balasan memakai garis putus-putus. `alt` dipakai untuk cabang validasi
  dan keputusan, `opt` untuk langkah opsional, dan `loop` untuk perulangan.
- Skenario otomatis memakai participant Penjadwal/Scheduler sebagai boundary,
  PemesananService sebagai control, serta Pemesanan/RiwayatPemesanan sebagai
  entity.
- Logout menyertakan entity `User` karena `Auth::logout()` mengakhiri token
  ingat pengguna, bukan hanya sesi. Urutan pesan mengikuti kode:
  `Auth::logout()` lebih dulu, lalu token ingat pengguna diputus, kemudian sesi
  dihapus dan token CSRF diregenerasi.

### 5. Class diagram

Temuan:

- Diagram lama memakai `hide members`, sehingga atribut dan operasi tidak
  tampil; class hanya berupa nama dan garis dependensi.
- Tidak ada visibility `+`, `-`, `#`, sehingga operasi publik dan privat tidak
  dapat dibedakan.
- Terdapat asosiasi ganda `User "1" -- "0..*" Pemesanan` yang ditulis dua kali
  tanpa label peran yang membedakan.
- Multiplicity belum konsisten pada diagram controller.

Perbaikan:

- Empat class diagram ditulis ulang dengan tiga kompartemen: nama, atribut, dan
  operasi.
- Diagram kelas model basis data sederhana ditambahkan sebagai view terpisah.
  Nama kelas memakai nama tabel (`users`, `pemesanan`, `pemesanan_fasilitas`,
  `fasilitas`, `tarif_fasilitas`, `pembayaran`, `riwayat_pemesanan`,
  `alternatif_jadwal`) tanpa stereotype dan tanpa ikon kelas. Atribut memakai
  kolom tabel, sedangkan operasi memakai method controller yang mengelola
  tabel tersebut, termasuk CRUD dan transisi status. Tidak memuat service,
  controller, enum, atau kelas utilitas; `pengaturan_sistem` dikecualikan
  karena tidak memiliki relasi.
- Visibility memakai `+` (publik), `-` (privat), dan `#` (proteksi), sesuai
  method nyata pada model, service, dan controller.
- Asosiasi domain memakai multiplicity sesuai foreign key: `Pemesanan "1" --*
  "0..1" Pembayaran`, `Pemesanan "1" *-- "1..*" PemesananFasilitas`, dan
  `User "0..1" -- "0..*"` untuk `RiwayatPemesanan` serta `Pembayaran` karena
  `pengguna_id`/`dicatat_oleh` nullable. Relasi `Fasilitas` dan
  `TarifFasilitas` ke `PemesananFasilitas` juga memakai `0..1` pada sisi
  referensi karena kedua foreign key-nya nullable.
- Relasi ditulis konseptual (asosiasi, komposisi, dependensi), bukan salinan
  mentah ERD. Enum ditampilkan sebagai tipe atribut.
- Label asosiasi dipendekkan (`konfirmasi`, `pelaku`, `pembayaran`, `rincian`,
  dan sejenisnya) agar tidak menimpa kotak kelas; makna lengkap tetap terbaca
  dari atribut dan konteks relasi.
- Controller dan service yang stateless diberi kompartemen atribut kosong;
  dependensi controller ke service/model ditampilkan sebagai relasi. Pada
  diagram domain, ketergantungan satu service ke banyak model diringkas sebagai
  `note` agar garis dependensi tidak memotong kotak kelas.
- Keterangan hak akses dan throttle pada diagram controller dipindahkan ke
  `legend` di bawah diagram, sehingga tidak ada garis catatan yang menembus
  lifeline/kelas.

### 6. Konsistensi antar-diagram

- Nama entitas dan tabel konsisten: `Pemesanan`, `PemesananFasilitas`,
  `RiwayatPemesanan`, `AlternatifJadwal`, `Pembayaran`, `TarifFasilitas`,
  `PengaturanSistem`, `Fasilitas`, `User`.
- Status yang dipakai adalah status nyata: `menunggu_persetujuan`,
  `menunggu_konfirmasi_alternatif`, `disetujui`, `ditolak`, `dibatalkan`,
  `selesai`, serta `belum_dibayar` dan `lunas`.
- Aturan yang konsisten di activity, sequence, dan use case:
  - persetujuan menandai lunas bila total harga nol;
  - pembayaran hanya untuk status disetujui, belum lunas, total > 0, dan belum
    lewat tanggal kunjungan;
  - penyelesaian manual setelah tanggal kunjungan tiba;
  - penyelesaian otomatis hanya untuk disetujui + lunas + tanggal lewat;
  - konfirmasi alternatif mengubah tanggal dan mengembalikan status ke
    menunggu persetujuan;
  - pembatalan menolak alternatif yang masih terbuka;
  - hapus akun diblokir bila masih ada pemesanan aktif.
- Entity pada sequence sama dengan class pada class diagram; boundary adalah
  halaman/endpoint, control adalah controller/service nyata. Peran tersebut
  tidak diberi label stereotype pada diagram.

## Perubahan struktur berkas

- Activity lama yang digabung dihapus dan diganti 21 berkas baru
  `activity-01` sampai `activity-21`.
- Sequence lama yang digabung dihapus dan diganti 23 berkas baru
  `sequence-01` sampai `sequence-23`.
- ERD/LRS tidak lagi memakai `.dot` maupun generator `.py`; sumbernya sekarang
  `sumber/erd.puml` dan `sumber/lrs.puml` (PlantUML).
- `scripts/render-diagrams.sh` merender seluruh `*.puml` dengan PlantUML ke
  SVG dan PNG 300 DPI, lalu menulis metadata 300 DPI. Script tidak lagi
  memanggil Graphviz, generator Python, atau konversi SVG eksternal.

## Hasil validasi

- Render penuh berhasil tanpa error PlantUML: **55 diagram** terdiri dari
  2 diagram basis data, 3 use case, 21 activity, 24 sequence, dan 5 class.
- Setiap diagram menghasilkan pasangan SVG dan PNG di `docs/diagrams/render/`.
- Seluruh PNG memiliki metadata **300 DPI**. Contoh ukuran:
  - `erd.png` 3549 × 8854;
  - `lrs.png` 3508 × 3614;
  - `class-diagram.png` 3243 × 6415;
  - `class-diagram-database-simplified.png` 3048 × 4376;
  - `sequence-24-pemesanan-kunjungan-baru.png` 3857 × 2463.
- Tidak ada PNG yang terpotong; `PLANTUML_LIMIT_SIZE=12000` dipakai untuk
  diagram tinggi.
- Pemeriksaan visual: tidak ada teks yang bertumpuk dengan garis secara
  material, tidak ada participant `Database`, dan tidak ada activity tanpa
  final node.
- `php artisan test --compact`: **179 test lulus, 631 assertion**.
- `vendor/bin/pint --dirty --format agent`: **lulus**.
- Impor `erd.puml` dan `lrs.puml` melalui konverter PlantUML draw.io berhasil
  tanpa error maupun peringatan, lalu dirender ulang dengan draw.io CLI.
  Hasilnya berupa objek draw.io yang dapat disunting: ERD 146 vertex + 121
  edge, LRS 135 vertex + 11 edge.

## Keterbatasan

- Tata letak PlantUML ditentukan otomatis. Panjang garis dan posisi label
  tertentu masih mengikuti algoritme PlantUML, meskipun arah dan ortogonalitas
  sudah konsisten. Tata letak hasil impor draw.io dapat dipindahkan bebas oleh
  pengguna karena setiap entitas dan relasi menjadi objek draw.io.
- Konverter PlantUML draw.io belum mendukung teks di dalam belah ketupat
  `<>`; karena itu nama relasi ERD ditempatkan di samping belah ketupat pada
  garis relasi. Konverter juga menghapus markup tebal/garis bawah Creole pada
  label elips, sehingga garis bawah atribut kunci memakai combining low line
  dan tetap disertai penanda `(PK)`. Pada impor draw.io, tata letak ERD menjadi
  sangat tinggi karena penempatan otomatis; objek tetap dapat dipindahkan dan
  disunting bebas.
- Activity diagram memakai swimlane, sehingga perpindahan tanggung jawab
  tergambar sebagai perpindahan lane. Perpindahan dibatasi pada blok
  tanggung jawab agar alur tidak bolak-balik.
- LRS memakai tata letak otomatis PlantUML; beberapa garis relasi dapat
  bersilangan atau melewati dekat label, dan posisinya dapat dirapikan setelah
  impor ke draw.io.
- Skenario "kelola" (fasilitas, tarif, pengguna) memakai `alt` untuk beberapa
  aksi CRUD dalam satu diagram karena merupakan satu kelompok pengelolaan.
  Aksi-aksi tersebut tetap ditulis sebagai cabang yang jelas.
- Class diagram controller menampilkan kompartemen atribut kosong karena
  controller di kode memang tidak menyimpan state; dependensi ditampilkan
  sebagai relasi.
- Tabel framework tidak digambarkan karena bukan entitas bisnis.
