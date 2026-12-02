<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_masuk_penerima', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_surat_masuk');
            $table->unsignedBigInteger('id_user');
            $table->timestamps();

            $table->unique(['id_surat_masuk', 'id_user'], 'uq_sm_penerima_surat_user');
            $table->index('id_surat_masuk', 'idx_sm_penerima_surat');
            $table->index('id_user', 'idx_sm_penerima_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_masuk_penerima');
    }
};
