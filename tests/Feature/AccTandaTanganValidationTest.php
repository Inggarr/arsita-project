<?php

namespace Tests\Feature;

use App\Models\AccSuratKeluar;
use App\Models\FormatNomor;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\Role;
use App\Models\SuratKeluar;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AccTandaTanganValidationTest extends TestCase
{
    use RefreshDatabase;

    protected User $pimpinan;

    protected SuratKeluar $surat;

    protected AccSuratKeluar $acc;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['id_role' => 1], ['nama_role' => 'admin_rektorat']);
        Role::firstOrCreate(['id_role' => 3], ['nama_role' => 'staff_tu']);
        Role::firstOrCreate(['id_role' => 4], ['nama_role' => 'pimpinan']);

        $unit = Unit::create([
            'id_unit' => 1,
            'nama_unit' => 'Rektorat',
            'kode_unit' => 'REK',
            'level' => 'rektorat',
            'status' => 'aktif',
        ]);

        $this->pimpinan = User::create([
            'id_user' => 10,
            'nama' => 'Prof. Dr. Rektor',
            'username' => 'rektor',
            'password' => bcrypt('password'),
            'id_role' => 4,
            'id_unit' => 1,
            'kode_jabatan' => 'R',
            'status' => 'aktif',
            'tanda_tangan' => null, // Belum upload TTD
        ]);

        KategoriSurat::firstOrCreate(['id_kategori' => 1], ['nama_kategori' => 'Pendidikan', 'kode_kategori' => 'PP.04']);
        JenisSurat::firstOrCreate(['id_jenis_surat' => 1], ['kode_jenis' => 'SK', 'nama_jenis' => 'Surat Keputusan', 'kategori_id' => 1]);

        FormatNomor::create([
            'id_unit' => 1,
            'id_jenis_surat' => 1,
            'format_nomor' => '{sifat_kode}-{nomor4}/Un.30/{kode_jabatan}/{kode_arsip}/{bulan}/{tahun}',
            'contoh' => 'B-0001/Un.30/R/PP.04/11/2026',
            'nomor_terakhir' => 0,
            'aktif' => 1,
        ]);

        $this->surat = SuratKeluar::create([
            'id_surat_keluar' => 100,
            'id_unit' => 1,
            'jenis_surat_id' => 1,
            'kategori_id' => 1,
            'perihal' => 'Pengujian Validasi TTD',
            'tujuan' => 'Internal',
            'sifat' => 'biasa',
            'status_surat' => 'menunggu_acc',
            'status_penerimaan' => 'belum_dikirim',
            'tanggal_draft' => date('Y-m-d'),
            'dibuat_oleh' => $this->pimpinan->id_user,
        ]);

        $this->acc = AccSuratKeluar::create([
            'id_surat_keluar' => $this->surat->id_surat_keluar,
            'tahap_ke' => 1,
            'status' => 'menunggu',
            'user_id_tujuan' => $this->pimpinan->id_user,
            'tipe_tahap' => 'tanda_tangan',
        ]);
    }

    public function test_acc_ditolak_jika_pimpinan_belum_unggah_tanda_tangan(): void
    {
        $response = $this->actingAs($this->pimpinan)
            ->post(route('persetujuan.proses', $this->surat->id_surat_keluar), [
                'aksi' => 'setuju',
            ]);

        $response->assertSessionHas('error', 'Unggah tanda tangan terlebih dahulu pada profil Anda sebelum menyetujui surat.');

        // Pastikan status surat & acc tidak berubah
        $this->assertEquals('menunggu', $this->acc->fresh()->status);
        $this->assertEquals('menunggu_acc', $this->surat->fresh()->status_surat);

        // Pastikan tidak ada nomor surat yang terbit
        $this->assertDatabaseMissing('nomor_surat', [
            'id_surat_keluar' => $this->surat->id_surat_keluar,
        ]);
    }

    public function test_acc_ditolak_jika_file_fisik_tanda_tangan_tidak_ditemukan(): void
    {
        // Set nama file di database tetapi file fisiknya fiktif/tidak ada
        $this->pimpinan->update(['tanda_tangan' => 'file_hilang_12345.png']);

        $response = $this->actingAs($this->pimpinan)
            ->post(route('persetujuan.proses', $this->surat->id_surat_keluar), [
                'aksi' => 'setuju',
            ]);

        $response->assertSessionHas('error', 'Unggah tanda tangan terlebih dahulu pada profil Anda sebelum menyetujui surat.');
        $this->assertEquals('menunggu', $this->acc->fresh()->status);
    }

    public function test_acc_berhasil_jika_tanda_tangan_valid(): void
    {
        // Buat file dummy di public/uploads/tanda_tangan
        $uploadDir = public_path('uploads/tanda_tangan');
        if (! File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }
        $dummyFile = 'test_ttd_'.uniqid().'.png';
        File::put($uploadDir.'/'.$dummyFile, 'fake_png_data');

        try {
            $this->pimpinan->update(['tanda_tangan' => $dummyFile]);

            $response = $this->actingAs($this->pimpinan)
                ->post(route('persetujuan.proses', $this->surat->id_surat_keluar), [
                    'aksi' => 'setuju',
                ]);

            $response->assertSessionHas('success');

            // Status acc dan surat berhasil disetujui
            $this->assertEquals('disetujui', $this->acc->fresh()->status);
            $this->assertEquals('disetujui', $this->surat->fresh()->status_surat);

            // Nomor surat resmi terbit
            $this->assertDatabaseHas('nomor_surat', [
                'id_surat_keluar' => $this->surat->id_surat_keluar,
            ]);
        } finally {
            if (File::exists($uploadDir.'/'.$dummyFile)) {
                File::delete($uploadDir.'/'.$dummyFile);
            }
        }
    }
}
