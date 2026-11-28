<?php

namespace Tests\Feature;

use App\Models\JenisSurat;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KodeJabatanAndUnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class MultiUnitSuratKeluarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(KodeJabatanAndUnitsSeeder::class);

        // Dummy tanda tangan & paraf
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

    public function test_pembuatan_dan_distribusi_surat_keluar_ke_beberapa_unit_menghasilkan_satu_surat_per_unit_dengan_nomor_sama(): void
    {
        // Pengirim: Staff FITK (Unit 2)
        $tuFitk = User::where('id_unit', 2)->where('username', 'staff_fakultas')->first();
        $dekanFitk = User::where('id_unit', 2)->where('username', 'dekan')->first();

        // Target: FEBI (Unit 19) dan FDKI (Unit 25)
        $unitFebi = Unit::where('nama_unit', 'like', '%Ekonomi dan Bisnis%')->first();
        $unitFdki = Unit::where('nama_unit', 'like', '%Dakwah%')->first();

        $this->assertNotNull($unitFebi, 'Unit FEBI harus ada');
        $this->assertNotNull($unitFdki, 'Unit FDKI harus ada');

        $jenis = JenisSurat::first();

        // 1. Staff TU membuat surat keluar dengan multi unit tujuan [FEBI, FDKI]
        $respStore = $this->actingAs($tuFitk)->post(route('surat-keluar.store'), [
            'id_unit' => 2,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tipe_penerima' => 'multi_unit',
            'multi_tujuan_unit_ids' => [$unitFebi->id_unit, $unitFdki->id_unit],
            'perihal' => 'Koordinasi Penyelenggaraan Seminar Lintas Fakultas',
            'isi_surat' => 'Isi surat koordinasi...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'ajukan',
            'penandatangan_user_id' => $dekanFitk->id_user,
        ]);

        $this->assertTrue($respStore->isRedirect());
        $suratInduk = SuratKeluar::latest('id_surat_keluar')->first();
        $this->assertNotNull($suratInduk);
        $this->assertEquals([$unitFebi->id_unit, $unitFdki->id_unit], $suratInduk->multi_tujuan_unit_ids);

        // 2. Verifikasi halaman preview show.blade.php dapat mengganti tampilan naskah sesuai unit tujuan (?preview_unit=...)
        $respShowFebi = $this->actingAs($tuFitk)->get(route('surat-keluar.show', [
            $suratInduk->id_surat_keluar,
            'preview_unit' => $unitFebi->id_unit,
        ]));
        $respShowFebi->assertOk();
        $respShowFebi->assertSee('Dekan FEBI');

        $respShowFdki = $this->actingAs($tuFitk)->get(route('surat-keluar.show', [
            $suratInduk->id_surat_keluar,
            'preview_unit' => $unitFdki->id_unit,
        ]));
        $respShowFdki->assertOk();
        $respShowFdki->assertSee('Dekan FDKI');

        // 3. Dekan menyetujui (ACC) surat keluar
        $tahapList = $suratInduk->persetujuan()->get();
        foreach ($tahapList as $t) {
            $this->actingAs($dekanFitk)->post(route('persetujuan.proses', $suratInduk->id_surat_keluar), [
                'aksi' => 'setuju',
            ]);
        }

        $suratInduk->refresh();
        $this->assertTrue($suratInduk->sudahDiAcc());

        // 4. Verifikasi bahwa surat terbit:
        // A. Surat Induk untuk Unit FEBI memiliki nomor resmi
        $nomorSuratInduk = $suratInduk->nomorSurat->nomor_surat;
        $this->assertNotEmpty($nomorSuratInduk);
        $this->assertEquals($unitFebi->id_unit, $suratInduk->tujuan_unit_id);
        $this->assertStringContainsString('Dekan FEBI', $suratInduk->tujuan);

        // B. Surat Turunan mandiri untuk Unit FDKI terbuat otomatis
        $suratTurunanFdki = SuratKeluar::where('parent_surat_keluar_id', $suratInduk->id_surat_keluar)->first();
        $this->assertNotNull($suratTurunanFdki, 'Surat turunan untuk FDKI harus terbuat otomatis');
        $this->assertEquals($unitFdki->id_unit, $suratTurunanFdki->tujuan_unit_id);
        $this->assertStringContainsString('Dekan FDKI', $suratTurunanFdki->tujuan);

        // C. Nomor surat pada Surat Turunan SAMA PERSIS dengan Surat Induk
        $this->assertEquals($nomorSuratInduk, $suratTurunanFdki->nomorSurat->nomor_surat);

        // D. Masing-masing unit tujuan menerima Surat Masuk otomatis
        $smFebi = SuratMasuk::where('id_unit', $unitFebi->id_unit)->latest('id_surat_masuk')->first();
        $smFdki = SuratMasuk::where('id_unit', $unitFdki->id_unit)->latest('id_surat_masuk')->first();

        $this->assertNotNull($smFebi, 'Surat Masuk FEBI harus terbuat');
        $this->assertNotNull($smFdki, 'Surat Masuk FDKI harus terbuat');

        $this->assertEquals($nomorSuratInduk, $smFebi->no_surat_asal);
        $this->assertEquals($nomorSuratInduk, $smFdki->no_surat_asal);
    }
}
