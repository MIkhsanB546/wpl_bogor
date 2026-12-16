<?php

namespace App\Models;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use Database\Factories\RiwayatPemesananFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pemesanan_id',
    'pengguna_id',
    'status_lama',
    'status_baru',
    'status_pembayaran_lama',
    'status_pembayaran_baru',
    'tanggal_lama',
    'tanggal_baru',
    'catatan',
])]
class RiwayatPemesanan extends Model
{
    /** @use HasFactory<RiwayatPemesananFactory> */
    use HasFactory;

    protected $table = 'riwayat_pemesanan';

    protected $primaryKey = 'id_riwayat_pemesanan';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_lama' => StatusPemesanan::class,
            'status_baru' => StatusPemesanan::class,
            'status_pembayaran_lama' => StatusPembayaran::class,
            'status_pembayaran_baru' => StatusPembayaran::class,
            'tanggal_lama' => 'date',
            'tanggal_baru' => 'date',
        ];
    }

    public function pemesanan(): BelongsTo
    {
        return $this->belongsTo(Pemesanan::class, 'pemesanan_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id')->withTrashed();
    }
}
