<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgramPendidikan extends Model
{
    public $timestamps = false;
    protected $table = 'program_pendidikan';
    protected $primaryKey = 'id_program';
    public $incrementing = true;
    protected $fillable = ['nama_program', 'deskripsi', 'persyaratan', 'tenggat', 'tautan_pendaftaran', 'status'];


}
