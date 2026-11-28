<?php

namespace Tests\Feature;

use App\Models\Disposisi;
use App\Models\DisposisiTujuan;
use App\Models\KategoriSurat;
use App\Models\JenisSurat;
use App\Models\Role;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRektoratMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private User $adminRektorat;
    private User $staffTu;
    private User $pimpinan;
    private Unit $unit;
    private SuratMasuk $suratMasuk;
    private SuratKeluar $suratKeluar;
    private DisposisiTujuan $disposisiTujuan;

    protected function setUp(): void
    {
        parent::setUp();

        $roleAdmin = Role::firstOrCreate(['id_role' => 1], ['nama_role' => 'admin_rektorat']);
        $roleStaff = Role::firstOrCreate(['id_role' => 3], ['nama_role' => 'staff_tu']);
        $rolePim = Role::firstOrCreate(['id_role' => 4], ['nama_role' => 'pimpinan']);

        $this->unit = Unit::create([
            'nama_unit' => 'Fakultas Teknik',
            'kode_unit' => 'FT',
            'level' => 'fakultas',
            'status' => 'aktif',
        ]);

        $this->adminRektorat = User::create([
            'nama' => 'Admin Rektorat',
            'username' => 'admin_rek',
            'password' => bcrypt('password'),
            'id_role' => $roleAdmin->id_role,
            'id_unit' => $this->unit->id_unit,
            'status' => 'aktif',
        ]);

        $this->staffTu = User::create([
            'nama' => 'Staff TU',
            'username' => 'staff_tu_ft',
            'password' => bcrypt('password'),
            'id_role' => $roleStaff->id_role,
            'id_unit' => $this->unit->id_unit,
            'status' => 'aktif',
        ]);

        $this->pimpinan = User::create([
            'nama' => 'Dekan FT',
            'username' => 'dekan_ft',
            'password' => bcrypt('password'),
            'id_role' => $rolePim->id_role,
            'id_unit' => $this->unit->id_unit,
            'status' => 'aktif',
        ]);

        $kat = KategoriSurat::create(['nama_kategori' => 'Umum', 'kode_kategori' => 'UM']);
        $jenis = JenisSurat::create(['nama_jenis' => 'Surat Biasa', 'kode_jenis' => 'B', 'kategori_id' => $kat->id_kategori]);

        $this->suratMasuk = SuratMasuk::create([
            'no_surat_asal' => '001/EXT/2026',
            'tanggal_surat' => now()->toDateString(),
            'tanggal_terima' => now()->toDateString(),
            'asal_surat' => 'Instansi Luar',
            'perihal' => 'Undangan Rapat',
            'id_unit' => $this->unit->id_unit,
            'id_kategori' => $kat->id_kategori,
            'id_jenis_surat' => $jenis->id_jenis_surat,
            'status_arsip' => 'belum_ditinjau',
            'dicatat_oleh' => $this->staffTu->id_user,
        ]);

        $this->suratKeluar = SuratKeluar::create([
            'tanggal_surat' => now()->toDateString(),
            'tujuan' => 'Luar Kampus',
            'perihal' => 'Balasan Undangan',
            'isi_surat' => '<p>Isi surat</p>',
            'id_unit' => $this->unit->id_unit,
            'id_kategori' => $kat->id_kategori,
            'id_jenis_surat' => $jenis->id_jenis_surat,
            'status_surat' => 'draft',
            'dibuat_oleh' => $this->staffTu->id_user,
        ]);

        $disp = Disposisi::create([
            'id_surat_masuk' => $this->suratMasuk->id_surat_masuk,
            'dari_user_id' => $this->pimpinan->id_user,
            'instruksi' => 'Tindak lanjuti',
            'sifat' => 'biasa',
            'tanggal_disposisi' => now()->toDateString(),
        ]);

        $this->disposisiTujuan = DisposisiTujuan::create([
            'id_disposisi' => $disp->id_disposisi,
            'tujuan_tipe' => 'user',
            'ke_user_id' => $this->staffTu->id_user,
            'status' => 'belum_diproses',
        ]);
    }

    public function test_admin_rektorat_mendapat_403_pada_semua_aksi_persuratan_tahap_1(): void
    {
        $this->actingAs($this->adminRektorat);

        // Surat Masuk
        $this->get(route('surat-masuk.create'))->assertStatus(403);
        $this->post(route('surat-masuk.store'), [])->assertStatus(403);
        $this->get(route('surat-masuk.edit', $this->suratMasuk->id_surat_masuk))->assertStatus(403);
        $this->put(route('surat-masuk.update', $this->suratMasuk->id_surat_masuk), [])->assertStatus(403);
        $this->delete(route('surat-masuk.destroy', $this->suratMasuk->id_surat_masuk))->assertStatus(403);
        $this->post(route('surat-masuk.arsipkan', $this->suratMasuk->id_surat_masuk))->assertStatus(403);
        $this->post(route('surat-masuk.teruskan-pimpinan', $this->suratMasuk->id_surat_masuk))->assertStatus(403);

        // Surat Keluar
        $this->get(route('surat-keluar.create'))->assertStatus(403);
        $this->post(route('surat-keluar.store'), [])->assertStatus(403);
        $this->get(route('surat-keluar.edit', $this->suratKeluar->id_surat_keluar))->assertStatus(403);
        $this->put(route('surat-keluar.update', $this->suratKeluar->id_surat_keluar), [])->assertStatus(403);
        $this->delete(route('surat-keluar.destroy', $this->suratKeluar->id_surat_keluar))->assertStatus(403);
        $this->post(route('surat-keluar.ajukan', $this->suratKeluar->id_surat_keluar))->assertStatus(403);
        $this->post(route('surat-keluar.arsipkan', $this->suratKeluar->id_surat_keluar))->assertStatus(403);
        $this->get(route('surat-keluar.cetak', $this->suratKeluar->id_surat_keluar))->assertStatus(403);
        $this->delete(route('surat-keluar.lampiran.destroy', [$this->suratKeluar->id_surat_keluar, 1]))->assertStatus(403);

        // Persetujuan (seluruh route persetujuan.* ditutup untuk admin_rektorat)
        $this->get(route('persetujuan.index'))->assertStatus(403);
        $this->get(route('persetujuan.show', $this->suratKeluar->id_surat_keluar))->assertStatus(403);
        $this->post(route('persetujuan.proses', $this->suratKeluar->id_surat_keluar), ['aksi' => 'setuju'])->assertStatus(403);

        // Disposisi
        $this->get(route('disposisi.create', $this->suratMasuk->id_surat_masuk))->assertStatus(403);
        $this->post(route('disposisi.store'), [])->assertStatus(403);
        $this->post(route('disposisi.arsipkan', $this->disposisiTujuan->id_disposisi_tujuan))->assertStatus(403);
        $this->post(route('disposisi.kembalikan-arsip', $this->disposisiTujuan->id_disposisi_tujuan))->assertStatus(403);
        $this->post(route('disposisi.tindak-lanjut', $this->disposisiTujuan->id_disposisi_tujuan), [])->assertStatus(403);

        // Arsip (arsip.index & hapus ditutup untuk admin_rektorat)
        $this->get(route('arsip.index'))->assertStatus(403);
        $this->delete(route('arsip.disposisi.hapus', 1))->assertStatus(403);
        $this->delete(route('arsip.disposisi.hapus-bulk'), ['ids' => [1]])->assertStatus(403);
    }

    public function test_admin_rektorat_tetap_bisa_monitoring_pengguna_dan_pengaturan(): void
    {
        $this->actingAs($this->adminRektorat);

        $this->get(route('dashboard'))->assertStatus(200)->assertSee('Dashboard Monitoring ARSITA');
        $this->get(route('surat-masuk.index'))->assertRedirect(route('admin.pantau.surat-masuk'));
        $this->get(route('surat-masuk.show', $this->suratMasuk->id_surat_masuk))
            ->assertStatus(200)
            ->assertSee(route('admin.pantau.surat-masuk.unit', $this->unit->id_unit));
        $this->get(route('surat-keluar.index'))->assertRedirect(route('admin.pantau.surat-keluar'));
        $this->get(route('surat-keluar.show', $this->suratKeluar->id_surat_keluar))
            ->assertStatus(200)
            ->assertSee(route('admin.pantau.surat-keluar.unit', $this->unit->id_unit));
        $this->get(route('disposisi.index'))->assertRedirect(route('admin.pantau.disposisi'));
        $this->get(route('disposisi.show', $this->disposisiTujuan->id_disposisi_tujuan))
            ->assertStatus(200)
            ->assertSee(route('admin.pantau.disposisi.unit', $this->unit->id_unit));
        $this->get(route('pengguna.index'))->assertStatus(200);
        $this->get(route('pengguna.index', ['q' => 'Fakultas Teknik']))->assertStatus(200)->assertSee('Staff TU');
        $this->get(route('pengguna.index', ['q' => 'ZZZ_TIDAK_ADA']))->assertStatus(200)->assertSee('Tidak ada hasil');
        $this->get(route('unit-organisasi.index'))->assertStatus(200)->assertSee('Fakultas Teknik');
        $this->get(route('pengaturan.index'))->assertStatus(200)->assertDontSee('tab-btn-unit-organisasi');
        $this->get(route('pengaturan.index', ['tab' => 'format-nomor', 'q_format' => 'ZZZ_TIDAK_ADA']))->assertStatus(200)->assertSee('Tidak ada hasil');
        $this->get(route('laporan.index', ['jenis' => 'semua']))->assertStatus(200);
        $this->get(route('laporan.index', ['jenis' => 'surat_masuk']))->assertStatus(200);
        $this->get(route('laporan.index', ['jenis' => 'surat_keluar']))->assertStatus(200);
        $this->get(route('laporan.index', ['jenis' => 'disposisi']))->assertStatus(200);
        $this->get(route('laporan.pdf'))->assertStatus(200);
    }

    public function test_halaman_pantau_per_unit_hanya_untuk_admin_rektorat(): void
    {
        $this->actingAs($this->staffTu)
            ->get(route('admin.pantau.surat-masuk'))
            ->assertStatus(403);

        $this->actingAs($this->pimpinan)
            ->get(route('admin.pantau.disposisi'))
            ->assertStatus(403);

        $this->actingAs($this->adminRektorat)
            ->get(route('admin.pantau.surat-masuk'))
            ->assertStatus(200)
            ->assertSee('Fakultas Teknik');

        $this->actingAs($this->adminRektorat)
            ->get(route('admin.pantau.surat-masuk.unit', $this->unit->id_unit))
            ->assertStatus(200)
            ->assertSee('Undangan Rapat');

        $this->actingAs($this->adminRektorat)
            ->get(route('admin.pantau.surat-keluar'))
            ->assertStatus(200)
            ->assertSee('Fakultas Teknik');

        $this->actingAs($this->adminRektorat)
            ->get(route('admin.pantau.surat-keluar.unit', $this->unit->id_unit))
            ->assertStatus(200)
            ->assertSee('Balasan Undangan');

        $this->actingAs($this->adminRektorat)
            ->get(route('admin.pantau.disposisi'))
            ->assertStatus(200)
            ->assertSee('Fakultas Teknik');

        $this->actingAs($this->adminRektorat)
            ->get(route('admin.pantau.disposisi.unit', $this->unit->id_unit))
            ->assertStatus(200);

        // Unit Organisasi hanya untuk admin_rektorat, 403 untuk staff_tu & pimpinan
        $this->actingAs($this->staffTu)->get(route('unit-organisasi.index'))->assertStatus(403);
        $this->actingAs($this->pimpinan)->get(route('unit-organisasi.index'))->assertStatus(403);

        // Staff TU tetap bisa akses Pengaturan & master.format-nomor serta tombol kembali ke route lama
        $this->actingAs($this->staffTu)->get(route('pengaturan.index'))->assertStatus(200);
        $this->actingAs($this->staffTu)->get(route('master.format-nomor'))->assertStatus(200);
        $this->actingAs($this->staffTu)
            ->get(route('surat-masuk.show', $this->suratMasuk->id_surat_masuk))
            ->assertStatus(200)
            ->assertSee(route('surat-masuk.index'));
    }
}
