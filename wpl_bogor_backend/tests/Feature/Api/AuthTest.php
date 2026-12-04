<?php

namespace Tests\Feature\Api;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengunjung_dapat_registrasi(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'nama' => 'Budi',
            'email' => 'budi@example.com',
            'kata_sandi' => 'password123',
            'kata_sandi_confirmation' => 'password123',
            'nomor_telepon' => '08123456789',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pengguna.email', 'budi@example.com')
            ->assertJsonPath('data.pengguna.peran', 'pengunjung')
            ->assertJsonStructure(['data' => ['token']]);

        $this->assertDatabaseHas('pengguna', [
            'email' => 'budi@example.com',
            'peran' => 'pengunjung',
            'aktif' => true,
        ]);
    }

    public function test_pengunjung_dapat_login(): void
    {
        $pengguna = Pengguna::factory()->create([
            'email' => 'budi@example.com',
            'kata_sandi' => 'password123',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'budi@example.com',
            'kata_sandi' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pengguna.id', $pengguna->id)
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_login_gagal_jika_kata_sandi_salah(): void
    {
        Pengguna::factory()->create([
            'email' => 'budi@example.com',
            'kata_sandi' => 'password123',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'budi@example.com',
            'kata_sandi' => 'salah',
        ])->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_pengguna_tidak_aktif_tidak_dapat_login(): void
    {
        Pengguna::factory()->tidakAktif()->create([
            'email' => 'budi@example.com',
            'kata_sandi' => 'password123',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'budi@example.com',
            'kata_sandi' => 'password123',
        ])->assertUnauthorized();
    }

    public function test_admin_tidak_dapat_login_melalui_api_mobile(): void
    {
        Pengguna::factory()->admin()->create([
            'email' => 'admin@example.com',
            'kata_sandi' => 'password123',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'kata_sandi' => 'password123',
        ])->assertForbidden();
    }

    public function test_pengunjung_dapat_melihat_dan_mengubah_profil(): void
    {
        $pengguna = Pengguna::factory()->create();
        Sanctum::actingAs($pengguna);

        $this->getJson('/api/v1/profil')
            ->assertOk()
            ->assertJsonPath('data.email', $pengguna->email);

        $this->putJson('/api/v1/profil', [
            'nama' => 'Nama Baru',
            'nomor_telepon' => '0811111111',
        ])->assertOk()
            ->assertJsonPath('data.nama', 'Nama Baru');
    }

    public function test_logout_menghapus_token(): void
    {
        $pengguna = Pengguna::factory()->create();
        $token = $pengguna->createToken('mobile');

        $this->withToken($token->plainTextToken)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_guest_tidak_dapat_mengakses_profil(): void
    {
        $this->getJson('/api/v1/profil')->assertUnauthorized();
    }

    public function test_validasi_registrasi_mengembalikan_format_konsisten(): void
    {
        $this->postJson('/api/v1/auth/register', [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure([
                'message',
                'errors' => ['nama', 'email', 'kata_sandi'],
            ]);
    }
}
