<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tugas extends Model
{
    public $timestamps = false;
    protected $table = 'tugas';
    protected $primaryKey = 'id_tugas';
    public $incrementing = true;
    protected $fillable = ['id_kelas', 'id_pengajar', 'judul', 'deskripsi', 'batas_waktu', 'metode_pengumpulan', 'status'];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas');
    }
    public function pengajar()
    {
        return $this->belongsTo(Pengajar::class, 'id_pengajar');
    }
    public function pengumpulan()
    {
        return $this->hasMany(PengumpulanTugas::class, 'id_tugas');
    }
}
