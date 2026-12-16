<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\ProgressNoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return match (auth()->user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'pengajar' => redirect()->route('pengajar.dashboard'),
            default => redirect()->route('siswa.dashboard'),
        };
    }

    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/register', [RegisterController::class, 'showForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);

    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', fn () => view('dashboard.admin'))->name('dashboard');

        Route::get('/pengumuman', [PengumumanController::class, 'indexAdmin'])->name('pengumuman.index');
        Route::post('/pengumuman', [PengumumanController::class, 'store'])->name('pengumuman.store');
        Route::put('/pengumuman/{id}', [PengumumanController::class, 'update'])->name('pengumuman.update');
        Route::patch('/pengumuman/{id}/status', [PengumumanController::class, 'updateStatus'])->name('pengumuman.status');
        Route::delete('/pengumuman/{id}', [PengumumanController::class, 'destroy'])->name('pengumuman.destroy');
    });

    Route::middleware('role:pengajar')->prefix('pengajar')->name('pengajar.')->group(function () {
        Route::get('/dashboard', fn () => view('dashboard.pengajar'))->name('dashboard');
        Route::get('/pengumuman', [PengumumanController::class, 'indexPengajar'])->name('pengumuman');
    });

    Route::middleware('role:siswa')->prefix('siswa')->name('siswa.')->group(function () {
        Route::get('/dashboard', fn () => view('dashboard.siswa'))->name('dashboard');
        Route::get('/pengumuman', [PengumumanController::class, 'indexSiswa'])->name('pengumuman');
    });

    Route::get('/dashboard/admin', fn () => redirect()->route('admin.dashboard'))->name('dashboard.admin');
    Route::get('/dashboard/pengajar', fn () => redirect()->route('pengajar.dashboard'))->name('dashboard.pengajar');
    Route::get('/dashboard/siswa', fn () => redirect()->route('siswa.dashboard'))->name('dashboard.siswa');

    Route::middleware('role:admin,pengajar')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/store', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::put('/attendance/{attendance}', [AttendanceController::class, 'update'])->name('attendance.update');
        Route::delete('/attendance/{attendance}', [AttendanceController::class, 'destroy'])->name('attendance.destroy');

        Route::get('/nilai', [GradeController::class, 'index'])->name('grades.index');
        Route::post('/nilai', [GradeController::class, 'store'])->name('grades.store');
        Route::put('/nilai/{grade}', [GradeController::class, 'update'])->name('grades.update');
        Route::delete('/nilai/{grade}', [GradeController::class, 'destroy'])->name('grades.destroy');

        Route::get('/catatan', [ProgressNoteController::class, 'index'])->name('progress-notes.index');
        Route::post('/catatan', [ProgressNoteController::class, 'store'])->name('progress-notes.store');
        Route::put('/catatan/{progressNote}', [ProgressNoteController::class, 'update'])->name('progress-notes.update');
        Route::delete('/catatan/{progressNote}', [ProgressNoteController::class, 'destroy'])->name('progress-notes.destroy');
    });
});
