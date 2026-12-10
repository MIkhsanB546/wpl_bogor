<?php

namespace Tests\Feature\Web;

use App\Models\PengaturanSistem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_menampilkan_profil_dan_informasi_utama(): void
    {
        PengaturanSistem::simpan(PengaturanSistem::KONTAK_WHATSAPP, '6281234567890');
        PengaturanSistem::simpan(PengaturanSistem::KONTAK_EMAIL, 'layanan@bogor.go.id');
        PengaturanSistem::simpan(PengaturanSistem::KONTAK_INSTAGRAM, '@perpusbogor');

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Perpustakaan dan Galeri')
            ->assertSee('Kota Bogor')
            ->assertSee('1972')
            ->assertSee('27.436')
            ->assertSee('62.700')
            ->assertSee('Jalan Kapten Muslihat No. 21')
            ->assertSee('Tour Galeri')
            ->assertSee('Rp15.000')
            ->assertSee('Rp25.000')
            ->assertSee('layanan@bogor.go.id')
            ->assertSee('@perpusbogor');
    }

    public function test_halaman_masuk_dan_daftar_dapat_dibuka_tamu(): void
    {
        $this->get(route('masuk'))->assertOk()->assertSee('Masuk');
        $this->get(route('daftar'))->assertOk()->assertSee('Buat akun');
    }

    public function test_tamu_dialihkan_ke_halaman_masuk_saat_membuka_pemesanan(): void
    {
        $this->get(route('pemesanan-saya.index'))->assertRedirect(route('masuk'));
        $this->get(route('pemesanan-saya.create'))->assertRedirect(route('masuk'));
    }
}
