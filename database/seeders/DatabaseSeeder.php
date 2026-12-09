<?php

namespace Database\Seeders;

use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::create([
            'nama' => 'Admin Akademik',
            'email' => 'admin@unimal.ac.id',
            'password' => 'password',
            'peran' => 'admin',
        ]);

        // Dosen
        $dosen = User::create([
            'nama' => 'Anni Zulfia, S.Pd., M.Kom.',
            'email' => 'anni.zulfia@unimal.ac.id',
            'password' => 'password',
            'peran' => 'dosen',
        ]);

        // Mahasiswa (HP belum terdaftar, akan terdaftar otomatis saat absen pertama)
        $mahasiswa = [
            ['220170101', 'Andi Saputra'],
            ['220170102', 'Cut Nadya Rahmi'],
            ['220170103', 'Muhammad Rizki'],
            ['220170104', 'Dewi Lestari'],
            ['220170105', 'Teuku Fajar Maulana'],
            ['220170106', 'Nurul Hidayah'],
            ['220170107', 'Rahmat Hidayat'],
            ['220170108', 'Siti Aisyah'],
        ];

        foreach ($mahasiswa as [$nim, $nama]) {
            User::create([
                'nama' => $nama,
                'nomor_induk' => $nim,
                'email' => $nim . '@mhs.unimal.ac.id',
                'password' => 'password',
                'peran' => 'mahasiswa',
            ]);
        }

        // Mata kuliah yang diampu Ibu Anni
        $daftarMatkul = [
            ['TIF-301', 'Rekayasa Perangkat Lunak', 'Ruang F.2.3', '08:00', '10:30'],
            ['TIF-205', 'Basis Data', 'Lab Komputer 2', '10:40', '13:10'],
            ['TIF-309', 'Pemrograman Web', 'Ruang F.1.4', '14:00', '16:30'],
        ];

        foreach ($daftarMatkul as [$kode, $nama, $ruang, $mulai, $selesai]) {
            MataKuliah::create([
                'kode' => $kode,
                'nama' => $nama,
                'dosen_id' => $dosen->id,
                'ruang' => $ruang,
                'hari' => 'Senin',
                'jam_mulai' => $mulai,
                'jam_selesai' => $selesai,
            ]);
        }
    }
}