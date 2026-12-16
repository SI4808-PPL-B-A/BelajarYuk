<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataPelajaran extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'mata_pelajaran';
    protected $primaryKey = 'id_mapel';

    protected $fillable = [
        'kode',
        'nama',
        'id_jenjang',
    ];

    /**
     * Jenjang pendidikan induk mata pelajaran ini.
     */
    public function jenjang(): BelongsTo
    {
        return $this->belongsTo(JenjangPendidikan::class, 'id_jenjang', 'id_jenjang');
    }

    /**
     * Kelas yang mengampu mata pelajaran ini.
     */
    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class, 'id_mapel', 'id_mapel');
    }

    /**
     * Bab pada mata pelajaran ini.
     */
    public function bab(): HasMany
    {
        return $this->hasMany(Bab::class, 'id_mapel');
    }

    /**
     * Bank soal milik mata pelajaran ini.
     */
    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class, 'id_mapel');
    }
}
