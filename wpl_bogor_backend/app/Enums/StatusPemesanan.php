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
}
