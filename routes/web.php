<?php

use App\Http\Controllers\AkademikController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ForumDiskusiController;
use App\Http\Controllers\JenjangPendidikanController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\MataPelajaranController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\TugasController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return match (auth()->user()->role) {
            'admin'    => redirect()->route('admin.dashboard'),
            'pengajar' => redirect()->route('pengajar.dashboard'),
            default    => redirect()->route('siswa.dashboard'),
        };
    }
    return redirect()->route('login');
});

// Guest Only
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/register', [RegisterController::class, 'showForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);

    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
});

// PBI-04, PBI-05, PBI-06: Data Induk Akademik (Bagas)
Route::get('/akademik', [AkademikController::class, 'index'])->name('akademik.index');
Route::apiResource('jenjang', JenjangPendidikanController::class, [
    'parameters' => ['jenjang' => 'id'],
]);
Route::apiResource('mapel', MataPelajaranController::class, [
    'parameters' => ['mapel' => 'id'],
]);
Route::patch('kelas/{id}/status', [KelasController::class, 'toggleStatus']);
Route::apiResource('kelas', KelasController::class, [
    'parameters' => ['kelas' => 'id'],
]);

// Authenticated
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // ---------------------------------------------------------
    // ADMIN AREA (INF-02 Role: Admin)
    // ---------------------------------------------------------
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', fn () => view('dashboard.admin'))->name('dashboard');

        // PBI-19: Kelola Pengumuman
        Route::get('/pengumuman', [PengumumanController::class, 'indexAdmin'])->name('pengumuman.index');
        Route::post('/pengumuman', [PengumumanController::class, 'store'])->name('pengumuman.store');
        Route::put('/pengumuman/{id}', [PengumumanController::class, 'update'])->name('pengumuman.update');
        Route::patch('/pengumuman/{id}/status', [PengumumanController::class, 'updateStatus'])->name('pengumuman.status');
        Route::delete('/pengumuman/{id}', [PengumumanController::class, 'destroy'])->name('pengumuman.destroy');

        // PBI-01, PBI-02, PBI-03: Kelola Pengguna (Siswa, Pengajar, Keahlian - Tiara)
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
        Route::post('/pengguna/siswa', [PenggunaController::class, 'storeSiswa'])->name('pengguna.siswa.store');
        Route::delete('/pengguna/siswa/{id}', [PenggunaController::class, 'destroySiswa'])->name('pengguna.siswa.destroy');
        Route::post('/pengguna/pengajar', [PenggunaController::class, 'storePengajar'])->name('pengguna.pengajar.store');
        Route::delete('/pengguna/pengajar/{id}', [PenggunaController::class, 'destroyPengajar'])->name('pengguna.pengajar.destroy');
        Route::post('/pengguna/keahlian', [PenggunaController::class, 'storeKeahlian'])->name('pengguna.keahlian.store');
        Route::delete('/pengguna/keahlian/{id}', [PenggunaController::class, 'destroyKeahlian'])->name('pengguna.keahlian.destroy');
    });

    // ---------------------------------------------------------
    // PENGAJAR AREA (INF-02 Role: Pengajar)
    // ---------------------------------------------------------
    Route::middleware('role:pengajar')->prefix('pengajar')->name('pengajar.')->group(function () {
        Route::get('/dashboard', [TugasController::class, 'index'])->name('dashboard');
        Route::get('/pengumuman', [PengumumanController::class, 'indexPengajar'])->name('pengumuman');
    });

    // ---------------------------------------------------------
    // SISWA AREA (INF-02 Role: Siswa)
    // ---------------------------------------------------------
    Route::middleware('role:siswa')->prefix('siswa')->name('siswa.')->group(function () {
        Route::get('/dashboard', [TugasController::class, 'index'])->name('dashboard');
        Route::get('/pengumuman', [PengumumanController::class, 'indexSiswa'])->name('pengumuman');
    });

    // ---------------------------------------------------------
    // PBI-16: FORUM DISKUSI PUBLIK (BA-26 - Dzakki)
    // Dapat diakses oleh Siswa, Pengajar, dan Admin
    // ---------------------------------------------------------
    Route::prefix('forum-diskusi')->name('forum.')->group(function () {
        Route::get('/', [ForumDiskusiController::class, 'index'])->name('index');
        Route::post('/', [ForumDiskusiController::class, 'store'])->name('store');
        Route::get('/{id}', [ForumDiskusiController::class, 'show'])->name('show');
        Route::put('/{id}', [ForumDiskusiController::class, 'update'])->name('update');
        Route::patch('/{id}/status', [ForumDiskusiController::class, 'toggleStatus'])->name('toggle-status');
        Route::delete('/{id}', [ForumDiskusiController::class, 'destroy'])->name('destroy');

        Route::post('/{idTopik}/balasan', [ForumDiskusiController::class, 'storeBalasan'])->name('balasan.store');
        Route::patch('/{idTopik}/balasan/{idBalasan}/jawaban-utama', [ForumDiskusiController::class, 'terimaJawabanUtama'])->name('balasan.jawaban-utama');
        Route::delete('/{idTopik}/balasan/{idBalasan}', [ForumDiskusiController::class, 'destroyBalasan'])->name('balasan.destroy');
    });

    // Alias routes for dashboard redirection compatibility
    Route::get('/dashboard/admin', fn () => redirect()->route('admin.dashboard'))->name('dashboard.admin');
    Route::get('/dashboard/pengajar', [TugasController::class, 'index'])->name('dashboard.pengajar');
    Route::get('/dashboard/siswa', [TugasController::class, 'index'])->name('dashboard.siswa');
    Route::get('/dashboard/tugas-pengajar', fn () => redirect()->route('pengajar.dashboard'));
    Route::get('/dashboard/tugas-siswa', fn () => redirect()->route('siswa.dashboard'));

    // ---------------------------------------------------------
    // PBI-10: Manajemen Tugas (Pengajar & Siswa - Bayu)
    // ---------------------------------------------------------
    Route::post('/tugas', [TugasController::class, 'store'])->name('tugas.store');
    Route::put('/tugas/{tugas}', [TugasController::class, 'update'])->name('tugas.update');
    Route::patch('/tugas/{tugas}/status', [TugasController::class, 'toggleStatus'])->name('tugas.status');
    Route::patch('/tugas/{tugas}/perpanjang', [TugasController::class, 'perpanjang'])->name('tugas.perpanjang');
    Route::delete('/tugas/{tugas}', [TugasController::class, 'destroy'])->name('tugas.destroy');

    // ---------------------------------------------------------
    // PBI-14: Pencatatan Kehadiran (Attendance - Hans)
    // ---------------------------------------------------------
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance/store', [AttendanceController::class, 'store'])->name('attendance.store');
    Route::delete('/attendance/{attendance}', [AttendanceController::class, 'destroy'])->name('attendance.destroy');
});