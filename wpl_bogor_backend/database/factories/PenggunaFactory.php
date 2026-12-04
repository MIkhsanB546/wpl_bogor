<?php

namespace Database\Factories;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pengguna>
 */
class PenggunaFactory extends Factory
{
    protected $model = Pengguna::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'kata_sandi' => 'password',
            'nomor_telepon' => fake()->optional()->phoneNumber(),
            'aktif' => true,
        ];
    }

    public function admin(): static
    {
        return $this->afterMaking(fn (Pengguna $pengguna) => $pengguna->peran = Peran::Admin);
    }

    public function superAdmin(): static
    {
        return $this->afterMaking(fn (Pengguna $pengguna) => $pengguna->peran = Peran::SuperAdmin);
    }

    public function tidakAktif(): static
    {
        return $this->state(fn () => ['aktif' => false]);
    }
}
