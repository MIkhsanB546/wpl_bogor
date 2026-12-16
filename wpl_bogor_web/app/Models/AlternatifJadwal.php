<?php

namespace App\Models;

use App\Enums\StatusAlternatif;
use Database\Factories\AlternatifJadwalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pemesanan_id',
    'tanggal',
    'status',
    'catatan',
    'dijawab_pada',
])]
class AlternatifJadwal extends Model
{
    /** @use HasFactory<AlternatifJadwalFactory> */
    use HasFactory;

    protected $table = 'alternatif_jadwal';

    protected $primaryKey = 'id_alternatif_jadwal';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'status' => StatusAlternatif::class,
            'dijawab_pada' => 'datetime',
        ];
    }

    public function pemesanan(): BelongsTo
    {
        return $this->belongsTo(Pemesanan::class, 'pemesanan_id');
    }
}
