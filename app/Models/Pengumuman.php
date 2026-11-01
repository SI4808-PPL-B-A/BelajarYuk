<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengumuman extends Model
{
    public $timestamps = false;
    protected $table = 'pengumuman';
    protected $primaryKey = 'id_pengumuman';
    public $incrementing = true;
    protected $fillable = ['id_pembuat', 'judul', 'isi', 'tanggal_tayang', 'peran_sasaran', 'status'];

    public function pembuat()
    {
        return $this->belongsTo(Pengguna::class, 'id_pembuat');
    }
}
