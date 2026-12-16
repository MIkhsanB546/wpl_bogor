<?php

namespace App\Http\Resources;

use App\Models\PemesananFasilitas;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PemesananFasilitas
 */
class PemesananFasilitasResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'fasilitas_id' => $this->fasilitas_id,
            'nama_fasilitas' => $this->nama_fasilitas,
            'tarif_fasilitas_id' => $this->tarif_fasilitas_id,
            'nama_tarif' => $this->nama_tarif,
            'harga_satuan' => (int) $this->harga_satuan,
            'subtotal' => (int) $this->subtotal,
        ];
    }
}
