<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MataKuliah extends Model
{
    protected $table = 'mata_kuliah';

    protected $fillable = [
        'kode',
        'nama',
        'dosen_id',
        'ruang',
        'hari',
        'jam_mulai',
        'jam_selesai',
    ];

    public function dosen()
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    public function sesiAbsen()
    {
        return $this->hasMany(SesiAbsen::class, 'mata_kuliah_id');
    }
}