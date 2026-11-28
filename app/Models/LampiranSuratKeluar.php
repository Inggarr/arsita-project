<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LampiranSuratKeluar extends Model
{
    use HasFactory;

    protected $table = 'lampiran_surat_keluar';

    protected $primaryKey = 'id_lampiran';

    public $timestamps = false;

    protected $fillable = [
        'id_surat_keluar',
        'nama_file',
        'nama_asli',
        'mime_type',
        'ukuran_file',
        'created_at',
    ];

    public function suratKeluar(): BelongsTo
    {
        return $this->belongsTo(SuratKeluar::class, 'id_surat_keluar', 'id_surat_keluar');
    }

    /**
     * Format ukuran file manusiawi (KB, MB).
     */
    public function getFormattedUkuranAttribute(): string
    {
        $bytes = (int) $this->ukuran_file;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }

    /**
     * Path URL file lampiran.
     */
    public function getFileUrlAttribute(): string
    {
        return asset('uploads/lampiran_surat_keluar/'.$this->nama_file);
    }
}
