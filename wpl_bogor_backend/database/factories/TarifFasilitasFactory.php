<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use App\Models\TarifFasilitas;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TarifFasilitas>
 */
class TarifFasilitasFactory extends Factory
{
    protected $model = TarifFasilitas::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fasilitas_id' => Fasilitas::factory(),
            'nama' => 'Tarif '.fake()->word(),
            'harga' => fake()->numberBetween(0, 50000),
            'satuan' => 'orang',
            'aktif' => true,
            'urutan' => fake()->numberBetween(1, 5),
        ];
    }

    public function tidakAktif(): static
    {
        return $this->state(fn () => ['aktif' => false]);
    }
}
