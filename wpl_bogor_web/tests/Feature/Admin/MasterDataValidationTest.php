<?php

namespace Tests\Feature\Admin;

use App\Models\Fasilitas;
use App\Models\TarifFasilitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MasterDataValidationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_validasi_fasilitas_urutan_dan_panjang_nama(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.fasilitas.store'), [
                'nama' => Str::repeat('a', 101),
                'urutan' => 1000,
                'aktif' => 1,
            ])
            ->assertSessionHasErrors(['nama', 'urutan']);

        $this->actingAs($this->admin())
            ->post(route('admin.fasilitas.store'), [
                'nama' => 'Fasilitas Valid',
                'urutan' => -1,
                'aktif' => 1,
            ])
            ->assertSessionHasErrors('urutan');

        $this->assertDatabaseCount('fasilitas', 0);
    }

    public function test_fasilitas_nonaktif_tidak_muncul_di_api_publik_setelah_dinonaktifkan(): void
    {
        $fasilitas = Fasilitas::factory()->create([
            'nama' => 'Fasilitas Akan Nonaktif',
            'aktif' => true,
        ]);
        $tetapAktif = Fasilitas::factory()->create(['nama' => 'Fasilitas Tetap Aktif']);

        $this->getJson('/api/v1/fasilitas')
            ->assertOk()
            ->assertJsonFragment(['nama' => 'Fasilitas Akan Nonaktif']);

        $this->actingAs($this->admin())
            ->put(route('admin.fasilitas.update', $fasilitas), [
                'nama' => $fasilitas->nama,
                'deskripsi' => $fasilitas->deskripsi,
                'urutan' => $fasilitas->urutan,
                'aktif' => 0,
            ])
            ->assertRedirect(route('admin.fasilitas.edit', $fasilitas));

        $response = $this->getJson('/api/v1/fasilitas')->assertOk();
        $response->assertJsonFragment(['nama' => $tetapAktif->nama]);
        $response->assertJsonMissing(['nama' => 'Fasilitas Akan Nonaktif']);
    }

    public function test_validasi_tarif_satuan_dan_urutan(): void
    {
        $fasilitas = Fasilitas::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.fasilitas.tarif.store', $fasilitas), [
                'nama' => 'Tarif Valid',
                'harga' => 10000,
                'satuan' => '',
                'urutan' => 1000,
                'aktif' => 1,
            ])
            ->assertSessionHasErrors(['satuan', 'urutan']);

        $this->assertDatabaseCount('tarif_fasilitas', 0);
    }

    public function test_tarif_tidak_dapat_diedit_atau_dihapus_melalui_fasilitas_lain(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();
        $tarif = TarifFasilitas::factory()->for($fasilitasB)->create([
            'nama' => 'Tarif Asli',
            'harga' => 12000,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.fasilitas.tarif.edit', [$fasilitasA, $tarif]))
            ->assertNotFound();

        $this->actingAs($this->admin())
            ->delete(route('admin.fasilitas.tarif.destroy', [$fasilitasA, $tarif]))
            ->assertNotFound();

        $this->assertDatabaseHas('tarif_fasilitas', [
            'id_tarif_fasilitas' => $tarif->getKey(),
            'nama' => 'Tarif Asli',
            'harga' => 12000,
        ]);
    }

    public function test_validasi_pengaturan_harga_snack_negatif_dan_terlalu_besar(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), [
                'harga_snack' => -1,
            ])
            ->assertSessionHasErrors('harga_snack');

        $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), [
                'harga_snack' => 1000001,
            ])
            ->assertSessionHasErrors('harga_snack');

        $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), [
                'harga_snack' => 'bukan-angka',
            ])
            ->assertSessionHasErrors('harga_snack');

        $this->assertDatabaseMissing('pengaturan_sistem', ['kunci' => 'harga_snack']);
    }
}
