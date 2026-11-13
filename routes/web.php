<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ForumDiskusiController;
use App\Http\Controllers\PengumumanController;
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
    });

    // ---------------------------------------------------------
    // PENGAJAR AREA (INF-02 Role: Pengajar)
    // ---------------------------------------------------------
    Route::middleware('role:pengajar')->prefix('pengajar')->name('pengajar.')->group(function () {
        Route::get('/dashboard', fn () => view('dashboard.pengajar'))->name('dashboard');
        Route::get('/pengumuman', [PengumumanController::class, 'indexPengajar'])->name('pengumuman');
    });

    // ---------------------------------------------------------
    // SISWA AREA (INF-02 Role: Siswa)
    // ---------------------------------------------------------
    Route::middleware('role:siswa')->prefix('siswa')->name('siswa.')->group(function () {
        Route::get('/dashboard', fn () => view('dashboard.siswa'))->name('dashboard');
        Route::get('/pengumuman', [PengumumanController::class, 'indexSiswa'])->name('pengumuman');
    });

    // ---------------------------------------------------------
    // PBI-16: FORUM DISKUSI PUBLIK (BA-26)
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
    Route::get('/dashboard/pengajar', fn () => redirect()->route('pengajar.dashboard'))->name('dashboard.pengajar');
    Route::get('/dashboard/siswa', fn () => redirect()->route('siswa.dashboard'))->name('dashboard.siswa');
});
