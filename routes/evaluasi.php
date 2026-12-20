<?php

use App\Http\Controllers\KuisController;
use App\Http\Controllers\KuisPengerjaanController;
use App\Http\Controllers\KuisSoalController;
use App\Http\Controllers\PengumpulanTugasController;
use Illuminate\Support\Facades\Route;

// Rute terisolasi untuk modul Penugasan dan Evaluasi Sprint 2 (PBI-11 & PBI-12)
// Dimuat oleh EvaluasiServiceProvider agar routes/web.php tetap bebas konflik.

Route::middleware(['web', 'auth'])->group(function () {
    // ─── PBI-10: Utilitas Tugas Tambahan (BA-13) ─────────────────────────────
    Route::post('/tugas/{tugas}/duplikat', [\App\Http\Controllers\TugasController::class, 'duplikat'])->name('tugas.duplikat');
    Route::get('/tugas-evaluasi/ekspor', [\App\Http\Controllers\TugasController::class, 'exportCsv'])->name('tugas.ekspor');

    // ─── PBI-11: Pengumpulan Jawaban (BA-18) ────────────────────────────────
    Route::get('/pengumpulan', [PengumpulanTugasController::class, 'index'])->name('pengumpulan.index');
    Route::get('/tugas/{tugas}/pengumpulan', [PengumpulanTugasController::class, 'byTugas'])->name('tugas.pengumpulan.index');
    Route::get('/tugas/{tugas}/pengumpulan/ekspor', [PengumpulanTugasController::class, 'exportCsv'])->name('tugas.pengumpulan.ekspor');
    Route::post('/tugas/{tugas}/pengumpulan', [PengumpulanTugasController::class, 'store'])->name('pengumpulan.store');
    Route::put('/pengumpulan/{pengumpulan}', [PengumpulanTugasController::class, 'update'])->name('pengumpulan.update');
    Route::delete('/pengumpulan/{pengumpulan}', [PengumpulanTugasController::class, 'destroy'])->name('pengumpulan.destroy');
    Route::get('/pengumpulan/{pengumpulan}/unduh', [PengumpulanTugasController::class, 'download'])->name('pengumpulan.download');
    Route::patch('/pengumpulan/{pengumpulan}/nilai', [PengumpulanTugasController::class, 'nilai'])->name('pengumpulan.nilai');

    // ─── PBI-12: Kuis dan Ujian (BA-19) ─────────────────────────────────────
    Route::get('/kuis', [KuisController::class, 'index'])->name('kuis.index');
    Route::post('/kuis', [KuisController::class, 'store'])->name('kuis.store');
    Route::put('/kuis/{kuis}', [KuisController::class, 'update'])->name('kuis.update');
    Route::patch('/kuis/{kuis}/status', [KuisController::class, 'toggleStatus'])->name('kuis.status');
    Route::post('/kuis/{kuis}/duplikat', [KuisController::class, 'duplikat'])->name('kuis.duplikat');
    Route::delete('/kuis/{kuis}', [KuisController::class, 'destroy'])->name('kuis.destroy');

    Route::get('/kuis/{kuis}/soal', [KuisSoalController::class, 'index'])->name('kuis.soal.index');
    Route::post('/kuis/{kuis}/soal', [KuisSoalController::class, 'attach'])->name('kuis.soal.attach');
    Route::post('/kuis/{kuis}/soal/baru', [KuisSoalController::class, 'createAndAttach'])->name('kuis.soal.create');
    Route::patch('/kuis/{kuis}/soal/{soal}', [KuisSoalController::class, 'updatePivot'])->name('kuis.soal.update');
    Route::delete('/kuis/{kuis}/soal/{soal}', [KuisSoalController::class, 'detach'])->name('kuis.soal.detach');

    Route::get('/kuis/{kuis}/kerjakan', [KuisPengerjaanController::class, 'kerjakan'])->name('kuis.kerjakan');
    Route::post('/kuis/{kuis}/kerjakan', [KuisPengerjaanController::class, 'submit'])->name('kuis.submit');
    Route::get('/kuis/{kuis}/hasil', [KuisPengerjaanController::class, 'hasil'])->name('kuis.hasil');
    Route::get('/kuis/{kuis}/hasil/ekspor', [KuisPengerjaanController::class, 'exportHasilCsv'])->name('kuis.hasil.ekspor');
    Route::patch('/kuis/{kuis}/jawaban/{jawaban}/nilai', [KuisPengerjaanController::class, 'nilaiJawaban'])->name('kuis.jawaban.nilai');
});
