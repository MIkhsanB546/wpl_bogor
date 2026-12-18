<?php

namespace Tests\Feature\Seeder;

use App\Models\Fasilitas;
use App\Models\PengaturanSistem;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\PengaturanSistemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_fasilitas_seeder_membuat_fasilitas_dan_tarif_galeri(): void
    {
        $this->seed(FasilitasSeeder::class);

        $this->assertDatabaseCount('fasilitas', 5);
        $this->assertDatabaseHas('fasilitas', [
            'nama' => 'Tour Galeri',
            'slug' => 'tour-galeri',
            'aktif' => true,
        ]);

        $galeri = Fasilitas::where('slug', 'tour-galeri')->firstOrFail();

        $this->assertDatabaseHas('tarif_fasilitas', [
            'fasilitas_id' => $galeri->getKey(),
            'nama' => 'Tanpa Pemandu',
            'harga' => 15000,
            'satuan' => 'orang',
        ]);
        $this->assertDatabaseHas('tarif_fasilitas', [
            'fasilitas_id' => $galeri->getKey(),
            'nama' => 'Dengan Pemandu',
            'harga' => 25000,
            'satuan' => 'orang',
        ]);
        $this->assertDatabaseCount('tarif_fasilitas', 2);
    }

    public function test_fasilitas_seeder_idempoten(): void
    {
        $this->seed(FasilitasSeeder::class);
        $this->seed(FasilitasSeeder::class);

        $this->assertDatabaseCount('fasilitas', 5);
        $this->assertDatabaseCount('tarif_fasilitas', 2);
    }

    public function test_pengaturan_seeder_membuat_kontak(): void
    {
        $this->seed(PengaturanSistemSeeder::class);

        $this->assertDatabaseHas('pengaturan_sistem', [
            'kunci' => PengaturanSistem::KONTAK_WHATSAPP,
        ]);
        $this->assertDatabaseHas('pengaturan_sistem', [
            'kunci' => PengaturanSistem::KONTAK_EMAIL,
        ]);
        $this->assertDatabaseHas('pengaturan_sistem', [
            'kunci' => PengaturanSistem::KONTAK_INSTAGRAM,
        ]);
        $this->assertDatabaseHas('pengaturan_sistem', [
            'kunci' => PengaturanSistem::HARGA_SNACK,
            'nilai' => '0',
        ]);
    }
}
