<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Resources\PenggunaResource;
use App\Models\Pengguna;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $pengguna = new Pengguna;
        $pengguna->nama = $request->validated('nama');
        $pengguna->email = $request->validated('email');
        $pengguna->kata_sandi = $request->validated('kata_sandi');
        $pengguna->nomor_telepon = $request->validated('nomor_telepon');
        $pengguna->peran = Peran::Pengunjung;
        $pengguna->aktif = true;
        $pengguna->save();

        $token = $pengguna->createToken('mobile')->plainTextToken;

        return ApiResponse::success([
            'pengguna' => new PenggunaResource($pengguna),
            'token' => $token,
        ], 'Registrasi berhasil.', 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $pengguna = Pengguna::where('email', $request->validated('email'))->first();

        if (! $pengguna || ! $pengguna->aktif || ! Hash::check($request->validated('kata_sandi'), $pengguna->kata_sandi)) {
            return ApiResponse::error('Email atau kata sandi salah.', 401);
        }

        if ($pengguna->peran !== Peran::Pengunjung) {
            return ApiResponse::error('Akun admin harus login melalui dashboard web.', 403);
        }

        $token = $pengguna->createToken('mobile')->plainTextToken;

        return ApiResponse::success([
            'pengguna' => new PenggunaResource($pengguna),
            'token' => $token,
        ], 'Login berhasil.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'Logout berhasil.');
    }
}
