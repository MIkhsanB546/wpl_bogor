<?php

namespace App\Models;

use Database\Factories\PemesananFasilitasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pemesanan_id',
    'fasilitas_id',
    'nama_fasilitas',
    'tarif_fasilitas_id',
    'nama_tarif',
    'harga_satuan',
    'subtotal',
])]
class PemesananFasilitas extends Model
{
    /** @use HasFactory<PemesananFasilitasFactory> */
    use HasFactory;

    protected $table = 'pemesanan_fasilitas';

    protected $primaryKey = 'id_pemesanan_fasilitas';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga_satuan' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    public function pemesanan(): BelongsTo
    {
        return $this->belongsTo(Pemesanan::class, 'pemesanan_id');
    }

    public function fasilitas(): BelongsTo
    {
        return $this->belongsTo(Fasilitas::class, 'fasilitas_id');
    }

    public function tarifFasilitas(): BelongsTo
    {
        return $this->belongsTo(TarifFasilitas::class, 'tarif_fasilitas_id');
    }
}
