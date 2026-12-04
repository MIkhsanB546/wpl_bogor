<?php

namespace Database\Factories;

use App\Enums\StatusAlternatif;
use App\Models\AlternatifJadwal;
use App\Models\Pemesanan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AlternatifJadwal>
 */
class AlternatifJadwalFactory extends Factory
{
    protected $model = AlternatifJadwal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pemesanan_id' => Pemesanan::factory(),
            'tanggal' => now()->addDays(fake()->numberBetween(1, 14))->toDateString(),
            'status' => StatusAlternatif::Ditawarkan,
            'catatan' => null,
            'dijawab_pada' => null,
        ];
    }

    public function diterima(): static
    {
        return $this->state(fn () => [
            'status' => StatusAlternatif::Diterima,
            'dijawab_pada' => now(),
        ]);
    }

    public function ditolak(): static
    {
        return $this->state(fn () => [
            'status' => StatusAlternatif::Ditolak,
            'dijawab_pada' => now(),
        ]);
    }
}
