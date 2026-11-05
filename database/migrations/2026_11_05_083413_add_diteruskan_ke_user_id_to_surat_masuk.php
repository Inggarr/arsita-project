<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table) {
            // Nullable: jika null, berarti diteruskan ke semua pimpinan unit (misal prodi yg hanya ada 1 pimpinan)
            // Jika ada nilai, berarti diteruskan khusus ke pimpinan tersebut (misal Dekan / Wadek tertentu di fakultas)
            $table->unsignedInteger('diteruskan_ke_user_id')->nullable()->after('diteruskan_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('surat_masuk', function (Blueprint $table) {
            $table->dropColumn('diteruskan_ke_user_id');
        });
    }
};
