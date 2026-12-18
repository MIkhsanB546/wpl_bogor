<?php

namespace Tests\Feature\Web;

use App\Enums\Role;
use App\Enums\StatusAlternatif;
use App\Enums\StatusPemesanan;
use App\Models\AlternatifJadwal;
use App\Models\Fasilitas;
use App\Models\Pemesanan;
use App\Models\PengaturanSistem;
use App\Models\TarifFasilitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemesananWebTest extends TestCase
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
    private function dataPemesanan(Fasilitas $fasilitas, ?TarifFasilitas $tarif = null): array
    {
        return [
            'nama_kelompok' => 'SD Negeri 1 Bogor',
            'jenis_kelompok' => 'Sekolah',
            'tanggal_kunjungan' => now()->addWeek()->toDateString(),
            'jumlah_anak' => 10,
            'jumlah_dewasa' => 2,
            'jumlah_snack' => 10,
            'catatan' => 'Mohon dipandu.',
            'fasilitas' => [
                [
                    'fasilitas_id' => $fasilitas->getKey(),
                    'tarif_fasilitas_id' => $tarif?->getKey(),
                ],
            ],
        ];
    }

    public function test_pengunjung_dapat_mendaftar_dan_langsung_masuk(): void
    {
        $response = $this->post(route('daftar.store'), [
            'nama' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'nomor_telepon' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('pemesanan-saya.create'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.com',
            'nama' => 'Budi Santoso',
            'role' => Role::Pengunjung->value,
            'aktif' => true,
        ]);
    }

    public function test_pengunjung_dapat_masuk_dan_dialihkan_ke_tujuan_awal(): void
    {
        $user = User::factory()->create([
            'email' => 'budi@example.com',
            'password' => 'password123',
        ]);

        $this->get(route('pemesanan-saya.create'))->assertRedirect(route('masuk'));

        $this->post(route('masuk.store'), [
            'email' => 'budi@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('pemesanan-saya.create'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_tidak_dapat_masuk_melalui_portal_pengunjung(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);

        $this->post(route('masuk.store'), [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pengunjung_dapat_membuka_halaman_pengajuan(): void
    {
        $user = User::factory()->create();
        ['fasilitas' => $fasilitas, 'tarif' => $tarif] = $this->fasilitasBerbayar(15000);

        $this->actingAs($user)
            ->get(route('pemesanan-saya.create'))
            ->assertOk()
            ->assertSee('Ajukan Kunjungan')
            ->assertSee('Tour Galeri')
            ->assertSee('15.000')
            ->assertSee('Ringkasan Pengajuan')
            ->assertSee($user->nama);
    }

    public function test_halaman_pengajuan_menampilkan_snack_gratis(): void
    {
        PengaturanSistem::simpan(PengaturanSistem::HARGA_SNACK, '0');

        $user = User::factory()->create();
        $this->fasilitasBerbayar(15000);

        $this->actingAs($user)
            ->get(route('pemesanan-saya.create'))
            ->assertOk()
            ->assertSee('Snack gratis');
    }

    public function test_detail_pemesanan_menampilkan_snack_gratis(): void
    {
        $user = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->create([
            'jumlah_snack' => 10,
            'harga_snack' => 0,
            'subtotal_snack' => 0,
            'total_harga' => 150000,
        ]);

        $this->actingAs($user)
            ->get(route('pemesanan-saya.show', $pemesanan))
            ->assertOk()
            ->assertSee('Gratis');
    }

    public function test_pengunjung_dapat_mengajukan_kunjungan(): void
    {
        PengaturanSistem::simpan(PengaturanSistem::HARGA_SNACK, '5000');

        $user = User::factory()->create();
        ['fasilitas' => $fasilitas, 'tarif' => $tarif] = $this->fasilitasBerbayar(15000);

        $response = $this->actingAs($user)->post(
            route('pemesanan-saya.store'),
            $this->dataPemesanan($fasilitas, $tarif),
        );

        $pemesanan = Pemesanan::firstOrFail();

        $response->assertRedirect(route('pemesanan-saya.show', $pemesanan));
        $response->assertSessionHas('sukses');

        $this->assertDatabaseHas('pemesanan', [
            'pengguna_id' => $user->getKey(),
            'nama_kelompok' => 'SD Negeri 1 Bogor',
            'jumlah_peserta' => 12,
            'subtotal_snack' => 50000,
            'total_harga' => 230000,
            'status' => StatusPemesanan::MenungguPersetujuan->value,
        ]);

        $this->actingAs($user)
            ->get(route('pemesanan-saya.show', $pemesanan))
            ->assertOk()
            ->assertSee('SD Negeri 1 Bogor')
            ->assertSee('Menunggu Persetujuan')
            ->assertSee('Rp 230.000');
    }

    public function test_pengunjung_hanya_melihat_pemesanan_miliknya(): void
    {
        $user = User::factory()->create();
        $milikSendiri = Pemesanan::factory()->for($user, 'pengguna')->create([
            'nama_kelompok' => 'Kelompok Sendiri',
        ]);
        $milikOrangLain = Pemesanan::factory()->create([
            'nama_kelompok' => 'Kelompok Orang Lain',
        ]);

        $this->actingAs($user)
            ->get(route('pemesanan-saya.index'))
            ->assertOk()
            ->assertSee('Kelompok Sendiri')
            ->assertDontSee('Kelompok Orang Lain');

        $this->actingAs($user)
            ->get(route('pemesanan-saya.show', $milikOrangLain))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('pemesanan-saya.show', $milikSendiri))
            ->assertOk();
    }

    public function test_pengunjung_dapat_menerima_alternatif_jadwal(): void
    {
        $user = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->create([
            'tanggal_kunjungan' => now()->addWeek()->toDateString(),
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif,
        ]);
        $diterima = AlternatifJadwal::factory()->for($pemesanan)->create([
            'tanggal' => now()->addDays(10)->toDateString(),
        ]);
        AlternatifJadwal::factory()->for($pemesanan)->create([
            'tanggal' => now()->addDays(12)->toDateString(),
        ]);

        $response = $this->actingAs($user)->post(
            route('pemesanan-saya.alternatif.terima', [$pemesanan, $diterima]),
        );

        $response->assertRedirect();
        $response->assertSessionHas('sukses');

        $this->assertSame(StatusPemesanan::MenungguPersetujuan, $pemesanan->fresh()->status);
        $this->assertSame(
            $diterima->tanggal?->toDateString(),
            $pemesanan->fresh()->tanggal_kunjungan?->toDateString(),
        );
        $this->assertDatabaseHas('alternatif_jadwal', [
            'id_alternatif_jadwal' => $diterima->getKey(),
            'status' => StatusAlternatif::Diterima->value,
        ]);
        $this->assertDatabaseMissing('alternatif_jadwal', [
            'pemesanan_id' => $pemesanan->getKey(),
            'status' => StatusAlternatif::Ditawarkan->value,
        ]);
    }

    public function test_pengunjung_dapat_menolak_semua_alternatif(): void
    {
        $user = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->create([
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif,
        ]);
        AlternatifJadwal::factory()->for($pemesanan)->create();

        $this->actingAs($user)
            ->post(route('pemesanan-saya.alternatif.tolak', $pemesanan), [
                'alasan' => 'Semua tanggal bentrok.',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame(StatusPemesanan::MenungguPersetujuan, $pemesanan->fresh()->status);
        $this->assertDatabaseMissing('alternatif_jadwal', [
            'pemesanan_id' => $pemesanan->getKey(),
            'status' => StatusAlternatif::Ditawarkan->value,
        ]);
    }

    public function test_pengunjung_dapat_membatalkan_pemesanan_sebelum_disetujui(): void
    {
        $user = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->create();

        $this->actingAs($user)
            ->post(route('pemesanan-saya.batalkan', $pemesanan), [
                'alasan' => 'Jadwal kegiatan berubah.',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame(StatusPemesanan::Dibatalkan, $pemesanan->fresh()->status);
    }

    public function test_pengunjung_tidak_dapat_membatalkan_pemesanan_yang_sudah_disetujui(): void
    {
        $user = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->disetujui()->create();

        $this->actingAs($user)
            ->post(route('pemesanan-saya.batalkan', $pemesanan))
            ->assertForbidden();

        $this->assertSame(StatusPemesanan::Disetujui, $pemesanan->fresh()->status);
    }

    public function test_alternatif_milik_pemesanan_lain_tidak_dapat_diterima(): void
    {
        $user = User::factory()->create();
        $pemesanan = Pemesanan::factory()->for($user, 'pengguna')->create([
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif,
        ]);
        $lain = Pemesanan::factory()->for($user, 'pengguna')->create([
            'status' => StatusPemesanan::MenungguKonfirmasiAlternatif,
        ]);
        $alternatifLain = AlternatifJadwal::factory()->for($lain)->create();

        $this->actingAs($user)
            ->post(route('pemesanan-saya.alternatif.terima', [$pemesanan, $alternatifLain]))
            ->assertNotFound();
    }

    public function test_pengunjung_tidak_dapat_mengakses_pemesanan_milik_orang_lain(): void
    {
        $pemesanan = Pemesanan::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('pemesanan-saya.show', $pemesanan))
            ->assertForbidden();
    }
}
