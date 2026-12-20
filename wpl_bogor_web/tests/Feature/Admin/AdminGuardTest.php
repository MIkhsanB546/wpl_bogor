<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Fasilitas;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_admin_menolak_password_salah(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $this->post('/backend/login', [
            'email' => 'admin@example.com',
            'password' => 'salah',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_nonaktif_tidak_dapat_login(): void
    {
        User::factory()->admin()->create([
            'email' => 'nonaktif@example.com',
            'password' => 'password123',
            'aktif' => false,
        ]);

        $this->post('/backend/login', [
            'email' => 'nonaktif@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_yang_dinonaktifkan_setelah_login_tidak_dapat_mengakses_dashboard(): void
    {
        $admin = User::factory()->admin()->create(['aktif' => false]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_logout_admin_mengakhiri_sesi(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_login_admin_dibatasi_5_permintaan_per_menit(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/backend/login', [
                'email' => 'admin@example.com',
                'password' => 'salah',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/backend/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ])->assertStatus(429);

        $this->assertGuest();
    }

    public function test_dashboard_menampilkan_statistik_yang_sesuai(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $pengunjung = User::factory()->create();
        User::factory()->create();
        Fasilitas::factory()->count(2)->create();
        Fasilitas::factory()->tidakAktif()->create();
        Pemesanan::factory()->count(3)
            ->for($pengunjung, 'pengguna')
            ->create();
        Pemesanan::factory()->disetujui()
            ->for($pengunjung, 'pengguna')
            ->create();

        $response = $this->actingAs($superAdmin)
            ->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewHas('jumlahUser', 3)
            ->assertViewHas('jumlahAdmin', 1)
            ->assertViewHas('jumlahFasilitas', 3)
            ->assertViewHas('jumlahFasilitasAktif', 2)
            ->assertViewHas('jumlahPemesanan', 4)
            ->assertViewHas('jumlahMenungguPersetujuan', 3);
    }

    public function test_dashboard_menampilkan_label_statistik_utama(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard');

        $this->assertTrue(Role::Admin->isAdmin());
    }
}
