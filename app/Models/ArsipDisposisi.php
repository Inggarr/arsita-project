<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArsipDisposisi extends Model
{
    use HasFactory;

    protected $table = 'arsip_disposisi';

    protected $primaryKey = 'id_arsip_disposisi';

    protected $fillable = [
        'id_user',
        'id_unit',
        'id_disposisi',
        'id_disposisi_tujuan',
        'asal_arsip',
        'tanggal_arsip',
    ];

    protected $casts = [
        'tanggal_arsip' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'id_unit', 'id_unit');
    }

    public function disposisi()
    {
        return $this->belongsTo(Disposisi::class, 'id_disposisi', 'id_disposisi');
    }

    public function disposisiTujuan()
    {
        return $this->belongsTo(DisposisiTujuan::class, 'id_disposisi_tujuan', 'id_disposisi_tujuan');
    }
}
