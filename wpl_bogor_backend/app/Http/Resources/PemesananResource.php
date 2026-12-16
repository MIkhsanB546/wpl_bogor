<?php

namespace App\Http\Resources;

use App\Models\Pemesanan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Pemesanan
 */
class PemesananResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'kode_pemesanan' => $this->kode_pemesanan,
            'nama_kelompok' => $this->nama_kelompok,
            'jenis_kelompok' => $this->jenis_kelompok,
            'tanggal_kunjungan' => $this->tanggal_kunjungan?->toDateString(),
            'jumlah_anak' => $this->jumlah_anak,
            'jumlah_dewasa' => $this->jumlah_dewasa,
            'jumlah_peserta' => $this->jumlah_peserta,
            'jumlah_snack' => $this->jumlah_snack,
            'harga_snack' => (int) $this->harga_snack,
            'subtotal_snack' => (int) $this->subtotal_snack,
            'catatan' => $this->catatan,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'status_pembayaran' => $this->status_pembayaran?->value,
            'status_pembayaran_label' => $this->status_pembayaran?->label(),
            'dikonfirmasi_oleh' => $this->whenLoaded(
                'dikonfirmasiOleh',
                fn () => $this->dikonfirmasiOleh?->nama,
            ),
            'total_harga' => (int) $this->total_harga,
            'fasilitas' => $this->whenLoaded(
                'fasilitas',
                fn () => PemesananFasilitasResource::collection($this->fasilitas),
            ),
            'riwayat' => $this->whenLoaded(
                'riwayat',
                fn () => RiwayatPemesananResource::collection($this->riwayat),
            ),
            'alternatif_jadwal' => $this->whenLoaded(
                'alternatifJadwal',
                fn () => AlternatifJadwalResource::collection($this->alternatifJadwal),
            ),
            'pembayaran' => $this->whenLoaded(
                'pembayaran',
                fn () => $this->pembayaran
                    ? new PembayaranResource($this->pembayaran)
                    : null,
            ),
            'dibuat_pada' => $this->created_at?->toIso8601String(),
            'diperbarui_pada' => $this->updated_at?->toIso8601String(),
        ];
    }
}
