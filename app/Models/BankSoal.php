<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class, 'id_bank_soal', 'id_bank_soal');
    }

    public function soals(): HasMany
    {
        return $this->soal();
    }

    public function soalAktif(): HasMany
    {
        return $this->hasMany(Soal::class, 'id_bank_soal', 'id_bank_soal')->where('status', 'aktif');
    }
}
