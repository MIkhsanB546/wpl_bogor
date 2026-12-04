<?php

namespace Database\Factories;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pemesanan>
 */
class PemesananFactory extends Factory
{
    protected $model = Pemesanan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pengguna_id' => User::factory(),
            'nama_kelompok' => fake()->company(),
            'jenis_kelompok' => fake()->randomElement(['Sekolah', 'Komunitas', 'Keluarga', 'Kantor']),
            'tanggal_kunjungan' => now()->addDays(fake()->numberBetween(1, 30))->toDateString(),
            'jumlah_anak' => fake()->numberBetween(0, 20),
            'jumlah_dewasa' => fake()->numberBetween(1, 10),
            'jumlah_peserta' => 1,
            'jumlah_snack' => null,
            'catatan' => fake()->optional()->sentence(),
            'status' => StatusPemesanan::MenungguPersetujuan,
            'status_pembayaran' => StatusPembayaran::BelumDibayar,
            'total_harga' => 0,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Pemesanan $pemesanan): void {
            $pemesanan->jumlah_peserta = $pemesanan->jumlah_anak + $pemesanan->jumlah_dewasa;
            $pemesanan->jumlah_snack ??= $pemesanan->jumlah_anak;
        });
    }

    public function disetujui(): static
    {
        return $this->state(fn () => ['status' => StatusPemesanan::Disetujui]);
    }

    public function ditolak(): static
    {
        return $this->state(fn () => ['status' => StatusPemesanan::Ditolak]);
    }

    public function dibatalkan(): static
    {
        return $this->state(fn () => ['status' => StatusPemesanan::Dibatalkan]);
    }
}
