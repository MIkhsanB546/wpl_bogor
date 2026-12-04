<?php

namespace App\Policies;

use App\Models\Pemesanan;
use App\Models\User;

class PemesananPolicy
{
    public function view(User $user, Pemesanan $pemesanan): bool
    {
        return $user->id === $pemesanan->pengguna_id || $this->admin($user);
    }

    public function batalkan(User $user, Pemesanan $pemesanan): bool
    {
        return $user->id === $pemesanan->pengguna_id
            && (bool) $pemesanan->status?->bisaDibatalkan();
    }

    public function setujui(User $user, Pemesanan $pemesanan): bool
    {
        return $this->admin($user)
            && (bool) $pemesanan->status?->bisaDisetujui();
    }

    public function tolak(User $user, Pemesanan $pemesanan): bool
    {
        return $this->setujui($user, $pemesanan);
    }

    public function tawarkanAlternatif(User $user, Pemesanan $pemesanan): bool
    {
        return $this->admin($user)
            && (bool) $pemesanan->status?->bisaDitawariAlternatif();
    }

    public function konfirmasiAlternatif(User $user, Pemesanan $pemesanan): bool
    {
        return $user->id === $pemesanan->pengguna_id
            && (bool) $pemesanan->status?->bisaKonfirmasiAlternatif();
    }

    private function admin(User $user): bool
    {
        return $user->aktif && (bool) $user->role?->isAdmin();
    }
}
