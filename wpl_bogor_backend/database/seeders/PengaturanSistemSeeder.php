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
                'nilai' => '6281234567890',
                'keterangan' => 'Nomor WhatsApp resmi WPL Bogor. Ganti dengan nomor yang aktif.',
            ],
            [
                'kunci' => PengaturanSistem::KONTAK_EMAIL,
                'nilai' => 'info@example.com',
                'keterangan' => 'Alamat email resmi WPL Bogor.',
            ],
            [
                'kunci' => PengaturanSistem::KONTAK_INSTAGRAM,
                'nilai' => '@perpusbogor',
                'keterangan' => 'Akun Instagram resmi WPL Bogor.',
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
