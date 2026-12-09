@extends('layouts.app')

@section('judul', 'Riwayat Kehadiran')

@push('gaya')
    <link rel="stylesheet" href="{{ asset('css/mahasiswa.css') }}">
@endpush

@section('isi')
    @include('mahasiswa._nav', ['aktif' => 'riwayat'])

    <div class="kepala-halaman">
        <h1>Riwayat kehadiran</h1>
        <p class="keterangan">Status kehadiranmu di setiap pertemuan.</p>
    </div>

    @foreach ($rekap as $r)
        @php $kurang = $r['persen'] !== null && $r['persen'] < 75; @endphp
        <section class="kartu riwayat-mk">
            <div class="baris-persen">
                <div>
                    <h2>{{ $r['mk']->nama }}</h2>
                    <p>{{ $r['mk']->kode }}, {{ $r['hadir'] }} dari {{ $r['total'] }} pertemuan</p>
                </div>
                <strong @class(['kurang' => $kurang])>{{ $r['persen'] === null ? '–' : $r['persen'] . '%' }}</strong>
            </div>
            <div class="meter"><i @class(['kurang' => $kurang]) style="width: {{ $r['persen'] ?? 0 }}%"></i></div>

            @if ($r['pertemuan']->isEmpty())
                <p class="kosong">Belum ada pertemuan.</p>
            @else
                <ul class="daftar-pertemuan">
                    @foreach ($r['pertemuan'] as $p)
                        @php
                            $warna = match ($p['status']) {
                                'Hadir' => 'lencana-hijau',
                                'Alfa' => 'lencana-merah',
                                default => 'lencana-emas',
                            };
                        @endphp
                        <li>
                            <span>
                                <b>Pertemuan {{ $p['ke'] }}</b>
                                <small>{{ $p['tanggal'] }}{{ $p['waktu'] ? ', scan pukul ' . $p['waktu'] : '' }}</small>
                            </span>
                            <span class="lencana {{ $warna }}">{{ $p['status'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach
@endsection