<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\SuratKeluar;
use App\Models\User;
use App\Services\ArsitaService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KodeJabatanAndUnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class RegresiDashboardTembusanDanTurnTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(KodeJabatanAndUnitsSeeder::class);

        $uploadDir = public_path('uploads/tanda_tangan');
        if (! File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }
        $dummyTtd = 'regresi_dummy_ttd.png';
        File::put($uploadDir.'/'.$dummyTtd, 'dummy_png');
        User::where('id_role', 4)->update(['tanda_tangan' => $dummyTtd]);
    }

    public function test_dashboard_persetujuan_fakultas_sinkron_dengan_sidebar_dan_hanya_wadek_terpilih(): void
    {
        $tuFitk = User::where('username', 'staff_fakultas')->firstOrFail();
        $dekan = User::where('username', 'dekan')->firstOrFail();
        $wadek1 = User::where('username', 'wadek1_fitk')->firstOrFail();
        $wadek2 = User::where('username', 'wadek2_fitk')->firstOrFail();
        $jenis = JenisSurat::firstOrFail();

        $this->actingAs($tuFitk)->post(route('surat-keluar.store'), [
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Mahasiswa',
            'perihal' => 'Uji Sinkron Dashboard',
            'isi_surat' => 'Isi surat.',
            'tanggal_draft' => now()->toDateString(),
            'penandatangan_user_id' => $wadek1->id_user,
            'submit_action' => 'ajukan',
        ])->assertRedirect();

        // Wadek 1: dashboard = 1, sidebar = 1
        $this->assertEquals(1, ArsitaService::hitungNotifikasi($wadek1)['persetujuan_acc']);
        $resW1 = $this->actingAs($wadek1)->get(route('dashboard'));
        $resW1->assertOk();
        $resW1->assertViewHas('suratKeluarMenungguAcc', 1);

        // Dekan & Wadek 2: dashboard = 0, sidebar = 0
        $this->assertEquals(0, ArsitaService::hitungNotifikasi($dekan)['persetujuan_acc']);
        $this->actingAs($dekan)->get(route('dashboard'))->assertViewHas('suratKeluarMenungguAcc', 0);

        $this->assertEquals(0, ArsitaService::hitungNotifikasi($wadek2)['persetujuan_acc']);
        $this->actingAs($wadek2)->get(route('dashboard'))->assertViewHas('suratKeluarMenungguAcc', 0);
    }

    public function test_revisi_surat_fakultas_berhasil_tanpa_error_undefined_user(): void
    {
        $tuFitk = User::where('username', 'staff_fakultas')->firstOrFail();
        $wadek1 = User::where('username', 'wadek1_fitk')->firstOrFail();
        $jenis = JenisSurat::firstOrFail();

        $this->actingAs($tuFitk)->post(route('surat-keluar.store'), [
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Mahasiswa',
            'perihal' => 'Surat Revisi Fakultas',
            'isi_surat' => 'Isi awal.',
            'tanggal_draft' => now()->toDateString(),
            'penandatangan_user_id' => $wadek1->id_user,
            'submit_action' => 'ajukan',
        ]);

        $surat = SuratKeluar::latest('id_surat_keluar')->firstOrFail();

        // Wadek 1 menolak
        $this->actingAs($wadek1)->post(route('persetujuan.proses', $surat->id_surat_keluar), [
            'aksi' => 'tolak',
            'catatan_penolakan' => 'Perbaiki isi',
        ])->assertRedirect();

        // Staf TU merevisi tanpa error
        $this->actingAs($tuFitk)->put(route('surat-keluar.update', $surat->id_surat_keluar), [
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Mahasiswa',
            'perihal' => 'Surat Revisi Fakultas (Updated)',
            'isi_surat' => 'Isi diperbaiki.',
            'tanggal_draft' => now()->toDateString(),
            'penandatangan_user_id' => $wadek1->id_user,
        ])->assertRedirect();

        $surat->refresh();
        $this->assertTrue((bool) $surat->sudah_direvisi);
    }

    public function test_penandatangan_akhir_ditolak_sebagai_tembusan(): void
    {
        $tuFitk = User::where('username', 'staff_fakultas')->firstOrFail();
        $dekan = User::where('username', 'dekan')->firstOrFail();
        $jenis = JenisSurat::firstOrFail();

        $res = $this->actingAs($tuFitk)->post(route('surat-keluar.store'), [
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Mahasiswa',
            'perihal' => 'Uji Tembusan Penandatangan',
            'isi_surat' => 'Isi.',
            'tanggal_draft' => now()->toDateString(),
            'penandatangan_user_id' => $dekan->id_user,
            'tembusan_jabatan_ids' => [$dekan->id_user],
            'submit_action' => 'draft',
        ]);

        $res->assertSessionHasErrors('tembusan_jabatan_ids');
    }
}
