<?php

namespace Tests\Feature;

use App\Models\PengaturanSurat;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KotaDanTanggalSuratTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(['nama_role' => $roleName], ['deskripsi' => $roleName]);

        return User::factory()->create(['id_role' => $role->id_role]);
    }

    public function test_resolusi_mode_tanggal_surat_otomatis_global_dan_per_unit(): void
    {
        $unit = Unit::create([
            'nama_unit' => 'Fakultas Test',
            'kode_unit' => 'FT',
            'level' => 'fakultas',
            'status' => 'aktif',
        ]);

        // Default global hidup
        $this->assertTrue(PengaturanSurat::isTanggalSuratOtomatis($unit->id_unit));

        // Global mati, unit ikut global -> false
        PengaturanSurat::set('tanggal_surat_otomatis', '0', 'umum', null);
        $this->assertFalse(PengaturanSurat::isTanggalSuratOtomatis($unit->id_unit));

        // Unit selalu otomatis mengalahkan global mati -> true
        PengaturanSurat::set('tanggal_surat_mode', 'otomatis', 'umum', $unit->id_unit);
        $this->assertTrue(PengaturanSurat::isTanggalSuratOtomatis($unit->id_unit));

        // Global hidup, unit selalu manual -> false
        PengaturanSurat::set('tanggal_surat_otomatis', '1', 'umum', null);
        PengaturanSurat::set('tanggal_surat_mode', 'manual', 'umum', $unit->id_unit);
        $this->assertFalse(PengaturanSurat::isTanggalSuratOtomatis($unit->id_unit));

        // Unit kembali ikut global -> true
        PengaturanSurat::set('tanggal_surat_mode', 'ikut_global', 'umum', $unit->id_unit);
        $this->assertTrue(PengaturanSurat::isTanggalSuratOtomatis($unit->id_unit));
    }

    public function test_hanya_admin_rektorat_yang_dapat_menyimpan_pengaturan_tanggal_surat(): void
    {
        $admin = $this->userWithRole('admin_rektorat');
        $staff = $this->userWithRole('staff_tu');
        $pimpinan = $this->userWithRole('pimpinan');

        $this->actingAs($staff)
            ->put(route('pengaturan.tanggal-surat.update'), ['tanggal_surat_otomatis' => '0'])
            ->assertStatus(403);

        $this->actingAs($pimpinan)
            ->put(route('pengaturan.tanggal-surat.update'), ['tanggal_surat_otomatis' => '0'])
            ->assertStatus(403);

        $this->actingAs($admin)
            ->put(route('pengaturan.tanggal-surat.update'), ['tanggal_surat_otomatis' => '0'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('0', PengaturanSurat::get('tanggal_surat_otomatis', '1', null));
    }

    public function test_halaman_pengaturan_tanggal_surat_satu_tabel_accordion_dan_tidak_dobel(): void
    {
        $admin = $this->userWithRole('admin_rektorat');
        $rektorat = Unit::create(['nama_unit' => 'Rektorat', 'kode_unit' => 'R', 'level' => 'rektorat', 'status' => 'aktif']);
        $fak = Unit::create(['nama_unit' => 'Fakultas Syariah', 'kode_unit' => 'FS', 'level' => 'fakultas', 'status' => 'aktif']);
        $prodi = Unit::create(['nama_unit' => 'Prodi Hukum', 'kode_unit' => 'PH', 'level' => 'prodi', 'id_parent' => $fak->id_unit, 'status' => 'aktif']);

        $response = $this->actingAs($admin)->get(route('pengaturan.index', ['tab' => 'tanggal-surat']));
        $response->assertStatus(200);

        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, 'Pengaturan Tanggal Surat Keluar'));
        $this->assertStringContainsString('id="search-tanggal-unit"', $html);
        $this->assertStringContainsString('id="tanggal-unit-empty"', $html);
        $this->assertStringContainsString($rektorat->nama_unit, $html);
        $this->assertStringContainsString($fak->nama_unit, $html);
        $this->assertStringContainsString($prodi->nama_unit, $html);
    }

    public function test_end_to_end_mode_unit_berlaku_di_form_buat_surat_keluar(): void
    {
        $unit = Unit::create(['nama_unit' => 'Fakultas Ekonomi', 'kode_unit' => 'FE', 'level' => 'fakultas', 'status' => 'aktif']);
        $staffRole = Role::firstOrCreate(['nama_role' => 'staff_tu'], ['deskripsi' => 'Staff TU']);
        $staff = User::factory()->create(['id_role' => $staffRole->id_role, 'id_unit' => $unit->id_unit]);

        // Set unit menjadi manual
        PengaturanSurat::set('tanggal_surat_mode', 'manual', 'umum', $unit->id_unit);
        $resManual = $this->actingAs($staff)->get(route('surat-keluar.create'));
        $resManual->assertStatus(200);
        $resManual->assertSee('name="tanggal_draft"', false);

        // Set unit menjadi otomatis
        PengaturanSurat::set('tanggal_surat_mode', 'otomatis', 'umum', $unit->id_unit);
        $resAuto = $this->actingAs($staff)->get(route('surat-keluar.create'));
        $resAuto->assertStatus(200);
        $resAuto->assertSee('Ditetapkan otomatis saat surat disetujui final');
        $resAuto->assertDontSee('name="tanggal_draft"', false);
    }
}
