<?php

use App\Http\Controllers\PengumpulanTugasController;
use Illuminate\Support\Facades\Route;

// Rute terisolasi untuk modul Penugasan dan Evaluasi Sprint 2 (PBI-11 & PBI-12)
// Dimuat oleh EvaluasiServiceProvider agar routes/web.php tetap bebas konflik.

Route::middleware(['web', 'auth'])->group(function () {
    // ─── PBI-11: Pengumpulan Jawaban (BA-18) ────────────────────────────────
    Route::get('/pengumpulan', [PengumpulanTugasController::class, 'index'])->name('pengumpulan.index');
    Route::get('/tugas/{tugas}/pengumpulan', [PengumpulanTugasController::class, 'byTugas'])->name('tugas.pengumpulan.index');
    Route::post('/tugas/{tugas}/pengumpulan', [PengumpulanTugasController::class, 'store'])->name('pengumpulan.store');
    Route::put('/pengumpulan/{pengumpulan}', [PengumpulanTugasController::class, 'update'])->name('pengumpulan.update');
    Route::delete('/pengumpulan/{pengumpulan}', [PengumpulanTugasController::class, 'destroy'])->name('pengumpulan.destroy');
    Route::get('/pengumpulan/{pengumpulan}/unduh', [PengumpulanTugasController::class, 'download'])->name('pengumpulan.download');
});
