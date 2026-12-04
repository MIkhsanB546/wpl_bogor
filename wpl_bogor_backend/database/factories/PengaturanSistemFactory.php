<?php

namespace Database\Factories;

use App\Models\PengaturanSistem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PengaturanSistem>
 */
class PengaturanSistemFactory extends Factory
{
    protected $model = PengaturanSistem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kunci' => fake()->unique()->slug(2),
            'nilai' => fake()->word(),
            'keterangan' => fake()->sentence(),
        ];
    }
}
