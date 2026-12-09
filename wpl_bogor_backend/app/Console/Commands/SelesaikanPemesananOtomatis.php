<?php

namespace App\Console\Commands;

use App\Services\PemesananService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pemesanan:selesaikan-otomatis')]
#[Description('Tandai pemesanan lunas yang tanggal kunjungannya telah lewat sebagai selesai')]
class SelesaikanPemesananOtomatis extends Command
{
    public function handle(PemesananService $pemesananService): int
    {
        $jumlah = $pemesananService->selesaikanOtomatis();

        $this->info("{$jumlah} pemesanan ditandai selesai otomatis.");

        return self::SUCCESS;
    }
}
