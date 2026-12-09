<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // Menampilkan halaman login
    public function tampilLogin()
    {
        return view('auth.login');
    }

    // Memproses login dengan NIM atau email
    public function login(Request $request)
    {
        $data = $request->validate([
            'identitas' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'identitas.required' => 'NIM atau email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        // Kalau yang diisi berbentuk email, cari di kolom email. Kalau tidak, cari di kolom NIM.
        $kolom = filter_var($data['identitas'], FILTER_VALIDATE_EMAIL) ? 'email' : 'nomor_induk';

        $berhasil = Auth::attempt(
            [$kolom => $data['identitas'], 'password' => $data['password']],
            $request->boolean('ingat')
        );

        if (! $berhasil) {
            return back()
                ->withErrors(['identitas' => 'NIM/email atau kata sandi salah.'])
                ->onlyInput('identitas');
        }

        $request->session()->regenerate();

        // Arahkan sesuai peran: admin, dosen, atau mahasiswa
        return redirect()->route(Auth::user()->peran . '.beranda');
    }

    // Keluar dari aplikasi
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda sudah keluar dari Presensi QR.');
    }
}