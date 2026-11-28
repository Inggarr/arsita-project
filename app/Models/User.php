<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $primaryKey = 'id_user';

    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'kode_jabatan',
        'tanda_tangan',
        'paraf',
        'username',
        'email',
        'password',
        'id_unit',
        'id_role',
        'status',
        'remember_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getNameAttribute($value)
    {
        return $value ?: $this->nama;
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'id_role', 'id_role');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'id_unit', 'id_unit');
    }

    public function isAdminRektorat(): bool
    {
        return $this->role && $this->role->nama_role === 'admin_rektorat';
    }

    public function isStaffTu(): bool
    {
        return $this->role && $this->role->nama_role === 'staff_tu';
    }

    public function isPimpinan(): bool
    {
        return $this->role && $this->role->nama_role === 'pimpinan';
    }

    /**
     * Cek apakah user merupakan pejabat pemaraf dalam alur paraf berjenjang Rektorat.
     * Hanya pejabat pada unit Rektorat (atau Biro AUAK di bawah Rektorat) yang tercatat sebagai pemaraf (Kabiro / Wakil Rektor).
     */
    public function isPemarafRektorat(): bool
    {
        if (! $this->isPimpinan() && ! $this->isAdminRektorat()) {
            return false;
        }

        // Harus berafiliasi dengan unit berlevel rektorat atau biro AUAK di bawah rektorat
        $isUnitRektorat = $this->unit && (
            $this->unit->level === 'rektorat'
            || $this->unit->id_unit === 1
            || $this->unit->id_parent === 1
            || str_contains(strtolower($this->unit->nama_unit), 'biro')
        );

        if (! $isUnitRektorat) {
            return false;
        }

        // Cek apakah tercantum sebagai target user pemaraf di rantai paraf atau pemetaan WR
        $isTargetRantai = PengaturanRantaiParaf::where(function ($q) {
            $q->where('id_unit', 1)->orWhere('id_unit', $this->id_unit);
        })
            ->where('peran_tahap', '!=', 'penandatangan')
            ->where('target_user_id', $this->id_user)
            ->exists();

        if ($isTargetRantai) {
            return true;
        }

        $isTargetWr = PemetaanBidangWr::where(function ($q) {
            $q->where('id_unit', 1)->orWhere('id_unit', $this->id_unit);
        })
            ->where('user_id_wr', $this->id_user)
            ->exists();

        if ($isTargetWr) {
            return true;
        }

        // Cek fallback berdasarkan jabatan jika konfigurasi rantai belum memasukkan target_user_id spesifik
        $kode = (string) $this->kode_jabatan;
        $nama = strtolower((string) $this->nama);

        return str_starts_with($kode, 'R.') || str_starts_with($kode, 'B.') || $kode === 'B'
            || str_contains($nama, 'wakil rektor') || str_contains($nama, 'kepala biro') || str_contains($nama, 'kabiro');
    }

    /**
     * Dapatkan sebutan jabatan formal pimpinan (misal: Rektor, Dekan FITK, Wakil Rektor I).
     * Menghapus embel-embel gelar personal dan '(Pimpinan)'.
     */
    public function getNamaJabatanAttribute(): string
    {
        $raw = (string) $this->nama;

        // Hilangkan '(Pimpinan)' jika ada
        $clean = trim(preg_replace('/\s*\(pimpinan\)\s*/i', '', $raw));

        // Jika diawali gelar akademik (Prof., Dr., Drs., Dra., Hj., H.), bersihkan jika mengandung kata jabatan
        // Urutkan frasa lebih panjang dahulu (Wakil Rektor sebelum Rektor, Wakil Dekan sebelum Dekan)
        $jabatanKeywords = [
            'Wakil Rektor', 'Wakil Dekan', 'Kepala Biro', 'Kabiro', 'Ketua Senat',
            'Ketua Lembaga', 'Kepala Laboratorium', 'Direktur', 'Rektor', 'Dekan',
            'Kepala Bagian', 'Kepala UPT', 'Kepala Pusat', 'Kaprodi', 'Ketua', 'Kepala',
        ];

        foreach ($jabatanKeywords as $kw) {
            $pos = stripos($clean, $kw);
            if ($pos !== false) {
                return trim(substr($clean, $pos));
            }
        }

        return $clean ?: ($this->name ?: 'Pejabat Berwenang');
    }
}
