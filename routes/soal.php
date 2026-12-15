<?php

use App\Http\Controllers\SoalController;
use Illuminate\Support\Facades\Route;

// Rute PBI-09 Bank Soal dan Kunci Jawaban. Prefix `pengajar/soal` dan nama
// `pengajar.soal.` diberikan oleh KontenServiceProvider.

Route::get('/', [SoalController::class, 'index'])->name('index');
Route::post('/', [SoalController::class, 'storeBank'])->name('bank.store');
Route::match(['put', 'patch'], '/bank/{bankSoal:id_bank_soal}', [SoalController::class, 'updateBank'])->name('bank.update');
Route::delete('/bank/{bankSoal:id_bank_soal}', [SoalController::class, 'destroyBank'])->name('bank.destroy');

Route::get('/bank/{bankSoal:id_bank_soal}/soal', [SoalController::class, 'showBank'])->name('bank.show');
Route::get('/bank/{bankSoal:id_bank_soal}/cetak', [SoalController::class, 'cetakBank'])->name('bank.cetak');
Route::post('/bank/{bankSoal:id_bank_soal}/soal', [SoalController::class, 'storeSoal'])->name('store');
Route::match(['put', 'patch'], '/bank/{bankSoal:id_bank_soal}/soal/{soal:id_soal}', [SoalController::class, 'updateSoal'])->name('update');
Route::delete('/bank/{bankSoal:id_bank_soal}/soal/{soal:id_soal}', [SoalController::class, 'destroySoal'])->name('destroy');
