<?php

namespace App\Models;

use Database\Factories\PengaturanSistemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kunci', 'nilai', 'keterangan'])]
class PengaturanSistem extends Model
{
    /** @use HasFactory<PengaturanSistemFactory> */
    use HasFactory;

    public const KONTAK_WHATSAPP = 'kontak_whatsapp';

    public const KONTAK_EMAIL = 'kontak_email';

    public const KONTAK_INSTAGRAM = 'kontak_instagram';

    protected $table = 'pengaturan_sistem';

    public static function ambil(string $kunci, ?string $default = null): ?string
    {
        return static::query()->where('kunci', $kunci)->value('nilai') ?? $default;
    }

    public static function simpan(string $kunci, ?string $nilai, ?string $keterangan = null): self
    {
        $pengaturan = static::query()->firstOrNew(['kunci' => $kunci]);
        $pengaturan->nilai = $nilai;

        if ($keterangan !== null) {
            $pengaturan->keterangan = $keterangan;
        }

        $pengaturan->save();

        return $pengaturan;
    }
}
