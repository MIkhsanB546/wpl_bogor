<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KodeGenerator
{
    public function buat(string $prefix, int $digit = 2, bool $harian = true): string
    {
        return DB::transaction(function () use ($prefix, $digit, $harian): string {
            $sekarang = now();
            $kunci = $harian ? $prefix.$sekarang->format('ymd') : $prefix;
            $batas = (10 ** $digit) - 1;

            DB::table('kode_sequence')->insertOrIgnore([
                'prefix' => $kunci,
                'urutan' => 0,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);

            $urutan = (int) DB::table('kode_sequence')
                ->where('prefix', $kunci)
                ->lockForUpdate()
                ->value('urutan') + 1;

            if ($urutan > $batas) {
                throw ValidationException::withMessages([
                    'kode' => "Kuota kode {$kunci} telah habis.",
                ]);
            }

            DB::table('kode_sequence')->where('prefix', $kunci)->update([
                'urutan' => $urutan,
                'updated_at' => $sekarang,
            ]);

            return $kunci.str_pad((string) $urutan, $digit, '0', STR_PAD_LEFT);
        });
    }
}
