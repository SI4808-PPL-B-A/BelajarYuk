<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\TugasController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    // Dashboard & Tugas (PBI-10)
    Route::get('/dashboard/tugas-siswa', [TugasController::class, 'index'])->name('dashboard.siswa');
    Route::get('/dashboard/tugas-pengajar', [TugasController::class, 'index'])->name('dashboard.pengajar');
    Route::get('/dashboard/admin', fn () => view('dashboard.admin'))->name('dashboard.admin');

    // Manajemen Tugas (PBI-10)
    Route::post('/tugas', [TugasController::class, 'store'])->name('tugas.store');
    Route::put('/tugas/{tugas}', [TugasController::class, 'update'])->name('tugas.update');
    Route::patch('/tugas/{tugas}/status', [TugasController::class, 'toggleStatus'])->name('tugas.status');
    Route::patch('/tugas/{tugas}/perpanjang', [TugasController::class, 'perpanjang'])->name('tugas.perpanjang');
    Route::delete('/tugas/{tugas}', [TugasController::class, 'destroy'])->name('tugas.destroy');
});
