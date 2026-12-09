@extends('layouts.app')

@section('judul', 'Rekap Pertemuan ' . $sesi->pertemuan)

@push('gaya')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rekap.css') }}">
@endpush

@section('isi')
    <a class="kembali" href="{{ route('dosen.rekap.matkul', $sesi->mataKuliah) }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        Kembali ke rekap {{ $sesi->mataKuliah->nama }}
    </a>

    <div class="kepala-aksi">
        <div class="kepala-halaman">
            <h1>Rekap pertemuan {{ $sesi->pertemuan }}</h1>
            <p class="keterangan">
                {{ $sesi->mataKuliah->nama }}, {{ $sesi->dibuka_at->format('d/m/Y') }}.
                Dibuka pukul {{ $sesi->dibuka_at->format('H.i') }}{{ $sesi->ditutup_at ? ', ditutup pukul ' . $sesi->ditutup_at->format('H.i') : '' }}.
            </p>
        </div>
        <a class="tombol tombol-utama" href="{{ route('dosen.rekap.sesi.ekspor', $sesi) }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
            Ekspor Excel
        </a>
    </div>

    @if (session('galat'))
        <div class="pesan galat" role="alert">{{ session('galat') }}</div>
    @endif

    <div class="ringkas">
        <div class="kartu hadir"><b>{{ $jumlah['hadir'] }}</b><span>Hadir</span></div>
        <div class="kartu izin"><b>{{ $jumlah['izin'] }}</b><span>Izin</span></div>
        <div class="kartu sakit"><b>{{ $jumlah['sakit'] }}</b><span>Sakit</span></div>
        <div class="kartu alfa"><b>{{ $jumlah['alfa'] }}</b><span>Alfa</span></div>
        <div class="kartu tolak"><b>{{ $penolakan->count() }}</b><span>Upaya ditolak</span></div>
    </div>

    <div class="tabel-wadah">
        <table class="tabel">
            <thead>
                <tr><th style="width:56px;">No</th><th>Mahasiswa</th><th>Waktu scan</th><th>Status</th></tr>
            </thead>
            <tbody>
                @foreach ($baris as $i => $b)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td><b>{{ $b['mhs']->nama }}</b><small>{{ $b['mhs']->nomor_induk }}</small></td>
                        <td>{{ $b['waktu'] ?? '–' }}</td>
                        <td>
                            @if ($b['status'] === 'hadir')
                                <span class="lencana lencana-hijau">Hadir</span>
                            @else
                                <form method="POST" action="{{ route('dosen.rekap.status', $sesi) }}">
                                    @csrf
                                    <input type="hidden" name="mahasiswa_id" value="{{ $b['mhs']->id }}">
                                    <select name="status" onchange="this.form.submit()" aria-label="Status {{ $b['mhs']->nama }}">
                                        @foreach (['alfa' => 'Alfa', 'izin' => 'Izin', 'sakit' => 'Sakit'] as $nilai => $label)
                                            <option value="{{ $nilai }}" @selected($b['status'] === $nilai)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <noscript><button type="submit" class="tombol tombol-garis tombol-kecil">Simpan</button></noscript>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="bantu">Status Alfa bisa diubah menjadi Izin atau Sakit. Mahasiswa yang hadir lewat scan QR tidak bisa diubah.</p>

    <h2 class="judul-bagian">Percobaan absen yang ditolak</h2>
    @if ($penolakan->isEmpty())
        <div class="kartu kosong">Tidak ada percobaan absen yang ditolak pada pertemuan ini.</div>
    @else
        <div class="tabel-wadah">
            <table class="tabel">
                <thead>
                    <tr><th>Mahasiswa</th><th>Alasan</th><th>Waktu</th></tr>
                </thead>
                <tbody>
                    @foreach ($penolakan as $p)
                        <tr>
                            <td><b>{{ $p->mahasiswa->nama }}</b><small>{{ $p->mahasiswa->nomor_induk }}</small></td>
                            <td>{{ $labelAlasan[$p->alasan] ?? $p->alasan }}</td>
                            <td>{{ $p->waktu->format('H.i.s') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection