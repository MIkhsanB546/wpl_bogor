<?php

namespace Database\Factories;

use App\Enums\StatusPemesanan;
use App\Models\Pemesanan;
use App\Models\RiwayatPemesanan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RiwayatPemesanan>
 */
class RiwayatPemesananFactory extends Factory
{
    protected $model = RiwayatPemesanan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pemesanan_id' => Pemesanan::factory(),
            'pengguna_id' => User::factory(),
            'status_lama' => null,
            'status_baru' => StatusPemesanan::MenungguPersetujuan,
            'tanggal_lama' => null,
            'tanggal_baru' => now()->addDays(3)->toDateString(),
            'catatan' => fake()->sentence(),
        ];
    }
}
