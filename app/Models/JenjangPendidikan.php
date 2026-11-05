<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenjangPendidikan extends Model
{
    /** @use HasFactory<\Database\Factories\JenjangPendidikanFactory> */
    use HasFactory;

    protected $table = 'jenjang_pendidikan';

    protected $primaryKey = 'id_jenjang';

    protected $fillable = [
        'nama',
        'deskripsi',
        'urutan',
    ];

    /**
     * Mata pelajaran yang dimiliki oleh jenjang ini.
     */
    public function mataPelajaran(): HasMany
    {
        return $this->hasMany(MataPelajaran::class, 'id_jenjang', 'id_jenjang');
    }
}

