<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanGapTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_laporan_dapat_difilter_status_pembayaran(): void
    {
        Pemesanan::factory()->disetujui()->create([
            'nama_kelompok' => 'Grup Sudah Lunas',
            'status_pembayaran' => StatusPembayaran::Lunas,
            'tanggal_kunjungan' => now()->toDateString(),
        ]);
        Pemesanan::factory()->disetujui()->create([
            'nama_kelompok' => 'Grup Belum Bayar',
            'status_pembayaran' => StatusPembayaran::BelumDibayar,
            'tanggal_kunjungan' => now()->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.laporan.index', [
                'status_pembayaran' => StatusPembayaran::Lunas->value,
            ]))
            ->assertOk()
            ->assertSee('Grup Sudah Lunas')
            ->assertDontSee('Grup Belum Bayar');
    }

    public function test_laporan_menolak_filter_status_tidak_valid(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.laporan.index', ['status' => 'status_ngawur']))
            ->assertSessionHasErrors('status');
    }

    public function test_laporan_menolak_sort_tidak_valid(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.laporan.index', ['sort' => 'kolom_ngawur:asc']))
            ->assertSessionHasErrors('sort');
    }

    public function test_laporan_menyelesaikan_otomatis_pemesanan_lunas_yang_terlewat(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'status_pembayaran' => StatusPembayaran::Lunas,
            'tanggal_kunjungan' => now()->subDay()->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.laporan.index', [
                'dari' => now()->subDays(3)->toDateString(),
                'sampai' => now()->toDateString(),
            ]))
            ->assertOk();

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::Selesai->value,
        ]);
    }
}
