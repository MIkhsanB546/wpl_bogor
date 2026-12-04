<?php

namespace Tests\Feature\Admin;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_login_dan_melihat_dashboard(): void
    {
        $admin = Pengguna::factory()->admin()->create([
            'email' => 'admin@example.com',
            'kata_sandi' => 'password123',
        ]);

        $response = $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_super_admin_dapat_login(): void
    {
        $superAdmin = Pengguna::factory()->superAdmin()->create([
            'email' => 'superadmin@example.com',
            'kata_sandi' => 'password123',
        ]);

        $this->post('/admin/login', [
            'email' => 'superadmin@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($superAdmin);
    }

    public function test_pengunjung_tidak_dapat_login_admin(): void
    {
        Pengguna::factory()->create([
            'email' => 'budi@example.com',
            'kata_sandi' => 'password123',
        ]);

        $this->post('/admin/login', [
            'email' => 'budi@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pengunjung_tidak_dapat_mengakses_dashboard_admin(): void
    {
        $pengguna = Pengguna::factory()->create();

        $this->actingAs($pengguna)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_guest_dialihkan_ke_login_admin(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }
}
