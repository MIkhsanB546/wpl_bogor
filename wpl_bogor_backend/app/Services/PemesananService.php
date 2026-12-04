<?php

namespace App\Services;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Models\Fasilitas;
use App\Models\Pemesanan;
use App\Models\RiwayatPemesanan;
use App\Models\TarifFasilitas;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PemesananService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function buat(User $pengguna, array $data): Pemesanan
    {
        return DB::transaction(function () use ($pengguna, $data) {
            $jumlahPeserta = (int) $data['jumlah_anak'] + (int) $data['jumlah_dewasa'];

            if ($jumlahPeserta < 1) {
                throw ValidationException::withMessages([
                    'jumlah_peserta' => 'Jumlah peserta minimal 1 orang.',
                ]);
            }

            $fasilitasTerpilih = $this->validasiFasilitas($data['fasilitas']);

            $pemesanan = Pemesanan::create([
                'pengguna_id' => $pengguna->id,
                'nama_kelompok' => $data['nama_kelompok'],
                'jenis_kelompok' => $data['jenis_kelompok'],
                'tanggal_kunjungan' => $data['tanggal_kunjungan'],
                'jumlah_anak' => $data['jumlah_anak'],
                'jumlah_dewasa' => $data['jumlah_dewasa'],
                'jumlah_peserta' => $jumlahPeserta,
                'jumlah_snack' => $data['jumlah_snack'] ?? $data['jumlah_anak'],
                'catatan' => $data['catatan'] ?? null,
                'status' => StatusPemesanan::MenungguPersetujuan,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
                'total_harga' => 0,
            ]);

            $totalHarga = 0;

            foreach ($fasilitasTerpilih as $item) {
                $subtotal = $item['tarif'] ? $item['tarif']->harga * $jumlahPeserta : 0;
                $totalHarga += $subtotal;

                $pemesanan->fasilitas()->create([
                    'fasilitas_id' => $item['fasilitas']->id,
                    'nama_fasilitas' => $item['fasilitas']->nama,
                    'tarif_fasilitas_id' => $item['tarif']?->id,
                    'nama_tarif' => $item['tarif']?->nama,
                    'harga_satuan' => $item['tarif']?->harga ?? 0,
                    'subtotal' => $subtotal,
                ]);
            }

            $pemesanan->total_harga = $totalHarga;
            $pemesanan->save();

            $this->catatRiwayat(
                $pemesanan,
                $pengguna,
                null,
                StatusPemesanan::MenungguPersetujuan,
                'Pemesanan dibuat oleh pengunjung.',
                null,
                $pemesanan->tanggal_kunjungan?->toDateString(),
            );

            return $pemesanan->load(['fasilitas', 'riwayat.pengguna']);
        });
    }

    public function batalkan(Pemesanan $pemesanan, User $pengguna, ?string $alasan = null): Pemesanan
    {
        return DB::transaction(function () use ($pemesanan, $pengguna, $alasan) {
            $pemesanan = $this->kunciPemesanan($pemesanan);

            if (! $pemesanan->status?->bisaDibatalkan()) {
                throw ValidationException::withMessages([
                    'status' => 'Pemesanan hanya dapat dibatalkan sebelum disetujui.',
                ]);
            }

            $statusLama = $pemesanan->status;
            $pemesanan->status = StatusPemesanan::Dibatalkan;
            $pemesanan->save();

            $this->catatRiwayat(
                $pemesanan,
                $pengguna,
                $statusLama,
                StatusPemesanan::Dibatalkan,
                $alasan ?: 'Dibatalkan oleh pengunjung.',
            );

            return $pemesanan->load(['fasilitas', 'riwayat.pengguna']);
        });
    }

    public function setujui(Pemesanan $pemesanan, User $admin, ?string $catatan = null): Pemesanan
    {
        return $this->ubahStatus(
            $pemesanan,
            $admin,
            StatusPemesanan::Disetujui,
            $catatan ?: 'Pemesanan disetujui oleh admin.',
        );
    }

    public function tolak(Pemesanan $pemesanan, User $admin, string $alasan): Pemesanan
    {
        return $this->ubahStatus($pemesanan, $admin, StatusPemesanan::Ditolak, $alasan);
    }

    private function ubahStatus(
        Pemesanan $pemesanan,
        User $oleh,
        StatusPemesanan $statusBaru,
        ?string $catatan,
    ): Pemesanan {
        return DB::transaction(function () use ($pemesanan, $oleh, $statusBaru, $catatan) {
            $pemesanan = $this->kunciPemesanan($pemesanan);

            if (! $pemesanan->status?->bisaDisetujui()) {
                throw ValidationException::withMessages([
                    'status' => 'Status pemesanan tidak dapat diubah.',
                ]);
            }

            $statusLama = $pemesanan->status;
            $pemesanan->status = $statusBaru;
            $pemesanan->save();

            $this->catatRiwayat($pemesanan, $oleh, $statusLama, $statusBaru, $catatan);

            return $pemesanan->load(['fasilitas', 'riwayat.pengguna']);
        });
    }

    private function kunciPemesanan(Pemesanan $pemesanan): Pemesanan
    {
        return Pemesanan::query()
            ->whereKey($pemesanan->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * @param  array<int, array<string, mixed>>  $daftar
     * @return array<int, array{fasilitas: Fasilitas, tarif: ?TarifFasilitas}>
     */
    private function validasiFasilitas(array $daftar): array
    {
        $hasil = [];
        $idTerpakai = [];

        foreach ($daftar as $index => $item) {
            $fasilitas = Fasilitas::query()
                ->where('aktif', true)
                ->find($item['fasilitas_id']);

            if (! $fasilitas) {
                throw ValidationException::withMessages([
                    "fasilitas.$index.fasilitas_id" => 'Fasilitas tidak ditemukan atau tidak aktif.',
                ]);
            }

            if (in_array($fasilitas->id, $idTerpakai, true)) {
                throw ValidationException::withMessages([
                    "fasilitas.$index.fasilitas_id" => 'Fasilitas tidak boleh dipilih lebih dari sekali.',
                ]);
            }

            $idTerpakai[] = $fasilitas->id;

            $tarif = null;

            if (! empty($item['tarif_fasilitas_id'])) {
                $tarif = TarifFasilitas::query()
                    ->where('fasilitas_id', $fasilitas->id)
                    ->where('aktif', true)
                    ->find($item['tarif_fasilitas_id']);

                if (! $tarif) {
                    throw ValidationException::withMessages([
                        "fasilitas.$index.tarif_fasilitas_id" => 'Tarif tidak ditemukan untuk fasilitas ini.',
                    ]);
                }
            }

            $punyaTarif = $fasilitas->tarif()->where('aktif', true)->exists();

            if ($punyaTarif && ! $tarif) {
                throw ValidationException::withMessages([
                    "fasilitas.$index.tarif_fasilitas_id" => 'Pilih tarif untuk fasilitas ini.',
                ]);
            }

            if (! $punyaTarif && $tarif) {
                throw ValidationException::withMessages([
                    "fasilitas.$index.tarif_fasilitas_id" => 'Fasilitas ini tidak memiliki tarif.',
                ]);
            }

            $hasil[] = [
                'fasilitas' => $fasilitas,
                'tarif' => $tarif,
            ];
        }

        return $hasil;
    }

    private function catatRiwayat(
        Pemesanan $pemesanan,
        ?User $oleh,
        ?StatusPemesanan $statusLama,
        StatusPemesanan $statusBaru,
        ?string $catatan = null,
        ?string $tanggalLama = null,
        ?string $tanggalBaru = null,
    ): RiwayatPemesanan {
        return $pemesanan->riwayat()->create([
            'pengguna_id' => $oleh?->id,
            'status_lama' => $statusLama,
            'status_baru' => $statusBaru,
            'tanggal_lama' => $tanggalLama,
            'tanggal_baru' => $tanggalBaru,
            'catatan' => $catatan,
        ]);
    }
}
