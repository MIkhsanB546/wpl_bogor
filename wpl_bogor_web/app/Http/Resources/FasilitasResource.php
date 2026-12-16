<?php

namespace App\Http\Resources;

use App\Models\Fasilitas;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Fasilitas
 */
class FasilitasResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $tarif = $this->relationLoaded('tarif') ? $this->tarif : collect();

        return [
            'id' => $this->getKey(),
            'kode_fasilitas' => $this->kode_fasilitas,
            'nama' => $this->nama,
            'slug' => $this->slug,
            'deskripsi' => $this->deskripsi,
            'tarif' => TarifFasilitasResource::collection($tarif),
            'harga_mulai' => (int) ($tarif->min('harga') ?? 0),
        ];
    }
}
