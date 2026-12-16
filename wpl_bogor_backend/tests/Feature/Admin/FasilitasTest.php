<?php

namespace Tests\Feature\Admin;

use App\Models\Fasilitas;
use App\Models\TarifFasilitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FasilitasTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_dapat_melihat_daftar_fasilitas(): void
    {
        Fasilitas::factory()->create(['nama' => 'Tour Galeri']);

        $this->actingAs($this->admin())
            ->get(route('admin.fasilitas.index'))
            ->assertOk()
            ->assertSee('Tour Galeri');
    }

    public function test_admin_dapat_menambah_fasilitas_dan_slug_dibuat_otomatis(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.fasilitas.store'), [
                'nama' => 'Ruang Diskusi',
                'deskripsi' => 'Ruang untuk diskusi kelompok.',
                'urutan' => 5,
                'aktif' => 1,
            ])
            ->assertRedirect(route('admin.fasilitas.index'));

        $this->assertDatabaseHas('fasilitas', [
            'nama' => 'Ruang Diskusi',
            'slug' => 'ruang-diskusi',
            'aktif' => 1,
            'urutan' => 5,
        ]);
    }

    public function test_slug_fasilitas_tetap_unik(): void
    {
        Fasilitas::factory()->create(['nama' => 'Ruang Diskusi']);

        $this->actingAs($this->admin())
            ->post(route('admin.fasilitas.store'), [
                'nama' => 'Ruang Diskusi',
                'urutan' => 6,
                'aktif' => 1,
            ]);

        $this->assertDatabaseHas('fasilitas', ['slug' => 'ruang-diskusi-2']);
    }

    public function test_admin_dapat_mengubah_fasilitas(): void
    {
        $fasilitas = Fasilitas::factory()->create(['nama' => 'Nama Lama']);

        $this->actingAs($this->admin())
            ->put(route('admin.fasilitas.update', $fasilitas), [
                'nama' => 'Nama Baru',
                'deskripsi' => 'Deskripsi baru.',
                'urutan' => 2,
                'aktif' => 0,
            ])
            ->assertRedirect(route('admin.fasilitas.edit', $fasilitas));

        $this->assertDatabaseHas('fasilitas', [
            'id_fasilitas' => $fasilitas->getKey(),
            'nama' => 'Nama Baru',
            'slug' => 'nama-baru',
            'aktif' => 0,
        ]);
    }

    public function test_admin_dapat_menghapus_fasilitas_beserta_tarif(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $tarif = TarifFasilitas::factory()->for($fasilitas)->create();

        $this->actingAs($this->admin())
            ->delete(route('admin.fasilitas.destroy', $fasilitas))
            ->assertRedirect(route('admin.fasilitas.index'));

        $this->assertDatabaseMissing('fasilitas', ['id_fasilitas' => $fasilitas->getKey()]);
        $this->assertDatabaseMissing('tarif_fasilitas', ['id_tarif_fasilitas' => $tarif->getKey()]);
    }

    public function test_validasi_nama_fasilitas_wajib_diisi(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.fasilitas.store'), [
                'nama' => '',
                'urutan' => 0,
                'aktif' => 1,
            ])
            ->assertSessionHasErrors('nama');
    }

    public function test_pengunjung_tidak_dapat_mengakses_fasilitas_admin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.fasilitas.index'))
            ->assertForbidden();
    }
}
