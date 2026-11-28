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
        Schema::create('lampiran_surat_keluar', function (Blueprint $table) {
            $table->id('id_lampiran');
            $table->integer('id_surat_keluar');
            $table->string('nama_file', 255);
            $table->string('nama_asli', 255);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('ukuran_file')->default(0); // bytes
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_surat_keluar')
                ->references('id_surat_keluar')
                ->on('surat_keluar')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lampiran_surat_keluar');
    }
};
