<?php

namespace Database\Factories;

use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pembayaran>
 */
class PembayaranFactory extends Factory
{
    protected $model = Pembayaran::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pemesanan_id' => Pemesanan::factory(),
            'jumlah' => fake()->numberBetween(10000, 500000),
            'metode' => 'tunai',
            'dicatat_oleh' => User::factory()->admin(),
            'dibayar_pada' => now(),
            'catatan' => fake()->optional()->sentence(),
        ];
    }
}
