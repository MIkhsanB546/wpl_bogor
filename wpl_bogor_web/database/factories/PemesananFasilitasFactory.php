<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use App\Models\Pemesanan;
use App\Models\PemesananFasilitas;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PemesananFasilitas>
 */
class PemesananFasilitasFactory extends Factory
{
    protected $model = PemesananFasilitas::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pemesanan_id' => Pemesanan::factory(),
            'fasilitas_id' => Fasilitas::factory(),
            'nama_fasilitas' => fake()->words(2, true),
            'tarif_fasilitas_id' => null,
            'nama_tarif' => null,
            'harga_satuan' => 0,
            'subtotal' => 0,
        ];
    }
}
