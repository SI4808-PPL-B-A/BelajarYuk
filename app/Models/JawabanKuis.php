<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JawabanKuis extends Model
{
    public $timestamps = false;
    protected $table = 'jawaban_kuis';
    protected $primaryKey = 'id_jawaban';
    public $incrementing = true;
    protected $fillable = ['id_kuis', 'id_siswa', 'id_soal', 'pilihan_terpilih', 'skor', 'penilaian'];

    protected function casts(): array
    {
        return [
            'skor' => 'float',
        ];
    }

    public function kuis()
    {
        return $this->belongsTo(Kuis::class, 'id_kuis');
    }

    public function soal()
    {
        return $this->belongsTo(Soal::class, 'id_soal');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }
}
