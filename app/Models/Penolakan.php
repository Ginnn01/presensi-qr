<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Penolakan extends Model
{
    protected $table = 'penolakan';

    protected $fillable = [
        'sesi_id',
        'mahasiswa_id',
        'alasan',
        'waktu',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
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