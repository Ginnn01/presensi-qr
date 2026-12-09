@extends('layouts.app')

@section('judul', 'Sesi Absen')

@section('isi')
    <div class="kepala-sesi">
        <div>
            <h1>{{ $sesi->mataKuliah->nama }}</h1>
            <p class="keterangan">
                Pertemuan {{ $sesi->pertemuan }}, {{ $sesi->mataKuliah->ruang }}.
                Sesi dibuka pukul {{ $sesi->dibuka_at->format('H.i') }}, radius {{ $sesi->radius_meter }} meter.
            </p>
        </div>
        <div class="aksi-sesi">
            <button type="button" class="tombol tombol-garis" id="layar-penuh">Layar penuh</button>
            <form method="POST" action="{{ route('dosen.sesi.tutup', $sesi) }}"
                  onsubmit="return confirm('Tutup sesi absen sekarang? Mahasiswa tidak bisa absen lagi setelah sesi ditutup.')">
                @csrf
                <button type="submit" class="tombol tombol-bahaya">Tutup sesi</button>
            </form>
        </div>
    </div>

    <div class="sesi-grid">
        <section class="kartu-qr" aria-label="QR code presensi">
            <div class="qr" id="qr"><span class="memuat">Memuat QR…</span></div>
            <div class="hitung" id="hitung">15</div>
            <div class="bilah"><i id="bilah"></i></div>
            <p class="kode">Kode: <b id="kode">------</b></p>
            <p class="koneksi" id="koneksi" hidden>Koneksi terputus. Mencoba lagi…</p>
        </section>

        <section class="panel">
            <div class="panel-kepala">
                <h2>Sudah hadir</h2>
                <span class="lencana lencana-hijau" id="jumlah-hadir">0</span>
            </div>
            <ul class="daftar-orang" id="daftar-hadir">
                <li class="kosong">Belum ada mahasiswa yang absen.</li>
            </ul>

            <div class="panel-kepala">
                <h2>Ditolak sistem</h2>
                <span class="lencana lencana-merah" id="jumlah-tolak">0</span>
            </div>
            <ul class="daftar-orang tolak" id="daftar-tolak">
                <li class="kosong">Belum ada absen yang ditolak.</li>
            </ul>
        </section>
    </div>
@endsection

@push('skrip')
<script>
(function () {
    const URL_DATA = @json(route('dosen.sesi.data', $sesi));
    const URL_BERANDA = @json(route('dosen.beranda'));
    const el = function (id) { return document.getElementById(id); };

    let kodeAktif = null;
    let berakhir = 0;
    let masa = 15000;
    let sedangMuat = false;
    const sudahTampil = { hadir: new Set(), tolak: new Set() };

    function aman(teks) {
        return String(teks ?? '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function inisial(nama) {
        return String(nama).split(' ').filter(Boolean).slice(0, 2).map(function (k) { return k[0]; }).join('').toUpperCase();
    }

    function isiDaftar(jenis, ul, data, teksKosong, keterangan) {
        if (!data.length) {
            ul.innerHTML = '<li class="kosong">' + teksKosong + '</li>';
            return;
        }
        const pertamaKali = sudahTampil[jenis].size === 0;
        ul.innerHTML = data.map(function (o) {
            const kunci = o.nama + '|' + o.waktu;
            const baru = !pertamaKali && !sudahTampil[jenis].has(kunci);
            sudahTampil[jenis].add(kunci);
            return '<li class="' + (baru ? 'baru' : '') + '">' +
                '<span class="inisial">' + aman(inisial(o.nama)) + '</span>' +
                '<span><b>' + aman(o.nama) + '</b><small>' + aman(keterangan(o)) + '</small></span>' +
                '<time>' + aman(o.waktu) + '</time></li>';
        }).join('');
    }

    async function muat() {
        if (sedangMuat) return;
        sedangMuat = true;
        try {
            const respon = await fetch(URL_DATA, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!respon.ok) throw new Error(respon.status);
            const d = await respon.json();

            if (d.status !== 'dibuka') {
                location.href = URL_BERANDA;
                return;
            }
            if (d.kode !== kodeAktif) {
                el('qr').innerHTML = d.qr;
                el('kode').textContent = d.kode;
                kodeAktif = d.kode;
            }
            masa = d.masa_ms;
            berakhir = Date.now() + d.sisa_ms;

            el('jumlah-hadir').textContent = d.hadir.length;
            el('jumlah-tolak').textContent = d.ditolak.length;
            isiDaftar('hadir', el('daftar-hadir'), d.hadir, 'Belum ada mahasiswa yang absen.', function (o) { return o.nim; });
            isiDaftar('tolak', el('daftar-tolak'), d.ditolak, 'Belum ada absen yang ditolak.', function (o) { return o.alasan; });
            el('koneksi').hidden = true;
        } catch (e) {
            el('koneksi').hidden = false;
        } finally {
            sedangMuat = false;
        }
    }

    // Hitung mundur, dan ambil QR baru saat waktunya habis
    setInterval(function () {
        const sisa = Math.max(0, berakhir - Date.now());
        el('hitung').textContent = Math.ceil(sisa / 1000);
        el('bilah').style.width = (sisa / masa * 100) + '%';
        if (berakhir && sisa === 0) muat();
    }, 200);

    // Perbarui daftar hadir setiap 3 detik
    setInterval(muat, 3000);
    muat();

    el('layar-penuh').addEventListener('click', function () {
        if (document.fullscreenElement) {
            document.exitFullscreen();
        } else if (document.documentElement.requestFullscreen) {
            document.documentElement.requestFullscreen();
        }
    });
})();
</script>
@endpush