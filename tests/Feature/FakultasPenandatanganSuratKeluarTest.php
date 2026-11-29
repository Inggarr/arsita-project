<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\Notifikasi;
use App\Models\SuratKeluar;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KodeJabatanAndUnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class FakultasPenandatanganSuratKeluarTest extends TestCase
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
        $dummyTtd = 'fakultas_dummy_ttd.png';
        File::put($uploadDir.'/'.$dummyTtd, 'dummy_png');

        User::where('id_role', 4)->update(['tanda_tangan' => $dummyTtd]);
    }

    public function test_pilihan_penandatangan_hanya_tampil_untuk_staf_tu_fakultas(): void
    {
        $tuFitk = User::where('username', 'staff_fakultas')->firstOrFail();
        $dekanFitk = User::where('username', 'dekan')->firstOrFail();
        $wadek1Fitk = User::where('username', 'wadek1_fitk')->firstOrFail();

        $resFitk = $this->actingAs($tuFitk)->get(route('surat-keluar.create'));
        $resFitk->assertOk();
        $resFitk->assertSee('name="penandatangan_user_id"', false);
        $resFitk->assertSee($dekanFitk->nama);
        $resFitk->assertSee($wadek1Fitk->nama);

        // Staf TU Prodi tidak melihat pilihan penandatangan Fakultas
        $tuProdi = User::where('username', 'staff_prodi')->firstOrFail();
        $resProdi = $this->actingAs($tuProdi)->get(route('surat-keluar.create'));
        $resProdi->assertOk();
        $resProdi->assertDontSee('Pilih Penandatangan (Dekan / Wakil Dekan)');
    }

    public function test_penandatangan_fakultas_lain_ditolak(): void
    {
        $tuFitk = User::where('username', 'staff_fakultas')->firstOrFail();
        $dekanFebi = User::where('username', 'dekan_febi')->firstOrFail();
        $jenis = JenisSurat::firstOrFail();

        $res = $this->actingAs($tuFitk)->post(route('surat-keluar.store'), [
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Kepala Biro',
            'perihal' => 'Uji Penandatangan Lintas Fakultas',
            'isi_surat' => 'Isi surat uji.',
            'tanggal_draft' => now()->toDateString(),
            'penandatangan_user_id' => $dekanFebi->id_user,
            'submit_action' => 'draft',
        ]);

        $res->assertSessionHasErrors('penandatangan_user_id');
    }

    public function test_hanya_wadek_terpilih_yang_bisa_acc_dan_nomor_terbit(): void
    {
        $tuFitk = User::where('username', 'staff_fakultas')->firstOrFail();
        $dekanFitk = User::where('username', 'dekan')->firstOrFail();
        $wadek1Fitk = User::where('username', 'wadek1_fitk')->firstOrFail();
        $wadek2Fitk = User::where('username', 'wadek2_fitk')->firstOrFail();
        $jenis = JenisSurat::firstOrFail();

        $res = $this->actingAs($tuFitk)->post(route('surat-keluar.store'), [
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan_unit_id' => 19,
            'tujuan' => 'Yth. Mahasiswa FITK',
            'perihal' => 'Surat Keterangan Dekanat',
            'isi_surat' => 'Isi surat resmi.',
            'kota_surat' => 'Cirebon',
            'tanggal_draft' => now()->toDateString(),
            'penandatangan_user_id' => $wadek1Fitk->id_user,
            'submit_action' => 'ajukan',
        ]);
        $res->assertStatus(302);
        $res->assertSessionHasNoErrors();
        $this->assertNull(session('error'), (string) session('error'));

        $surat = SuratKeluar::latest('id_surat_keluar')->firstOrFail();
        $res->assertRedirect(route('surat-keluar.show', $surat->id_surat_keluar));
        $this->assertEquals($wadek1Fitk->id_user, $surat->penandatangan_user_id);

        // Notifikasi hanya ke Wadek I
        $this->assertTrue(
            Notifikasi::where('user_id', $wadek1Fitk->id_user)
                ->where('judul', 'Permohonan ACC Surat Keluar')
                ->exists()
        );

        // Dekan dan Wadek II ditolak 403 saat mencoba ACC
        $this->actingAs($dekanFitk)->post(route('persetujuan.proses', $surat->id_surat_keluar), [
            'aksi' => 'setuju',
        ])->assertStatus(403);

        $this->actingAs($wadek2Fitk)->post(route('persetujuan.proses', $surat->id_surat_keluar), [
            'aksi' => 'setuju',
        ])->assertStatus(403);

        // Wadek I berhasil ACC dan nomor surat terbit
        $this->actingAs($wadek1Fitk)->post(route('persetujuan.proses', $surat->id_surat_keluar), [
            'aksi' => 'setuju',
        ])->assertRedirect();

        $surat->refresh();
        $this->assertTrue($surat->sudahDiAcc());
        $this->assertNotNull($surat->nomorSurat);
    }
}
