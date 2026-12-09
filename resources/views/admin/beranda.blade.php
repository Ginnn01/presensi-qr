@extends('layouts.app')

@section('judul', 'Panel Admin')

@push('gaya')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('isi')
    @include('admin._nav', ['aktif' => 'beranda'])

    <div class="kepala-halaman">
        <h1>Panel admin</h1>
        <p class="keterangan">Kelola data mahasiswa, dosen, dan mata kuliah untuk Presensi QR.</p>
    </div>

    <div class="statistik">
        <a class="kartu" href="{{ route('admin.pengguna.index', 'mahasiswa') }}">
            <b>{{ $jumlahMahasiswa }}</b><span>Mahasiswa terdaftar</span>
        </a>
        <a class="kartu" href="{{ route('admin.pengguna.index', 'dosen') }}">
            <b>{{ $jumlahDosen }}</b><span>Dosen terdaftar</span>
        </a>
        <a class="kartu" href="{{ route('admin.mata-kuliah.index') }}">
            <b>{{ $jumlahMatkul }}</b><span>Mata kuliah</span>
        </a>
    </div>

    <h2 class="judul-bagian">Sesi absen yang sedang berjalan</h2>
    @if ($sesiAktif->isEmpty())
        <div class="kartu kosong">Tidak ada sesi absen yang sedang dibuka.</div>
    @else
        <div class="tabel-wadah">
            <table class="tabel">
                <thead>
                    <tr><th>Mata kuliah</th><th>Pertemuan</th><th>Dosen</th><th>Ruang</th><th>Dibuka</th></tr>
                </thead>
                <tbody>
                    @foreach ($sesiAktif as $s)
                        <tr>
                            <td><b>{{ $s->mataKuliah->nama }}</b><small>{{ $s->mataKuliah->kode }}</small></td>
                            <td>Ke-{{ $s->pertemuan }}</td>
                            <td>{{ $s->mataKuliah->dosen->nama }}</td>
                            <td>{{ $s->mataKuliah->ruang }}</td>
                            <td>Pukul {{ $s->dibuka_at->format('H.i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection