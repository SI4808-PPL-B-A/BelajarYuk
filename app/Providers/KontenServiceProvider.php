<?php

namespace App\Providers;

use App\Http\Controllers\KontenController;
use App\Http\Controllers\MateriController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Mendaftarkan rute Konten Pembelajaran (PBI-07 dan PBI-08) serta Bank Soal
 * (PBI-09) dari file sendiri (routes/konten.php dan routes/soal.php) agar
 * routes/web.php tidak perlu diubah.
 *
 * Bila RoleMiddleware (INF-02) sudah tersedia, rute dibatasi sesuai peran
 * (pengajar, siswa, dan admin).
 */
class KontenServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $adaRole = class_exists(\App\Http\Middleware\RoleMiddleware::class);

        $mwPengajar = $adaRole
            ? ['web', 'auth', \App\Http\Middleware\RoleMiddleware::class.':pengajar']
            : ['web'];

        Route::middleware($mwPengajar)
            ->prefix('pengajar/konten')
            ->name('pengajar.konten.')
            ->group(base_path('routes/konten.php'));

        Route::middleware($mwPengajar)
            ->prefix('pengajar/soal')
            ->name('pengajar.soal.')
            ->group(base_path('routes/soal.php'));

        foreach (['siswa', 'admin'] as $peran) {
            $mwBaca = $adaRole
                ? ['web', 'auth', \App\Http\Middleware\RoleMiddleware::class.':'.$peran]
                : ['web'];

            Route::middleware($mwBaca)
                ->prefix($peran.'/konten')
                ->name($peran.'.konten.')
                ->group(function () {
                    Route::get('/', [KontenController::class, 'daftarBaca'])->name('index');
                    Route::get('/materi/{materi:id_materi}', [MateriController::class, 'show'])->name('materi.show');
                    Route::get('/materi/{materi:id_materi}/berkas', [MateriController::class, 'berkas'])->name('materi.berkas');
                });
        }
    }
}
