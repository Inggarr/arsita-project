<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratKeluar extends Model
{
    protected $table = 'surat_keluar';

    protected $primaryKey = 'id_surat_keluar';

    public $timestamps = false;

    protected $fillable = [
        'id_unit',
        'kategori_id',
        'jenis_surat_id',
        'sifat',
        'tujuan_unit_id',
        'multi_tujuan_unit_ids',
        'parent_surat_keluar_id',
        'tujuan',
        'lampiran',
        'perihal',
        'isi_surat',
        'tembusan',
        'tembusan_unit_ids',
        'tembusan_jabatan_ids',
        'tanggal_draft',
        'kota_surat',
        'tanggal_surat',
        'file_draft',
        'file_final',
        'status_surat',
        'status_penerimaan',
        'diterima_pada',
        'diterima_oleh',
        'sudah_direvisi',
        'catatan_revisi_terakhir',
        'revisi_ke',
        'penandatangan_user_id',
        'wakil_rektor_user_id',
        'paraf_koordinasi_ids',
        'dibuat_oleh',
    ];

    protected $casts = [
        'tanggal_draft' => 'date',
        'tanggal_surat' => 'date',
        'created_at' => 'datetime',
        'diterima_pada' => 'datetime',
        'sudah_direvisi' => 'boolean',
        'multi_tujuan_unit_ids' => 'array',
        'tembusan_unit_ids' => 'array',
        'tembusan_jabatan_ids' => 'array',
        'paraf_koordinasi_ids' => 'array',
        'revisi_ke' => 'integer',
    ];

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'id_unit', 'id_unit');
    }

    public function tujuanUnit()
    {
        return $this->belongsTo(Unit::class, 'tujuan_unit_id', 'id_unit');
    }

    public function penerima()
    {
        return $this->belongsTo(User::class, 'diterima_oleh', 'id_user');
    }

    public function kategori()
    {
        return $this->belongsTo(KategoriSurat::class, 'kategori_id', 'id_kategori');
    }

    public function jenisSurat()
    {
        return $this->belongsTo(JenisSurat::class, 'jenis_surat_id', 'id_jenis_surat');
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh', 'id_user');
    }

    public function nomorSurat()
    {
        return $this->hasOne(NomorSurat::class, 'id_surat_keluar', 'id_surat_keluar');
    }

    public function persetujuan()
    {
        return $this->hasMany(AccSuratKeluar::class, 'id_surat_keluar', 'id_surat_keluar')->orderBy('tahap_ke', 'asc');
    }

    public function suratMasukTujuan()
    {
        return $this->hasOneThrough(
            SuratMasuk::class,
            NomorSurat::class,
            'id_surat_keluar',   // Foreign key on nomor_surat table
            'no_surat_asal',     // Foreign key on surat_masuk table
            'id_surat_keluar',   // Local key on surat_keluar table
            'nomor_surat'        // Local key on nomor_surat table
        );
    }

    public function suratTurunan()
    {
        return $this->hasMany(self::class, 'parent_surat_keluar_id', 'id_surat_keluar');
    }

    public function suratInduk()
    {
        return $this->belongsTo(self::class, 'parent_surat_keluar_id', 'id_surat_keluar');
    }

    public function berkasLampiran()
    {
        return $this->hasMany(LampiranSuratKeluar::class, 'id_surat_keluar', 'id_surat_keluar');
    }

    /**
     * Dapatkan pejabat pimpinan penandatangan surat:
     * 1. Dari pejabat yang menyetujui tahap akhir tanda tangan (ACC).
     * 2. Atau dari penandatangan_user_id yang dipilih di awal.
     * 3. Atau pimpinan utama unit asal surat.
     */
    public function getPejabatPenandatanganAttribute(): ?User
    {
        $lastAcc = $this->persetujuan()
            ->where('status', 'disetujui')
            ->where(function ($q) {
                $q->where('tipe_tahap', 'tanda_tangan')
                    ->orWhereNull('tipe_tahap');
            })
            ->whereNotNull('disetujui_oleh')
            ->orderBy('tahap_ke', 'desc')
            ->first();

        if ($lastAcc && $lastAcc->disetujui_oleh) {
            $user = User::find($lastAcc->disetujui_oleh);
            if ($user) {
                return $user;
            }
        }

        if ($this->penandatangan_user_id) {
            $user = User::find($this->penandatangan_user_id);
            if ($user) {
                return $user;
            }
        }

        // Fallback pimpinan unit
        return User::where('id_unit', $this->id_unit)
            ->where('id_role', 4)
            ->first();
    }

    /**
     * Dapatkan teks tembusan terformat:
     * Mengutamakan tembusan_jabatan_ids (1. Rektor, 2. Dekan FITK),
     * lalu tembusan_unit_ids (1. Nama Unit 1, 2. Nama Unit 2),
     * atau fallback ke teks manual lama jika ada.
     */
    public function getTembusanFormattedAttribute(): ?string
    {
        // 1. Tembusan berdasarkan Jabatan Pimpinan Atasan (Pilihan Baru)
        if (! empty($this->tembusan_jabatan_ids) && is_array($this->tembusan_jabatan_ids)) {
            $pejabatList = User::whereIn('id_user', $this->tembusan_jabatan_ids)
                ->get()
                ->keyBy('id_user');

            $lines = [];
            $no = 1;
            foreach ($this->tembusan_jabatan_ids as $pId) {
                if (isset($pejabatList[$pId])) {
                    $lines[] = "{$no}. Yth. ".$pejabatList[$pId]->nama_jabatan;
                    $no++;
                }
            }

            if (! empty($lines)) {
                return implode("\n", $lines);
            }
        }

        // 2. Fallback tembusan_unit_ids lama
        if (! empty($this->tembusan_unit_ids) && is_array($this->tembusan_unit_ids)) {
            $units = Unit::whereIn('id_unit', $this->tembusan_unit_ids)
                ->get()
                ->keyBy('id_unit');

            $lines = [];
            $no = 1;
            foreach ($this->tembusan_unit_ids as $uid) {
                if (isset($units[$uid])) {
                    $lines[] = "{$no}. Yth. ".$units[$uid]->nama_unit;
                    $no++;
                }
            }

            if (! empty($lines)) {
                return implode("\n", $lines);
            }
        }

        return $this->tembusan ?: null;
    }

    public function penandatangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penandatangan_user_id', 'id_user');
    }

    public function wakilRektor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wakil_rektor_user_id', 'id_user');
    }

    /**
     * Memeriksa apakah surat keluar telah disetujui / di-ACC dan sah dicetak.
     */
    public function sudahDiAcc(): bool
    {
        return in_array($this->status_surat, ['disetujui', 'terkirim', 'diarsipkan', 'sudah_dibaca'], true);
    }
}
