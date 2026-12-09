@extends('layouts.app')

@section('judul', 'Data Mata Kuliah')

@push('gaya')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('isi')
    @include('admin._nav', ['aktif' => 'matkul'])

    <div class="kepala-halaman">
        <h1>Data mata kuliah</h1>
        <p class="keterangan">{{ $mataKuliah->count() }} mata kuliah terdaftar.</p>
    </div>

    @if (session('galat'))
        <div class="pesan galat" role="alert">{{ session('galat') }}</div>
    @endif

    <div class="bilah-alat">
        <span></span>
        <a class="tombol tombol-utama" href="{{ route('admin.mata-kuliah.create') }}">Tambah mata kuliah</a>
    </div>

    <div class="tabel-wadah">
        <table class="tabel">
            <thead>
                <tr><th>Mata kuliah</th><th>Dosen pengampu</th><th>Jadwal</th><th>Ruang</th><th>Pertemuan</th><th class="kanan">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($mataKuliah as $mk)
                    <tr>
                        <td><b>{{ $mk->nama }}</b><small>{{ $mk->kode }}</small></td>
                        <td>{{ $mk->dosen->nama }}</td>
                        <td>{{ $mk->hari }}, {{ substr($mk->jam_mulai, 0, 5) }}–{{ substr($mk->jam_selesai, 0, 5) }}</td>
                        <td>{{ $mk->ruang }}</td>
                        <td>{{ $mk->sesi_absen_count }} dari 16</td>
                        <td>
                            <div class="aksi">
                                <a class="tombol tombol-garis tombol-kecil" href="{{ route('admin.mata-kuliah.edit', $mk) }}">Ubah</a>
                                <form method="POST" action="{{ route('admin.mata-kuliah.destroy', $mk) }}"
                                      onsubmit="return confirm({{ Js::from('Hapus mata kuliah ' . $mk->nama . '?') }})">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="tombol tombol-hapus tombol-kecil">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="kosong">Belum ada mata kuliah.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection