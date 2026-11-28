<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Disposisi extends Model
{
    protected $table = 'disposisi';

    protected $primaryKey = 'id_disposisi';

    public $timestamps = false;

    protected $fillable = [
        'id_surat_masuk',
        'dari_user_id',
        'instruksi',
        'sifat',
        'tenggat_waktu',
        'catatan',
        'tanggal_kirim',
        'tembusan_unit_ids',
    ];

    protected $casts = [
        'tenggat_waktu' => 'date',
        'tanggal_kirim' => 'datetime',
        'tembusan_unit_ids' => 'array',
    ];

    public function suratMasuk()
    {
        return $this->belongsTo(SuratMasuk::class, 'id_surat_masuk', 'id_surat_masuk');
    }

    public function pengirim()
    {
        return $this->belongsTo(User::class, 'dari_user_id', 'id_user');
    }

    public function tujuan()
    {
        return $this->hasMany(DisposisiTujuan::class, 'id_disposisi', 'id_disposisi');
    }

    /**
     * Dapatkan root pengajuan disposisi paling awal pada rantai disposisi.
     */
    public function getRootDisposisi(): self
    {
        $curr = $this;
        while ($curr->suratMasuk && $curr->suratMasuk->asal_disposisi_id) {
            $parentDt = DisposisiTujuan::find($curr->suratMasuk->asal_disposisi_id);
            if ($parentDt && $parentDt->id_disposisi && $parentDt->id_disposisi != $curr->id_disposisi) {
                $parentDisp = self::with(['suratMasuk', 'pengirim.unit'])->find($parentDt->id_disposisi);
                if ($parentDisp) {
                    $curr = $parentDisp;
                } else {
                    break;
                }
            } else {
                break;
            }
        }

        return $curr;
    }

    /**
     * Dapatkan surat masuk asli / pangkal awal dari rangkaian alur disposisi ini.
     */
    public function getSuratMasukUtama(): ?SuratMasuk
    {
        $root = $this->getRootDisposisi();

        return $root->suratMasuk;
    }

    /**
     * Cek apakah user terlibat dalam rantai alur disposisi surat ini dan berhak melihat naskah surat asli.
     * Pihak terlibat:
     * - Admin Rektorat
     * - Pengaju awal dan staf TU unit pengaju awal
     * - Pimpinan & staf TU unit perantara di rantai
     * - Pimpinan / individu penerima akhir yang ditugaskan
     */
    public function canViewSuratAsliBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isAdminRektorat()) {
            return true;
        }

        $root = $this->getRootDisposisi();
        $unitPengajuId = $root->pengirim ? $root->pengirim->id_unit : null;

        // 1. Pengaju awal atau staf TU/pimpinan unit pengaju awal
        if ($user->id_user === $root->dari_user_id || ($unitPengajuId && $user->id_unit === $unitPengajuId)) {
            return true;
        }

        // 2. Kumpulkan seluruh unit dan user yang terlibat di sepanjang cabang turunan root
        $queue = [$root];
        $visited = [];

        while (! empty($queue)) {
            $disp = array_shift($queue);
            if (in_array($disp->id_disposisi, $visited)) {
                continue;
            }
            $visited[] = $disp->id_disposisi;

            if ($disp->dari_user_id === $user->id_user || ($disp->pengirim && $user->id_unit === $disp->pengirim->id_unit)) {
                return true;
            }

            foreach ($disp->tujuan as $dt) {
                if ($dt->ke_user_id && $dt->ke_user_id === $user->id_user) {
                    return true;
                }
                if ($dt->ke_unit_id && $dt->ke_unit_id === $user->id_unit) {
                    return true;
                }

                if ($dt->suratMasukUnit) {
                    $subDisps = self::where('id_surat_masuk', $dt->suratMasukUnit->id_surat_masuk)->get();
                    foreach ($subDisps as $sd) {
                        $queue[] = $sd;
                    }
                }
            }
        }

        return false;
    }

    public function canBeTrackedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isAdminRektorat()) {
            return true;
        }

        $root = $this->getRootDisposisi();
        $unitPengajuId = $root->pengirim ? $root->pengirim->id_unit : null;
        $roleNama = $user->role ? $user->role->nama_role : '';

        return ($user->id_user === $root->dari_user_id)
            || ($unitPengajuId && $user->id_unit === $unitPengajuId && in_array($roleNama, ['staff_tu', 'pimpinan']));
    }
}
