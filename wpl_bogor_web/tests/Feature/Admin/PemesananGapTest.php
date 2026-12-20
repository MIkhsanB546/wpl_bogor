<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusAlternatif;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Models\AlternatifJadwal;
use App\Models\Fasilitas;
use App\Models\Pemesanan;
use App\Models\PemesananFasilitas;
use App\Models\TarifFasilitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemesananGapTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $fasilitas, int $anak = 1, int $dewasa = 1): array
    {
        return [
            'nama_kelompok' => 'Grup Pembaruan',
            'jenis_kelompok' => 'Sekolah',
            'tanggal_kunjungan' => now()->addDays(4)->toDateString(),
            'jumlah_anak' => $anak,
            'jumlah_dewasa' => $dewasa,
            'jumlah_snack' => 0,
            'fasilitas' => $fasilitas,
        ];
    }

    public function test_pemesanan_ditolak_tidak_dapat_disetujui_lagi(): void
    {
        $pemesanan = Pemesanan::factory()->ditolak()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.pemesanan.setujui', $pemesanan))
            ->assertForbidden();

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::Ditolak->value,
        ]);
    }

    public function test_tawarkan_alternatif_menolak_tanggal_duplikat(): void
    {
        $pemesanan = Pemesanan::factory()->create([
            'tanggal_kunjungan' => now()->addWeek()->toDateString(),
        ]);
        $tanggal = now()->addDays(9)->toDateString();

        $this->actingAs($this->admin())
            ->post(route('admin.pemesanan.alternatif', $pemesanan), [
                'tanggal' => [$tanggal, $tanggal],
            ])
            ->assertSessionHasErrors('tanggal.1');

        $this->assertDatabaseCount('alternatif_jadwal', 0);
        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::MenungguPersetujuan->value,
        ]);
    }

    public function test_menawarkan_ulang_tanggal_alternatif_menggunakan_baris_yang_sama(): void
    {
        $pemesanan = Pemesanan::factory()->create([
            'tanggal_kunjungan' => now()->addWeek()->toDateString(),
        ]);
        $tanggal = now()->addDays(9)->toDateString();
        $alternatif = AlternatifJadwal::factory()->for($pemesanan)->ditolak()->create([
            'tanggal' => $tanggal,
            'catatan' => 'Catatan lama.',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.pemesanan.alternatif', $pemesanan), [
                'tanggal' => [$tanggal],
                'catatan' => 'Ditawarkan ulang.',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('alternatif_jadwal', 1);
        $this->assertDatabaseHas('alternatif_jadwal', [
            'id_alternatif_jadwal' => $alternatif->getKey(),
            'pemesanan_id' => $pemesanan->getKey(),
            'status' => StatusAlternatif::Ditawarkan->value,
            'catatan' => 'Ditawarkan ulang.',
            'dijawab_pada' => null,
        ]);
        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif->value,
        ]);
    }

    public function test_admin_mengubah_pemesanan_dengan_fasilitas_lama_nonaktif_tetap_diizinkan(): void
    {
        $fasilitas = Fasilitas::factory()->tidakAktif()->create([
            'nama' => 'Fasilitas Lama',
        ]);
        $pemesanan = Pemesanan::factory()->create([
            'jumlah_anak' => 1,
            'jumlah_dewasa' => 1,
            'jumlah_snack' => 0,
            'harga_snack' => 0,
            'subtotal_snack' => 0,
            'total_harga' => 0,
        ]);
        PemesananFasilitas::factory()->for($pemesanan, 'pemesanan')->create([
            'fasilitas_id' => $fasilitas->getKey(),
            'nama_fasilitas' => $fasilitas->nama,
            'tarif_fasilitas_id' => null,
            'nama_tarif' => null,
            'harga_satuan' => 0,
            'subtotal' => 0,
        ]);

        $this->actingAs($this->admin())
            ->put(route('admin.pemesanan.update', $pemesanan), $this->payload([
                ['fasilitas_id' => $fasilitas->getKey(), 'tarif_fasilitas_id' => null],
            ], 2, 1))
            ->assertRedirect(route('admin.pemesanan.show', $pemesanan));

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'jumlah_peserta' => 3,
        ]);
        $this->assertDatabaseHas('pemesanan_fasilitas', [
            'pemesanan_id' => $pemesanan->getKey(),
            'fasilitas_id' => $fasilitas->getKey(),
        ]);
    }

    public function test_admin_menolak_fasilitas_baru_nonaktif_saat_ubah_pemesanan(): void
    {
        $lama = Fasilitas::factory()->create();
        $baruNonaktif = Fasilitas::factory()->tidakAktif()->create();
        $pemesanan = Pemesanan::factory()->create([
            'jumlah_anak' => 1,
            'jumlah_dewasa' => 1,
            'jumlah_snack' => 0,
            'harga_snack' => 0,
            'subtotal_snack' => 0,
            'total_harga' => 0,
        ]);
        PemesananFasilitas::factory()->for($pemesanan, 'pemesanan')->create([
            'fasilitas_id' => $lama->getKey(),
            'nama_fasilitas' => $lama->nama,
        ]);

        $this->actingAs($this->admin())
            ->from(route('admin.pemesanan.edit', $pemesanan))
            ->put(route('admin.pemesanan.update', $pemesanan), $this->payload([
                ['fasilitas_id' => $baruNonaktif->getKey(), 'tarif_fasilitas_id' => null],
            ]))
            ->assertRedirect(route('admin.pemesanan.edit', $pemesanan))
            ->assertSessionHasErrors('fasilitas.0.fasilitas_id');

        $this->assertDatabaseHas('pemesanan_fasilitas', [
            'pemesanan_id' => $pemesanan->getKey(),
            'fasilitas_id' => $lama->getKey(),
        ]);
        $this->assertDatabaseMissing('pemesanan_fasilitas', [
            'pemesanan_id' => $pemesanan->getKey(),
            'fasilitas_id' => $baruNonaktif->getKey(),
        ]);
    }

    public function test_perubahan_tarif_menghitung_ulang_harga_dengan_tarif_baru(): void
    {
        $fasilitas = Fasilitas::factory()->create(['nama' => 'Tour Galeri']);
        $tarifLama = TarifFasilitas::factory()->for($fasilitas)->create([
            'nama' => 'Tarif Lama',
            'harga' => 10000,
        ]);
        $tarifBaru = TarifFasilitas::factory()->for($fasilitas)->create([
            'nama' => 'Tarif Baru',
            'harga' => 20000,
        ]);
        $pemesanan = Pemesanan::factory()->create([
            'jumlah_anak' => 1,
            'jumlah_dewasa' => 1,
            'jumlah_snack' => 0,
            'harga_snack' => 0,
            'subtotal_snack' => 0,
            'total_harga' => 20000,
        ]);
        PemesananFasilitas::factory()->for($pemesanan, 'pemesanan')->create([
            'fasilitas_id' => $fasilitas->getKey(),
            'nama_fasilitas' => $fasilitas->nama,
            'tarif_fasilitas_id' => $tarifLama->getKey(),
            'nama_tarif' => $tarifLama->nama,
            'harga_satuan' => 10000,
            'subtotal' => 20000,
        ]);

        $this->actingAs($this->admin())
            ->put(route('admin.pemesanan.update', $pemesanan), $this->payload([
                ['fasilitas_id' => $fasilitas->getKey(), 'tarif_fasilitas_id' => $tarifBaru->getKey()],
            ], 2, 1))
            ->assertRedirect(route('admin.pemesanan.show', $pemesanan));

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'jumlah_peserta' => 3,
            'total_harga' => 60000,
        ]);
        $this->assertDatabaseHas('pemesanan_fasilitas', [
            'pemesanan_id' => $pemesanan->getKey(),
            'tarif_fasilitas_id' => $tarifBaru->getKey(),
            'nama_tarif' => 'Tarif Baru',
            'harga_satuan' => 20000,
            'subtotal' => 60000,
        ]);
    }

    public function test_fasilitas_dan_tarif_sama_mempertahankan_snapshot_harga_lama(): void
    {
        $fasilitas = Fasilitas::factory()->create(['nama' => 'Tour Galeri']);
        $tarif = TarifFasilitas::factory()->for($fasilitas)->create([
            'nama' => 'Tanpa Pemandu',
            'harga' => 10000,
        ]);
        $pemesanan = Pemesanan::factory()->create([
            'jumlah_anak' => 1,
            'jumlah_dewasa' => 1,
            'jumlah_snack' => 0,
            'harga_snack' => 0,
            'subtotal_snack' => 0,
            'total_harga' => 20000,
        ]);
        PemesananFasilitas::factory()->for($pemesanan, 'pemesanan')->create([
            'fasilitas_id' => $fasilitas->getKey(),
            'nama_fasilitas' => $fasilitas->nama,
            'tarif_fasilitas_id' => $tarif->getKey(),
            'nama_tarif' => $tarif->nama,
            'harga_satuan' => 10000,
            'subtotal' => 20000,
        ]);

        $tarif->update(['harga' => 25000]);

        $this->actingAs($this->admin())
            ->put(route('admin.pemesanan.update', $pemesanan), $this->payload([
                ['fasilitas_id' => $fasilitas->getKey(), 'tarif_fasilitas_id' => $tarif->getKey()],
            ], 2, 1))
            ->assertRedirect(route('admin.pemesanan.show', $pemesanan));

        $this->assertDatabaseHas('pemesanan_fasilitas', [
            'pemesanan_id' => $pemesanan->getKey(),
            'tarif_fasilitas_id' => $tarif->getKey(),
            'harga_satuan' => 10000,
            'subtotal' => 30000,
        ]);
        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'total_harga' => 30000,
        ]);
    }

    public function test_mengubah_pemesanan_disetujui_mempertahankan_status_disetujui(): void
    {
        $fasilitas = Fasilitas::factory()->create();
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'jumlah_anak' => 1,
            'jumlah_dewasa' => 1,
            'jumlah_snack' => 0,
            'harga_snack' => 0,
            'subtotal_snack' => 0,
            'total_harga' => 0,
            'status_pembayaran' => StatusPembayaran::BelumDibayar,
        ]);

        $this->actingAs($this->admin())
            ->put(route('admin.pemesanan.update', $pemesanan), $this->payload([
                ['fasilitas_id' => $fasilitas->getKey(), 'tarif_fasilitas_id' => null],
            ], 3, 1))
            ->assertRedirect(route('admin.pemesanan.show', $pemesanan));

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::Disetujui->value,
            'jumlah_peserta' => 4,
        ]);
        $this->assertDatabaseHas('riwayat_pemesanan', [
            'pemesanan_id' => $pemesanan->getKey(),
            'status_lama' => StatusPemesanan::Disetujui->value,
            'status_baru' => StatusPemesanan::Disetujui->value,
        ]);
    }

    public function test_pembayaran_menolak_pemesanan_tanpa_biaya(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'total_harga' => 0,
            'status_pembayaran' => StatusPembayaran::BelumDibayar,
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.pemesanan.pembayaran', $pemesanan))
            ->assertForbidden();

        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_kunjungan_belum_disetujui_tidak_dapat_diselesaikan(): void
    {
        $pemesanan = Pemesanan::factory()->create([
            'status' => StatusPemesanan::MenungguPersetujuan,
            'tanggal_kunjungan' => now()->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.pemesanan.selesai', $pemesanan))
            ->assertForbidden();

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::MenungguPersetujuan->value,
        ]);
    }
}
