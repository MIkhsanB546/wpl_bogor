<?php

namespace App\Http\Resources;

use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Pembayaran
 */
class PembayaranResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'kode_pembayaran' => $this->kode_pembayaran,
            'jumlah' => (int) $this->jumlah,
            'metode' => $this->metode,
            'metode_label' => 'Tunai',
            'dibayar_pada' => $this->dibayar_pada?->toIso8601String(),
            'catatan' => $this->catatan,
            'dicatat_oleh' => $this->whenLoaded('dicatatOleh', fn () => $this->dicatatOleh?->nama),
        ];
    }
}
