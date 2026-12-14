@extends('layouts.app')

@section('judul', 'Dashboard Dosen')

@section('isi')
    <div class="kepala-halaman">
        <p class="tanggal">{{ $tanggal }}</p>
        <h1>{{ $salam }}, {{ $dosen->nama }}</h1>
        <p class="keterangan">Berikut ringkasan presensi mata kuliah yang Anda ampu.</p>
    </div>

    {{-- ===== Kartu ringkasan ===== --}}
    <section class="ringkasan" aria-label="Ringkasan">
        <div class="kartu kartu-angka">
            <span class="ikon-angka" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/></svg>
            </span>
            <div>
                <p class="label">Mata kuliah diampu</p>
                <p class="angka">{{ $ringkasan['matkul'] }}</p>
                <p class="catatan">Semester ini</p>
            </div>
        </div>

        <div class="kartu kartu-angka">
            <span class="ikon-angka emas" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3M21 14v.01M14 21h3M21 18v3"/></svg>
            </span>
            <div>
                <p class="label">Sesi absen dibuka</p>
                <p class="angka">{{ $ringkasan['sesi'] }}</p>
                <p class="catatan">Total semua pertemuan</p>
            </div>
        </div>

        <div class="kartu kartu-angka">
            <span class="ikon-angka" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/></svg>
            </span>
            <div>
                <p class="label">Rata-rata kehadiran</p>
                <p class="angka">{{ $ringkasan['rataRata'] !== null ? $ringkasan['rataRata'] . '%' : '–' }}</p>
                <p class="catatan">Dari sesi yang sudah ditutup</p>
            </div>
        </div>

        <div class="kartu kartu-angka">
            <span class="ikon-angka merah" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9.5 9.5 5 5M14.5 9.5l-5 5"/></svg>
            </span>
            <div>
                <p class="label">Titip absen ditolak</p>
                <p class="angka">{{ $ringkasan['ditolak'] }}</p>
                <p class="catatan">QR lama, HP lain, di luar radius</p>
            </div>
        </div>
    </section>

    {{-- ===== Sesi yang sedang berjalan ===== --}}
    @if ($sesiAktif)
        <div class="sorotan">
            <div class="sorotan-isi">
                <span class="titik-hidup" aria-hidden="true"></span>
                <div>
                    <b>Sesi sedang berjalan · {{ $sesiAktif->mataKuliah->nama }}</b>
                    <span>Pertemuan {{ $sesiAktif->pertemuan }} · dibuka pukul {{ $sesiAktif->dibuka_at->format('H.i') }} · {{ $sesiAktif->jumlah_hadir }} dari {{ $jumlahMahasiswa }} mahasiswa sudah hadir</span>
                </div>
            </div>
            <a class="tombol tombol-utama" href="{{ route('dosen.sesi.tampil', $sesiAktif) }}">Kembali ke layar QR</a>
        </div>
    @endif

    <div class="tata-dua">

        {{-- ===== Jadwal mengajar ===== --}}
        <section class="kolom-utama">
            <h2 class="judul-bagian">Jadwal mengajar</h2>

            <div class="daftar-matkul">
                @forelse ($mataKuliah as $mk)
                    @php
                        $terakhir = $mk->sesiAbsen->max('pertemuan');
                        $hariIni = $mk->hari === $namaHari;
                        $sedangBerjalan = $sesiAktif && $sesiAktif->mata_kuliah_id === $mk->id;
                        $persen = $persenMatkul[$mk->id] ?? null;
                    @endphp
                    <article class="kartu matkul">
                        <div class="matkul-info">
                            <div class="matkul-judul">
                                <span class="lencana lencana-hijau">{{ $mk->kode }}</span>
                                @if ($sedangBerjalan)
                                    <span class="lencana lencana-emas">Sesi dibuka</span>
                                @elseif ($hariIni)
                                    <span class="lencana lencana-emas">Hari ini</span>
                                @endif
                            </div>
                            <h3 class="nama-matkul">{{ $mk->nama }}</h3>
                            <p>{{ $mk->hari }} · {{ substr($mk->jam_mulai, 0, 5) }}–{{ substr($mk->jam_selesai, 0, 5) }} · {{ $mk->ruang }} · {{ $terakhir ? $mk->sesiAbsen->count() . ' pertemuan' : 'Belum ada pertemuan' }}</p>

                            @if ($persen !== null)
                                <div class="bilah-hadir {{ $persen < 80 ? 'rendah' : '' }}">
                                    <span class="jalur"><span class="isi" style="width: {{ $persen }}%"></span></span>
                                    <b>{{ $persen }}% hadir</b>
                                </div>
                            @else
                                <div class="bilah-hadir kosong">
                                    <span class="jalur"></span>
                                    <b>Belum ada sesi selesai</b>
                                </div>
                            @endif
                        </div>

                        <div class="aksi-matkul">
                            @if ($mk->sesiAbsen->isNotEmpty())
                                <a class="tombol tombol-garis" href="{{ route('dosen.rekap.matkul', $mk) }}">Rekap</a>
                            @endif

                            @if ($sedangBerjalan)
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
        </section>

        {{-- ===== Sesi terakhir ===== --}}
        <aside class="kolom-samping">
            <h2 class="judul-bagian">Sesi terakhir</h2>

            <div class="kartu">
                @if ($sesiTerakhir->isEmpty())
                    <p class="kosong">Belum ada sesi yang ditutup.</p>
                @else
                    <ul class="daftar-sesi">
                        @foreach ($sesiTerakhir as $s)
                            @php $rendah = $s->persen_hadir !== null && $s->persen_hadir < 80; @endphp
                            <li>
                                <a href="{{ route('dosen.rekap.sesi', $s) }}">
                                    <span class="kode-p {{ $rendah ? 'rendah' : '' }}">P{{ $s->pertemuan }}</span>
                                    <span class="teks">
                                        <b>{{ $s->mataKuliah->nama }}</b>
                                        <small>
                                            {{ $s->tanggal_pendek }} · {{ $s->jumlah_hadir }} hadir
                                            @if ($s->jumlah_izin) · {{ $s->jumlah_izin }} izin @endif
                                            @if ($s->jumlah_sakit) · {{ $s->jumlah_sakit }} sakit @endif
                                            @if ($s->jumlah_alfa) · {{ $s->jumlah_alfa }} alfa @endif
                                        </small>
                                    </span>
                                    <span class="persen {{ $rendah ? 'rendah' : '' }}">{{ $s->persen_hadir !== null ? $s->persen_hadir . '%' : '–' }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </aside>
    </div>
@endsection