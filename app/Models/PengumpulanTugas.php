<?php

namespace App\Models;

use App\Support\EvaluasiHelper;
use App\Support\RelasiTugasResolver;
use Illuminate\Database\Eloquent\Model;

class PengumpulanTugas extends Model
{
    public $timestamps = false;
    protected $table = 'pengumpulan_tugas';
    protected $primaryKey = 'id_pengumpulan';
    public $incrementing = true;

    protected $fillable = [
        'id_tugas', 'id_siswa', 'tugas_id', 'user_id',
        'isi_teks', 'tautan', 'path_berkas', 'berkas', 'catatan',
        'versi', 'waktu_kirim', 'status', 'nilai',
    ];

    protected function casts(): array
    {
        return [
            'waktu_kirim' => 'datetime',
            'versi'       => 'integer',
            'nilai'       => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (PengumpulanTugas $m) => RelasiTugasResolver::lengkapiDefaultPengumpulan($m));
    }

    public function isDraf(): bool
    {
        return $this->status === 'draf';
    }

    public function isFinal(): bool
    {
        return in_array($this->status, ['tepat_waktu', 'terlambat', 'terkirim'], true);
    }

    public function labelStatus(): string
    {
        return EvaluasiHelper::labelStatusPengumpulan($this->status);
    }

    public function resolvedFilePath(): ?string
    {
        return $this->path_berkas ?: $this->berkas;
    }

    public function tugas()
    {
        return $this->belongsTo(Tugas::class, 'id_tugas');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }
}
