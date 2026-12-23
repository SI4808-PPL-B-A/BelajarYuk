<?php

use App\Http\Controllers\BabController;
use App\Http\Controllers\KontenController;
use App\Http\Controllers\MateriController;
use App\Http\Controllers\TopikController;
use Illuminate\Support\Facades\Route;

// Rute Konten Pembelajaran. Prefix `pengajar/konten` dan nama `pengajar.konten.`
// diberikan oleh KontenServiceProvider.

Route::get('/', [KontenController::class, 'index'])->name('index');

// PBI-08: Manajemen Bab dan Topik
Route::post('/bab', [BabController::class, 'store'])->name('bab.store.quick');
Route::get('/mapel/{idMapel}/bab', [BabController::class, 'index'])->whereNumber('idMapel')->name('bab.index');
Route::post('/mapel/{idMapel}/bab', [BabController::class, 'store'])->whereNumber('idMapel')->name('bab.store');
Route::get('/bab/{bab:id_bab}/edit', [BabController::class, 'edit'])->name('bab.edit');
Route::match(['put', 'patch'], '/bab/{bab:id_bab}', [BabController::class, 'update'])->name('bab.update');
Route::delete('/bab/{bab:id_bab}', [BabController::class, 'destroy'])->name('bab.destroy');

Route::post('/bab/{bab:id_bab}/topik', [TopikController::class, 'store'])->name('topik.store');
Route::get('/topik/{topik:id_topik}/edit', [TopikController::class, 'edit'])->name('topik.edit');
Route::match(['put', 'patch'], '/topik/{topik:id_topik}', [TopikController::class, 'update'])->name('topik.update');
Route::delete('/topik/{topik:id_topik}', [TopikController::class, 'destroy'])->name('topik.destroy');

// PBI-07: Manajemen Materi Belajar
Route::post('/materi', [MateriController::class, 'store'])->name('materi.store.quick');
Route::get('/mapel/{idMapel}/materi', [MateriController::class, 'index'])->whereNumber('idMapel')->name('materi.index');
Route::get('/mapel/{idMapel}/materi/create', [MateriController::class, 'create'])->whereNumber('idMapel')->name('materi.create');
Route::post('/mapel/{idMapel}/materi', [MateriController::class, 'store'])->whereNumber('idMapel')->name('materi.store');
Route::get('/materi/{materi:id_materi}', [MateriController::class, 'show'])->name('materi.show');
Route::get('/materi/{materi:id_materi}/berkas', [MateriController::class, 'berkas'])->name('materi.berkas');
Route::get('/materi/{materi:id_materi}/edit', [MateriController::class, 'edit'])->name('materi.edit');
Route::match(['put', 'patch'], '/materi/{materi:id_materi}', [MateriController::class, 'update'])->name('materi.update');
Route::delete('/materi/{materi:id_materi}', [MateriController::class, 'destroy'])->name('materi.destroy');
