<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Materi extends Model
{
    public $timestamps = false;
    protected $table = 'materi';
    protected $primaryKey = 'id_materi';
    public $incrementing = true;
    protected $fillable = ['id_topik', 'id_pengajar', 'tipe', 'judul', 'isi_teks', 'tautan', 'path_berkas', 'unggah_pada'];

    public function topik()
    {
        return $this->belongsTo(Topik::class, 'id_topik');
    }
    public function pengajar()
    {
        return $this->belongsTo(Pengajar::class, 'id_pengajar');
    }
}
