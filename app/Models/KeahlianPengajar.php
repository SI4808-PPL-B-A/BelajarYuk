<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KeahlianPengajar extends Model
{
    public $timestamps = false;
    protected $table = 'keahlian_pengajar';
    protected $primaryKey = 'id_keahlian';
    public $incrementing = true;
    protected $fillable = ['kode', 'nama_bidang', 'deskripsi'];

    public function pengajar()
    {
        return $this->belongsToMany(Pengajar::class, 'pengajar_keahlian', 'id_keahlian', 'id_pengajar');
    }
}
