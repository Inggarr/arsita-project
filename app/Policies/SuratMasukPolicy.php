<?php

namespace App\Policies;

use App\Models\SuratMasuk;
use App\Models\User;

class SuratMasukPolicy
{
    /**
     * Admin Rektorat hanya boleh melihat (monitoring), tidak boleh mengubah/disposisi
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdminRektorat()) {
            return $ability === 'view' ? true : false;
        }

        return null;
    }

    /**
     * Boleh melihat surat masuk jika ditujukan untuk unit user tersebut,
     * ATAU jika user merupakan penerima/terlibat dalam rantai disposisi dari surat tersebut.
     */
    public function view(User $user, SuratMasuk $suratMasuk): bool
    {
        if ($user->isAdminRektorat()) {
            return true;
        }

        if ($user->id_unit && $user->id_unit === $suratMasuk->id_unit) {
            if ($user->isPimpinan() && $suratMasuk->penerima()->exists()) {
                if ($suratMasuk->penerima()->where('users.id_user', $user->id_user)->exists()) {
                    return true;
                }
            } else {
                return true;
            }
        }

        // Cek jika user terlibat dalam alur disposisi surat masuk ini
        foreach ($suratMasuk->disposisi as $disp) {
            if ($disp->canViewSuratAsliBy($user)) {
                return true;
            }
        }

        // Jika surat masuk ini sendiri berasal dari disposisi lain
        if ($suratMasuk->asal_disposisi_id) {
            $parentDt = DisposisiTujuan::find($suratMasuk->asal_disposisi_id);
            if ($parentDt && $parentDt->disposisi && $parentDt->disposisi->canViewSuratAsliBy($user)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Boleh mengedit surat masuk sesuai logika canBeEditedBy
     */
    public function update(User $user, SuratMasuk $suratMasuk): bool
    {
        return $suratMasuk->canBeEditedBy($user);
    }

    /**
     * Boleh menghapus surat masuk jika dicatat sendiri dan bukan dari unit lain
     */
    public function delete(User $user, SuratMasuk $suratMasuk): bool
    {
        return $suratMasuk->canBeEditedBy($user);
    }

    /**
     * Boleh mendisposisikan surat masuk
     */
    public function disposisi(User $user, SuratMasuk $suratMasuk): bool
    {
        // Hanya pimpinan atau staff_tu di unit yang menerima surat
        if ($user->id_unit !== $suratMasuk->id_unit) {
            return false;
        }

        if ($suratMasuk->penerima()->exists() && $suratMasuk->disposisi()->exists()) {
            return false;
        }

        return in_array($user->role?->nama_role, ['pimpinan', 'staff_tu'], true);
    }
}
