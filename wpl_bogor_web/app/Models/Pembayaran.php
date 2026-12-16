<?php

namespace App\Models;

use App\Models\Concerns\MemilikiKode;
use Database\Factories\PembayaranFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pemesanan_id',
    'jumlah',
    'metode',
    'dicatat_oleh',
    'dibayar_pada',
    'catatan',
])]
class Pembayaran extends Model
{
    /** @use HasFactory<PembayaranFactory> */
    use HasFactory, MemilikiKode;

    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'dibayar_pada' => 'datetime',
        ];
    }

    public function pemesanan(): BelongsTo
    {
        return $this->belongsTo(Pemesanan::class, 'pemesanan_id');
    }

    protected function kolomKode(): string
    {
        return 'kode_pembayaran';
    }

    protected function prefixKode(): string
    {
        return 'BYR';
    }

    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh')->withTrashed();
    }
}
