<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\LampiranSuratKeluar;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KodeJabatanAndUnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LampiranFileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(KodeJabatanAndUnitsSeeder::class);

        // Dummy signature setup
        $uploadDir = public_path('uploads/tanda_tangan');
        if (! File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }
        $dummyTtd = 'seeder_dummy_ttd.png';
        File::put($uploadDir.'/'.$dummyTtd, 'dummy_png');

        $parafDir = public_path('uploads/paraf');
        if (! File::isDirectory($parafDir)) {
            File::makeDirectory($parafDir, 0755, true);
        }
        $dummyParaf = 'seeder_dummy_paraf.png';
        File::put($parafDir.'/'.$dummyParaf, 'dummy_paraf');

        User::where('id_role', 4)->update([
            'tanda_tangan' => $dummyTtd,
            'paraf' => $dummyParaf,
        ]);
    }

    public function test_surat_keluar_dapat_mengunggah_multiple_lampiran_dan_menghitung_teks_lampiran_otomatis(): void
    {
        $tuFitk = User::where('id_unit', 2)->where('username', 'staff_fakultas')->first();
        $dekanFitk = User::where('id_unit', 2)->where('username', 'dekan')->first();
        $unitFebi = Unit::where('nama_unit', 'like', '%Ekonomi%')->first();
        $jenis = JenisSurat::first();

        // Siapkan 2 file lampiran tiruan
        $file1 = UploadedFile::fake()->create('jadwal_kegiatan.pdf', 150, 'application/pdf');
        $file2 = UploadedFile::fake()->create('rincian_biaya.xlsx', 200, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $response = $this->actingAs($tuFitk)->post(route('surat-keluar.store'), [
            'id_unit' => 2,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan_unit_id' => $unitFebi->id_unit,
            'tujuan' => 'Yth. Dekan FEBI',
            'perihal' => 'Undangan & Permohonan Delegasi',
            'isi_surat' => 'Bersama ini kami lampirkan jadwal kegiatan...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'ajukan',
            'penandatangan_user_id' => $dekanFitk->id_user,
            'lampiran' => '-', // dibiarkan '-' agar dihitung otomatis
            'lampiran_files' => [$file1, $file2],
        ]);

        if (session('errors')) {
            $this->fail('Store validation error: '.json_encode(session('errors')->all()));
        }
        $this->assertTrue($response->isRedirect(), 'Response status: '.$response->getStatusCode().' content: '.$response->getContent());

        $surat = SuratKeluar::latest('id_surat_keluar')->first();
        $this->assertNotNull($surat);

        // 1. Verifikasi teks lampiran terisi otomatis: "2 (Dua) Berkas"
        $this->assertEquals('2 (Dua) Berkas', $surat->lampiran);

        // 2. Verifikasi 2 baris lampiran tersimpan di database
        $lampiranDb = LampiranSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->get();
        $this->assertCount(2, $lampiranDb);
        $this->assertEquals(['jadwal_kegiatan.pdf', 'rincian_biaya.xlsx'], $lampiranDb->pluck('nama_asli')->toArray());

        // 3. Verifikasi berkas fisik lampiran tersimpan di disk
        foreach ($lampiranDb as $lamp) {
            $this->assertFileExists(public_path('uploads/lampiran_surat_keluar/'.$lamp->nama_file));
        }

        // 4. Verifikasi berkas lampiran tampil di halaman detail surat keluar
        $responseShow = $this->actingAs($tuFitk)->get(route('surat-keluar.show', $surat->id_surat_keluar));
        $responseShow->assertOk();
        $responseShow->assertSee('jadwal_kegiatan.pdf');
        $responseShow->assertSee('rincian_biaya.xlsx');
        $responseShow->assertSee('2 (Dua) Berkas');

        // 5. Dekan menyetujui (ACC) -> Verifikasi surat masuk unit FEBI dapat mengakses lampiran terkait
        $this->actingAs($dekanFitk)->post(route('persetujuan.proses', $surat->id_surat_keluar), [
            'aksi' => 'setuju',
        ]);
        $surat->refresh();
        $this->assertTrue($surat->sudahDiAcc());

        $smFebi = SuratMasuk::where('id_unit', $unitFebi->id_unit)->latest('id_surat_masuk')->first();
        $this->assertNotNull($smFebi);

        $dekanFebi = User::where('id_unit', $unitFebi->id_unit)->where('id_role', 4)->first();
        $this->assertNotNull($dekanFebi, 'Dekan FEBI harus ada');

        $responseSm = $this->actingAs($dekanFebi)->get(route('surat-masuk.show', $smFebi->id_surat_masuk));
        $responseSm->assertOk();
        $responseSm->assertSee('jadwal_kegiatan.pdf');
        $responseSm->assertSee('rincian_biaya.xlsx');
    }

    public function test_hapus_lampiran_memperbarui_teks_jumlah_berkas(): void
    {
        $tuFitk = User::where('id_unit', 2)->where('username', 'staff_fakultas')->first();
        $jenis = JenisSurat::first();

        $file1 = UploadedFile::fake()->create('dokumen1.pdf', 100, 'application/pdf');
        $file2 = UploadedFile::fake()->create('dokumen2.pdf', 100, 'application/pdf');

        $this->actingAs($tuFitk)->post(route('surat-keluar.store'), [
            'id_unit' => 2,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Pihak Luar',
            'perihal' => 'Draft dengan Lampiran',
            'isi_surat' => 'Isi...',
            'tanggal_draft' => now()->toDateString(),
            'penandatangan_user_id' => User::where('id_unit', 2)->where('id_role', 4)->where('status', 'aktif')->value('id_user'),
            'submit_action' => 'draft',
            'lampiran' => '-',
            'lampiran_files' => [$file1, $file2],
        ]);

        $surat = SuratKeluar::latest('id_surat_keluar')->first();
        $this->assertEquals('2 (Dua) Berkas', $surat->lampiran);

        $lampiranPertama = $surat->berkasLampiran()->first();
        $this->assertNotNull($lampiranPertama);

        // Hapus 1 lampiran
        $respHapus = $this->actingAs($tuFitk)->delete(route('surat-keluar.lampiran.destroy', [
            $surat->id_surat_keluar,
            $lampiranPertama->id_lampiran,
        ]));
        $respHapus->assertRedirect();

        $surat->refresh();
        $this->assertCount(1, $surat->berkasLampiran);
        // Teks otomatis diperbarui menjadi 1 berkas
        $this->assertEquals('1 (Satu) Berkas', $surat->lampiran);
    }
}
