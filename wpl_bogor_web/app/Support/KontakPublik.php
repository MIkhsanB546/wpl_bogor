<?php

namespace App\Support;

use App\Models\PengaturanSistem;

class KontakPublik
{
    /**
     * @return array<string, string|null>
     */
    public static function ambil(): array
    {
        $whatsapp = (string) PengaturanSistem::ambil(PengaturanSistem::KONTAK_WHATSAPP, '');
        $nomor = preg_replace('/\D+/', '', $whatsapp) ?? '';

        if (str_starts_with($nomor, '0')) {
            $nomor = '62'.substr($nomor, 1);
        }

        $lokal = str_starts_with($nomor, '62')
            ? '0'.substr($nomor, 2)
            : $nomor;

        $instagram = (string) PengaturanSistem::ambil(PengaturanSistem::KONTAK_INSTAGRAM, '');
        $namaInstagram = ltrim($instagram, '@');

        return [
            'whatsapp' => $whatsapp,
            'whatsapp_tampil' => trim(preg_replace('/(\d{4})(?=\d)/', '$1 ', $lokal) ?? $whatsapp),
            'whatsapp_url' => $nomor !== '' ? 'https://wa.me/'.$nomor : null,
            'email' => (string) PengaturanSistem::ambil(PengaturanSistem::KONTAK_EMAIL, ''),
            'instagram' => $instagram,
            'instagram_url' => $namaInstagram !== ''
                ? 'https://instagram.com/'.$namaInstagram
                : null,
            'alamat' => 'Jalan Kapten Muslihat No. 21, Kota Bogor',
            'peta_url' => 'https://www.google.com/maps/search/?api=1&query='
                .urlencode('Perpustakaan Kota Bogor Jalan Kapten Muslihat No 21'),
        ];
    }
}
