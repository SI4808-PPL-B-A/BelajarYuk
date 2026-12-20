<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    public $timestamps = false;
    protected $table = 'absensi';
    protected $primaryKey = 'id_absensi';
    public $incrementing = true;
    protected $fillable = ['id_kelas', 'id_sesi', 'id_siswa', 'tanggal_pertemuan', 'status', 'keterangan'];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas');
    }
    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }

    public function sesi()
    {
        return $this->belongsTo(SesiAbsensi::class, 'id_sesi', 'id_sesi');
    }
}
