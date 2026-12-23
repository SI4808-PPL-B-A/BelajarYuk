<?php

namespace App\Models;

use App\Services\UserProfileSyncService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'google_id'];

    protected $hidden = ['password', 'remember_token'];

    protected static function booted(): void
    {
        static::created(fn (User $user) => UserProfileSyncService::sinkronkanPenggunaBaru($user));
    }

    public static function pastikanProfilPengajar(int $idPengajar): void
    {
        UserProfileSyncService::pastikanProfilPengajar($idPengajar);
    }

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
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
        return UserProfileSyncService::fotoProfil((int) $this->id);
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

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function pengumuman()
    {
        return $this->hasMany(Pengumuman::class, 'id_pembuat', 'id');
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
