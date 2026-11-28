<?php

namespace Tests\Feature;

use App\Models\Disposisi;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KodeJabatanAndUnitsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisposisiTanpaTembusanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(KodeJabatanAndUnitsSeeder::class);
    }

    /**
     * Uji bahwa tampilan form disposisi tidak lagi memuat input tembusan_unit_ids.
     */
    public function test_form_create_disposisi_tidak_memuat_input_tembusan(): void
    {
        $rektor = User::where('id_role', 4)->where('id_unit', 1)->first();
        $jenis = JenisSurat::first();
        $kategori = KategoriSurat::first();

        $suratMasuk = SuratMasuk::create([
            'no_surat_asal' => 'TEST/001/SM',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_terima' => now()->toDateString(),
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Surat Uji Disposisi',
            'kategori_id' => $kategori->id_kategori,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'id_unit' => 1,
            'status_arsip' => 'belum_ditinjau',
            'dibaca_pada' => now(),
            'dicatat_oleh' => $rektor->id_user,
        ]);

        $response = $this->actingAs($rektor)->get(route('disposisi.create', ['surat_masuk_id' => $suratMasuk->id_surat_masuk]));
        $response->assertStatus(200);
        $response->assertDontSee('name="tembusan_unit_ids[]"', false);
        $response->assertDontSee('Tembusan Disposisi ke Unit Lain', false);
    }

    /**
     * Uji bahwa request pengiriman disposisi yang membawa tembusan ditolak backend (403).
     */
    public function test_disposisi_dengan_tembusan_ditolak_backend_403(): void
    {
        $rektor = User::where('id_role', 4)->where('id_unit', 1)->first();
        $jenis = JenisSurat::first();
        $kategori = KategoriSurat::first();

        $suratMasuk = SuratMasuk::create([
            'no_surat_asal' => 'TEST/002/SM',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_terima' => now()->toDateString(),
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Surat Uji Disposisi Tembusan Ditolak',
            'kategori_id' => $kategori->id_kategori,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'id_unit' => 1,
            'status_arsip' => 'belum_ditinjau',
            'dibaca_pada' => now(),
            'dicatat_oleh' => $rektor->id_user,
        ]);

        $subUnit = Unit::where('id_parent', 1)->first();

        // Kirim request dengan tembusan_unit_ids
        $response = $this->actingAs($rektor)->post(route('disposisi.store'), [
            'id_surat_masuk' => $suratMasuk->id_surat_masuk,
            'instruksi' => 'Tolong ditindaklanjuti segera.',
            'sifat' => 'biasa',
            'tujuan_tipe' => 'unit',
            'ke_unit_ids' => [$subUnit->id_unit],
            'tembusan_unit_ids' => [$subUnit->id_unit],
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('disposisi', [
            'id_surat_masuk' => $suratMasuk->id_surat_masuk,
        ]);

        // Kirim request dengan field tembusan (string)
        $response2 = $this->actingAs($rektor)->post(route('disposisi.store'), [
            'id_surat_masuk' => $suratMasuk->id_surat_masuk,
            'instruksi' => 'Tolong ditindaklanjuti segera.',
            'sifat' => 'biasa',
            'tujuan_tipe' => 'unit',
            'ke_unit_ids' => [$subUnit->id_unit],
            'tembusan' => 'Nama Unit Lain',
        ]);

        $response2->assertStatus(403);
    }

    /**
     * Uji bahwa pengiriman disposisi normal tanpa tembusan berhasil disimpan dengan tembusan_unit_ids bernilai null.
     */
    public function test_disposisi_normal_berhasil_tanpa_tembusan(): void
    {
        $rektor = User::where('id_role', 4)->where('id_unit', 1)->first();
        $jenis = JenisSurat::first();
        $kategori = KategoriSurat::first();

        $suratMasuk = SuratMasuk::create([
            'no_surat_asal' => 'TEST/003/SM',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_terima' => now()->toDateString(),
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Surat Uji Disposisi Berhasil',
            'kategori_id' => $kategori->id_kategori,
            'jenis_surat_id' => $jenis->id_jenis_surat,
            'id_unit' => 1,
            'status_arsip' => 'belum_ditinjau',
            'dibaca_pada' => now(),
            'dicatat_oleh' => $rektor->id_user,
        ]);

        $subUnit = Unit::where('id_parent', 1)->first();

        $response = $this->actingAs($rektor)->post(route('disposisi.store'), [
            'id_surat_masuk' => $suratMasuk->id_surat_masuk,
            'instruksi' => 'Segera koordinasikan dengan tim terkait.',
            'sifat' => 'segera',
            'tujuan_tipe' => 'unit',
            'ke_unit_ids' => [$subUnit->id_unit],
        ]);

        $response->assertRedirect(route('surat-masuk.show', $suratMasuk->id_surat_masuk));

        $this->assertDatabaseHas('disposisi', [
            'id_surat_masuk' => $suratMasuk->id_surat_masuk,
            'instruksi' => 'Segera koordinasikan dengan tim terkait.',
            'tembusan_unit_ids' => null,
        ]);

        // Tidak boleh ada surat masuk tembusan yang tercipta
        $this->assertDatabaseMissing('surat_masuk', [
            'is_tembusan' => true,
            'asal_surat' => $suratMasuk->asal_surat.' (Tembusan via Rektorat)',
        ]);
    }
}
