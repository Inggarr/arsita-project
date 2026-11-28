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
        Schema::table('surat_keluar', function (Blueprint $table) {
            $table->text('multi_tujuan_unit_ids')->nullable()->after('tujuan_unit_id');
            $table->unsignedInteger('parent_surat_keluar_id')->nullable()->after('multi_tujuan_unit_ids');
            $table->index('parent_surat_keluar_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surat_keluar', function (Blueprint $table) {
            $table->dropIndex(['parent_surat_keluar_id']);
            $table->dropColumn(['multi_tujuan_unit_ids', 'parent_surat_keluar_id']);
        });
    }
};
