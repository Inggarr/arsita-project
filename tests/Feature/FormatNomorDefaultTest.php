<?php

namespace Tests\Feature;

use App\Models\FormatNomor;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\Role;
use App\Models\SuratKeluar;
use App\Models\Unit;
use App\Models\User;
use App\Services\ArsitaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormatNomorDefaultTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['id_role' => 1], ['nama_role' => 'admin_rektorat']);
        Role::firstOrCreate(['id_role' => 3], ['nama_role' => 'staff_tu']);
        Role::firstOrCreate(['id_role' => 4], ['nama_role' => 'pimpinan']);

        KategoriSurat::firstOrCreate(['id_kategori' => 1], ['nama_kategori' => 'Pendidikan dan Pengajaran', 'kode_kategori' => 'PP.04']);
        JenisSurat::firstOrCreate(['id_jenis_surat' => 1], ['kode_jenis' => 'SK', 'nama_jenis' => 'Surat Keputusan', 'kategori_id' => 1]);
    }

    public function test_format_nomor_default_template_generates_standard_number(): void
    {
        $rektorat = Unit::create(['id_unit' => 1, 'nama_unit' => 'Rektorat', 'kode_unit' => 'REK', 'level' => 'rektorat', 'status' => 'aktif']);
        $rektor = User::create([
            'id_user' => 10,
            'nama' => 'Prof. Dr. Rektor',
            'username' => 'rektor',
            'password' => bcrypt('password'),
            'id_role' => 4,
            'id_unit' => 1,
            'kode_jabatan' => 'R',
            'status' => 'aktif',
        ]);

        $defaultTemplate = '{sifat_kode}-{nomor4}/Un.30/{kode_jabatan}/{kode_arsip}/{bulan}/{tahun}';
        FormatNomor::create([
            'id_unit' => 1,
            'id_jenis_surat' => 1,
            'kategori_id' => null,
            'format_nomor' => $defaultTemplate,
            'contoh' => 'B-0001/Un.30/R/PP.04/'.date('m/Y'),
            'nomor_terakhir' => 0,
            'aktif' => 1,
        ]);

        $surat = SuratKeluar::create([
            'id_surat_keluar' => 100,
            'id_unit' => 1,
            'jenis_surat_id' => 1,
            'kategori_id' => 1,
            'perihal' => 'SK Uji Coba Default',
            'tujuan' => 'Internal',
            'sifat' => 'biasa',
            'status' => 'disetujui',
            'tanggal_draft' => date('Y-m-d'),
            'dibuat_oleh' => $rektor->id_user,
        ]);

        $nomor = ArsitaService::generateNomorSurat($surat->id_surat_keluar, $surat->id_unit, $surat->jenis_surat_id, null, $surat->kategori_id);

        $expectedBulan = date('m');
        $expectedTahun = date('Y');
        $this->assertEquals("B-0001/Un.30/R/PP.04/{$expectedBulan}/{$expectedTahun}", $nomor);
    }

    public function test_format_nomor_validation_rejects_missing_nomor_token(): void
    {
        $unit = Unit::create(['id_unit' => 2, 'nama_unit' => 'FITK', 'kode_unit' => 'FITK', 'level' => 'fakultas', 'status' => 'aktif']);
        $admin = User::create([
            'id_user' => 20,
            'nama' => 'Admin Rektorat',
            'username' => 'admin_rek',
            'password' => bcrypt('password'),
            'id_role' => 1,
            'id_unit' => 1,
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($admin)->post(route('pengaturan.format-nomor.store'), [
            'id_unit' => 2,
            'id_jenis_surat' => 1,
            'format_nomor' => '{sifat_kode}/Un.30/{kode_jabatan}/{kode_arsip}/{tahun}', // tanpa {nomor} atau {nomor4}
        ]);

        $response->assertSessionHasErrors('format_nomor');
    }

    public function test_unit_creation_automatically_seeds_default_format_nomor(): void
    {
        $admin = User::create([
            'id_user' => 30,
            'nama' => 'Admin Rektorat',
            'username' => 'admin_rek2',
            'password' => bcrypt('password'),
            'id_role' => 1,
            'id_unit' => 1,
            'status' => 'aktif',
        ]);

        $this->actingAs($admin)->post(route('pengaturan.unit.store'), [
            'nama_unit' => 'Prodi Baru Teknologi Informasi',
            'kode_unit' => 'TI-S1',
            'level' => 'prodi',
            'status' => 'aktif',
        ]);

        $newUnit = Unit::where('kode_unit', 'TI-S1')->first();
        $this->assertNotNull($newUnit);

        $formats = FormatNomor::where('id_unit', $newUnit->id_unit)->get();
        $this->assertNotEmpty($formats);
        $this->assertEquals('{sifat_kode}-{nomor4}/Un.30/{kode_jabatan}/{kode_arsip}/{bulan}/{tahun}', $formats->first()->format_nomor);
        $this->assertEquals(0, $formats->first()->nomor_terakhir);
    }
}
