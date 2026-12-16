<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'nomor_telepon' => fake()->optional()->phoneNumber(),
            'aktif' => true,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (User $user): void {
            $user->role ??= Role::Pengunjung;
        });
    }

    public function admin(): static
    {
        return $this->afterMaking(fn (User $user) => $user->role = Role::Admin);
    }

    public function superAdmin(): static
    {
        return $this->afterMaking(fn (User $user) => $user->role = Role::SuperAdmin);
    }

    public function tidakAktif(): static
    {
        return $this->state(fn () => ['aktif' => false]);
    }
}
