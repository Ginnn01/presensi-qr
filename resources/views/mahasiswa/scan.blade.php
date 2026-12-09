@extends('layouts.app')

@section('judul', 'Scan QR')

@push('gaya')
    <link rel="stylesheet" href="{{ asset('css/mahasiswa.css') }}">
@endpush

@section('isi')
    @include('mahasiswa._nav', ['aktif' => 'scan'])

    <div class="kepala-halaman">
        <h1>Scan QR presensi</h1>
        <p class="keterangan">Arahkan kamera ke QR yang tampil di layar dosen.</p>
    </div>

    <div class="scan-wadah">
        <div class="status-lokasi" id="status-lokasi" data-keadaan="memuat" role="status">
            <span class="titik" aria-hidden="true"></span>
            <span id="teks-lokasi">Mengambil lokasi…</span>
        </div>

        <div class="kamera" id="area-kamera">
            <div id="pembaca"></div>
            <p class="petunjuk-kamera" id="teks-kamera">Kamera menyala setelah lokasi terbaca.</p>
        </div>

        <div class="hasil" id="hasil" hidden>
            <div class="hasil-ikon" id="hasil-ikon" aria-hidden="true"></div>
            <h2 id="hasil-judul"></h2>
            <p id="hasil-pesan"></p>
            <dl class="hasil-rincian" id="hasil-rincian" hidden></dl>
            <div class="hasil-aksi">
                <button type="button" class="tombol tombol-utama" id="scan-lagi">Scan lagi</button>
                <a class="tombol tombol-garis" href="{{ route('mahasiswa.beranda') }}">Ke beranda</a>
            </div>
        </div>
    </div>
@endsection

