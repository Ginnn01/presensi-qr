<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PenggunaController extends Controller
{
    private const JUDUL = [
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen',
    ];

    // Daftar mahasiswa atau dosen, bisa dicari
    public function index(Request $request, string $peran)
    {
        $this->cekPeran($peran);

        $cari = trim((string) $request->query('cari'));

        $pengguna = User::where('peran', $peran)
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($w) use ($cari) {
                    $w->where('nama', 'like', "%{$cari}%")
                        ->orWhere('nomor_induk', 'like', "%{$cari}%")
                        ->orWhere('email', 'like', "%{$cari}%");
                });
            })
            ->withCount('mataKuliahDiampu')
            ->orderBy('nama')
            ->get();

        return view('admin.pengguna.index', [
            'peran' => $peran,
            'judul' => self::JUDUL[$peran],
            'pengguna' => $pengguna,
            'cari' => $cari,
        ]);
    }

    public function create(string $peran)
    {
        $this->cekPeran($peran);

        return view('admin.pengguna.form', [
            'peran' => $peran,
            'judul' => self::JUDUL[$peran],
            'pengguna' => new User(),
        ]);
    }

    public function store(Request $request, string $peran)
    {
        $this->cekPeran($peran);

        $data = $this->validasi($request, $peran);
        User::create($data + ['peran' => $peran]);

        return redirect()->route('admin.pengguna.index', $peran)
            ->with('status', self::JUDUL[$peran] . ' ' . $data['nama'] . ' berhasil ditambahkan.');
    }

    public function edit(string $peran, User $pengguna)
    {
        $this->cekPengguna($peran, $pengguna);

        return view('admin.pengguna.form', [
            'peran' => $peran,
            'judul' => self::JUDUL[$peran],
            'pengguna' => $pengguna,
        ]);
    }

    public function update(Request $request, string $peran, User $pengguna)
    {
        $this->cekPengguna($peran, $pengguna);

        $data = $this->validasi($request, $peran, $pengguna);

        // Kata sandi tidak diubah jika kolomnya dikosongkan
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $pengguna->update($data);

        return redirect()->route('admin.pengguna.index', $peran)
            ->with('status', 'Data ' . $pengguna->nama . ' berhasil diperbarui.');
    }

    public function destroy(string $peran, User $pengguna)
    {
        $this->cekPengguna($peran, $pengguna);

        if ($peran === 'dosen' && $pengguna->mataKuliahDiampu()->exists()) {
            return back()->with('galat',
                $pengguna->nama . ' masih mengampu mata kuliah. Pindahkan mata kuliahnya ke dosen lain terlebih dahulu.');
        }

        $nama = $pengguna->nama;
        $pengguna->delete();

        return redirect()->route('admin.pengguna.index', $peran)
            ->with('status', self::JUDUL[$peran] . ' ' . $nama . ' berhasil dihapus.');
    }

    // Menghapus HP terdaftar agar mahasiswa bisa mendaftarkan HP baru
    public function resetHp(string $peran, User $pengguna)
    {
        $this->cekPengguna($peran, $pengguna);
        abort_unless($peran === 'mahasiswa', 404);

        $pengguna->update(['id_hp' => null, 'nama_hp' => null]);

        return back()->with('status',
            'HP ' . $pengguna->nama . ' sudah direset. HP baru akan terdaftar otomatis saat absen berikutnya.');
    }

    private function validasi(Request $request, string $peran, ?User $pengguna = null): array
    {
        $id = $pengguna?->id;
        $labelNomor = $peran === 'mahasiswa' ? 'NIM' : 'NIDN';

        return $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nomor_induk' => [
                $peran === 'mahasiswa' ? 'required' : 'nullable',
                'string', 'max:20',
                Rule::unique('users', 'nomor_induk')->ignore($id),
            ],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'password' => [$pengguna ? 'nullable' : 'required', 'string', 'min:8'],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'nomor_induk.required' => $labelNomor . ' wajib diisi.',
            'nomor_induk.unique' => $labelNomor . ' ini sudah dipakai akun lain.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);
    }

    private function cekPeran(string $peran): void
    {
        abort_unless(array_key_exists($peran, self::JUDUL), 404);
    }

    private function cekPengguna(string $peran, User $pengguna): void
    {
        $this->cekPeran($peran);
        abort_unless($pengguna->peran === $peran, 404);
    }
}