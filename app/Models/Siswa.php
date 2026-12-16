<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    public $timestamps = false;
    protected $table = 'siswa';
    protected $primaryKey = 'id_siswa';
    public $incrementing = true;
    protected $fillable = ['id_pengguna', 'nis', 'id_jenjang', 'tanggal_lahir', 'alamat'];

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }
    public function jenjang()
    {
        return $this->belongsTo(JenjangPendidikan::class, 'id_jenjang');
    }
    public function kelas()
    {
        return $this->belongsToMany(Kelas::class, 'anggota_kelas', 'id_kelas', 'id_siswa');
    }
    public function nilai()
    {
        return $this->hasMany(Nilai::class, 'id_siswa');
    }
    public function absensi()
    {
        return $this->hasMany(Absensi::class, 'id_siswa');
    }
    public function pengumpulan()
    {
        return $this->hasMany(PengumpulanTugas::class, 'id_siswa');
    }
    public function percakapan()
    {
        return $this->hasMany(PercakapanPribadi::class, 'id_siswa');
    }
    public function bimbingan()
    {
        return $this->hasMany(PermintaanBimbingan::class, 'id_siswa');
    }
    public function catatan()
    {
        return $this->hasMany(CatatanPerkembangan::class, 'id_siswa');
    }
}
