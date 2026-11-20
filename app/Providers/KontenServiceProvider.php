<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Mendaftarkan rute Konten Pembelajaran (PBI-07 dan PBI-08) dari file sendiri
 * (routes/konten.php) agar routes/web.php tidak perlu diubah.
 *
 * Bila RoleMiddleware (INF-02) sudah tersedia, rute dibatasi untuk pengguna
 * login berperan pengajar.
 */
class KontenServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $middleware = ['web'];

        if (class_exists(\App\Http\Middleware\RoleMiddleware::class)) {
            $middleware = ['web', 'auth', \App\Http\Middleware\RoleMiddleware::class.':pengajar'];
        }

        Route::middleware($middleware)
            ->prefix('pengajar/konten')
            ->name('pengajar.konten.')
            ->group(base_path('routes/konten.php'));
    }
}
