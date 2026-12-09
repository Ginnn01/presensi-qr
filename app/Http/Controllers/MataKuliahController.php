<?php

namespace App\Http\Controllers;

use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MataKuliahController extends Controller
{
    public const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public function index()
    {
        $mataKuliah = MataKuliah::with('dosen')
            ->withCount('sesiAbsen')
            ->orderBy('kode')
            ->get();

        return view('admin.matkul.index', compact('mataKuliah'));
    }

    public function create()
    {
        return view('admin.matkul.form', [
            'mataKuliah' => new MataKuliah(),
            'daftarDosen' => $this->daftarDosen(),
            'daftarHari' => self::HARI,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        MataKuliah::create($data);

        return redirect()->route('admin.mata-kuliah.index')
            ->with('status', 'Mata kuliah ' . $data['nama'] . ' berhasil ditambahkan.');
    }

    public function edit(MataKuliah $mataKuliah)
    {
        return view('admin.matkul.form', [
            'mataKuliah' => $mataKuliah,
            'daftarDosen' => $this->daftarDosen(),
            'daftarHari' => self::HARI,
        ]);
    }

    public function update(Request $request, MataKuliah $mataKuliah)
    {
        $mataKuliah->update($this->validasi($request, $mataKuliah));

        return redirect()->route('admin.mata-kuliah.index')
            ->with('status', 'Mata kuliah ' . $mataKuliah->nama . ' berhasil diperbarui.');
    }

    public function destroy(MataKuliah $mataKuliah)
    {
        if ($mataKuliah->sesiAbsen()->exists()) {
            return back()->with('galat',
                $mataKuliah->nama . ' sudah memiliki data absen, sehingga tidak bisa dihapus.');
        }

        $nama = $mataKuliah->nama;
        $mataKuliah->delete();

        return redirect()->route('admin.mata-kuliah.index')
            ->with('status', 'Mata kuliah ' . $nama . ' berhasil dihapus.');
    }

    private function validasi(Request $request, ?MataKuliah $mataKuliah = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:10', Rule::unique('mata_kuliah', 'kode')->ignore($mataKuliah?->id)],
            'nama' => ['required', 'string', 'max:100'],
            'dosen_id' => ['required', Rule::exists('users', 'id')->where('peran', 'dosen')],
            'ruang' => ['required', 'string', 'max:50'],
            'hari' => ['required', Rule::in(self::HARI)],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
        ], [
            'kode.required' => 'Kode mata kuliah wajib diisi.',
            'kode.unique' => 'Kode ini sudah dipakai mata kuliah lain.',
            'nama.required' => 'Nama mata kuliah wajib diisi.',
            'dosen_id.required' => 'Pilih dosen pengampu.',
            'dosen_id.exists' => 'Dosen yang dipilih tidak ditemukan.',
            'ruang.required' => 'Ruang wajib diisi.',
            'hari.required' => 'Pilih hari kuliah.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ]);
    }

    private function daftarDosen()
    {
        return User::where('peran', 'dosen')->orderBy('nama')->get(['id', 'nama']);
    }
}