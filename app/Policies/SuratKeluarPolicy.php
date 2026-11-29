<?php

namespace App\Policies;

use App\Models\SuratKeluar;
use App\Models\User;

class SuratKeluarPolicy
{
    /**
     * Admin Rektorat hanya boleh melihat (monitoring), tidak boleh mengubah/ajukan/cetak.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdminRektorat()) {
            return $ability === 'view' ? true : false;
        }

        return null;
    }

    /**
     * Boleh melihat naskah surat keluar jika:
     * - Berasal dari unit yang sama dengan pembuat surat
     * - Atau merupakan unit penerima internal surat tersebut
     */
    public function view(User $user, SuratKeluar $suratKeluar): bool
    {
        // Unit pengirim/pembuat surat
        if ($user->id_unit && $user->id_unit === $suratKeluar->id_unit) {
            return true;
        }

        // Unit penerima internal surat
        if ($suratKeluar->tujuan_unit_id && $user->id_unit === $suratKeluar->tujuan_unit_id) {
            return true;
        }

        // Pembuat surat langsung
        if ($suratKeluar->dibuat_oleh && $user->id_user === $suratKeluar->dibuat_oleh) {
            return true;
        }

        // Peserta rantai persetujuan/paraf untuk surat yang sudah selesai dan bernomor
        $isSelesai = in_array($suratKeluar->status_surat, ['disetujui', 'terkirim', 'sudah_dibaca', 'diarsipkan'], true)
            && $suratKeluar->nomorSurat()->exists();
        if ($isSelesai) {
            if ($suratKeluar->penandatangan_user_id && (int) $suratKeluar->penandatangan_user_id === (int) $user->id_user) {
                return true;
            }

            $isPesertaRantai = $suratKeluar->persetujuan()
                ->where('status', 'disetujui')
                ->where(function ($q) use ($user) {
                    $q->where('disetujui_oleh', $user->id_user)
                        ->orWhere('user_id_tujuan', $user->id_user);
                })
                ->exists();
            if ($isPesertaRantai) {
                return true;
            }
        }

        return false;
    }

    /**
     * Boleh mengedit draft/revisi surat jika:
     * - Berasal dari unit yang sama
     * - Memiliki peran pembuat (staff_tu / admin_unit)
     * - Status surat masih draft atau revisi
     */
    public function update(User $user, SuratKeluar $suratKeluar): bool
    {
        if (! in_array($suratKeluar->status_surat, ['draft', 'revisi'], true)) {
            return false;
        }

        if ($user->isStaffTu()) {
            return $user->id_unit === $suratKeluar->id_unit;
        }

        return false;
    }

    /**
     * Boleh menghapus surat jika masih draft dan berasal dari unit sendiri
     */
    public function delete(User $user, SuratKeluar $suratKeluar): bool
    {
        if ($suratKeluar->status_surat !== 'draft') {
            return false;
        }

        if ($user->isStaffTu()) {
            return $user->id_unit === $suratKeluar->id_unit;
        }

        return false;
    }

    /**
     * Boleh mengajukan surat keluar ke pimpinan
     */
    public function ajukan(User $user, SuratKeluar $suratKeluar): bool
    {
        if (! in_array($suratKeluar->status_surat, ['draft', 'revisi'], true)) {
            return false;
        }

        return $user->id_unit === $suratKeluar->id_unit;
    }

    /**
     * Boleh mencetak / mengunduh naskah dinas resmi surat keluar jika:
     * - Memiliki hak akses melihat (view)
     * - Dan surat telah berstatus disetujui / di-ACC
     */
    public function cetak(User $user, SuratKeluar $suratKeluar): bool
    {
        if (! $user->isAdminRektorat() && ! $this->view($user, $suratKeluar)) {
            return false;
        }

        return $suratKeluar->sudahDiAcc();
    }
}
