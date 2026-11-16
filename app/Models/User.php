<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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

    /**
     * PBI-01: Relasi pengguna dengan profil siswa.
     */
    public function siswa()
    {
        return $this->hasOne(Siswa::class);
    }

    /**
     * PBI-02: Relasi pengguna dengan profil pengajar.
     */
    public function pengajar()
    {
        return $this->hasOne(Pengajar::class);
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
}
