<?php

namespace App\Http\Controllers;

use App\Models\AccSuratKeluar;
use App\Models\DisposisiTujuan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if ($user->isAdminRektorat()) {
            return $this->adminDashboard();
        }
        $isRektorat = $user->isAdminRektorat() || ($user->unit && $user->unit->level === 'rektorat');
        $role = $user->role ? $user->role->nama_role : '';

        // Statistik
        $queryMasuk = SuratMasuk::query();
        $queryKeluar = SuratKeluar::query();

        if (! $isRektorat && $user->id_unit) {
            $queryMasuk->where('id_unit', $user->id_unit);
            $queryKeluar->where('id_unit', $user->id_unit);
        }

        $unitPunyaStaffTu = $user->id_unit
            ? User::where('id_unit', $user->id_unit)->where('id_role', 3)->exists()
            : false;

        // Disposisi masuk tidak ditampilkan di menu Surat Masuk
        $queryMasuk->whereNull('asal_disposisi_id');

        if ($user->isPimpinan()) {
            if ($unitPunyaStaffTu) {
                $queryMasuk->where('sudah_diteruskan_ke_pimpinan', true)
                    ->where(function ($q) use ($user) {
                        $q->whereNull('diteruskan_ke_user_id')
                            ->orWhere('diteruskan_ke_user_id', $user->id_user);
                    });
            }
        }

        $totalSuratMasuk = (clone $queryMasuk)->count();
        $suratMasukPerluTinjau = (clone $queryMasuk)->where('status_arsip', 'belum_ditinjau')->count();
        $totalSuratKeluar = (clone $queryKeluar)->count();

        // Scope filter disposisi
        $disposisiScope = function ($q) use ($user, $unitPunyaStaffTu) {
            $q->where('ke_user_id', $user->id_user);
            if ($user->id_unit) {
                if ($user->isStaffTu()) {
                    // Staff TU hanya memantau disposisi unit yang belum diteruskan
                    $q->orWhere(function ($sub) use ($user) {
                        $sub->where('tujuan_tipe', 'unit')
                            ->where('ke_unit_id', $user->id_unit)
                            ->whereHas('suratMasukUnit', function ($sm) use ($user) {
                                $sm->where('id_unit', $user->id_unit)
                                    ->where('sudah_diteruskan_ke_pimpinan', false);
                            });
                    });
                } elseif ($user->isPimpinan() && $unitPunyaStaffTu) {
                    $q->orWhere(function ($sub) use ($user) {
                        $sub->where('tujuan_tipe', 'unit')
                            ->where('ke_unit_id', $user->id_unit)
                            ->whereHas('suratMasukUnit', function ($sm) use ($user) {
                                $sm->where('id_unit', $user->id_unit)
                                    ->where('sudah_diteruskan_ke_pimpinan', true)
                                    ->where(function ($filterPim) use ($user) {
                                        $filterPim->whereNull('diteruskan_ke_user_id')
                                            ->orWhere('diteruskan_ke_user_id', $user->id_user);
                                    })
                                    ->whereDoesntHave('disposisi', function ($disp) use ($user) {
                                        $disp->where('dari_user_id', $user->id_user);
                                    });
                            });
                    });
                } elseif ($user->isPimpinan() && ! $unitPunyaStaffTu) {
                    $q->orWhere(function ($sub) use ($user) {
                        $sub->where('tujuan_tipe', 'unit')
                            ->where('ke_unit_id', $user->id_unit)
                            ->whereHas('suratMasukUnit', function ($sm) use ($user) {
                                $sm->where('id_unit', $user->id_unit)
                                    ->whereDoesntHave('disposisi', function ($disp) use ($user) {
                                        $disp->where('dari_user_id', $user->id_user);
                                    });
                            });
                    });
                } else {
                    $q->orWhere(function ($sub) use ($user) {
                        $sub->where('tujuan_tipe', 'unit')->where('ke_unit_id', $user->id_unit);
                    });
                }
            }
        };

        // Disposisi menunggu tindak lanjut
        $disposisiMenunggu = DisposisiTujuan::where($disposisiScope)
            ->whereIn('status', ['belum_diproses', 'diproses'])
            ->count();

        // Jumlah surat keluar menunggu ACC: gunakan sumber tunggal ArsitaService::hitungNotifikasi agar sinkron dengan sidebar & lonceng
        $notifSummary = \App\Services\ArsitaService::hitungNotifikasi($user);
        if (in_array($role, ['pimpinan', 'admin_rektorat'])) {
            $suratKeluarMenungguAcc = $notifSummary['persetujuan_acc'];
        } else {
            $suratKeluarMenungguAcc = (clone $queryKeluar)->where('status_surat', 'menunggu_acc')->count();
        }

        // Daftar ACC yang menunggu untuk pimpinan / admin rektorat (sinkron dengan giliran aktif)
        $pendingAccList = collect();
        if (in_array($role, ['pimpinan', 'admin_rektorat'])) {
            $accQuery = AccSuratKeluar::with(['suratKeluar.unit', 'suratKeluar.jenisSurat', 'suratKeluar.pembuat'])
                ->where('status', 'menunggu')
                ->whereHas('suratKeluar', function ($sk) {
                    $sk->where('status_surat', 'menunggu_acc');
                });

            if (! $user->isAdminRektorat()) {
                $accQuery->where(function ($q) use ($user) {
                    $q->where('user_id_tujuan', $user->id_user)
                        ->orWhere('disetujui_oleh', $user->id_user)
                        ->orWhere(function ($sub) use ($user) {
                            $sub->whereNull('user_id_tujuan')
                                ->whereNull('disetujui_oleh')
                                ->whereHas('suratKeluar', function ($sk) use ($user) {
                                    $sk->where('id_unit', $user->id_unit);
                                });
                        });
                });
            }

            $pendingAccList = $accQuery->latest('id_acc')->get()->filter(function ($acc) {
                if ($acc->user_id_tujuan) {
                    $minTahap = AccSuratKeluar::where('id_surat_keluar', $acc->id_surat_keluar)
                        ->where('status', 'menunggu')
                        ->min('tahap_ke');

                    return (int) $acc->tahap_ke === (int) $minTahap;
                }

                return true;
            })->take(5);
        }

        // Data terbaru
        $recentSuratMasuk = (clone $queryMasuk)->with(['kategori', 'unit'])->latest('id_surat_masuk')->limit(5)->get();
        $recentSuratKeluar = (clone $queryKeluar)->with(['kategori', 'unit', 'nomorSurat'])->latest('id_surat_keluar')->limit(5)->get();

        // Tugas disposisi aktif user
        $activeDisposisi = DisposisiTujuan::with(['disposisi.suratMasuk', 'disposisi.pengirim'])
            ->where($disposisiScope)
            ->where('status', '!=', 'diarsipkan')
            ->latest('id_disposisi_tujuan')
            ->limit(5)
            ->get();

        return view('dashboard.index', compact(
            'user',
            'totalSuratMasuk',
            'suratMasukPerluTinjau',
            'totalSuratKeluar',
            'suratKeluarMenungguAcc',
            'disposisiMenunggu',
            'recentSuratMasuk',
            'recentSuratKeluar',
            'activeDisposisi',
            'pendingAccList'
        ));
    }

    private function adminDashboard()
    {
        $unitPerLevel = \App\Models\Unit::selectRaw('level, count(*) as total')
            ->groupBy('level')
            ->pluck('total', 'level');
        $totalUnit = $unitPerLevel->sum();

        $userPerStatus = User::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $totalPengguna = $userPerStatus->sum();
        $penggunaAktif = (int) ($userPerStatus['aktif'] ?? 0);
        $penggunaNonaktif = (int) ($userPerStatus['nonaktif'] ?? 0);

        $userPerRole = User::join('roles', 'users.id_role', '=', 'roles.id_role')
            ->selectRaw('roles.nama_role, count(*) as total')
            ->groupBy('roles.nama_role')
            ->pluck('total', 'nama_role');

        $unitTanpaPimpinan = \App\Models\Unit::whereDoesntHave('users', function ($q) {
            $q->where('id_role', 4)->where('status', 'aktif');
        })->orderBy('nama_unit')->get(['id_unit', 'nama_unit', 'level']);

        $smPerStatus = SuratMasuk::selectRaw('status_arsip, count(*) as total')
            ->groupBy('status_arsip')
            ->pluck('total', 'status_arsip');
        $totalSuratMasuk = $smPerStatus->sum();

        $skPerStatus = SuratKeluar::selectRaw('status_surat, count(*) as total')
            ->groupBy('status_surat')
            ->pluck('total', 'status_surat');
        $totalSuratKeluar = $skPerStatus->sum();

        $dispPerStatus = DisposisiTujuan::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $totalDisposisi = $dispPerStatus->sum();

        $startDate = now()->subMonths(11)->startOfMonth()->toDateString();
        $smDates = SuratMasuk::whereDate('tanggal_terima', '>=', $startDate)->pluck('tanggal_terima');
        $skDates = SuratKeluar::whereDate('tanggal_draft', '>=', $startDate)->pluck('tanggal_draft');
        $dispDates = \App\Models\Disposisi::whereDate('tanggal_kirim', '>=', $startDate)->pluck('tanggal_kirim');

        $smByMonth = $smDates->groupBy(fn ($d) => \Carbon\Carbon::parse($d)->format('Y-m'))->map->count();
        $skByMonth = $skDates->groupBy(fn ($d) => \Carbon\Carbon::parse($d)->format('Y-m'))->map->count();
        $dispByMonth = $dispDates->groupBy(fn ($d) => \Carbon\Carbon::parse($d)->format('Y-m'))->map->count();

        $trenBulanan = [];
        for ($i = 11; $i >= 0; $i--) {
            $dt = now()->subMonths($i);
            $ym = $dt->format('Y-m');
            $trenBulanan[] = [
                'bulan' => $dt->translatedFormat('M Y'),
                'sm' => (int) ($smByMonth[$ym] ?? 0),
                'sk' => (int) ($skByMonth[$ym] ?? 0),
                'disp' => (int) ($dispByMonth[$ym] ?? 0),
            ];
        }

        return view('dashboard.admin', compact(
            'unitPerLevel',
            'totalUnit',
            'totalPengguna',
            'penggunaAktif',
            'penggunaNonaktif',
            'userPerRole',
            'unitTanpaPimpinan',
            'smPerStatus',
            'totalSuratMasuk',
            'skPerStatus',
            'totalSuratKeluar',
            'dispPerStatus',
            'totalDisposisi',
            'trenBulanan'
        ));
    }
}
