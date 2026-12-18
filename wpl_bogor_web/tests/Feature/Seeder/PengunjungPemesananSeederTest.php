<?php

namespace Tests\Feature\Seeder;

use App\Enums\Role;
use App\Enums\StatusAlternatif;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Models\AlternatifJadwal;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\RiwayatPemesanan;
use App\Models\User;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\PengaturanSistemSeeder;
use Database\Seeders\PengunjungPemesananSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengunjungPemesananSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_pengunjung_dan_pemesanan_beragam(): void
    {
        User::factory()->superAdmin()->create();
        $this->seed(FasilitasSeeder::class);
        $this->seed(PengaturanSistemSeeder::class);
        $this->seed(PengunjungPemesananSeeder::class);

        $this->assertDatabaseCount('users', 21);
        $this->assertDatabaseCount('pemesanan', 24);
        $this->assertDatabaseCount('pembayaran', 8);
        $this->assertSame(20, User::where('role', Role::Pengunjung)->count());
        $this->assertDatabaseHas('users', [
            'nama' => 'Andi Pratama',
            'email' => 'andi.pratama@example.com',
            'role' => Role::Pengunjung->value,
            'aktif' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'nama' => 'Sarah Amelia',
            'email' => 'sarah.amelia@example.com',
            'role' => Role::Pengunjung->value,
            'aktif' => true,
        ]);

        foreach (StatusPemesanan::cases() as $status) {
            $this->assertDatabaseHas('pemesanan', ['status' => $status->value]);
        }

        foreach (StatusPembayaran::cases() as $status) {
            $this->assertDatabaseHas('pemesanan', ['status_pembayaran' => $status->value]);
        }

        foreach (StatusAlternatif::cases() as $status) {
            $this->assertDatabaseHas('alternatif_jadwal', ['status' => $status->value]);
        }

        $this->assertGreaterThan(0, RiwayatPemesanan::count());
        $this->assertGreaterThan(0, AlternatifJadwal::count());
        $this->assertSame(0, (int) Pemesanan::sum('harga_snack'));
        $this->assertSame(0, (int) Pemesanan::sum('subtotal_snack'));
        $this->assertTrue(
            Pemesanan::query()
                ->where('status_pembayaran', StatusPembayaran::Lunas->value)
                ->where('total_harga', '>', 0)
                ->doesntHave('pembayaran')
                ->doesntExist(),
        );
        $this->assertTrue(
            Pembayaran::query()
                ->with('pemesanan')
                ->get()
                ->every(fn (Pembayaran $pembayaran): bool => $pembayaran->jumlah === $pembayaran->pemesanan->total_harga),
        );
        $this->assertTrue(
            Pemesanan::query()
                ->with(['fasilitas', 'riwayat', 'alternatifJadwal', 'pembayaran'])
                ->get()
                ->every(function (Pemesanan $pemesanan): bool {
                    return $pemesanan->fasilitas->isNotEmpty()
                        && $pemesanan->riwayat->isNotEmpty()
                        && ! str_contains($pemesanan->nama_kelompok, '[DUMMY]')
                        && ! str_contains((string) $pemesanan->pengguna->nama, '[DUMMY]');
                }),
        );
    }

    public function test_seeder_idempoten_saat_dijalankan_ulang(): void
    {
        User::factory()->superAdmin()->create();
        $this->seed(FasilitasSeeder::class);
        $this->seed(PengaturanSistemSeeder::class);
        $this->seed(PengunjungPemesananSeeder::class);

        $jumlahRiwayat = RiwayatPemesanan::count();
        $jumlahAlternatif = AlternatifJadwal::count();

        $this->seed(PengunjungPemesananSeeder::class);

        $this->assertDatabaseCount('users', 21);
        $this->assertDatabaseCount('pemesanan', 24);
        $this->assertDatabaseCount('pembayaran', 8);
        $this->assertSame($jumlahRiwayat, RiwayatPemesanan::count());
        $this->assertSame($jumlahAlternatif, AlternatifJadwal::count());
    }
}
