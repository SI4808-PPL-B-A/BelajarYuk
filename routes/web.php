<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\ProgressNoteController;

Route::get('/', function () {
    return view('welcome');
});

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
