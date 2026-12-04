<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('riwayat_pemesanan', function (Blueprint $table) {
            $table->string('status_pembayaran_lama', 20)->nullable()->after('status_baru');
            $table->string('status_pembayaran_baru', 20)->nullable()->after('status_pembayaran_lama');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('riwayat_pemesanan', function (Blueprint $table) {
            $table->dropColumn(['status_pembayaran_lama', 'status_pembayaran_baru']);
        });
    }
};
