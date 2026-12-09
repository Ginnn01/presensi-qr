<nav class="nav-admin" aria-label="Menu admin">
    <a href="{{ route('admin.beranda') }}" @class(['aktif' => $aktif === 'beranda'])>Beranda</a>
    <a href="{{ route('admin.pengguna.index', 'mahasiswa') }}" @class(['aktif' => $aktif === 'mahasiswa'])>Mahasiswa</a>
    <a href="{{ route('admin.pengguna.index', 'dosen') }}" @class(['aktif' => $aktif === 'dosen'])>Dosen</a>
    <a href="{{ route('admin.mata-kuliah.index') }}" @class(['aktif' => $aktif === 'matkul'])>Mata kuliah</a>
</nav>