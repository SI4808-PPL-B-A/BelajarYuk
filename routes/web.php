<?php

use App\Http\Controllers\AkademikController;
use App\Http\Controllers\JenjangPendidikanController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\MataPelajaranController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AkademikController::class, 'index']);
Route::get('/akademik', [AkademikController::class, 'index'])->name('akademik.index');

// PBI-04 – Jenjang Pendidikan
Route::apiResource('jenjang', JenjangPendidikanController::class, [
    'parameters' => ['jenjang' => 'id'],
]);

// PBI-05 – Mata Pelajaran
Route::apiResource('mapel', MataPelajaranController::class, [
    'parameters' => ['mapel' => 'id'],
]);

// PBI-06 – Kelas Pembelajaran
Route::patch('kelas/{id}/status', [KelasController::class, 'toggleStatus']);
Route::apiResource('kelas', KelasController::class, [
    'parameters' => ['kelas' => 'id'],
]);
