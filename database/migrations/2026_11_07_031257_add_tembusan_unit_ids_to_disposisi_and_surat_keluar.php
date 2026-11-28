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
            $table->text('tembusan_unit_ids')->nullable()->after('tembusan');
        });

        Schema::table('disposisi', function (Blueprint $table) {
            $table->text('tembusan_unit_ids')->nullable()->after('catatan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surat_keluar', function (Blueprint $table) {
            $table->dropColumn('tembusan_unit_ids');
        });

        Schema::table('disposisi', function (Blueprint $table) {
            $table->dropColumn('tembusan_unit_ids');
        });
    }
};
