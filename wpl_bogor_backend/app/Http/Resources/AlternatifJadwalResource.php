<?php

namespace App\Http\Resources;

use App\Models\AlternatifJadwal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AlternatifJadwal
 */
class AlternatifJadwalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'tanggal' => $this->tanggal?->toDateString(),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'catatan' => $this->catatan,
            'dijawab_pada' => $this->dijawab_pada?->toIso8601String(),
        ];
    }
}
