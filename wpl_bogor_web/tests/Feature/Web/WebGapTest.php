<?php

namespace Tests\Feature\Web;

use App\Enums\StatusPemesanan;
use App\Models\Fasilitas;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebGapTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengunjung_tidak_dapat_masuk_dengan_kata_sandi_salah(): void
    {
        User::factory()->create([
            'email' => 'budi@example.com',
            'password' => 'password123',
        ]);

        $this->post(route('masuk.store'), [
            'email' => 'budi@example.com',
            'password' => 'salah',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pengunjung_nonaktif_tidak_dapat_masuk_portal(): void
    {
        User::factory()->tidakAktif()->create([
            'email' => 'nonaktif@example.com',
            'password' => 'password123',
        ]);

        $this->post(route('masuk.store'), [
            'email' => 'nonaktif@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registrasi_portal_menolak_email_duplikat_dan_kata_sandi_tidak_cocok(): void
    {
        User::factory()->create(['email' => 'sudah@example.com']);

        $this->post(route('daftar.store'), [
            'nama' => 'Pengunjung Baru',
            'email' => 'sudah@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password-beda',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_pengunjung_dapat_keluar_dan_sesi_dihapus(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('keluar'))
            ->assertRedirect(route('beranda'))
            ->assertSessionHas('sukses');

        $this->assertGuest();
    }

    public function test_penghapusan_akun_portal_memerlukan_persetujuan_dan_kata_sandi_benar(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->actingAs($user)
            ->delete(route('akun.destroy'), [
                'password' => 'password123',
            ])
            ->assertSessionHasErrors('setuju');

        $this->actingAs($user)
            ->delete(route('akun.destroy'), [
                'password' => 'salah',
                'setuju' => '1',
            ])
            ->assertSessionHasErrors('password');

        $this->assertNotSoftDeleted($user);
    }

    public function test_daftar_pemesanan_portal_dapat_difilter_status(): void
    {
        $user = User::factory()->create();
        Pemesanan::factory()->for($user, 'pengguna')->create([
            'nama_kelompok' => 'Grup Menunggu',
        ]);
        Pemesanan::factory()->for($user, 'pengguna')->disetujui()->create([
            'nama_kelompok' => 'Grup Disetujui',
        ]);

        $this->actingAs($user)
            ->get(route('pemesanan-saya.index', ['status' => StatusPemesanan::Disetujui->value]))
            ->assertOk()
            ->assertSee('Grup Disetujui')
            ->assertDontSee('Grup Menunggu');
    }

    public function test_pengunjung_tidak_dapat_mengajukan_pemesanan_dengan_fasilitas_nonaktif(): void
    {
        $user = User::factory()->create();
        $fasilitas = Fasilitas::factory()->tidakAktif()->create();

        $this->actingAs($user)
            ->from(route('pemesanan-saya.create'))
            ->post(route('pemesanan-saya.store'), [
                'nama_kelompok' => 'Grup Nonaktif',
                'jenis_kelompok' => 'Sekolah',
                'tanggal_kunjungan' => now()->addDay()->toDateString(),
                'jumlah_anak' => 1,
                'jumlah_dewasa' => 1,
                'fasilitas' => [
                    ['fasilitas_id' => $fasilitas->getKey(), 'tarif_fasilitas_id' => null],
                ],
            ])
            ->assertSessionHasErrors('fasilitas.0.fasilitas_id');

        $this->assertDatabaseCount('pemesanan', 0);
    }

    public function test_penghapusan_akun_portal_diblokir_untuk_status_menunggu_konfirmasi_alternatif(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        Pemesanan::factory()->for($user, 'pengguna')->create([
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif,
        ]);

        $this->actingAs($user)
            ->delete(route('akun.destroy'), [
                'password' => 'password123',
                'setuju' => '1',
            ])
            ->assertSessionHasErrors('akun');

        $this->assertNotSoftDeleted($user);
    }
}
