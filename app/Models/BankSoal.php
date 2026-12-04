<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankSoal extends Model
{
    protected $table = 'bank_soal';
    protected $primaryKey = 'id_bank_soal';
    public $incrementing = true;

    protected $fillable = [
        'nama',
        'id_mapel',
        'jenjang',
        'tingkat_kesulitan',
        'deskripsi',
    ];

    public function soal()
    {
        return $this->hasMany(Soal::class, 'id_bank_soal', 'id_bank_soal');
    }

    public function soals()
    {
        return $this->soal();
    }

    public function soalAktif()
    {
        return $this->hasMany(Soal::class, 'id_bank_soal', 'id_bank_soal')->where('status', 'aktif');
    }
}
