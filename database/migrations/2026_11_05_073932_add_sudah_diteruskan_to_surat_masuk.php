<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table) {
            // Flag: apakah staff TU sudah meneruskan surat ini ke pimpinan unit
            $table->boolean('sudah_diteruskan_ke_pimpinan')->default(false)->after('asal_disposisi_id');
            // Siapa yang meneruskan & kapan
            $table->unsignedInteger('diteruskan_oleh')->nullable()->after('sudah_diteruskan_ke_pimpinan');
            $table->timestamp('diteruskan_pada')->nullable()->after('diteruskan_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table) {
            $table->dropColumn(['sudah_diteruskan_ke_pimpinan', 'diteruskan_oleh', 'diteruskan_pada']);
        });
    }
};
