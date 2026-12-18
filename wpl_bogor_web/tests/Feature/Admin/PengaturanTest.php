<?php

namespace Tests\Feature\Admin;

use App\Models\PengaturanSistem;
use App\Models\User;
use App\Services\PemesananService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengaturanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_melihat_pengaturan_kontak(): void
    {
        PengaturanSistem::simpan(PengaturanSistem::KONTAK_WHATSAPP, '628111');
        PengaturanSistem::simpan(PengaturanSistem::KONTAK_EMAIL, 'halo@example.com');
        PengaturanSistem::simpan(PengaturanSistem::KONTAK_INSTAGRAM, '@halo');
        PengaturanSistem::simpan(PengaturanSistem::HARGA_SNACK, '7500');

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.pengaturan.edit'))
            ->assertOk()
            ->assertSee('628111')
            ->assertSee('halo@example.com')
            ->assertSee('@halo')
            ->assertSee('7500');
    }

    public function test_admin_dapat_menyimpan_pengaturan_kontak(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.pengaturan.update'), [
                'kontak_whatsapp' => '628222',
                'kontak_email' => 'kontak@example.com',
                'kontak_instagram' => '@kontak',
                'harga_snack' => 5000,
            ])
            ->assertRedirect(route('admin.pengaturan.edit'));

        $this->assertDatabaseHas('pengaturan_sistem', [
            'kunci' => PengaturanSistem::KONTAK_WHATSAPP,
            'nilai' => '628222',
        ]);
        $this->assertDatabaseHas('pengaturan_sistem', [
            'kunci' => PengaturanSistem::KONTAK_EMAIL,
            'nilai' => 'kontak@example.com',
        ]);
        $this->assertDatabaseHas('pengaturan_sistem', [
            'kunci' => PengaturanSistem::KONTAK_INSTAGRAM,
            'nilai' => '@kontak',
        ]);
    }

    public function test_email_kontak_harus_valid(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.pengaturan.update'), [
                'kontak_whatsapp' => '628222',
                'kontak_email' => 'bukan-email',
                'kontak_instagram' => '@kontak',
                'harga_snack' => 5000,
            ])
            ->assertSessionHasErrors('kontak_email');
    }

    public function test_admin_dapat_mengubah_harga_snack(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.pengaturan.update'), [
                'kontak_whatsapp' => '628222',
                'kontak_email' => 'kontak@example.com',
                'kontak_instagram' => '@kontak',
                'harga_snack' => 7500,
            ])
            ->assertRedirect(route('admin.pengaturan.edit'));

        $this->assertDatabaseHas('pengaturan_sistem', [
            'kunci' => PengaturanSistem::HARGA_SNACK,
            'nilai' => '7500',
        ]);
    }

    public function test_harga_snack_baru_dipakai_untuk_pemesanan_berikutnya(): void
    {
        PengaturanSistem::simpan(PengaturanSistem::HARGA_SNACK, '7500');

        $pemesanan = app(PemesananService::class)->buat(User::factory()->create(), [
            'nama_kelompok' => 'Kelompok Uji',
            'jenis_kelompok' => 'Sekolah',
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
            'jumlah_anak' => 3,
            'jumlah_dewasa' => 1,
            'jumlah_snack' => 3,
            'fasilitas' => [],
        ]);

        $this->assertSame(7500, $pemesanan->harga_snack);
        $this->assertSame(22500, $pemesanan->subtotal_snack);
        $this->assertSame(22500, $pemesanan->total_harga);
    }

    public function test_harga_snack_kosong_atau_nol_berarti_gratis(): void
    {
        $this->assertSame(0, PengaturanSistem::hargaSnack());
        $this->assertSame('Gratis', PengaturanSistem::labelHargaSnack());

        PengaturanSistem::simpan(PengaturanSistem::HARGA_SNACK, '');

        $this->assertSame(0, PengaturanSistem::hargaSnack());
        $this->assertSame('Gratis', PengaturanSistem::labelHargaSnack());

        PengaturanSistem::simpan(PengaturanSistem::HARGA_SNACK, '0');

        $this->assertSame(0, PengaturanSistem::hargaSnack());
        $this->assertSame('Gratis', PengaturanSistem::labelHargaSnack());
    }

    public function test_admin_dapat_menyimpan_harga_snack_kosong_untuk_snack_gratis(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.pengaturan.update'), [
                'kontak_whatsapp' => '628222',
                'kontak_email' => 'kontak@example.com',
                'kontak_instagram' => '@kontak',
                'harga_snack' => '',
            ])
            ->assertRedirect(route('admin.pengaturan.edit'));

        $this->assertDatabaseHas('pengaturan_sistem', [
            'kunci' => PengaturanSistem::HARGA_SNACK,
            'nilai' => '0',
        ]);
        $this->assertSame(0, PengaturanSistem::hargaSnack());
    }

    public function test_halaman_pengaturan_menampilkan_status_snack_gratis(): void
    {
        PengaturanSistem::simpan(PengaturanSistem::HARGA_SNACK, '0');

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.pengaturan.edit'))
            ->assertOk()
            ->assertSee('Saat ini snack gratis.');
    }

    public function test_snack_gratis_tidak_menambah_total_pemesanan(): void
    {
        PengaturanSistem::simpan(PengaturanSistem::HARGA_SNACK, '0');

        $pemesanan = app(PemesananService::class)->buat(User::factory()->create(), [
            'nama_kelompok' => 'Kelompok Tanpa Biaya Snack',
            'jenis_kelompok' => 'Sekolah',
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
            'jumlah_anak' => 3,
            'jumlah_dewasa' => 1,
            'jumlah_snack' => 3,
            'fasilitas' => [],
        ]);

        $this->assertSame(0, $pemesanan->harga_snack);
        $this->assertSame(0, $pemesanan->subtotal_snack);
        $this->assertSame(0, $pemesanan->total_harga);
    }

    public function test_pengunjung_tidak_dapat_mengakses_pengaturan(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.pengaturan.edit'))
            ->assertForbidden();
    }
}
