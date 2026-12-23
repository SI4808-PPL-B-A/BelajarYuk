<?php

namespace App\Models;

use Illuminate\Support\Facades\Schema;

use Illuminate\Support\Facades\DB;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Pengguna extends Authenticatable
{
    public $timestamps = false;
    protected $table = 'pengguna';
    protected $primaryKey = 'id_pengguna';
    public $incrementing = true;
    protected $fillable = ['nama', 'email', 'kata_sandi', 'peran', 'foto_profil', 'dibuat_pada'];

    protected $hidden = ['kata_sandi'];

    protected $authPasswordName = 'kata_sandi';

    public function getIdAttribute(): int
    {
        return (int) $this->id_pengguna;
    }

    public function getRoleAttribute(): string
    {
        return (string) $this->peran;
    }

    public function getNameAttribute(): string
    {
        return (string) $this->nama;
    }

    public function isAdmin(): bool
    {
        return $this->peran === 'admin';
    }

    public function isPengajar(): bool
    {
        return $this->peran === 'pengajar';
    }

    public function isSiswa(): bool
    {
        return $this->peran === 'siswa';
    }

    public function siswa()
    {
        return $this->hasOne(Siswa::class, 'id_pengguna');
    }
    public function pengajar()
    {
        return $this->hasOne(Pengajar::class, 'id_pengguna');
    }
    public function pengumuman()
    {
        return $this->hasMany(Pengumuman::class, 'id_pembuat');
    }
    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class, 'id_penerima');
    }
    public function logAudit()
    {
        return $this->hasMany(LogAudit::class, 'id_pengguna');
    }
    public function testimoni()
    {
        return $this->hasMany(Testimoni::class, 'id_pengguna');
    }

    private static function peranResource($user): string
    {
        return (string) ($user?->peran ?? $user?->role ?? '');
    }

    public static function bolehKelolaResource(array $res, $user): bool
    {
        return ! ($res['read_only'] ?? false)
            && in_array(self::peranResource($user), $res['manage'], true);
    }

    public static function bolehModerasiResource(array $res, $user, $row = null): bool
    {
        if ($res['read_only'] ?? false) {
            return false;
        }

        $roles = $res['moderasi'] ?? $res['manage'];
        if (in_array(self::peranResource($user), $roles, true)) {
            return true;
        }

        if ($row && self::bolehKelolaResource($res, $user) && isset($row->id_pembuat)) {
            return (int) $row->id_pembuat === (int) $user->getAuthIdentifier();
        }

        return false;
    }

    public static function bolehBacaResource(array $res, $user): bool
    {
        return in_array(self::peranResource($user), $res['read'], true);
    }

    public static function queryResource(array $res, $user)
    {
        $query = ($res['model'])::query();

        // Profil dibaca sesuai peran akun; profil dari peran lain tidak digunakan.
        $siswaId = $user->isSiswa() ? optional($user->siswa)->id_siswa : null;
        $pengajarId = $user->isPengajar() ? optional($user->pengajar)->id_pengajar : null;
        $pemilik = $res['own'] ?? null;

        if ($user->isAdmin() && $pemilik !== 'penerima') {
            return $query;
        }

        // Peran yang hanya membaca boleh melihat modul yang dibaca bersama.
        if (($res['baca_semua'] ?? false) && ! in_array($user->peran, $res['manage'], true)) {
            return $query;
        }

        $kolomPemilik = [
            'pembuat' => 'id_pembuat',
            'pengguna' => 'id_pengguna',
            'penerima' => 'id_penerima',
        ];
        if (isset($kolomPemilik[$pemilik])) {
            return $query->where($kolomPemilik[$pemilik], $user->id_pengguna);
        }

        // Pengajar hanya dapat melihat presensi kelas yang diampunya.
        if ($pemilik === 'siswa' && ($res['slug'] ?? '') === 'absensi' && $pengajarId) {
            $kelasPengajar = DB::table('kelas')
                ->where('id_pengajar', $pengajarId)
                ->pluck('id_kelas')
                ->all();

            return $query->whereIn('id_kelas', $kelasPengajar ?: [0]);
        }

        return match ($pemilik) {
            'siswa' => self::saringProfilSiswa($query, $siswaId, $pengajarId),
            'pengajar' => $query->where('id_pengajar', $pengajarId ?? 0),
            'peserta', 'bimbingan' => self::saringPeserta($query, $siswaId, $pengajarId),
            'anggota' => self::saringAnggotaKelas($query, $siswaId, $pengajarId),
            'kelas' => self::saringMenurutKelas($query, $res, $siswaId, $pengajarId),
            default => $query,
        };
    }

    public static function bolehUbahMedanResource(array $f, $user): bool
    {
        return ! isset($f['oleh']) || in_array(self::peranResource($user), $f['oleh'], true);
    }

    public static function saringOpsiResource($query, array $field, $user)
    {
        $penyaring = $field['penyaring'] ?? null;
        if ($penyaring === 'kelas_pengajar' && $user->isPengajar()) {
            return $query->where('id_pengajar', $user->pengajar?->id_pengajar ?? 0);
        }
        if ($penyaring === 'siswa_kelas_pengajar' && $user->isPengajar()) {
            $kelasPengajar = DB::table('kelas')
                ->where('id_pengajar', $user->pengajar?->id_pengajar ?? 0)
                ->pluck('id_kelas')
                ->all();
            $siswaKelasPengajar = DB::table('anggota_kelas')
                ->whereIn('id_kelas', $kelasPengajar ?: [0])
                ->distinct()
                ->pluck('id_siswa')
                ->all();

            return $query->whereIn('id_siswa', $siswaKelasPengajar ?: [0]);
        }
        if ($penyaring === 'sesi_kelas_pengajar' && $user->isPengajar()) {
            $kelasPengajar = DB::table('kelas')
                ->where('id_pengajar', $user->pengajar?->id_pengajar ?? 0)
                ->pluck('id_kelas')
                ->all();

            return $query->whereIn('id_kelas', $kelasPengajar ?: [0]);
        }
        if ($penyaring === 'tugas_saya') {
            return self::queryTugasResource($query, $user);
        }
        if ($penyaring === 'slot_terbuka') {
            return self::slotTerbuka($query);
        }

        return $query;
    }

    public static function queryTugasResource($query, $user)
    {
        if (!$user->isSiswa()) {
            return $query->where('status', '!=', 'draf');
        }

        $siswaId = optional($user->siswa)->id_siswa;
        $kelas = self::kelasSiswa($siswaId);

        return $query->whereIn('id_kelas', $kelas ?: [0])->where('status', '!=', 'draf');
    }

    private static function saringProfilSiswa($query, $siswaId, $pengajarId)
    {
        if (! $pengajarId) {
            return $query->where('id_siswa', $siswaId ?? 0);
        }

        $kelas = DB::table('kelas')->where('id_pengajar', $pengajarId)->pluck('id_kelas');
        $murid = DB::table('anggota_kelas')->whereIn('id_kelas', $kelas)->pluck('id_siswa')->all();

        return $query->whereIn('id_siswa', $murid ?: [0]);
    }

    private static function saringPeserta($query, $siswaId, $pengajarId)
    {
        return $query->where(function ($q) use ($siswaId, $pengajarId) {
            $q->where('id_siswa', $siswaId ?? 0)->orWhere('id_pengajar', $pengajarId ?? 0);
        });
    }

    private static function kelasSiswa($siswaId): array
    {
        return DB::table('anggota_kelas')->where('id_siswa', $siswaId ?? 0)->pluck('id_kelas')->all();
    }

    private static function saringAnggotaKelas($query, $siswaId, $pengajarId)
    {
        $anggota = self::kelasSiswa($siswaId);

        return $query->where(function ($q) use ($pengajarId, $anggota) {
            $q->where('id_pengajar', $pengajarId ?? 0);
            if ($anggota) {
                $q->orWhereIn('id_kelas', $anggota);
            }
        });
    }

    private static function saringMenurutKelas($query, array $res, $siswaId, $pengajarId)
    {
        if ($pengajarId) {
            return $query->where('id_pengajar', $pengajarId);
        }

        $kelas = self::kelasSiswa($siswaId);
        if (Schema::hasColumn((new ($res['model']))->getTable(), 'id_kelas')) {
            return $query->whereIn('id_kelas', $kelas ?: [0]);
        }

        // Modul tanpa kolom kelas disaring lewat mata pelajaran siswa.
        if ($jalur = $res['lewat_kelas'] ?? null) {
            $mapel = DB::table('kelas')->whereIn('id_kelas', $kelas ?: [0])->pluck('id_mapel')->all();

            return $query->whereHas($jalur[0], fn ($q) => $q->whereIn($jalur[1], $mapel ?: [0]));
        }

        return $query;
    }

    private static function slotTerbuka($query)
    {
        return $query->where('status', 'terbuka')->where('slot_waktu', '>=', now());
    }
}
