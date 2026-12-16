<?php

namespace Tests\Feature;

use App\Models\Fasilitas;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use App\Support\KodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class KodeGeneratorTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_kode_pemesanan_berurutan_per_hari(): void
    {
        Carbon::setTestNow('2026-12-08 10:00:00');

        $pertama = Pemesanan::factory()->create();
        $kedua = Pemesanan::factory()->create();

        $this->assertSame('WPL26120801', $pertama->kode_pemesanan);
        $this->assertSame('WPL26120802', $kedua->kode_pemesanan);
    }

    public function test_kode_harian_direset_pada_hari_berikutnya(): void
    {
        Carbon::setTestNow('2026-12-08 23:59:00');
        Pemesanan::factory()->create();

        Carbon::setTestNow('2026-12-09 00:01:00');
        $kedua = Pemesanan::factory()->create();

        $this->assertSame('WPL26120901', $kedua->kode_pemesanan);
    }

    public function test_kode_pembayaran_pengguna_dan_fasilitas_dibuat_otomatis(): void
    {
        Carbon::setTestNow('2026-12-08 10:00:00');

        $pengguna = User::factory()->create();
        $penggunaKedua = User::factory()->create();
        $fasilitas = Fasilitas::factory()->create();
        $fasilitasKedua = Fasilitas::factory()->create();

        $pemesanan = Pemesanan::factory()->create();
        $pembayaran = Pembayaran::factory()->create([
            'pemesanan_id' => $pemesanan->getKey(),
        ]);

        $this->assertSame('USR261208001', $pengguna->kode_pengguna);
        $this->assertSame('USR261208002', $penggunaKedua->kode_pengguna);
        $this->assertSame('FAS01', $fasilitas->kode_fasilitas);
        $this->assertSame('FAS02', $fasilitasKedua->kode_fasilitas);
        $this->assertSame('BYR26120801', $pembayaran->kode_pembayaran);
    }

    public function test_kode_pemesanan_menolak_lebih_dari_99_per_hari(): void
    {
        Carbon::setTestNow('2026-12-08 10:00:00');

        DB::table('kode_sequence')->updateOrInsert(
            ['prefix' => 'WPL261208'],
            ['urutan' => 99, 'created_at' => now(), 'updated_at' => now()],
        );

        $this->expectException(ValidationException::class);

        app(KodeGenerator::class)->buat('WPL', 2);
    }

    public function test_kode_pengguna_menolak_lebih_dari_999_per_hari(): void
    {
        Carbon::setTestNow('2026-12-08 10:00:00');

        DB::table('kode_sequence')->updateOrInsert(
            ['prefix' => 'USR261208'],
            ['urutan' => 999, 'created_at' => now(), 'updated_at' => now()],
        );

        $this->expectException(ValidationException::class);

        app(KodeGenerator::class)->buat('USR', 3);
    }

    public function test_kode_fasilitas_menolak_lebih_dari_99(): void
    {
        DB::table('kode_sequence')->updateOrInsert(
            ['prefix' => 'FAS'],
            ['urutan' => 99, 'created_at' => now(), 'updated_at' => now()],
        );

        $this->expectException(ValidationException::class);

        app(KodeGenerator::class)->buat('FAS', 2, false);
    }
}
