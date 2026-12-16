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
        Schema::create('tarif_fasilitas', function (Blueprint $table) {
            $table->id('id_tarif_fasilitas');
            $table->foreignId('fasilitas_id')->constrained('fasilitas', 'id_fasilitas')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->unsignedInteger('harga')->default(0);
            $table->string('satuan', 20)->default('orang');
            $table->boolean('aktif')->default(true);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['fasilitas_id', 'aktif', 'urutan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tarif_fasilitas');
    }
};
