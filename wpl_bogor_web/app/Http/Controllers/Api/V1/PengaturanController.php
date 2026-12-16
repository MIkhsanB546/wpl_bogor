<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PengaturanSistem;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class PengaturanController extends Controller
{
    /**
     * Kontak publik dan harga snack.
     *
     * Mengembalikan pengaturan kontak yang tampil di aplikasi mobile.
     * Nilai yang belum diatur dikembalikan sebagai string kosong.
     * `harga_snack` adalah harga per porsi yang berlaku saat ini.
     *
     * @response array{success: true, message: string, data: array{whatsapp: string, email: string, instagram: string, harga_snack: int}}
     */
    public function kontak(): JsonResponse
    {
        return ApiResponse::success([
            'whatsapp' => PengaturanSistem::ambil(PengaturanSistem::KONTAK_WHATSAPP, ''),
            'email' => PengaturanSistem::ambil(PengaturanSistem::KONTAK_EMAIL, ''),
            'instagram' => PengaturanSistem::ambil(PengaturanSistem::KONTAK_INSTAGRAM, ''),
            'harga_snack' => PengaturanSistem::hargaSnack(),
        ]);
    }
}
