<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PenggunaController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $users = User::with(['role', 'unit'])->orderBy('id_unit')->orderBy('id_role')->orderBy('nama')->get();
        $roles = Role::orderBy('id_role', 'asc')->get();
        $units = Unit::where('status', 'aktif')->orderBy('level', 'asc')->orderBy('nama_unit', 'asc')->get();

        $levelOrder = ['rektorat' => 1, 'fakultas' => 2, 'prodi' => 3, 'lembaga' => 4, 'upt' => 5, 'pusat' => 6];

        $allUnits = Unit::orderBy('nama_unit', 'asc')->get()->sortBy(function ($u) use ($levelOrder) {
            return sprintf('%02d-%s', $levelOrder[$u->level] ?? 99, $u->nama_unit);
        })->values();

        $groupedUsers = collect();
        foreach ($allUnits as $unit) {
            $unitUsers = $users->where('id_unit', $unit->id_unit)->values();
            if ($q !== '') {
                $unitUsers = $unitUsers->filter(function ($u) use ($q, $unit) {
                    $needle = mb_strtolower($q);
                    return str_contains(mb_strtolower((string) $u->nama), $needle)
                        || str_contains(mb_strtolower((string) $u->kode_jabatan), $needle)
                        || str_contains(mb_strtolower((string) ($u->role?->nama_role ?? '')), $needle)
                        || str_contains(mb_strtolower((string) $unit->nama_unit), $needle);
                })->values();
            }
            if ($q === '' || $unitUsers->isNotEmpty()) {
                $groupedUsers->push([
                    'unit' => $unit,
                    'label' => $unit->nama_unit,
                    'level' => ucfirst($unit->level),
                    'users' => $unitUsers,
                ]);
            }
        }

        $noUnitUsers = $users->whereNull('id_unit')->values();
        if ($q !== '') {
            $noUnitUsers = $noUnitUsers->filter(function ($u) use ($q) {
                $needle = mb_strtolower($q);
                return str_contains(mb_strtolower((string) $u->nama), $needle)
                    || str_contains(mb_strtolower((string) $u->kode_jabatan), $needle)
                    || str_contains(mb_strtolower((string) ($u->role?->nama_role ?? '')), $needle)
                    || str_contains('tanpa unit', $needle);
            })->values();
        }
        if ($noUnitUsers->isNotEmpty()) {
            $groupedUsers->push([
                'unit' => null,
                'label' => 'Tanpa Unit',
                'level' => '-',
                'users' => $noUnitUsers,
            ]);
        }

        // Peta pimpinan aktif per prodi untuk informasi di UI
        $pimpinanProdiMap = User::where('id_role', 4)
            ->where('status', 'aktif')
            ->whereHas('unit', fn ($q) => $q->where('level', 'prodi'))
            ->get()
            ->keyBy('id_unit');

        return view('pengguna.index', compact('users', 'roles', 'units', 'pimpinanProdiMap', 'groupedUsers', 'q'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:100',
            'kode_jabatan' => 'nullable|string|max:50',
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'nullable|email|unique:users,email',
            'password' => ['required', 'string', Password::min(6)],
            'id_role' => 'required|exists:roles,id_role',
            'id_unit' => 'required|exists:units,id_unit',
            'ganti_pimpinan' => 'nullable|boolean',
        ]);

        $unit = Unit::findOrFail($request->id_unit);
        $rolePimpinan = 4; // id_role untuk pimpinan

        // Validasi: Prodi hanya boleh memiliki 1 pimpinan aktif
        if ((int) $request->id_role === $rolePimpinan && $unit->level === 'prodi') {
            $pimpinanAktif = User::where('id_unit', $unit->id_unit)
                ->where('id_role', $rolePimpinan)
                ->where('status', 'aktif')
                ->first();

            if ($pimpinanAktif) {
                // Jika admin mencentang opsi ganti pimpinan lama
                if ($request->boolean('ganti_pimpinan')) {
                    DB::transaction(function () use ($pimpinanAktif, $request) {
                        // Nonaktifkan pimpinan lama
                        $pimpinanAktif->update(['status' => 'nonaktif']);

                        // Buat pimpinan baru
                        User::create([
                            'nama' => $request->nama,
                            'kode_jabatan' => $request->kode_jabatan ? trim($request->kode_jabatan) : null,
                            'username' => $request->username,
                            'email' => $request->email,
                            'password' => Hash::make($request->password),
                            'id_role' => $request->id_role,
                            'id_unit' => $request->id_unit,
                            'status' => 'aktif',
                        ]);
                    });

                    return back()->with('success', "Pimpinan baru berhasil ditetapkan! Pimpinan sebelumnya ({$pimpinanAktif->nama}) telah dinonaktifkan.");
                }

                return back()->withInput()->with('error', "Prodi {$unit->nama_unit} sudah memiliki pimpinan aktif: <b>{$pimpinanAktif->nama}</b>. Nonaktifkan terlebih dahulu atau centang opsi 'Ganti Pimpinan Lama'.");
            }
        }

        User::create([
            'nama' => $request->nama,
            'kode_jabatan' => $request->kode_jabatan ? trim($request->kode_jabatan) : null,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'id_role' => $request->id_role,
            'id_unit' => $request->id_unit,
            'status' => 'aktif',
        ]);

        return back()->with('success', "Akun pengguna <b>{$request->username}</b> berhasil didaftarkan!");
    }

    public function edit($id)
    {
        $pengguna = User::with(['role', 'unit'])->findOrFail($id);
        $roles = Role::orderBy('id_role', 'asc')->get();
        $units = Unit::where('status', 'aktif')->orderBy('level', 'asc')->orderBy('nama_unit', 'asc')->get();

        $pimpinanProdiMap = User::where('id_role', 4)
            ->where('status', 'aktif')
            ->where('id_user', '!=', $pengguna->id_user)
            ->whereHas('unit', fn ($q) => $q->where('level', 'prodi'))
            ->get()
            ->keyBy('id_unit');

        return view('pengguna.edit', compact('pengguna', 'roles', 'units', 'pimpinanProdiMap'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'nama' => 'required|string|max:100',
            'kode_jabatan' => 'nullable|string|max:50',
            'username' => 'required|string|max:50|unique:users,username,'.$user->id_user.',id_user',
            'email' => 'required|email|unique:users,email,'.$user->id_user.',id_user',
            'password' => ['nullable', 'string', Password::min(6)],
            'id_role' => 'required|exists:roles,id_role',
            'id_unit' => 'required|exists:units,id_unit',
            'status' => 'required|in:aktif,nonaktif',
            'ganti_pimpinan' => 'nullable|boolean',
        ]);

        $unit = Unit::findOrFail($request->id_unit);
        $rolePimpinan = 4;

        // Validasi: Prodi hanya boleh memiliki 1 pimpinan aktif
        if ((int) $request->id_role === $rolePimpinan && $request->status === 'aktif' && $unit->level === 'prodi') {
            $pimpinanAktifLain = User::where('id_unit', $unit->id_unit)
                ->where('id_role', $rolePimpinan)
                ->where('status', 'aktif')
                ->where('id_user', '!=', $user->id_user)
                ->first();

            if ($pimpinanAktifLain) {
                if ($request->boolean('ganti_pimpinan')) {
                    DB::transaction(function () use ($pimpinanAktifLain, $user, $request) {
                        $pimpinanAktifLain->update(['status' => 'nonaktif']);

                        $data = $request->only(['nama', 'kode_jabatan', 'username', 'email', 'id_role', 'id_unit', 'status']);
                        $data['kode_jabatan'] = $request->kode_jabatan ? trim($request->kode_jabatan) : null;
                        if ($request->filled('password')) {
                            $data['password'] = Hash::make($request->password);
                        }
                        $user->update($data);
                    });

                    return back()->with('success', "Data pengguna diperbarui sebagai pimpinan aktif prodi. Pimpinan sebelumnya ({$pimpinanAktifLain->nama}) telah dinonaktifkan.");
                }

                return back()->withInput()->with('error', "Prodi {$unit->nama_unit} sudah memiliki pimpinan aktif: <b>{$pimpinanAktifLain->nama}</b>. Nonaktifkan terlebih dahulu atau centang opsi 'Ganti Pimpinan Lama'.");
            }
        }

        $data = $request->only(['nama', 'kode_jabatan', 'username', 'email', 'id_role', 'id_unit', 'status']);
        $data['kode_jabatan'] = $request->kode_jabatan ? trim($request->kode_jabatan) : null;
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
