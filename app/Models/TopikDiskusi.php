<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TopikDiskusi extends Model
{
    use HasFactory;

    public $timestamps = false;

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

    /**
     * Sinkronisasi status antara ENUM database (buka, tertutup, arsip)
     * dan UI controller PBI-16 (terbuka, ditutup).
     */
    public function getStatusAttribute($value)
    {
        if ($value === 'buka') return 'terbuka';
        if ($value === 'tertutup') return 'ditutup';
        return $value;
    }

    public function setStatusAttribute($value)
    {
        if ($value === 'terbuka') $value = 'buka';
        if ($value === 'ditutup') $value = 'tertutup';
        $this->attributes['status'] = $value;
    }

    public function pembuat()
    {
        return $this->belongsTo(Pengguna::class, 'id_pembuat', 'id_pengguna');
    }

    public function balasan()
    {
        return $this->hasMany(BalasanDiskusi::class, 'id_topik_diskusi', 'id_topik_diskusi');
    }
}
