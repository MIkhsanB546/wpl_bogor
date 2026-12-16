<?php

namespace Tests\Feature\Web;

use App\Enums\StatusPemesanan;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AkunWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_tidak_dapat_membuka_halaman_akun(): void
    {
        $this->get(route('akun.edit'))->assertRedirect(route('masuk'));
    }

    public function test_pengunjung_dapat_membuka_halaman_akun(): void
    {
        $pengguna = User::factory()->create();

        $this->actingAs($pengguna)
            ->get(route('akun.edit'))
            ->assertOk()
            ->assertSee('Akun Saya')
            ->assertSee($pengguna->email)
            ->assertSee($pengguna->kode_pengguna);
    }

    public function test_pengunjung_dapat_memperbarui_profil_tanpa_mengubah_email(): void
    {
        $pengguna = User::factory()->create([
            'nama' => 'Nama Lama',
            'email' => 'lama@example.com',
            'nomor_telepon' => '0811111111',
        ]);

        $this->actingAs($pengguna)
            ->put(route('akun.update'), [
                'nama' => 'Nama Baru',
                'email' => 'lama@example.com',
                'nomor_telepon' => '0822222222',
            ])
            ->assertRedirect(route('akun.edit'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('users', [
            'id_user' => $pengguna->getKey(),
            'nama' => 'Nama Baru',
            'email' => 'lama@example.com',
            'nomor_telepon' => '0822222222',
        ]);
    }

    public function test_perubahan_email_wajib_kata_sandi_saat_ini(): void
    {
        $pengguna = User::factory()->create([
            'email' => 'lama@example.com',
            'password' => 'password123',
        ]);

        $this->actingAs($pengguna)
            ->put(route('akun.update'), [
                'nama' => $pengguna->nama,
                'email' => 'baru@example.com',
                'nomor_telepon' => null,
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertDatabaseHas('users', [
            'id_user' => $pengguna->getKey(),
            'email' => 'lama@example.com',
        ]);

        $this->actingAs($pengguna)
            ->put(route('akun.update'), [
                'nama' => $pengguna->nama,
                'email' => 'baru@example.com',
                'nomor_telepon' => null,
                'current_password' => 'salah',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($pengguna)
            ->put(route('akun.update'), [
                'nama' => $pengguna->nama,
                'email' => 'baru@example.com',
                'nomor_telepon' => null,
                'current_password' => 'password123',
            ])
            ->assertRedirect(route('akun.edit'));

        $this->assertDatabaseHas('users', [
            'id_user' => $pengguna->getKey(),
            'email' => 'baru@example.com',
        ]);
    }

    public function test_email_baru_harus_unik(): void
    {
        User::factory()->create(['email' => 'dipakai@example.com']);
        $pengguna = User::factory()->create([
            'email' => 'lama@example.com',
            'password' => 'password123',
        ]);

        $this->actingAs($pengguna)
            ->put(route('akun.update'), [
                'nama' => $pengguna->nama,
                'email' => 'dipakai@example.com',
                'nomor_telepon' => null,
                'current_password' => 'password123',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_pengunjung_dapat_mengubah_kata_sandi(): void
    {
        $pengguna = User::factory()->create(['password' => 'password123']);

        $this->actingAs($pengguna)
            ->put(route('akun.password'), [
                'current_password' => 'password123',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertRedirect(route('akun.edit'))
            ->assertSessionHas('sukses');

        $this->assertTrue(Hash::check('password-baru', $pengguna->fresh()->password));
    }

    public function test_kata_sandi_saat_ini_salah_tidak_mengubah_kata_sandi(): void
    {
        $pengguna = User::factory()->create(['password' => 'password123']);

        $this->actingAs($pengguna)
            ->put(route('akun.password'), [
                'current_password' => 'salah',
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password123', $pengguna->fresh()->password));
    }

    public function test_penghapusan_akun_diblokir_jika_masih_ada_pemesanan_aktif(): void
    {
        $pengguna = User::factory()->create(['password' => 'password123']);
        Pemesanan::factory()->for($pengguna, 'pengguna')->create([
            'status' => StatusPemesanan::MenungguPersetujuan,
        ]);

        $this->actingAs($pengguna)
            ->delete(route('akun.destroy'), [
                'password' => 'password123',
                'setuju' => '1',
            ])
            ->assertSessionHasErrors('akun');

        $this->assertNotSoftDeleted($pengguna);
        $this->assertDatabaseHas('users', [
            'id_user' => $pengguna->getKey(),
            'nama' => $pengguna->nama,
            'email' => $pengguna->email,
        ]);
    }

    public function test_pengunjung_dapat_menghapus_akun_dan_data_dianonimkan(): void
    {
        $pengguna = User::factory()->create([
            'nama' => 'Nama Asli',
            'email' => 'asli@example.com',
            'nomor_telepon' => '08123456789',
            'password' => 'password123',
        ]);

        $pemesanan = Pemesanan::factory()->for($pengguna, 'pengguna')->create([
            'status' => StatusPemesanan::Selesai,
        ]);

        $this->actingAs($pengguna)
            ->delete(route('akun.destroy'), [
                'password' => 'password123',
                'setuju' => '1',
            ])
            ->assertRedirect(route('beranda'))
            ->assertSessionHas('sukses');

        $this->assertGuest();
        $this->assertSoftDeleted($pengguna);

        $this->assertDatabaseHas('users', [
            'id_user' => $pengguna->getKey(),
            'nama' => 'Akun Dihapus',
            'email' => 'dihapus+'.$pengguna->getKey().'@invalid.local',
            'nomor_telepon' => null,
            'aktif' => false,
        ]);

        $this->assertSame('Akun Dihapus', $pemesanan->fresh()->pengguna?->nama);
    }

    public function test_akun_yang_dihapus_tidak_dapat_login_lagi(): void
    {
        $pengguna = User::factory()->create([
            'email' => 'asli@example.com',
            'password' => 'password123',
        ]);

        $this->actingAs($pengguna)
            ->delete(route('akun.destroy'), [
                'password' => 'password123',
                'setuju' => '1',
            ]);

        $this->post(route('masuk.store'), [
            'email' => 'asli@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
