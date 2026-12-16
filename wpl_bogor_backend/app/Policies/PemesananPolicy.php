<?php

namespace App\Policies;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Models\Pemesanan;
use App\Models\User;

class PemesananPolicy
{
    public function view(User $user, Pemesanan $pemesanan): bool
    {
        return $user->getKey() === $pemesanan->pengguna_id || $this->admin($user);
    }

    public function batalkan(User $user, Pemesanan $pemesanan): bool
    {
        return $user->getKey() === $pemesanan->pengguna_id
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

    public function ubah(User $user, Pemesanan $pemesanan): bool
    {
        return $this->admin($user)
            && (bool) $pemesanan->status?->bisaDiubah()
            && $pemesanan->pembayaran === null;
    }

    public function tawarkanAlternatif(User $user, Pemesanan $pemesanan): bool
    {
        return $this->admin($user)
            && (bool) $pemesanan->status?->bisaDitawariAlternatif();
    }

    public function konfirmasiAlternatif(User $user, Pemesanan $pemesanan): bool
    {
        return $user->getKey() === $pemesanan->pengguna_id
            && (bool) $pemesanan->status?->bisaKonfirmasiAlternatif();
    }

    public function catatPembayaran(User $user, Pemesanan $pemesanan): bool
    {
        return $this->admin($user)
            && $pemesanan->status === StatusPemesanan::Disetujui
            && $pemesanan->status_pembayaran === StatusPembayaran::BelumDibayar
            && (int) $pemesanan->total_harga > 0
            && now()->toDateString() <= $pemesanan->tanggal_kunjungan?->toDateString();
    }

    public function selesaikan(User $user, Pemesanan $pemesanan): bool
    {
        return $this->admin($user)
            && $pemesanan->status === StatusPemesanan::Disetujui
            && now()->toDateString() >= $pemesanan->tanggal_kunjungan?->toDateString();
    }

    private function admin(User $user): bool
    {
        return $user->aktif && (bool) $user->role?->isAdmin();
    }
}
