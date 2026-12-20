<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrasi_menolak_email_yang_sudah_terdaftar(): void
    {
        User::factory()->create(['email' => 'terdaftar@example.com']);

        $this->postJson('/api/v1/auth/register', [
            'nama' => 'Pengunjung Baru',
            'email' => 'terdaftar@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email')
            ->assertJsonPath('errors.email.0', 'Email sudah terdaftar.');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_registrasi_menolak_konfirmasi_kata_sandi_tidak_cocok(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'nama' => 'Pengunjung Baru',
            'email' => 'baru@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password-beda',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password')
            ->assertJsonPath('errors.password.0', 'Konfirmasi kata sandi tidak cocok.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registrasi_menolak_kata_sandi_kurang_dari_8_karakter(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'nama' => 'Pengunjung Baru',
            'email' => 'pendek@example.com',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password')
            ->assertJsonPath('errors.password.0', 'Kata sandi minimal 8 karakter.');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_menolak_email_yang_tidak_dikenal_dengan_401(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'tidakada@example.com',
            'password' => 'password123',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Email atau kata sandi salah.');
    }

    public function test_logout_hanya_mencabut_token_yang_dipakai(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $tokenA = $user->createToken('mobile-a');
        $tokenB = $user->createToken('mobile-b');

        $this->withToken($tokenA->plainTextToken)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $tokenA->accessToken->getKey(),
        ]);
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $tokenB->accessToken->getKey(),
        ]);

        $this->app['auth']->forgetGuards();

        $this->withToken($tokenA->plainTextToken)
            ->getJson('/api/v1/profil')
            ->assertUnauthorized();

        $this->app['auth']->forgetGuards();

        $this->withToken($tokenB->plainTextToken)
            ->getJson('/api/v1/profil')
            ->assertOk()
            ->assertJsonPath('data.id', $user->getKey());
    }

    public function test_login_api_dibatasi_5_permintaan_per_menit(): void
    {
        User::factory()->create([
            'email' => 'budi@example.com',
            'password' => 'password123',
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'budi@example.com',
                'password' => 'salah',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'budi@example.com',
            'password' => 'password123',
        ])->assertStatus(429);
    }
}
