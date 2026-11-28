<?php

namespace Tests\Feature;

use App\Models\AccSuratKeluar;
use App\Models\JenisSurat;
use App\Models\PengaturanRantaiParaf;
use App\Models\PengaturanSurat;
use App\Models\SuratKeluar;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KodeJabatanAndUnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ParafValidationDanCetakTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(KodeJabatanAndUnitsSeeder::class);

        if (! File::isDirectory(public_path('uploads/tanda_tangan'))) {
            File::makeDirectory(public_path('uploads/tanda_tangan'), 0755, true);
        }
        if (! File::isDirectory(public_path('uploads/paraf'))) {
            File::makeDirectory(public_path('uploads/paraf'), 0755, true);
        }

        $dummyTtd = 'seeder_dummy_ttd.png';
        File::put(public_path('uploads/tanda_tangan/'.$dummyTtd), 'dummy_png');
        User::where('id_role', 4)->update(['tanda_tangan' => $dummyTtd]);

        // Pastikan setting paraf_berjenjang_aktif untuk Rektorat (Unit 1)
        PengaturanSurat::updateOrCreate(
            ['id_unit' => 1, 'key' => 'paraf_berjenjang_aktif'],
            ['value' => '1', 'group' => 'paraf_berjenjang']
        );

        $kabiro = User::where('id_user', 151)->first();
        $rektor = User::where('id_unit', 1)->where('username', 'rektor')->first();

        // Setup rantai paraf default untuk Rektorat (Kabiro -> WR -> Rektor)
        PengaturanRantaiParaf::where('id_unit', 1)->delete();
        PengaturanRantaiParaf::insert([
            ['id_unit' => 1, 'penandatangan_tipe' => 'rektor', 'urutan' => 1, 'nama_tahap' => 'Paraf Kabiro', 'peran_tahap' => 'kabiro', 'target_user_id' => $kabiro?->id_user],
            ['id_unit' => 1, 'penandatangan_tipe' => 'rektor', 'urutan' => 2, 'nama_tahap' => 'Paraf Wakil Rektor Bidang Terkait', 'peran_tahap' => 'wakil_rektor_bidang', 'target_user_id' => null],
            ['id_unit' => 1, 'penandatangan_tipe' => 'rektor', 'urutan' => 3, 'nama_tahap' => 'Tanda Tangan Rektor', 'peran_tahap' => 'penandatangan', 'target_user_id' => $rektor?->id_user],
        ]);
    }

    public function test_pejabat_dapat_mengunggah_spesimen_paraf(): void
    {
        $kabiro = User::where('id_user', 151)->first();

        // Buat dummy image
        $dummyImage = UploadedFile::fake()->image('paraf_test.png', 120, 80);

        $response = $this->actingAs($kabiro)->post(route('profil.paraf.store'), [
            'paraf' => $dummyImage,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $kabiro->refresh();
        $this->assertNotNull($kabiro->paraf);
        $this->assertTrue(File::exists(public_path('uploads/paraf/'.$kabiro->paraf)));
    }

    public function test_paraf_ditolak_jika_pejabat_belum_unggah_paraf(): void
    {
        $tuRektorat = User::where('id_unit', 1)->where('username', 'staff_rektorat')->first();
        $kabiro = User::where('id_user', 151)->first();
        $rektor = User::where('id_unit', 1)->where('username', 'rektor')->first();
        $wr1 = User::where('id_unit', 1)->where('username', 'warek1')->first();

        // Kosongkan paraf kabiro
        $kabiro->update(['paraf' => null]);

        $jenis = JenisSurat::first();

        // Buat surat keluar rektorat
        $this->actingAs($tuRektorat)->post(route('surat-keluar.store'), [
            'id_unit' => 1,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Dekan Fakultas Tarbiyah',
            'perihal' => 'Pengujian Validasi Paraf Pejabat',
            'isi_surat' => 'Isi surat...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'ajukan',
            'penandatangan_user_id' => $rektor->id_user,
            'wakil_rektor_user_id' => $wr1->id_user,
        ]);

        $surat = SuratKeluar::latest('id_surat_keluar')->first();

        // Kabiro mencoba menyetujui tanpa memiliki paraf -> HARUS DITOLAK
        $response = $this->actingAs($kabiro)->post(route('persetujuan.proses', $surat->id_surat_keluar), [
            'aksi' => 'setuju',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('paraf', strtolower(session('error')));

        // Tahap persetujuan kabiro tetap menunggu
        $tahap1 = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->where('tahap_ke', 1)->first();
        $this->assertEquals('menunggu', $tahap1->status);
    }

    public function test_paraf_tampil_pada_lembar_cetak_surat_yang_sudah_acc(): void
    {
        $tuRektorat = User::where('id_unit', 1)->where('username', 'staff_rektorat')->first();
        $kabiro = User::where('id_user', 151)->first();
        $wr1 = User::where('id_unit', 1)->where('username', 'warek1')->first();
        $rektor = User::where('id_unit', 1)->where('username', 'rektor')->first();

        // Siapkan file tanda tangan & paraf untuk ketiga pejabat
        $dummyTtdRektor = 'ttd_rektor_test.png';
        $dummyParafKabiro = 'paraf_kabiro_test.png';
        $dummyParafWr1 = 'paraf_wr1_test.png';

        File::put(public_path('uploads/tanda_tangan/'.$dummyTtdRektor), 'fake-image-bytes');
        File::put(public_path('uploads/paraf/'.$dummyParafKabiro), 'fake-image-bytes');
        File::put(public_path('uploads/paraf/'.$dummyParafWr1), 'fake-image-bytes');

        $rektor->update(['tanda_tangan' => $dummyTtdRektor]);
        $kabiro->update(['paraf' => $dummyParafKabiro]);
        $wr1->update(['paraf' => $dummyParafWr1]);

        $jenis = JenisSurat::first();

        // Buat surat
        $this->actingAs($tuRektorat)->post(route('surat-keluar.store'), [
            'id_unit' => 1,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Dekan Fakultas Syariah',
            'perihal' => 'Pengujian Cetak Paraf dan TTD',
            'isi_surat' => 'Isi surat uji coba...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'ajukan',
            'penandatangan_user_id' => $rektor->id_user,
            'wakil_rektor_user_id' => $wr1->id_user,
        ]);

        $surat = SuratKeluar::latest('id_surat_keluar')->first();

        // Tahap 1: Kabiro paraf
        $this->actingAs($kabiro)->post(route('persetujuan.proses', $surat->id_surat_keluar), ['aksi' => 'setuju']);

        // Tahap 2: WR1 paraf
        $this->actingAs($wr1)->post(route('persetujuan.proses', $surat->id_surat_keluar), ['aksi' => 'setuju']);

        // Tahap 3: Rektor tanda tangan
        $this->actingAs($rektor)->post(route('persetujuan.proses', $surat->id_surat_keluar), ['aksi' => 'setuju']);

        $surat->refresh();
        $this->assertTrue($surat->sudahDiAcc());

        // Buka halaman cetak
        $response = $this->actingAs($tuRektorat)->get(route('surat-keluar.cetak', $surat->id_surat_keluar));
        $response->assertOk();
        $response->assertSee('paraf-slot-kiri');
        $response->assertSee('paraf-slot-kanan');
        $response->assertSee($dummyParafWr1);
        $response->assertSee($dummyParafKabiro);
        $response->assertSee($dummyTtdRektor);
    }
}
