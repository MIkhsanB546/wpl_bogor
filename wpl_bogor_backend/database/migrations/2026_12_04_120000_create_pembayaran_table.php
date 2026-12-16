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
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id('id_pembayaran');
            $table->foreignId('pemesanan_id')->unique()->constrained('pemesanan', 'id_pemesanan')->cascadeOnDelete();
            $table->unsignedInteger('jumlah');
            $table->string('metode', 30)->default('tunai');
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->timestamp('dibayar_pada');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
