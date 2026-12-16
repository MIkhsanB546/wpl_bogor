<?php

namespace App\Http\Resources;

use App\Models\RiwayatPemesanan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RiwayatPemesanan
 */
class RiwayatPemesananResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'status_lama' => $this->status_lama?->value,
            'status_lama_label' => $this->status_lama?->label(),
            'status_baru' => $this->status_baru?->value,
            'status_baru_label' => $this->status_baru?->label(),
            'status_pembayaran_lama' => $this->status_pembayaran_lama?->value,
            'status_pembayaran_lama_label' => $this->status_pembayaran_lama?->label(),
            'status_pembayaran_baru' => $this->status_pembayaran_baru?->value,
            'status_pembayaran_baru_label' => $this->status_pembayaran_baru?->label(),
            'tanggal_lama' => $this->tanggal_lama?->toDateString(),
            'tanggal_baru' => $this->tanggal_baru?->toDateString(),
            'catatan' => $this->catatan,
            'oleh' => $this->whenLoaded('pengguna', fn () => $this->pengguna?->nama),
            'dibuat_pada' => $this->created_at?->toIso8601String(),
        ];
    }
}
