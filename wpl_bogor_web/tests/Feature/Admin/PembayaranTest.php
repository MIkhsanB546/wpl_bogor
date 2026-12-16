<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PembayaranTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_dapat_mencatat_pembayaran_tunai(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'total_harga' => 90000,
            'tanggal_kunjungan' => now()->addDays(3)->toDateString(),
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.pemesanan.pembayaran', $pemesanan), [
                'catatan' => 'Dibayar di loket.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status_pembayaran' => StatusPembayaran::Lunas->value,
        ]);
        $this->assertDatabaseHas('pembayaran', [
            'pemesanan_id' => $pemesanan->getKey(),
            'jumlah' => 90000,
            'metode' => 'tunai',
            'dicatat_oleh' => $admin->getKey(),
            'catatan' => 'Dibayar di loket.',
        ]);
        $this->assertDatabaseHas('riwayat_pemesanan', [
            'pemesanan_id' => $pemesanan->getKey(),
            'status_pembayaran_lama' => StatusPembayaran::BelumDibayar->value,
            'status_pembayaran_baru' => StatusPembayaran::Lunas->value,
        ]);
    }

    public function test_pembayaran_tidak_dapat_dicatat_sebelum_disetujui(): void
    {
        $pemesanan = Pemesanan::factory()->create([
            'total_harga' => 90000,
            'tanggal_kunjungan' => now()->addDays(3)->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.pemesanan.pembayaran', $pemesanan))
            ->assertForbidden();

        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_pembayaran_tidak_dapat_dicatat_setelah_tanggal_kunjungan(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'total_harga' => 90000,
            'tanggal_kunjungan' => now()->subDay()->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.pemesanan.pembayaran', $pemesanan))
            ->assertForbidden();

        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_pembayaran_tidak_dapat_dicatat_dua_kali(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'total_harga' => 90000,
            'status_pembayaran' => StatusPembayaran::Lunas,
            'tanggal_kunjungan' => now()->addDays(3)->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.pemesanan.pembayaran', $pemesanan))
            ->assertForbidden();
    }

    public function test_pemesanan_tanpa_biaya_otomatis_lunas_saat_disetujui(): void
    {
        $pemesanan = Pemesanan::factory()->create([
            'total_harga' => 0,
            'status_pembayaran' => StatusPembayaran::BelumDibayar,
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.pemesanan.setujui', $pemesanan))
            ->assertRedirect();

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::Disetujui->value,
            'status_pembayaran' => StatusPembayaran::Lunas->value,
        ]);
        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertDatabaseHas('riwayat_pemesanan', [
            'pemesanan_id' => $pemesanan->getKey(),
            'status_pembayaran_baru' => StatusPembayaran::Lunas->value,
        ]);
    }

    public function test_admin_dapat_menyelesaikan_kunjungan_pada_tanggal_kunjungan(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'total_harga' => 90000,
            'tanggal_kunjungan' => now()->toDateString(),
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.pemesanan.selesai', $pemesanan), [
                'catatan' => 'Kunjungan berjalan lancar.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::Selesai->value,
        ]);
        $this->assertDatabaseHas('riwayat_pemesanan', [
            'pemesanan_id' => $pemesanan->getKey(),
            'pengguna_id' => $admin->getKey(),
            'status_lama' => StatusPemesanan::Disetujui->value,
            'status_baru' => StatusPemesanan::Selesai->value,
        ]);
    }

    public function test_kunjungan_tidak_dapat_diselesaikan_sebelum_tanggal_kunjungan(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'tanggal_kunjungan' => now()->addDays(2)->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.pemesanan.selesai', $pemesanan))
            ->assertForbidden();

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::Disetujui->value,
        ]);
    }

    public function test_pengunjung_tidak_dapat_mencatat_pembayaran(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'total_harga' => 90000,
            'tanggal_kunjungan' => now()->addDays(2)->toDateString(),
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('admin.pemesanan.pembayaran', $pemesanan))
            ->assertForbidden();

        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_admin_dapat_melihat_detail_pembayaran(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'total_harga' => 90000,
            'status_pembayaran' => StatusPembayaran::Lunas,
            'tanggal_kunjungan' => now()->addDays(2)->toDateString(),
        ]);
        Pembayaran::factory()->for($pemesanan)->create([
            'jumlah' => 90000,
            'catatan' => 'Lunas di loket.',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.show', $pemesanan))
            ->assertOk()
            ->assertSee('Lunas di loket.')
            ->assertSee('90.000');
    }
}
