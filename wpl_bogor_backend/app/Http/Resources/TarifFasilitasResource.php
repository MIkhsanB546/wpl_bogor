<?php

namespace App\Http\Resources;

use App\Models\TarifFasilitas;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TarifFasilitas
 */
class TarifFasilitasResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'nama' => $this->nama,
            'harga' => (int) $this->harga,
            'satuan' => $this->satuan,
        ];
    }
}
