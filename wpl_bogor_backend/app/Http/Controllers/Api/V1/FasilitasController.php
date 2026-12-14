<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FasilitasResource;
use App\Models\Fasilitas;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class FasilitasController extends Controller
{
    /**
     * Daftar fasilitas aktif.
     *
     * Mengembalikan seluruh fasilitas yang aktif beserta tarif aktifnya,
     * diurutkan berdasarkan urutan lalu nama.
     *
     * @response array{success: true, message: string, data: array<int, FasilitasResource>}
     */
    public function index(): JsonResponse
    {
        $fasilitas = Fasilitas::query()
            ->where('aktif', true)
            ->with([
                'tarif' => fn ($query) => $query->where('aktif', true)->orderBy('urutan')->orderBy('harga'),
            ])
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        return ApiResponse::success(FasilitasResource::collection($fasilitas)->resolve());
    }
}
