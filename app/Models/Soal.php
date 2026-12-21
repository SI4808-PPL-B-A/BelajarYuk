<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Soal extends Model
{
    public $timestamps = false;
    protected $table = 'soal';
    protected $primaryKey = 'id_soal';
    public $incrementing = true;

    protected $fillable = [
        'id_bank_soal',
        'id_mapel',
        'id_topik',
        'tipe',
        'pernyataan',
        'opsi_a',
        'opsi_b',
        'opsi_c',
        'opsi_d',
        'bobot',
        'versi',
        'status',
    ];

    public function bankSoal(): BelongsTo
    {
        return $this->belongsTo(BankSoal::class, 'id_bank_soal', 'id_bank_soal');
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'id_mapel');
    }

    public function topik(): BelongsTo
    {
        return $this->belongsTo(Topik::class, 'id_topik');
    }

    public function kunci(): HasMany
    {
        return $this->hasMany(KunciJawaban::class, 'id_soal');
    }

    public function kuis(): BelongsToMany
    {
        return $this->belongsToMany(Kuis::class, 'kuis_soal', 'id_soal', 'id_kuis');
    }
}
