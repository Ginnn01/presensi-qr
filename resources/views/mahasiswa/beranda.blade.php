@extends('layouts.app')

@section('judul', 'Beranda Mahasiswa')

@push('gaya')
    <link rel="stylesheet" href="{{ asset('css/mahasiswa.css') }}">
@endpush

@section('isi')
    @include('mahasiswa._nav', ['aktif' => 'beranda'])

    <div class="kepala-halaman">
        <h1>Halo, {{ $mhs->nama }}</h1>
        <p class="keterangan">NIM {{ $mhs->nomor_induk }}</p>
    </div>

    <h2 class="judul-bagian">Absen sekarang</h2>
    @forelse ($sesiAktif as $s)
        <article class="kartu sesi-buka">
            <div>
                <span class="lencana lencana-emas">Sesi absen dibuka</span>
                <h3>{{ $s->mataKuliah->nama }}</h3>
                <p>Pertemuan {{ $s->pertemuan }}, {{ $s->mataKuliah->ruang }}. Dibuka pukul {{ $s->dibuka_at->format('H.i') }}.</p>
            </div>
            @if (in_array($s->id, $sudahHadir))
                <span class="lencana lencana-hijau">Kamu sudah hadir</span>
            @else
                <a class="tombol tombol-utama" href="{{ route('mahasiswa.scan') }}">Scan QR</a>
            @endif
        </article>
    @empty
        <div class="kartu kosong">Belum ada sesi absen yang dibuka. Tunggu dosen membuka sesi di kelas.</div>
    @endforelse

    <h2 class="judul-bagian">Kehadiran per mata kuliah</h2>
    <div class="daftar-persen">
        @foreach ($rekap as $r)
            @php $kurang = $r['persen'] !== null && $r['persen'] < 75; @endphp
            <article class="kartu persen-mk">
                <div class="baris-persen">
                    <div>
                        <h3>{{ $r['mk']->nama }}</h3>
                        <p>{{ $r['hadir'] }} dari {{ $r['total'] }} pertemuan</p>
                    </div>
                    <strong @class(['kurang' => $kurang])>{{ $r['persen'] === null ? '–' : $r['persen'] . '%' }}</strong>
                </div>
                <div class="meter"><i @class(['kurang' => $kurang]) style="width: {{ $r['persen'] ?? 0 }}%"></i></div>
            </article>
        @endforeach
    </div>
    <p class="catatan-syarat">Kehadiran minimal 75% agar bisa mengikuti ujian.</p>

    <div class="kartu info-hp">
        HP terdaftar:
        <b>{{ $mhs->nama_hp ?? 'Belum ada. HP akan terdaftar otomatis saat kamu absen pertama kali.' }}</b>
    </div>
@endsection