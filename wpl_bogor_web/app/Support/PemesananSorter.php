<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class PemesananSorter
{
    public const BAWAAN = 'tanggal_kunjungan:asc';

    /**
     * @var array<string, string>
     */
    public const KOLOM = [
        'tanggal_kunjungan' => 'Tanggal kunjungan',
        'kode_pemesanan' => 'Kode pemesanan',
        'nama_kelompok' => 'Nama kelompok',
        'jumlah_peserta' => 'Jumlah peserta',
        'total_harga' => 'Total tagihan',
        'status' => 'Status',
        'status_pembayaran' => 'Status pembayaran',
        'created_at' => 'Tanggal pengajuan',
    ];

    /**
     * Pilihan populer untuk dropdown. Header tabel tetap dapat
     * mengurutkan seluruh kolom pada KOLOM.
     *
     * @var array<string, string>
     */
    public const OPSI = [
        'tanggal_kunjungan:asc' => 'Tanggal kunjungan terdekat',
        'tanggal_kunjungan:desc' => 'Tanggal kunjungan terjauh',
        'created_at:desc' => 'Pengajuan terbaru',
        'created_at:asc' => 'Pengajuan terlama',
        'nama_kelompok:asc' => 'Nama kelompok A-Z',
        'nama_kelompok:desc' => 'Nama kelompok Z-A',
        'total_harga:desc' => 'Total tagihan tertinggi',
        'total_harga:asc' => 'Total tagihan terendah',
    ];

    /**
     * @return array{nilai: string, kolom: string, arah: string}
     */
    public static function resolve(?string $nilai): array
    {
        [$kolom, $arah] = array_pad(explode(':', (string) $nilai, 2), 2, '');
        $arah = $arah === 'desc' ? 'desc' : 'asc';

        if (! array_key_exists($kolom, self::KOLOM)) {
            return self::resolve(self::BAWAAN);
        }

        return [
            'nilai' => $kolom.':'.$arah,
            'kolom' => $kolom,
            'arah' => $arah,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function nilaiValid(): array
    {
        $hasil = [];

        foreach (array_keys(self::KOLOM) as $kolom) {
            $hasil[] = $kolom.':asc';
            $hasil[] = $kolom.':desc';
        }

        return $hasil;
    }

    /**
     * @param  array{nilai: string, kolom: string, arah: string}  $sort
     */
    public static function terapkan(Builder $query, array $sort): Builder
    {
        return $query
            ->orderBy($sort['kolom'], $sort['arah'])
            ->orderBy('id_pemesanan', $sort['arah']);
    }
}
