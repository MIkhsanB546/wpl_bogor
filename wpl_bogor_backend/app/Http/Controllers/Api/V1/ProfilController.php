<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateProfilRequest;
use App\Http\Resources\UserResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfilController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(new UserResource($request->user()));
    }

    public function update(UpdateProfilRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->nama = $request->validated('nama');
        $user->nomor_telepon = $request->validated('nomor_telepon');
        $user->save();

        return ApiResponse::success(new UserResource($user), 'Profil berhasil diperbarui.');
    }
}
