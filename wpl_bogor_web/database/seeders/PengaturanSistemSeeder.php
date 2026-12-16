<?php

namespace Database\Seeders;

use App\Models\PengaturanSistem;
use Illuminate\Database\Seeder;

class PengaturanSistemSeeder extends Seeder
{
    /**
     * Seed the application's system settings.
     */
    public function run(): void
    {
        $daftar = [
            [
                'kunci' => PengaturanSistem::KONTAK_WHATSAPP,
                'nilai' => '0895320966119',
                'keterangan' => 'Nomor WhatsApp resmi WPL Bogor. Ganti dengan nomor yang aktif.',
            ],
            [
                'kunci' => PengaturanSistem::KONTAK_EMAIL,
                'nilai' => 'diskarpus@kotabogor.go.id',
                'keterangan' => 'Alamat email resmi WPL Bogor.',
            ],
            [
                'kunci' => PengaturanSistem::KONTAK_INSTAGRAM,
                'nilai' => '@perpusbogor',
                'keterangan' => 'Akun Instagram resmi WPL Bogor.',
            ],
            [
                'kunci' => PengaturanSistem::HARGA_SNACK,
                'nilai' => (string) (int) config('pemesanan.harga_snack', 0),
                'keterangan' => 'Harga snack per porsi untuk pengajuan baru.',
            ],
        ];

        foreach ($daftar as $data) {
            PengaturanSistem::updateOrCreate(
                ['kunci' => $data['kunci']],
                $data,
            );
        }
    }
}
