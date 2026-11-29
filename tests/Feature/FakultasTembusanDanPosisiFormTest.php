<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KodeJabatanAndUnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FakultasTembusanDanPosisiFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(KodeJabatanAndUnitsSeeder::class);
    }

    public function test_daftar_tembusan_fakultas_memuat_rektorat_kabiro_dan_pimpinan_fakultas_serta_posisi_penandatangan_di_atas_pratinjau(): void
    {
        $tuFitk = User::where('username', 'staff_fakultas')->firstOrFail();
        $dekan = User::where('username', 'dekan')->firstOrFail();
        $wadek1 = User::where('username', 'wadek1_fitk')->firstOrFail();
        $kabiro = User::where('username', 'kepala_biro')->firstOrFail();
        $rektor = User::where('username', 'rektor')->firstOrFail();

        $res = $this->actingAs($tuFitk)->get(route('surat-keluar.create'));
        $res->assertOk();

        $content = $res->getContent();
        // Memuat Dekan, Wadek, Kabiro, Rektor
        $this->assertStringContainsString('value="'.$dekan->id_user.'"', $content);
        $this->assertStringContainsString('value="'.$wadek1->id_user.'"', $content);
        $this->assertStringContainsString('value="'.$kabiro->id_user.'"', $content);
        $this->assertStringContainsString('value="'.$rektor->id_user.'"', $content);

        // Posisi blok Penandatangan muncul SEBELUM Live Preview
        $posPenandatangan = strpos($content, 'Penandatangan *');
        $posPreview = strpos($content, 'Live Preview Lembar Fisik Kertas A4');
        $this->assertNotFalse($posPenandatangan);
        $this->assertNotFalse($posPreview);
        $this->assertLessThan($posPreview, $posPenandatangan);
    }

    public function test_validasi_server_tembusan_fakultas_menolak_wadek_lain_saat_wadek_penandatangan(): void
    {
        $tuFitk = User::where('username', 'staff_fakultas')->firstOrFail();
        $dekan = User::where('username', 'dekan')->firstOrFail();
        $wadek1 = User::where('username', 'wadek1_fitk')->firstOrFail();
        $wadek2 = User::where('username', 'wadek2_fitk')->firstOrFail();
        $kabiro = User::where('username', 'kepala_biro')->firstOrFail();
        $jenis = JenisSurat::firstOrFail();

        // Wadek 1 penandatangan -> Wadek 2 sebagai tembusan harus ditolak
        $resInvalid = $this->actingAs($tuFitk)->post(route('surat-keluar.store'), [
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Mahasiswa',
            'perihal' => 'Uji Tembusan Wadek',
            'isi_surat' => 'Isi.',
            'tanggal_draft' => now()->toDateString(),
            'penandatangan_user_id' => $wadek1->id_user,
            'tembusan_jabatan_ids' => [$wadek2->id_user],
            'submit_action' => 'draft',
        ]);
        $resInvalid->assertSessionHasErrors('tembusan_jabatan_ids');

        // Wadek 1 penandatangan -> Dekan & Kabiro sebagai tembusan harus diterima saat Ajukan
        $resValid = $this->actingAs($tuFitk)->post(route('surat-keluar.store'), [
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Mahasiswa',
            'perihal' => 'Uji Tembusan Valid Ajukan',
            'isi_surat' => 'Isi.',
            'tanggal_draft' => now()->toDateString(),
            'penandatangan_user_id' => $wadek1->id_user,
            'tembusan_jabatan_ids' => [$dekan->id_user, $kabiro->id_user],
            'submit_action' => 'ajukan',
        ]);
        $resValid->assertSessionHasNoErrors();
        $resValid->assertSessionMissing('error');
    }
}

