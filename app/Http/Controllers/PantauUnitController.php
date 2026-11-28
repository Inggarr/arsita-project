<?php

namespace App\Http\Controllers;

use App\Models\Disposisi;
use App\Models\DisposisiTujuan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Unit;
use Illuminate\Http\Request;

class PantauUnitController extends Controller
{
    private function getFilteredUnits(Request $request)
    {
        $query = Unit::with('parent')->orderBy('nama_unit');

        if ($request->filled('q')) {
            $query->where('nama_unit', 'like', '%' . $request->q . '%');
        }
        if ($request->filled('level')) {
            $query->where('level', $request->level);
        }

        $units = $query->get();
        $levels = Unit::select('level')->distinct()->orderBy('level')->pluck('level');

        return [$units, $levels];
    }

    public function suratMasukUnits(Request $request)
    {
        [$units, $levels] = $this->getFilteredUnits($request);

        $counts = SuratMasuk::selectRaw('id_unit, status_arsip, count(*) as total')
            ->groupBy('id_unit', 'status_arsip')
            ->get()
            ->groupBy('id_unit');

        $rows = $units->map(function ($unit) use ($counts) {
            $unitCounts = ($counts->get($unit->id_unit) ?? collect())->pluck('total', 'status_arsip');
            return [
                'unit' => $unit,
                'total' => $unitCounts->sum(),
                'belum_ditinjau' => (int) ($unitCounts['belum_ditinjau'] ?? 0),
                'diarsipkan' => (int) ($unitCounts['diarsipkan'] ?? 0),
            ];
        });

        return view('pantau_unit.units_sm', compact('rows', 'levels'));
    }

    public function suratMasukDetail(Request $request, int $unit)
    {
        $unitModel = Unit::findOrFail($unit);
        $query = SuratMasuk::where('id_unit', $unitModel->id_unit)->orderByDesc('id_surat_masuk');

        if ($request->filled('status')) {
            $query->where('status_arsip', $request->status);
        }

        $items = $query->paginate(15)->withQueryString();

        return view('pantau_unit.detail_sm', ['unit' => $unitModel, 'items' => $items]);
    }

    public function suratKeluarUnits(Request $request)
    {
        [$units, $levels] = $this->getFilteredUnits($request);

        $counts = SuratKeluar::selectRaw('id_unit, status_surat, count(*) as total')
            ->groupBy('id_unit', 'status_surat')
            ->get()
            ->groupBy('id_unit');

        $rows = $units->map(function ($unit) use ($counts) {
            $unitCounts = ($counts->get($unit->id_unit) ?? collect())->pluck('total', 'status_surat');
            return [
                'unit' => $unit,
                'total' => $unitCounts->sum(),
                'draft' => (int) ($unitCounts['draft'] ?? 0),
                'menunggu_acc' => (int) ($unitCounts['menunggu_acc'] ?? 0),
                'revisi' => (int) ($unitCounts['revisi'] ?? 0),
                'disetujui' => (int) ($unitCounts['disetujui'] ?? 0),
                'terkirim' => (int) ($unitCounts['terkirim'] ?? 0),
                'diarsipkan' => (int) ($unitCounts['diarsipkan'] ?? 0),
            ];
        });

        return view('pantau_unit.units_sk', compact('rows', 'levels'));
    }

    public function suratKeluarDetail(Request $request, int $unit)
    {
        $unitModel = Unit::findOrFail($unit);
        $query = SuratKeluar::with('nomorSurat')->where('id_unit', $unitModel->id_unit)->orderByDesc('id_surat_keluar');

        if ($request->filled('status')) {
            $query->where('status_surat', $request->status);
        }

        $items = $query->paginate(15)->withQueryString();

        return view('pantau_unit.detail_sk', ['unit' => $unitModel, 'items' => $items]);
    }

    public function disposisiUnits(Request $request)
    {
        [$units, $levels] = $this->getFilteredUnits($request);

        $diterbitkan = DisposisiTujuan::join('disposisi', 'disposisi_tujuan.id_disposisi', '=', 'disposisi.id_disposisi')
            ->join('users', 'disposisi.dari_user_id', '=', 'users.id_user')
            ->selectRaw('users.id_unit, disposisi_tujuan.status, count(*) as total')
            ->groupBy('users.id_unit', 'disposisi_tujuan.status')
            ->get()
            ->groupBy('id_unit');

        $diterima = DisposisiTujuan::where('tujuan_tipe', 'unit')
            ->selectRaw('ke_unit_id as id_unit, status, count(*) as total')
            ->groupBy('ke_unit_id', 'status')
            ->get()
            ->groupBy('id_unit');

        $rows = $units->map(function ($unit) use ($diterbitkan, $diterima) {
            $terbit = ($diterbitkan->get($unit->id_unit) ?? collect())->pluck('total', 'status');
            $terima = ($diterima->get($unit->id_unit) ?? collect())->pluck('total', 'status');
            return [
                'unit' => $unit,
                'diterbitkan_total' => $terbit->sum(),
                'diterbitkan_belum' => (int) ($terbit['belum_diproses'] ?? 0),
                'diterbitkan_diproses' => (int) ($terbit['diproses'] ?? 0),
                'diterbitkan_selesai' => (int) ($terbit['selesai'] ?? 0),
                'diterima_total' => $terima->sum(),
                'diterima_belum' => (int) ($terima['belum_diproses'] ?? 0),
                'diterima_diproses' => (int) ($terima['diproses'] ?? 0),
                'diterima_selesai' => (int) ($terima['selesai'] ?? 0),
            ];
        });

        return view('pantau_unit.units_disp', compact('rows', 'levels'));
    }

    public function disposisiDetail(Request $request, int $unit)
    {
        $unitModel = Unit::findOrFail($unit);
        $tab = $request->input('tab', 'diterbitkan');

        if ($tab === 'diterima') {
            $items = DisposisiTujuan::with(['disposisi.suratMasuk', 'disposisi.pengirim'])
                ->where('tujuan_tipe', 'unit')
                ->where('ke_unit_id', $unitModel->id_unit)
                ->orderByDesc('id_disposisi_tujuan')
                ->paginate(15)
                ->withQueryString();
        } else {
            $items = Disposisi::with(['suratMasuk', 'pengirim', 'tujuan'])
                ->whereHas('pengirim', fn ($q) => $q->where('id_unit', $unitModel->id_unit))
                ->orderByDesc('id_disposisi')
                ->paginate(15)
                ->withQueryString();
        }

        return view('pantau_unit.detail_disp', ['unit' => $unitModel, 'tab' => $tab, 'items' => $items]);
    }
}
