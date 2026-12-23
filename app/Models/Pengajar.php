<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
