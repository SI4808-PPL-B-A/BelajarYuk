<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bab extends Model
{
    public $timestamps = false;
    protected $table = 'bab';
    protected $primaryKey = 'id_bab';
    public $incrementing = true;
    protected $fillable = ['id_mapel', 'judul', 'urutan'];

    public function mataPelajaran()
    {
        return $this->belongsTo(MataPelajaran::class, 'id_mapel');
    }
    public function topik()
    {
        return $this->hasMany(Topik::class, 'id_bab');
    }
}
