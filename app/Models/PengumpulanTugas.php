<?php

namespace App\Models;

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

    public function tugas()
    {
        return $this->belongsTo(Tugas::class, 'id_tugas');
    }
    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }
}
