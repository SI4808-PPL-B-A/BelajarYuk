<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataPelajaran extends Model
{
    /** @use HasFactory<\Database\Factories\MataPelajaranFactory> */
    use HasFactory;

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
}

=======
use Illuminate\Database\Eloquent\Model;

class MataPelajaran extends Model
{
    public $timestamps = false;
    protected $table = 'mata_pelajaran';
    protected $primaryKey = 'id_mapel';
    public $incrementing = true;
    protected $fillable = ['kode', 'nama', 'id_jenjang'];

    public function jenjang()
    {
        return $this->belongsTo(JenjangPendidikan::class, 'id_jenjang');
    }
    public function bab()
    {
        return $this->hasMany(Bab::class, 'id_mapel');
    }
    public function soal()
    {
        return $this->hasMany(Soal::class, 'id_mapel');
    }
    public function kelas()
    {
        return $this->hasMany(Kelas::class, 'id_mapel');
    }
}
