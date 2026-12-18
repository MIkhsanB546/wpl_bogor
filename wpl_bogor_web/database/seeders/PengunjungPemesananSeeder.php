<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\StatusAlternatif;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Models\Fasilitas;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\PengaturanSistem;
use App\Models\RiwayatPemesanan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PengunjungPemesananSeeder extends Seeder
{
    /**
     * Seed contoh pengunjung dan pemesanan dengan status yang beragam.
     */
    public function run(): void
    {
        if (Fasilitas::query()->where('nama', 'Tour Galeri')->doesntExist()) {
            $this->call(FasilitasSeeder::class);
        }

        if (PengaturanSistem::query()->where('kunci', PengaturanSistem::HARGA_SNACK)->doesntExist()) {
            $this->call(PengaturanSistemSeeder::class);
        }

        DB::transaction(function (): void {
            $admin = User::query()
                ->where('role', Role::SuperAdmin->value)
                ->orderBy('id_user')
                ->first()
                ?? User::query()
                    ->where('role', Role::Admin->value)
                    ->orderBy('id_user')
                    ->first();

            $pengunjung = $this->siapkanPengunjung();
            $fasilitas = Fasilitas::query()->with('tarif')->get()->keyBy('nama');
            $hargaSnack = PengaturanSistem::hargaSnack();

            foreach ($this->daftarPemesanan() as $data) {
                $this->buatPemesanan($data, $pengunjung, $fasilitas->all(), $admin, $hargaSnack);
            }
        });
    }

    /**
     * @return array<int, User>
     */
    private function siapkanPengunjung(): array
    {
        $daftar = [
            ['nama' => 'Andi Pratama', 'email' => 'andi.pratama@example.com', 'nomor_telepon' => '081234560001'],
            ['nama' => 'Sarah Amelia', 'email' => 'sarah.amelia@example.com', 'nomor_telepon' => '081234560002'],
            ['nama' => 'Budi Santoso', 'email' => 'budi.santoso@example.com', 'nomor_telepon' => '081234560003'],
            ['nama' => 'Siti Rahmawati', 'email' => 'siti.rahmawati@example.com', 'nomor_telepon' => '081234560004'],
            ['nama' => 'Dewi Lestari', 'email' => 'dewi.lestari@example.com', 'nomor_telepon' => '081234560005'],
            ['nama' => 'Rizky Ramadhan', 'email' => 'rizky.ramadhan@example.com', 'nomor_telepon' => '081234560006'],
            ['nama' => 'Nadia Putri', 'email' => 'nadia.putri@example.com', 'nomor_telepon' => '081234560007'],
            ['nama' => 'Agus Setiawan', 'email' => 'agus.setiawan@example.com', 'nomor_telepon' => '081234560008'],
            ['nama' => 'Fitri Handayani', 'email' => 'fitri.handayani@example.com', 'nomor_telepon' => '081234560009'],
            ['nama' => 'Dimas Prayoga', 'email' => 'dimas.prayoga@example.com', 'nomor_telepon' => '081234560010'],
            ['nama' => 'Rina Marlina', 'email' => 'rina.marlina@example.com', 'nomor_telepon' => '081234560011'],
            ['nama' => 'Fajar Nugroho', 'email' => 'fajar.nugroho@example.com', 'nomor_telepon' => '081234560012'],
            ['nama' => 'Maya Sari', 'email' => 'maya.sari@example.com', 'nomor_telepon' => '081234560013'],
            ['nama' => 'Hendra Wijaya', 'email' => 'hendra.wijaya@example.com', 'nomor_telepon' => '081234560014'],
            ['nama' => 'Intan Permata', 'email' => 'intan.permata@example.com', 'nomor_telepon' => '081234560015'],
            ['nama' => 'Yoga Prasetyo', 'email' => 'yoga.prasetyo@example.com', 'nomor_telepon' => '081234560016'],
            ['nama' => 'Larasati Wibowo', 'email' => 'larasati.wibowo@example.com', 'nomor_telepon' => '081234560017'],
            ['nama' => 'Doni Saputra', 'email' => 'doni.saputra@example.com', 'nomor_telepon' => '081234560018'],
            ['nama' => 'Putri Ayu Lestari', 'email' => 'putri.ayu@example.com', 'nomor_telepon' => '081234560019'],
            ['nama' => 'Bayu Firmansyah', 'email' => 'bayu.firmansyah@example.com', 'nomor_telepon' => '081234560020'],
        ];

        $hasil = [];

        foreach ($daftar as $data) {
            $user = User::firstOrNew(['email' => $data['email']]);
            $user->nama = $data['nama'];
            $user->nomor_telepon = $data['nomor_telepon'];
            $user->password = 'password';
            $user->role = Role::Pengunjung;
            $user->aktif = true;
            $user->save();

            $hasil[] = $user;
        }

        return $hasil;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function daftarPemesanan(): array
    {
        return [
            [
                'pengunjung' => 0,
                'nama_kelompok' => 'Keluarga Andi Pratama',
                'jenis_kelompok' => 'Keluarga',
                'tanggal_kunjungan' => -21,
                'jumlah_anak' => 4,
                'jumlah_dewasa' => 6,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Ruang Anak'],
                ],
                'catatan' => 'Kunjungan keluarga besar ke Galeri Bogor.',
                'status' => StatusPemesanan::Selesai,
                'status_pembayaran' => StatusPembayaran::Lunas,
                'dibayar' => -24,
            ],
            [
                'pengunjung' => 1,
                'nama_kelompok' => 'Kelas 5A SD Tunas Harapan',
                'jenis_kelompok' => 'Sekolah',
                'tanggal_kunjungan' => -14,
                'jumlah_anak' => 22,
                'jumlah_dewasa' => 3,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Ruang Anak'],
                ],
                'catatan' => 'Kegiatan belajar di luar kelas dengan pendamping guru.',
                'status' => StatusPemesanan::Selesai,
                'status_pembayaran' => StatusPembayaran::Lunas,
                'dibayar' => -17,
            ],
            [
                'pengunjung' => 2,
                'nama_kelompok' => 'Komunitas Pecinta Buku Bogor',
                'jenis_kelompok' => 'Komunitas',
                'tanggal_kunjungan' => -9,
                'jumlah_anak' => 0,
                'jumlah_dewasa' => 18,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Dengan Pemandu'],
                    ['nama' => 'Ruang Baca'],
                ],
                'catatan' => 'Diskusi bulanan buku sejarah dan tur koleksi.',
                'status' => StatusPemesanan::Selesai,
                'status_pembayaran' => StatusPembayaran::Lunas,
                'dibayar' => -10,
            ],
            [
                'pengunjung' => 3,
                'nama_kelompok' => 'Majelis Taklim Al-Ikhlas',
                'jenis_kelompok' => 'Komunitas',
                'tanggal_kunjungan' => -5,
                'jumlah_anak' => 6,
                'jumlah_dewasa' => 20,
                'fasilitas' => [
                    ['nama' => 'Auditorium'],
                    ['nama' => 'Ruang Anak'],
                ],
                'catatan' => 'Kunjungan santunan dan pengenalan perpustakaan.',
                'status' => StatusPemesanan::Selesai,
                'status_pembayaran' => StatusPembayaran::Lunas,
            ],
            [
                'pengunjung' => 4,
                'nama_kelompok' => 'Keluarga Dewi Lestari',
                'jenis_kelompok' => 'Keluarga',
                'tanggal_kunjungan' => -2,
                'jumlah_anak' => 3,
                'jumlah_dewasa' => 5,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Area Multimedia'],
                ],
                'catatan' => 'Liburan singkat akhir pekan.',
                'status' => StatusPemesanan::Selesai,
                'status_pembayaran' => StatusPembayaran::Lunas,
                'dibayar' => -5,
            ],
            [
                'pengunjung' => 5,
                'nama_kelompok' => 'Tim Riset Kampus Bogor',
                'jenis_kelompok' => 'Kampus',
                'tanggal_kunjungan' => 1,
                'jumlah_anak' => 0,
                'jumlah_dewasa' => 12,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Dengan Pemandu'],
                    ['nama' => 'Ruang Baca'],
                ],
                'catatan' => 'Riset literatur daerah untuk tugas akhir.',
                'status' => StatusPemesanan::Disetujui,
                'status_pembayaran' => StatusPembayaran::Lunas,
                'dibayar' => 0,
            ],
            [
                'pengunjung' => 6,
                'nama_kelompok' => 'Kelas 8B SMP Harapan Bangsa',
                'jenis_kelompok' => 'Sekolah',
                'tanggal_kunjungan' => 2,
                'jumlah_anak' => 18,
                'jumlah_dewasa' => 2,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Ruang Anak'],
                ],
                'catatan' => 'Pembelajaran sejarah lokal dan literasi.',
                'status' => StatusPemesanan::Disetujui,
                'status_pembayaran' => StatusPembayaran::Lunas,
                'dibayar' => -1,
            ],
            [
                'pengunjung' => 7,
                'nama_kelompok' => 'Kantor Kecamatan Bogor Tengah',
                'jenis_kelompok' => 'Kantor',
                'tanggal_kunjungan' => 4,
                'jumlah_anak' => 0,
                'jumlah_dewasa' => 25,
                'fasilitas' => [
                    ['nama' => 'Auditorium'],
                    ['nama' => 'Tour Galeri', 'tarif' => 'Dengan Pemandu'],
                ],
                'catatan' => 'Kunjungan koordinasi program literasi daerah.',
                'status' => StatusPemesanan::Disetujui,
                'status_pembayaran' => StatusPembayaran::Lunas,
                'dibayar' => -2,
            ],
            [
                'pengunjung' => 8,
                'nama_kelompok' => 'Komunitas Ibu-ibu PKK',
                'jenis_kelompok' => 'Komunitas',
                'tanggal_kunjungan' => 6,
                'jumlah_anak' => 5,
                'jumlah_dewasa' => 15,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Ruang Anak'],
                ],
                'catatan' => 'Kegiatan berkebun dan bercerita untuk anak.',
                'status' => StatusPemesanan::Disetujui,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
            ],
            [
                'pengunjung' => 9,
                'nama_kelompok' => 'Ekstrakurikuler Fotografi SMA Negeri 1 Bogor',
                'jenis_kelompok' => 'Sekolah',
                'tanggal_kunjungan' => 9,
                'jumlah_anak' => 16,
                'jumlah_dewasa' => 2,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Area Multimedia'],
                ],
                'catatan' => 'Latihan dokumentasi kegiatan budaya.',
                'status' => StatusPemesanan::Disetujui,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
            ],
            [
                'pengunjung' => 10,
                'nama_kelompok' => 'Keluarga Rina Marlina',
                'jenis_kelompok' => 'Keluarga',
                'tanggal_kunjungan' => 12,
                'jumlah_anak' => 2,
                'jumlah_dewasa' => 4,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Ruang Baca'],
                ],
                'catatan' => 'Kunjungan akhir tahun bersama anak.',
                'status' => StatusPemesanan::Disetujui,
                'status_pembayaran' => StatusPembayaran::Lunas,
                'dibayar' => -3,
            ],
            [
                'pengunjung' => 11,
                'nama_kelompok' => 'Karang Taruna RW 05',
                'jenis_kelompok' => 'Komunitas',
                'tanggal_kunjungan' => 3,
                'jumlah_anak' => 10,
                'jumlah_dewasa' => 8,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Ruang Anak'],
                ],
                'catatan' => 'Agenda kunjungan pemuda dan literasi.',
                'status' => StatusPemesanan::MenungguPersetujuan,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
            ],
            [
                'pengunjung' => 12,
                'nama_kelompok' => 'TK Bunga Melati',
                'jenis_kelompok' => 'Sekolah',
                'tanggal_kunjungan' => 5,
                'jumlah_anak' => 20,
                'jumlah_dewasa' => 4,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Ruang Anak'],
                ],
                'catatan' => 'Pengenalan perpustakaan untuk anak usia dini.',
                'status' => StatusPemesanan::MenungguPersetujuan,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
            ],
            [
                'pengunjung' => 13,
                'nama_kelompok' => 'Kantor Notaris Wijaya & Rekan',
                'jenis_kelompok' => 'Kantor',
                'tanggal_kunjungan' => 8,
                'jumlah_anak' => 0,
                'jumlah_dewasa' => 10,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Dengan Pemandu'],
                    ['nama' => 'Ruang Baca'],
                ],
                'catatan' => 'Kunjungan studi koleksi naskah.',
                'status' => StatusPemesanan::MenungguPersetujuan,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
            ],
            [
                'pengunjung' => 14,
                'nama_kelompok' => 'Keluarga Intan Permata',
                'jenis_kelompok' => 'Keluarga',
                'tanggal_kunjungan' => 12,
                'tanggal_awal' => 7,
                'jumlah_anak' => 2,
                'jumlah_dewasa' => 3,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Ruang Anak'],
                ],
                'catatan' => 'Kunjungan keluarga yang sempat meminta perubahan jadwal.',
                'status' => StatusPemesanan::MenungguPersetujuan,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
                'alternatif' => [
                    ['tanggal' => 12, 'status' => StatusAlternatif::Diterima],
                    ['tanggal' => 14, 'status' => StatusAlternatif::Ditolak],
                ],
                'terima_alternatif' => true,
            ],
            [
                'pengunjung' => 15,
                'nama_kelompok' => 'Komunitas Sepeda Bogor',
                'jenis_kelompok' => 'Komunitas',
                'tanggal_kunjungan' => 7,
                'jumlah_anak' => 0,
                'jumlah_dewasa' => 14,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Dengan Pemandu'],
                    ['nama' => 'Area Multimedia'],
                ],
                'catatan' => 'Kunjungan anggota komunitas setelah bersepeda.',
                'status' => StatusPemesanan::MenungguKonfirmasiAlternatif,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
                'alternatif' => [
                    ['tanggal' => 15, 'status' => StatusAlternatif::Ditawarkan],
                    ['tanggal' => 17, 'status' => StatusAlternatif::Ditawarkan],
                ],
            ],
            [
                'pengunjung' => 16,
                'nama_kelompok' => 'Kelas 4B SD Harapan',
                'jenis_kelompok' => 'Sekolah',
                'tanggal_kunjungan' => 10,
                'jumlah_anak' => 24,
                'jumlah_dewasa' => 3,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Ruang Anak'],
                ],
                'catatan' => 'Kunjungan belajar bertema budaya Sunda.',
                'status' => StatusPemesanan::MenungguKonfirmasiAlternatif,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
                'alternatif' => [
                    ['tanggal' => 16, 'status' => StatusAlternatif::Ditawarkan],
                    ['tanggal' => 18, 'status' => StatusAlternatif::Ditawarkan],
                ],
            ],
            [
                'pengunjung' => 17,
                'nama_kelompok' => 'Keluarga Doni Saputra',
                'jenis_kelompok' => 'Keluarga',
                'tanggal_kunjungan' => 14,
                'jumlah_anak' => 5,
                'jumlah_dewasa' => 7,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Ruang Anak'],
                ],
                'catatan' => 'Rencana kunjungan libur sekolah.',
                'status' => StatusPemesanan::MenungguKonfirmasiAlternatif,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
                'alternatif' => [
                    ['tanggal' => 19, 'status' => StatusAlternatif::Ditawarkan],
                    ['tanggal' => 21, 'status' => StatusAlternatif::Ditawarkan],
                ],
            ],
            [
                'pengunjung' => 18,
                'nama_kelompok' => 'OSIS SMA Harapan',
                'jenis_kelompok' => 'Sekolah',
                'tanggal_kunjungan' => 4,
                'jumlah_anak' => 18,
                'jumlah_dewasa' => 2,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Ruang Baca'],
                ],
                'catatan' => 'Pengajuan kegiatan bakti sosial di perpustakaan.',
                'status' => StatusPemesanan::Ditolak,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
                'catatan_status' => 'Ditolak karena jadwal kegiatan bertabrakan dengan agenda gedung.',
            ],
            [
                'pengunjung' => 19,
                'nama_kelompok' => 'Komunitas Gamer Bogor',
                'jenis_kelompok' => 'Komunitas',
                'tanggal_kunjungan' => 8,
                'jumlah_anak' => 12,
                'jumlah_dewasa' => 2,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Area Multimedia'],
                ],
                'catatan' => 'Rencana diskusi literasi digital.',
                'status' => StatusPemesanan::Ditolak,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
                'catatan_status' => 'Ditolak karena jumlah peserta anak tidak sesuai ketentuan pendamping.',
            ],
            [
                'pengunjung' => 0,
                'nama_kelompok' => 'Reuni Keluarga Besar Pratama',
                'jenis_kelompok' => 'Keluarga',
                'tanggal_kunjungan' => 15,
                'jumlah_anak' => 8,
                'jumlah_dewasa' => 16,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Dengan Pemandu'],
                    ['nama' => 'Auditorium'],
                ],
                'catatan' => 'Acara reuni keluarga dengan pengenalan koleksi.',
                'status' => StatusPemesanan::Ditolak,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
                'catatan_status' => 'Ditolak karena tidak ada pendamping bersertifikat untuk tur.',
            ],
            [
                'pengunjung' => 1,
                'nama_kelompok' => 'Kelas 6A SD Tunas Harapan',
                'jenis_kelompok' => 'Sekolah',
                'tanggal_kunjungan' => 2,
                'jumlah_anak' => 20,
                'jumlah_dewasa' => 2,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Ruang Anak'],
                ],
                'catatan' => 'Dibatalkan karena kegiatan sekolah dijadwalkan ulang.',
                'status' => StatusPemesanan::Dibatalkan,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
                'catatan_status' => 'Dibatalkan oleh pengunjung karena perubahan jadwal sekolah.',
            ],
            [
                'pengunjung' => 2,
                'nama_kelompok' => 'Diskusi Bulanan Komunitas Buku',
                'jenis_kelompok' => 'Komunitas',
                'tanggal_kunjungan' => 6,
                'jumlah_anak' => 0,
                'jumlah_dewasa' => 16,
                'fasilitas' => [
                    ['nama' => 'Ruang Baca'],
                    ['nama' => 'Area Multimedia'],
                ],
                'catatan' => 'Dibatalkan karena agenda komunitas diundur.',
                'status' => StatusPemesanan::Dibatalkan,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
                'catatan_status' => 'Dibatalkan oleh pengunjung karena agenda diundur.',
            ],
            [
                'pengunjung' => 4,
                'nama_kelompok' => 'Kelas 6B SD Tunas Harapan',
                'jenis_kelompok' => 'Sekolah',
                'tanggal_kunjungan' => 13,
                'tanggal_awal' => 13,
                'jumlah_anak' => 22,
                'jumlah_dewasa' => 3,
                'fasilitas' => [
                    ['nama' => 'Tour Galeri', 'tarif' => 'Tanpa Pemandu'],
                    ['nama' => 'Ruang Anak'],
                ],
                'catatan' => 'Dibatalkan setelah admin menawarkan perubahan jadwal.',
                'status' => StatusPemesanan::Dibatalkan,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
                'alternatif' => [
                    ['tanggal' => 16, 'status' => StatusAlternatif::Ditolak],
                    ['tanggal' => 18, 'status' => StatusAlternatif::Ditolak],
                ],
                'batalkan_setelah_alternatif' => true,
                'catatan_status' => 'Dibatalkan oleh pengunjung setelah menerima informasi alternatif jadwal.',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, User>  $pengunjung
     * @param  array<string, Fasilitas>  $fasilitas
     */
    private function buatPemesanan(
        array $data,
        array $pengunjung,
        array $fasilitas,
        ?User $admin,
        int $hargaSnack,
    ): void {
        $user = $pengunjung[$data['pengunjung']];

        if (
            Pemesanan::query()
                ->where('pengguna_id', $user->getKey())
                ->where('nama_kelompok', $data['nama_kelompok'])
                ->exists()
        ) {
            return;
        }

        $jumlahAnak = (int) $data['jumlah_anak'];
        $jumlahDewasa = (int) $data['jumlah_dewasa'];
        $jumlahPeserta = $jumlahAnak + $jumlahDewasa;
        $jumlahSnack = $jumlahAnak;
        $subtotalSnack = $jumlahSnack * $hargaSnack;

        $barisFasilitas = [];
        $totalHarga = $subtotalSnack;

        foreach ($data['fasilitas'] as $item) {
            $fasilitasDipilih = $fasilitas[$item['nama']] ?? null;

            if ($fasilitasDipilih === null) {
                throw new RuntimeException("Fasilitas {$item['nama']} belum tersedia.");
            }

            $tarif = null;

            if (isset($item['tarif'])) {
                $tarif = $fasilitasDipilih->tarif->firstWhere('nama', $item['tarif']);

                if ($tarif === null) {
                    throw new RuntimeException("Tarif {$item['tarif']} untuk {$item['nama']} tidak ditemukan.");
                }
            }

            if ($fasilitasDipilih->tarif->isNotEmpty() && $tarif === null) {
                throw new RuntimeException("Tarif untuk fasilitas {$item['nama']} wajib dipilih.");
            }

            $hargaSatuan = $tarif?->harga ?? 0;
            $subtotal = $tarif !== null ? $hargaSatuan * $jumlahPeserta : 0;
            $totalHarga += $subtotal;

            $barisFasilitas[] = [
                'fasilitas_id' => $fasilitasDipilih->getKey(),
                'nama_fasilitas' => $fasilitasDipilih->nama,
                'tarif_fasilitas_id' => $tarif?->getKey(),
                'nama_tarif' => $tarif?->nama,
                'harga_satuan' => $hargaSatuan,
                'subtotal' => $subtotal,
            ];
        }

        $status = $data['status'];
        $statusPembayaran = $data['status_pembayaran'];
        $tanggalKunjungan = $this->tanggal($data['tanggal_kunjungan']);
        $tanggalAwal = $this->tanggal($data['tanggal_awal'] ?? $data['tanggal_kunjungan']);

        $pemesanan = Pemesanan::create([
            'pengguna_id' => $user->getKey(),
            'nama_kelompok' => $data['nama_kelompok'],
            'jenis_kelompok' => $data['jenis_kelompok'],
            'tanggal_kunjungan' => $tanggalKunjungan->toDateString(),
            'jumlah_anak' => $jumlahAnak,
            'jumlah_dewasa' => $jumlahDewasa,
            'jumlah_peserta' => $jumlahPeserta,
            'jumlah_snack' => $jumlahSnack,
            'harga_snack' => $hargaSnack,
            'subtotal_snack' => $subtotalSnack,
            'catatan' => $data['catatan'] ?? null,
            'status' => $status,
            'status_pembayaran' => $statusPembayaran,
            'dikonfirmasi_oleh' => in_array($status, [StatusPemesanan::Disetujui, StatusPemesanan::Selesai], true)
                ? $admin?->getKey()
                : null,
            'total_harga' => $totalHarga,
        ]);

        $pemesanan->fasilitas()->createMany($barisFasilitas);

        $this->catatRiwayat(
            $pemesanan,
            $user,
            null,
            StatusPemesanan::MenungguPersetujuan,
            'Pemesanan dibuat oleh pengunjung.',
            null,
            $tanggalAwal->toDateString(),
        );

        $this->catatAlternatif($pemesanan, $data, $admin, $tanggalAwal, $tanggalKunjungan);

        if (in_array($status, [StatusPemesanan::Disetujui, StatusPemesanan::Selesai], true)) {
            $lunasOtomatis = $totalHarga === 0 && $statusPembayaran === StatusPembayaran::Lunas;
            $catatanApproval = 'Pemesanan disetujui oleh admin.';

            if ($lunasOtomatis) {
                $catatanApproval .= ' Tidak ada biaya; status pembayaran ditandai lunas otomatis.';
            }

            $this->catatRiwayat(
                $pemesanan,
                $admin,
                StatusPemesanan::MenungguPersetujuan,
                StatusPemesanan::Disetujui,
                $catatanApproval,
                null,
                null,
                StatusPembayaran::BelumDibayar,
                $lunasOtomatis ? StatusPembayaran::Lunas : StatusPembayaran::BelumDibayar,
            );

            if ($statusPembayaran === StatusPembayaran::Lunas && ! $lunasOtomatis) {
                $this->catatPembayaran($pemesanan, $data, $admin, $totalHarga);
            }

            if ($status === StatusPemesanan::Selesai) {
                $this->catatRiwayat(
                    $pemesanan,
                    $admin,
                    StatusPemesanan::Disetujui,
                    StatusPemesanan::Selesai,
                    'Kunjungan ditandai selesai oleh admin.',
                );
            }
        } elseif ($status === StatusPemesanan::Ditolak) {
            $this->catatRiwayat(
                $pemesanan,
                $admin,
                StatusPemesanan::MenungguPersetujuan,
                StatusPemesanan::Ditolak,
                $data['catatan_status'] ?? 'Pemesanan ditolak oleh admin.',
            );
        } elseif ($status === StatusPemesanan::Dibatalkan) {
            $this->catatRiwayat(
                $pemesanan,
                $user,
                ($data['batalkan_setelah_alternatif'] ?? false)
                    ? StatusPemesanan::MenungguKonfirmasiAlternatif
                    : StatusPemesanan::MenungguPersetujuan,
                StatusPemesanan::Dibatalkan,
                $data['catatan_status'] ?? 'Dibatalkan oleh pengunjung.',
            );
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function catatAlternatif(
        Pemesanan $pemesanan,
        array $data,
        ?User $admin,
        Carbon $tanggalAwal,
        Carbon $tanggalKunjungan,
    ): void {
        $daftar = $data['alternatif'] ?? [];

        if ($daftar === []) {
            return;
        }

        $menerimaAlternatif = (bool) ($data['terima_alternatif'] ?? false);
        $dijawabPada = $menerimaAlternatif || ($data['batalkan_setelah_alternatif'] ?? false)
            ? now()
            : null;

        foreach ($daftar as $item) {
            $pemesanan->alternatifJadwal()->create([
                'tanggal' => $this->tanggal($item['tanggal'])->toDateString(),
                'status' => $item['status'],
                'catatan' => 'Alternatif jadwal dari admin.',
                'dijawab_pada' => $item['status'] === StatusAlternatif::Ditawarkan ? null : $dijawabPada,
            ]);
        }

        $tanggalDitawarkan = collect($daftar)
            ->map(fn (array $item): string => $this->tanggal($item['tanggal'])
                ->translatedFormat('d M Y'))
            ->join(', ');

        $this->catatRiwayat(
            $pemesanan,
            $admin,
            StatusPemesanan::MenungguPersetujuan,
            StatusPemesanan::MenungguKonfirmasiAlternatif,
            "Admin menawarkan tanggal alternatif: {$tanggalDitawarkan}.",
            $tanggalAwal->toDateString(),
            null,
        );

        if ($menerimaAlternatif) {
            $this->catatRiwayat(
                $pemesanan,
                $pemesanan->pengguna,
                StatusPemesanan::MenungguKonfirmasiAlternatif,
                StatusPemesanan::MenungguPersetujuan,
                'Pengunjung menerima alternatif jadwal.',
                $tanggalAwal->toDateString(),
                $tanggalKunjungan->toDateString(),
            );
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function catatPembayaran(
        Pemesanan $pemesanan,
        array $data,
        ?User $admin,
        int $totalHarga,
    ): void {
        $waktuBayar = $this->tanggal($data['dibayar'] ?? 0)->setTime(10, 0);

        Pembayaran::create([
            'pemesanan_id' => $pemesanan->getKey(),
            'jumlah' => $totalHarga,
            'metode' => 'tunai',
            'dicatat_oleh' => $admin?->getKey(),
            'dibayar_pada' => $waktuBayar,
            'catatan' => 'Pembayaran tunai diterima di loket.',
        ]);

        $this->catatRiwayat(
            $pemesanan,
            $admin,
            StatusPemesanan::Disetujui,
            StatusPemesanan::Disetujui,
            'Pembayaran tunai dicatat admin sebesar Rp '
                .number_format($totalHarga, 0, ',', '.')
                .'.',
            null,
            null,
            StatusPembayaran::BelumDibayar,
            StatusPembayaran::Lunas,
        );
    }

    private function catatRiwayat(
        Pemesanan $pemesanan,
        ?User $pengguna,
        ?StatusPemesanan $statusLama,
        StatusPemesanan $statusBaru,
        ?string $catatan = null,
        ?string $tanggalLama = null,
        ?string $tanggalBaru = null,
        ?StatusPembayaran $statusPembayaranLama = null,
        ?StatusPembayaran $statusPembayaranBaru = null,
    ): RiwayatPemesanan {
        $riwayat = $pemesanan->riwayat()->create([
            'pengguna_id' => $pengguna?->getKey(),
            'status_lama' => $statusLama,
            'status_baru' => $statusBaru,
            'status_pembayaran_lama' => $statusPembayaranLama,
            'status_pembayaran_baru' => $statusPembayaranBaru,
            'tanggal_lama' => $tanggalLama,
            'tanggal_baru' => $tanggalBaru,
            'catatan' => $catatan,
        ]);

        return $riwayat;
    }

    private function tanggal(int $selisihHari): Carbon
    {
        return Carbon::today()->addDays($selisihHari);
    }
}
