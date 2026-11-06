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
        Schema::table('pengaturan_surat', function (Blueprint $table) {
            $table->integer('id_unit')->nullable()->after('id');
            $table->dropUnique('pengaturan_surat_key_unique');
            $table->unique(['id_unit', 'key'], 'pengaturan_surat_id_unit_key_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengaturan_surat', function (Blueprint $table) {
            $table->dropUnique('pengaturan_surat_id_unit_key_unique');
            $table->dropColumn('id_unit');
            $table->unique('key', 'pengaturan_surat_key_unique');
        });
    }
};
