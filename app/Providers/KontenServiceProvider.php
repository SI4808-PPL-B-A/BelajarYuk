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
 */
class KontenServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $mwPengajar = $this->middlewareUntukPeran('pengajar');
        $this->daftarkanFileRute($mwPengajar, 'pengajar/konten', 'pengajar.konten.', 'routes/konten.php');
        $this->daftarkanFileRute($mwPengajar, 'pengajar/soal', 'pengajar.soal.', 'routes/soal.php');

        foreach (['siswa', 'admin'] as $peran) {
            $this->daftarkanRuteBacaPeran($peran);
        }
    }

    private function middlewareUntukPeran(string $peran): array
    {
        if (! class_exists(\App\Http\Middleware\RoleMiddleware::class)) {
            return ['web'];
        }

        return ['web', 'auth', \App\Http\Middleware\RoleMiddleware::class . ':' . $peran];
    }

    private function daftarkanFileRute(array $middleware, string $prefix, string $nama, string $pathRelatif): void
    {
        Route::group([
            'middleware' => $middleware,
            'prefix' => $prefix,
            'as' => $nama,
        ], base_path($pathRelatif));
    }

    private function daftarkanRuteBacaPeran(string $peran): void
    {
        Route::group([
            'middleware' => $this->middlewareUntukPeran($peran),
            'prefix' => $peran . '/konten',
            'as' => $peran . '.konten.',
        ], function () {
            Route::get('/', [KontenController::class, 'daftarBaca'])->name('index');
            Route::get('/materi/{materi:id_materi}', [MateriController::class, 'show'])->name('materi.show');
            Route::get('/materi/{materi:id_materi}/berkas', [MateriController::class, 'berkas'])->name('materi.berkas');
        });
    }
}
