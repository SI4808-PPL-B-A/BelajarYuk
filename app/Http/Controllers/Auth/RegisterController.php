<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /**
     * Menampilkan form registrasi akun (INF-01).
     */
    public function showForm(): View
    {
        return view('auth.register');
    }

    /**
     * Memproses pendaftaran akun baru siswa (INF-01).
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $this->validateRegistration($request);

        $user = User::create([
            'name'     => trim($validated['name']),
            'email'    => trim($validated['email']),
            'password' => Hash::make($validated['password']),
            'role'     => 'siswa',
        ]);

        $this->syncPortalRecords($user);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('siswa.dashboard')
            ->with('success', 'Selamat datang di BelajarYuk! Pendaftaran akun Anda berhasil.');
    }

    private function validateRegistration(Request $request): array
    {
        return $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(6)],
        ], [
            'name.required'      => 'Nama lengkap wajib diisi.',
            'email.required'     => 'Email wajib diisi.',
            'email.email'        => 'Format email tidak valid.',
            'email.unique'       => 'Email ini sudah terdaftar. Silakan gunakan email lain atau masuk.',
            'password.required'  => 'Kata sandi wajib diisi.',
            'password.min'       => 'Kata sandi minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);
    }

    private function syncPortalRecords(User $user): void
    {
        if (! Schema::hasTable('pengguna')) {
            return;
        }

        $id = $user->getKey();
        DB::table('pengguna')->updateOrInsert(
            ['id_pengguna' => $id],
            [
                'nama'        => $user->name,
                'email'       => $user->email,
                'kata_sandi'  => $user->password,
                'peran'       => 'siswa',
                'dibuat_pada' => now(),
            ]
        );

        if (Schema::hasTable('siswa')) {
            DB::table('siswa')->updateOrInsert(
                ['id_pengguna' => $id],
                ['nis' => 'NIS' . str_pad((string) $id, 5, '0', STR_PAD_LEFT)]
            );
        }
    }
}
