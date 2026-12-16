<?php

namespace App\Enums;

enum StatusPemesanan: string
{
    case MenungguPersetujuan = 'menunggu_persetujuan';
    case MenungguKonfirmasiAlternatif = 'menunggu_konfirmasi_alternatif';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::MenungguPersetujuan => 'Menunggu Persetujuan',
            self::MenungguKonfirmasiAlternatif => 'Menunggu Konfirmasi Alternatif',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
            self::Selesai => 'Selesai',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::MenungguPersetujuan => 'warning',
            self::MenungguKonfirmasiAlternatif => 'accent',
            self::Disetujui => 'success',
            self::Ditolak => 'danger',
            self::Dibatalkan => 'neutral',
            self::Selesai => 'info',
        };
    }

    public function deskripsi(): string
    {
        return match ($this) {
            self::MenungguPersetujuan => 'Pemesanan baru menunggu peninjauan admin.',
            self::MenungguKonfirmasiAlternatif => 'Menunggu pengunjung memilih salah satu tanggal alternatif.',
            self::Disetujui => 'Pemesanan telah disetujui.',
            self::Ditolak => 'Pemesanan ditolak.',
            self::Dibatalkan => 'Pemesanan dibatalkan oleh pengunjung.',
            self::Selesai => 'Kunjungan telah selesai.',
        };
    }

    public function bisaDibatalkan(): bool
    {
        return in_array($this, [
            self::MenungguPersetujuan,
            self::MenungguKonfirmasiAlternatif,
        ], true);
    }

    public function bisaDisetujui(): bool
    {
        return $this === self::MenungguPersetujuan;
    }

    public function bisaDitawariAlternatif(): bool
    {
        return $this === self::MenungguPersetujuan;
    }

    public function bisaKonfirmasiAlternatif(): bool
    {
        return $this === self::MenungguKonfirmasiAlternatif;
    }

    public function bisaDiubah(): bool
    {
        return in_array($this, [
            self::MenungguPersetujuan,
            self::Disetujui,
        ], true);
    }
}
