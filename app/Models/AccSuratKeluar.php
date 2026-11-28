<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccSuratKeluar extends Model
{
    protected $table = 'acc_surat_keluar';

    protected $primaryKey = 'id_acc';

    public $timestamps = false;

    protected $fillable = [
        'id_surat_keluar',
        'tahap_ke',
        'disetujui_oleh',
        'user_id_tujuan',
        'nama_tahap',
        'tipe_tahap',
        'is_paralel',
        'grup_tahap',
        'revisi_ke',
        'status',
        'catatan_penolakan',
        'tanggal',
    ];

    protected $casts = [
        'tanggal' => 'datetime',
        'is_paralel' => 'boolean',
        'revisi_ke' => 'integer',
    ];

    public function suratKeluar()
    {
        return $this->belongsTo(SuratKeluar::class, 'id_surat_keluar', 'id_surat_keluar');
    }

    public function pemeriksa()
    {
        return $this->belongsTo(User::class, 'disetujui_oleh', 'id_user');
    }

    public function userTujuan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id_tujuan', 'id_user');
    }
}
