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

class TombolPersetujuanGiliranTest extends TestCase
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

    public function test_tombol_persetujuan_hanya_tampil_saat_giliran_aktif(): void
    {
        PengaturanSurat::updateOrCreate(
            ['id_unit' => 1, 'key' => 'paraf_berjenjang_aktif'],
            ['value' => '1', 'group' => 'umum']
        );

        $tuRektorat = User::where('username', 'staff_rektorat')->firstOrFail();
        $kabiro = User::where('username', 'kepala_biro')->firstOrFail();
        $wr1 = User::where('username', 'warek1')->firstOrFail();
        $rektor = User::where('username', 'rektor')->firstOrFail();
        $jenis = JenisSurat::firstOrFail();

        $this->actingAs($tuRektorat)->post(route('surat-keluar.store'), [
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Dekan',
            'perihal' => 'Uji Tombol Giliran',
            'isi_surat' => 'Isi surat.',
            'tanggal_draft' => now()->toDateString(),
            'penandatangan_user_id' => $rektor->id_user,
            'wakil_rektor_user_id' => $wr1->id_user,
            'submit_action' => 'ajukan',
        ]);

        $surat = SuratKeluar::latest('id_surat_keluar')->firstOrFail();
        $accKabiro = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->where('tahap_ke', 1)->firstOrFail();
        $kabiro = User::findOrFail($accKabiro->user_id_tujuan);
        $accWr1 = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->where('user_id_tujuan', $wr1->id_user)->firstOrFail();

        // 1. Giliran Kabiro: tombol tampil untuk Kabiro, tidak untuk WR1
        $this->actingAs($kabiro)->get(route('persetujuan.show', $accKabiro->id_acc))
            ->assertOk()
            ->assertSee('Paraf &amp; Teruskan (ACC)', false);

        $this->actingAs($wr1)->get(route('persetujuan.show', $accWr1->id_acc))
            ->assertOk()
            ->assertDontSee('Paraf &amp; Teruskan (ACC)', false)
            ->assertSee('Belum Giliran Anda');

        // 2. Kabiro ACC, lalu WR1 tolak -> kembali ke TU (revisi)
        $this->actingAs($kabiro)->post(route('persetujuan.proses', $surat->id_surat_keluar), ['aksi' => 'setuju'])->assertRedirect();
        $this->actingAs($wr1)->post(route('persetujuan.proses', $surat->id_surat_keluar), ['aksi' => 'tolak', 'catatan_penolakan' => 'Revisi'])->assertRedirect();

        // Kabiro buka lagi /persetujuan/{id}: tidak ada tombol aksi, ada keterangan baca-saja
        $this->actingAs($kabiro)->get(route('persetujuan.show', $accKabiro->id_acc))
            ->assertOk()
            ->assertDontSee('Paraf &amp; Teruskan (ACC)', false)
            ->assertSee('Surat ini tidak sedang menunggu persetujuan Anda.');

        // 3. TU revisi & ajukan ulang -> tombol muncul lagi untuk Kabiro di tahap baru
        $this->actingAs($tuRektorat)->put(route('surat-keluar.update', $surat->id_surat_keluar), [
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'sifat' => 'biasa',
            'tujuan' => 'Yth. Dekan',
            'perihal' => 'Uji Tombol Giliran (Revisi)',
            'isi_surat' => 'Isi diperbaiki.',
            'tanggal_draft' => now()->toDateString(),
            'penandatangan_user_id' => $rektor->id_user,
            'wakil_rektor_user_id' => $wr1->id_user,
        ])->assertRedirect();

        $this->actingAs($tuRektorat)->post(route('surat-keluar.ajukan', $surat->id_surat_keluar))->assertRedirect();

        $accKabiroBaru = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)
            ->where('user_id_tujuan', $kabiro->id_user)
            ->where('status', 'menunggu')
            ->latest('id_acc')
            ->firstOrFail();

        $this->actingAs($kabiro)->get(route('persetujuan.show', $accKabiroBaru->id_acc))
            ->assertOk()
            ->assertSee('Paraf &amp; Teruskan (ACC)', false);
    }
}
