<?php

namespace App\Http\Controllers;

use App\Models\MataKuliah;
use App\Models\SesiAbsen;
use App\Models\User;

class AdminController extends Controller
{
    // Beranda admin: ringkasan data
    public function beranda()
    {
        return view('admin.beranda', [
            'jumlahMahasiswa' => User::where('peran', 'mahasiswa')->count(),
            'jumlahDosen' => User::where('peran', 'dosen')->count(),
            'jumlahMatkul' => MataKuliah::count(),
            'sesiAktif' => SesiAbsen::with('mataKuliah.dosen')
                ->where('status', 'dibuka')
                ->latest('dibuka_at')
                ->get(),
        ]);
    }
}