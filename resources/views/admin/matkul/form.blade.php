@extends('layouts.app')

@section('judul', $mataKuliah->exists ? 'Ubah Mata Kuliah' : 'Tambah Mata Kuliah')

@push('gaya')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('isi')
    @include('admin._nav', ['aktif' => 'matkul'])

    <a class="kembali" href="{{ route('admin.mata-kuliah.index') }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        Kembali ke data mata kuliah
    </a>

    <div class="kepala-halaman">
        <h1>{{ $mataKuliah->exists ? 'Ubah ' . $mataKuliah->nama : 'Tambah mata kuliah' }}</h1>
    </div>

    <form class="kartu form-admin" method="POST"
          action="{{ $mataKuliah->exists ? route('admin.mata-kuliah.update', $mataKuliah) : route('admin.mata-kuliah.store') }}">
        @csrf
        @if ($mataKuliah->exists)
            @method('PUT')
        @endif

        <div class="grid-form">
            <div class="isian">
                <label for="kode">Kode</label>
                <input id="kode" name="kode" value="{{ old('kode', $mataKuliah->kode) }}" placeholder="Contoh: TIF-301"
                       @class(['salah' => $errors->has('kode')]) required>
                @error('kode') <div class="galat">{{ $message }}</div> @enderror
            </div>

            <div class="isian">
                <label for="ruang">Ruang</label>
                <input id="ruang" name="ruang" value="{{ old('ruang', $mataKuliah->ruang) }}" placeholder="Contoh: Ruang F.2.3"
                       @class(['salah' => $errors->has('ruang')]) required>
                @error('ruang') <div class="galat">{{ $message }}</div> @enderror
            </div>

            <div class="isian penuh">
                <label for="nama">Nama mata kuliah</label>
                <input id="nama" name="nama" value="{{ old('nama', $mataKuliah->nama) }}"
                       @class(['salah' => $errors->has('nama')]) required>
                @error('nama') <div class="galat">{{ $message }}</div> @enderror
            </div>

            <div class="isian penuh">
                <label for="dosen_id">Dosen pengampu</label>
                <select id="dosen_id" name="dosen_id" @class(['salah' => $errors->has('dosen_id')]) required>
                    <option value="">Pilih dosen</option>
                    @foreach ($daftarDosen as $d)
                        <option value="{{ $d->id }}" @selected(old('dosen_id', $mataKuliah->dosen_id) == $d->id)>{{ $d->nama }}</option>
                    @endforeach
                </select>
                @error('dosen_id') <div class="galat">{{ $message }}</div> @enderror
            </div>

            <div class="isian penuh">
                <label for="hari">Hari</label>
                <select id="hari" name="hari" @class(['salah' => $errors->has('hari')]) required>
                    <option value="">Pilih hari</option>
                    @foreach ($daftarHari as $h)
                        <option value="{{ $h }}" @selected(old('hari', $mataKuliah->hari) === $h)>{{ $h }}</option>
                    @endforeach
                </select>
                @error('hari') <div class="galat">{{ $message }}</div> @enderror
            </div>

            <div class="isian">
                <label for="jam_mulai">Jam mulai</label>
                <input id="jam_mulai" name="jam_mulai" type="time"
                       value="{{ old('jam_mulai', $mataKuliah->jam_mulai ? substr($mataKuliah->jam_mulai, 0, 5) : '') }}"
                       @class(['salah' => $errors->has('jam_mulai')]) required>
                @error('jam_mulai') <div class="galat">{{ $message }}</div> @enderror
            </div>

            <div class="isian">
                <label for="jam_selesai">Jam selesai</label>
                <input id="jam_selesai" name="jam_selesai" type="time"
                       value="{{ old('jam_selesai', $mataKuliah->jam_selesai ? substr($mataKuliah->jam_selesai, 0, 5) : '') }}"
                       @class(['salah' => $errors->has('jam_selesai')]) required>
                @error('jam_selesai') <div class="galat">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="aksi-form">
            <a class="tombol tombol-garis" href="{{ route('admin.mata-kuliah.index') }}">Batal</a>
            <button type="submit" class="tombol tombol-utama">Simpan</button>
        </div>
    </form>
@endsection