@extends('layouts.app')

@section('judul', 'Beranda')

@push('gaya')
    <link rel="stylesheet" href="{{ asset('css/mahasiswa.css') }}">
@endpush

@section('isi')
    @include('mahasiswa._nav', ['aktif' => 'beranda'])

    <div class="kepala-halaman">
        <h1>Halo, {{ $mhs->nama }}</h1>
        <p class="keterangan">
            NIM {{ $mhs->nomor_induk }} ·
            {{ $mhs->id_hp ? 'HP terdaftar: ' . ($mhs->nama_hp ?: 'HP terdaftar') : 'HP belum terdaftar' }}
        </p>
    </div>

    {{-- ===== Ringkasan kehadiran ===== --}}
    @php
        $persen = $ringkasan['persen'];
        $kurangTotal = $persen !== null && $persen < 75;
        $panjangLingkar = $persen !== null ? round(213.6 * $persen / 100, 1) : 0;
    @endphp
    <section class="kartu ringkas-hadir">
        <svg width="84" height="84" viewBox="0 0 84 84" role="img" aria-label="Kehadiran {{ $persen ?? 0 }} persen">
            <circle cx="42" cy="42" r="34" fill="none" stroke="#E6ECE8" stroke-width="9"/>
            <circle cx="42" cy="42" r="34" fill="none" stroke="{{ $kurangTotal ? '#C2372F' : '#0E7A3E' }}" stroke-width="9"
                    stroke-linecap="round" stroke-dasharray="{{ $panjangLingkar }} 214" transform="rotate(-90 42 42)"/>
            <text x="42" y="48" text-anchor="middle" font-size="18" font-weight="800" fill="#1B2A22">{{ $persen !== null ? $persen . '%' : '–' }}</text>
        </svg>
        <div class="ringkas-teks">
            <p class="label">Kehadiran semester ini · {{ $ringkasan['total'] }} pertemuan</p>
            <div class="hisa">
                <div class="h"><b>{{ $ringkasan['hadir'] }}</b><small>Hadir</small></div>
                <div class="i"><b>{{ $ringkasan['izin'] }}</b><small>Izin</small></div>
                <div class="s"><b>{{ $ringkasan['sakit'] }}</b><small>Sakit</small></div>
                <div class="a"><b>{{ $ringkasan['alfa'] }}</b><small>Alfa</small></div>
            </div>
        </div>
    </section>

    {{-- ===== Sesi yang sedang dibuka ===== --}}
    @forelse ($sesiAktif as $s)
        @if (in_array($s->id, $sudahHadir))
            <div class="kartu info-sesi selesai">
                <span class="ikon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                </span>
                <div>
                    <b>Kehadiran tercatat</b>
                    <span class="ket">{{ $s->mataKuliah->nama }} · pertemuan {{ $s->pertemuan }}</span>
                </div>
            </div>
        @else
            <a class="tombol-scan" href="{{ route('mahasiswa.scan') }}">
                <span class="ikon" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 12h10"/></svg>
                </span>
                <span class="teks">
                    <b>Scan QR presensi</b>
                    <small>Sesi dibuka: {{ $s->mataKuliah->nama }} · pertemuan {{ $s->pertemuan }}</small>
                </span>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            </a>
        @endif
    @empty
        <div class="kartu info-sesi">
            <span class="ikon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </span>
            <div>
                <b>Belum ada sesi absen yang dibuka</b>
                <span class="ket">Tombol scan akan muncul di sini saat dosen membuka sesi.</span>
            </div>
        </div>
    @endforelse

    {{-- ===== Kehadiran per mata kuliah ===== --}}
    <h2 class="judul-bagian">Mata kuliah</h2>
    <div class="daftar-persen">
        @foreach ($rekap as $r)
            @php $kurang = $r['persen'] !== null && $r['persen'] < 75; @endphp
            <div class="kartu persen-mk">
                <div class="baris-persen">
                    <div>
                        <h3>{{ $r['mk']->nama }}</h3>
                        <p>{{ $r['mk']->kode }} · {{ $r['hadir'] }} dari {{ $r['total'] }} pertemuan</p>
                    </div>
                    <strong @class(['kurang' => $kurang])>{{ $r['persen'] === null ? '–' : $r['persen'] . '%' }}</strong>
                </div>
                <div class="meter"><i @class(['kurang' => $kurang]) style="width: {{ $r['persen'] ?? 0 }}%"></i></div>
            </div>
        @endforeach
    </div>
    <p class="catatan-syarat">Persentase di bawah 75% ditandai merah.</p>
@endsection