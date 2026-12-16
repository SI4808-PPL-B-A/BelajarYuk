<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BalasanDiskusi extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'balasan_diskusi';
    protected $primaryKey = 'id_balasan';

    protected $fillable = [
        'id_topik_diskusi',
        'id_penulis',
        'isi',
        'diterima_sebagai_jawaban_utama',
        'dibuat_pada',
    ];

    protected $casts = [
        'diterima_sebagai_jawaban_utama' => 'boolean',
    ];

    public function topik()
    {
        return $this->belongsTo(TopikDiskusi::class, 'id_topik_diskusi', 'id_topik_diskusi');
    }

    public function penulis()
    {
        return $this->belongsTo(User::class, 'id_penulis', 'id');
    }
}
