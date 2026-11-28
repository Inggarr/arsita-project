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
        Schema::create('pengaturan_rantai_paraf', function (Blueprint $table) {
            $table->id();
            $table->integer('id_unit')->default(1);
            $table->string('penandatangan_tipe', 50)->default('rektor'); // 'rektor', 'wakil_rektor', dsb.
            $table->integer('urutan')->default(1);
            $table->string('nama_tahap', 100);
            $table->string('peran_tahap', 50); // 'kabag', 'wakil_rektor_bidang', 'penandatangan'
            $table->integer('target_user_id')->nullable();
            $table->timestamps();

            $table->index(['id_unit', 'penandatangan_tipe']);
        });

        Schema::create('pemetaan_bidang_wr', function (Blueprint $table) {
            $table->id();
            $table->integer('id_unit')->default(1);
            $table->integer('id_jenis_surat')->nullable();
            $table->integer('id_kategori')->nullable();
            $table->integer('user_id_wr');
            $table->timestamps();

            $table->index(['id_unit', 'id_jenis_surat', 'id_kategori']);
        });

        Schema::table('surat_keluar', function (Blueprint $table) {
            $table->integer('penandatangan_user_id')->nullable()->after('dibuat_oleh');
            $table->integer('wakil_rektor_user_id')->nullable()->after('penandatangan_user_id');
            $table->text('paraf_koordinasi_ids')->nullable()->after('wakil_rektor_user_id');
            $table->integer('revisi_ke')->default(0)->after('sudah_direvisi');
        });

        Schema::table('acc_surat_keluar', function (Blueprint $table) {
            $table->integer('user_id_tujuan')->nullable()->after('disetujui_oleh');
            $table->string('nama_tahap', 100)->nullable()->after('user_id_tujuan');
            $table->string('tipe_tahap', 50)->nullable()->after('nama_tahap'); // 'paraf', 'paraf_koordinasi', 'tanda_tangan'
            $table->tinyInteger('is_paralel')->default(0)->after('tipe_tahap');
            $table->integer('grup_tahap')->nullable()->after('is_paralel');
            $table->integer('revisi_ke')->default(0)->after('grup_tahap');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('acc_surat_keluar', function (Blueprint $table) {
            $table->dropColumn(['user_id_tujuan', 'nama_tahap', 'tipe_tahap', 'is_paralel', 'grup_tahap', 'revisi_ke']);
        });

        Schema::table('surat_keluar', function (Blueprint $table) {
            $table->dropColumn(['penandatangan_user_id', 'wakil_rektor_user_id', 'paraf_koordinasi_ids', 'revisi_ke']);
        });

        Schema::dropIfExists('pemetaan_bidang_wr');
        Schema::dropIfExists('pengaturan_rantai_paraf');
    }
};
