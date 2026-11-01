<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    public $timestamps = false;
    protected $table = 'kelas';
    protected $primaryKey = 'id_kelas';
    public $incrementing = true;
    protected $fillable = ['nama', 'id_mapel', 'id_pengajar', 'tahun_ajaran', 'kuota', 'status_aktif'];

    public function mataPelajaran()
    {
        return $this->belongsTo(MataPelajaran::class, 'id_mapel');
    }
    public function pengajar()
    {
        return $this->belongsTo(Pengajar::class, 'id_pengajar');
    }
    public function siswa()
    {
        return $this->belongsToMany(Siswa::class, 'anggota_kelas', 'id_kelas', 'id_siswa');
    }
    public function tugas()
    {
        return $this->hasMany(Tugas::class, 'id_kelas');
    }
    public function kuis()
    {
        return $this->hasMany(Kuis::class, 'id_kelas');
    }
    public function nilai()
    {
        return $this->hasMany(Nilai::class, 'id_kelas');
    }
    public function absensi()
    {
        return $this->hasMany(Absensi::class, 'id_kelas');
    }
    public function topikDiskusi()
    {
        return $this->hasMany(TopikDiskusi::class, 'id_kelas');
    }
}
