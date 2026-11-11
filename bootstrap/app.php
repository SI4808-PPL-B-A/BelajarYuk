<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectTo(
            guests: '/login',
            users: function ($request) {
                $user = $request->user();
                if (! $user) return '/login';
                return match ($user->role) {
                    'admin'    => '/dashboard/admin',
                    'pengajar' => '/dashboard/tugas-pengajar',
                    default    => '/dashboard/tugas-siswa',
                };
            }
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
