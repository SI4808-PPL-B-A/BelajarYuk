<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Topik extends Model
{
    public $timestamps = false;
    protected $table = 'topik';
    protected $primaryKey = 'id_topik';
    public $incrementing = true;
    protected $fillable = ['id_bab', 'judul', 'urutan'];

    public function bab()
    {
        return $this->belongsTo(Bab::class, 'id_bab');
    }
    public function materi()
    {
        return $this->hasMany(Materi::class, 'id_topik');
    }
    public function soal()
    {
        return $this->hasMany(Soal::class, 'id_topik');
    }
}
