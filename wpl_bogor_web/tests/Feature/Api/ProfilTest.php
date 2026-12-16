<?php

namespace Tests\Feature\Api;

use App\Enums\StatusPemesanan;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengunjung_dapat_memperbarui_email_dengan_kata_sandi_saat_ini(): void
    {
        $pengguna = User::factory()->create([
            'email' => 'lama@example.com',
            'password' => 'password123',
        ]);
        $token = $pengguna->createToken('mobile');

        $this->withToken($token->plainTextToken)
            ->putJson('/api/v1/profil', [
                'nama' => 'Nama Baru',
                'email' => 'baru@example.com',
                'nomor_telepon' => '0811111111',
                'current_password' => 'password123',
            ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Nama Baru')
            ->assertJsonPath('data.email', 'baru@example.com');

        $this->assertDatabaseHas('users', [
            'id_user' => $pengguna->getKey(),
            'nama' => 'Nama Baru',
            'email' => 'baru@example.com',
            'nomor_telepon' => '0811111111',
        ]);
    }

    public function test_perubahan_email_tanpa_kata_sandi_saat_ini_ditolak(): void
    {
        $pengguna = User::factory()->create([
            'email' => 'lama@example.com',
            'password' => 'password123',
        ]);
        $token = $pengguna->createToken('mobile');

        $this->withToken($token->plainTextToken)
            ->putJson('/api/v1/profil', [
                'nama' => $pengguna->nama,
                'email' => 'baru@example.com',
                'nomor_telepon' => null,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->assertDatabaseHas('users', [
            'id_user' => $pengguna->getKey(),
            'email' => 'lama@example.com',
        ]);
    }

    public function test_mengubah_nama_tanpa_mengubah_email_tidak_perlu_kata_sandi(): void
    {
        $pengguna = User::factory()->create(['email' => 'lama@example.com']);
        $token = $pengguna->createToken('mobile');

        $this->withToken($token->plainTextToken)
            ->putJson('/api/v1/profil', [
                'nama' => 'Nama Baru',
                'email' => 'lama@example.com',
                'nomor_telepon' => null,
            ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Nama Baru');
    }

    public function test_email_baru_harus_unik(): void
    {
        User::factory()->create(['email' => 'dipakai@example.com']);
        $pengguna = User::factory()->create([
            'email' => 'lama@example.com',
            'password' => 'password123',
        ]);
        $token = $pengguna->createToken('mobile');

        $this->withToken($token->plainTextToken)
            ->putJson('/api/v1/profil', [
                'nama' => $pengguna->nama,
                'email' => 'dipakai@example.com',
                'nomor_telepon' => null,
                'current_password' => 'password123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_pengunjung_dapat_mengubah_kata_sandi_dan_token_lain_dicabut(): void
    {
        $pengguna = User::factory()->create(['password' => 'password123']);
        $tokenAktif = $pengguna->createToken('mobile');
        $tokenLain = $pengguna->createToken('lain');

        $this->withToken($tokenAktif->plainTextToken)
            ->putJson('/api/v1/profil/kata-sandi', [
                'current_password' => 'password123',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('password-baru', $pengguna->fresh()->password));
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $tokenAktif->accessToken->getKey(),
        ]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $tokenLain->accessToken->getKey(),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $pengguna->email,
            'password' => 'password123',
        ])->assertUnauthorized();

        $this->postJson('/api/v1/auth/login', [
            'email' => $pengguna->email,
            'password' => 'password-baru',
        ])->assertOk();
    }

    public function test_kata_sandi_saat_ini_salah_tidak_mengubah_kata_sandi(): void
    {
        $pengguna = User::factory()->create(['password' => 'password123']);
        $token = $pengguna->createToken('mobile');

        $this->withToken($token->plainTextToken)
            ->putJson('/api/v1/profil/kata-sandi', [
                'current_password' => 'salah',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->assertTrue(Hash::check('password123', $pengguna->fresh()->password));
    }

    public function test_penghapusan_akun_diblokir_jika_masih_ada_pemesanan_aktif(): void
    {
        $pengguna = User::factory()->create(['password' => 'password123']);
        $token = $pengguna->createToken('mobile');

        Pemesanan::factory()->for($pengguna, 'pengguna')->create([
            'status' => StatusPemesanan::Disetujui,
        ]);

        $this->withToken($token->plainTextToken)
            ->deleteJson('/api/v1/profil', [
                'password' => 'password123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('akun');

        $this->assertNotSoftDeleted($pengguna);
    }

    public function test_pengunjung_dapat_menghapus_akun_dan_token_tidak_berlaku_lagi(): void
    {
        $pengguna = User::factory()->create([
            'nama' => 'Nama Asli',
            'email' => 'asli@example.com',
            'nomor_telepon' => '08123456789',
            'password' => 'password123',
        ]);
        $token = $pengguna->createToken('mobile');

        $pemesanan = Pemesanan::factory()->for($pengguna, 'pengguna')->create([
            'status' => StatusPemesanan::Selesai,
        ]);

        $this->withToken($token->plainTextToken)
            ->deleteJson('/api/v1/profil', [
                'password' => 'password123',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted($pengguna);
        $this->assertDatabaseHas('users', [
            'id_user' => $pengguna->getKey(),
            'nama' => 'Akun Dihapus',
            'email' => 'dihapus+'.$pengguna->getKey().'@invalid.local',
            'nomor_telepon' => null,
            'aktif' => false,
        ]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertSame('Akun Dihapus', $pemesanan->fresh()->pengguna?->nama);

        $this->app['auth']->forgetGuards();

        $this->withToken($token->plainTextToken)
            ->getJson('/api/v1/profil')
            ->assertUnauthorized();
    }

    public function test_kata_sandi_salah_tidak_menghapus_akun(): void
    {
        $pengguna = User::factory()->create(['password' => 'password123']);
        $token = $pengguna->createToken('mobile');

        $this->withToken($token->plainTextToken)
            ->deleteJson('/api/v1/profil', [
                'password' => 'salah',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertNotSoftDeleted($pengguna);
    }

    public function test_guest_tidak_dapat_mengubah_kata_sandi_atau_menghapus_akun(): void
    {
        $this->putJson('/api/v1/profil/kata-sandi', [])->assertUnauthorized();
        $this->deleteJson('/api/v1/profil', [])->assertUnauthorized();
    }
}
