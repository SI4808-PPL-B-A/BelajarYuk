<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    public $timestamps = false;
    protected $table = 'notifikasi';
    protected $primaryKey = 'id_notifikasi';
    public $incrementing = true;
    protected $fillable = ['id_penerima', 'tipe', 'isi', 'dikirim_pada', 'dibaca_pada'];

    public function penerima()
    {
        return $this->belongsTo(Pengguna::class, 'id_penerima');
    }
}
