@extends('layouts.app')

@section('judul', 'Rekap ' . $mataKuliah->nama)

@push('gaya')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rekap.css') }}">
@endpush

@section('isi')
    <a class="kembali" href="{{ route('dosen.beranda') }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        Kembali ke dashboard
    </a>

    <div class="kepala-aksi">
        <div class="kepala-halaman">
            <h1>Rekap {{ $mataKuliah->nama }}</h1>
            <p class="keterangan">{{ $mataKuliah->kode }}, {{ $sesi->count() }} dari 16 pertemuan, {{ $jumlahMhs }} mahasiswa.</p>
        </div>
        @if ($sesi->isNotEmpty())
            <a class="tombol tombol-utama" href="{{ route('dosen.rekap.matkul.ekspor', $mataKuliah) }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
                Ekspor Excel semua pertemuan
            </a>
        @endif
    </div>

    <div class="tabel-wadah">
        <table class="tabel">
            <thead>
                <tr>
                    <th>Pertemuan</th>
                    <th>Tanggal</th>
                    <th class="angka">Hadir</th>
                    <th class="angka">Izin</th>
                    <th class="angka">Sakit</th>
                    <th class="angka">Alfa</th>
                    <th class="angka">Ditolak</th>
                    <th class="kanan">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sesi as $s)
                    <tr>
                        <td><b>Ke-{{ $s->pertemuan }}</b></td>
                        <td>{{ $s->dibuka_at->format('d/m/Y') }}<small>Pukul {{ $s->dibuka_at->format('H.i') }}</small></td>
                        <td class="angka">{{ $s->hadir_count }}</td>
                        <td class="angka">{{ $s->izin_count }}</td>
                        <td class="angka">{{ $s->sakit_count }}</td>
                        <td class="angka">{{ $s->status === 'ditutup' ? $s->alfa_count : '–' }}</td>
                        <td class="angka">{{ $s->penolakan_count }}</td>
                        <td>
                            <div class="aksi">
                                @if ($s->status === 'dibuka')
                                    <span class="lencana lencana-emas">Berlangsung</span>
                                    <a class="tombol tombol-garis tombol-kecil" href="{{ route('dosen.sesi.tampil', $s) }}">Layar QR</a>
                                @else
                                    <a class="tombol tombol-garis tombol-kecil" href="{{ route('dosen.rekap.sesi', $s) }}">Lihat rekap</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="kosong">Belum ada pertemuan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection