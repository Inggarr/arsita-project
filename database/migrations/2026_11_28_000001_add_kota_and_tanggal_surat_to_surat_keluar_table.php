<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_keluar', function (Blueprint $table) {
            if (! Schema::hasColumn('surat_keluar', 'kota_surat')) {
                $table->string('kota_surat', 100)->nullable()->after('tanggal_draft');
            }
            if (! Schema::hasColumn('surat_keluar', 'tanggal_surat')) {
                $table->date('tanggal_surat')->nullable()->after('kota_surat');
            }
        });
    }

    public function down(): void
    {
        Schema::table('surat_keluar', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('surat_keluar', 'kota_surat')) {
                $cols[] = 'kota_surat';
            }
            if (Schema::hasColumn('surat_keluar', 'tanggal_surat')) {
                $cols[] = 'tanggal_surat';
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
