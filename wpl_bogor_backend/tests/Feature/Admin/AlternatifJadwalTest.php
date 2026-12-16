<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusAlternatif;
use App\Enums\StatusPemesanan;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlternatifJadwalTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_dapat_menawarkan_beberapa_alternatif_jadwal(): void
    {
        $pemesanan = Pemesanan::factory()->create([
            'tanggal_kunjungan' => now()->addWeek()->toDateString(),
        ]);
        $admin = $this->admin();
        $tanggalA = now()->addDays(10)->toDateString();
        $tanggalB = now()->addDays(12)->toDateString();

        $this->actingAs($admin)
            ->post(route('admin.pemesanan.alternatif', $pemesanan), [
                'tanggal' => [$tanggalA, $tanggalB],
                'catatan' => 'Tanggal awal sudah penuh.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif->value,
        ]);

        $alternatif = $pemesanan->fresh()->alternatifJadwal;

        $this->assertCount(2, $alternatif);
        $this->assertEqualsCanonicalizing(
            [$tanggalA, $tanggalB],
            $alternatif->map(fn ($item): string => $item->tanggal->toDateString())->all(),
        );
        $this->assertTrue(
            $alternatif->every(fn ($item): bool => $item->status === StatusAlternatif::Ditawarkan),
        );

        $riwayat = $pemesanan->fresh()->riwayat()->latest('id_riwayat_pemesanan')->firstOrFail();

        $this->assertSame($admin->getKey(), $riwayat->pengguna_id);
        $this->assertSame(StatusPemesanan::MenungguPersetujuan, $riwayat->status_lama);
        $this->assertSame(StatusPemesanan::MenungguKonfirmasiAlternatif, $riwayat->status_baru);
        $this->assertSame(now()->addWeek()->toDateString(), $riwayat->tanggal_lama?->toDateString());
    }

    public function test_tanggal_alternatif_tidak_boleh_masa_lalu(): void
    {
        $pemesanan = Pemesanan::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.pemesanan.alternatif', $pemesanan), [
                'tanggal' => [now()->subDay()->toDateString()],
            ])
            ->assertSessionHasErrors('tanggal.0');

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::MenungguPersetujuan->value,
        ]);
        $this->assertDatabaseCount('alternatif_jadwal', 0);
    }

    public function test_minimal_satu_tanggal_alternatif_wajib_diisi(): void
    {
        $pemesanan = Pemesanan::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.pemesanan.alternatif', $pemesanan), ['tanggal' => []])
            ->assertSessionHasErrors('tanggal');
    }

    public function test_alternatif_tidak_dapat_ditawarkan_jika_sudah_disetujui(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.pemesanan.alternatif', $pemesanan), [
                'tanggal' => [now()->addDays(3)->toDateString()],
            ])
            ->assertForbidden();
    }

    public function test_pengunjung_tidak_dapat_menawarkan_alternatif(): void
    {
        $pemesanan = Pemesanan::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.pemesanan.alternatif', $pemesanan), [
                'tanggal' => [now()->addDays(3)->toDateString()],
            ])
            ->assertForbidden();
    }
}
