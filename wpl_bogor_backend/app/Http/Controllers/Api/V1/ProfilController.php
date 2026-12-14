<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\HapusAkunRequest;
use App\Http\Requests\Api\UpdatePasswordRequest;
use App\Http\Requests\Api\UpdateProfilRequest;
use App\Http\Resources\UserResource;
use App\Services\AkunService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class ProfilController extends Controller
{
    /**
     * Detail profil pengunjung.
     *
     * Mengembalikan data profil pengguna yang sedang login.
     *
     * @response array{success: true, message: string, data: UserResource}
     */
    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(new UserResource($request->user()));
    }

    /**
     * Perbarui profil pengunjung.
     *
     * Nama dan nomor telepon dapat diubah langsung. Perubahan email wajib
     * menyertakan kata sandi saat ini pada field `current_password`.
     * Kata sandi diubah melalui endpoint tersendiri.
     *
     * @response array{success: true, message: string, data: UserResource}
     */
    public function update(UpdateProfilRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->nama = $request->validated('nama');

        if ($request->has('email')) {
            $user->email = $request->validated('email');
        }

        $user->nomor_telepon = $request->validated('nomor_telepon');
        $user->save();

        return ApiResponse::success(new UserResource($user), 'Profil berhasil diperbarui.');
    }

    /**
     * Ubah kata sandi pengunjung.
     *
     * Token lain milik pengguna dicabut setelah kata sandi berubah. Token yang
     * dipakai untuk request ini tetap berlaku.
     *
     * @response array{success: true, message: string, data: null}
     */
    public function updatePassword(UpdatePasswordRequest $request, AkunService $akunService): JsonResponse
    {
        $user = $request->user();
        $user->password = $request->validated('password');
        $user->save();

        $token = $user->currentAccessToken();
        $akunService->cabutTokenLain(
            $user,
            $token instanceof PersonalAccessToken ? $token->getKey() : null,
        );

        return ApiResponse::success(null, 'Kata sandi berhasil diperbarui.');
    }

    /**
     * Hapus akun pengunjung.
     *
     * Akun dihapus lunak dan data pribadinya dianonimkan. Riwayat pemesanan
     * tetap disimpan untuk kebutuhan admin. Penghapusan ditolak selama masih
     * ada pemesanan berstatus menunggu persetujuan, menunggu konfirmasi
     * alternatif, atau disetujui.
     *
     * @response array{success: true, message: string, data: null}
     */
    public function destroy(HapusAkunRequest $request, AkunService $akunService): JsonResponse
    {
        $akunService->hapus($request->user());

        return ApiResponse::success(null, 'Akun berhasil dihapus.');
    }
}
