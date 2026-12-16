<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnggotaKelas extends Model
{
    public $timestamps = false;
    protected $table = 'anggota_kelas';
    protected $fillable = ['id_kelas', 'id_siswa', 'bergabung_pada'];


}
