<?php

namespace App\Models;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use Database\Factories\PemesananFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'pengguna_id',
    'nama_kelompok',
    'jenis_kelompok',
    'tanggal_kunjungan',
    'jumlah_anak',
    'jumlah_dewasa',
    'jumlah_peserta',
    'jumlah_snack',
    'harga_snack',
    'subtotal_snack',
    'catatan',
    'status',
    'status_pembayaran',
    'dikonfirmasi_oleh',
    'total_harga',
])]
class Pemesanan extends Model
{
    /** @use HasFactory<PemesananFactory> */
    use HasFactory;

    protected $table = 'pemesanan';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_kunjungan' => 'date',
            'jumlah_anak' => 'integer',
            'jumlah_dewasa' => 'integer',
            'jumlah_peserta' => 'integer',
            'jumlah_snack' => 'integer',
            'harga_snack' => 'integer',
            'subtotal_snack' => 'integer',
            'status' => StatusPemesanan::class,
            'status_pembayaran' => StatusPembayaran::class,
            'total_harga' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Pemesanan $pemesanan): void {
            $pemesanan->forceFill([
                'kode_pemesanan' => sprintf(
                    'WPL-%s-%04d',
                    $pemesanan->created_at->format('Ymd'),
                    $pemesanan->id,
                ),
            ])->saveQuietly();
        });
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function fasilitas(): HasMany
    {
        return $this->hasMany(PemesananFasilitas::class);
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatPemesanan::class)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function alternatifJadwal(): HasMany
    {
        return $this->hasMany(AlternatifJadwal::class)
            ->orderBy('tanggal')
            ->orderBy('id');
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class);
    }

    public function dikonfirmasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikonfirmasi_oleh');
    }
}
