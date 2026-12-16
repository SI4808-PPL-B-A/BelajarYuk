<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KunciJawaban extends Model
{
    public $timestamps = false;
    protected $table = 'kunci_jawaban';
    protected $primaryKey = 'id_kunci';
    public $incrementing = true;
    protected $fillable = ['id_soal', 'jawaban_benar', 'pembahasan'];

    public function soal()
    {
        return $this->belongsTo(Soal::class, 'id_soal');
    }
}
