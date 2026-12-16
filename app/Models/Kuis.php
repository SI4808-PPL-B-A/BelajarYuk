<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kuis extends Model
{
    public $timestamps = false;
    protected $table = 'kuis';
    protected $primaryKey = 'id_kuis';
    public $incrementing = true;
    protected $fillable = ['id_kelas', 'id_pengajar', 'judul', 'mulai_pada', 'selesai_pada', 'status'];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas');
    }
    public function pengajar()
    {
        return $this->belongsTo(Pengajar::class, 'id_pengajar');
    }
    public function soal()
    {
        return $this->belongsToMany(Soal::class, 'kuis_soal', 'id_kuis', 'id_soal');
    }
    public function jawaban()
    {
        return $this->hasMany(JawabanKuis::class, 'id_kuis');
    }
}
