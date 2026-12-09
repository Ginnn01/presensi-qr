<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'nama',
        'nomor_induk',
        'email',
        'password',
        'peran',
        'id_hp',
        'nama_hp',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Mata kuliah yang diampu (untuk dosen)
    public function mataKuliahDiampu()
    {
        return $this->hasMany(MataKuliah::class, 'dosen_id');
    }

    // Riwayat kehadiran (untuk mahasiswa)
    public function kehadiran()
    {
        return $this->hasMany(Kehadiran::class, 'mahasiswa_id');
    }

    public function isAdmin(): bool
    {
        return $this->peran === 'admin';
    }

    public function isDosen(): bool
    {
        return $this->peran === 'dosen';
    }

    public function isMahasiswa(): bool
    {
        return $this->peran === 'mahasiswa';
    }
}