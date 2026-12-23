<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PengajarProfilService
{
    public static function aturanProfil(array $konteks, bool $sebagian): array
    {
        $row = $konteks['row'] ?? null;
        $user = $konteks['user'] ?? null;
        $pengguna = $konteks['pengguna'] ?? null;

        $emailUser = Rule::unique('users', 'email');
        $emailPengguna = Rule::unique('pengguna', 'email');
        $nidn = Rule::unique('pengajar', 'nidn');

        if ($row) {
            $emailUser->ignore($user->id);
            $emailPengguna->ignore($pengguna->id_pengguna, 'id_pengguna');
            $nidn->ignore($row->getKey(), $row->getKeyName());
        }

        $aturan = [
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', $emailUser, $emailPengguna],
            'nidn' => ['required', 'digits:12', $nidn],
            'biografi' => ['nullable', 'string', 'max:500'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:100'],
        ];

        return $sebagian ? self::tambahSometimes($aturan) : $aturan;
    }

    public static function sinkronkanIdentitasProfil(array $data, $user, $pengguna): void
    {
        if (array_key_exists('nama', $data)) {
            $user->name = $data['nama'];
            $pengguna->nama = $data['nama'];
        }
        if (array_key_exists('email', $data)) {
            $user->email = $data['email'];
            $pengguna->email = $data['email'];
        }

        $user->save();
        $pengguna->save();
    }

    public static function simpanKolomProfil($row, array $data, bool $sebagian): void
    {
        foreach (['nidn', 'biografi', 'pendidikan_terakhir'] as $kolom) {
            if (array_key_exists($kolom, $data)) {
                $row->{$kolom} = $data[$kolom];
            } elseif (! $sebagian && $kolom !== 'nidn') {
                $row->{$kolom} = null;
            }
        }

        $row->save();
    }

    public static function halanganHapusProfil($row): ?string
    {
        $kelas = DB::table('kelas')->where('id_pengajar', $row->getKey());

        if ((clone $kelas)->where('status_aktif', true)->exists()) {
            return 'Penghapusan ditolak. Pengajar masih mengelola kelas aktif.';
        }
        if ($kelas->exists()) {
            return 'Penghapusan ditolak. Pengajar masih memiliki riwayat kelas. Alihkan pengampu kelas terlebih dahulu.';
        }

        return null;
    }

    public static function akunProfil($row): array
    {
        $pengguna = $row ? $row->pengguna : null;
        $user = $pengguna ? User::find($pengguna->id_pengguna) : null;

        return [$pengguna, $user];
    }

    public static function identitasProfilSinkron($pengguna, $user): bool
    {
        return $pengguna && $user && $user->role === 'pengajar' && $pengguna->peran === 'pengajar';
    }

    public static function buatAkunProfil(array $data): User
    {
        return User::create([
            'name' => $data['nama'],
            'email' => $data['email'],
            'password' => Str::random(64),
            'role' => 'pengajar',
        ]);
    }

    public static function hapusAkunProfil($pengguna): void
    {
        if ($pengguna) {
            User::where('email', $pengguna->email)->where('role', 'pengajar')->delete();
            $pengguna->delete();
        }
    }

    private static function tambahSometimes(array $aturan): array
    {
        foreach ($aturan as &$rules) {
            array_unshift($rules, 'sometimes');
        }
        unset($rules);

        return $aturan;
    }
}
