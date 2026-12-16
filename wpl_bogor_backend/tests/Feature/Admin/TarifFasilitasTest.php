<?php

namespace Tests\Feature\Admin;

use App\Models\Fasilitas;
use App\Models\TarifFasilitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarifFasilitasTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_dapat_menambah_tarif(): void
    {
        $fasilitas = Fasilitas::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.fasilitas.tarif.store', $fasilitas), [
                'nama' => 'Tanpa Pemandu',
                'harga' => 15000,
                'satuan' => 'orang',
                'urutan' => 1,
                'aktif' => 1,
            ])
            ->assertRedirect(route('admin.fasilitas.edit', $fasilitas));

        $this->assertDatabaseHas('tarif_fasilitas', [
            'fasilitas_id' => $fasilitas->getKey(),
            'nama' => 'Tanpa Pemandu',
            'harga' => 15000,
            'satuan' => 'orang',
        ]);
    }

    public function test_admin_dapat_mengubah_tarif(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $tarif = TarifFasilitas::factory()->for($fasilitas)->create([
            'nama' => 'Tarif Lama',
            'harga' => 10000,
        ]);

        $this->actingAs($this->admin())
            ->put(route('admin.fasilitas.tarif.update', [$fasilitas, $tarif]), [
                'nama' => 'Dengan Pemandu',
                'harga' => 25000,
                'satuan' => 'orang',
                'urutan' => 2,
                'aktif' => 1,
            ])
            ->assertRedirect(route('admin.fasilitas.edit', $fasilitas));

        $this->assertDatabaseHas('tarif_fasilitas', [
            'id_tarif_fasilitas' => $tarif->getKey(),
            'nama' => 'Dengan Pemandu',
            'harga' => 25000,
        ]);
    }

    public function test_admin_dapat_menghapus_tarif(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $tarif = TarifFasilitas::factory()->for($fasilitas)->create();

        $this->actingAs($this->admin())
            ->delete(route('admin.fasilitas.tarif.destroy', [$fasilitas, $tarif]))
            ->assertRedirect(route('admin.fasilitas.edit', $fasilitas));

        $this->assertDatabaseMissing('tarif_fasilitas', ['id_tarif_fasilitas' => $tarif->getKey()]);
    }

    public function test_tarif_tidak_dapat_diubah_melalui_fasilitas_lain(): void
    {
        $fasilitasA = Fasilitas::factory()->create();
        $fasilitasB = Fasilitas::factory()->create();
        $tarif = TarifFasilitas::factory()->for($fasilitasB)->create();

        $this->actingAs($this->admin())
            ->put(route('admin.fasilitas.tarif.update', [$fasilitasA, $tarif]), [
                'nama' => 'Diubah',
                'harga' => 1000,
                'satuan' => 'orang',
                'urutan' => 1,
                'aktif' => 1,
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('tarif_fasilitas', ['id_tarif_fasilitas' => $tarif->getKey(), 'nama' => 'Diubah']);
    }

    public function test_harga_tarif_tidak_boleh_negatif(): void
    {
        $fasilitas = Fasilitas::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.fasilitas.tarif.store', $fasilitas), [
                'nama' => 'Tarif Salah',
                'harga' => -1,
                'satuan' => 'orang',
                'urutan' => 1,
                'aktif' => 1,
            ])
            ->assertSessionHasErrors('harga');
    }
}
