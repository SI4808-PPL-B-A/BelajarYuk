<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nilai extends Model
{
    public $timestamps = false;
    protected $table = 'nilai';
    protected $primaryKey = 'id_nilai';
    public $incrementing = true;
    protected $fillable = ['id_siswa', 'id_kelas', 'sumber', 'id_referensi', 'skor', 'dicatat_pada', 'diubah_oleh'];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }
    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas');
    }
    public function diubahOleh()
    {
        return $this->belongsTo(Pengguna::class, 'diubah_oleh');
    }
}
