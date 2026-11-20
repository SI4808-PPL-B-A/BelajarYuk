<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PercakapanPribadi extends Model
{
    public $timestamps = false;
    protected $table = 'percakapan_pribadi';
    protected $primaryKey = 'id_percakapan';
    public $incrementing = true;
    protected $fillable = ['id_siswa', 'id_pengajar', 'status', 'terbuka_pada', 'tertutup_pada'];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }
    public function pengajar()
    {
        return $this->belongsTo(Pengajar::class, 'id_pengajar');
    }
    public function pesan()
    {
        return $this->hasMany(PesanPribadi::class, 'id_percakapan');
    }
}
