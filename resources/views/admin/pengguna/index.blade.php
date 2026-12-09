@extends('layouts.app')

@section('judul', 'Data ' . $judul)

@push('gaya')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('isi')
    @php $labelNomor = $peran === 'mahasiswa' ? 'NIM' : 'NIDN'; @endphp

    @include('admin._nav', ['aktif' => $peran])

    <div class="kepala-halaman">
        <h1>Data {{ strtolower($judul) }}</h1>
        <p class="keterangan">
            {{ $pengguna->count() }} {{ strtolower($judul) }}{{ $cari !== '' ? ' sesuai pencarian "' . $cari . '"' : ' terdaftar' }}.
        </p>
    </div>

    @if (session('galat'))
        <div class="pesan galat" role="alert">{{ session('galat') }}</div>
    @endif

    <div class="bilah-alat">
        <form class="cari" method="GET" action="{{ route('admin.pengguna.index', $peran) }}" role="search">
            <input type="search" name="cari" value="{{ $cari }}"
                   placeholder="Cari nama, {{ $labelNomor }}, atau email" aria-label="Cari {{ strtolower($judul) }}">
            <button type="submit" class="tombol tombol-garis">Cari</button>
        </form>
        <a class="tombol tombol-utama" href="{{ route('admin.pengguna.create', $peran) }}">Tambah {{ strtolower($judul) }}</a>
    </div>

    <div class="tabel-wadah">
        <table class="tabel">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>{{ $labelNomor }}</th>
                    <th>{{ $peran === 'mahasiswa' ? 'HP terdaftar' : 'Mata kuliah diampu' }}</th>
                    <th class="kanan">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pengguna as $p)
                    <tr>
                        <td><b>{{ $p->nama }}</b><small>{{ $p->email }}</small></td>
                        <td>{{ $p->nomor_induk ?? '–' }}</td>
                        <td>
                            @if ($peran === 'mahasiswa')
                                @if ($p->id_hp)
                                    {{ $p->nama_hp ?: 'HP terdaftar' }}
                                @else
                                    <span class="lencana lencana-emas">Belum terdaftar</span>
                                @endif
                            @else
                                {{ $p->mata_kuliah_diampu_count }} mata kuliah
                            @endif
                        </td>
                        <td>
                            <div class="aksi">
                                @if ($peran === 'mahasiswa' && $p->id_hp)
                                    <form method="POST" action="{{ route('admin.pengguna.reset-hp', [$peran, $p]) }}"
                                          onsubmit="return confirm({{ Js::from('Reset HP ' . $p->nama . '? HP yang dipakai pada absen berikutnya akan menjadi HP terdaftar yang baru.') }})">
                                        @csrf
                                        <button type="submit" class="tombol tombol-garis tombol-kecil">Reset HP</button>
                                    </form>
                                @endif
                                <a class="tombol tombol-garis tombol-kecil" href="{{ route('admin.pengguna.edit', [$peran, $p]) }}">Ubah</a>
                                <form method="POST" action="{{ route('admin.pengguna.destroy', [$peran, $p]) }}"
                                      onsubmit="return confirm({{ Js::from('Hapus ' . $p->nama . '? Data absennya juga akan ikut terhapus.') }})">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="tombol tombol-hapus tombol-kecil">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="kosong">
                            {{ $cari !== '' ? 'Tidak ada data yang cocok dengan pencarian.' : 'Belum ada data ' . strtolower($judul) . '.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection