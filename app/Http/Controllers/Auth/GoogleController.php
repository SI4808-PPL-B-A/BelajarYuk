<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return $this->googleProvider()->redirect();
    }

    public function callback(): RedirectResponse
    {
        $googleUser = $this->googleProvider()->user();
        $user = $this->resolveUser($googleUser);

        Auth::login($user, true);
        session()->regenerate();

        $this->ensureInitialEnrollment($user);

        return redirect()->route($this->dashboardRoute($user->role));
    }

    private function googleProvider()
    {
        return Socialite::driver('google')
            ->redirectUrl(url('/auth/google/callback'))
            ->stateless();
    }

    private function resolveUser($googleUser): User
    {
        $googleId = $googleUser->getId();
        $email = (string) $googleUser->getEmail();
        $googleName = $googleUser->getName();

        $user = User::where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        if (! $user) {
            return User::create([
                'name'      => $googleName ?: explode('@', $email)[0],
                'email'     => $email,
                'google_id' => $googleId,
                'password'  => Hash::make(Str::random(24)),
                'role'      => 'siswa',
            ]);
        }

        $user->update([
            'google_id' => $googleId,
            'name'      => $user->name ?: $googleName,
        ]);

        return $user;
    }

    private function ensureInitialEnrollment(User $user): void
    {
        if ($user->role !== 'siswa') {
            return;
        }

        $idSiswa = (int) ($user->siswa?->id_siswa ?? 0);
        if ($idSiswa <= 0 || $this->hasExistingEnrollment($idSiswa)) {
            return;
        }

        $kelasContoh = $this->enrollSampleClasses($idSiswa);
        if ($kelasContoh !== []) {
            $this->insertInitialAttendance($kelasContoh[0], $idSiswa);
        }
    }

    private function hasExistingEnrollment(int $idSiswa): bool
    {
        return DB::table('anggota_kelas')->where('id_siswa', $idSiswa)->exists();
    }

    private function enrollSampleClasses(int $idSiswa): array
    {
        $kelasIds = DB::table('kelas')->limit(6)->pluck('id_kelas')->map(fn ($id) => (int) $id)->all();
        foreach ($kelasIds as $idKelas) {
            DB::table('anggota_kelas')->updateOrInsert(
                ['id_kelas' => $idKelas, 'id_siswa' => $idSiswa],
                ['bergabung_pada' => now()]
            );
        }

        return $kelasIds;
    }

    private function insertInitialAttendance(int $idKelas, int $idSiswa): void
    {
        DB::table('absensi')->insert([
            'id_kelas'          => $idKelas,
            'id_siswa'          => $idSiswa,
            'tanggal_pertemuan' => now()->toDateString(),
            'status'            => 'hadir',
            'keterangan'        => 'Kehadiran perdana siswa',
        ]);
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
