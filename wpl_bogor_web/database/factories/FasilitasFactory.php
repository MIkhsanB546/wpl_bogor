<?php

namespace Database\Factories;

use App\Models\Fasilitas;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fasilitas>
 */
class FasilitasFactory extends Factory
{
    protected $model = Fasilitas::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->unique()->words(2, true),
            'deskripsi' => fake()->sentence(),
            'aktif' => true,
            'urutan' => fake()->numberBetween(1, 10),
        ];
    }

    public function tidakAktif(): static
    {
        return $this->state(fn () => ['aktif' => false]);
    }
}
