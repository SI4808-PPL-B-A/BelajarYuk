<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TopikDiskusi extends Model
{
    use HasFactory;

    protected $table = 'topik_diskusi';
    protected $primaryKey = 'id_topik_diskusi';

    protected $fillable = [
        'id_kelas',
        'id_pembuat',
        'judul',
        'isi',
        'status',
        'dibuat_pada',
    ];

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'id_pembuat', 'id');
    }

    public function balasan()
    {
        return $this->hasMany(BalasanDiskusi::class, 'id_topik_diskusi', 'id_topik_diskusi');
    }
}
