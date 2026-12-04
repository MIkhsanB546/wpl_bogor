<?php

namespace App\Enums;

enum StatusPembayaran: string
{
    case BelumDibayar = 'belum_dibayar';
    case Lunas = 'lunas';

    public function label(): string
    {
        return match ($this) {
            self::BelumDibayar => 'Belum Dibayar',
            self::Lunas => 'Lunas',
        };
    }
}
