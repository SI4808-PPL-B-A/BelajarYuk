<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengumpulanTugas extends Model
{
    public $timestamps = false;
    protected $table = 'pengumpulan_tugas';
    protected $primaryKey = 'id_pengumpulan';
    public $incrementing = true;
    protected $fillable = ['id_tugas', 'id_siswa', 'isi_teks', 'tautan', 'path_berkas', 'versi', 'waktu_kirim', 'status'];

    public function tugas()
    {
        return $this->belongsTo(Tugas::class, 'id_tugas');
    }
    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }
}
