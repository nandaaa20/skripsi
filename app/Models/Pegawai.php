<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    use HasFactory;

    protected $table = 'pegawai';

    protected $fillable = [
        'user_id',
        'nip',
        'nama_lengkap',
        'jabatan',
        'departemen',
        'jenis_kelamin',
        'tanggal_lahir',
        'no_telepon',
        'alamat',
        'tanggal_masuk',
        'status_kepegawaian',
        'kuota_cuti',
        'sisa_cuti',
    ];

    // Agar tidak ada overwrite mass assignment
    protected $guarded = ['id'];

    // RELATIONSHIPS

    public function cuti()
    {
        return $this->hasMany(\App\Models\Cuti::class, 'nip', 'nip');
    }

    public function kehadiran()
    {
        return $this->hasMany(\App\Models\Kehadiran::class, 'nip', 'nip');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    // SCOPE: Pegawai Aktif
    public function scopeAktif($query)
    {
        return $query->where('status_kepegawaian', 'aktif');
    }

    // SCOPE: Pegawai Kontrak
    public function scopeKontrak($query)
    {
        return $query->where('status_kepegawaian', 'kontrak');
    }

    // SCOPE: Pegawai Nonaktif
    public function scopeNonAktif($query)
    {
        return $query->where('status_kepegawaian', 'nonaktif');
    }
}
