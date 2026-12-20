<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenggunaGapTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_pengguna_dapat_disaring_berdasarkan_status(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['nama' => 'Super Utama']);
        User::factory()->create(['nama' => 'Pengunjung Aktif', 'aktif' => true]);
        User::factory()->tidakAktif()->create(['nama' => 'Pengunjung Nonaktif']);

        $this->actingAs($superAdmin)
            ->get(route('admin.pengguna.index', ['status' => 'aktif']))
            ->assertOk()
            ->assertSee('Pengunjung Aktif')
            ->assertDontSee('Pengunjung Nonaktif');

        $this->actingAs($superAdmin)
            ->get(route('admin.pengguna.index', ['status' => 'nonaktif']))
            ->assertOk()
            ->assertSee('Pengunjung Nonaktif')
            ->assertDontSee('Pengunjung Aktif');
    }

    public function test_validasi_pengguna_menolak_peran_tidak_valid(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->post(route('admin.pengguna.store'), [
                'nama' => 'Pengguna Baru',
                'email' => 'baru@example.com',
                'role' => 'role_ngawur',
                'aktif' => 1,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'baru@example.com']);
    }

    public function test_pengguna_baru_wajib_mengisi_kata_sandi(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->post(route('admin.pengguna.store'), [
                'nama' => 'Pengguna Tanpa Sandi',
                'email' => 'tanpasandi@example.com',
                'role' => Role::Admin->value,
                'aktif' => 1,
            ])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'tanpasandi@example.com']);
    }

    public function test_super_admin_tidak_dapat_menonaktifkan_super_admin_aktif_terakhir(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $lain = User::factory()->superAdmin()->create(['aktif' => false]);

        $this->actingAs($superAdmin)
            ->post(route('admin.pengguna.status', $lain))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertTrue($lain->fresh()->aktif);

        $this->actingAs($superAdmin)
            ->post(route('admin.pengguna.status', $lain));

        $this->assertFalse($lain->fresh()->aktif);
        $this->assertTrue($superAdmin->fresh()->aktif);

        $this->actingAs($superAdmin)
            ->post(route('admin.pengguna.status', $superAdmin))
            ->assertSessionHasErrors('aktif');
    }
}
