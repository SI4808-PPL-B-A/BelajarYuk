<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'kelas';
    protected $primaryKey = 'id_kelas';

    protected $fillable = [
        'nama',
        'id_mapel',
        'id_pengajar',
        'tahun_ajaran',
        'kuota',
        'status_aktif',
    ];

    protected $casts = [
        'status_aktif' => 'boolean',
        'kuota'        => 'integer',
    ];

    /**
     * Mata pelajaran yang diampu kelas ini.
     */
    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'id_mapel', 'id_mapel');
    }

    /**
     * Pengajar yang mengampu kelas ini.
     */
    public function pengajar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengajar');
    }

    /**
     * Siswa anggota kelas.
     */
    public function siswa(): BelongsToMany
    {
        return $this->belongsToMany(Siswa::class, 'anggota_kelas', 'id_kelas', 'id_siswa');
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(Tugas::class, 'id_kelas');
    }

    public function kuis(): HasMany
    {
        return $this->hasMany(Kuis::class, 'id_kelas');
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class, 'id_kelas');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'id_kelas');
    }

    public function topikDiskusi(): HasMany
    {
        return $this->hasMany(TopikDiskusi::class, 'id_kelas');
    }
}
