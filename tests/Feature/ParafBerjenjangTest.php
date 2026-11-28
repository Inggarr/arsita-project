<?php

namespace Tests\Feature;

use App\Models\AccSuratKeluar;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\PengaturanRantaiParaf;
use App\Models\PengaturanSurat;
use App\Models\SuratKeluar;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KodeJabatanAndUnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ParafBerjenjangTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(KodeJabatanAndUnitsSeeder::class);

        // Buat dummy file tanda tangan agar validasi tanda tangan terpenuhi pada unit test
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
            ['id_unit' => 1, 'penandatangan_tipe' => 'wakil_rektor', 'urutan' => 1, 'nama_tahap' => 'Paraf Kabiro', 'peran_tahap' => 'kabiro', 'target_user_id' => $kabiro?->id_user],
            ['id_unit' => 1, 'penandatangan_tipe' => 'wakil_rektor', 'urutan' => 2, 'nama_tahap' => 'Tanda Tangan Wakil Rektor', 'peran_tahap' => 'penandatangan', 'target_user_id' => null],
        ]);
    }

    public function test_alur_paraf_berjenjang_rektorat_berjalan_turn_based_dan_terbit_nomor_di_tahap_akhir(): void
    {
        $tuRektorat = User::where('id_unit', 1)->where('username', 'staff_rektorat')->first();
        $kabiro = User::where('id_user', 151)->first();
        $wr1 = User::where('id_unit', 1)->where('username', 'warek1')->first();
        $rektor = User::where('id_unit', 1)->where('username', 'rektor')->first();

        $jenis = JenisSurat::first();
        $kategori = KategoriSurat::first();

        // 1. TU Rektorat membuat surat keluar dan mengajukannya
        $responseCreate = $this->actingAs($tuRektorat)->post(route('surat-keluar.store'), [
            'id_unit' => 1,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'kategori_id' => $kategori->id_kategori,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Dekan Fakultas Tarbiyah',
            'lampiran' => '-',
            'perihal' => 'Undangan Rapat Pimpinan Rektorat',
            'isi_surat' => 'Isi surat dinas rektorat penting...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'ajukan',
            'penandatangan_user_id' => $rektor->id_user,
            'wakil_rektor_user_id' => $wr1->id_user,
        ]);

        $responseCreate->assertRedirect();
        $surat = SuratKeluar::latest('id_surat_keluar')->first();
        $this->assertEquals('menunggu_acc', $surat->status_surat);
        $this->assertNull($surat->nomorSurat);

        // Periksa bahwa dibuat 3 tahap berurutan: 1. Kabiro, 2. WR1, 3. Rektor
        $tahapan = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)
            ->orderBy('tahap_ke')
            ->get();

        $this->assertCount(3, $tahapan);
        $this->assertEquals($kabiro->id_user, $tahapan[0]->user_id_tujuan);
        $this->assertEquals($wr1->id_user, $tahapan[1]->user_id_tujuan);
        $this->assertEquals($rektor->id_user, $tahapan[2]->user_id_tujuan);

        // Turn-based check: Pada awalnya HANYA Kabiro yang melihat surat di menu persetujuannya
        $respKabiro = $this->actingAs($kabiro)->get(route('persetujuan.index'));
        $respKabiro->assertSee($surat->perihal);

        $respWr = $this->actingAs($wr1)->get(route('persetujuan.index'));
        $respWr->assertDontSee($surat->perihal);

        $respRektor = $this->actingAs($rektor)->get(route('persetujuan.index'));
        $respRektor->assertDontSee($surat->perihal);

        // 2. Kabiro menyetujui (Paraf)
        $respAccKabiro = $this->actingAs($kabiro)->post(route('persetujuan.proses', $surat->id_surat_keluar), [
            'aksi' => 'setuju',
        ]);
        $respAccKabiro->assertRedirect();

        // Setelah Kabiro setuju, nomor surat MASIH BELUM terbit
        $surat->refresh();
        $this->assertNull($surat->nomorSurat);
        $this->assertEquals('menunggu_acc', $surat->status_surat);

        // Giliran beralih ke WR 1
        $respWrAfter = $this->actingAs($wr1)->get(route('persetujuan.index'));
        $respWrAfter->assertSee($surat->perihal);

        $respRektorAfter1 = $this->actingAs($rektor)->get(route('persetujuan.index'));
        $respRektorAfter1->assertDontSee($surat->perihal);

        // 3. WR 1 menyetujui (Paraf)
        $respAccWr = $this->actingAs($wr1)->post(route('persetujuan.proses', $surat->id_surat_keluar), [
            'aksi' => 'setuju',
        ]);
        $respAccWr->assertRedirect();

        // Nomor MASIH BELUM terbit
        $surat->refresh();
        $this->assertNull($surat->nomorSurat);

        // Giliran beralih ke Rektor (Penandatangan Akhir)
        $respRektorAfter2 = $this->actingAs($rektor)->get(route('persetujuan.index'));
        $respRektorAfter2->assertSee($surat->perihal);

        // 4. Rektor menyetujui (Tanda Tangan Akhir)
        $respAccRektor = $this->actingAs($rektor)->post(route('persetujuan.proses', $surat->id_surat_keluar), [
            'aksi' => 'setuju',
        ]);
        $respAccRektor->assertRedirect();

        // SEKARANG nomor surat resmi HARUS terbit otomatis
        $surat->refresh();
        $this->assertEquals('disetujui', $surat->status_surat);
        $this->assertNotNull($surat->nomorSurat);
        $this->assertNotEmpty($surat->nomorSurat->nomor_surat);
    }

    public function test_penolakan_oleh_pejabat_mengembalikan_surat_ke_tu_dan_mulai_dari_awal_setelah_revisi(): void
    {
        $tuRektorat = User::where('id_unit', 1)->where('username', 'staff_rektorat')->first();
        $kabiro = User::where('id_user', 151)->first();
        $wr1 = User::where('id_unit', 1)->where('username', 'warek1')->first();
        $rektor = User::where('id_unit', 1)->where('username', 'rektor')->first();

        $jenis = JenisSurat::first();

        // Buat surat
        $this->actingAs($tuRektorat)->post(route('surat-keluar.store'), [
            'id_unit' => 1,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Dekan Fakultas Syariah',
            'perihal' => 'Surat Koordinasi Hukum',
            'isi_surat' => 'Isi draf awal...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'ajukan',
            'penandatangan_user_id' => $rektor->id_user,
            'wakil_rektor_user_id' => $wr1->id_user,
        ]);

        $surat = SuratKeluar::latest('id_surat_keluar')->first();

        // 1. Kabiro menyetujui
        $this->actingAs($kabiro)->post(route('persetujuan.proses', $surat->id_surat_keluar), [
            'aksi' => 'setuju',
        ]);

        // 2. WR 1 menolak (Minta revisi redaksi)
        $this->actingAs($wr1)->post(route('persetujuan.proses', $surat->id_surat_keluar), [
            'aksi' => 'tolak',
            'catatan_penolakan' => 'Mohon perbaiki konsiderans hukum pada alinea kedua.',
        ]);

        $surat->refresh();
        $this->assertEquals('revisi', $surat->status_surat);
        $this->assertFalse((bool) $surat->sudah_direvisi);
        $this->assertEquals('Mohon perbaiki konsiderans hukum pada alinea kedua.', $surat->catatan_revisi_terakhir);

        // TU mencoba langsung mengajukan tanpa edit -> harus ditolak
        $respAjukanBlocked = $this->actingAs($tuRektorat)->post(route('surat-keluar.ajukan', $surat->id_surat_keluar));
        $respAjukanBlocked->assertSessionHas('error');

        // TU mengedit surat
        $this->actingAs($tuRektorat)->put(route('surat-keluar.update', $surat->id_surat_keluar), [
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Dekan Fakultas Syariah',
            'perihal' => 'Surat Koordinasi Hukum (Revisi)',
            'isi_surat' => 'Draf perbaikan sesuai arahan WR 1...',
            'tanggal_draft' => now()->toDateString(),
            'penandatangan_user_id' => $rektor->id_user,
            'wakil_rektor_user_id' => $wr1->id_user,
        ]);

        $surat->refresh();
        $this->assertTrue((bool) $surat->sudah_direvisi);

        // TU mengajukan kembali
        $this->actingAs($tuRektorat)->post(route('surat-keluar.ajukan', $surat->id_surat_keluar));

        $surat->refresh();
        $this->assertEquals('menunggu_acc', $surat->status_surat);
        $this->assertEquals(1, $surat->revisi_ke);

        // Harus MULAI DARI AWAL LAGI (Kabiro)
        $antreanKabiro = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)
            ->where('revisi_ke', 1)
            ->where('tahap_ke', 1)
            ->first();
        $this->assertNotNull($antreanKabiro);
        $this->assertEquals($kabiro->id_user, $antreanKabiro->user_id_tujuan);
        $this->assertEquals('menunggu', $antreanKabiro->status);
    }

    public function test_fitur_paraf_koordinasi_paralel_ditolak_di_backend(): void
    {
        $tuRektorat = User::where('id_unit', 1)->where('username', 'staff_rektorat')->first();
        $wr1 = User::where('id_unit', 1)->where('username', 'warek1')->first();
        $wr2 = User::where('id_unit', 1)->where('username', 'warek2')->first();
        $rektor = User::where('id_unit', 1)->where('username', 'rektor')->first();

        $jenis = JenisSurat::first();

        // TU mencoba mengirim surat dengan paraf_koordinasi_ids -> harus ditolak
        $response = $this->actingAs($tuRektorat)->post(route('surat-keluar.store'), [
            'id_unit' => 1,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Seluruh Sivitas Akademika',
            'perihal' => 'Pengumuman Kerjasama Beasiswa',
            'isi_surat' => 'Isi surat kerjasama...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'ajukan',
            'penandatangan_user_id' => $rektor->id_user,
            'wakil_rektor_user_id' => $wr1->id_user,
            'paraf_koordinasi_ids' => [$wr2->id_user],
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('surat_keluar', [
            'perihal' => 'Pengumuman Kerjasama Beasiswa',
        ]);
    }

    public function test_penandatangan_oleh_wakil_rektor_rantai_hanya_sampai_wakil_rektor_tanpa_paraf_ganda(): void
    {
        $tuRektorat = User::where('id_unit', 1)->where('username', 'staff_rektorat')->first();
        $kabiro = User::where('id_user', 151)->first();
        $wr1 = User::where('id_unit', 1)->where('username', 'warek1')->first();

        $jenis = JenisSurat::first();

        // TU ajukan surat dengan Penandatangan adalah WR 1 (a.n. Rektor)
        $this->actingAs($tuRektorat)->post(route('surat-keluar.store'), [
            'id_unit' => 1,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Mahasiswa Berprestasi',
            'perihal' => 'Sertifikat Penghargaan Akademik',
            'isi_surat' => 'Isi surat...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'ajukan',
            'penandatangan_user_id' => $wr1->id_user,
        ]);

        $surat = SuratKeluar::latest('id_surat_keluar')->first();

        // Rantai hanya 2 tahap: Tahap 1 Kabiro -> Tahap 2 Tanda Tangan WR 1
        $tahapan = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->orderBy('tahap_ke')->get();
        $this->assertCount(2, $tahapan);
        $this->assertEquals($kabiro->id_user, $tahapan[0]->user_id_tujuan);
        $this->assertEquals($wr1->id_user, $tahapan[1]->user_id_tujuan);
        $this->assertEquals('tanda_tangan', $tahapan[1]->tipe_tahap);

        // Kabiro setuju
        $this->actingAs($kabiro)->post(route('persetujuan.proses', $surat->id_surat_keluar), [
            'aksi' => 'setuju',
        ]);

        // WR 1 langsung tanda tangan & nomor otomatis terbit
        $this->actingAs($wr1)->post(route('persetujuan.proses', $surat->id_surat_keluar), [
            'aksi' => 'setuju',
        ]);

        $surat->refresh();
        $this->assertNotNull($surat->nomorSurat);
    }
}
