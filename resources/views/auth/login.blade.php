<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | Presensi QR Universitas Malikussaleh</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body>
<main class="portal">

    {{-- ===== Kolom kiri: identitas kampus ===== --}}
    <section class="portal-brand">
        <div class="identitas">
            @if (file_exists(public_path('images/lambang-unimal.png')))
                <span class="lambang">
                    <img src="{{ asset('images/lambang-unimal.png') }}" alt="Lambang Universitas Malikussaleh">
                </span>
            @else
                <span class="logo-qr" aria-hidden="true">QR</span>
            @endif
            <div>
                <strong>Universitas Malikussaleh</strong>
                <span>Program Studi Teknik Informatika</span>
            </div>
        </div>

        <div class="sambutan">
            <h1>Presensi kuliah yang jujur, cukup dengan satu scan.</h1>
            <p>Presensi QR mencatat kehadiran mahasiswa melalui QR code di layar dosen, lengkap dengan pengaman anti titip absen.</p>

            <ul class="fitur">
                <li>
                    <span class="ikon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3M21 14v.01M14 21h3M21 18v3"/></svg>
                    </span>
                    <span><b>QR berganti setiap 15 detik</b><small>Foto QR yang dikirim ke teman tidak bisa dipakai.</small></span>
                </li>
                <li>
                    <span class="ikon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/></svg>
                    </span>
                    <span><b>Satu akun, satu HP</b><small>Absen hanya dari HP yang terdaftar atas nama mahasiswa.</small></span>
                </li>
                <li>
                    <span class="ikon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                    </span>
                    <span><b>Harus berada di dalam kelas</b><small>Absen diterima dalam radius 10–20 meter dari lokasi dosen.</small></span>
                </li>
            </ul>
        </div>

        <p class="kaki-brand">&copy; {{ date('Y') }} Program Studi Teknik Informatika, Fakultas Teknik, Universitas Malikussaleh</p>

        {{-- Hiasan pola QR di pojok --}}
        <svg class="motif" viewBox="0 0 29 29" aria-hidden="true">
            <g fill="#E8A71C">
                <path d="M0 0h7v7H0zM1 1v5h5V1zM2 2h3v3H2z" fill-rule="evenodd"/>
                <path d="M22 0h7v7h-7zM23 1v5h5V1zM24 2h3v3h-3z" fill-rule="evenodd"/>
                <path d="M0 22h7v7H0zM1 23v5h5v-5zM2 24h3v3H2z" fill-rule="evenodd"/>
                <rect x="9" y="1" width="2" height="1"/><rect x="13" y="0" width="1" height="3"/><rect x="16" y="2" width="3" height="1"/>
                <rect x="9" y="4" width="1" height="3"/><rect x="11" y="5" width="3" height="1"/><rect x="17" y="5" width="2" height="2"/>
                <rect x="0" y="9" width="3" height="1"/><rect x="4" y="10" width="2" height="2"/><rect x="8" y="9" width="2" height="1"/>
                <rect x="12" y="9" width="1" height="4"/><rect x="15" y="10" width="3" height="1"/><rect x="20" y="9" width="2" height="1"/>
                <rect x="24" y="9" width="1" height="3"/><rect x="26" y="10" width="3" height="1"/><rect x="1" y="14" width="1" height="3"/>
                <rect x="3" y="15" width="3" height="1"/><rect x="8" y="13" width="2" height="3"/><rect x="14" y="14" width="1" height="1"/>
                <rect x="16" y="13" width="2" height="2"/><rect x="20" y="13" width="1" height="4"/><rect x="23" y="15" width="3" height="1"/>
                <rect x="27" y="14" width="2" height="2"/><rect x="0" y="19" width="2" height="1"/><rect x="4" y="18" width="1" height="2"/>
                <rect x="9" y="18" width="3" height="1"/><rect x="13" y="17" width="1" height="3"/><rect x="16" y="18" width="2" height="1"/>
                <rect x="22" y="18" width="2" height="2"/><rect x="26" y="19" width="1" height="2"/><rect x="9" y="22" width="1" height="3"/>
                <rect x="11" y="23" width="2" height="2"/><rect x="15" y="22" width="3" height="1"/><rect x="20" y="22" width="1" height="2"/>
                <rect x="22" y="24" width="3" height="1"/><rect x="26" y="23" width="2" height="2"/><rect x="10" y="27" width="3" height="1"/>
                <rect x="15" y="26" width="1" height="3"/><rect x="18" y="25" width="2" height="2"/><rect x="22" y="27" width="2" height="2"/>
                <rect x="26" y="27" width="3" height="1"/>
            </g>
        </svg>
    </section>

    {{-- ===== Kolom kanan: formulir masuk ===== --}}
    <section class="portal-form">
        <div class="kotak">
            @if (file_exists(public_path('images/logo-unimal.png')))
                <img class="logo-form" src="{{ asset('images/logo-unimal.png') }}" alt="Logo Universitas Malikussaleh">
            @endif
            <h2>Masuk ke Presensi QR</h2>
            <p class="sub">Mahasiswa masuk dengan NIM. Dosen dan admin masuk dengan email kampus.</p>

            @if (session('status'))
                <div class="pesan info" role="status">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @error('identitas')
                <div class="pesan galat" role="alert">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
                    <span>{{ $message }}</span>
                </div>
            @enderror

            <form method="POST" action="{{ route('login.proses') }}" novalidate>
                @csrf

                <div class="bidang">
                    <label for="identitas">NIM atau email</label>
                    <div class="masukan">
                        <svg class="depan" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        <input id="identitas" name="identitas" type="text" value="{{ old('identitas') }}"
                               placeholder="Contoh: 220170101" autocomplete="username" autofocus required
                               class="@error('identitas') salah @enderror">
                    </div>
                </div>

                <div class="bidang">
                    <label for="password">Kata sandi</label>
                    <div class="masukan">
                        <svg class="depan" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        <input id="password" name="password" type="password" placeholder="Masukkan kata sandi"
                               autocomplete="current-password" required
                               class="@error('password') salah @enderror">
                        <button type="button" class="lihat" aria-label="Tampilkan kata sandi" aria-controls="password">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    @error('password')
                        <div class="galat-kecil">{{ $message }}</div>
                    @enderror
                </div>

                <div class="baris">
                    <label class="cek">
                        <input type="checkbox" name="ingat" value="1" {{ old('ingat') ? 'checked' : '' }}>
                        Ingat saya
                    </label>
                    <span class="catatan">Lupa kata sandi? Hubungi admin prodi.</span>
                </div>

                <button type="submit" class="tombol">
                    Masuk
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                </button>
            </form>

            <p class="bantuan">Mengalami kendala saat masuk? Hubungi bagian akademik Fakultas Teknik Universitas Malikussaleh.</p>
        </div>
    </section>
</main>

<script>
    // Tombol tampilkan / sembunyikan kata sandi
    document.querySelector('.lihat').addEventListener('click', function () {
        const input = document.getElementById('password');
        const tampil = input.type === 'password';
        input.type = tampil ? 'text' : 'password';
        this.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    });
</script>
</body>
</html>