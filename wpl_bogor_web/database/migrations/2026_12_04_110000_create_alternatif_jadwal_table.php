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
        Schema::create('alternatif_jadwal', function (Blueprint $table) {
            $table->id('id_alternatif_jadwal');
            $table->foreignId('pemesanan_id')->constrained('pemesanan', 'id_pemesanan')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('status', 20)->default('ditawarkan');
            $table->text('catatan')->nullable();
            $table->timestamp('dijawab_pada')->nullable();
            $table->timestamps();

            $table->unique(['pemesanan_id', 'tanggal']);
            $table->index(['pemesanan_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alternatif_jadwal');
    }
};
