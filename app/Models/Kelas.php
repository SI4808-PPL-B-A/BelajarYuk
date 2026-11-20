<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kelas extends Model
{
    /** @use HasFactory<\Database\Factories\KelasFactory> */
    use HasFactory;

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
}

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    public $timestamps = false;
    protected $table = 'kelas';
    protected $primaryKey = 'id_kelas';
    public $incrementing = true;
    protected $fillable = ['nama', 'id_mapel', 'id_pengajar', 'tahun_ajaran', 'kuota', 'status_aktif'];

    public function mataPelajaran()
    {
        return $this->belongsTo(MataPelajaran::class, 'id_mapel');
    }
    public function pengajar()
    {
        return $this->belongsTo(Pengajar::class, 'id_pengajar');
    }
    public function siswa()
    {
        return $this->belongsToMany(Siswa::class, 'anggota_kelas', 'id_kelas', 'id_siswa');
    }
    public function tugas()
    {
        return $this->hasMany(Tugas::class, 'id_kelas');
    }
    public function kuis()
    {
        return $this->hasMany(Kuis::class, 'id_kelas');
    }
    public function nilai()
    {
        return $this->hasMany(Nilai::class, 'id_kelas');
    }
    public function absensi()
    {
        return $this->hasMany(Absensi::class, 'id_kelas');
    }
    public function topikDiskusi()
    {
        return $this->hasMany(TopikDiskusi::class, 'id_kelas');
    }
}
