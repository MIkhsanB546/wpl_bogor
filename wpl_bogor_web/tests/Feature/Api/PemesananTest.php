<?php

namespace Tests\Feature\Api;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Models\Fasilitas;
use App\Models\Pemesanan;
use App\Models\PengaturanSistem;
use App\Models\TarifFasilitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PemesananTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{fasilitas: Fasilitas, tarif: TarifFasilitas}
     */
    private function fasilitasBerbayar(int $harga = 15000): array
    {
        $fasilitas = Fasilitas::factory()->create(['nama' => 'Tour Galeri']);
        $tarif = TarifFasilitas::factory()->for($fasilitas)->create([
            'nama' => 'Tanpa Pemandu',
            'harga' => $harga,
        ]);

        return ['fasilitas' => $fasilitas, 'tarif' => $tarif];
    }

    public function test_pengunjung_dapat_membuat_pemesanan_dengan_snapshot_harga(): void
    {
        PengaturanSistem::simpan(PengaturanSistem::HARGA_SNACK, '5000');

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        ['fasilitas' => $fasilitas, 'tarif' => $tarif] = $this->fasilitasBerbayar(15000);
        $gratis = Fasilitas::factory()->create(['nama' => 'Ruang Baca']);

        $response = $this->postJson('/api/v1/pemesanan', [
            'nama_kelompok' => 'SD Negeri 1 Bogor',
            'jenis_kelompok' => 'Sekolah',
            'tanggal_kunjungan' => now()->addWeek()->toDateString(),
            'jumlah_anak' => 10,
            'jumlah_dewasa' => 2,
            'jumlah_snack' => 10,
            'catatan' => 'Mohon dipandu.',
            'fasilitas' => [
                ['fasilitas_id' => $fasilitas->getKey(), 'tarif_fasilitas_id' => $tarif->getKey()],
                ['fasilitas_id' => $gratis->getKey()],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nama_kelompok', 'SD Negeri 1 Bogor')
            ->assertJsonPath('data.jumlah_peserta', 12)
            ->assertJsonPath('data.jumlah_snack', 10)
            ->assertJsonPath('data.harga_snack', 5000)
            ->assertJsonPath('data.subtotal_snack', 50000)
            ->assertJsonPath('data.status', StatusPemesanan::MenungguPersetujuan->value)
            ->assertJsonPath('data.total_harga', 230000)
            ->assertJsonCount(2, 'data.fasilitas');

        $this->assertDatabaseHas('pemesanan', [
            'pengguna_id' => $user->getKey(),
            'nama_kelompok' => 'SD Negeri 1 Bogor',
            'jumlah_peserta' => 12,
            'harga_snack' => 5000,
            'subtotal_snack' => 50000,
            'total_harga' => 230000,
            'status' => StatusPemesanan::MenungguPersetujuan->value,
        ]);

        $pemesanan = Pemesanan::firstOrFail();
        $this->assertNotNull($pemesanan->kode_pemesanan);
        $this->assertMatchesRegularExpression('/^WPL\d{8}$/', $pemesanan->kode_pemesanan);

        // Snapshot tersimpan walau tarif berubah.
        $tarif->update(['harga' => 99999]);
        $this->assertDatabaseHas('pemesanan_fasilitas', [
            'pemesanan_id' => $pemesanan->getKey(),
            'nama_fasilitas' => 'Tour Galeri',
            'harga_satuan' => 15000,
            'subtotal' => 180000,
        ]);
        $this->assertDatabaseHas('riwayat_pemesanan', [
            'pemesanan_id' => $pemesanan->getKey(),
            'status_baru' => StatusPemesanan::MenungguPersetujuan->value,
        ]);
    }

    public function test_jumlah_snack_default_sama_dengan_jumlah_anak(): void
    {
        PengaturanSistem::simpan(PengaturanSistem::HARGA_SNACK, '5000');

        Sanctum::actingAs(User::factory()->create());
        ['fasilitas' => $fasilitas] = $this->fasilitasBerbayar();

        $this->postJson('/api/v1/pemesanan', [
            'nama_kelompok' => 'TK Ceria',
            'jenis_kelompok' => 'Sekolah',
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
            'jumlah_anak' => 7,
            'jumlah_dewasa' => 3,
            'fasilitas' => [
                ['fasilitas_id' => $fasilitas->getKey(), 'tarif_fasilitas_id' => $fasilitas->tarif()->first()->getKey()],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.jumlah_snack', 7)
            ->assertJsonPath('data.harga_snack', 5000)
            ->assertJsonPath('data.subtotal_snack', 35000);
    }

    public function test_snack_dapat_dikosongkan_tanpa_biaya(): void
    {
        Sanctum::actingAs(User::factory()->create());
        ['fasilitas' => $fasilitas] = $this->fasilitasBerbayar(15000);

        $this->postJson('/api/v1/pemesanan', [
            'nama_kelompok' => 'Keluarga Tanpa Snack',
            'jenis_kelompok' => 'Keluarga',
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
            'jumlah_anak' => 2,
            'jumlah_dewasa' => 2,
            'jumlah_snack' => 0,
            'fasilitas' => [
                ['fasilitas_id' => $fasilitas->getKey(), 'tarif_fasilitas_id' => $fasilitas->tarif()->first()->getKey()],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.jumlah_snack', 0)
            ->assertJsonPath('data.subtotal_snack', 0)
            ->assertJsonPath('data.total_harga', 60000);
    }

    public function test_fasilitas_wajib_dipilih_minimal_satu(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/pemesanan', [
            'nama_kelompok' => 'Komunitas',
            'jenis_kelompok' => 'Komunitas',
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
            'jumlah_anak' => 1,
            'jumlah_dewasa' => 1,
            'fasilitas' => [],
        ])->assertUnprocessable()->assertJsonValidationErrors('fasilitas');
    }

    public function test_peserta_minimal_satu_orang(): void
    {
        Sanctum::actingAs(User::factory()->create());
        ['fasilitas' => $fasilitas] = $this->fasilitasBerbayar();

        $this->postJson('/api/v1/pemesanan', [
            'nama_kelompok' => 'Kosong',
            'jenis_kelompok' => 'Keluarga',
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
            'jumlah_anak' => 0,
            'jumlah_dewasa' => 0,
            'fasilitas' => [
                ['fasilitas_id' => $fasilitas->getKey(), 'tarif_fasilitas_id' => $fasilitas->tarif()->first()->getKey()],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('jumlah_peserta');
    }

    public function test_tanggal_kunjungan_tidak_boleh_masa_lalu(): void
    {
        Sanctum::actingAs(User::factory()->create());
        ['fasilitas' => $fasilitas] = $this->fasilitasBerbayar();

        $this->postJson('/api/v1/pemesanan', [
            'nama_kelompok' => 'Telat',
            'jenis_kelompok' => 'Keluarga',
            'tanggal_kunjungan' => now()->subDay()->toDateString(),
            'jumlah_anak' => 1,
            'jumlah_dewasa' => 1,
            'fasilitas' => [
                ['fasilitas_id' => $fasilitas->getKey(), 'tarif_fasilitas_id' => $fasilitas->tarif()->first()->getKey()],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('tanggal_kunjungan');
    }

    public function test_fasilitas_berbayar_wajib_memilih_tarif(): void
    {
        Sanctum::actingAs(User::factory()->create());
        ['fasilitas' => $fasilitas] = $this->fasilitasBerbayar();

        $this->postJson('/api/v1/pemesanan', [
            'nama_kelompok' => 'Tanpa Tarif',
            'jenis_kelompok' => 'Keluarga',
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
            'jumlah_anak' => 1,
            'jumlah_dewasa' => 1,
            'fasilitas' => [
                ['fasilitas_id' => $fasilitas->getKey()],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('fasilitas.0.tarif_fasilitas_id');
    }

    public function test_tamu_tidak_dapat_membuat_pemesanan(): void
    {
        $this->postJson('/api/v1/pemesanan', [])->assertUnauthorized();
    }

    public function test_pengunjung_hanya_melihat_pemesanan_miliknya(): void
    {
        $user = User::factory()->create();
        $lain = User::factory()->create();

        Pemesanan::factory()->for($user, 'pengguna')->create(['nama_kelompok' => 'Milik Saya']);
        Pemesanan::factory()->for($lain, 'pengguna')->create(['nama_kelompok' => 'Milik Orang']);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/pemesanan')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_kelompok', 'Milik Saya');
    }

    public function test_pengunjung_tidak_dapat_melihat_pemesanan_orang_lain(): void
    {
        $pemesanan = Pemesanan::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/v1/pemesanan/{$pemesanan->getKey()}")->assertForbidden();
    }

    public function test_pemesanan_lunas_yang_lewat_otomatis_selesai_di_daftar_pengunjung(): void
    {
        $user = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->disetujui()->create([
            'status_pembayaran' => StatusPembayaran::Lunas,
            'tanggal_kunjungan' => now()->subDay()->toDateString(),
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/pemesanan')
            ->assertOk()
            ->assertJsonPath('data.0.id', $pemesanan->getKey())
            ->assertJsonPath('data.0.status', StatusPemesanan::Selesai->value);

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::Selesai->value,
        ]);
    }

    public function test_pengunjung_dapat_membatalkan_sebelum_disetujui(): void
    {
        $user = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/pemesanan/{$pemesanan->getKey()}/batalkan", [
            'alasan' => 'Jadwal bentrok.',
        ])->assertOk()->assertJsonPath('data.status', StatusPemesanan::Dibatalkan->value);

        $this->assertDatabaseHas('riwayat_pemesanan', [
            'pemesanan_id' => $pemesanan->getKey(),
            'status_baru' => StatusPemesanan::Dibatalkan->value,
            'catatan' => 'Jadwal bentrok.',
        ]);
    }

    public function test_pemesanan_yang_sudah_disetujui_tidak_dapat_dibatalkan(): void
    {
        $user = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->disetujui()->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/pemesanan/{$pemesanan->getKey()}/batalkan")->assertForbidden();
    }
}
