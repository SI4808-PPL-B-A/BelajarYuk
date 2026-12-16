<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesanPribadi extends Model
{
    public $timestamps = false;
    protected $table = 'pesan_pribadi';
    protected $primaryKey = 'id_pesan';
    public $incrementing = true;
    protected $fillable = ['id_percakapan', 'id_pengguna_pengirim', 'isi', 'waktu_kirim', 'dibaca_pada'];

    public function percakapan()
    {
        return $this->belongsTo(PercakapanPribadi::class, 'id_percakapan');
    }
    public function pengirim()
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna_pengirim');
    }
}
