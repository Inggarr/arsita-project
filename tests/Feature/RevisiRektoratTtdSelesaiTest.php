<?php

namespace Tests\Feature;

use App\Models\AccSuratKeluar;
use App\Models\FormatNomor;
use App\Models\JenisSurat;
use App\Models\KategoriSurat;
use App\Models\PengaturanRantaiParaf;
use App\Models\PengaturanSurat;
use App\Models\Role;
use App\Models\SuratKeluar;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RevisiRektoratTtdSelesaiTest extends TestCase
{
    use RefreshDatabase;

    private Unit $rektorat;
    private User $tu;
    private User $kabiro;
    private User $warek1;
    private User $rektor;
    private JenisSurat $jenis;
    private KategoriSurat $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->forceCreate(['id_role' => 3, 'nama_role' => 'staff_tu', 'deskripsi' => 'Staff TU']);
        Role::query()->forceCreate(['id_role' => 4, 'nama_role' => 'pimpinan', 'deskripsi' => 'Pimpinan']);

        $this->rektorat = Unit::create(['nama_unit' => 'Rektorat', 'kode_unit' => 'REK', 'level' => 'rektorat', 'status' => 'aktif']);

        $this->tu = $this->makeUser(3, 'Staf TU Rektorat', null);
        $this->kabiro = $this->makeUser(4, 'Kepala Biro AUPK', 'R.II');
        $this->warek1 = $this->makeUser(4, 'Wakil Rektor I', 'R.I.1');
        $this->rektor = $this->makeUser(4, 'Rektor UINSSC', 'R.I');

        PengaturanRantaiParaf::create([
            'id_unit' => $this->rektorat->id_unit,
            'penandatangan_tipe' => 'rektor',
            'urutan' => 1,
            'nama_tahap' => 'Paraf Kabiro',
            'peran_tahap' => 'kabiro',
            'target_user_id' => $this->kabiro->id_user,
        ]);
        PengaturanRantaiParaf::create([
            'id_unit' => $this->rektorat->id_unit,
            'penandatangan_tipe' => 'rektor',
            'urutan' => 2,
            'nama_tahap' => 'Paraf Wakil Rektor Bidang Terkait',
            'peran_tahap' => 'wakil_rektor_bidang',
            'target_user_id' => null,
        ]);
        PengaturanRantaiParaf::create([
            'id_unit' => $this->rektorat->id_unit,
            'penandatangan_tipe' => 'rektor',
            'urutan' => 3,
            'nama_tahap' => 'Tanda Tangan Rektor',
            'peran_tahap' => 'penandatangan',
            'target_user_id' => $this->rektor->id_user,
        ]);

        $this->jenis = JenisSurat::create(['nama_jenis' => 'Surat Tugas', 'kode_jenis' => 'ST']);
        $this->kategori = KategoriSurat::create(['nama_kategori' => 'Akademik', 'kode_kategori' => 'AK']);
        FormatNomor::create([
            'id_unit' => $this->rektorat->id_unit,
            'id_jenis_surat' => $this->jenis->id_jenis_surat,
            'format_nomor' => '{no_urut}/{kode_unit}/{kode_jenis}/{bulan}/{tahun}',
            'nomor_terakhir' => 0,
        ]);
    }

    private function makeUser(int $idRole, string $nama, ?string $kodeJabatan): User
    {
        return User::create([
            'username' => 'u_'.uniqid(),
            'nama' => $nama,
            'email' => uniqid().'@uinssc.ac.id',
            'password' => bcrypt('password'),
            'id_role' => $idRole,
            'id_unit' => $this->rektorat->id_unit,
            'kode_jabatan' => $kodeJabatan,
            'status' => 'aktif',
            'tanda_tangan' => 'ttd_dummy.png',
            'paraf' => 'paraf_dummy.png',
        ]);
    }

    private function createDummySignatureFiles(): void
    {
        $ttdDir = public_path('uploads/tanda_tangan');
        $parafDir = public_path('uploads/paraf');
        if (! is_dir($ttdDir)) {
            mkdir($ttdDir, 0755, true);
        }
        if (! is_dir($parafDir)) {
            mkdir($parafDir, 0755, true);
        }
        file_put_contents($ttdDir.'/ttd_dummy.png', 'dummy');
        file_put_contents($parafDir.'/paraf_dummy.png', 'dummy');
    }

    public function test_siklus_revisi_rektorat_tanda_tangan_rektor_selesai_dan_terbit_nomor(): void
    {
        Mail::fake();
        $this->createDummySignatureFiles();

        $surat = SuratKeluar::create([
            'id_unit' => $this->rektorat->id_unit,
            'dibuat_oleh' => $this->tu->id_user,
            'jenis_surat_id' => $this->jenis->id_jenis_surat,
            'kategori_id' => $this->kategori->id_kategori,
            'perihal' => 'Surat Uji Revisi Rektorat',
            'sifat' => 'Biasa',
            'tujuan' => 'Unit Tujuan',
            'tanggal_draft' => '2026-12-03',
            'status_surat' => 'draft',
            'penandatangan_user_id' => $this->rektor->id_user,
            'user_id_wr' => $this->warek1->id_user,
        ]);

        // Siklus 1: Ajukan -> Kabiro ACC -> Warek 1 Tolak (Revisi)
        $this->actingAs($this->tu)->post(route('surat-keluar.ajukan', $surat->id_surat_keluar))->assertRedirect();

        $acc1 = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->where('tahap_ke', 1)->where('revisi_ke', 0)->firstOrFail();
        $this->actingAs($this->kabiro)->post(route('persetujuan.proses', $surat->id_surat_keluar), ['aksi' => 'setuju'])->assertRedirect();

        $acc2 = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->where('tahap_ke', 2)->where('revisi_ke', 0)->firstOrFail();
        $this->actingAs($this->warek1)->post(route('persetujuan.proses', $surat->id_surat_keluar), [
            'aksi' => 'tolak',
            'catatan_penolakan' => 'Perbaiki redaksi.',
        ])->assertRedirect();

        $this->assertEquals('revisi', $surat->fresh()->status_surat);

        // Staf TU edit dan ajukan ulang (Siklus 2)
        $surat->forceFill(['perihal' => 'Surat Uji Revisi Rektorat (Revisi)', 'sudah_direvisi' => true])->save();
        $this->actingAs($this->tu)->post(route('surat-keluar.ajukan', $surat->id_surat_keluar))->assertRedirect();

        // Pastikan tidak ada baris siklus lama (revisi_ke=0) yang masih berstatus 'menunggu'
        $this->assertEquals(
            0,
            AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->where('revisi_ke', 0)->where('status', 'menunggu')->count()
        );

        // Siklus 2: Kabiro ACC -> Warek 1 ACC -> Rektor Tanda Tangan
        $acc2_1 = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->where('tahap_ke', 1)->where('revisi_ke', 1)->firstOrFail();
        $this->actingAs($this->kabiro)->post(route('persetujuan.proses', $surat->id_surat_keluar), ['aksi' => 'setuju'])->assertRedirect();

        $acc2_2 = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->where('tahap_ke', 2)->where('revisi_ke', 1)->firstOrFail();
        $this->actingAs($this->warek1)->post(route('persetujuan.proses', $surat->id_surat_keluar), ['aksi' => 'setuju'])->assertRedirect();

        $acc2_3 = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->where('tahap_ke', 3)->where('revisi_ke', 1)->firstOrFail();
        $this->actingAs($this->rektor)->post(route('persetujuan.proses', $surat->id_surat_keluar), ['aksi' => 'setuju'])->assertRedirect();

        // Verifikasi surat final, nomor terbit, tidak ada baris menunggu tersisa, hilang dari daftar Persetujuan Rektor
        $surat->refresh();
        $this->assertEquals('disetujui', $surat->status_surat);
        $this->assertNotNull($surat->nomorSurat);
        $this->assertEquals(0, AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->where('status', 'menunggu')->count());

        $this->actingAs($this->rektor)->get(route('persetujuan.index'))
            ->assertOk()
            ->assertDontSee('Tinjau Surat');
    }

    public function test_jalur_tanpa_revisi_rektorat_tetap_selesai_normal(): void
    {
        Mail::fake();
        $this->createDummySignatureFiles();

        $surat = SuratKeluar::create([
            'id_unit' => $this->rektorat->id_unit,
            'dibuat_oleh' => $this->tu->id_user,
            'jenis_surat_id' => $this->jenis->id_jenis_surat,
            'kategori_id' => $this->kategori->id_kategori,
            'perihal' => 'Surat Normal Tanpa Revisi',
            'sifat' => 'Biasa',
            'tujuan' => 'Unit Tujuan',
            'tanggal_draft' => '2026-12-03',
            'status_surat' => 'draft',
            'penandatangan_user_id' => $this->rektor->id_user,
            'user_id_wr' => $this->warek1->id_user,
        ]);

        $this->actingAs($this->tu)->post(route('surat-keluar.ajukan', $surat->id_surat_keluar))->assertRedirect();

        foreach ([1 => $this->kabiro, 2 => $this->warek1, 3 => $this->rektor] as $tahap => $user) {
            $acc = AccSuratKeluar::where('id_surat_keluar', $surat->id_surat_keluar)->where('tahap_ke', $tahap)->where('revisi_ke', 0)->firstOrFail();
            $this->actingAs($user)->post(route('persetujuan.proses', $surat->id_surat_keluar), ['aksi' => 'setuju'])->assertRedirect();
        }

        $surat->refresh();
        $this->assertEquals('disetujui', $surat->status_surat);
        $this->assertNotNull($surat->nomorSurat);
    }
}
