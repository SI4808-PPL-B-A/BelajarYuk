<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TopikDiskusi extends Model
{
    public $timestamps = false;
    protected $table = 'topik_diskusi';
    protected $primaryKey = 'id_topik_diskusi';
    public $incrementing = true;
    protected $fillable = ['id_kelas', 'id_pembuat', 'judul', 'isi', 'status', 'dibuat_pada'];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas');
    }
    public function pembuat()
    {
        return $this->belongsTo(Pengguna::class, 'id_pembuat');
    }
    public function balasan()
    {
        return $this->hasMany(BalasanDiskusi::class, 'id_topik_diskusi');
    }
}
