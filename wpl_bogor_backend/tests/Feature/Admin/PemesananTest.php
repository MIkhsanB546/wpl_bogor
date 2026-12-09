<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemesananTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_dapat_melihat_daftar_pemesanan(): void
    {
        Pemesanan::factory()->create(['nama_kelompok' => 'SMP Cendekia']);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.index'))
            ->assertOk()
            ->assertSee('SMP Cendekia');
    }

    public function test_admin_dapat_memfilter_status(): void
    {
        Pemesanan::factory()->create(['nama_kelompok' => 'Grup Antre']);
        Pemesanan::factory()->disetujui()->create(['nama_kelompok' => 'Grup Lulus']);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.index', ['status' => StatusPemesanan::Disetujui->value]))
            ->assertOk()
            ->assertSee('Grup Lulus')
            ->assertDontSee('Grup Antre');
    }

    public function test_admin_dapat_melihat_detail_pemesanan(): void
    {
        $pemesanan = Pemesanan::factory()->create(['nama_kelompok' => 'SMA Harapan']);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.show', $pemesanan))
            ->assertOk()
            ->assertSee('SMA Harapan');
    }

    public function test_detail_pemesanan_menampilkan_ringkasan_dan_langkah_berikutnya(): void
    {
        $pemesanan = Pemesanan::factory()->create([
            'nama_kelompok' => 'SMA Harapan',
            'total_harga' => 750000,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.show', $pemesanan))
            ->assertOk()
            ->assertSee('Perlu tindakan')
            ->assertSee('Pemesanan baru. Tinjau, lalu setujui, tawarkan tanggal alternatif, atau tolak.')
            ->assertSee('Tanggal kunjungan')
            ->assertSee('Total tagihan')
            ->assertSee('Setujui Pemesanan')
            ->assertSee('Tawarkan tanggal alternatif')
            ->assertSee('Tolak pemesanan');
    }

    public function test_detail_pemesanan_menampilkan_biaya_snack(): void
    {
        $pemesanan = Pemesanan::factory()->create([
            'nama_kelompok' => 'SD Snack',
            'jumlah_snack' => 10,
            'harga_snack' => 5000,
            'subtotal_snack' => 50000,
            'total_harga' => 230000,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.show', $pemesanan))
            ->assertOk()
            ->assertSee('Snack')
            ->assertSee('10 porsi')
            ->assertSee('Rp 5.000')
            ->assertSee('Rp 50.000')
            ->assertSee('Rp 230.000');
    }

    public function test_detail_pemesanan_disetujui_menampilkan_aksi_pembayaran_dan_selesai(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'total_harga' => 90000,
            'tanggal_kunjungan' => now()->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.show', $pemesanan))
            ->assertOk()
            ->assertSee('Catat Pembayaran Lunas')
            ->assertSee('Tandai Selesai')
            ->assertSee('Pembayaran belum dicatat');
    }

    public function test_detail_pemesanan_lunas_menampilkan_data_pembayaran(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'total_harga' => 90000,
            'status_pembayaran' => StatusPembayaran::Lunas,
            'tanggal_kunjungan' => now()->addDays(2)->toDateString(),
        ]);

        Pembayaran::factory()->create([
            'pemesanan_id' => $pemesanan->id,
            'jumlah' => 90000,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.show', $pemesanan))
            ->assertOk()
            ->assertSee('Jumlah dibayar')
            ->assertSee('Tunai')
            ->assertSee('Pembayaran sudah lunas')
            ->assertDontSee('Catat Pembayaran Lunas')
            ->assertDontSee('Tandai Selesai');
    }

    public function test_admin_dapat_menyetujui_pemesanan(): void
    {
        $pemesanan = Pemesanan::factory()->create(['total_harga' => 50000]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.pemesanan.setujui', $pemesanan), [
                'catatan' => 'Jadwal tersedia.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pemesanan', [
            'id' => $pemesanan->id,
            'status' => StatusPemesanan::Disetujui->value,
        ]);
        $this->assertDatabaseHas('riwayat_pemesanan', [
            'pemesanan_id' => $pemesanan->id,
            'pengguna_id' => $admin->id,
            'status_lama' => StatusPemesanan::MenungguPersetujuan->value,
            'status_baru' => StatusPemesanan::Disetujui->value,
            'catatan' => 'Jadwal tersedia.',
        ]);
    }

    public function test_admin_dapat_menolak_pemesanan_dengan_alasan(): void
    {
        $pemesanan = Pemesanan::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.pemesanan.tolak', $pemesanan), [
                'alasan' => 'Tanggal sudah penuh.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pemesanan', [
            'id' => $pemesanan->id,
            'status' => StatusPemesanan::Ditolak->value,
        ]);
        $this->assertDatabaseHas('riwayat_pemesanan', [
            'pemesanan_id' => $pemesanan->id,
            'status_baru' => StatusPemesanan::Ditolak->value,
            'catatan' => 'Tanggal sudah penuh.',
        ]);
    }

    public function test_alasan_penolakan_wajib_diisi(): void
    {
        $pemesanan = Pemesanan::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.pemesanan.tolak', $pemesanan), ['alasan' => ''])
            ->assertSessionHasErrors('alasan');

        $this->assertDatabaseHas('pemesanan', [
            'id' => $pemesanan->id,
            'status' => StatusPemesanan::MenungguPersetujuan->value,
        ]);
    }

    public function test_pemesanan_yang_sudah_diproses_tidak_dapat_disetujui_lagi(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.pemesanan.setujui', $pemesanan))
            ->assertForbidden();
    }

    public function test_pengunjung_tidak_dapat_mengakses_pemesanan_admin(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.pemesanan.index'))
            ->assertForbidden();
    }
}
