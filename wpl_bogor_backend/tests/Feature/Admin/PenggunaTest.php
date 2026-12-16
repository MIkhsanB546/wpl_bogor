<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PenggunaTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_dapat_melihat_daftar_pengguna(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        User::factory()->create(['nama' => 'Budi Pengunjung']);
        User::factory()->admin()->create(['nama' => 'Sari Admin']);

        $this->actingAs($superAdmin)
            ->get(route('admin.pengguna.index'))
            ->assertOk()
            ->assertSee('Tambah Pengguna')
            ->assertSee('Budi Pengunjung')
            ->assertSee('Sari Admin')
            ->assertSee('Super Admin');
    }

    public function test_admin_biasa_tidak_dapat_mengakses_kelola_pengguna(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.pengguna.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.pengguna.create'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.pengguna.store'), [
                'nama' => 'Admin Baru',
                'email' => 'adminbaru@example.com',
                'role' => Role::Admin->value,
                'aktif' => 1,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.pengguna.index'));
    }

    public function test_guest_dialihkan_ke_login_admin_saat_membuka_kelola_pengguna(): void
    {
        $this->get(route('admin.pengguna.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_daftar_pengguna_dapat_disaring_berdasarkan_peran_dan_kata_kunci(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        User::factory()->admin()->create(['nama' => 'Sari Admin']);
        User::factory()->create(['nama' => 'Budi Pengunjung']);

        $this->actingAs($superAdmin)
            ->get(route('admin.pengguna.index', ['role' => Role::Admin->value]))
            ->assertOk()
            ->assertSee('Sari Admin')
            ->assertDontSee('Budi Pengunjung');

        $this->actingAs($superAdmin)
            ->get(route('admin.pengguna.index', ['q' => 'Budi']))
            ->assertOk()
            ->assertSee('Budi Pengunjung')
            ->assertDontSee('Sari Admin');

        $budi = User::query()->where('nama', 'Budi Pengunjung')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(route('admin.pengguna.index', ['q' => $budi->kode_pengguna]))
            ->assertOk()
            ->assertSee($budi->kode_pengguna)
            ->assertSee('Budi Pengunjung')
            ->assertDontSee('Sari Admin');
    }

    public function test_super_admin_dapat_menambahkan_admin_baru(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($superAdmin)->post(route('admin.pengguna.store'), [
            'nama' => 'Admin Baru',
            'email' => 'adminbaru@example.com',
            'nomor_telepon' => '081234567890',
            'role' => Role::Admin->value,
            'aktif' => 1,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('admin.pengguna.index'));
        $response->assertSessionHas('status');

        $pengguna = User::where('email', 'adminbaru@example.com')->firstOrFail();
        $this->assertSame(Role::Admin, $pengguna->role);
        $this->assertTrue($pengguna->aktif);
        $this->assertTrue(Hash::check('password123', $pengguna->password));

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->post('/backend/login', [
            'email' => 'adminbaru@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_email_pengguna_baru_harus_unik(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        User::factory()->create(['email' => 'sudahada@example.com']);

        $this->actingAs($superAdmin)
            ->from(route('admin.pengguna.create'))
            ->post(route('admin.pengguna.store'), [
                'nama' => 'Admin Baru',
                'email' => 'sudahada@example.com',
                'role' => Role::Admin->value,
                'aktif' => 1,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect(route('admin.pengguna.create'))
            ->assertSessionHasErrors('email');
    }

    public function test_super_admin_dapat_mengubah_peran_dan_kata_sandi(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $pengguna = User::factory()->create();

        $response = $this->actingAs($superAdmin)->put(route('admin.pengguna.update', $pengguna), [
            'nama' => 'Pengguna Dipromosikan',
            'email' => $pengguna->email,
            'nomor_telepon' => '081298765432',
            'role' => Role::Admin->value,
            'aktif' => 1,
            'password' => 'katasandi-baru',
            'password_confirmation' => 'katasandi-baru',
        ]);

        $response->assertRedirect(route('admin.pengguna.edit', $pengguna));
        $response->assertSessionHas('status');

        $pengguna->refresh();
        $this->assertSame('Pengguna Dipromosikan', $pengguna->nama);
        $this->assertSame(Role::Admin, $pengguna->role);
        $this->assertSame('081298765432', $pengguna->nomor_telepon);
        $this->assertTrue(Hash::check('katasandi-baru', $pengguna->password));
    }

    public function test_kata_sandi_boleh_dikosongkan_saat_mengubah_data(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $pengguna = User::factory()->create(['password' => 'password123']);

        $this->actingAs($superAdmin)->put(route('admin.pengguna.update', $pengguna), [
            'nama' => 'Nama Baru',
            'email' => $pengguna->email,
            'role' => $pengguna->role->value,
            'aktif' => 1,
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.pengguna.edit', $pengguna));

        $this->assertTrue(Hash::check('password123', $pengguna->fresh()->password));
    }

    public function test_super_admin_dapat_mengaktifkan_dan_menonaktifkan_pengguna_lain(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $pengguna = User::factory()->create(['aktif' => true]);

        $this->actingAs($superAdmin)
            ->post(route('admin.pengguna.status', $pengguna))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertFalse($pengguna->fresh()->aktif);

        $this->actingAs($superAdmin)
            ->post(route('admin.pengguna.status', $pengguna))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertTrue($pengguna->fresh()->aktif);
    }

    public function test_akun_yang_dinonaktifkan_tidak_dapat_masuk_dashboard(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->admin()->create([
            'email' => 'adminnonaktif@example.com',
            'password' => 'password123',
        ]);

        $this->actingAs($superAdmin)
            ->post(route('admin.pengguna.status', $admin))
            ->assertRedirect();

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->post('/backend/login', [
            'email' => 'adminnonaktif@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_super_admin_tidak_dapat_menonaktifkan_akun_sendiri(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->post(route('admin.pengguna.status', $superAdmin))
            ->assertSessionHasErrors('aktif');

        $this->assertTrue($superAdmin->fresh()->aktif);
    }

    public function test_super_admin_tidak_dapat_menurunkan_peran_sendiri(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)
            ->from(route('admin.pengguna.edit', $superAdmin))
            ->put(route('admin.pengguna.update', $superAdmin), [
                'nama' => $superAdmin->nama,
                'email' => $superAdmin->email,
                'role' => Role::Admin->value,
                'aktif' => 1,
            ])
            ->assertRedirect(route('admin.pengguna.edit', $superAdmin))
            ->assertSessionHasErrors('role');

        $this->assertSame(Role::SuperAdmin, $superAdmin->fresh()->role);
    }

    public function test_super_admin_dapat_mengubah_data_akun_sendiri_tanpa_mengubah_peran(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($superAdmin)->put(route('admin.pengguna.update', $superAdmin), [
            'nama' => 'Super Admin Baru',
            'email' => $superAdmin->email,
            'role' => Role::SuperAdmin->value,
            'aktif' => 1,
        ])->assertRedirect(route('admin.pengguna.edit', $superAdmin));

        $superAdmin->refresh();
        $this->assertSame('Super Admin Baru', $superAdmin->nama);
        $this->assertSame(Role::SuperAdmin, $superAdmin->role);
    }
}
