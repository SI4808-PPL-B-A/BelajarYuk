<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KuisSoal extends Model
{
    public $timestamps = false;
    protected $table = 'kuis_soal';
    protected $fillable = ['id_kuis', 'id_soal', 'bobot', 'urutan'];


}
