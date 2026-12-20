<?php

namespace Tests\Feature\Api;

use App\Enums\StatusAlternatif;
use App\Enums\StatusPemesanan;
use App\Models\AlternatifJadwal;
use App\Models\Fasilitas;
use App\Models\Pemesanan;
use App\Models\PengaturanSistem;
use App\Models\TarifFasilitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PemesananValidationTest extends TestCase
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

    /**
     * @return array<string, mixed>
     */
    private function payload(Fasilitas $fasilitas, ?TarifFasilitas $tarif = null): array
    {
        return [
            'nama_kelompok' => 'SD Negeri 1 Bogor',
            'jenis_kelompok' => 'Sekolah',
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
            'jumlah_anak' => 2,
            'jumlah_dewasa' => 1,
            'jumlah_snack' => 2,
            'fasilitas' => [
                [
                    'fasilitas_id' => $fasilitas->getKey(),
                    'tarif_fasilitas_id' => $tarif?->getKey(),
                ],
            ],
        ];
    }

    public function test_daftar_pemesanan_dapat_difilter_status_dan_mengembalikan_meta_paginasi(): void
    {
        $user = User::factory()->create();
        Pemesanan::factory()->for($user, 'pengguna')->create([
            'nama_kelompok' => 'Menunggu Satu',
        ]);
        Pemesanan::factory()->for($user, 'pengguna')->disetujui()->create([
            'nama_kelompok' => 'Disetujui Satu',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/pemesanan?status=disetujui')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_kelompok', 'Disetujui Satu')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 1)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_daftar_pemesanan_menolak_status_tidak_valid(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/pemesanan?status=status_ngawur')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_pemesanan_menolak_fasilitas_nonaktif(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $fasilitas = Fasilitas::factory()->tidakAktif()->create();

        $response = $this->postJson('/api/v1/pemesanan', $this->payload($fasilitas));
        $response->assertUnprocessable()
            ->assertJsonValidationErrors('fasilitas.0.fasilitas_id');

        $this->assertSame(
            'Fasilitas tidak ditemukan atau tidak aktif.',
            $response->json('errors')['fasilitas.0.fasilitas_id'][0],
        );

        $this->assertDatabaseCount('pemesanan', 0);
    }

    public function test_pemesanan_menolak_fasilitas_duplikat(): void
    {
        Sanctum::actingAs(User::factory()->create());
        ['fasilitas' => $fasilitas, 'tarif' => $tarif] = $this->fasilitasBerbayar();

        $data = $this->payload($fasilitas, $tarif);
        $data['fasilitas'][] = [
            'fasilitas_id' => $fasilitas->getKey(),
            'tarif_fasilitas_id' => $tarif->getKey(),
        ];

        $this->postJson('/api/v1/pemesanan', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('fasilitas.1.fasilitas_id');

        $this->assertDatabaseCount('pemesanan', 0);
    }

    public function test_pemesanan_menolak_tarif_nonaktif(): void
    {
        Sanctum::actingAs(User::factory()->create());
        ['fasilitas' => $fasilitas] = $this->fasilitasBerbayar();
        $tarifNonaktif = TarifFasilitas::factory()->for($fasilitas)->tidakAktif()->create();

        $this->postJson('/api/v1/pemesanan', $this->payload($fasilitas, $tarifNonaktif))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('fasilitas.0.tarif_fasilitas_id');

        $this->assertDatabaseCount('pemesanan', 0);
    }

    public function test_pemesanan_menolak_tarif_milik_fasilitas_lain(): void
    {
        Sanctum::actingAs(User::factory()->create());
        ['fasilitas' => $fasilitas] = $this->fasilitasBerbayar();
        $lain = Fasilitas::factory()->create();
        $tarifLain = TarifFasilitas::factory()->for($lain)->create();

        $this->postJson('/api/v1/pemesanan', $this->payload($fasilitas, $tarifLain))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('fasilitas.0.tarif_fasilitas_id');

        $this->assertDatabaseCount('pemesanan', 0);
    }

    public function test_pemesanan_menolak_tarif_untuk_fasilitas_gratis(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $gratis = Fasilitas::factory()->create(['nama' => 'Ruang Baca']);
        $lain = Fasilitas::factory()->create();
        $tarifAktifLain = TarifFasilitas::factory()->for($lain)->create();

        $this->postJson('/api/v1/pemesanan', [
            'nama_kelompok' => 'Grup Gratis',
            'jenis_kelompok' => 'Keluarga',
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
            'jumlah_anak' => 1,
            'jumlah_dewasa' => 1,
            'fasilitas' => [
                ['fasilitas_id' => $gratis->getKey(), 'tarif_fasilitas_id' => $tarifAktifLain->getKey()],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('fasilitas.0.tarif_fasilitas_id');

        $this->assertDatabaseCount('pemesanan', 0);
    }

    public function test_pemesanan_menolak_batas_maksimum_data(): void
    {
        Sanctum::actingAs(User::factory()->create());
        ['fasilitas' => $fasilitas, 'tarif' => $tarif] = $this->fasilitasBerbayar();

        $data = $this->payload($fasilitas, $tarif);
        $data['nama_kelompok'] = Str::repeat('a', 151);
        $data['jenis_kelompok'] = Str::repeat('b', 101);
        $data['jumlah_anak'] = 1001;
        $data['jumlah_dewasa'] = 1001;
        $data['jumlah_snack'] = 1001;
        $data['catatan'] = Str::repeat('c', 2001);

        $this->postJson('/api/v1/pemesanan', $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nama_kelompok',
                'jenis_kelompok',
                'jumlah_anak',
                'jumlah_dewasa',
                'jumlah_snack',
                'catatan',
            ]);

        $this->assertDatabaseCount('pemesanan', 0);
    }

    public function test_pemesanan_untuk_tanggal_hari_ini_diterima(): void
    {
        Sanctum::actingAs(User::factory()->create());
        ['fasilitas' => $fasilitas, 'tarif' => $tarif] = $this->fasilitasBerbayar();

        $data = $this->payload($fasilitas, $tarif);
        $data['tanggal_kunjungan'] = now()->toDateString();

        $this->postJson('/api/v1/pemesanan', $data)
            ->assertCreated()
            ->assertJsonPath('data.tanggal_kunjungan', now()->toDateString());
    }

    public function test_snapshot_harga_snack_tidak_berubah_setelah_pengaturan_diubah(): void
    {
        PengaturanSistem::simpan(PengaturanSistem::HARGA_SNACK, '5000');
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        ['fasilitas' => $fasilitas, 'tarif' => $tarif] = $this->fasilitasBerbayar(15000);

        $id = $this->postJson('/api/v1/pemesanan', $this->payload($fasilitas, $tarif))
            ->assertCreated()
            ->assertJsonPath('data.harga_snack', 5000)
            ->assertJsonPath('data.total_harga', 55000)
            ->json('data.id');

        PengaturanSistem::simpan(PengaturanSistem::HARGA_SNACK, '9000');

        $this->getJson("/api/v1/pemesanan/{$id}")
            ->assertOk()
            ->assertJsonPath('data.harga_snack', 5000)
            ->assertJsonPath('data.subtotal_snack', 10000)
            ->assertJsonPath('data.total_harga', 55000);
    }

    public function test_pembatalan_menolak_alasan_lebih_dari_500_karakter(): void
    {
        $user = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/pemesanan/{$pemesanan->getKey()}/batalkan", [
            'alasan' => Str::repeat('x', 501),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('alasan')
            ->assertJsonPath('errors.alasan.0', 'Alasan pembatalan maksimal 500 karakter.');

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::MenungguPersetujuan->value,
        ]);
    }

    public function test_pengunjung_tidak_dapat_membatalkan_pemesanan_orang_lain(): void
    {
        $pemesanan = Pemesanan::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/v1/pemesanan/{$pemesanan->getKey()}/batalkan")
            ->assertForbidden();

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::MenungguPersetujuan->value,
        ]);
    }

    public function test_penolakan_alternatif_menolak_alasan_lebih_dari_500_karakter(): void
    {
        $user = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->create([
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif,
        ]);
        AlternatifJadwal::factory()->for($pemesanan)->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/pemesanan/{$pemesanan->getKey()}/alternatif/tolak", [
            'alasan' => Str::repeat('x', 501),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('alasan')
            ->assertJsonPath('errors.alasan.0', 'Alasan maksimal 500 karakter.');

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif->value,
        ]);
    }

    public function test_pengunjung_tidak_dapat_menolak_alternatif_milik_orang_lain(): void
    {
        $pemilik = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($pemilik, 'pengguna')->create([
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif,
        ]);
        AlternatifJadwal::factory()->for($pemesanan)->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/v1/pemesanan/{$pemesanan->getKey()}/alternatif/tolak")
            ->assertForbidden();

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif->value,
        ]);
    }

    public function test_alternatif_yang_sudah_dijawab_tidak_dapat_diterima(): void
    {
        $user = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->create([
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif,
        ]);
        $alternatif = AlternatifJadwal::factory()->for($pemesanan)->create([
            'status' => StatusAlternatif::Ditolak,
        ]);
        Sanctum::actingAs($user);

        $response = $this->postJson(
            "/api/v1/pemesanan/{$pemesanan->getKey()}/alternatif/{$alternatif->getKey()}/terima",
        );
        $response->assertUnprocessable()
            ->assertJsonValidationErrors('alternatif');

        $this->assertSame(
            'Alternatif jadwal tidak valid atau sudah dijawab.',
            $response->json('errors')['alternatif'][0],
        );

        $this->assertDatabaseHas('pemesanan', [
            'id_pemesanan' => $pemesanan->getKey(),
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif->value,
        ]);
    }
}
