<?php

namespace App\Services;

use App\Enums\StatusAlternatif;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPemesanan;
use App\Models\AlternatifJadwal;
use App\Models\Fasilitas;
use App\Models\Pemesanan;
use App\Models\PengaturanSistem;
use App\Models\RiwayatPemesanan;
use App\Models\TarifFasilitas;
use App\Models\User;
use Illuminate\Support\Carbon;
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

            $hargaSnack = PengaturanSistem::hargaSnack();
            $jumlahSnack = (int) ($data['jumlah_snack'] ?? $data['jumlah_anak']);
            $subtotalSnack = $jumlahSnack * $hargaSnack;

            $pemesanan = Pemesanan::create([
                'pengguna_id' => $pengguna->getKey(),
                'nama_kelompok' => $data['nama_kelompok'],
                'jenis_kelompok' => $data['jenis_kelompok'],
                'tanggal_kunjungan' => $data['tanggal_kunjungan'],
                'jumlah_anak' => $data['jumlah_anak'],
                'jumlah_dewasa' => $data['jumlah_dewasa'],
                'jumlah_peserta' => $jumlahPeserta,
                'jumlah_snack' => $jumlahSnack,
                'harga_snack' => $hargaSnack,
                'subtotal_snack' => $subtotalSnack,
                'catatan' => $data['catatan'] ?? null,
                'status' => StatusPemesanan::MenungguPersetujuan,
                'status_pembayaran' => StatusPembayaran::BelumDibayar,
                'total_harga' => 0,
            ]);

            $totalHarga = $subtotalSnack;

            foreach ($fasilitasTerpilih as $item) {
                $subtotal = $item['tarif'] ? $item['tarif']->harga * $jumlahPeserta : 0;
                $totalHarga += $subtotal;

                $pemesanan->fasilitas()->create([
                    'fasilitas_id' => $item['fasilitas']->getKey(),
                    'nama_fasilitas' => $item['fasilitas']->nama,
                    'tarif_fasilitas_id' => $item['tarif']?->getKey(),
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

            return $pemesanan->load(['fasilitas', 'riwayat.pengguna', 'pembayaran']);
        });
    }

    /**
     * Perbarui data pemesanan oleh admin tanpa mengubah status pemesanan.
     *
     * @param  array<string, mixed>  $data
     */
    public function ubah(Pemesanan $pemesanan, User $admin, array $data): Pemesanan
    {
        return DB::transaction(function () use ($pemesanan, $admin, $data) {
            $pemesanan = $this->kunciPemesanan($pemesanan);

            if (! $pemesanan->status?->bisaDiubah()) {
                throw ValidationException::withMessages([
                    'status' => 'Pemesanan ini tidak dapat diubah pada status saat ini.',
                ]);
            }

            if ($pemesanan->pembayaran !== null) {
                throw ValidationException::withMessages([
                    'status_pembayaran' => 'Pemesanan yang sudah memiliki pembayaran tidak dapat diubah.',
                ]);
            }

            $jumlahPeserta = (int) $data['jumlah_anak'] + (int) $data['jumlah_dewasa'];

            if ($jumlahPeserta < 1) {
                throw ValidationException::withMessages([
                    'jumlah_peserta' => 'Jumlah peserta minimal 1 orang.',
                ]);
            }

            $fasilitasLama = $pemesanan->fasilitas()->get()->keyBy('fasilitas_id');
            $idFasilitasLama = $fasilitasLama->keys()->reject(fn ($id) => $id === null)->all();
            $fasilitasTerpilih = $this->validasiFasilitas($data['fasilitas'], $idFasilitasLama);

            $hargaSnack = $pemesanan->harga_snack ?? PengaturanSistem::hargaSnack();
            $jumlahSnack = (int) ($data['jumlah_snack'] ?? $data['jumlah_anak']);
            $subtotalSnack = $jumlahSnack * $hargaSnack;

            $statusLama = $pemesanan->status;
            $tanggalLama = $pemesanan->tanggal_kunjungan?->toDateString();

            $pemesanan->fill([
                'nama_kelompok' => $data['nama_kelompok'],
                'jenis_kelompok' => $data['jenis_kelompok'],
                'tanggal_kunjungan' => $data['tanggal_kunjungan'],
                'jumlah_anak' => $data['jumlah_anak'],
                'jumlah_dewasa' => $data['jumlah_dewasa'],
                'jumlah_peserta' => $jumlahPeserta,
                'jumlah_snack' => $jumlahSnack,
                'harga_snack' => $hargaSnack,
                'subtotal_snack' => $subtotalSnack,
                'catatan' => $data['catatan'] ?? null,
            ]);

            $pemesanan->fasilitas()->delete();

            $totalHarga = $subtotalSnack;

            foreach ($fasilitasTerpilih as $item) {
                $hargaSatuan = $item['tarif']?->harga ?? 0;
                $barisLama = $fasilitasLama->get($item['fasilitas']->getKey());

                if (
                    $barisLama !== null
                    && (int) $barisLama->tarif_fasilitas_id === (int) $item['tarif']?->getKey()
                ) {
                    $hargaSatuan = (int) $barisLama->harga_satuan;
                }

                $subtotal = $hargaSatuan * $jumlahPeserta;
                $totalHarga += $subtotal;

                $pemesanan->fasilitas()->create([
                    'fasilitas_id' => $item['fasilitas']->getKey(),
                    'nama_fasilitas' => $item['fasilitas']->nama,
                    'tarif_fasilitas_id' => $item['tarif']?->getKey(),
                    'nama_tarif' => $item['tarif']?->nama,
                    'harga_satuan' => $hargaSatuan,
                    'subtotal' => $subtotal,
                ]);
            }

            $pemesanan->total_harga = $totalHarga;
            $pemesanan->save();

            $catatanRiwayat = 'Data pemesanan diperbarui oleh admin.';

            if (! empty($data['catatan_perubahan'])) {
                $catatanRiwayat .= ' Catatan: '.$data['catatan_perubahan'];
            }

            $this->catatRiwayat(
                $pemesanan,
                $admin,
                $statusLama,
                $statusLama,
                $catatanRiwayat,
                $tanggalLama,
                $pemesanan->tanggal_kunjungan?->toDateString(),
            );

            return $pemesanan->load(['fasilitas', 'riwayat.pengguna', 'alternatifJadwal', 'pembayaran']);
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

            $pemesanan->alternatifJadwal()
                ->where('status', StatusAlternatif::Ditawarkan->value)
                ->update([
                    'status' => StatusAlternatif::Ditolak->value,
                    'dijawab_pada' => now(),
                ]);

            $this->catatRiwayat(
                $pemesanan,
                $pengguna,
                $statusLama,
                StatusPemesanan::Dibatalkan,
                $alasan ?: 'Dibatalkan oleh pengunjung.',
            );

            return $pemesanan->load(['fasilitas', 'riwayat.pengguna', 'alternatifJadwal', 'pembayaran']);
        });
    }

    public function setujui(Pemesanan $pemesanan, User $admin, ?string $catatan = null): Pemesanan
    {
        return DB::transaction(function () use ($pemesanan, $admin, $catatan) {
            $pemesanan = $this->kunciPemesanan($pemesanan);

            if (! $pemesanan->status?->bisaDisetujui()) {
                throw ValidationException::withMessages([
                    'status' => 'Status pemesanan tidak dapat diubah.',
                ]);
            }

            $catatanRiwayat = $catatan ?: 'Pemesanan disetujui oleh admin.';
            $statusPembayaranLama = $pemesanan->status_pembayaran;
            $statusPembayaranBaru = $statusPembayaranLama;

            if (
                (int) $pemesanan->total_harga === 0
                && $pemesanan->status_pembayaran === StatusPembayaran::BelumDibayar
            ) {
                $pemesanan->status_pembayaran = StatusPembayaran::Lunas;
                $statusPembayaranBaru = StatusPembayaran::Lunas;
                $catatanRiwayat .= ' Tidak ada biaya; status pembayaran ditandai lunas otomatis.';
            }

            $statusLama = $pemesanan->status;
            $pemesanan->status = StatusPemesanan::Disetujui;
            $pemesanan->dikonfirmasi_oleh = $admin->getKey();
            $pemesanan->save();

            $this->catatRiwayat(
                $pemesanan,
                $admin,
                $statusLama,
                StatusPemesanan::Disetujui,
                $catatanRiwayat,
                null,
                null,
                $statusPembayaranLama,
                $statusPembayaranBaru,
            );

            return $pemesanan->load(['fasilitas', 'riwayat.pengguna', 'alternatifJadwal', 'pembayaran']);
        });
    }

    public function catatPembayaran(Pemesanan $pemesanan, User $admin, ?string $catatan = null): Pemesanan
    {
        return DB::transaction(function () use ($pemesanan, $admin, $catatan) {
            $pemesanan = $this->kunciPemesanan($pemesanan);

            if ($pemesanan->status !== StatusPemesanan::Disetujui) {
                throw ValidationException::withMessages([
                    'status' => 'Pembayaran hanya dapat dicatat setelah pemesanan disetujui.',
                ]);
            }

            if ($pemesanan->status_pembayaran === StatusPembayaran::Lunas) {
                throw ValidationException::withMessages([
                    'status_pembayaran' => 'Pemesanan ini sudah lunas.',
                ]);
            }

            if ((int) $pemesanan->total_harga <= 0) {
                throw ValidationException::withMessages([
                    'total_harga' => 'Pemesanan tanpa biaya tidak memerlukan pembayaran.',
                ]);
            }

            if (now()->toDateString() > $pemesanan->tanggal_kunjungan?->toDateString()) {
                throw ValidationException::withMessages([
                    'tanggal_kunjungan' => 'Pembayaran tidak dapat dicatat setelah tanggal kunjungan.',
                ]);
            }

            $pemesanan->pembayaran()->create([
                'jumlah' => $pemesanan->total_harga,
                'metode' => 'tunai',
                'dicatat_oleh' => $admin->getKey(),
                'dibayar_pada' => now(),
                'catatan' => $catatan,
            ]);

            $pemesanan->status_pembayaran = StatusPembayaran::Lunas;
            $pemesanan->save();

            $this->catatRiwayat(
                $pemesanan,
                $admin,
                StatusPemesanan::Disetujui,
                StatusPemesanan::Disetujui,
                'Pembayaran tunai dicatat admin sebesar Rp '
                    .number_format($pemesanan->total_harga, 0, ',', '.')
                    .'.',
                null,
                null,
                StatusPembayaran::BelumDibayar,
                StatusPembayaran::Lunas,
            );

            return $pemesanan->load(['fasilitas', 'riwayat.pengguna', 'alternatifJadwal', 'pembayaran']);
        });
    }

    public function selesaikan(Pemesanan $pemesanan, User $admin, ?string $catatan = null): Pemesanan
    {
        return DB::transaction(function () use ($pemesanan, $admin, $catatan) {
            $pemesanan = $this->kunciPemesanan($pemesanan);

            if ($pemesanan->status !== StatusPemesanan::Disetujui) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pemesanan yang disetujui yang dapat diselesaikan.',
                ]);
            }

            if (now()->toDateString() < $pemesanan->tanggal_kunjungan?->toDateString()) {
                throw ValidationException::withMessages([
                    'tanggal_kunjungan' => 'Pemesanan baru dapat diselesaikan pada atau setelah tanggal kunjungan.',
                ]);
            }

            $pemesanan->status = StatusPemesanan::Selesai;
            $pemesanan->save();

            $this->catatRiwayat(
                $pemesanan,
                $admin,
                StatusPemesanan::Disetujui,
                StatusPemesanan::Selesai,
                $catatan ?: 'Kunjungan ditandai selesai oleh admin.',
            );

            return $pemesanan->load(['fasilitas', 'riwayat.pengguna', 'alternatifJadwal', 'pembayaran']);
        });
    }

    /**
     * Tandai pemesanan disetujui yang sudah lunas dan tanggal kunjungannya
     * telah lewat sebagai selesai. Mengembalikan jumlah pemesanan yang berubah.
     */
    public function selesaikanOtomatis(): int
    {
        $daftarId = Pemesanan::query()
            ->where('status', StatusPemesanan::Disetujui->value)
            ->where('status_pembayaran', StatusPembayaran::Lunas->value)
            ->whereDate('tanggal_kunjungan', '<', now()->toDateString())
            ->pluck('id_pemesanan');

        $jumlah = 0;

        foreach ($daftarId as $id) {
            $berubah = DB::transaction(function () use ($id): bool {
                $pemesanan = Pemesanan::query()->lockForUpdate()->find($id);

                if (
                    $pemesanan === null
                    || $pemesanan->status !== StatusPemesanan::Disetujui
                    || $pemesanan->status_pembayaran !== StatusPembayaran::Lunas
                    || $pemesanan->tanggal_kunjungan === null
                    || $pemesanan->tanggal_kunjungan->toDateString() >= now()->toDateString()
                ) {
                    return false;
                }

                $pemesanan->status = StatusPemesanan::Selesai;
                $pemesanan->save();

                $this->catatRiwayat(
                    $pemesanan,
                    null,
                    StatusPemesanan::Disetujui,
                    StatusPemesanan::Selesai,
                    'Tanggal kunjungan telah lewat dan pembayaran lunas; status ditandai selesai otomatis.',
                );

                return true;
            });

            if ($berubah) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    public function tolak(Pemesanan $pemesanan, User $admin, string $alasan): Pemesanan
    {
        return $this->ubahStatus($pemesanan, $admin, StatusPemesanan::Ditolak, $alasan);
    }

    /**
     * @param  array<int, string>  $tanggal
     */
    public function tawarkanAlternatif(
        Pemesanan $pemesanan,
        User $admin,
        array $tanggal,
        ?string $catatan = null,
    ): Pemesanan {
        return DB::transaction(function () use ($pemesanan, $admin, $tanggal, $catatan) {
            $pemesanan = $this->kunciPemesanan($pemesanan);

            if (! $pemesanan->status?->bisaDitawariAlternatif()) {
                throw ValidationException::withMessages([
                    'status' => 'Alternatif jadwal hanya dapat ditawarkan pada pemesanan yang menunggu persetujuan.',
                ]);
            }

            $daftarTanggal = collect($tanggal)
                ->map(fn (string $item): string => Carbon::parse($item)->toDateString())
                ->unique()
                ->values();

            foreach ($daftarTanggal as $item) {
                $alternatif = $pemesanan->alternatifJadwal()
                    ->whereDate('tanggal', $item)
                    ->first();

                if ($alternatif) {
                    $alternatif->update([
                        'status' => StatusAlternatif::Ditawarkan,
                        'catatan' => $catatan,
                        'dijawab_pada' => null,
                    ]);

                    continue;
                }

                $pemesanan->alternatifJadwal()->create([
                    'tanggal' => $item,
                    'status' => StatusAlternatif::Ditawarkan,
                    'catatan' => $catatan,
                ]);
            }

            $teks = 'Admin menawarkan tanggal alternatif: '
                .$daftarTanggal
                    ->map(fn (string $item): string => Carbon::parse($item)->translatedFormat('d M Y'))
                    ->join(', ')
                .'.';

            if ($catatan) {
                $teks .= ' '.$catatan;
            }

            $statusLama = $pemesanan->status;
            $pemesanan->status = StatusPemesanan::MenungguKonfirmasiAlternatif;
            $pemesanan->save();

            $this->catatRiwayat(
                $pemesanan,
                $admin,
                $statusLama,
                StatusPemesanan::MenungguKonfirmasiAlternatif,
                $teks,
                $pemesanan->tanggal_kunjungan?->toDateString(),
                null,
            );

            return $pemesanan->load(['fasilitas', 'riwayat.pengguna', 'alternatifJadwal', 'pembayaran']);
        });
    }

    public function terimaAlternatif(
        Pemesanan $pemesanan,
        AlternatifJadwal $alternatif,
        User $pengguna,
    ): Pemesanan {
        return DB::transaction(function () use ($pemesanan, $alternatif, $pengguna) {
            $pemesanan = $this->kunciPemesanan($pemesanan);

            if (! $pemesanan->status?->bisaKonfirmasiAlternatif()) {
                throw ValidationException::withMessages([
                    'status' => 'Pemesanan tidak sedang menunggu konfirmasi alternatif.',
                ]);
            }

            if (
                $alternatif->pemesanan_id !== $pemesanan->getKey()
                || $alternatif->status !== StatusAlternatif::Ditawarkan
            ) {
                throw ValidationException::withMessages([
                    'alternatif' => 'Alternatif jadwal tidak valid atau sudah dijawab.',
                ]);
            }

            $tanggalLama = $pemesanan->tanggal_kunjungan?->toDateString();

            $pemesanan->alternatifJadwal()
                ->whereKey($alternatif->getKey())
                ->update([
                    'status' => StatusAlternatif::Diterima->value,
                    'dijawab_pada' => now(),
                ]);

            $pemesanan->alternatifJadwal()
                ->whereKeyNot($alternatif->getKey())
                ->where('status', StatusAlternatif::Ditawarkan->value)
                ->update([
                    'status' => StatusAlternatif::Ditolak->value,
                    'dijawab_pada' => now(),
                ]);

            $pemesanan->tanggal_kunjungan = $alternatif->tanggal;
            $pemesanan->status = StatusPemesanan::MenungguPersetujuan;
            $pemesanan->save();

            $this->catatRiwayat(
                $pemesanan,
                $pengguna,
                StatusPemesanan::MenungguKonfirmasiAlternatif,
                StatusPemesanan::MenungguPersetujuan,
                'Pengunjung menerima alternatif jadwal.',
                $tanggalLama,
                $alternatif->tanggal->toDateString(),
            );

            return $pemesanan->load(['fasilitas', 'riwayat.pengguna', 'alternatifJadwal', 'pembayaran']);
        });
    }

    public function tolakSemuaAlternatif(
        Pemesanan $pemesanan,
        User $pengguna,
        ?string $alasan = null,
    ): Pemesanan {
        return DB::transaction(function () use ($pemesanan, $pengguna, $alasan) {
            $pemesanan = $this->kunciPemesanan($pemesanan);

            if (! $pemesanan->status?->bisaKonfirmasiAlternatif()) {
                throw ValidationException::withMessages([
                    'status' => 'Pemesanan tidak sedang menunggu konfirmasi alternatif.',
                ]);
            }

            $pemesanan->alternatifJadwal()
                ->where('status', StatusAlternatif::Ditawarkan->value)
                ->update([
                    'status' => StatusAlternatif::Ditolak->value,
                    'dijawab_pada' => now(),
                ]);

            $pemesanan->status = StatusPemesanan::MenungguPersetujuan;
            $pemesanan->save();

            $catatan = 'Pengunjung menolak semua alternatif jadwal.';

            if ($alasan) {
                $catatan .= ' Alasan: '.$alasan;
            }

            $this->catatRiwayat(
                $pemesanan,
                $pengguna,
                StatusPemesanan::MenungguKonfirmasiAlternatif,
                StatusPemesanan::MenungguPersetujuan,
                $catatan,
                $pemesanan->tanggal_kunjungan?->toDateString(),
                null,
            );

            return $pemesanan->load(['fasilitas', 'riwayat.pengguna', 'alternatifJadwal', 'pembayaran']);
        });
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

            return $pemesanan->load(['fasilitas', 'riwayat.pengguna', 'pembayaran']);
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
     * @param  array<int, int|string>  $idFasilitasDiizinkan
     * @return array<int, array{fasilitas: Fasilitas, tarif: ?TarifFasilitas}>
     */
    private function validasiFasilitas(array $daftar, array $idFasilitasDiizinkan = []): array
    {
        $hasil = [];
        $idTerpakai = [];

        foreach ($daftar as $index => $item) {
            $fasilitas = Fasilitas::query()
                ->where(function ($query) use ($idFasilitasDiizinkan) {
                    $query->where('aktif', true);

                    if ($idFasilitasDiizinkan !== []) {
                        $query->orWhereIn('id_fasilitas', $idFasilitasDiizinkan);
                    }
                })
                ->find($item['fasilitas_id']);

            if (! $fasilitas) {
                throw ValidationException::withMessages([
                    "fasilitas.$index.fasilitas_id" => 'Fasilitas tidak ditemukan atau tidak aktif.',
                ]);
            }

            if (in_array($fasilitas->getKey(), $idTerpakai, true)) {
                throw ValidationException::withMessages([
                    "fasilitas.$index.fasilitas_id" => 'Fasilitas tidak boleh dipilih lebih dari sekali.',
                ]);
            }

            $idTerpakai[] = $fasilitas->getKey();

            $tarif = null;

            if (! empty($item['tarif_fasilitas_id'])) {
                $tarif = TarifFasilitas::query()
                    ->where('fasilitas_id', $fasilitas->getKey())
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
        ?StatusPembayaran $statusPembayaranLama = null,
        ?StatusPembayaran $statusPembayaranBaru = null,
    ): RiwayatPemesanan {
        return $pemesanan->riwayat()->create([
            'pengguna_id' => $oleh?->getKey(),
            'status_lama' => $statusLama,
            'status_baru' => $statusBaru,
            'status_pembayaran_lama' => $statusPembayaranLama,
            'status_pembayaran_baru' => $statusPembayaranBaru,
            'tanggal_lama' => $tanggalLama,
            'tanggal_baru' => $tanggalBaru,
            'catatan' => $catatan,
        ]);
    }
}