@push('skrip')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(function () {
    const URL_PROSES = @json(route('mahasiswa.scan.proses'));
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const AKURASI_MAKS = @json($akurasiMaks);
    const el = function (id) { return document.getElementById(id); };

    let posisi = null;
    let pemindai = null;
    let kameraJalan = false;
    let sedangKirim = false;

    // Kode unik HP, disimpan di browser HP ini
    function idPerangkat() {
        try {
            let id = localStorage.getItem('presensiqr_id_hp');
            if (!id) {
                id = window.crypto && crypto.randomUUID
                    ? crypto.randomUUID()
                    : Date.now().toString(36) + Math.random().toString(36).slice(2);
                localStorage.setItem('presensiqr_id_hp', id);
            }
            return id;
        } catch (e) {
            return null;
        }
    }

    // Nama HP untuk ditampilkan ke admin
    async function bacaNamaPerangkat() {
        try {
            if (navigator.userAgentData && navigator.userAgentData.getHighEntropyValues) {
                const v = await navigator.userAgentData.getHighEntropyValues(['model']);
                if (v.model) return v.model;
            }
        } catch (e) {}
        const ua = navigator.userAgent;
        const m = ua.match(/Android [\d.]+; ([^;)]+?)(?: Build|\))/);
        if (m && m[1].trim() !== 'K') return m[1].trim();
        if (/iPhone/.test(ua)) return 'iPhone';
        if (/Android/.test(ua)) return 'HP Android';
        return 'Perangkat lain';
    }
    const namaPerangkat = bacaNamaPerangkat();

    function aturLokasi(keadaan, teks) {
        el('status-lokasi').dataset.keadaan = keadaan;
        el('teks-lokasi').textContent = teks;
    }

    // Membaca lokasi terus-menerus agar selalu yang terbaru
    function mulaiLokasi() {
        if (!window.isSecureContext) {
            aturLokasi('gagal', 'Buka aplikasi lewat alamat https:// agar lokasi dan kamera bisa dipakai.');
            el('teks-kamera').textContent = 'Kamera tidak bisa dipakai di alamat ini.';
            return;
        }
        if (!('geolocation' in navigator)) {
            aturLokasi('gagal', 'Browser ini tidak bisa membaca lokasi.');
            return;
        }

        navigator.geolocation.watchPosition(function (p) {
            posisi = p.coords;
            const a = Math.round(p.coords.accuracy);
            if (a <= AKURASI_MAKS) {
                aturLokasi('siap', 'Lokasi siap (ketepatan ±' + a + ' meter)');
            } else {
                aturLokasi('kurang', 'Menunggu lokasi lebih tepat (sekarang ±' + a + ' meter)');
            }
            if (!kameraJalan && el('hasil').hidden) mulaiKamera();
        }, function (galat) {
            const pesan = {
                1: 'Akses lokasi ditolak. Izinkan lokasi untuk situs ini, lalu muat ulang halaman.',
                2: 'Lokasi tidak tersedia. Nyalakan GPS di HP.',
                3: 'Lokasi belum terbaca. Pastikan GPS menyala.'
            }[galat.code] || 'Lokasi gagal dibaca.';
            aturLokasi('gagal', pesan);
        }, { enableHighAccuracy: true, maximumAge: 5000, timeout: 20000 });
    }

    function mulaiKamera() {
        if (typeof Html5Qrcode === 'undefined') {
            el('teks-kamera').textContent = 'Pemindai QR gagal dimuat. Periksa koneksi internet, lalu muat ulang halaman.';
            return;
        }
        kameraJalan = true;
        el('teks-kamera').textContent = 'Menyalakan kamera…';
        pemindai = pemindai || new Html5Qrcode('pembaca');

        pemindai.start(
            { facingMode: 'environment' },
            {
                fps: 10,
                qrbox: function (w, h) {
                    const s = Math.floor(Math.min(w, h) * 0.7);
                    return { width: s, height: s };
                }
            },
            terbaca,
            function () {}
        ).then(function () {
            el('teks-kamera').textContent = 'Arahkan kamera ke QR di layar dosen.';
        }).catch(function () {
            kameraJalan = false;
            el('teks-kamera').textContent = 'Kamera tidak bisa dibuka. Izinkan akses kamera untuk situs ini, lalu muat ulang halaman.';
        });
    }

    // Dijalankan saat QR berhasil terbaca kamera
    async function terbaca(isiQr) {
        if (sedangKirim) return;
        sedangKirim = true;

        try { await pemindai.stop(); } catch (e) {}
        kameraJalan = false;
        el('teks-kamera').textContent = 'Memeriksa kehadiran…';

        let hasil;
        try {
            const respon = await fetch(URL_PROSES, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({
                    isi_qr: isiQr,
                    latitude: posisi ? posisi.latitude : null,
                    longitude: posisi ? posisi.longitude : null,
                    akurasi: posisi ? Math.round(posisi.accuracy) : null,
                    id_hp: idPerangkat(),
                    nama_hp: await namaPerangkat
                })
            });

            if (respon.status === 419) {
                hasil = { jenis: 'info', judul: 'Sesi login berakhir', pesan: 'Muat ulang halaman, lalu login lagi.' };
            } else if (!respon.ok) {
                throw new Error(respon.status);
            } else {
                hasil = await respon.json();
            }
        } catch (e) {
            hasil = { jenis: 'info', judul: 'Koneksi bermasalah', pesan: 'Kehadiran belum terkirim. Periksa internet, lalu scan lagi.' };
        }

        tampilkanHasil(hasil);
        sedangKirim = false;
    }

    function tampilkanHasil(h) {
        el('area-kamera').hidden = true;
        el('hasil').hidden = false;
        el('hasil').dataset.jenis = h.jenis;
        el('hasil-ikon').textContent = h.jenis === 'berhasil' ? '✓' : (h.jenis === 'ditolak' ? '✕' : 'i');
        el('hasil-judul').textContent = h.judul;
        el('hasil-pesan').textContent = h.pesan;

        const daftar = el('hasil-rincian');
        daftar.innerHTML = '';
        Object.entries(h.rincian || {}).forEach(function ([kunci, nilai]) {
            const dt = document.createElement('dt');
            const dd = document.createElement('dd');
            dt.textContent = kunci;
            dd.textContent = nilai;
            daftar.append(dt, dd);
        });
        daftar.hidden = daftar.children.length === 0;
    }

    el('scan-lagi').addEventListener('click', function () {
        el('hasil').hidden = true;
        el('area-kamera').hidden = false;
        mulaiKamera();
    });

    mulaiLokasi();
})();
</script>
@endpush