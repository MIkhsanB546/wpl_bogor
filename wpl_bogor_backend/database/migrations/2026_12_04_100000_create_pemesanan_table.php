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
        Schema::create('pemesanan', function (Blueprint $table) {
            $table->id('id_pemesanan');
            $table->string('kode_pemesanan', 30)->nullable()->unique();
            $table->foreignId('pengguna_id')->constrained('users', 'id_user');
            $table->string('nama_kelompok', 150);
            $table->string('jenis_kelompok', 100);
            $table->date('tanggal_kunjungan');
            $table->unsignedSmallInteger('jumlah_anak')->default(0);
            $table->unsignedSmallInteger('jumlah_dewasa')->default(0);
            $table->unsignedSmallInteger('jumlah_peserta');
            $table->unsignedSmallInteger('jumlah_snack')->default(0);
            $table->text('catatan')->nullable();
            $table->string('status', 40)->default('menunggu_persetujuan');
            $table->string('status_pembayaran', 20)->default('belum_dibayar');
            $table->unsignedInteger('total_harga')->default(0);
            $table->timestamps();

            $table->index(['pengguna_id', 'status']);
            $table->index('tanggal_kunjungan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemesanan');
    }
};
