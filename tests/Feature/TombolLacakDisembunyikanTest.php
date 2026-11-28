<?php

namespace Tests\Feature;

use App\Models\Disposisi;
use App\Models\DisposisiTujuan;
use App\Models\Role;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TombolLacakDisembunyikanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_tombol_lacak_disembunyikan_bagi_yang_tidak_berhak()
    {
        $roleTu = Role::where('nama_role', 'staff_tu')->first();
        $rolePimpinan = Role::where('nama_role', 'pimpinan')->first();

        $unitPengaju = Unit::create(['nama_unit' => 'Biro Akademik', 'kode_unit' => 'BAA', 'level' => 'biro']);
        $unitPerantara = Unit::create(['nama_unit' => 'Fakultas Tarbiyah', 'kode_unit' => 'FTIK', 'level' => 'fakultas']);

        $tuPengaju = User::create([
            'nama' => 'Staff TU BAA',
            'username' => 'tu_baa_user',
            'password' => bcrypt('password'),
            'id_role' => $roleTu->id_role,
            'id_unit' => $unitPengaju->id_unit,
        ]);

        $pimpinanPengaju = User::create([
            'nama' => 'Kepala BAA',
            'username' => 'kepala_baa_user',
            'password' => bcrypt('password'),
            'id_role' => $rolePimpinan->id_role,
            'id_unit' => $unitPengaju->id_unit,
        ]);

        $tuPerantara = User::create([
            'nama' => 'Staff TU FTIK',
            'username' => 'tu_ftik_user',
            'password' => bcrypt('password'),
            'id_role' => $roleTu->id_role,
            'id_unit' => $unitPerantara->id_unit,
        ]);

        $pimpinanPerantara = User::create([
            'nama' => 'Dekan FTIK',
            'username' => 'dekan_ftik_user',
            'password' => bcrypt('password'),
            'id_role' => $rolePimpinan->id_role,
            'id_unit' => $unitPerantara->id_unit,
        ]);

        $suratMasuk = SuratMasuk::create([
            'no_surat_asal' => 'TEST/BAA/TRACK/001',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_terima' => now()->toDateString(),
            'asal_surat' => 'Rektorat',
            'perihal' => 'Monitoring Perkuliahan',
            'id_unit' => $unitPengaju->id_unit,
            'status_arsip' => 'didisposisikan',
        ]);

        $disposisi = Disposisi::create([
            'id_surat_masuk' => $suratMasuk->id_surat_masuk,
            'dari_user_id' => $pimpinanPengaju->id_user,
            'tanggal_kirim' => now(),
            'sifat' => 'Biasa',
            'instruksi' => 'Mohon cek jadwal',
        ]);

        $dt = DisposisiTujuan::create([
            'id_disposisi' => $disposisi->id_disposisi,
            'tujuan_tipe' => 'unit',
            'ke_unit_id' => $unitPerantara->id_unit,
            'status' => 'dikirim',
        ]);

        // 1. Pimpinan Pengaju & TU Pengaju MELIHAT tombol Lacak di riwayat dan detail
        $this->actingAs($pimpinanPengaju)->get(route('disposisi.riwayat'))->assertSee('Lacak');
        $this->actingAs($pimpinanPengaju)->get(route('disposisi.show', $dt->id_disposisi_tujuan))->assertSee('Lacak Alur Disposisi');

        // TU Pengaju melihat tombol Lacak di detail
        $this->actingAs($tuPengaju)->get(route('disposisi.show', $dt->id_disposisi_tujuan))->assertSee('Lacak Alur Disposisi');

        // 2. Pejabat perantara & TU perantara TIDAK MELIHAT tombol Lacak di detail disposisi
        $this->actingAs($pimpinanPerantara)->get(route('disposisi.show', $dt->id_disposisi_tujuan))->assertDontSee('Lacak Alur Disposisi');
        $this->actingAs($tuPerantara)->get(route('disposisi.show', $dt->id_disposisi_tujuan))->assertDontSee('Lacak Alur Disposisi');
    }
}
