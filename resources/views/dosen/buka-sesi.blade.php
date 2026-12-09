@extends('layouts.app')

@section('judul', 'Buka Sesi Absen')

@section('isi')
    <a class="kembali" href="{{ route('dosen.beranda') }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        Kembali ke dashboard
    </a>

    <div class="kepala-halaman">
        <h1>Buka sesi absen</h1>
        <p class="keterangan">{{ $mataKuliah->nama }} ({{ $mataKuliah->kode }}), {{ $mataKuliah->ruang }}</p>
    </div>

    <form class="kartu formulir" method="POST" action="{{ route('dosen.sesi.buka', $mataKuliah) }}">
        @csrf

        @if ($errors->any())
            <div class="pesan galat" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="bidang">
            <label class="judul" for="pertemuan">Pertemuan ke</label>
            <select id="pertemuan" name="pertemuan">
                @for ($i = 1; $i <= 16; $i++)
                    <option value="{{ $i }}"
                            @selected(old('pertemuan', $pertemuanBerikutnya) == $i)
                            @disabled(in_array($i, $sudahDipakai))>
                        {{ $i }}{{ in_array($i, $sudahDipakai) ? ' (sudah dilaksanakan)' : '' }}
                    </option>
                @endfor
            </select>
        </div>

        <fieldset class="bidang">
            <legend>Radius absen dari posisi Anda</legend>
            <div class="pilihan">
                @foreach ($pilihanRadius as $r)
                    <label class="pil">
                        <input type="radio" name="radius_meter" value="{{ $r }}" @checked(old('radius_meter', 10) == $r)>
                        <span>{{ $r }} meter</span>
                    </label>
                @endforeach
            </div>
            <p class="bantu">10 meter cukup untuk ruang kelas sekitar 10 x 10 meter jika Anda berada di depan kelas. Pilih radius lebih besar untuk ruang yang lebih luas.</p>
        </fieldset>

        <div class="bidang">
            <span class="label">Lokasi kelas</span>
            <div class="lokasi" id="kotak-lokasi" data-keadaan="memuat">
                <span id="teks-lokasi">Mengambil lokasi…</span>
                <button type="button" class="tombol tombol-garis tombol-kecil" id="ulang-lokasi" hidden>Coba lagi</button>
            </div>
            <p class="bantu">Lokasi Anda saat ini dijadikan titik tengah kelas. Ketepatan lokasi harus maksimal ±{{ $akurasiMaks }} meter.</p>

            <div class="bantu awas" id="petunjuk-hp" hidden>
                <b>Lokasi laptop kurang tepat.</b> Laptop biasanya tidak memiliki GPS. Agar lokasi kelas terbaca dengan tepat:
                <ol style="margin:6px 0 0; padding-left:18px;">
                    <li>Buka Presensi QR di HP, login dengan akun yang sama, lalu buka sesi dari HP.</li>
                    <li>Setelah sesi terbuka, kembali ke laptop ini lalu muat ulang dashboard.</li>
                    <li>Klik <b>Kembali ke layar QR</b> untuk menampilkan QR di proyektor.</li>
                </ol>
            </div>
            <p class="bantu awas" id="peringatan-radius" hidden></p>
        </div>

        <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
        <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">
        <input type="hidden" name="akurasi_meter" id="akurasi" value="{{ old('akurasi_meter') }}">

        <div class="aksi-form">
            <a class="tombol tombol-garis" href="{{ route('dosen.beranda') }}">Batal</a>
            <button type="submit" class="tombol tombol-utama" id="tombol-mulai" disabled>Mulai sesi</button>
        </div>
    </form>
@endsection

@push('skrip')
<script>
(function () {
    const AKURASI_MAKS = @json($akurasiMaks);

    const kotak = document.getElementById('kotak-lokasi');
    const teks = document.getElementById('teks-lokasi');
    const ulang = document.getElementById('ulang-lokasi');
    const tombol = document.getElementById('tombol-mulai');
    const petunjukHp = document.getElementById('petunjuk-hp');
    const peringatanRadius = document.getElementById('peringatan-radius');
    const lat = document.getElementById('latitude');
    const lng = document.getElementById('longitude');
    const akurasi = document.getElementById('akurasi');

    function radius() {
        return Number(document.querySelector('input[name="radius_meter"]:checked').value);
    }

    // Peringatan ringan jika akurasi masih lebih besar dari radius yang dipilih
    function cekRadius() {
        const a = Number(akurasi.value);
        if (akurasi.value && a <= AKURASI_MAKS && a > radius()) {
            peringatanRadius.hidden = false;
            peringatanRadius.textContent = 'Ketepatan lokasi sekitar ±' + a + ' meter, sedikit lebih besar dari radius ' + radius() +
                ' meter. Sebagian mahasiswa di kelas mungkin ditolak. Pertimbangkan radius ' + Math.min(20, Math.ceil(a / 5) * 5) + ' meter.';
        } else {
            peringatanRadius.hidden = true;
        }
    }

    function gagal(pesan) {
        kotak.dataset.keadaan = 'gagal';
        teks.textContent = pesan;
        ulang.textContent = 'Coba lagi';
        ulang.hidden = false;
        tombol.disabled = true;
    }

    function ambilLokasi() {
        ulang.hidden = true;
        petunjukHp.hidden = true;
        peringatanRadius.hidden = true;
        kotak.dataset.keadaan = 'memuat';
        teks.textContent = 'Mengambil lokasi…';
        tombol.disabled = true;

        if (!window.isSecureContext) {
            return gagal('Lokasi hanya bisa dibaca jika aplikasi dibuka lewat https:// atau http://127.0.0.1.');
        }
        if (!('geolocation' in navigator)) {
            return gagal('Browser ini tidak bisa membaca lokasi.');
        }

        navigator.geolocation.getCurrentPosition(function (posisi) {
            const a = Math.round(posisi.coords.accuracy);
            lat.value = posisi.coords.latitude.toFixed(7);
            lng.value = posisi.coords.longitude.toFixed(7);
            akurasi.value = a;

            ulang.textContent = 'Ambil ulang';
            ulang.hidden = false;

            if (a > AKURASI_MAKS) {
                // Lokasi terlalu meleset: tombol dikunci
                kotak.dataset.keadaan = 'gagal';
                teks.textContent = 'Lokasi kurang tepat (sekitar ±' + a + ' meter). Batas maksimal ±' + AKURASI_MAKS + ' meter.';
                petunjukHp.hidden = false;
                tombol.disabled = true;
                return;
            }

            kotak.dataset.keadaan = 'siap';
            teks.textContent = 'Lokasi kelas terbaca (ketepatan sekitar ±' + a + ' meter).';
            tombol.disabled = false;
            cekRadius();
        }, function (galat) {
            const pesan = {
                1: 'Akses lokasi ditolak. Izinkan lokasi untuk situs ini di pengaturan browser, lalu coba lagi.',
                2: 'Lokasi tidak tersedia. Pastikan GPS atau layanan lokasi menyala.',
                3: 'Waktu mengambil lokasi habis. Coba lagi.'
            }[galat.code] || 'Lokasi gagal dibaca.';
            gagal(pesan);
        }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
    }

    ulang.addEventListener('click', ambilLokasi);
    document.querySelectorAll('input[name="radius_meter"]').forEach(function (r) {
        r.addEventListener('change', cekRadius);
    });
    ambilLokasi();
})();
</script>
@endpush