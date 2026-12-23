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
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'peran' => \App\Http\Middleware\EnsureRole::class,
        ]);

        $middleware->redirectTo(
            guests: function (Request $request) {
                if ($request->is(
                    'beranda', 'profil', 'profil/*',
                    'siswa', 'siswa/baru', 'siswa/*',
                    'pengajar', 'pengajar/baru', 'pengajar/*',
                    'jenjang', 'jenjang/*',
                    'mapel', 'mapel/*',
                    'kelas', 'kelas/*',
                    'materi', 'materi/*',
                    'bab', 'bab/*',
                    'topik', 'topik/*',
                    'tugas', 'tugas/*',
                    'absensi', 'absensi/*',
                    'forum', 'forum/*',
                    'pengumuman', 'pengumuman/*',
                    'notifikasi', 'notifikasi/*',
                    'audit', 'audit/*'
                ) && ! $request->is(
                    'siswa/dashboard', 'siswa/pengumuman',
                    'siswa/beasiswa', 'siswa/beasiswa/*',
                    'siswa/testimoni', 'siswa/testimoni/*',
                    'pengajar/dashboard', 'pengajar/pengumuman',
                    'pengajar/beasiswa', 'pengajar/beasiswa/*',
                    'pengajar/testimoni',
                    'pengajar/konten', 'pengajar/konten/*'
                )) {
                    return '/masuk';
                }

                return '/login';
            },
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