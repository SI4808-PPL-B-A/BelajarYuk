<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ResourceController;
use Illuminate\Support\Facades\Route;

/*
| Rute BelajarYuk.
|
| Delapan endpoint CRUD untuk tiap Product Backlog Item didaftarkan dari
| config/resources.php, sehingga setiap PBI memiliki URL dan nama rute yang dapat
| ditelusuri: index, create, store, show, edit, update (PUT), partialUpdate (PATCH),
| destroy (DELETE), ditambah penautan pivot dan entri anak.
*/

Route::redirect('/', '/beranda')->name('home');

// ─── INF-01 autentikasi dan sesi ───────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('masuk', [AuthController::class, 'form'])->name('login');
    Route::post('masuk', [AuthController::class, 'masuk'])->middleware('throttle:12,1')->name('login.proses');
});

Route::post('keluar', [AuthController::class, 'keluar'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('beranda', [DashboardController::class, 'beranda'])->name('beranda');

    Route::get('profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('profil/sandi', [ProfilController::class, 'gantiSandi'])->name('profil.sandi');
    Route::delete('profil/foto', [ProfilController::class, 'hapusFoto'])->name('profil.foto.hapus');

    foreach (config('resources') as $kunci => $r) {
        $s = $r['slug'];

        Route::get($s, [ResourceController::class, 'index'])->defaults('pbi', $kunci)->name("{$s}.index");
        Route::get("{$s}/baru", [ResourceController::class, 'create'])->defaults('pbi', $kunci)->name("{$s}.create");
        Route::post($s, [ResourceController::class, 'store'])->defaults('pbi', $kunci)->name("{$s}.store");
        Route::get("{$s}/{id}", [ResourceController::class, 'show'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$s}.show");
        Route::get("{$s}/{id}/ubah", [ResourceController::class, 'edit'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$s}.edit");
        Route::put("{$s}/{id}", [ResourceController::class, 'update'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$s}.update");
        Route::patch("{$s}/{id}", [ResourceController::class, 'partialUpdate'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$s}.partial");
        Route::delete("{$s}/{id}", [ResourceController::class, 'destroy'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$s}.destroy");

        Route::post("{$s}/{id}/tautan", [ResourceController::class, 'attach'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$s}.attach");
        Route::delete("{$s}/{id}/tautan", [ResourceController::class, 'detach'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$s}.detach");
        Route::post("{$s}/{id}/anak", [ResourceController::class, 'storeChild'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$s}.anak.store");
        Route::patch("{$s}/{id}/anak/{anak}", [ResourceController::class, 'updateChild'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$s}.anak.ubah");
        Route::delete("{$s}/{id}/anak/{anak}", [ResourceController::class, 'destroyChild'])->defaults('pbi', $kunci)->whereNumber('id')->name("{$s}.anak.hapus");
    }
});
