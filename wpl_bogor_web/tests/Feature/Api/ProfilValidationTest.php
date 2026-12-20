<?php

namespace Tests\Feature\Api;

use App\Enums\StatusPemesanan;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfilValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_profil_menolak_nama_kosong_dan_terlalu_panjang(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/profil', [
            'nama' => '',
            'nomor_telepon' => null,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nama');

        $this->putJson('/api/v1/profil', [
            'nama' => Str::repeat('a', 101),
            'nomor_telepon' => null,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nama');
    }

    public function test_profil_menolak_email_tidak_valid(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->putJson('/api/v1/profil', [
            'nama' => 'Nama Valid',
            'email' => 'bukan-email',
            'nomor_telepon' => null,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertSame('Format email tidak valid.', $response->json('errors')['email'][0]);
    }

    public function test_profil_menolak_nomor_telepon_lebih_dari_20_karakter(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->putJson('/api/v1/profil', [
            'nama' => 'Nama Valid',
            'nomor_telepon' => Str::repeat('0', 21),
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('nomor_telepon');

        $this->assertSame('Nomor telepon maksimal 20 karakter.', $response->json('errors')['nomor_telepon'][0]);
    }

    public function test_profil_menolak_kata_sandi_saat_ini_salah_saat_ubah_email(): void
    {
        $user = User::factory()->create([
            'email' => 'lama@example.com',
            'password' => 'password123',
        ]);
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/profil', [
            'nama' => $user->nama,
            'email' => 'baru@example.com',
            'nomor_telepon' => null,
            'current_password' => 'salah',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->assertDatabaseHas('users', [
            'id_user' => $user->getKey(),
            'email' => 'lama@example.com',
        ]);
    }

    public function test_ubah_kata_sandi_menolak_konfirmasi_tidak_cocok(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/profil/kata-sandi', [
            'current_password' => 'password123',
            'password' => 'password-baru',
            'password_confirmation' => 'password-beda',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->getKey()]);
    }

    public function test_ubah_kata_sandi_menolak_kata_sandi_baru_kurang_dari_8_karakter(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        Sanctum::actingAs($user);

        $response = $this->putJson('/api/v1/profil/kata-sandi', [
            'current_password' => 'password123',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertSame('Kata sandi baru minimal 8 karakter.', $response->json('errors')['password'][0]);
    }

    public function test_hapus_akun_menolak_password_kosong(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->deleteJson('/api/v1/profil', ['password' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertNotSoftDeleted($user);
    }

    public function test_hapus_akun_diblokir_untuk_status_menunggu_konfirmasi_alternatif(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        Pemesanan::factory()->for($user, 'pengguna')->create([
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif,
        ]);
        Sanctum::actingAs($user);

        $this->deleteJson('/api/v1/profil', ['password' => 'password123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('akun');

        $this->assertNotSoftDeleted($user);
    }
}
