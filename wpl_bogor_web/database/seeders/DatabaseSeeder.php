<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $email = env('SUPER_ADMIN_EMAIL', 'admin@example.com');
        $password = env('SUPER_ADMIN_PASSWORD');

        if (blank($password)) {
            throw new RuntimeException('SUPER_ADMIN_PASSWORD belum diisi pada file .env.');
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->nama = env('SUPER_ADMIN_NAME', 'admin');
        $user->password = $password;
        $user->role = Role::SuperAdmin;
        $user->aktif = true;
        $user->save();

        $this->call([
            FasilitasSeeder::class,
            PengaturanSistemSeeder::class,
            PengunjungPemesananSeeder::class,
        ]);
    }
}
