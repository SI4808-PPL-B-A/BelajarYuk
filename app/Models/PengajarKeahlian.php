<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajarKeahlian extends Model
{
    public $timestamps = false;
    protected $table = 'pengajar_keahlian';
    protected $fillable = ['id_pengajar', 'id_keahlian'];


}
