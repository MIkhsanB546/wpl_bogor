<?php

namespace App\Support;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Models\Pemesanan;

class PemesananStatusBanner
{
    /**
     * @return array{tone: string, judul: string, deskripsi: string, perlu_tindakan: bool}
     */
    public static function untuk(Pemesanan $pemesanan): array
    {
        $status = $pemesanan->status;
        $tanggal = $pemesanan->tanggal_kunjungan?->translatedFormat('d F Y') ?? '-';
        $tanggalKunjungan = $pemesanan->tanggal_kunjungan?->toDateString();
        $hariIni = now()->toDateString();

        $sudahLewat = $tanggalKunjungan !== null && $hariIni > $tanggalKunjungan;
        $sudahTiba = $tanggalKunjungan !== null && $hariIni >= $tanggalKunjungan;

        $tone = $status->tone();
        $deskripsi = $status->deskripsi();
        $perluTindakan = false;

        if ($status === StatusPemesanan::MenungguPersetujuan) {
            $deskripsi = 'Pemesanan baru. Tinjau, lalu setujui, tawarkan tanggal alternatif, atau tolak.';
            $perluTindakan = true;
        } elseif ($status === StatusPemesanan::MenungguKonfirmasiAlternatif) {
            $deskripsi = 'Menunggu pengunjung memilih salah satu tanggal alternatif. Admin belum perlu tindakan.';
        } elseif ($status === StatusPemesanan::Disetujui) {
            if ($pemesanan->status_pembayaran === StatusPembayaran::BelumDibayar && (int) $pemesanan->total_harga > 0) {
                if ($sudahLewat) {
                    $tone = 'danger';
                    $deskripsi = 'Batas pencatatan pembayaran sudah lewat. Pembayaran tidak dapat dicatat lagi.';
                } else {
                    $tone = 'warning';
                    $deskripsi = 'Pembayaran belum dicatat. Catat pembayaran sebelum '.$tanggal.'.';
                    $perluTindakan = true;
                }
            } else {
                $tone = 'success';
                $deskripsi = $pemesanan->status_pembayaran === StatusPembayaran::Lunas
                    ? 'Pembayaran lunas. Tandai selesai pada atau setelah '.$tanggal.'.'
                    : 'Pemesanan disetujui.';

                if ($sudahTiba) {
                    $perluTindakan = true;
                }
            }
        } elseif ($status === StatusPemesanan::Selesai) {
            $deskripsi = 'Kunjungan selesai pada '.$tanggal.'.';
        } elseif ($status === StatusPemesanan::Ditolak) {
            $deskripsi = 'Pemesanan ditolak. Lihat riwayat untuk alasan penolakan.';
        } elseif ($status === StatusPemesanan::Dibatalkan) {
            $deskripsi = 'Pemesanan dibatalkan oleh pengunjung.';
        }

        return [
            'tone' => $tone,
            'judul' => $status->label(),
            'deskripsi' => $deskripsi,
            'perlu_tindakan' => $perluTindakan,
        ];
    }
}
