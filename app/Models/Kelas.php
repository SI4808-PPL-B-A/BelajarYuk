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

    protected static function booted(): void
    {
        static::creating(function (Kelas $kelas): void {
            if (! empty($kelas->id_pengajar)) {
                User::pastikanProfilPengajar((int) $kelas->id_pengajar);
            }
        });
    }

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
        return $this->belongsTo(Pengajar::class, 'id_pengajar', 'id_pengajar');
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
        return $this->hasManyDiKelas(Tugas::class);
    }

    public function kuis(): HasMany
    {
        return $this->hasManyDiKelas(Kuis::class);
    }

    public function nilai(): HasMany
    {
        return $this->hasManyDiKelas(Nilai::class);
    }

    public function absensi(): HasMany
    {
        return $this->hasManyDiKelas(Absensi::class);
    }

    public function sesiAbsensi(): HasMany
    {
        return $this->hasMany(SesiAbsensi::class, 'id_kelas', 'id_kelas');
    }

    public function topikDiskusi(): HasMany
    {
        return $this->hasManyDiKelas(TopikDiskusi::class);
    }

    protected function hasManyDiKelas(string $model): HasMany
    {
        return $this->hasMany($model, 'id_kelas', 'id_kelas');
    }
}
