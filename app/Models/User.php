<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::created(function (User $user) {
            if (! Schema::hasTable('pengguna')) {
                return;
            }

            $role = $user->role ?: 'siswa';

            if (! DB::table('pengguna')->where('id_pengguna', $user->id)->exists()
                && ! DB::table('pengguna')->where('email', $user->email)->exists()) {
                DB::table('pengguna')->insert([
                    'id_pengguna' => $user->id,
                    'nama'        => $user->name,
                    'email'       => $user->email,
                    'kata_sandi'  => $user->password,
                    'peran'       => $role,
                    'dibuat_pada' => now(),
                ]);
            }

            if ($role === 'pengajar') {
                static::pastikanProfilPengajar($user->id);
            }

            if ($role === 'siswa' && Schema::hasTable('siswa')
                && ! DB::table('siswa')->where('id_pengguna', $user->id)->exists()) {
                DB::table('siswa')->insert([
                    'id_pengguna' => $user->id,
                    'nis'         => str_pad((string) (2026000000 + $user->id), 10, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    public static function pastikanProfilPengajar(int $idPengajar): void
    {
        if (! Schema::hasTable('pengajar')
            || DB::table('pengajar')->where('id_pengajar', $idPengajar)->exists()) {
            return;
        }

        $user = static::find($idPengajar);
        if (! $user) {
            return;
        }

        if (! DB::table('pengguna')->where('id_pengguna', $user->id)->exists()) {
            DB::table('pengguna')->insert([
                'id_pengguna' => $user->id,
                'nama' => $user->name,
                'email' => $user->email,
                'kata_sandi' => $user->password,
                'peran' => $user->role ?: 'pengajar',
                'dibuat_pada' => now(),
            ]);
        }

        DB::table('pengajar')->insert([
            'id_pengajar' => $user->id,
            'id_pengguna' => $user->id,
            'nidn' => str_pad((string) (102022000000 + $user->id), 12, '0', STR_PAD_LEFT),
            'biografi' => null,
            'pendidikan_terakhir' => null,
        ]);
    }

    public function getIdPenggunaAttribute(): int
    {
        return (int) $this->id;
    }

    public function getPeranAttribute(): string
    {
        return (string) ($this->role ?? 'siswa');
    }

    public function getNamaAttribute(): string
    {
        return (string) $this->name;
    }

    public function getFotoProfilAttribute(): ?string
    {
        if (! Schema::hasTable('pengguna')) {
            return null;
        }

        return DB::table('pengguna')->where('id_pengguna', $this->id)->value('foto_profil');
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
        return $this->hasOne(Siswa::class, 'id_pengguna', 'id');
    }

    public function pengajar()
    {
        return $this->hasOne(Pengajar::class, 'id_pengguna', 'id');
    }

    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class, 'id_penerima', 'id');
    }

    public function logAudit()
    {
        return $this->hasMany(LogAudit::class, 'id_pengguna', 'id');
    }

    public function testimoni()
    {
        return $this->hasMany(Testimoni::class, 'id_pengguna', 'id');
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'google_id',
    ];

    public function attendances()
{
    return $this->hasMany(Attendance::class);
}

    /**
     * Relasi ke pengumuman yang dibuat oleh user ini.
     */
    public function pengumuman()
    {
        return $this->hasMany(Pengumuman::class, 'id_pembuat', 'id');
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function tugasDibuat()
    {
        return $this->hasMany(Tugas::class, 'user_id');
    }

    public function pengumpulan()
    {
        return $this->hasMany(PengumpulanTugas::class, 'user_id');
    }
}
