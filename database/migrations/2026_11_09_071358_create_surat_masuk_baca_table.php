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
        Schema::create('surat_masuk_baca', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('surat_masuk_id');
            $table->unsignedInteger('user_id');
            $table->timestamp('dibaca_pada')->useCurrent();

            $table->unique(['surat_masuk_id', 'user_id']);
            $table->index('user_id');
            $table->index('surat_masuk_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat_masuk_baca');
    }
};
