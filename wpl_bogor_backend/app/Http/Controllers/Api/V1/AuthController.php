<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Dedoc\Scramble\Attributes\Response as DocumentedResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Registrasi pengunjung.
     *
     * Membuat akun pengunjung baru dan langsung menerbitkan token Sanctum
     * untuk dipakai aplikasi mobile. Endpoint dibatasi 5 permintaan per menit.
     */
    #[DocumentedResponse(
        status: 201,
        description: 'Registrasi berhasil.',
        type: 'array{success: true, message: string, data: array{user: UserResource, token: string}}',
    )]
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = new User;
        $user->nama = $request->validated('nama');
        $user->email = $request->validated('email');
        $user->password = $request->validated('password');
        $user->nomor_telepon = $request->validated('nomor_telepon');
        $user->role = Role::Pengunjung;
        $user->aktif = true;
        $user->save();

        $token = $user->createToken('mobile')->plainTextToken;

        return ApiResponse::success([
            'user' => new UserResource($user),
            'token' => $token,
        ], 'Registrasi berhasil.', 201);
    }

    /**
     * Login pengunjung.
     *
     * Memvalidasi email dan kata sandi, lalu menerbitkan token Sanctum baru.
     * Hanya akun dengan role pengunjung yang dapat login melalui API mobile;
     * akun admin harus memakai dashboard web. Endpoint dibatasi 5 permintaan
     * per menit.
     */
    #[DocumentedResponse(
        status: 200,
        description: 'Login berhasil.',
        type: 'array{success: true, message: string, data: array{user: UserResource, token: string}}',
    )]
    #[DocumentedResponse(
        status: 401,
        description: 'Email atau kata sandi salah, atau akun tidak aktif.',
        type: 'array{success: false, message: string}',
    )]
    #[DocumentedResponse(
        status: 403,
        description: 'Akun admin harus login melalui dashboard web.',
        type: 'array{success: false, message: string}',
    )]
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! $user->aktif || ! Hash::check($request->validated('password'), $user->password)) {
            return ApiResponse::error('Email atau kata sandi salah.', 401);
        }

        if ($user->role !== Role::Pengunjung) {
            return ApiResponse::error('Akun admin harus login melalui dashboard web.', 403);
        }

        $token = $user->createToken('mobile')->plainTextToken;

        return ApiResponse::success([
            'user' => new UserResource($user),
            'token' => $token,
        ], 'Login berhasil.');
    }

    /**
     * Logout pengunjung.
     *
     * Menghapus token Sanctum yang sedang dipakai untuk request ini.
     *
     * @response array{success: true, message: string, data: null}
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'Logout berhasil.');
    }
}
