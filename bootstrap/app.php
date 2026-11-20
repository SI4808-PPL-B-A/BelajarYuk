<?php

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        // Atur arah redirect default:
        // Jika belum login (guest) -> arahkan ke /login
        // Jika sudah login (mencoba akses /login atau /register) -> arahkan ke dashboard sesuai peran
        $middleware->redirectTo(
            guests: '/login',
            users: function (Request $request) {
                return match ($request->user()?->role) {
                    'admin'    => route('admin.dashboard'),
                    'pengajar' => route('pengajar.dashboard'),
                    default    => route('siswa.dashboard'),
                };
            }
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
