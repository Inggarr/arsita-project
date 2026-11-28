<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengaturanRantaiParaf extends Model
{
    protected $table = 'pengaturan_rantai_paraf';

    protected $fillable = [
        'id_unit',
        'penandatangan_tipe',
        'urutan',
        'nama_tahap',
        'peran_tahap',
        'target_user_id',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'id_unit');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }
}
