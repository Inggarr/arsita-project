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

class SuratAsliAlurDisposisiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_seluruh_pihak_dalam_rantai_disposisi_dapat_melihat_surat_asli_dan_pihak_luar_ditolak()
    {
        $roleTu = Role::where('nama_role', 'staff_tu')->first();
        $rolePimpinan = Role::where('nama_role', 'pimpinan')->first();

        // Unit Pengaju: Prodi MTK
        $unitFakultas = Unit::create(['nama_unit' => 'Fakultas Tarbiyah', 'kode_unit' => 'FTK', 'level' => 'fakultas']);
        $unitMtk = Unit::create(['nama_unit' => 'Prodi Matematika', 'kode_unit' => 'MTK', 'level' => 'prodi', 'id_parent' => $unitFakultas->id_unit]);
        $unitPai = Unit::create(['nama_unit' => 'Prodi PAI', 'kode_unit' => 'PAI', 'level' => 'prodi', 'id_parent' => $unitFakultas->id_unit]);
        $unitLain = Unit::create(['nama_unit' => 'Fakultas Syariah', 'kode_unit' => 'FS', 'level' => 'fakultas']);

        $kaprodiMtk = User::create([
            'nama' => 'Kaprodi MTK',
            'username' => 'kaprodi_mtk',
            'password' => bcrypt('password'),
            'id_role' => $rolePimpinan->id_role,
            'id_unit' => $unitMtk->id_unit,
        ]);

        $tuFakultas = User::create([
            'nama' => 'Staff TU FTK',
            'username' => 'tu_ftk',
            'password' => bcrypt('password'),
            'id_role' => $roleTu->id_role,
            'id_unit' => $unitFakultas->id_unit,
        ]);

        $dekanFakultas = User::create([
            'nama' => 'Dekan FTK',
            'username' => 'dekan_ftk',
            'password' => bcrypt('password'),
            'id_role' => $rolePimpinan->id_role,
            'id_unit' => $unitFakultas->id_unit,
        ]);

        $tuPai = User::create([
            'nama' => 'Staff TU PAI',
            'username' => 'tu_pai_custom',
            'password' => bcrypt('password'),
            'id_role' => $roleTu->id_role,
            'id_unit' => $unitPai->id_unit,
        ]);

        $kaprodiPai = User::create([
            'nama' => 'Kaprodi PAI',
            'username' => 'kaprodi_pai_custom',
            'password' => bcrypt('password'),
            'id_role' => $rolePimpinan->id_role,
            'id_unit' => $unitPai->id_unit,
        ]);

        $userLuar = User::create([
            'nama' => 'Dekan Syariah',
            'username' => 'dekan_fs_lain',
            'password' => bcrypt('password'),
            'id_role' => $rolePimpinan->id_role,
            'id_unit' => $unitLain->id_unit,
        ]);

        // 1. Surat Masuk awal di Prodi MTK
        $suratMasukMtk = SuratMasuk::create([
            'no_surat_asal' => 'SURAT/MTK/001',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_terima' => now()->toDateString(),
            'asal_surat' => 'Lembaga Olimpiade',
            'perihal' => 'Pengajuan Disposisi Kerjasama Olimpiade PAI',
            'id_unit' => $unitMtk->id_unit,
            'status_arsip' => 'didisposisikan',
            'file_surat' => 'test_surat.pdf',
        ]);

        // Kaprodi MTK mendisposisikan ke Fakultas Tarbiyah
        $dispMtk = Disposisi::create([
            'id_surat_masuk' => $suratMasukMtk->id_surat_masuk,
            'dari_user_id' => $kaprodiMtk->id_user,
            'tanggal_kirim' => now(),
            'sifat' => 'Biasa',
            'instruksi' => 'Mohon disposisikan ke Prodi PAI',
        ]);
        $dtKeFakultas = DisposisiTujuan::create([
            'id_disposisi' => $dispMtk->id_disposisi,
            'tujuan_tipe' => 'unit',
            'ke_unit_id' => $unitFakultas->id_unit,
            'status' => 'dikirim',
        ]);

        // Surat Masuk turunan di Fakultas (asal_disposisi_id terpasang)
        $smFakultas = SuratMasuk::create([
            'no_surat_asal' => 'SURAT/MTK/001',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_terima' => now()->toDateString(),
            'asal_surat' => 'Prodi MTK',
            'perihal' => 'Pengajuan Disposisi Kerjasama Olimpiade PAI',
            'id_unit' => $unitFakultas->id_unit,
            'asal_disposisi_id' => $dtKeFakultas->id_disposisi_tujuan,
            'status_arsip' => 'didisposisikan',
            'sudah_diteruskan_ke_pimpinan' => true,
        ]);

        // Dekan Fakultas mendisposisikan ke Prodi PAI
        $dispFakultas = Disposisi::create([
            'id_surat_masuk' => $smFakultas->id_surat_masuk,
            'dari_user_id' => $dekanFakultas->id_user,
            'tanggal_kirim' => now(),
            'sifat' => 'Biasa',
            'instruksi' => 'Harap Prodi PAI tindaklanjuti kegiatan olimpiade',
        ]);
        $dtKePai = DisposisiTujuan::create([
            'id_disposisi' => $dispFakultas->id_disposisi,
            'tujuan_tipe' => 'unit',
            'ke_unit_id' => $unitPai->id_unit,
            'status' => 'dikirim',
        ]);

        // 2. Verifikasi akses "Lihat Detail Surat" via route disposisi.surat:
        // A. TU Fakultas bisa membuka naskah surat asli
        $this->actingAs($tuFakultas)->get(route('disposisi.surat', $dtKeFakultas->id_disposisi_tujuan))
            ->assertStatus(200)
            ->assertSee('Pengajuan Disposisi Kerjasama Olimpiade PAI')
            ->assertDontSee('form action="'.route('surat-masuk.teruskan-pimpinan', 1).'"');

        // B. Dekan Fakultas bisa membuka naskah surat asli
        $this->actingAs($dekanFakultas)->get(route('disposisi.surat', $dtKeFakultas->id_disposisi_tujuan))
            ->assertStatus(200)
            ->assertSee('Pengajuan Disposisi Kerjasama Olimpiade PAI');

        // C. TU PAI bisa membuka naskah surat asli
        $this->actingAs($tuPai)->get(route('disposisi.surat', $dtKePai->id_disposisi_tujuan))
            ->assertStatus(200)
            ->assertSee('Pengajuan Disposisi Kerjasama Olimpiade PAI');

        // D. Kaprodi PAI (penerima akhir) bisa membuka naskah surat asli
        $this->actingAs($kaprodiPai)->get(route('disposisi.surat', $dtKePai->id_disposisi_tujuan))
            ->assertStatus(200)
            ->assertSee('Pengajuan Disposisi Kerjasama Olimpiade PAI');

        // E. User di luar rantai (Fakultas Syariah) DITOLAK 403
        $this->actingAs($userLuar)->get(route('disposisi.surat', $dtKePai->id_disposisi_tujuan))
            ->assertStatus(403);
    }
}
