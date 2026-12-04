<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\Pengguna;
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

        $pengguna = Pengguna::firstOrNew(['email' => $email]);
        $pengguna->nama = env('SUPER_ADMIN_NAME', 'admin');
        $pengguna->kata_sandi = $password;
        $pengguna->peran = Peran::SuperAdmin;
        $pengguna->aktif = true;
        $pengguna->save();
    }
}
