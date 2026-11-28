<?php

namespace Tests\Feature;

use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArsipGroupingDanResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_pusat_arsip_merender_200_untuk_semua_tab_dan_403_untuk_admin(): void
    {
        $admin = User::where('username', 'admin_rektorat')->firstOrFail();
        $this->actingAs($admin)->get(route('arsip.index'))->assertStatus(403);

        $staffTu = User::where('username', 'staff_fakultas')->firstOrFail();
        foreach (['semua', 'masuk', 'keluar', 'disposisi'] as $tab) {
            $this->actingAs($staffTu)->get(route('arsip.index', ['tipe' => $tab]))->assertOk();
        }
    }

    public function test_pengelompokan_tahun_bulan_fallback_draft_tanpa_tanggal_dan_reset(): void
    {
        $staffTu = User::where('username', 'staff_fakultas')->firstOrFail();

        SuratMasuk::create([
            'no_surat_asal' => 'SM/2026/NOV',
            'tanggal_surat' => '2026-11-15',
            'tanggal_terima' => '2026-11-16',
            'asal_surat' => 'Instansi A',
            'perihal' => 'Surat Masuk Nov 2026',
            'id_unit' => $staffTu->id_unit,
            'status_arsip' => 'diarsipkan',
        ]);

        // Surat keluar lama tanpa tanggal_surat -> fallback tanggal_draft
        SuratKeluar::create([
            'id_unit' => $staffTu->id_unit,
            'tujuan' => 'Tujuan B',
            'perihal' => 'Surat Keluar Okt 2025',
            'tanggal_surat' => null,
            'tanggal_draft' => '2025-10-10',
            'status_surat' => 'diarsipkan',
            'dibuat_oleh' => $staffTu->id_user,
        ]);

        // Surat masuk tanpa tanggal_surat -> masuk Tanpa Tanggal
        SuratMasuk::create([
            'no_surat_asal' => 'SM/TANPA/TGL',
            'tanggal_surat' => null,
            'tanggal_terima' => null,
            'asal_surat' => 'Instansi C',
            'perihal' => 'Surat Tanpa Tanggal',
            'id_unit' => $staffTu->id_unit,
            'status_arsip' => 'diarsipkan',
        ]);

        $res = $this->actingAs($staffTu)->get(route('arsip.index', ['tipe' => 'semua', 'q' => '']));
        $res->assertOk();
        $res->assertSee('2026 (1 surat)');
        $res->assertSee('November (1 surat)');
        $res->assertSee('2025 (1 surat)');
        $res->assertSee('Oktober (1 surat)');
        $res->assertSee('Tanpa Tanggal (1 surat)');

        // Urutan 2026 sebelum 2025, dan 2025 sebelum Tanpa Tanggal
        $content = $res->getContent();
        $this->assertLessThan(strpos($content, '2025 (1 surat)'), strpos($content, '2026 (1 surat)'));
        $this->assertLessThan(strpos($content, 'Tanpa Tanggal (1 surat)'), strpos($content, '2025 (1 surat)'));

        // Tombol Reset mempertahankan tab aktif tanpa parameter filter
        $resKeluar = $this->actingAs($staffTu)->get(route('arsip.index', ['tipe' => 'keluar', 'q' => 'Okt']));
        $resKeluar->assertOk();
        $resKeluar->assertSee('Surat Keluar Okt 2025');
        $resKeluar->assertSee(route('arsip.index', ['tipe' => 'keluar']), false);
    }
}
