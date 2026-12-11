<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Mendaftarkan rute modul Penugasan dan Evaluasi Sprint 2 (PBI-11 & PBI-12)
 * dari routes/evaluasi.php agar tidak menyentuh routes/web.php.
 */
class EvaluasiServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(base_path('routes/evaluasi.php'));
    }
}
