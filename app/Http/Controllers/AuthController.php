<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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

        $pengguna = Pengguna::where('email', $kredensial['email'])->first();

        if (! $pengguna || ! Hash::check($kredensial['kata_sandi'], $pengguna->kata_sandi)) {
            return back()->withInput()->with('gagal', 'Email atau kata sandi tidak cocok.');
        }

        Auth::login($pengguna, $request->boolean('ingat'));
        $request->session()->regenerate();

        return redirect()->intended(route('beranda'))
            ->with('sukses', 'Selamat datang kembali, '.$pengguna->nama.'.');
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/masuk')->with('sukses', 'Sesi Anda telah diakhiri.');
    }
}
