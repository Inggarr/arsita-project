<?php

namespace Tests\Feature;

use App\Models\AccSuratKeluar;
use App\Models\JenisSurat;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use App\Services\ArsitaService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KodeJabatanAndUnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class RekomendasiUnitTujuanTest extends TestCase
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
        $dummyTtd = 'seeder_dummy_ttd.png';
        File::put($uploadDir.'/'.$dummyTtd, 'dummy_png');

        User::whereNull('tanda_tangan')->orWhere('tanda_tangan', '')->update(['tanda_tangan' => $dummyTtd]);
    }

    /**
     * Test 1: Algoritma pencarian unit mendukung case-insensitive, keyword alias, dan form create/edit menampilkan UI rekomendasi
     */
    public function test_pencarian_unit_dan_alias_keywords_bekerja(): void
    {
        $unitInformatika = Unit::where('nama_unit', 'like', '%Informatika%')->first();
        $this->assertNotNull($unitInformatika);

        $keywordsInformatika = ArsitaService::getUnitSearchKeywords($unitInformatika);
        $this->assertStringContainsString('ti', $keywordsInformatika);
        $this->assertStringContainsString('informatika', $keywordsInformatika);

        $unitMtk = Unit::where('nama_unit', 'like', '%Matematika%')->first();
        $this->assertNotNull($unitMtk);
        $keywordsMtk = ArsitaService::getUnitSearchKeywords($unitMtk);
        $this->assertStringContainsString('mtk', $keywordsMtk);

        $tu = User::where('id_role', 3)->where('status', 'aktif')->first();
        $response = $this->actingAs($tu)->get(route('surat-keluar.create'));
        $response->assertOk();
        $response->assertSee('unitDatabase');
        $response->assertSee('selected_unit_badge');
        $response->assertSee('unmatched_unit_status');
    }

    /**
     * Test 2: Input tujuan ke unit internal yang dipilih dari rekomendasi tersimpan dengan tujuan_unit_id
     */
    public function test_simpan_surat_keluar_dengan_tujuan_unit_internal_terstruktur(): void
    {
        $tu = User::where('id_role', 3)->where('status', 'aktif')->where('id_unit', '!=', 3)->first();
        $unitTujuan = Unit::find(3); // Prodi Informatika
        $jenis = JenisSurat::first();

        $response = $this->actingAs($tu)->post(route('surat-keluar.store'), [
            'id_unit' => $tu->id_unit,
            'tujuan_unit_id' => $unitTujuan->id_unit,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Pimpinan '.$unitTujuan->nama_unit,
            'perihal' => 'Undangan Koordinasi Kurikulum',
            'isi_surat' => 'Mengharap kehadiran Bapak/Ibu...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'draft',
        ]);

        $response->assertRedirect();
        $surat = SuratKeluar::where('perihal', 'Undangan Koordinasi Kurikulum')->first();
        $this->assertNotNull($surat);
        $this->assertEquals($unitTujuan->id_unit, $surat->tujuan_unit_id);
    }

    /**
     * Test 3: Input teks bebas eksternal tersimpan tanpa tujuan_unit_id
     */
    public function test_simpan_surat_keluar_dengan_tujuan_bebas_eksternal_tanpa_unit_id(): void
    {
        $tu = User::where('id_role', 3)->where('status', 'aktif')->first();
        $jenis = JenisSurat::first();

        $response = $this->actingAs($tu)->post(route('surat-keluar.store'), [
            'id_unit' => $tu->id_unit,
            'tujuan_unit_id' => null,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Kepala Dinas Komunikasi dan Informatika Provinsi Banten',
            'perihal' => 'Permohonan Narasumber Workshop',
            'isi_surat' => 'Isi permohonan narasumber...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'draft',
        ]);

        $response->assertRedirect();
        $surat = SuratKeluar::where('perihal', 'Permohonan Narasumber Workshop')->first();
        $this->assertNotNull($surat);
        $this->assertNull($surat->tujuan_unit_id);
        $this->assertEquals('Kepala Dinas Komunikasi dan Informatika Provinsi Banten', $surat->tujuan);
    }

    /**
     * Test 4: Persetujuan akhir (ACC) otomatis mengirim surat ke Surat Masuk unit tujuan jika tujuan_unit_id terisi
     */
    public function test_acc_otomatis_mengirim_ke_surat_masuk_unit_tujuan(): void
    {
        $tuFakultas = User::where('id_unit', 2)->where('id_role', 3)->where('status', 'aktif')->first();
        $dekan = User::where('id_unit', 2)->where('id_role', 4)->where('status', 'aktif')->first();
        $unitTujuan = Unit::find(3); // Prodi Informatika (id_unit: 3)
        $jenis = JenisSurat::first();

        // TU buat surat dan ajukan
        $this->actingAs($tuFakultas)->post(route('surat-keluar.store'), [
            'id_unit' => 2,
            'tujuan_unit_id' => $unitTujuan->id_unit,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Pimpinan '.$unitTujuan->nama_unit,
            'perihal' => 'Pemberitahuan Audit Mutu Internal Semester Genap',
            'isi_surat' => 'Isi surat audit mutu internal...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'ajukan',
            'penandatangan_user_id' => $dekan->id_user,
        ]);

        $surat = SuratKeluar::where('perihal', 'Pemberitahuan Audit Mutu Internal Semester Genap')->first();
        $this->assertNotNull($surat);
        $this->assertEquals('menunggu_acc', $surat->status_surat);

        // Dekan ACC surat
        $acc = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->where('status', 'menunggu')->first();
        $this->assertNotNull($acc);

        $responseAcc = $this->actingAs($dekan)->post(route('persetujuan.proses', $acc->id_acc), [
            'aksi' => 'setuju',
        ]);
        $responseAcc->assertRedirect();

        $surat->refresh();
        $this->assertEquals('terkirim', $surat->status_surat);

        // Pastikan masuk ke menu Surat Masuk unit tujuan (Prodi Informatika)
        $suratMasuk = SuratMasuk::where('id_unit', $unitTujuan->id_unit)
            ->where('perihal', 'Pemberitahuan Audit Mutu Internal Semester Genap')
            ->first();

        $this->assertNotNull($suratMasuk, 'Surat masuk harus otomatis terbuat di unit tujuan setelah ACC');
    }

    /**
     * Test 5: Backend menolak unit tujuan yang sama dengan unit pengirim atau sama dengan unit tembusan
     */
    public function test_backend_menolak_unit_tujuan_sama_dengan_pengirim_atau_tembusan(): void
    {
        $tu = User::where('id_unit', 2)->where('id_role', 3)->where('status', 'aktif')->first();
        $jenis = JenisSurat::first();

        // 1. Tujuan sama dengan unit pengirim (unit 2) -> Tolak
        $response1 = $this->actingAs($tu)->post(route('surat-keluar.store'), [
            'id_unit' => 2,
            'tujuan_unit_id' => 2,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Pimpinan Unit Sendiri',
            'perihal' => 'Surat ke Diri Sendiri',
            'isi_surat' => 'Isi surat...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'draft',
        ]);
        $response1->assertSessionHas('error');

        // 2. Tujuan sama dengan unit tembusan -> Tolak
        $response2 = $this->actingAs($tu)->post(route('surat-keluar.store'), [
            'id_unit' => 2,
            'tujuan_unit_id' => 3,
            'tembusan_unit_ids' => [3],
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Pimpinan Prodi Informatika',
            'perihal' => 'Surat Bentrok Tujuan dan Tembusan',
            'isi_surat' => 'Isi surat...',
            'tanggal_draft' => now()->toDateString(),
            'submit_action' => 'draft',
        ]);
        $response2->assertSessionHas('error');
    }
}
