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
        Schema::dropIfExists('arsip_disposisi');

        Schema::create('arsip_disposisi', function (Blueprint $table) {
            $table->id('id_arsip_disposisi');
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_unit')->nullable();
            $table->unsignedBigInteger('id_disposisi')->nullable(); // Untuk Disposisi Keluar
            $table->unsignedBigInteger('id_disposisi_tujuan')->nullable(); // Untuk Disposisi Masuk
            $table->string('asal_arsip', 30); // 'disposisi_masuk' atau 'disposisi_keluar'
            $table->timestamp('tanggal_arsip')->useCurrent();
            $table->timestamps();

            $table->index('id_user');
            $table->index('id_unit');
            $table->index('id_disposisi');
            $table->index('id_disposisi_tujuan');
            $table->index(['id_user', 'asal_arsip']);
            $table->index(['id_unit', 'asal_arsip']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arsip_disposisi');
    }
};
