<?php

namespace Tests\Feature\Api;

use App\Enums\StatusAlternatif;
use App\Enums\StatusPemesanan;
use App\Models\AlternatifJadwal;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AlternatifJadwalTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{pemesanan: Pemesanan, tanggalA: string, tanggalB: string}
     */
    private function pemesananMenungguKonfirmasi(User $user): array
    {
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->create([
            'tanggal_kunjungan' => now()->addWeek()->toDateString(),
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif,
        ]);

        $tanggalA = now()->addDays(10)->toDateString();
        $tanggalB = now()->addDays(12)->toDateString();

        AlternatifJadwal::factory()->for($pemesanan)->create(['tanggal' => $tanggalA]);
        AlternatifJadwal::factory()->for($pemesanan)->create(['tanggal' => $tanggalB]);

        return [
            'pemesanan' => $pemesanan,
            'tanggalA' => $tanggalA,
            'tanggalB' => $tanggalB,
        ];
    }

    public function test_detail_pemesanan_menampilkan_alternatif_jadwal(): void
    {
        $user = User::factory()->create();
        ['pemesanan' => $pemesanan] = $this->pemesananMenungguKonfirmasi($user);
        Sanctum::actingAs($user);

        $this->getJson("/api/v1/pemesanan/{$pemesanan->getKey()}")
            ->assertOk()
            ->assertJsonCount(2, 'data.alternatif_jadwal')
            ->assertJsonPath('data.alternatif_jadwal.0.status', StatusAlternatif::Ditawarkan->value);
    }

    public function test_pengunjung_dapat_menerima_salah_satu_alternatif(): void
    {
        $user = User::factory()->create();
        ['pemesanan' => $pemesanan, 'tanggalA' => $tanggalA] = $this->pemesananMenungguKonfirmasi($user);
        $diterima = $pemesanan->alternatifJadwal
            ->first(fn (AlternatifJadwal $item): bool => $item->tanggal->toDateString() === $tanggalA);
        $ditolak = $pemesanan->alternatifJadwal
            ->first(fn (AlternatifJadwal $item): bool => $item->tanggal->toDateString() !== $tanggalA);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/pemesanan/{$pemesanan->getKey()}/alternatif/{$diterima->getKey()}/terima")
            ->assertOk()
            ->assertJsonPath('data.status', StatusPemesanan::MenungguPersetujuan->value)
            ->assertJsonPath('data.tanggal_kunjungan', $tanggalA);

        $this->assertDatabaseHas('alternatif_jadwal', [
            'id_alternatif_jadwal' => $diterima->getKey(),
            'status' => StatusAlternatif::Diterima->value,
        ]);
        $this->assertDatabaseHas('alternatif_jadwal', [
            'id_alternatif_jadwal' => $ditolak->getKey(),
            'status' => StatusAlternatif::Ditolak->value,
        ]);
        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::MenungguPersetujuan->value,
        ]);
        $this->assertSame($tanggalA, $pemesanan->fresh()->tanggal_kunjungan?->toDateString());

        $riwayat = $pemesanan->fresh()->riwayat()->latest('id_riwayat_pemesanan')->firstOrFail();

        $this->assertSame(StatusPemesanan::MenungguPersetujuan, $riwayat->status_baru);
        $this->assertSame($tanggalA, $riwayat->tanggal_baru?->toDateString());
    }

    public function test_pengunjung_dapat_menolak_semua_alternatif(): void
    {
        $user = User::factory()->create();
        ['pemesanan' => $pemesanan] = $this->pemesananMenungguKonfirmasi($user);
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/pemesanan/{$pemesanan->getKey()}/alternatif/tolak", [
            'alasan' => 'Semua tanggal bentrok.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', StatusPemesanan::MenungguPersetujuan->value);

        $this->assertDatabaseMissing('alternatif_jadwal', [
            'pemesanan_id' => $pemesanan->getKey(),
            'status' => StatusAlternatif::Ditawarkan->value,
        ]);
        $this->assertDatabaseHas('riwayat_pemesanan', [
            'pemesanan_id' => $pemesanan->getKey(),
            'status_lama' => StatusPemesanan::MenungguKonfirmasiAlternatif->value,
            'status_baru' => StatusPemesanan::MenungguPersetujuan->value,
        ]);
    }

    public function test_pengunjung_tidak_dapat_menerima_alternatif_milik_orang_lain(): void
    {
        $pemilik = User::factory()->create();
        ['pemesanan' => $pemesanan] = $this->pemesananMenungguKonfirmasi($pemilik);
        $alternatif = $pemesanan->alternatifJadwal()->firstOrFail();

        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/v1/pemesanan/{$pemesanan->getKey()}/alternatif/{$alternatif->getKey()}/terima")
            ->assertForbidden();
    }

    public function test_konfirmasi_alternatif_hanya_bisa_saat_menunggu_konfirmasi(): void
    {
        $user = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->create();
        $alternatif = AlternatifJadwal::factory()->for($pemesanan)->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/pemesanan/{$pemesanan->getKey()}/alternatif/{$alternatif->getKey()}/terima")
            ->assertForbidden();
    }

    public function test_alternatif_harus_milik_pemesanan_yang_sama(): void
    {
        $user = User::factory()->create();
        ['pemesanan' => $pemesanan] = $this->pemesananMenungguKonfirmasi($user);
        $lain = Pemesanan::factory()->for($user, 'pengguna')->create([
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif,
        ]);
        $alternatifLain = AlternatifJadwal::factory()->for($lain)->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/pemesanan/{$pemesanan->getKey()}/alternatif/{$alternatifLain->getKey()}/terima")
            ->assertNotFound();
    }

    public function test_pemesanan_dapat_dibatalkan_saat_menunggu_konfirmasi_alternatif(): void
    {
        $user = User::factory()->create();
        ['pemesanan' => $pemesanan] = $this->pemesananMenungguKonfirmasi($user);
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/pemesanan/{$pemesanan->getKey()}/batalkan", [
            'alasan' => 'Dibatalkan saja.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', StatusPemesanan::Dibatalkan->value);

        $this->assertDatabaseMissing('alternatif_jadwal', [
            'pemesanan_id' => $pemesanan->getKey(),
            'status' => StatusAlternatif::Ditawarkan->value,
        ]);
    }
}
