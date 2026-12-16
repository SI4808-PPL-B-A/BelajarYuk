<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Masukkan email yang valid.',
            'password.required' => 'Kata sandi tidak boleh kosong.',
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $role = $request->user()->role;
        $dashboard = route($this->dashboardRoute($role));

        if ($role === 'pengajar') {
            return redirect()->to($dashboard);
        }

        return redirect()->intended($dashboard);
    }

    private function dashboardRoute(string $role): string
    {
        return match ($role) {
            'admin'    => 'admin.dashboard',
            'pengajar' => 'attendance.index',
            default    => 'siswa.dashboard',
        };
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

