<?php

namespace Tests\Feature;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemesananSelesaiOtomatisTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemesanan_lunas_yang_tanggal_kunjungannya_lewat_ditandai_selesai(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'status_pembayaran' => StatusPembayaran::Lunas,
            'tanggal_kunjungan' => now()->subDay()->toDateString(),
        ]);

        $this->artisan('pemesanan:selesaikan-otomatis')
            ->expectsOutput('1 pemesanan ditandai selesai otomatis.')
            ->assertSuccessful();

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::Selesai->value,
        ]);
        $this->assertDatabaseHas('riwayat_pemesanan', [
            'pemesanan_id' => $pemesanan->getKey(),
            'pengguna_id' => null,
            'status_lama' => StatusPemesanan::Disetujui->value,
            'status_baru' => StatusPemesanan::Selesai->value,
            'catatan' => 'Tanggal kunjungan telah lewat dan pembayaran lunas; status ditandai selesai otomatis.',
        ]);
    }

    public function test_pemesanan_yang_belum_memenuhi_syarat_tidak_ditandai_selesai(): void
    {
        $belumLunas = Pemesanan::factory()->disetujui()->create([
            'status_pembayaran' => StatusPembayaran::BelumDibayar,
            'tanggal_kunjungan' => now()->subDay()->toDateString(),
        ]);
        $hariIni = Pemesanan::factory()->disetujui()->create([
            'status_pembayaran' => StatusPembayaran::Lunas,
            'tanggal_kunjungan' => now()->toDateString(),
        ]);
        $akanDatang = Pemesanan::factory()->disetujui()->create([
            'status_pembayaran' => StatusPembayaran::Lunas,
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
        ]);
        $belumDisetujui = Pemesanan::factory()->create([
            'status_pembayaran' => StatusPembayaran::Lunas,
            'tanggal_kunjungan' => now()->subDay()->toDateString(),
        ]);

        $this->artisan('pemesanan:selesaikan-otomatis')
            ->expectsOutput('0 pemesanan ditandai selesai otomatis.')
            ->assertSuccessful();

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $belumLunas->getKey(),
            'status' => StatusPemesanan::Disetujui->value,
        ]);
        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $hariIni->getKey(),
            'status' => StatusPemesanan::Disetujui->value,
        ]);
        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $akanDatang->getKey(),
            'status' => StatusPemesanan::Disetujui->value,
        ]);
        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $belumDisetujui->getKey(),
            'status' => StatusPemesanan::MenungguPersetujuan->value,
        ]);
    }

    public function test_perintah_aman_dijalankan_berulang(): void
    {
        Pemesanan::factory()->disetujui()->create([
            'status_pembayaran' => StatusPembayaran::Lunas,
            'tanggal_kunjungan' => now()->subDays(2)->toDateString(),
        ]);

        $this->artisan('pemesanan:selesaikan-otomatis')
            ->expectsOutput('1 pemesanan ditandai selesai otomatis.')
            ->assertSuccessful();

        $this->artisan('pemesanan:selesaikan-otomatis')
            ->expectsOutput('0 pemesanan ditandai selesai otomatis.')
            ->assertSuccessful();

        $this->assertSame(
            1,
            Pemesanan::where('status', StatusPemesanan::Selesai->value)->count(),
        );
    }

    public function test_membuka_daftar_pemesanan_admin_menyelesaikan_pemesanan_lunas_yang_lewat(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'status_pembayaran' => StatusPembayaran::Lunas,
            'tanggal_kunjungan' => now()->subDay()->toDateString(),
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.pemesanan.index'))
            ->assertOk();

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::Selesai->value,
        ]);
    }
}
