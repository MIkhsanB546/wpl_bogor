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

    public const HARGA_SNACK = 'harga_snack';

    protected $table = 'pengaturan_sistem';

    protected $primaryKey = 'id_pengaturan_sistem';

    public static function ambil(string $kunci, ?string $default = null): ?string
    {
        return static::query()->where('kunci', $kunci)->value('nilai') ?? $default;
    }

    /**
     * Harga snack per porsi yang berlaku saat ini. Bila pengaturan sudah ada
     * tetapi kosong atau nol, snack dianggap gratis. Bila pengaturan belum
     * pernah dibuat, gunakan nilai bawaan konfigurasi.
     */
    public static function hargaSnack(): int
    {
        $pengaturan = static::query()->where('kunci', self::HARGA_SNACK)->first();

        if ($pengaturan === null) {
            return (int) config('pemesanan.harga_snack', 5000);
        }

        $nilai = $pengaturan->nilai;

        if ($nilai === null || $nilai === '' || ! is_numeric($nilai)) {
            return 0;
        }

        return max(0, (int) $nilai);
    }

    /**
     * Label harga snack untuk tampilan, misalnya "Rp 5.000" atau "Gratis".
     */
    public static function labelHargaSnack(?int $harga = null): string
    {
        $harga ??= static::hargaSnack();

        return $harga > 0 ? 'Rp '.number_format($harga, 0, ',', '.') : 'Gratis';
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
