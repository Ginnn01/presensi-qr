<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kehadiran extends Model
{
    protected $table = 'kehadiran';

    protected $fillable = [
        'sesi_id',
        'mahasiswa_id',
        'status',
        'waktu_scan',
        'latitude',
        'longitude',
        'id_hp',
    ];

    protected function casts(): array
    {
        return [
            'waktu_scan' => 'datetime',
        ];
    }

    public function sesi()
    {
        return $this->belongsTo(SesiAbsen::class, 'sesi_id');
    }

    public function mahasiswa()
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }
}