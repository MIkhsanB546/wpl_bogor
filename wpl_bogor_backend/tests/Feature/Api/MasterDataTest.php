<?php

namespace Tests\Feature\Api;

use App\Models\Fasilitas;
use App\Models\PengaturanSistem;
use App\Models\TarifFasilitas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_fasilitas_mengembalikan_fasilitas_aktif_dengan_tarif(): void
    {
        $galeri = Fasilitas::factory()->create([
            'nama' => 'Tour Galeri',
            'urutan' => 1,
        ]);

        TarifFasilitas::factory()->for($galeri)->create([
            'nama' => 'Tanpa Pemandu',
            'harga' => 15000,
            'urutan' => 1,
        ]);
        TarifFasilitas::factory()->for($galeri)->create([
            'nama' => 'Dengan Pemandu',
            'harga' => 25000,
            'urutan' => 2,
        ]);

        Fasilitas::factory()->create([
            'nama' => 'Fasilitas Nonaktif',
            'aktif' => false,
            'urutan' => 2,
        ]);

        $this->getJson('/api/v1/fasilitas')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.nama', 'Tour Galeri')
            ->assertJsonPath('data.0.harga_mulai', 15000)
            ->assertJsonCount(2, 'data.0.tarif')
            ->assertJsonPath('data.0.tarif.0.nama', 'Tanpa Pemandu')
            ->assertJsonPath('data.0.tarif.1.nama', 'Dengan Pemandu')
            ->assertJsonMissing(['nama' => 'Fasilitas Nonaktif']);
    }

    public function test_fasilitas_gratis_memiliki_harga_mulai_nol(): void
    {
        Fasilitas::factory()->create([
            'nama' => 'Ruang Baca',
            'urutan' => 1,
        ]);

        $this->getJson('/api/v1/fasilitas')
            ->assertOk()
            ->assertJsonPath('data.0.nama', 'Ruang Baca')
            ->assertJsonPath('data.0.harga_mulai', 0)
            ->assertJsonCount(0, 'data.0.tarif');
    }

    public function test_tarif_nonaktif_tidak_muncul_di_api(): void
    {
        $galeri = Fasilitas::factory()->create([
            'nama' => 'Tour Galeri',
            'urutan' => 1,
        ]);

        TarifFasilitas::factory()->for($galeri)->create([
            'nama' => 'Tarif Aktif',
            'harga' => 10000,
            'aktif' => true,
        ]);
        TarifFasilitas::factory()->for($galeri)->create([
            'nama' => 'Tarif Nonaktif',
            'harga' => 20000,
            'aktif' => false,
        ]);

        $this->getJson('/api/v1/fasilitas')
            ->assertOk()
            ->assertJsonCount(1, 'data.0.tarif')
            ->assertJsonPath('data.0.tarif.0.nama', 'Tarif Aktif');
    }

    public function test_api_kontak_mengembalikan_pengaturan_sistem(): void
    {
        PengaturanSistem::simpan(PengaturanSistem::KONTAK_WHATSAPP, '628123');
        PengaturanSistem::simpan(PengaturanSistem::KONTAK_EMAIL, 'info@example.com');
        PengaturanSistem::simpan(PengaturanSistem::KONTAK_INSTAGRAM, '@wplbogor');

        $this->getJson('/api/v1/pengaturan/kontak')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.whatsapp', '628123')
            ->assertJsonPath('data.email', 'info@example.com')
            ->assertJsonPath('data.instagram', '@wplbogor')
            ->assertJsonPath('data.harga_snack', 5000);
    }

    public function test_api_kontak_mengembalikan_string_kosong_jika_belum_diatur(): void
    {
        $this->getJson('/api/v1/pengaturan/kontak')
            ->assertOk()
            ->assertJsonPath('data.whatsapp', '')
            ->assertJsonPath('data.email', '')
            ->assertJsonPath('data.instagram', '');
    }
}
