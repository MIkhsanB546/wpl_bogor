<?php

namespace App\Policies;

use App\Enums\StatusPemesanan;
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
            && $pemesanan->status === StatusPemesanan::MenungguPersetujuan;
    }

    public function setujui(User $user, Pemesanan $pemesanan): bool
    {
        return $this->admin($user)
            && $pemesanan->status === StatusPemesanan::MenungguPersetujuan;
    }

    public function tolak(User $user, Pemesanan $pemesanan): bool
    {
        return $this->setujui($user, $pemesanan);
    }

    private function admin(User $user): bool
    {
        return $user->aktif && (bool) $user->role?->isAdmin();
    }
}
