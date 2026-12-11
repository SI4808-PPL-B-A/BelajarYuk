<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kuis extends Model
{
    public $timestamps = false;
    protected $table = 'kuis';
    protected $primaryKey = 'id_kuis';
    public $incrementing = true;
    protected $fillable = ['id_kelas', 'id_pengajar', 'judul', 'mulai_pada', 'selesai_pada', 'status'];

    protected function casts(): array
    {
        return [
            'mulai_pada'   => 'datetime',
            'selesai_pada' => 'datetime',
        ];
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas');
    }

    public function pengajar()
    {
        return $this->belongsTo(Pengajar::class, 'id_pengajar');
    }

    public function soal()
    {
        return $this->belongsToMany(Soal::class, 'kuis_soal', 'id_kuis', 'id_soal')
            ->withPivot(['bobot', 'urutan'])
            ->orderByPivot('urutan');
    }

    public function jawaban()
    {
        return $this->hasMany(JawabanKuis::class, 'id_kuis');
    }

    public function sedangBerlangsung(): bool
    {
        if ($this->status !== 'aktif') {
            return false;
        }

        $sekarang = now();
        if ($this->mulai_pada && $sekarang->lt($this->mulai_pada)) {
            return false;
        }
        if ($this->selesai_pada && $sekarang->gt($this->selesai_pada)) {
            return false;
        }

        return true;
    }

    public function sudahBerakhir(): bool
    {
        if ($this->status === 'selesai') {
            return true;
        }

        return $this->selesai_pada !== null && now()->gt($this->selesai_pada);
    }

    public function totalBobot(): int
    {
        return (int) $this->soal->sum(fn (Soal $s) => (int) ($s->pivot->bobot ?? 0));
    }
}
