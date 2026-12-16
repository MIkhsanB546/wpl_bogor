<?php

namespace Tests\Feature\Api;

use App\Models\User;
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
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'nomor_telepon' => '08123456789',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'budi@example.com')
            ->assertJsonPath('data.user.role', 'pengunjung')
            ->assertJsonStructure(['data' => ['token']]);

        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.com',
            'role' => 'pengunjung',
            'aktif' => true,
        ]);
    }

    public function test_pengunjung_dapat_login(): void
    {
        $user = User::factory()->create([
            'email' => 'budi@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'budi@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.id', $user->getKey())
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_login_gagal_jika_password_salah(): void
    {
        User::factory()->create([
            'email' => 'budi@example.com',
            'password' => 'password123',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'budi@example.com',
            'password' => 'salah',
        ])->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_user_tidak_aktif_tidak_dapat_login(): void
    {
        User::factory()->tidakAktif()->create([
            'email' => 'budi@example.com',
            'password' => 'password123',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'budi@example.com',
            'password' => 'password123',
        ])->assertUnauthorized();
    }

    public function test_admin_tidak_dapat_login_melalui_api_mobile(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ])->assertForbidden();
    }

    public function test_pengunjung_dapat_melihat_dan_mengubah_profil(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/profil')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);

        $this->putJson('/api/v1/profil', [
            'nama' => 'Nama Baru',
            'nomor_telepon' => '0811111111',
        ])->assertOk()
            ->assertJsonPath('data.nama', 'Nama Baru');
    }

    public function test_logout_menghapus_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile');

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
                'errors' => ['nama', 'email', 'password'],
            ]);
    }
}
