<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Beranda') | Presensi QR</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('gaya')
</head>
<body>
<header class="topbar">
    <div class="topbar-isi">
        <a class="merek" href="{{ route(auth()->user()->peran . '.beranda') }}">
            @if (file_exists(public_path('images/lambang-unimal.png')))
                <span class="lambang">
                    <img src="{{ asset('images/lambang-unimal.png') }}" alt="Lambang Universitas Malikussaleh">
                </span>
            @else
                <span class="logo-qr" aria-hidden="true">QR</span>
            @endif
            <span>
                <strong>Presensi QR</strong>
                <small>Universitas Malikussaleh</small>
            </span>
        </a>

        <div class="akun">
            <div class="akun-teks">
                <b>{{ auth()->user()->nama }}</b>
                <small>{{ ucfirst(auth()->user()->peran) }}</small>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="tombol-keluar">Keluar</button>
            </form>
        </div>
    </div>
</header>

<main class="konten">
    @if (session('status'))
        <div class="pesan info" role="status">{{ session('status') }}</div>
    @endif

    @yield('isi')
</main>

<footer class="kaki">&copy; {{ date('Y') }} Program Studi Teknik Informatika, Fakultas Teknik, Universitas Malikussaleh</footer>

@stack('skrip')
</body>
</html>