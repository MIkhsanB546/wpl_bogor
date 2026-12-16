<?php

namespace Database\Seeders;

use App\Models\Fasilitas;
use Illuminate\Database\Seeder;

class FasilitasSeeder extends Seeder
{
    /**
     * Seed the application's facilities and tariffs.
     */
    public function run(): void
    {
        $daftar = [
            [
                'nama' => 'Tour Galeri',
                'deskripsi' => 'Tur berpemandu untuk mengenal koleksi dan area Galeri Bogor.',
                'urutan' => 1,
            ],
            [
                'nama' => 'Auditorium',
                'deskripsi' => 'Ruang pertemuan dan acara yang dilengkapi dengan sistem audio visual.',
                'urutan' => 2,
            ],
            [
                'nama' => 'Ruang Baca',
                'deskripsi' => 'Ruang baca untuk kelompok yang ingin menikmati koleksi perpustakaan.',
                'urutan' => 3,
            ],
            [
                'nama' => 'Ruang Anak',
                'deskripsi' => 'Ruang bermain dan belajar yang ramah untuk anak-anak.',
                'urutan' => 4,
            ],
            [
                'nama' => 'Area Multimedia',
                'deskripsi' => 'Area untuk menonton dan mendengarkan koleksi multimedia.',
                'urutan' => 5,
            ],
        ];

        foreach ($daftar as $data) {
            Fasilitas::updateOrCreate(
                ['nama' => $data['nama']],
                $data + ['aktif' => true],
            );
        }

        $galeri = Fasilitas::where('nama', 'Tour Galeri')->firstOrFail();

        $galeri->tarif()->updateOrCreate(
            ['nama' => 'Tanpa Pemandu'],
            [
                'harga' => 15000,
                'satuan' => 'orang',
                'aktif' => true,
                'urutan' => 1,
            ],
        );

        $galeri->tarif()->updateOrCreate(
            ['nama' => 'Dengan Pemandu'],
            [
                'harga' => 25000,
                'satuan' => 'orang',
                'aktif' => true,
                'urutan' => 2,
            ],
        );
    }
}
