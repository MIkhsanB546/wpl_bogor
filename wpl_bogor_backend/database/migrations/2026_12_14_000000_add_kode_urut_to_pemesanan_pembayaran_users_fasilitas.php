<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BATAS_PEMESANAN = 99;

    private const BATAS_PEMBAYARAN = 99;

    private const BATAS_PENGGUNA = 999;

    private const BATAS_FASILITAS = 99;

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->pastikanKapasitasCukup();

        Schema::create('kode_sequence', function (Blueprint $table): void {
            $table->string('prefix', 20)->primary();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::table('pembayaran', function (Blueprint $table): void {
            $table->char('kode_pembayaran', 11)->nullable()->after('id_pembayaran');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->char('kode_pengguna', 12)->nullable()->after('id_user');
        });

        Schema::table('fasilitas', function (Blueprint $table): void {
            $table->char('kode_fasilitas', 5)->nullable()->after('id_fasilitas');
        });

        $this->regenerasiPemesanan();
        $this->regenerasiPembayaran();
        $this->regenerasiPengguna();
        $this->regenerasiFasilitas();

        $this->finalisasiKodePemesanan();
        $this->finalisasiKodeLainnya();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pemesanan', function (Blueprint $table): void {
            $table->dropUnique(['kode_pemesanan']);
        });

        Schema::table('pemesanan', function (Blueprint $table): void {
            $table->string('kode_pemesanan', 30)->nullable()->change();
        });

        Schema::table('pemesanan', function (Blueprint $table): void {
            $table->unique('kode_pemesanan');
        });

        Schema::table('pembayaran', function (Blueprint $table): void {
            $table->dropUnique(['kode_pembayaran']);
            $table->dropColumn('kode_pembayaran');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['kode_pengguna']);
            $table->dropColumn('kode_pengguna');
        });

        Schema::table('fasilitas', function (Blueprint $table): void {
            $table->dropUnique(['kode_fasilitas']);
            $table->dropColumn('kode_fasilitas');
        });

        Schema::dropIfExists('kode_sequence');
    }

    private function pastikanKapasitasCukup(): void
    {
        $this->validasiPerTanggal(
            DB::table('pemesanan')->get(['created_at']),
            'created_at',
            self::BATAS_PEMESANAN,
            'pemesanan',
        );

        $this->validasiPerTanggal(
            DB::table('pembayaran')->get(['dibayar_pada']),
            'dibayar_pada',
            self::BATAS_PEMBAYARAN,
            'pembayaran',
        );

        $this->validasiPerTanggal(
            DB::table('users')->get(['created_at']),
            'created_at',
            self::BATAS_PENGGUNA,
            'pengguna',
        );

        $jumlahFasilitas = DB::table('fasilitas')->count();

        if ($jumlahFasilitas > self::BATAS_FASILITAS) {
            throw new RuntimeException(
                "Jumlah fasilitas {$jumlahFasilitas} melebihi batas ".self::BATAS_FASILITAS.'.',
            );
        }
    }

    /**
     * @param  iterable<int, object>  $baris
     */
    private function validasiPerTanggal(iterable $baris, string $kolom, int $batas, string $label): void
    {
        $perTanggal = [];

        foreach ($baris as $item) {
            $tanggal = Carbon::parse($item->{$kolom})->format('ymd');
            $perTanggal[$tanggal] = ($perTanggal[$tanggal] ?? 0) + 1;
        }

        foreach ($perTanggal as $tanggal => $jumlah) {
            if ($jumlah > $batas) {
                throw new RuntimeException(
                    "Data {$label} tanggal {$tanggal} berjumlah {$jumlah}; maksimal {$batas}.",
                );
            }
        }
    }

    private function regenerasiPemesanan(): void
    {
        $perTanggal = [];

        foreach (DB::table('pemesanan')->orderBy('id_pemesanan')->get(['id_pemesanan', 'created_at']) as $item) {
            $perTanggal[Carbon::parse($item->created_at)->format('ymd')][] = $item->id_pemesanan;
        }

        foreach ($perTanggal as $tanggal => $ids) {
            foreach ($ids as $posisi => $id) {
                DB::table('pemesanan')->where('id_pemesanan', $id)->update([
                    'kode_pemesanan' => 'WPL'.$tanggal.$this->nomorUrut($posisi + 1, 2),
                ]);
            }

            $this->simpanUrutan('WPL'.$tanggal, count($ids));
        }
    }

    private function regenerasiPembayaran(): void
    {
        $perTanggal = [];

        foreach (DB::table('pembayaran')->orderBy('dibayar_pada')->orderBy('id_pembayaran')->get(['id_pembayaran', 'dibayar_pada', 'created_at']) as $item) {
            $tanggal = Carbon::parse($item->dibayar_pada ?? $item->created_at)->format('ymd');
            $perTanggal[$tanggal][] = $item->id_pembayaran;
        }

        foreach ($perTanggal as $tanggal => $ids) {
            foreach ($ids as $posisi => $id) {
                $item = DB::table('pembayaran')->where('id_pembayaran', $id)->first(['dibayar_pada', 'created_at']);

                DB::table('pembayaran')->where('id_pembayaran', $id)->update([
                    'kode_pembayaran' => 'BYR'.$tanggal.$this->nomorUrut($posisi + 1, 2),
                    'dibayar_pada' => $item->dibayar_pada ?? $item->created_at,
                ]);
            }

            $this->simpanUrutan('BYR'.$tanggal, count($ids));
        }
    }

    private function regenerasiPengguna(): void
    {
        $perTanggal = [];

        foreach (DB::table('users')->orderBy('created_at')->orderBy('id_user')->get(['id_user', 'created_at']) as $item) {
            $perTanggal[Carbon::parse($item->created_at)->format('ymd')][] = $item->id_user;
        }

        foreach ($perTanggal as $tanggal => $ids) {
            foreach ($ids as $posisi => $id) {
                DB::table('users')->where('id_user', $id)->update([
                    'kode_pengguna' => 'USR'.$tanggal.$this->nomorUrut($posisi + 1, 3),
                ]);
            }

            $this->simpanUrutan('USR'.$tanggal, count($ids));
        }
    }

    private function regenerasiFasilitas(): void
    {
        $baris = DB::table('fasilitas')->orderBy('urutan')->orderBy('id_fasilitas')->get(['id_fasilitas']);

        foreach ($baris as $posisi => $item) {
            DB::table('fasilitas')->where('id_fasilitas', $item->id_fasilitas)->update([
                'kode_fasilitas' => 'FAS'.$this->nomorUrut($posisi + 1, 2),
            ]);
        }

        $this->simpanUrutan('FAS', $baris->count());
    }

    private function finalisasiKodePemesanan(): void
    {
        Schema::table('pemesanan', function (Blueprint $table): void {
            $table->dropUnique(['kode_pemesanan']);
        });

        Schema::table('pemesanan', function (Blueprint $table): void {
            $table->char('kode_pemesanan', 11)->nullable(false)->change();
        });

        Schema::table('pemesanan', function (Blueprint $table): void {
            $table->unique('kode_pemesanan');
        });
    }

    private function finalisasiKodeLainnya(): void
    {
        Schema::table('pembayaran', function (Blueprint $table): void {
            $table->char('kode_pembayaran', 11)->nullable(false)->change();
        });

        Schema::table('pembayaran', function (Blueprint $table): void {
            $table->unique('kode_pembayaran');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->char('kode_pengguna', 12)->nullable(false)->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->unique('kode_pengguna');
        });

        Schema::table('fasilitas', function (Blueprint $table): void {
            $table->char('kode_fasilitas', 5)->nullable(false)->change();
        });

        Schema::table('fasilitas', function (Blueprint $table): void {
            $table->unique('kode_fasilitas');
        });
    }

    private function simpanUrutan(string $prefix, int $urutan): void
    {
        DB::table('kode_sequence')->updateOrInsert(
            ['prefix' => $prefix],
            [
                'urutan' => $urutan,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );
    }

    private function nomorUrut(int $urutan, int $digit): string
    {
        return str_pad((string) $urutan, $digit, '0', STR_PAD_LEFT);
    }
};
