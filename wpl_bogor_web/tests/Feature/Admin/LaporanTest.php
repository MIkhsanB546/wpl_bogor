<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusPembayaran;
use App\Exports\LaporanPemesananExport;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_dapat_melihat_laporan_pemesanan(): void
    {
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'nama_kelompok' => 'Sekolah Laporan',
            'jumlah_anak' => 3,
            'jumlah_dewasa' => 2,
            'total_harga' => 90000,
            'status_pembayaran' => StatusPembayaran::Lunas,
            'tanggal_kunjungan' => now()->toDateString(),
        ]);

        Pembayaran::factory()->for($pemesanan)->create(['jumlah' => 90000]);

        $this->actingAs($this->admin())
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSee('Sekolah Laporan')
            ->assertSee('Pendapatan Lunas')
            ->assertSee('90.000')
            ->assertSee('Export PDF')
            ->assertSee('Export Excel');
    }

    public function test_laporan_dapat_difilter_berdasarkan_status(): void
    {
        Pemesanan::factory()->disetujui()->create([
            'nama_kelompok' => 'Grup Disetujui',
            'tanggal_kunjungan' => now()->toDateString(),
        ]);
        Pemesanan::factory()->create([
            'nama_kelompok' => 'Grup Menunggu',
            'tanggal_kunjungan' => now()->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.laporan.index', ['status' => 'disetujui']))
            ->assertOk()
            ->assertSee('Grup Disetujui')
            ->assertDontSee('Grup Menunggu');
    }

    public function test_laporan_dapat_difilter_berdasarkan_periode(): void
    {
        Pemesanan::factory()->create([
            'nama_kelompok' => 'Dalam Periode',
            'tanggal_kunjungan' => now()->toDateString(),
        ]);
        Pemesanan::factory()->create([
            'nama_kelompok' => 'Luar Periode',
            'tanggal_kunjungan' => now()->startOfMonth()->subDay()->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.laporan.index', [
                'dari' => now()->toDateString(),
                'sampai' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Dalam Periode')
            ->assertDontSee('Luar Periode');
    }

    public function test_laporan_dapat_diurutkan_berdasarkan_tanggal_kunjungan(): void
    {
        Pemesanan::factory()->create([
            'nama_kelompok' => 'Laporan Awal',
            'tanggal_kunjungan' => now()->startOfMonth()->addDay()->toDateString(),
        ]);
        Pemesanan::factory()->create([
            'nama_kelompok' => 'Laporan Akhir',
            'tanggal_kunjungan' => now()->startOfMonth()->addDays(5)->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.laporan.index', ['sort' => 'tanggal_kunjungan:desc']))
            ->assertOk()
            ->assertSeeInOrder(['Laporan Akhir', 'Laporan Awal']);

        $this->actingAs($this->admin())
            ->get(route('admin.laporan.index', ['sort' => 'tanggal_kunjungan:asc']))
            ->assertOk()
            ->assertSeeInOrder(['Laporan Awal', 'Laporan Akhir']);
    }

    public function test_laporan_menampilkan_petugas_konfirmasi(): void
    {
        $petugas = User::factory()->admin()->create(['nama' => 'Petugas Laporan']);
        Pemesanan::factory()->disetujui()->create([
            'nama_kelompok' => 'Grup Petugas',
            'tanggal_kunjungan' => now()->toDateString(),
            'dikonfirmasi_oleh' => $petugas->getKey(),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSee('Petugas Konfirmasi')
            ->assertSee('Petugas Laporan');
    }

    public function test_export_excel_menyertakan_kolom_petugas_konfirmasi(): void
    {
        $petugas = User::factory()->admin()->create(['nama' => 'Petugas Export']);
        $pemesanan = Pemesanan::factory()->disetujui()->create([
            'dikonfirmasi_oleh' => $petugas->getKey(),
        ]);

        $export = new LaporanPemesananExport(
            collect([$pemesanan]),
        );

        $this->assertContains('Dikonfirmasi Oleh', $export->headings());
        $this->assertSame('Petugas Export', $export->map($pemesanan)[6]);
    }

    public function test_laporan_pdf_dapat_diunduh(): void
    {
        Pemesanan::factory()->create([
            'nama_kelompok' => 'Grup PDF',
            'tanggal_kunjungan' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.laporan.pdf'));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $response->assertDownload('laporan-pemesanan-'
            .now()->startOfMonth()->toDateString()
            .'-sampai-'
            .now()->endOfMonth()->toDateString()
            .'.pdf');
    }

    public function test_laporan_excel_dapat_diunduh(): void
    {
        Pemesanan::factory()->create([
            'nama_kelompok' => 'Grup Excel',
            'tanggal_kunjungan' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.laporan.excel'));

        $response->assertOk();
        $response->assertDownload('laporan-pemesanan-'
            .now()->startOfMonth()->toDateString()
            .'-sampai-'
            .now()->endOfMonth()->toDateString()
            .'.xlsx');
    }

    public function test_tanggal_akhir_laporan_tidak_boleh_sebelum_tanggal_awal(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.laporan.index', [
                'dari' => '2026-12-10',
                'sampai' => '2026-12-01',
            ]))
            ->assertSessionHasErrors('sampai');
    }

    public function test_pengunjung_tidak_dapat_mengakses_laporan(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.laporan.index'))
            ->assertForbidden();
    }
}
