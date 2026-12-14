<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PengaturanSistem;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(): View
    {
        return view('publik.beranda', [
            'hargaSnack' => PengaturanSistem::hargaSnack(),
            'koleksiDigital' => [
                ['label' => 'BSE Sekolah Dasar', 'jumlah' => 349],
                ['label' => 'BSE Sekolah Menengah Pertama', 'jumlah' => 226],
                ['label' => 'BSE Sekolah Menengah Atas', 'jumlah' => 110],
                ['label' => 'Koleksi Umum', 'jumlah' => 228],
            ],
        ]);
    }
}
