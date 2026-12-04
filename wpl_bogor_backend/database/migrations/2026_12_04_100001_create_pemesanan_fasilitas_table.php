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
        Schema::create('pemesanan_fasilitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemesanan_id')->constrained('pemesanan')->cascadeOnDelete();
            $table->foreignId('fasilitas_id')->nullable()->constrained('fasilitas')->nullOnDelete();
            $table->string('nama_fasilitas', 100);
            $table->foreignId('tarif_fasilitas_id')->nullable()->constrained('tarif_fasilitas')->nullOnDelete();
            $table->string('nama_tarif', 100)->nullable();
            $table->unsignedInteger('harga_satuan')->default(0);
            $table->unsignedInteger('subtotal')->default(0);
            $table->timestamps();

            $table->unique(['pemesanan_id', 'fasilitas_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemesanan_fasilitas');
    }
};
