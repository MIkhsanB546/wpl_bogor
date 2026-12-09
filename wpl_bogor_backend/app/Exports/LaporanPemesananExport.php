<?php

namespace App\Exports;

use App\Models\Pemesanan;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class LaporanPemesananExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  Collection<int, Pemesanan>  $pemesanan
     */
    public function __construct(private Collection $pemesanan) {}

    /**
     * @return Collection<int, Pemesanan>
     */
    public function collection(): Collection
    {
        return $this->pemesanan;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Kode Pemesanan',
            'Tanggal Kunjungan',
            'Nama Kelompok',
            'Jenis Kelompok',
            'Pemesan',
            'Email',
            'Dikonfirmasi Oleh',
            'Jumlah Anak',
            'Jumlah Dewasa',
            'Jumlah Peserta',
            'Jumlah Snack',
            'Harga Snack',
            'Subtotal Snack',
            'Total Harga',
            'Status Pemesanan',
            'Status Pembayaran',
            'Dibayar Pada',
            'Dicatat Oleh',
        ];
    }

    /**
     * @param  Pemesanan  $pemesanan
     * @return array<int, string|int|null>
     */
    public function map($pemesanan): array
    {
        return [
            $pemesanan->kode_pemesanan,
            $pemesanan->tanggal_kunjungan?->format('d/m/Y'),
            $pemesanan->nama_kelompok,
            $pemesanan->jenis_kelompok,
            $pemesanan->pengguna?->nama,
            $pemesanan->pengguna?->email,
            $pemesanan->dikonfirmasiOleh?->nama,
            $pemesanan->jumlah_anak,
            $pemesanan->jumlah_dewasa,
            $pemesanan->jumlah_peserta,
            $pemesanan->jumlah_snack,
            $pemesanan->harga_snack,
            $pemesanan->subtotal_snack,
            $pemesanan->total_harga,
            $pemesanan->status?->label(),
            $pemesanan->status_pembayaran?->label(),
            $pemesanan->pembayaran?->dibayar_pada?->format('d/m/Y H:i'),
            $pemesanan->pembayaran?->dicatatOleh?->nama,
        ];
    }
}
