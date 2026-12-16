<?php

namespace App\Enums;

enum StatusAlternatif: string
{
    case Ditawarkan = 'ditawarkan';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Ditawarkan => 'Ditawarkan',
            self::Diterima => 'Diterima',
            self::Ditolak => 'Ditolak',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Ditawarkan => 'warning',
            self::Diterima => 'success',
            self::Ditolak => 'danger',
        };
    }
}
