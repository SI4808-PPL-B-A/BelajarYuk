<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserProfileSyncService
{
    public static function sinkronkanPenggunaBaru(User $user): void
    {
        if (! Schema::hasTable('pengguna')) {
            return;
        }

        $role = $user->role ?: 'siswa';
        self::pastikanBarisPengguna($user, $role);

        if ($role === 'pengajar') {
            self::pastikanProfilPengajar($user->id);
        } elseif ($role === 'siswa') {
            self::pastikanProfilSiswa($user->id);
        }
    }

    public static function pastikanProfilPengajar(int $idPengajar): void
    {
        if (! Schema::hasTable('pengajar')
            || DB::table('pengajar')->where('id_pengajar', $idPengajar)->exists()) {
            return;
        }

        $user = User::find($idPengajar);
        if (! $user) {
            return;
        }

        self::pastikanBarisPengguna($user, $user->role ?: 'pengajar');
        DB::table('pengajar')->insert([
            'id_pengajar' => $user->id,
            'id_pengguna' => $user->id,
            'nidn' => str_pad((string) (102022000000 + $user->id), 12, '0', STR_PAD_LEFT),
            'biografi' => null,
            'pendidikan_terakhir' => null,
        ]);
    }

    public static function fotoProfil(int $userId): ?string
    {
        if (! Schema::hasTable('pengguna')) {
            return null;
        }

        return DB::table('pengguna')->where('id_pengguna', $userId)->value('foto_profil');
    }

    private static function pastikanBarisPengguna(User $user, string $role): void
    {
        if (DB::table('pengguna')->where('id_pengguna', $user->id)->exists()
            || DB::table('pengguna')->where('email', $user->email)->exists()) {
            return;
        }

        DB::table('pengguna')->insert([
            'id_pengguna' => $user->id,
            'nama' => $user->name,
            'email' => $user->email,
            'kata_sandi' => $user->password,
            'peran' => $role,
            'dibuat_pada' => now(),
        ]);
    }

    private static function pastikanProfilSiswa(int $userId): void
    {
        if (! Schema::hasTable('siswa')
            || DB::table('siswa')->where('id_pengguna', $userId)->exists()) {
            return;
        }

        DB::table('siswa')->insert([
            'id_pengguna' => $userId,
            'nis' => str_pad((string) (2026000000 + $userId), 10, '0', STR_PAD_LEFT),
        ]);
    }
}
