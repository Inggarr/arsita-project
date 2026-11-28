<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusBacaPerPenerimaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_status_baca_bersifat_independen_per_penerima()
    {
        $roleTu = Role::where('nama_role', 'staff_tu')->first();
        $rolePimpinan = Role::where('nama_role', 'pimpinan')->first();

        $unit = Unit::create(['nama_unit' => 'Fakultas Teknik', 'kode_unit' => 'FT', 'level' => 'fakultas']);

        $tuUser = User::create([
            'nama_lengkap' => 'Staff TU FT',
            'username' => 'tu_ft',
            'password' => bcrypt('password'),
            'id_role' => $roleTu->id_role,
            'id_unit' => $unit->id_unit,
        ]);

        $dekanUser = User::create([
            'nama_lengkap' => 'Dekan FT',
            'username' => 'dekan_ft',
            'password' => bcrypt('password'),
            'id_role' => $rolePimpinan->id_role,
            'id_unit' => $unit->id_unit,
        ]);

        $wadekUser = User::create([
            'nama_lengkap' => 'Wadek FT',
            'username' => 'wadek_ft',
            'password' => bcrypt('password'),
            'id_role' => $rolePimpinan->id_role,
            'id_unit' => $unit->id_unit,
        ]);

        // Buat surat masuk untuk Fakultas Teknik
        $surat = SuratMasuk::create([
            'no_surat_asal' => 'TEST/001/SM',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_terima' => now()->toDateString(),
            'asal_surat' => 'Kementerian',
            'perihal' => 'Undangan Sosialisasi',
            'id_unit' => $unit->id_unit,
            'status_arsip' => 'belum_ditinjau',
        ]);

        // 1. Awalnya belum dibaca oleh siapa pun
        $this->assertFalse($surat->sudahDibacaOleh($tuUser));
        $this->assertFalse($surat->sudahDibacaOleh($dekanUser));
        $this->assertFalse($surat->sudahDibacaOleh($wadekUser));

        // 2. Akses index (daftar) tidak boleh menandai sudah dibaca
        $response = $this->actingAs($tuUser)->get(route('surat-masuk.index'));
        $response->assertStatus(200);
        $response->assertSee('Belum Dibaca');
        $this->assertFalse($surat->fresh()->sudahDibacaOleh($tuUser));

        // 3. TU membuka detail surat masuk
        $responseShowTu = $this->actingAs($tuUser)->get(route('surat-masuk.show', $surat->id_surat_masuk));
        $responseShowTu->assertStatus(200);

        // Status TU harus sudah dibaca
        $this->assertTrue($surat->fresh()->sudahDibacaOleh($tuUser));
        // Status pimpinan Dekan & Wadek TETAP belum dibaca
        $this->assertFalse($surat->fresh()->sudahDibacaOleh($dekanUser));
        $this->assertFalse($surat->fresh()->sudahDibacaOleh($wadekUser));

        // Tampilan di index TU sekarang "Sudah Dibaca"
        $this->actingAs($tuUser)->get(route('surat-masuk.index'))
            ->assertSee('Sudah Dibaca');

        // Tampilan di index Dekan masih "Belum Dibaca"
        $this->actingAs($dekanUser)->get(route('surat-masuk.index'))
            ->assertSee('Belum Dibaca');

        // 4. Dekan membuka detail surat masuk
        $this->actingAs($dekanUser)->get(route('surat-masuk.show', $surat->id_surat_masuk));
        $this->assertTrue($surat->fresh()->sudahDibacaOleh($dekanUser));
        // Wadek tetap belum dibaca
        $this->assertFalse($surat->fresh()->sudahDibacaOleh($wadekUser));

        // 5. Wadek membuka detail surat masuk
        $this->actingAs($wadekUser)->get(route('surat-masuk.show', $surat->id_surat_masuk));
        $this->assertTrue($surat->fresh()->sudahDibacaOleh($wadekUser));
    }
}
