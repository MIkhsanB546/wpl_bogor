<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FasilitasResource;
use App\Models\Fasilitas;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class FasilitasController extends Controller
{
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
