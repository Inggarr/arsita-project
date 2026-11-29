<?php

namespace Tests\Feature;

use App\Models\AccSuratKeluar;
use App\Models\JenisSurat;
use App\Models\PengaturanSurat;
use App\Models\SuratKeluar;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KodeJabatanAndUnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BugPersetujuanDanVisibilitasSuratKeluarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(KodeJabatanAndUnitsSeeder::class);

        foreach (['uploads/tanda_tangan', 'uploads/paraf'] as $dir) {
            $path = public_path($dir);
            if (! File::isDirectory($path)) {
                File::makeDirectory($path, 0755, true);
            }
            File::put($path.'/dummy.png', 'dummy');
        }
        User::where('id_role', 4)->update([
            'tanda_tangan' => 'dummy.png',
            'paraf' => 'dummy.png',
        ]);
    }

    public function test_rektorat_satu_baris_per_tahap_dan_peserta_rantai_melihat_surat_selesai(): void
    {
        PengaturanSurat::updateOrCreate(
            ['id_unit' => 1, 'key' => 'paraf_berjenjang_aktif'],
            ['value' => '1', 'group' => 'umum']
        );

        $tuRektorat = User::where('username', 'staff_rektorat')->firstOrFail();
        $wr1 = User::where('username', 'warek1')->firstOrFail();
        $rektor = User::where('username', 'rektor')->firstOrFail();
        $dekanFitk = User::where('username', 'dekan')->firstOrFail();
        $jenis = JenisSurat::firstOrFail();

        $this->actingAs($tuRektorat)->post(route('surat-keluar.store'), [
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Dekan',
            'perihal' => 'Uji Rantai & Visibilitas',
            'isi_surat' => 'Isi surat resmi.',
            'tanggal_draft' => now()->toDateString(),
            'penandatangan_user_id' => $rektor->id_user,
            'wakil_rektor_user_id' => $wr1->id_user,
            'submit_action' => 'ajukan',
        ])->assertRedirect();

        $surat = SuratKeluar::latest('id_surat_keluar')->firstOrFail();

        // Tepat 1 baris per tahap (3 tahap)
        $this->assertEquals(3, AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->count());

        $accKabiro = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->where('tahap_ke', 1)->firstOrFail();
        $kabiro = User::findOrFail($accKabiro->user_id_tujuan);

        // Sebelum selesai, Kabiro (unit Biro AUAK) tidak melihat surat di menu Surat Keluar
        $this->actingAs($kabiro)->get(route('surat-keluar.index'))->assertDontSee('Uji Rantai &amp; Visibilitas', false);

        // Kabiro & WR1 ACC
        $this->actingAs($kabiro)->post(route('persetujuan.proses', $surat->id_surat_keluar), ['aksi' => 'setuju'])->assertRedirect();
        $this->actingAs($wr1)->post(route('persetujuan.proses', $surat->id_surat_keluar), ['aksi' => 'setuju'])->assertRedirect();

        // Daftar Persetujuan Rektor menampilkan surat 1 kali
        $resRektorIndex = $this->actingAs($rektor)->get(route('persetujuan.index'));
        $resRektorIndex->assertOk();
        $this->assertEquals(1, substr_count($resRektorIndex->getContent(), 'Uji Rantai &amp; Visibilitas'));

        // Rektor ACC 1 kali -> nomor terbit & status disetujui
        $this->actingAs($rektor)->post(route('persetujuan.proses', $surat->id_surat_keluar), ['aksi' => 'setuju'])->assertRedirect();
        $surat->refresh();
        $this->assertEquals('disetujui', $surat->status_surat);
        $this->assertNotNull($surat->nomorSurat);

        // Setelah selesai, Kabiro & WR1 melihat surat di Surat Keluar, bisa show & cetak, tapi 403 untuk edit/hapus
        $this->actingAs($kabiro)->get(route('surat-keluar.index'))->assertSee('Uji Rantai &amp; Visibilitas', false);
        $this->actingAs($kabiro)->get(route('surat-keluar.show', $surat->id_surat_keluar))->assertOk();
        $this->actingAs($kabiro)->get(route('surat-keluar.cetak', $surat->id_surat_keluar))->assertOk();
        $this->actingAs($kabiro)->get(route('surat-keluar.edit', $surat->id_surat_keluar))->assertStatus(403);
        $this->actingAs($kabiro)->delete(route('surat-keluar.destroy', $surat->id_surat_keluar))->assertStatus(403);

        // Pejabat di luar rantai (Dekan FITK) tetap mendapat 403
        $this->actingAs($dekanFitk)->get(route('surat-keluar.show', $surat->id_surat_keluar))->assertStatus(403);
    }
}
