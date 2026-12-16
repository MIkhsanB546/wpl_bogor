<?php

namespace App\Services;

use App\Enums\StatusPemesanan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AkunService
{
    public function punyaPemesananAktif(User $user): bool
    {
        return $user->pemesanan()
            ->whereIn('status', [
                StatusPemesanan::MenungguPersetujuan->value,
                StatusPemesanan::MenungguKonfirmasiAlternatif->value,
                StatusPemesanan::Disetujui->value,
            ])
            ->exists();
    }

    public function hapus(User $user): void
    {
        if ($this->punyaPemesananAktif($user)) {
            throw ValidationException::withMessages([
                'akun' => 'Akun tidak dapat dihapus selama masih memiliki pemesanan aktif. Selesaikan atau batalkan pemesanan terlebih dahulu.',
            ]);
        }

        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->getKey())
                    ->delete();
            }

            $user->forceFill([
                'nama' => 'Akun Dihapus',
                'email' => 'dihapus+'.$user->getKey().'@invalid.local',
                'nomor_telepon' => null,
                'password' => Str::random(64),
                'aktif' => false,
                'token_ingat' => null,
            ])->save();

            $user->delete();
        });
    }

    public function cabutTokenLain(User $user, ?int $tokenId = null): void
    {
        $query = $user->tokens();

        if ($tokenId !== null) {
            $query->whereKeyNot($tokenId);
        }

        $query->delete();
    }
}
