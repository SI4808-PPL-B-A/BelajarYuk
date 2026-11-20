<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * INF-01: registrasi, masuk, keluar, dan pemeliharaan sesi.
 */
class AuthController extends Controller
{
    public function form()
    {
        return view('auth.login');
    }

    public function masuk(Request $request)
    {
        $kredensial = $request->validate([
            'email' => ['required', 'email'],
            'kata_sandi' => ['required', 'string'],
        ], [], ['email' => 'Email', 'kata_sandi' => 'Kata sandi']);

        $coba = Auth::attempt([
            'email' => $kredensial['email'],
            'password' => $kredensial['kata_sandi'],
        ], $request->boolean('ingat'));

        if (! $coba) {
            return back()->withInput()->with('gagal', 'Email atau kata sandi tidak cocok.');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('beranda'))
            ->with('sukses', 'Selamat datang kembali, '.auth()->user()->nama.'.');
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('sukses', 'Sesi Anda telah diakhiri.');
    }
}
