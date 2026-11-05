<?php

use App\Http\Controllers\BabController;
use App\Http\Controllers\KontenController;
use App\Http\Controllers\MateriController;
use App\Http\Controllers\TopikController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Konten Pembelajaran: halaman pilihan dari dashboard menuju PBI-08 dan PBI-07
Route::prefix('konten')->name('konten.')->group(function () {
    Route::get('/', [KontenController::class, 'index'])->name('index');

    // PBI-08: Manajemen Bab dan Topik
    Route::get('/mapel/{idMapel}/bab', [BabController::class, 'index'])->whereNumber('idMapel')->name('bab.index');
    Route::post('/mapel/{idMapel}/bab', [BabController::class, 'store'])->whereNumber('idMapel')->name('bab.store');
    Route::get('/bab/{bab:id_bab}/edit', [BabController::class, 'edit'])->name('bab.edit');
    Route::put('/bab/{bab:id_bab}', [BabController::class, 'update'])->name('bab.update');
    Route::delete('/bab/{bab:id_bab}', [BabController::class, 'destroy'])->name('bab.destroy');

    Route::post('/bab/{bab:id_bab}/topik', [TopikController::class, 'store'])->name('topik.store');
    Route::get('/topik/{topik:id_topik}/edit', [TopikController::class, 'edit'])->name('topik.edit');
    Route::put('/topik/{topik:id_topik}', [TopikController::class, 'update'])->name('topik.update');
    Route::delete('/topik/{topik:id_topik}', [TopikController::class, 'destroy'])->name('topik.destroy');

    // PBI-07: Manajemen Materi Belajar
    Route::get('/mapel/{idMapel}/materi', [MateriController::class, 'index'])->whereNumber('idMapel')->name('materi.index');
    Route::get('/mapel/{idMapel}/materi/create', [MateriController::class, 'create'])->whereNumber('idMapel')->name('materi.create');
    Route::post('/mapel/{idMapel}/materi', [MateriController::class, 'store'])->whereNumber('idMapel')->name('materi.store');
    Route::get('/materi/{materi:id_materi}/edit', [MateriController::class, 'edit'])->name('materi.edit');
    Route::put('/materi/{materi:id_materi}', [MateriController::class, 'update'])->name('materi.update');
    Route::delete('/materi/{materi:id_materi}', [MateriController::class, 'destroy'])->name('materi.destroy');
});
