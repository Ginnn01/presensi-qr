<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\MataKuliahController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\RekapController;
use Illuminate\Support\Facades\Route;

// Halaman awal langsung diarahkan ke login
Route::get('/', fn () => redirect()->route('login'));

// Hanya untuk yang belum login
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'tampilLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')   // maksimal 5 percobaan per menit
        ->name('login.proses');
});

// Hanya untuk yang sudah login
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // ===== Dosen =====
    Route::middleware('peran:dosen')->prefix('dosen')->name('dosen.')->group(function () {
        // Sesi absen dan layar QR
        Route::controller(DosenController::class)->group(function () {
            Route::get('/', 'beranda')->name('beranda');
            Route::get('/mata-kuliah/{mataKuliah}/buka-sesi', 'formBukaSesi')->name('sesi.form');
            Route::post('/mata-kuliah/{mataKuliah}/buka-sesi', 'bukaSesi')->name('sesi.buka');
            Route::get('/sesi/{sesi}', 'tampilSesi')->name('sesi.tampil');
            Route::get('/sesi/{sesi}/data', 'dataSesi')->name('sesi.data');
            Route::post('/sesi/{sesi}/tutup', 'tutupSesi')->name('sesi.tutup');
        });

        // Rekap dan ekspor Excel
        Route::controller(RekapController::class)->group(function () {
            Route::get('/mata-kuliah/{mataKuliah}/rekap', 'rekapMatkul')->name('rekap.matkul');
            Route::get('/mata-kuliah/{mataKuliah}/rekap/ekspor', 'eksporMatkul')->name('rekap.matkul.ekspor');
            Route::get('/sesi/{sesi}/rekap', 'rekapSesi')->name('rekap.sesi');
            Route::post('/sesi/{sesi}/status', 'ubahStatus')->name('rekap.status');
            Route::get('/sesi/{sesi}/rekap/ekspor', 'eksporSesi')->name('rekap.sesi.ekspor');
        });
    });

    // ===== Mahasiswa =====
    Route::middleware('peran:mahasiswa')->prefix('mahasiswa')->name('mahasiswa.')->controller(MahasiswaController::class)->group(function () {
        Route::get('/', 'beranda')->name('beranda');
        Route::get('/scan', 'scan')->name('scan');
        Route::post('/scan', 'prosesScan')
            ->middleware('throttle:20,1')   // mencegah scan beruntun
            ->name('scan.proses');
        Route::get('/riwayat', 'riwayat')->name('riwayat');
    });

    // ===== Admin =====
    Route::middleware('peran:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'beranda'])->name('beranda');

        // Data mahasiswa dan dosen ({peran} berisi "mahasiswa" atau "dosen")
        Route::prefix('pengguna/{peran}')->name('pengguna.')->controller(PenggunaController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{pengguna}/ubah', 'edit')->name('edit');
            Route::put('/{pengguna}', 'update')->name('update');
            Route::delete('/{pengguna}', 'destroy')->name('destroy');
            Route::post('/{pengguna}/reset-hp', 'resetHp')->name('reset-hp');
        });

        // Data mata kuliah
        Route::resource('mata-kuliah', MataKuliahController::class)
            ->except('show')
            ->parameters(['mata-kuliah' => 'mataKuliah']);
    });
});