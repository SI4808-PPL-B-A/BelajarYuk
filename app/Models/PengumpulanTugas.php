<?php

namespace App\Models;

use App\Support\EvaluasiHelper;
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
        static::creating(function (PengumpulanTugas $m) {
            if (empty($m->id_tugas) && ! empty($m->tugas_id)) {
                $m->id_tugas = $m->tugas_id;
            }
            if (empty($m->id_siswa) && ! empty($m->user_id)) {
                $siswaId = \Illuminate\Support\Facades\DB::table('siswa')
                    ->where('id_pengguna', $m->user_id)
                    ->value('id_siswa');
                if (! $siswaId) {
                    $siswaId = \Illuminate\Support\Facades\DB::table('siswa')->insertGetId([
                        'id_pengguna' => $m->user_id,
                        'nis'         => str_pad((string) (2026000000 + $m->user_id), 10, '0', STR_PAD_LEFT),
                    ]);
                }
                $m->id_siswa = $siswaId;
            }
            if (empty($m->versi)) {
                $m->versi = 1;
            }
        });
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
