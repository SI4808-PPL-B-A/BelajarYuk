<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * INF-02: menolak akses di luar izin peran sebelum logika bisnis dijalankan.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$peran)
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login')->with('gagal', 'Silakan masuk terlebih dahulu.');
        }

        if ($peran && ! in_array($user->peran, $peran, true)) {
            abort(403, "Peran \"{$user->peran}\" tidak berhak membuka bagian ini.");
        }

        return $next($request);
    }
}
