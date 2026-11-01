<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MataPelajaran extends Model
{
    public $timestamps = false;
    protected $table = 'mata_pelajaran';
    protected $primaryKey = 'id_mapel';
    public $incrementing = true;
    protected $fillable = ['kode', 'nama', 'id_jenjang'];

    public function jenjang()
    {
        return $this->belongsTo(JenjangPendidikan::class, 'id_jenjang');
    }
    public function bab()
    {
        return $this->hasMany(Bab::class, 'id_mapel');
    }
    public function soal()
    {
        return $this->hasMany(Soal::class, 'id_mapel');
    }
    public function kelas()
    {
        return $this->hasMany(Kelas::class, 'id_mapel');
    }
}
