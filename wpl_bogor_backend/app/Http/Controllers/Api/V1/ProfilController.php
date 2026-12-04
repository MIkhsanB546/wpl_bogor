<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateProfilRequest;
use App\Http\Resources\PenggunaResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfilController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(new PenggunaResource($request->user()));
    }

    public function update(UpdateProfilRequest $request): JsonResponse
    {
        $pengguna = $request->user();
        $pengguna->nama = $request->validated('nama');
        $pengguna->nomor_telepon = $request->validated('nomor_telepon');
        $pengguna->save();

        return ApiResponse::success(new PenggunaResource($pengguna), 'Profil berhasil diperbarui.');
    }
}
