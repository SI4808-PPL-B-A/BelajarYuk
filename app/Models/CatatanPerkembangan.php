<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatatanPerkembangan extends Model
{
    public $timestamps = false;
    protected $table = 'catatan_perkembangan';
    protected $primaryKey = 'id_catatan';
    public $incrementing = true;
    protected $fillable = ['id_siswa', 'id_pengajar', 'deskripsi', 'tanggal_catatan'];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }
    public function pengajar()
    {
        return $this->belongsTo(Pengajar::class, 'id_pengajar');
    }
}
