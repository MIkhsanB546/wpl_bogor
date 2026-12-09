<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PengaturanSistem;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class PengaturanController extends Controller
{
    public function kontak(): JsonResponse
    {
        return ApiResponse::success([
            'whatsapp' => PengaturanSistem::ambil(PengaturanSistem::KONTAK_WHATSAPP, ''),
            'email' => PengaturanSistem::ambil(PengaturanSistem::KONTAK_EMAIL, ''),
            'instagram' => PengaturanSistem::ambil(PengaturanSistem::KONTAK_INSTAGRAM, ''),
            'harga_snack' => (int) config('pemesanan.harga_snack', 5000),
        ]);
    }
}
