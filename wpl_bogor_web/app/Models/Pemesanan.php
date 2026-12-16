<?php

namespace App\Models;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Models\Concerns\MemilikiKode;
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
    use HasFactory, MemilikiKode;

    protected $table = 'pemesanan';

    protected $primaryKey = 'id_pemesanan';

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

    protected function kolomKode(): string
    {
        return 'kode_pemesanan';
    }

    protected function prefixKode(): string
    {
        return 'WPL';
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id')->withTrashed();
    }

    public function fasilitas(): HasMany
    {
        return $this->hasMany(PemesananFasilitas::class, 'pemesanan_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatPemesanan::class, 'pemesanan_id')
            ->orderBy('created_at')
            ->orderBy('id_riwayat_pemesanan');
    }

    public function alternatifJadwal(): HasMany
    {
        return $this->hasMany(AlternatifJadwal::class, 'pemesanan_id')
            ->orderBy('tanggal')
            ->orderBy('id_alternatif_jadwal');
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'pemesanan_id');
    }

    public function dikonfirmasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikonfirmasi_oleh')->withTrashed();
    }
}
