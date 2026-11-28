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

class LacakDisposisiTuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_staf_tu_unit_pengaju_bisa_melacak_disposisi_sedangkan_tu_unit_lain_ditolak_403()
    {
        $roleTu = Role::where('nama_role', 'staff_tu')->first();
        $rolePimpinan = Role::where('nama_role', 'pimpinan')->first();

        $unitPengaju = Unit::create(['nama_unit' => 'Biro Akademik', 'kode_unit' => 'BAA', 'level' => 'biro']);
        $unitTujuan = Unit::create(['nama_unit' => 'Fakultas Hukum', 'kode_unit' => 'FH', 'level' => 'fakultas']);

        $tuPengaju = User::create([
            'nama_lengkap' => 'Staff TU BAA',
            'username' => 'tu_baa',
            'password' => bcrypt('password'),
            'id_role' => $roleTu->id_role,
            'id_unit' => $unitPengaju->id_unit,
        ]);

        $pimpinanPengaju = User::create([
            'nama_lengkap' => 'Kepala BAA',
            'username' => 'kepala_baa',
            'password' => bcrypt('password'),
            'id_role' => $rolePimpinan->id_role,
            'id_unit' => $unitPengaju->id_unit,
        ]);

        $tuTujuan = User::create([
            'nama_lengkap' => 'Staff TU FH',
            'username' => 'tu_fh',
            'password' => bcrypt('password'),
            'id_role' => $roleTu->id_role,
            'id_unit' => $unitTujuan->id_unit,
        ]);

        $pimpinanTujuan = User::create([
            'nama_lengkap' => 'Dekan FH',
            'username' => 'dekan_fh',
            'password' => bcrypt('password'),
            'id_role' => $rolePimpinan->id_role,
            'id_unit' => $unitTujuan->id_unit,
        ]);

        // Buat surat masuk awal di BAA
        $suratMasuk = SuratMasuk::create([
            'no_surat_asal' => 'TEST/BAA/001',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_terima' => now()->toDateString(),
            'asal_surat' => 'Rektorat',
            'perihal' => 'Pengajuan Kuota Mahasiswa',
            'id_unit' => $unitPengaju->id_unit,
            'status_arsip' => 'didisposisikan',
        ]);

        // Pimpinan BAA menerbitkan Disposisi ke Fakultas Hukum
        $disposisi = Disposisi::create([
            'id_surat_masuk' => $suratMasuk->id_surat_masuk,
            'dari_user_id' => $pimpinanPengaju->id_user,
            'tanggal_kirim' => now(),
            'sifat' => 'Biasa',
            'instruksi' => 'Mohon tindak lanjuti data kuota',
        ]);

        $dt = DisposisiTujuan::create([
            'id_disposisi' => $disposisi->id_disposisi,
            'tujuan_tipe' => 'unit',
            'ke_unit_id' => $unitTujuan->id_unit,
            'status' => 'dikirim',
        ]);

        // 1. Pimpinan Pengaju mengakses Lacak Disposisi: 200 OK
        $responsePimpinan = $this->actingAs($pimpinanPengaju)->get(route('disposisi.lacak', $disposisi->id_disposisi));
        $responsePimpinan->assertStatus(200);
        $responsePimpinan->assertSee('Pelacakan Alur Disposisi');

        // 2. Staf TU dari Unit Pengaju (BAA) mengakses Lacak Disposisi: 200 OK
        $responseTuPengaju = $this->actingAs($tuPengaju)->get(route('disposisi.lacak', $disposisi->id_disposisi));
        $responseTuPengaju->assertStatus(200);
        $responseTuPengaju->assertSee('Pelacakan Alur Disposisi');

        // Menggunakan parameter id_disposisi_tujuan juga bisa
        $responseTuPengajuDt = $this->actingAs($tuPengaju)->get(route('disposisi.lacak', $dt->id_disposisi_tujuan));
        $responseTuPengajuDt->assertStatus(200);

        // 3. Staf TU unit tujuan (FH) mengakses Lacak Disposisi: 403 Forbidden
        $responseTuTujuan = $this->actingAs($tuTujuan)->get(route('disposisi.lacak', $disposisi->id_disposisi));
        $responseTuTujuan->assertStatus(403);
        $responseTuTujuan->assertSee('Akses ditolak. Pelacakan alur disposisi hanya dapat diakses oleh pimpinan pengaju dan staf TU dari unit kerja pengaju awal.');

        // 4. Pimpinan unit tujuan (FH) mengakses Lacak Disposisi: 403 Forbidden
        $responsePimTujuan = $this->actingAs($pimpinanTujuan)->get(route('disposisi.lacak', $disposisi->id_disposisi));
        $responsePimTujuan->assertStatus(403);
    }
}
