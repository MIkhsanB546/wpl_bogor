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
        Schema::create('riwayat_pemesanan', function (Blueprint $table) {
            $table->id('id_riwayat_pemesanan');
            $table->foreignId('pemesanan_id')->constrained('pemesanan', 'id_pemesanan')->cascadeOnDelete();
            $table->foreignId('pengguna_id')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->string('status_lama', 40)->nullable();
            $table->string('status_baru', 40);
            $table->date('tanggal_lama')->nullable();
            $table->date('tanggal_baru')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['pemesanan_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_pemesanan');
    }
};
