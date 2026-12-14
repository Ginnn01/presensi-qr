@extends('layouts.app')

@section('judul', 'Riwayat Kehadiran')

@push('gaya')
    <link rel="stylesheet" href="{{ asset('css/mahasiswa.css') }}">
@endpush

@section('isi')
    @include('mahasiswa._nav', ['aktif' => 'riwayat'])

    <div class="kepala-halaman">
        <h1>Riwayat kehadiran</h1>
        <p class="keterangan">
            {{ $ringkasan['total'] }} pertemuan · {{ $ringkasan['hadir'] }} hadir
            @if ($ringkasan['izin']) · {{ $ringkasan['izin'] }} izin @endif
            @if ($ringkasan['sakit']) · {{ $ringkasan['sakit'] }} sakit @endif
            @if ($ringkasan['alfa']) · {{ $ringkasan['alfa'] }} alfa @endif
        </p>
    </div>

    {{-- ===== Saring per mata kuliah ===== --}}
    <nav class="saring" aria-label="Saring mata kuliah">
        <a href="{{ route('mahasiswa.riwayat') }}" @class(['aktif' => ! $mkDipilih])>Semua</a>
        @foreach ($rekap as $r)
            <a href="{{ route('mahasiswa.riwayat', ['mk' => $r['mk']->id]) }}" @class(['aktif' => $mkDipilih === (int) $r['mk']->id])>{{ $r['mk']->nama }}</a>
        @endforeach
    </nav>

    {{-- ===== Daftar pertemuan per tanggal ===== --}}
    @forelse ($kelompok as $tanggal => $daftar)
        <section class="grup-tanggal">
            <h2>{{ $tanggal }}</h2>
            <ul class="kartu daftar-riwayat">
                @foreach ($daftar as $p)
                    @php
                        [$warna, $lencana, $keterangan] = match ($p['status']) {
                            'Hadir' => ['', 'lencana-hijau', $p['waktu'] ? 'scan pukul ' . $p['waktu'] : 'hadir'],
                            'Alfa' => ['merah', 'lencana-merah', 'tidak presensi'],
                            'Berlangsung' => ['emas', 'lencana-emas', 'sesi sedang berjalan'],
                            default => ['emas', 'lencana-emas', 'diisi dosen'],
                        };
                    @endphp
                    <li>
                        <span class="ikon-status {{ $warna }}" aria-hidden="true">
                            @if ($p['status'] === 'Hadir')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                            @elseif ($p['status'] === 'Alfa')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                            @elseif ($p['status'] === 'Berlangsung')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            @else
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg>
                            @endif
                        </span>
                        <span class="teks">
                            <b>{{ $p['nama_mk'] }}</b>
                            <small>Pertemuan {{ $p['ke'] }} · {{ $keterangan }}</small>
                        </span>
                        <span class="lencana {{ $lencana }}">{{ $p['status'] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <div class="kartu kosong">Belum ada pertemuan.</div>
    @endforelse
@endsection