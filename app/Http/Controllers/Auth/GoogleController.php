<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')
            ->redirectUrl(url('/auth/google/callback'))
            ->stateless()
            ->redirect();
    }

    public function callback()
    {
        $googleUser = Socialite::driver('google')
            ->redirectUrl(url('/auth/google/callback'))
            ->stateless()
            ->user();

        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if (! $user) {
            // Auto-registrasi pengguna baru via Google sebagai siswa
            $user = User::create([
                'name'      => $googleUser->getName() ?: explode('@', (string) $googleUser->getEmail())[0],
                'email'     => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'password'  => Hash::make(Str::random(24)),
                'role'      => 'siswa',
            ]);
        } else {
            $user->update([
                'google_id' => $googleUser->getId(),
                'name'      => $user->name ?: $googleUser->getName(),
            ]);
        }

        Auth::login($user, true);
        request()->session()->regenerate();

        // Pastikan akun Google yang baru masuk juga langsung terhubung ke kelas contoh jika belum punya kelas
        if ($user->role === 'siswa' && $user->siswa) {
            $idSiswa = $user->siswa->id_siswa;
            $sudahPunyaKelas = \Illuminate\Support\Facades\DB::table('anggota_kelas')->where('id_siswa', $idSiswa)->exists();
            if (! $sudahPunyaKelas) {
                $kelasContoh = \Illuminate\Support\Facades\DB::table('kelas')->limit(6)->pluck('id_kelas');
                foreach ($kelasContoh as $idKls) {
                    \Illuminate\Support\Facades\DB::table('anggota_kelas')->updateOrInsert(
                        ['id_kelas' => $idKls, 'id_siswa' => $idSiswa],
                        ['bergabung_pada' => now()]
                    );
                }
                if ($kelasContoh->isNotEmpty()) {
                    \Illuminate\Support\Facades\DB::table('absensi')->insert([
                        'id_kelas' => $kelasContoh->first(),
                        'id_siswa' => $idSiswa,
                        'tanggal_pertemuan' => now()->toDateString(),
                        'status' => 'hadir',
                        'keterangan' => 'Kehadiran perdana siswa',
                    ]);
                }
            }
        }

        return redirect()->route($this->dashboardRoute($user->role));
    }

    private function dashboardRoute(string $role): string
    {
        return match ($role) {
            'admin'    => 'admin.dashboard',
            'pengajar' => 'pengajar.dashboard',
            default    => 'siswa.dashboard',
        };
    }
}

