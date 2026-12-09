@extends('layouts.app')

@section('judul', 'Dashboard Dosen')

@section('isi')
    <div class="kepala-halaman">
        <p class="tanggal">{{ $tanggal }}</p>
        <h1>Selamat datang, {{ $dosen->nama }}</h1>
        <p class="keterangan">Pilih mata kuliah, lalu buka sesi absen untuk menampilkan QR di proyektor.</p>
    </div>

    @if ($sesiAktif)
        <div class="sorotan">
            <div>
                <b>Sesi absen sedang berjalan</b>
                <span>{{ $sesiAktif->mataKuliah->nama }}, pertemuan {{ $sesiAktif->pertemuan }}. Dibuka pukul {{ $sesiAktif->dibuka_at->format('H.i') }}.</span>
            </div>
            <a class="tombol tombol-utama" href="{{ route('dosen.sesi.tampil', $sesiAktif) }}">Kembali ke layar QR</a>
        </div>
    @endif

    <h2 class="judul-bagian">Mata kuliah yang Anda ampu</h2>

    <div class="daftar-matkul">
        @forelse ($mataKuliah as $mk)
            @php
                $terakhir = $mk->sesiAbsen->max('pertemuan');
                $hariIni = $mk->hari === $namaHari;
            @endphp
            <article class="kartu matkul">
                <div>
                    <div class="matkul-judul">
                        <h3>{{ $mk->nama }}</h3>
                        @if ($hariIni)
                            <span class="lencana lencana-emas">Hari ini</span>
                        @endif
                    </div>
                    <p>{{ $mk->kode }}, {{ $mk->hari }} {{ substr($mk->jam_mulai, 0, 5) }}–{{ substr($mk->jam_selesai, 0, 5) }}, {{ $mk->ruang }}</p>
                    <p class="kecil">{{ $terakhir ? 'Pertemuan terakhir: ke-' . $terakhir : 'Belum ada pertemuan' }}</p>
                </div>

                <div style="display:flex; flex-wrap:wrap; gap:8px;">
                    @if ($mk->sesiAbsen->isNotEmpty())
                        <a class="tombol tombol-garis" href="{{ route('dosen.rekap.matkul', $mk) }}">Rekap</a>
                    @endif

                    @if ($sesiAktif && $sesiAktif->mata_kuliah_id === $mk->id)
                        <a class="tombol tombol-utama" href="{{ route('dosen.sesi.tampil', $sesiAktif) }}">Lanjutkan sesi</a>
                    @elseif ($sesiAktif)
                        <button type="button" class="tombol tombol-garis" disabled>Tutup sesi lain dulu</button>
                    @elseif ($terakhir >= 16)
                        <button type="button" class="tombol tombol-garis" disabled>16 pertemuan selesai</button>
                    @else
                        <a class="tombol tombol-utama" href="{{ route('dosen.sesi.form', $mk) }}">Buka sesi absen</a>
                    @endif
                </div>
            </article>
        @empty
            <div class="kartu kosong">Belum ada mata kuliah. Hubungi admin untuk menambahkan mata kuliah Anda.</div>
        @endforelse
    </div>
@endsection