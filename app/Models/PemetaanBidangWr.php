<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemetaanBidangWr extends Model
{
    protected $table = 'pemetaan_bidang_wr';

    protected $fillable = [
        'id_unit',
        'id_jenis_surat',
        'id_kategori',
        'user_id_wr',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'id_unit');
    }

    public function jenisSurat(): BelongsTo
    {
        return $this->belongsTo(JenisSurat::class, 'id_jenis_surat', 'id_jenis_surat');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriSurat::class, 'id_kategori', 'id_kategori');
    }

    public function wakilRektor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id_wr');
    }
}
