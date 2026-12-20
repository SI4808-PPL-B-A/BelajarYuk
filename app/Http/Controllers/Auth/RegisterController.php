<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    /**
     * Menampilkan form registrasi akun (INF-01).
     */
    public function showForm()
    {
        return view('auth.register');
    }

    /**
     * Memproses pendaftaran akun baru siswa (INF-01).
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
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

        // Akun baru yang mendaftar mandiri secara default berperan sebagai Siswa
        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role'     => 'siswa',
        ]);

        // Sinkronisasi otomatis ke tabel pengguna & siswa agar terhubung ke seluruh modul
        if (\Illuminate\Support\Facades\Schema::hasTable('pengguna')) {
            \Illuminate\Support\Facades\DB::table('pengguna')->updateOrInsert(
                ['id_pengguna' => $user->id],
                [
                    'nama'        => $user->name,
                    'email'       => $user->email,
                    'kata_sandi'  => $user->password,
                    'peran'       => 'siswa',
                    'dibuat_pada' => now(),
                ]
            );

            if (\Illuminate\Support\Facades\Schema::hasTable('siswa')) {
                \Illuminate\Support\Facades\DB::table('siswa')->updateOrInsert(
                    ['id_pengguna' => $user->id],
                    [
                        'nis' => 'NIS' . str_pad((string)$user->id, 5, '0', STR_PAD_LEFT),
                    ]
                );
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('siswa.dashboard')
            ->with('success', 'Selamat datang di BelajarYuk! Pendaftaran akun Anda berhasil.');
    }
}
