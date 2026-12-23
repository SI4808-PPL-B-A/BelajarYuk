<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class Pengajar extends Model
{
    public $timestamps = false;
    protected $table = 'pengajar';
    protected $primaryKey = 'id_pengajar';
    public $incrementing = true;
    protected $fillable = ['id_pengguna', 'nidn', 'biografi', 'pendidikan_terakhir'];

    public function getNameAttribute(): ?string
    {
        return $this->pengguna?->nama;
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }
    public function keahlian()
    {
        return $this->belongsToMany(KeahlianPengajar::class, 'pengajar_keahlian', 'id_pengajar', 'id_keahlian');
    }
    public function kelas()
    {
        return $this->hasMany(Kelas::class, 'id_pengajar');
    }
    public function materi()
    {
        return $this->hasMany(Materi::class, 'id_pengajar');
    }
    public function tugas()
    {
        return $this->hasMany(Tugas::class, 'id_pengajar');
    }
    public function kuis()
    {
        return $this->hasMany(Kuis::class, 'id_pengajar');
    }
    public function percakapan()
    {
        return $this->hasMany(PercakapanPribadi::class, 'id_pengajar');
    }
    public function bimbingan()
    {
        return $this->hasMany(PermintaanBimbingan::class, 'id_pengajar');
    }
    public function catatan()
    {
        return $this->hasMany(CatatanPerkembangan::class, 'id_pengajar');
    }

    public static function aturanProfil($row, $user, $pengguna, bool $sebagian): array
    {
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

        if ($sebagian) {
            foreach ($aturan as &$rules) {
                array_unshift($rules, 'sometimes');
            }
            unset($rules);
        }

        return $aturan;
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

    /** Model User otomatis membuat pengguna dan profil pengajar. */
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
}
