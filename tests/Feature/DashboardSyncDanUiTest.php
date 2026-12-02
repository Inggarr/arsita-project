<?php

namespace Tests\Feature;

use App\Models\KategoriSurat;
use App\Models\Role;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardSyncDanUiTest extends TestCase
{
    use RefreshDatabase;

    private function seedBase(): array
    {
        $roleAdmin = Role::firstOrCreate(['id_role' => 1], ['nama_role' => 'admin_rektorat']);
        $roleTu = Role::firstOrCreate(['id_role' => 3], ['nama_role' => 'staff_tu']);
        $rolePimpinan = Role::firstOrCreate(['id_role' => 4], ['nama_role' => 'pimpinan']);

        $unitRektorat = Unit::firstOrCreate(
            ['kode_unit' => 'REK'],
            ['nama_unit' => 'Rektorat', 'level' => 'rektorat']
        );
        $unitFak = Unit::firstOrCreate(
            ['kode_unit' => 'Fak.01'],
            ['nama_unit' => 'FITK', 'level' => 'fakultas']
        );

        $kategori = KategoriSurat::firstOrCreate(['nama_kategori' => 'Umum']);

        return compact('roleAdmin', 'roleTu', 'rolePimpinan', 'unitRektorat', 'unitFak', 'kategori');
    }

    public function test_dashboard_semua_role_dapat_dibuka_dan_teks_terhapus_tidak_muncul(): void
    {
        $base = $this->seedBase();

        $admin = User::factory()->create(['id_role' => $base['roleAdmin']->id_role, 'id_unit' => $base['unitRektorat']->id_unit, 'status' => 'aktif']);
        $tu = User::factory()->create(['id_role' => $base['roleTu']->id_role, 'id_unit' => $base['unitFak']->id_unit, 'status' => 'aktif']);
        $pimpinanFak = User::factory()->create(['id_role' => $base['rolePimpinan']->id_role, 'id_unit' => $base['unitFak']->id_unit, 'status' => 'aktif']);
        $pimpinanRek = User::factory()->create(['id_role' => $base['rolePimpinan']->id_role, 'id_unit' => $base['unitRektorat']->id_unit, 'status' => 'aktif']);

        foreach ([$admin, $tu, $pimpinanFak, $pimpinanRek] as $u) {
            $res = $this->actingAs($u)->get(route('dashboard'));
            $res->assertStatus(200);
            $res->assertDontSee('Digital Office &amp; Disposisi', false);
            $res->assertDontSee('Digital Office & Disposisi', false);
            $res->assertDontSee('Server Terhubung', false);
            $res->assertDontSee('Sistem Aktif &amp; Terverifikasi BSrE', false);
            $res->assertDontSee('Sistem Aktif & Terverifikasi BSrE', false);
        }
    }

    public function test_dashboard_wakil_dekan_fakultas_sinkron_dengan_surat_masuk_aktif(): void
    {
        $base = $this->seedBase();

        $tu = User::factory()->create(['id_role' => $base['roleTu']->id_role, 'id_unit' => $base['unitFak']->id_unit, 'status' => 'aktif']);
        $wadek = User::factory()->create(['id_role' => $base['rolePimpinan']->id_role, 'id_unit' => $base['unitFak']->id_unit, 'status' => 'aktif']);

        SuratMasuk::create([
            'no_surat_asal' => '001/SM/FITK/2026',
            'asal_surat' => 'Dinas Pendidikan',
            'perihal' => 'Undangan Rapat Koordinasi',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_terima' => now()->toDateString(),
            'kategori_id' => $base['kategori']->id_kategori,
            'id_unit' => $base['unitFak']->id_unit,
            'dicatat_oleh' => $tu->id_user,
            'status_arsip' => 'belum_ditinjau',
            'sudah_diteruskan_ke_pimpinan' => false,
            'is_tembusan' => false,
        ]);

        $res = $this->actingAs($wadek)->get(route('dashboard'));
        $res->assertStatus(200);
        $res->assertViewHas('totalSuratMasuk', 1);
        $res->assertSee('Undangan Rapat Koordinasi');
        $res->assertSee('Semua (1)');
    }

    public function test_tidak_ada_emoji_di_view_cetak_dan_pdf(): void
    {
        $cetakFiles = glob(resource_path('views/**/*cetak*.blade.php')) ?: [];
        $pdfFiles = glob(resource_path('views/**/*pdf*.blade.php')) ?: [];
        $files = array_unique(array_merge($cetakFiles, $pdfFiles));

        $pattern = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE00}-\x{FE0F}]/u';

        foreach ($files as $file) {
            $content = file_get_contents($file);
            $this->assertDoesNotMatchRegularExpression($pattern, $content, "Emoji ditemukan di {$file}");
        }
    }
}
