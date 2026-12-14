@extends('layouts.app')

@section('judul', 'Panel Admin')

@push('gaya')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
@endpush

@section('isi')
    @include('admin._nav', ['aktif' => 'beranda'])

    <div class="kepala-halaman">
        <h1>Panel admin</h1>
        <p class="keterangan">Kelola data mahasiswa, dosen, mata kuliah, dan HP terdaftar mahasiswa.</p>
    </div>

    {{-- ===== Kartu ringkasan ===== --}}
    <section class="ringkasan" aria-label="Ringkasan">
        <a class="kartu kartu-angka" href="{{ route('admin.pengguna.index', 'mahasiswa') }}">
            <span class="ikon-angka" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg>
            </span>
            <span>
                <span class="label">Mahasiswa</span>
                <span class="angka">{{ $jumlahMahasiswa }}</span>
                <span class="tautan">Kelola mahasiswa →</span>
            </span>
        </a>

        <a class="kartu kartu-angka" href="{{ route('admin.pengguna.index', 'dosen') }}">
            <span class="ikon-angka emas" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            </span>
            <span>
                <span class="label">Dosen</span>
                <span class="angka">{{ $jumlahDosen }}</span>
                <span class="tautan">Kelola dosen →</span>
            </span>
        </a>

        <a class="kartu kartu-angka" href="{{ route('admin.mata-kuliah.index') }}">
            <span class="ikon-angka" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/></svg>
            </span>
            <span>
                <span class="label">Mata kuliah</span>
                <span class="angka">{{ $jumlahMatkul }}</span>
                <span class="tautan">Kelola mata kuliah →</span>
            </span>
        </a>

        <div class="kartu kartu-angka">
            <span class="ikon-angka merah" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/></svg>
            </span>
            <div>
                <p class="label">HP belum terdaftar</p>
                <p class="angka">{{ $hpBelumTerdaftar }}</p>
                <p class="catatan">Terdaftar saat presensi pertama</p>
            </div>
        </div>
    </section>

    {{-- ===== Tombol tambah data ===== --}}
    <div class="aksi-cepat">
        <a class="tombol tombol-utama" href="{{ route('admin.pengguna.create', 'mahasiswa') }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah mahasiswa
        </a>
        <a class="tombol tombol-garis" href="{{ route('admin.pengguna.create', 'dosen') }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah dosen
        </a>
        <a class="tombol tombol-garis" href="{{ route('admin.mata-kuliah.create') }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah mata kuliah
        </a>
    </div>

    {{-- ===== Data mahasiswa ===== --}}
    <div class="kepala-bagian">
        <h2 class="judul-bagian">Data mahasiswa</h2>
        <a class="tautan-semua" href="{{ route('admin.pengguna.index', 'mahasiswa') }}">Lihat semua mahasiswa →</a>
    </div>

    @if ($daftarMahasiswa->isEmpty())
        <div class="kartu kosong">Belum ada data mahasiswa.</div>
    @else
        <div class="tabel-wadah">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>NIM</th>
                        <th>HP terdaftar</th>
                        <th class="kanan">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarMahasiswa as $m)
                        <tr>
                            <td><b>{{ $m->nama }}</b></td>
                            <td>{{ $m->nomor_induk }}</td>
                            <td>
                                @if ($m->id_hp)
                                    <span class="lencana lencana-hijau">Terdaftar{{ $m->nama_hp ? ' · ' . \Illuminate\Support\Str::limit($m->nama_hp, 22) : '' }}</span>
                                @else
                                    <span class="lencana lencana-emas">Belum terdaftar</span>
                                @endif
                            </td>
                            <td>
                                <div class="aksi">
                                    <a class="tombol tombol-garis tombol-kecil" href="{{ route('admin.pengguna.edit', ['peran' => 'mahasiswa', 'pengguna' => $m]) }}">Ubah</a>
                                    @if ($m->id_hp)
                                        <form method="POST" action="{{ route('admin.pengguna.reset-hp', ['peran' => 'mahasiswa', 'pengguna' => $m]) }}"
                                              onsubmit="return confirm('Reset HP milik {{ $m->nama }}? Mahasiswa ini harus presensi ulang untuk mendaftarkan HP baru.')">
                                            @csrf
                                            <button type="submit" class="tombol tombol-garis tombol-kecil">Reset HP</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- ===== Sesi yang sedang berjalan ===== --}}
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