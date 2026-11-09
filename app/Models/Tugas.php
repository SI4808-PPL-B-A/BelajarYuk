<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tugas extends Model
{
    use HasFactory;

    protected $table = 'tugas';

    protected $fillable = [
        'user_id',
        'judul',
        'deskripsi',
        'lampiran',
        'kelas',
        'batas_waktu',
        'status',
    ];

    protected $casts = [
        'batas_waktu' => 'datetime',
    ];

    public function pengajar()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pengumpulan()
    {
        return $this->hasMany(PengumpulanTugas::class, 'tugas_id');
    }

    public function isAktif(): bool
    {
        return $this->status === 'aktif';
    }
}

