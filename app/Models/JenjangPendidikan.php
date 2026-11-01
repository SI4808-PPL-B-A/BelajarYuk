<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenjangPendidikan extends Model
{
    public $timestamps = false;
    protected $table = 'jenjang_pendidikan';
    protected $primaryKey = 'id_jenjang';
    public $incrementing = true;
    protected $fillable = ['nama', 'deskripsi', 'urutan'];

    public function mataPelajaran()
    {
        return $this->hasMany(MataPelajaran::class, 'id_jenjang');
    }
    public function siswa()
    {
        return $this->hasMany(Siswa::class, 'id_jenjang');
    }
}
