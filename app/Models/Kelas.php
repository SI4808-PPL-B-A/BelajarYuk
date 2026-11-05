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

