<?php

namespace Tests\Feature\Api;

use App\Enums\StatusPembayaran;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PembayaranTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_pemesanan_menampilkan_data_pembayaran(): void
    {
        $user = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->disetujui()->create([
            'total_harga' => 90000,
            'status_pembayaran' => StatusPembayaran::Lunas,
        ]);

        Pembayaran::factory()->for($pemesanan)->create([
            'jumlah' => 90000,
            'catatan' => 'Dibayar di loket.',
        ]);

        Sanctum::actingAs($user);

        $this->getJson("/api/v1/pemesanan/{$pemesanan->getKey()}")
            ->assertOk()
            ->assertJsonPath('data.status_pembayaran', StatusPembayaran::Lunas->value)
            ->assertJsonPath('data.pembayaran.jumlah', 90000)
            ->assertJsonPath('data.pembayaran.metode', 'tunai')
            ->assertJsonPath('data.pembayaran.catatan', 'Dibayar di loket.');
    }

    public function test_detail_pemesanan_tanpa_pembayaran_mengembalikan_null(): void
    {
        $user = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->create([
            'status_pembayaran' => StatusPembayaran::BelumDibayar,
        ]);

        Sanctum::actingAs($user);

        $this->getJson("/api/v1/pemesanan/{$pemesanan->getKey()}")
            ->assertOk()
            ->assertJsonPath('data.status_pembayaran', StatusPembayaran::BelumDibayar->value)
            ->assertJsonPath('data.pembayaran', null);
    }
}
