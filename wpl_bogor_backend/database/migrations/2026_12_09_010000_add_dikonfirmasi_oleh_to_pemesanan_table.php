<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pemesanan', function (Blueprint $table) {
            $table->foreignId('dikonfirmasi_oleh')
                ->nullable()
                ->after('status_pembayaran')
                ->constrained('users', 'id_user')
                ->nullOnDelete();
        });

        DB::table('pemesanan')
            ->whereNull('dikonfirmasi_oleh')
            ->whereIn('status', ['disetujui', 'selesai'])
            ->update([
                'dikonfirmasi_oleh' => DB::raw(
                    '(select riwayat_pemesanan.pengguna_id
                        from riwayat_pemesanan
                        where riwayat_pemesanan.pemesanan_id = pemesanan.id_pemesanan
                          and riwayat_pemesanan.status_baru = \'disetujui\'
                          and riwayat_pemesanan.pengguna_id is not null
                        order by riwayat_pemesanan.created_at desc, riwayat_pemesanan.id_riwayat_pemesanan desc
                        limit 1)'
                ),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pemesanan', function (Blueprint $table) {
            $table->dropForeign(['dikonfirmasi_oleh']);
            $table->dropColumn('dikonfirmasi_oleh');
        });
    }
};
