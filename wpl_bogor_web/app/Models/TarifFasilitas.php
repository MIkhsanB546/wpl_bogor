<?php

namespace App\Models;

use Database\Factories\TarifFasilitasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['fasilitas_id', 'nama', 'harga', 'satuan', 'aktif', 'urutan'])]
class TarifFasilitas extends Model
{
    /** @use HasFactory<TarifFasilitasFactory> */
    use HasFactory;

    protected $table = 'tarif_fasilitas';

    protected $primaryKey = 'id_tarif_fasilitas';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'aktif' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function fasilitas(): BelongsTo
    {
        return $this->belongsTo(Fasilitas::class, 'fasilitas_id');
    }
}
