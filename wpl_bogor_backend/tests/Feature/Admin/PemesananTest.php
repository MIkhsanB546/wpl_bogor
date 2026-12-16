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

    public function test_daftar_pemesanan_terurut_tanggal_kunjungan_terdekat_secara_bawaan(): void
    {
        Pemesanan::factory()->create([
            'nama_kelompok' => 'Grup Ketiga',
            'tanggal_kunjungan' => now()->addDays(9)->toDateString(),
        ]);
        Pemesanan::factory()->create([
            'nama_kelompok' => 'Grup Pertama',
            'tanggal_kunjungan' => now()->addDays(2)->toDateString(),
        ]);
        Pemesanan::factory()->create([
            'nama_kelompok' => 'Grup Kedua',
            'tanggal_kunjungan' => now()->addDays(5)->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.index'))
            ->assertOk()
            ->assertSeeInOrder(['Grup Pertama', 'Grup Kedua', 'Grup Ketiga']);
    }

    public function test_daftar_pemesanan_dapat_diurutkan_berdasarkan_tanggal_terjauh(): void
    {
        Pemesanan::factory()->create([
            'nama_kelompok' => 'Grup Dekat',
            'tanggal_kunjungan' => now()->addDays(2)->toDateString(),
        ]);
        Pemesanan::factory()->create([
            'nama_kelompok' => 'Grup Jauh',
            'tanggal_kunjungan' => now()->addDays(9)->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.index', ['sort' => 'tanggal_kunjungan:desc']))
            ->assertOk()
            ->assertSeeInOrder(['Grup Jauh', 'Grup Dekat']);
    }

    public function test_daftar_pemesanan_dapat_memfilter_status_pembayaran(): void
    {
        Pemesanan::factory()->disetujui()->create([
            'nama_kelompok' => 'Grup Lunas',
            'status_pembayaran' => StatusPembayaran::Lunas,
        ]);
        Pemesanan::factory()->disetujui()->create([
            'nama_kelompok' => 'Grup Belum Bayar',
            'status_pembayaran' => StatusPembayaran::BelumDibayar,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.index', [
                'status_pembayaran' => StatusPembayaran::Lunas->value,
            ]))
            ->assertOk()
            ->assertSee('Grup Lunas')
            ->assertDontSee('Grup Belum Bayar');
    }

    public function test_daftar_pemesanan_dapat_dicari_berdasarkan_nama_pemesan(): void
    {
        $pembuat = User::factory()->create([
            'nama' => 'Rani Pengunjung',
            'email' => 'rani@example.com',
        ]);
        Pemesanan::factory()->for($pembuat, 'pengguna')->create([
            'nama_kelompok' => 'Grup Rani',
        ]);
        Pemesanan::factory()->create(['nama_kelompok' => 'Grup Lain']);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.index', ['q' => 'Rani']))
            ->assertOk()
            ->assertSee('Grup Rani')
            ->assertDontSee('Grup Lain');
    }

    public function test_daftar_dan_detail_pemesanan_menampilkan_petugas_konfirmasi(): void
    {
        $petugas = User::factory()->admin()->create(['nama' => 'Petugas Konfirmasi']);
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'nama_kelompok' => 'Grup Terkonfirmasi',
            'dikonfirmasi_oleh' => $petugas->getKey(),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.index'))
            ->assertOk()
            ->assertSee('Petugas Konfirmasi');

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.show', $pemesanan))
            ->assertOk()
            ->assertSee('Petugas konfirmasi')
            ->assertSee('Petugas Konfirmasi');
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

    public function test_detail_pemesanan_menampilkan_snack_gratis(): void
    {
        $pemesanan = Pemesanan::factory()->create([
            'nama_kelompok' => 'SD Snack Gratis',
            'jumlah_snack' => 10,
            'harga_snack' => 0,
            'subtotal_snack' => 0,
            'total_harga' => 180000,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.show', $pemesanan))
            ->assertOk()
            ->assertSee('10 porsi')
            ->assertSee('Gratis');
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
            'pemesanan_id' => $pemesanan->getKey(),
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
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::Disetujui->value,
            'dikonfirmasi_oleh' => $admin->getKey(),
        ]);
        $this->assertDatabaseHas('riwayat_pemesanan', [
            'pemesanan_id' => $pemesanan->getKey(),
            'pengguna_id' => $admin->getKey(),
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
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::Ditolak->value,
        ]);
        $this->assertDatabaseHas('riwayat_pemesanan', [
            'pemesanan_id' => $pemesanan->getKey(),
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
            'id_pemesanan' => $pemesanan->getKey(),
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
