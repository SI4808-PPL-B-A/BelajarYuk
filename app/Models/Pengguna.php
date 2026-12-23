<?php

namespace App\Models;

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
}
