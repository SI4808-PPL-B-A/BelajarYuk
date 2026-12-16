<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

    public function callback()
    {
        $googleUser = Socialite::driver('google')->stateless()->user();

        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if (! $user) {
            // Akun belum terdaftar: tolak, karena akun dibuat oleh admin.
            return redirect()->route('login')
                ->withErrors(['email' => 'Akun Google ini belum terdaftar di BelajarYuk. Hubungi admin.']);
        }

        $user->update([
            'google_id' => $googleUser->getId(),
            'name'      => $user->name ?: $googleUser->getName(),
        ]);

        Auth::login($user, true);
        request()->session()->regenerate();

        $dashboard = route($this->dashboardRoute($user->role));

        if ($user->role === 'pengajar') {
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
}

