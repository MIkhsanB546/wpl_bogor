<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Models\Fasilitas;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\TarifFasilitas;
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

    public function test_kode_pemesanan_pada_daftar_menautkan_ke_halaman_detail(): void
    {
        $pemesanan = Pemesanan::factory()->create(['kode_pemesanan' => 'WPL-TEST-001']);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.index'));

        $response->assertOk();
        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote(route('admin.pemesanan.show', $pemesanan), '/').'"[^>]*>\s*WPL-TEST-001/',
            $response->getContent(),
        );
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

    public function test_admin_dapat_membuka_form_edit_pemesanan(): void
    {
        $pemesanan = Pemesanan::factory()->create(['nama_kelompok' => 'SMA Harapan']);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.edit', $pemesanan))
            ->assertOk()
            ->assertSee('Edit Pemesanan')
            ->assertSee('SMA Harapan');
    }

    public function test_pemesanan_disetujui_belum_dibayar_dapat_diubah(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'status_pembayaran' => StatusPembayaran::BelumDibayar,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.edit', $pemesanan))
            ->assertOk()
            ->assertSee('Edit Pemesanan');
    }

    public function test_admin_dapat_memperbarui_pemesanan_dan_total_dihitung_ulang(): void
    {
        $fasilitas = Fasilitas::factory()->create(['nama' => 'Tour Galeri']);
        $tarif = TarifFasilitas::factory()->create([
            'fasilitas_id' => $fasilitas->getKey(),
            'nama' => 'Dewasa',
            'harga' => 10000,
        ]);
        $pemesanan = Pemesanan::factory()->create([
            'nama_kelompok' => 'Grup Lama',
            'jumlah_anak' => 5,
            'jumlah_dewasa' => 5,
            'jumlah_snack' => 5,
            'harga_snack' => 5000,
            'subtotal_snack' => 25000,
            'total_harga' => 125000,
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.pemesanan.update', $pemesanan), [
                'nama_kelompok' => 'Grup Baru',
                'jenis_kelompok' => 'Sekolah',
                'tanggal_kunjungan' => now()->addDays(5)->toDateString(),
                'jumlah_anak' => 10,
                'jumlah_dewasa' => 2,
                'jumlah_snack' => 10,
                'catatan' => 'Catatan baru',
                'catatan_perubahan' => 'Peserta diperbarui.',
                'fasilitas' => [
                    [
                        'fasilitas_id' => $fasilitas->getKey(),
                        'tarif_fasilitas_id' => $tarif->getKey(),
                    ],
                ],
            ])
            ->assertRedirect(route('admin.pemesanan.show', $pemesanan));

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'nama_kelompok' => 'Grup Baru',
            'jenis_kelompok' => 'Sekolah',
            'jumlah_anak' => 10,
            'jumlah_dewasa' => 2,
            'jumlah_peserta' => 12,
            'jumlah_snack' => 10,
            'harga_snack' => 5000,
            'subtotal_snack' => 50000,
            'total_harga' => 170000,
            'catatan' => 'Catatan baru',
            'status' => StatusPemesanan::MenungguPersetujuan->value,
        ]);

        $this->assertDatabaseHas('pemesanan_fasilitas', [
            'pemesanan_id' => $pemesanan->getKey(),
            'fasilitas_id' => $fasilitas->getKey(),
            'nama_fasilitas' => 'Tour Galeri',
            'tarif_fasilitas_id' => $tarif->getKey(),
            'nama_tarif' => 'Dewasa',
            'harga_satuan' => 10000,
            'subtotal' => 120000,
        ]);

        $this->assertDatabaseHas('riwayat_pemesanan', [
            'pemesanan_id' => $pemesanan->getKey(),
            'pengguna_id' => $admin->getKey(),
            'status_lama' => StatusPemesanan::MenungguPersetujuan->value,
            'status_baru' => StatusPemesanan::MenungguPersetujuan->value,
            'catatan' => 'Data pemesanan diperbarui oleh admin. Catatan: Peserta diperbarui.',
        ]);
    }

    public function test_snack_gratis_tetap_gratis_saat_pemesanan_diubah(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $pemesanan = Pemesanan::factory()->create([
            'nama_kelompok' => 'Grup Snack Gratis',
            'jumlah_anak' => 4,
            'jumlah_dewasa' => 1,
            'jumlah_snack' => 4,
            'harga_snack' => 0,
            'subtotal_snack' => 0,
            'total_harga' => 0,
        ]);

        $this->actingAs($this->admin())
            ->put(route('admin.pemesanan.update', $pemesanan), [
                'nama_kelompok' => 'Grup Snack Gratis',
                'jenis_kelompok' => 'Sekolah',
                'tanggal_kunjungan' => now()->addDays(3)->toDateString(),
                'jumlah_anak' => 6,
                'jumlah_dewasa' => 1,
                'jumlah_snack' => 6,
                'fasilitas' => [
                    [
                        'fasilitas_id' => $fasilitas->getKey(),
                        'tarif_fasilitas_id' => null,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.pemesanan.show', $pemesanan));

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'jumlah_peserta' => 7,
            'jumlah_snack' => 6,
            'harga_snack' => 0,
            'subtotal_snack' => 0,
            'total_harga' => 0,
        ]);
    }

    public function test_pemesanan_yang_sudah_lunas_tidak_dapat_diubah(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'status_pembayaran' => StatusPembayaran::Lunas,
        ]);

        Pembayaran::factory()->create([
            'pemesanan_id' => $pemesanan->getKey(),
            'jumlah' => 90000,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.edit', $pemesanan))
            ->assertForbidden();

        $this->actingAs($this->admin())
            ->put(route('admin.pemesanan.update', $pemesanan), [])
            ->assertForbidden();
    }

    public function test_pemesanan_yang_sudah_selesai_tidak_dapat_diubah(): void
    {
        $pemesanan = Pemesanan::factory()->create([
            'status' => StatusPemesanan::Selesai,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.pemesanan.edit', $pemesanan))
            ->assertForbidden();
    }

    public function test_perubahan_pemesanan_wajib_mengisi_data_utama(): void
    {
        $pemesanan = Pemesanan::factory()->create();

        $this->actingAs($this->admin())
            ->put(route('admin.pemesanan.update', $pemesanan), [])
            ->assertSessionHasErrors([
                'nama_kelompok',
                'jenis_kelompok',
                'tanggal_kunjungan',
                'jumlah_anak',
                'jumlah_dewasa',
                'fasilitas',
            ]);
    }

    public function test_pengunjung_tidak_dapat_mengubah_pemesanan(): void
    {
        $pemesanan = Pemesanan::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('admin.pemesanan.edit', $pemesanan))
            ->assertForbidden();
    }
}
