<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BalasanDiskusi extends Model
{
    public $timestamps = false;
    protected $table = 'balasan_diskusi';
    protected $primaryKey = 'id_balasan';
    public $incrementing = true;
    protected $fillable = ['id_topik_diskusi', 'id_penulis', 'isi', 'diterima_sebagai_jawaban_utama', 'dibuat_pada'];

    public function topik()
    {
        return $this->belongsTo(TopikDiskusi::class, 'id_topik_diskusi');
    }
    public function penulis()
    {
        return $this->belongsTo(Pengguna::class, 'id_penulis');
    }
}
