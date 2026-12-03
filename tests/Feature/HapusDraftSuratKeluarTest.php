<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SuratKeluar;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HapusDraftSuratKeluarTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(int $idUnit, int $idRole, string $nama): User
    {
        return User::create([
            'username' => 'user_'.uniqid(),
            'nama' => $nama,
            'email' => uniqid().'@uinssc.ac.id',
            'password' => bcrypt('password'),
            'id_role' => $idRole,
            'id_unit' => $idUnit,
            'status' => 'aktif',
        ]);
    }

    public function test_staf_tu_dapat_melihat_tombol_dan_menghapus_draft_miliknya(): void
    {
        Role::query()->forceCreate(['id_role' => 3, 'nama_role' => 'staff_tu', 'deskripsi' => 'Staff TU']);
        Role::query()->forceCreate(['id_role' => 4, 'nama_role' => 'pimpinan', 'deskripsi' => 'Pimpinan']);
        $unitA = Unit::create(['nama_unit' => 'FITK', 'kode_unit' => 'FITK', 'level' => 'fakultas', 'status' => 'aktif']);
        $unitB = Unit::create(['nama_unit' => 'FUA', 'kode_unit' => 'FUA', 'level' => 'fakultas', 'status' => 'aktif']);

        $tuA = $this->makeUser($unitA->id_unit, 3, 'TU FITK');
        $tuB = $this->makeUser($unitB->id_unit, 3, 'TU FUA');
        $pimA = $this->makeUser($unitA->id_unit, 4, 'Dekan FITK');

        $draft = SuratKeluar::create([
            'id_unit' => $unitA->id_unit,
            'dibuat_oleh' => $tuA->id_user,
            'perihal' => 'Draft Uji Hapus',
            'sifat' => 'Biasa',
            'tujuan' => 'Unit Lain',
            'tanggal_draft' => '2026-12-03',
            'status_surat' => 'draft',
        ]);

        // Halaman detail menampilkan tombol Hapus Draft
        $this->actingAs($tuA)->get(route('surat-keluar.show', $draft->id_surat_keluar))
            ->assertOk()
            ->assertSee('Hapus Draft');

        // Unit lain & peran lain ditolak
        $this->actingAs($tuB)->delete(route('surat-keluar.destroy', $draft->id_surat_keluar))->assertStatus(403);
        $this->actingAs($pimA)->delete(route('surat-keluar.destroy', $draft->id_surat_keluar))->assertStatus(403);

        // Staf TU pemilik berhasil menghapus draft
        $this->actingAs($tuA)->delete(route('surat-keluar.destroy', $draft->id_surat_keluar))
            ->assertRedirect(route('surat-keluar.index'))
            ->assertSessionHas('success', 'Surat keluar berhasil dihapus.');

        $this->assertDatabaseMissing('surat_keluar', ['id_surat_keluar' => $draft->id_surat_keluar]);
    }

    public function test_surat_non_draft_tidak_dapat_dihapus(): void
    {
        Role::query()->forceCreate(['id_role' => 3, 'nama_role' => 'staff_tu', 'deskripsi' => 'Staff TU']);
        $unit = Unit::create(['nama_unit' => 'FITK', 'kode_unit' => 'FITK', 'level' => 'fakultas', 'status' => 'aktif']);
        $tu = $this->makeUser($unit->id_unit, 3, 'TU FITK');

        $nonDraft = SuratKeluar::create([
            'id_unit' => $unit->id_unit,
            'dibuat_oleh' => $tu->id_user,
            'perihal' => 'Surat Menunggu ACC',
            'sifat' => 'Biasa',
            'tujuan' => 'Unit Lain',
            'tanggal_draft' => '2026-12-03',
            'status_surat' => 'menunggu_acc',
        ]);

        $this->actingAs($tu)->delete(route('surat-keluar.destroy', $nonDraft->id_surat_keluar))
            ->assertStatus(403);

        $this->assertDatabaseHas('surat_keluar', ['id_surat_keluar' => $nonDraft->id_surat_keluar]);
    }
}
