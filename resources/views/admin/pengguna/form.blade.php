@extends('layouts.app')

@section('judul', ($pengguna->exists ? 'Ubah ' : 'Tambah ') . $judul)

@push('gaya')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('isi')
    @php $labelNomor = $peran === 'mahasiswa' ? 'NIM' : 'NIDN'; @endphp

    @include('admin._nav', ['aktif' => $peran])

    <a class="kembali" href="{{ route('admin.pengguna.index', $peran) }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        Kembali ke data {{ strtolower($judul) }}
    </a>

    <div class="kepala-halaman">
        <h1>{{ $pengguna->exists ? 'Ubah data ' . $pengguna->nama : 'Tambah ' . strtolower($judul) }}</h1>
    </div>

    <form class="kartu form-admin" method="POST"
          action="{{ $pengguna->exists ? route('admin.pengguna.update', [$peran, $pengguna]) : route('admin.pengguna.store', $peran) }}">
        @csrf
        @if ($pengguna->exists)
            @method('PUT')
        @endif

        <div class="grid-form">
            <div class="isian penuh">
                <label for="nama">Nama lengkap</label>
                <input id="nama" name="nama" value="{{ old('nama', $pengguna->nama) }}" @class(['salah' => $errors->has('nama')]) required>
                @error('nama') <div class="galat">{{ $message }}</div> @enderror
            </div>

            <div class="isian">
                <label for="nomor_induk">{{ $labelNomor }}{{ $peran === 'dosen' ? ' (boleh dikosongkan)' : '' }}</label>
                <input id="nomor_induk" name="nomor_induk" value="{{ old('nomor_induk', $pengguna->nomor_induk) }}"
                       @class(['salah' => $errors->has('nomor_induk')]) @required($peran === 'mahasiswa')>
                @error('nomor_induk') <div class="galat">{{ $message }}</div> @enderror
            </div>

            <div class="isian">
                <label for="email">Email kampus</label>
                <input id="email" name="email" type="email" value="{{ old('email', $pengguna->email) }}"
                       @class(['salah' => $errors->has('email')]) required>
                @error('email') <div class="galat">{{ $message }}</div> @enderror
            </div>

            <div class="isian penuh">
                <label for="password">Kata sandi</label>
                <input id="password" name="password" type="password" autocomplete="new-password"
                       @class(['salah' => $errors->has('password')]) @required(! $pengguna->exists)>
                @error('password')
                    <div class="galat">{{ $message }}</div>
                @else
                    <p class="bantu">{{ $pengguna->exists ? 'Kosongkan jika kata sandi tidak ingin diubah.' : 'Minimal 8 karakter.' }}</p>
                @enderror
            </div>
        </div>

        <div class="aksi-form">
            <a class="tombol tombol-garis" href="{{ route('admin.pengguna.index', $peran) }}">Batal</a>
            <button type="submit" class="tombol tombol-utama">Simpan</button>
        </div>
    </form>
@endsection