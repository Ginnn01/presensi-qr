<?php

namespace App\Http\Controllers;

use App\Models\MataKuliah;
use App\Models\SesiAbsen;
use App\Models\User;

class AdminController extends Controller
{
    // Beranda admin: ringkasan data, daftar mahasiswa, dan sesi yang sedang berjalan
    public function beranda()
    {
        return view('admin.beranda', [
            'jumlahMahasiswa' => User::where('peran', 'mahasiswa')->count(),
            'jumlahDosen' => User::where('peran', 'dosen')->count(),
            'jumlahMatkul' => MataKuliah::count(),

            // Mahasiswa yang belum pernah presensi, sehingga HP-nya belum terdaftar
            'hpBelumTerdaftar' => User::where('peran', 'mahasiswa')->whereNull('id_hp')->count(),

            // Lima mahasiswa pertama untuk tabel di beranda
            'daftarMahasiswa' => User::where('peran', 'mahasiswa')
                ->orderBy('nomor_induk')
                ->take(5)
                ->get(['id', 'nama', 'nomor_induk', 'id_hp', 'nama_hp']),

            'sesiAktif' => SesiAbsen::with('mataKuliah.dosen')
                ->where('status', 'dibuka')
                ->latest('dibuka_at')
                ->get(),
        ]);
    }
}